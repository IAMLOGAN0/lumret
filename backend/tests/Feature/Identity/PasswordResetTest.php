<?php

declare(strict_types=1);

namespace Tests\Feature\Identity;

use App\Kernel\Ids\PublicId;
use App\Modules\Identity\Infrastructure\Authentication\PasswordResetMail;
use Carbon\CarbonImmutable;
use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\CarriesSession;
use Tests\Concerns\RefreshDatabaseAsOwner;
use Tests\TestCase;

/**
 * Forgot / reset password (PHASE-03 spec S7, R1.2, F-003).
 */
final class PasswordResetTest extends TestCase
{
    use CarriesSession;
    use RefreshDatabaseAsOwner;

    /** @var list<string> */
    protected array $connectionsToTransact = [];

    private const string OLD = 'velvet orbit canyon 42';

    private const string NEW = 'amber tundra lantern 7';

    protected function setUp(): void
    {
        parent::setUp();
        $this->truncate();
        Mail::fake();
    }

    protected function tearDown(): void
    {
        $this->truncate();
        CarbonImmutable::setTestNow();
        parent::tearDown();
    }

    private function truncate(): void
    {
        DB::connection('pgsql_owner')->statement('truncate users, password_reset_tokens, audit_events restart identity cascade');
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
            'public_id' => PublicId::generate(), 'email' => $email, 'name' => 'Ann Example', 'password' => Hash::make(self::OLD), 'locale' => 'de',
        ], $overrides));
    }

    /** Requests a reset and returns the token from the e-mail link. */
    private function requestToken(string $email = 'ann@example.test'): string
    {
        $before = Mail::sent(PasswordResetMail::class)->count();
        $this->postJson('/api/v1/auth/forgot-password', ['email' => $email])->assertStatus(202);
        $sent = Mail::sent(PasswordResetMail::class);
        $this->assertCount($before + 1, $sent, 'one new reset mail');
        $mail = $sent->last();
        $this->assertInstanceOf(PasswordResetMail::class, $mail);
        parse_str((string) parse_url($mail->link, PHP_URL_QUERY), $query);
        $token = $query['token'] ?? null;
        $this->assertIsString($token);

        return $token;
    }

    #[Test]
    public function a_known_email_gets_a_link_in_its_language_and_only_the_hash_is_stored(): void
    {
        $this->user();
        $token = $this->requestToken('ANN@example.test');

        Mail::assertSent(PasswordResetMail::class, function (PasswordResetMail $mail): bool {
            $this->assertTrue($mail->hasTo('ann@example.test'));
            $this->assertSame('de', $mail->locale);
            $this->assertStringNotContainsString('example.test', $mail->link, 'no e-mail in the URL');
            $mail->assertSeeInText('Passwort');

            return true;
        });
        $this->assertSame(hash('sha256', $token), $this->platform()->table('password_reset_tokens')->value('token_hash'));
        $this->assertSame(1, $this->platform()->table('audit_events')->where('action', 'auth.password_reset_requested')->count());
    }

    #[Test]
    public function unknown_and_inactive_emails_get_the_same_answer_and_no_mail(): void
    {
        $this->user('off@example.test', ['status' => 'inactive']);

        $known = $this->postJson('/api/v1/auth/forgot-password', ['email' => 'nobody@example.test'])->assertStatus(202)->json();
        $inactive = $this->postJson('/api/v1/auth/forgot-password', ['email' => 'off@example.test'])->assertStatus(202)->json();

        $this->assertSame(['status' => 'accepted'], $known);
        $this->assertSame($known, $inactive);
        Mail::assertNothingSent();
    }

    #[Test]
    public function at_most_three_mails_per_email_and_hour(): void
    {
        $this->user();
        foreach (range(1, 4) as $i) {
            $this->postJson('/api/v1/auth/forgot-password', ['email' => 'ann@example.test'])->assertStatus(202)->assertExactJson(['status' => 'accepted']);
        }

        Mail::assertSentCount(3);
    }

    #[Test]
    public function a_reset_changes_the_password_once_and_ends_every_session(): void
    {
        $id = $this->user();
        $this->postJson('/api/v1/auth/login', ['email' => 'ann@example.test', 'password' => self::OLD])->assertOk();
        $other = $this->requestToken();
        $token = $this->requestToken();

        $this->nextRequest()->postJson('/api/v1/auth/reset-password', ['token' => $token, 'email' => 'ann@example.test', 'password' => self::NEW])->assertNoContent();

        $this->assertSame(2, $this->platform()->table('users')->where('id', $id)->value('auth_version'));
        $this->nextRequest()->getJson('/api/v1/auth/session')->assertExactJson(['authenticated' => false]);
        $this->postJson('/api/v1/auth/reset-password', ['token' => $token, 'email' => 'ann@example.test', 'password' => self::NEW])
            ->assertStatus(422)->assertJsonPath('type', 'urn:lumret:problem:reset-token-invalid');
        $this->postJson('/api/v1/auth/reset-password', ['token' => $other, 'email' => 'ann@example.test', 'password' => self::NEW])
            ->assertStatus(422);
        $this->postJson('/api/v1/auth/login', ['email' => 'ann@example.test', 'password' => self::OLD])->assertStatus(401);
        $this->postJson('/api/v1/auth/login', ['email' => 'ann@example.test', 'password' => self::NEW])->assertOk();
        $this->assertSame(1, $this->platform()->table('audit_events')->where('action', 'auth.password_reset_completed')->count());
    }

    #[Test]
    public function expired_tokens_wrong_emails_and_garbage_get_one_generic_answer(): void
    {
        $this->user();
        $this->user('bob@example.test');
        $token = $this->requestToken();

        $bodies = [];
        foreach ([
            fn () => $this->postJson('/api/v1/auth/reset-password', ['token' => $token, 'email' => 'bob@example.test', 'password' => self::NEW]),
            fn () => $this->postJson('/api/v1/auth/reset-password', ['token' => str_repeat('A', 43), 'email' => 'ann@example.test', 'password' => self::NEW]),
            fn () => $this->postJson('/api/v1/auth/reset-password', ['token' => 'garbage', 'email' => 'ann@example.test', 'password' => self::NEW]),
            function () use ($token) {
                CarbonImmutable::setTestNow(CarbonImmutable::now('UTC')->addMinutes(61));

                return $this->postJson('/api/v1/auth/reset-password', ['token' => $token, 'email' => 'ann@example.test', 'password' => self::NEW]);
            },
        ] as $attempt) {
            $response = $attempt()->assertStatus(422);
            $bodies[] = [$response->json('type'), $response->json('detail')];
        }

        $this->assertCount(1, array_unique(array_map('serialize', $bodies)));
    }

    #[Test]
    public function the_password_policy_applies_and_a_rejected_password_keeps_the_token(): void
    {
        $this->user();
        $token = $this->requestToken();

        $this->postJson('/api/v1/auth/reset-password', ['token' => $token, 'email' => 'ann@example.test', 'password' => 'Password1234'])
            ->assertStatus(422)->assertJsonPath('errors.password', ['password.too_common']);
        $this->postJson('/api/v1/auth/reset-password', ['token' => $token, 'email' => 'ann@example.test', 'password' => self::NEW])->assertNoContent();
    }
}
