<?php

declare(strict_types=1);

namespace Tests\Feature\Identity;

use App\Kernel\Database\RlsAudit;
use App\Kernel\Ids\PublicId;
use Closure;
use Database\Factories\TenantFactory;
use Illuminate\Database\Connection;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\RefreshDatabaseAsOwner;
use Tests\TestCase;

/**
 * Identity tables (PHASE-03 spec S1, S3, S6, S7; DEC-020) against the real roles: users and their credentials are
 * visible to the application only for the signed-in user (app.user_id); reset tokens never.
 */
final class IdentitySchemaTest extends TestCase
{
    use RefreshDatabaseAsOwner;

    /** @var list<string> */
    protected array $connectionsToTransact = [];

    private int $ann;

    private int $bob;

    protected function setUp(): void
    {
        parent::setUp();
        $this->truncate();
        $this->ann = $this->user('ann@example.test');
        $this->bob = $this->user('bob@example.test');
    }

    protected function tearDown(): void
    {
        $this->truncate();
        parent::tearDown();
    }

    private function truncate(): void
    {
        DB::connection('pgsql_owner')->statement('drop table if exists user_probe_unprotected');
        DB::connection('pgsql_owner')->statement(
            'truncate users, user_invitations, password_reset_tokens, user_mfa_totp, mfa_recovery_codes, tenants restart identity cascade',
        );
    }

