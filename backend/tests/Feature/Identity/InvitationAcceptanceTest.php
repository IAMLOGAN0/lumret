<?php

declare(strict_types=1);

namespace Tests\Feature\Identity;

use App\Kernel\Ids\PublicId;
use App\Modules\Identity\Application\Invitations\InvitationService;
use Carbon\CarbonImmutable;
use Database\Factories\TenantFactory;
use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\RefreshDatabaseAsOwner;
use Tests\TestCase;

/**
 * Invitation acceptance end to end through the HTTP API (PHASE-03 spec S2, S3). The module writes through the
 * platform role, so rows are committed and truncated around each test.
 */
final class InvitationAcceptanceTest extends TestCase
{
    use RefreshDatabaseAsOwner;

    /** @var list<string> */
    protected array $connectionsToTransact = [];

    private int $tenant;

    protected function setUp(): void
    {
        parent::setUp();
        $this->truncate();
        $this->tenant = (new TenantFactory($this->platform()))->create(['name' => 'Acme Retail']);
    }

    protected function tearDown(): void
    {
        $this->truncate();
        CarbonImmutable::setTestNow();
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

    private function invite(string $email = 'new.person@example.test'): string
    {
        return $this->app->make(InvitationService::class)->issue($this->tenant, $email, null);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function existingUser(string $email, string $password, array $overrides = []): int
    {
        return $this->platform()->table('users')->insertGetId(array_merge([
            'public_id' => PublicId::generate(), 'email' => $email, 'name' => 'Existing Person', 'password' => Hash::make($password),
        ], $overrides));
    }

    /**
     * @param  array<string, string>  $overrides
     * @return array<string, string>
     */
    private function newAccount(array $overrides = []): array
    {
        return array_merge(['name' => 'New Person', 'password' => 'velvet orbit canyon 42', 'locale' => 'de'], $overrides);
    }

    private function outboxCount(): int
    {
        return $this->platform()->table('outbox_messages')->where('event_type', 'identity.invitation_accepted')->count();
    }

    #[Test]
    public function a_pending_invitation_shows_tenant_email_and_whether_an_account_exists(): void
    {
        $this->getJson('/api/v1/invitations/'.$this->invite())
            ->assertOk()
            ->assertExactJson(['tenant_name' => 'Acme Retail', 'email' => 'new.person@example.test', 'account_exists' => false]);

        $this->existingUser('known@example.test', 'velvet orbit canyon 42');
        $this->getJson('/api/v1/invitations/'.$this->invite('KNOWN@example.test'))->assertOk()->assertJsonPath('account_exists', true);
    }

    #[Test]
    public function accepting_creates_a_verified_account_and_emits_one_event(): void
    {
        $token = $this->invite();

        $this->postJson("/api/v1/invitations/{$token}/accept", $this->newAccount())->assertCreated()->assertExactJson(['account_created' => true]);

        $user = $this->platform()->table('users')->where('email', 'new.person@example.test')->first();
        $this->assertNotNull($user);
        $this->assertSame(['New Person', 'de', 'active'], [$user->name, $user->locale, $user->status]);
        $this->assertNotNull($user->email_verified_at);
        $this->assertIsString($user->password);
        $this->assertStringStartsWith('$argon2id$', $user->password);
        $this->assertTrue(Hash::check('velvet orbit canyon 42', $user->password));

        $invitation = $this->platform()->table('user_invitations')->first(['accepted_at', 'accepted_user_id']);
        $this->assertSame($user->id, $invitation?->accepted_user_id);

        $message = $this->platform()->table('outbox_messages')->first(['tenant_id', 'event_type', 'payload']);
        $this->assertNotNull($message);
        $this->assertSame($this->tenant, $message->tenant_id);
        $this->assertIsString($message->payload);
        $keys = array_keys((array) json_decode($message->payload, true, flags: JSON_THROW_ON_ERROR));
        sort($keys);
        $this->assertSame(['account_created', 'invitation_id', 'user_id'], $keys, 'ids only');
        $this->assertStringNotContainsString('example.test', $message->payload, 'no e-mail in the outbox');
        $this->assertSame(1, $this->platform()->table('audit_events')->where('action', 'identity.invitation_accepted')->where('tenant_id', $this->tenant)->count());
    }

    #[Test]
    public function an_invitation_is_accepted_once(): void
    {
        $token = $this->invite();
        $this->postJson("/api/v1/invitations/{$token}/accept", $this->newAccount())->assertCreated();

        $this->postJson("/api/v1/invitations/{$token}/accept", $this->newAccount())->assertStatus(410);
        $this->getJson("/api/v1/invitations/{$token}")->assertStatus(410);
        $this->assertSame(1, $this->outboxCount());
        $this->assertSame(1, $this->platform()->table('users')->count());
    }

    #[Test]
    public function unknown_expired_revoked_and_malformed_tokens_get_the_same_message(): void
    {
        $expired = $this->invite('a@example.test');
        $this->platform()->table('user_invitations')->where('email', 'a@example.test')->update(['expires_at' => now()->subSecond()]);
        $revoked = $this->invite('b@example.test');
        $this->platform()->table('user_invitations')->where('email', 'b@example.test')->update(['revoked_at' => now()]);

        $bodies = [];
        foreach ([
            [str_repeat('A', 43), 404], ['not-a-token', 404], [$expired, 410], [$revoked, 410],
        ] as [$token, $status]) {
            $response = $this->getJson("/api/v1/invitations/{$token}")->assertStatus($status);
            $bodies[] = [$response->json('type'), $response->json('title'), $response->json('detail')];
            $this->postJson("/api/v1/invitations/{$token}/accept", $this->newAccount())->assertStatus($status);
        }

        $this->assertCount(1, array_unique(array_map('serialize', $bodies)));
        $this->assertSame('urn:lumret:problem:invitation-unavailable', $bodies[0][0]);
        $this->assertSame(0, $this->platform()->table('users')->count());
    }

    #[Test]
    public function the_invitation_expires_after_seven_days(): void
    {
        $token = $this->invite();

        CarbonImmutable::setTestNow(CarbonImmutable::now('UTC')->addDays(7)->addSecond());
        $this->getJson("/api/v1/invitations/{$token}")->assertStatus(410);
    }

    #[Test]
    public function the_password_policy_applies_to_new_accounts(): void
    {
        $token = $this->invite();

        $this->postJson("/api/v1/invitations/{$token}/accept", $this->newAccount(['password' => 'new.person-is-me']))
            ->assertStatus(422)->assertJsonPath('errors.password', ['password.contains_email']);
        $this->postJson("/api/v1/invitations/{$token}/accept", $this->newAccount(['password' => 'Password1234']))
            ->assertStatus(422)->assertJsonPath('errors.password', ['password.too_common']);
        $this->postJson("/api/v1/invitations/{$token}/accept", $this->newAccount(['locale' => 'fr']))
            ->assertStatus(422)->assertJsonValidationErrors('locale');

        $this->assertSame(0, $this->platform()->table('users')->count());
        $this->assertSame(0, $this->outboxCount());
    }

    #[Test]
    public function an_existing_account_accepts_with_its_own_password(): void
    {
        $userId = $this->existingUser('known@example.test', 'velvet orbit canyon 42');
        $token = $this->invite('Known@Example.test');

        $this->postJson("/api/v1/invitations/{$token}/accept", ['password' => 'wrong password here'])->assertStatus(401);
        $this->postJson("/api/v1/invitations/{$token}/accept", ['password' => 'velvet orbit canyon 42', 'name' => 'Ignored'])
            ->assertCreated()->assertExactJson(['account_created' => false]);

        $this->assertSame(1, $this->platform()->table('users')->count());
        $user = $this->platform()->table('users')->where('id', $userId)->first(['name', 'email_verified_at']);
        $this->assertNotNull($user);
        $this->assertSame('Existing Person', $user->name);
        $this->assertNotNull($user->email_verified_at);
        $this->assertSame($userId, $this->platform()->table('user_invitations')->value('accepted_user_id'));
    }

    #[Test]
    public function inactive_and_deleted_accounts_cannot_accept_and_look_like_a_wrong_password(): void
    {
        $this->existingUser('off@example.test', 'velvet orbit canyon 42', ['status' => 'inactive']);
        $this->existingUser('gone@example.test', 'velvet orbit canyon 42', ['deleted_at' => now()]);

        foreach (['off@example.test', 'gone@example.test'] as $email) {
            $this->postJson('/api/v1/invitations/'.$this->invite($email).'/accept', ['password' => 'velvet orbit canyon 42'])
                ->assertStatus(401)->assertJsonPath('type', 'urn:lumret:problem:invalid-credentials');
        }
        $this->assertSame(0, $this->outboxCount());
    }

    #[Test]
    public function accepting_is_rate_limited_per_ip_and_invitation(): void
    {
        $this->existingUser('known@example.test', 'velvet orbit canyon 42');
        $token = $this->invite('known@example.test');

        foreach (range(1, 5) as $attempt) {
            $this->postJson("/api/v1/invitations/{$token}/accept", ['password' => "wrong guess {$attempt}xx"])->assertStatus(401);
        }
        $this->postJson("/api/v1/invitations/{$token}/accept", ['password' => 'velvet orbit canyon 42'])
            ->assertStatus(429)->assertHeader('Retry-After');
        $this->assertSame(0, $this->outboxCount());
    }

    #[Test]
    public function tokens_are_stored_only_as_hashes(): void
    {
        $token = $this->invite();

        $stored = $this->platform()->table('user_invitations')->value('token_hash');
        $this->assertSame(hash('sha256', $token), $stored);
        $this->assertSame(0, $this->platform()->table('user_invitations')->where('token_hash', $token)->count());
    }
}
