<?php

declare(strict_types=1);

namespace Tests\Feature\Identity;

use App\Kernel\Ids\PublicId;
use App\Modules\Identity\Application\Invitations\InvitationService;
use App\Modules\Identity\Http\SessionAuthenticator;
use Database\Factories\TenantFactory;
use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\CarriesSession;
use Tests\Concerns\RefreshDatabaseAsOwner;
use Tests\TestCase;

/**
 * Sign-in, sign-out, session revocation and password confirmation (PHASE-03 spec S4, S5; F-001, F-002, F-004, F-006).
 */
final class AuthenticationTest extends TestCase
{
    use CarriesSession;
    use RefreshDatabaseAsOwner;

    /** @var list<string> */
    protected array $connectionsToTransact = [];

    private const string PASSWORD = 'velvet orbit canyon 42';

    protected function setUp(): void
    {
        parent::setUp();
        $this->truncate();
    }

    protected function tearDown(): void
    {
        $this->truncate();
        parent::tearDown();
    }

    private function truncate(): void
    {
        DB::connection('pgsql_owner')->statement('truncate users, user_invitations, tenants, outbox_messages, audit_events restart identity cascade');
    }

    private function platform(): Connection
    {
        return DB::connection('pgsql_platform');
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function user(string $email = 'ann@example.test', array $overrides = []): int
    {
        return $this->platform()->table('users')->insertGetId(array_merge([
            'public_id' => PublicId::generate(), 'email' => $email, 'name' => 'Ann Example', 'password' => Hash::make(self::PASSWORD), 'locale' => 'de',
        ], $overrides));
    }

    /**
     * @param  \Illuminate\Testing\TestResponse<\Symfony\Component\HttpFoundation\Response>  $response
     * @return array<array-key, mixed>
     */
    private function problemWithoutIds(\Illuminate\Testing\TestResponse $response): array
    {
        $body = (array) $response->json();
        unset($body['request_id'], $body['instance']);

        return $body;
    }

    #[Test]
    public function signing_in_starts_a_session_and_returns_the_user(): void
    {
        $id = $this->user();

        $this->getJson('/api/v1/auth/session')->assertOk()->assertExactJson(['authenticated' => false]);
        $response = $this->postJson('/api/v1/auth/login', ['email' => 'ANN@example.test', 'password' => self::PASSWORD])->assertOk();
        $response->assertJsonPath('user.email', 'ann@example.test')->assertJsonPath('user.locale', 'de')->assertJsonPath('user.is_platform_admin', false);
        $publicId = $response->json('user.id');
        $this->assertIsString($publicId);
        $this->assertTrue(PublicId::isValid($publicId));

        $this->nextRequest()->getJson('/api/v1/auth/session')->assertOk()->assertJsonPath('authenticated', true)->assertJsonPath('user.name', 'Ann Example');
        $this->assertNotNull($this->platform()->table('users')->where('id', $id)->value('last_login_at'));
        $this->assertSame(1, $this->platform()->table('audit_events')->where('action', 'auth.login_succeeded')->where('actor_id', $id)->count());
    }

    #[Test]
    public function every_failure_looks_the_same(): void
    {
        $this->user('ann@example.test');
        $this->user('off@example.test', ['status' => 'inactive']);
        $this->user('gone@example.test', ['deleted_at' => now()]);

        $bodies = [];
        foreach ([
            ['nobody@example.test', self::PASSWORD], ['ann@example.test', 'wrong password!!'], ['off@example.test', self::PASSWORD], ['gone@example.test', self::PASSWORD],
        ] as [$email, $password]) {
            $bodies[] = $this->problemWithoutIds($this->postJson('/api/v1/auth/login', ['email' => $email, 'password' => $password])->assertStatus(401));
        }

        $this->assertCount(1, array_unique(array_map('serialize', $bodies)));
        $this->assertSame('urn:lumret:problem:invalid-credentials', $bodies[0]['type']);
        $failed = $this->platform()->table('audit_events')->where('action', 'auth.login_failed')->get(['actor_id', 'changes']);
        $this->assertCount(4, $failed);
        $this->assertStringNotContainsString('example.test', (string) json_encode($failed), 'no e-mail in the audit');
        $this->getJson('/api/v1/auth/session')->assertJsonPath('authenticated', false);
    }

    #[Test]
    public function five_failures_per_email_and_ip_lock_out_even_the_right_password(): void
    {
        $this->user();
        foreach (range(1, 5) as $i) {
            $this->postJson('/api/v1/auth/login', ['email' => 'ann@example.test', 'password' => "wrong {$i} attempt"])->assertStatus(401);
        }

        $this->postJson('/api/v1/auth/login', ['email' => 'ann@example.test', 'password' => self::PASSWORD])
            ->assertStatus(429)->assertHeader('Retry-After')->assertJsonPath('type', 'urn:lumret:problem:too-many-attempts');
        $this->getJson('/api/v1/auth/session')->assertJsonPath('authenticated', false);

        // Another e-mail from the same IP is not locked by this counter.
        $this->user('bob@example.test');
        $this->postJson('/api/v1/auth/login', ['email' => 'bob@example.test', 'password' => self::PASSWORD])->assertOk();
    }

    #[Test]
    public function twenty_failures_per_ip_lock_out_every_email(): void
    {
        $this->user();
        foreach (range(1, 20) as $i) {
            $this->postJson('/api/v1/auth/login', ['email' => "guess{$i}@example.test", 'password' => 'whatever wrong'])->assertStatus(401);
        }

        $this->postJson('/api/v1/auth/login', ['email' => 'ann@example.test', 'password' => self::PASSWORD])->assertStatus(429);
    }

    #[Test]
    public function a_successful_sign_in_clears_the_email_counter(): void
    {
        $this->user();
        foreach (range(1, 4) as $i) {
            $this->postJson('/api/v1/auth/login', ['email' => 'ann@example.test', 'password' => "wrong {$i} attempt"])->assertStatus(401);
        }
        $this->postJson('/api/v1/auth/login', ['email' => 'ann@example.test', 'password' => self::PASSWORD])->assertOk();

        foreach (range(1, 4) as $i) {
            $this->postJson('/api/v1/auth/login', ['email' => 'ann@example.test', 'password' => "again {$i} wrong"])->assertStatus(401);
        }
        $this->postJson('/api/v1/auth/login', ['email' => 'ann@example.test', 'password' => self::PASSWORD])->assertOk();
    }

    #[Test]
    public function signing_out_ends_the_session(): void
    {
        $id = $this->user();
        $this->postJson('/api/v1/auth/login', ['email' => 'ann@example.test', 'password' => self::PASSWORD])->assertOk();

        $this->nextRequest()->postJson('/api/v1/auth/logout')->assertNoContent();
        $this->nextRequest()->getJson('/api/v1/auth/session')->assertJsonPath('authenticated', false);
        $this->nextRequest()->postJson('/api/v1/auth/logout')->assertStatus(401);
        $this->assertSame(1, $this->platform()->table('audit_events')->where('action', 'auth.logged_out')->where('actor_id', $id)->count());
    }

    #[Test]
    public function logout_is_post_only(): void
    {
        $this->getJson('/api/v1/auth/logout')->assertStatus(405);
    }

    #[Test]
    public function a_deactivated_user_is_signed_out_on_the_next_request(): void
    {
        $id = $this->user();
        $this->postJson('/api/v1/auth/login', ['email' => 'ann@example.test', 'password' => self::PASSWORD])->assertOk();
        $this->nextRequest()->getJson('/api/v1/auth/session')->assertJsonPath('authenticated', true);

        $this->platform()->table('users')->where('id', $id)->update(['status' => 'inactive']);

        $this->nextRequest()->postJson('/api/v1/auth/confirm-password', ['password' => self::PASSWORD])->assertStatus(401);
        $this->nextRequest()->getJson('/api/v1/auth/session')->assertExactJson(['authenticated' => false]);
    }

    #[Test]
    public function a_changed_auth_version_ends_every_session(): void
    {
        $id = $this->user();
        $this->postJson('/api/v1/auth/login', ['email' => 'ann@example.test', 'password' => self::PASSWORD])->assertOk();

        $this->platform()->table('users')->where('id', $id)->increment('auth_version');

        $this->nextRequest()->getJson('/api/v1/auth/session')->assertExactJson(['authenticated' => false]);
    }

    #[Test]
    public function the_password_can_be_confirmed_for_fifteen_minutes_of_sensitive_actions(): void
    {
        $this->user();
        $this->postJson('/api/v1/auth/confirm-password', ['password' => self::PASSWORD])->assertStatus(401);
        $this->postJson('/api/v1/auth/login', ['email' => 'ann@example.test', 'password' => self::PASSWORD])->assertOk();

        $this->nextRequest()->postJson('/api/v1/auth/confirm-password', ['password' => 'not my password'])
            ->assertStatus(422)->assertJsonPath('errors.password', ['password.incorrect']);
        $this->nextRequest()->postJson('/api/v1/auth/confirm-password', ['password' => self::PASSWORD])->assertNoContent();
        $this->assertIsInt(session(SessionAuthenticator::PASSWORD_CONFIRMED_AT));
    }

    #[Test]
    public function a_hash_with_older_cost_settings_is_upgraded_on_sign_in(): void
    {
        // Every LUMRET hash is argon2id (no imported users, DEC-003); cost settings may be raised over time.
        $old = password_hash(self::PASSWORD, PASSWORD_ARGON2ID, ['memory_cost' => 2048, 'time_cost' => 2, 'threads' => 1]);
        $id = $this->user('ann@example.test', ['password' => $old]);

        $this->postJson('/api/v1/auth/login', ['email' => 'ann@example.test', 'password' => self::PASSWORD])->assertOk();

        $new = $this->platform()->table('users')->where('id', $id)->value('password');
        $this->assertIsString($new);
        $this->assertNotSame($old, $new);
        $this->assertFalse(Hash::needsRehash($new));
        $this->assertTrue(Hash::check(self::PASSWORD, $new));
    }

    #[Test]
    public function accepting_an_invitation_signs_the_person_in(): void
    {
        $tenant = (new TenantFactory($this->platform()))->create();
        $token = $this->app->make(InvitationService::class)->issue($tenant, 'new@example.test', null);

        $this->postJson("/api/v1/invitations/{$token}/accept", ['name' => 'New Person', 'password' => self::PASSWORD, 'locale' => 'en'])->assertCreated();

        $this->nextRequest()->getJson('/api/v1/auth/session')->assertJsonPath('authenticated', true)->assertJsonPath('user.email', 'new@example.test');
    }
}