    private function platform(): Connection
    {
        return DB::connection('pgsql_platform');
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function user(string $email, array $overrides = []): int
    {
        return $this->platform()->table('users')->insertGetId(array_merge([
            'public_id' => PublicId::generate(),
            'email' => $email,
            'name' => 'Test User',
            'password' => password_hash('correct horse battery staple', PASSWORD_ARGON2ID),
        ], $overrides));
    }

    /**
     * @template T
     *
     * @param  Closure(): T  $callback
     * @return T
     */
    private function asUser(?int $userId, Closure $callback): mixed
    {
        return DB::transaction(function () use ($userId, $callback): mixed {
            if ($userId !== null) {
                DB::select("select set_config('app.user_id', ?, true)", [(string) $userId]);
            }

            return $callback();
        });
    }

    private function denied(Closure $statement): bool
    {
        try {
            $statement();
        } catch (QueryException) {
            return true;
        }

        return false;
    }

    #[Test]
    public function the_application_sees_only_the_signed_in_user(): void
    {
        $this->assertSame([], $this->asUser(null, fn (): array => DB::table('users')->pluck('email')->all()));
        $this->assertSame(['ann@example.test'], $this->asUser($this->ann, fn (): array => DB::table('users')->pluck('email')->all()));
        $this->assertSame(2, $this->platform()->table('users')->count());
    }

    #[Test]
    public function a_user_can_update_only_their_own_row_and_cannot_create_or_delete_users(): void
    {
        $this->assertSame(0, $this->asUser($this->ann, fn (): int => DB::table('users')->where('id', $this->bob)->update(['name' => 'Hijacked'])));
        $this->assertSame(1, $this->asUser($this->ann, fn (): int => DB::table('users')->where('id', $this->ann)->update(['locale' => 'de'])));
        $this->assertTrue($this->denied(fn () => $this->asUser($this->ann, fn () => DB::table('users')->insert(
            ['public_id' => PublicId::generate(), 'email' => 'rogue@example.test', 'name' => 'R', 'password' => 'x'],
        ))));
        $this->assertTrue($this->denied(fn () => $this->asUser($this->ann, fn () => DB::table('users')->where('id', $this->ann)->delete())));
    }

    #[Test]
    public function user_constraints(): void
    {
        $row = $this->platform()->table('users')->where('id', $this->ann)->first(['status', 'locale', 'is_platform_admin', 'auth_version']);
        $this->assertEquals((object) ['status' => 'active', 'locale' => 'cs', 'is_platform_admin' => false, 'auth_version' => 1], $row);

        $this->assertTrue($this->denied(fn () => $this->user('ANN@example.test')), 'e-mail unique case-insensitively');
        $this->assertTrue($this->denied(fn () => $this->user('c@example.test', ['status' => 'banned'])), 'status allowed values');
        $this->assertTrue($this->denied(fn () => $this->user('d@example.test', ['locale' => 'fr'])), 'locale allowed values');
        $this->assertTrue($this->denied(fn () => $this->user('e@example.test', ['auth_version' => 0])), 'auth_version positive');
        $this->assertTrue($this->denied(fn () => $this->user('not-an-email')), 'e-mail shape');
    }

    #[Test]
    public function mfa_secrets_and_recovery_codes_are_visible_only_to_their_user(): void
    {
        $this->platform()->table('user_mfa_totp')->insert(['user_id' => $this->ann, 'secret' => 'encrypted-secret']);
        $this->platform()->table('mfa_recovery_codes')->insert([
            ['user_id' => $this->ann, 'code_hash' => 'h1'], ['user_id' => $this->bob, 'code_hash' => 'h2'],
        ]);

        $this->assertSame(['h1'], $this->asUser($this->ann, fn (): array => DB::table('mfa_recovery_codes')->pluck('code_hash')->all()));
        $this->assertSame([], $this->asUser($this->bob, fn (): array => DB::table('user_mfa_totp')->pluck('user_id')->all()));
        $this->assertTrue($this->denied(fn () => $this->asUser($this->ann, fn () => DB::table('mfa_recovery_codes')->insert(
            ['user_id' => $this->bob, 'code_hash' => 'forged'],
        ))));
    }

    #[Test]
    public function password_reset_tokens_are_never_visible_to_the_application(): void
    {
        $this->platform()->table('password_reset_tokens')->insert([
            'user_id' => $this->ann, 'token_hash' => hash('sha256', 't'), 'expires_at' => now()->addHour(),
        ]);

        $this->assertTrue($this->denied(fn (): int => $this->asUser($this->ann, fn (): int => DB::table('password_reset_tokens')->count())));
        $this->assertTrue($this->denied(fn () => $this->platform()->table('password_reset_tokens')->insert([
            'user_id' => $this->ann, 'token_hash' => hash('sha256', 't'), 'expires_at' => now()->addHour(),
        ])), 'token hash unique');
    }

    #[Test]
    public function invitations_are_tenant_owned_and_tokens_unique(): void
    {
        $tenants = new TenantFactory($this->platform());
        $a = $tenants->create();
        $b = $tenants->create();
        $invite = fn (int $tenant, string $token): bool => $this->platform()->table('user_invitations')->insert([
            'tenant_id' => $tenant, 'email' => 'new@example.test', 'token_hash' => hash('sha256', $token),
            'invited_by_user_id' => $this->ann, 'expires_at' => now()->addDays(7),
        ]);
        $invite($a, 'one');
        $invite($b, 'two');

        $visible = DB::transaction(function () use ($a): int {
            DB::select("select set_config('app.tenant_id', ?, true)", [(string) $a]);

            return DB::table('user_invitations')->count();
        });
        $this->assertSame(1, $visible);
        $this->assertTrue($this->denied(fn () => $invite($b, 'one')), 'token hash unique across tenants');
    }

    #[Test]
    public function every_user_table_has_user_isolation_and_the_audit_checks_it(): void
    {
        $this->assertSame([], $this->app->make(RlsAudit::class)->violations());

        DB::connection('pgsql_owner')->statement('create table user_probe_unprotected (id bigint generated always as identity primary key, user_id bigint not null)');
        $violations = $this->app->make(RlsAudit::class)->violations();
        $this->assertContains('user_probe_unprotected: row level security not enabled', $violations);
        $this->assertContains('user_probe_unprotected: policy user_isolation missing', $violations);
    }
}
