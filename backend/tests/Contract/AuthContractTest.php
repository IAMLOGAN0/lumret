<?php

declare(strict_types=1);

namespace Tests\Contract;

use App\Kernel\Ids\PublicId;
use App\Modules\Identity\Infrastructure\Authentication\PasswordResetMail;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\CarriesSession;
use Tests\Concerns\RefreshDatabaseAsOwner;

final class AuthContractTest extends ContractTestCase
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
        Mail::fake();
        DB::connection('pgsql_platform')->table('users')->insert([
            'public_id' => PublicId::generate(), 'email' => 'ann@example.test', 'name' => 'Ann', 'password' => Hash::make(self::PASSWORD),
        ]);
    }

    protected function tearDown(): void
    {
        $this->truncate();
        parent::tearDown();
    }

    private function truncate(): void
    {
        DB::connection('pgsql_owner')->statement('truncate users, password_reset_tokens, audit_events restart identity cascade');
    }

    #[Test]
    public function session_login_confirm_and_logout_match_the_contract(): void
    {
        $this->assertMatchesContract($this->getJson('/api/v1/auth/session')->assertOk(), 'get', '/api/v1/auth/session');
        $this->assertMatchesContract($this->postJson('/api/v1/auth/login', ['email' => 'ann@example.test', 'password' => 'wrong one'])->assertStatus(401), 'post', '/api/v1/auth/login');
        $this->assertMatchesContract($this->postJson('/api/v1/auth/login', ['email' => ''])->assertStatus(422), 'post', '/api/v1/auth/login');
        $this->assertMatchesContract($this->postJson('/api/v1/auth/logout')->assertStatus(401), 'post', '/api/v1/auth/logout');
        $this->assertMatchesContract($this->postJson('/api/v1/auth/login', ['email' => 'ann@example.test', 'password' => self::PASSWORD])->assertOk(), 'post', '/api/v1/auth/login');
        $this->assertMatchesContract($this->nextRequest()->getJson('/api/v1/auth/session')->assertOk(), 'get', '/api/v1/auth/session');
        $this->assertMatchesContract($this->nextRequest()->postJson('/api/v1/auth/confirm-password', ['password' => 'nope'])->assertStatus(422), 'post', '/api/v1/auth/confirm-password');
        $this->assertMatchesContract($this->nextRequest()->postJson('/api/v1/auth/confirm-password', ['password' => self::PASSWORD])->assertNoContent(), 'post', '/api/v1/auth/confirm-password');
        $this->assertMatchesContract($this->nextRequest()->postJson('/api/v1/auth/logout')->assertNoContent(), 'post', '/api/v1/auth/logout');
    }

    #[Test]
    public function forgot_and_reset_match_the_contract(): void
    {
        $this->assertMatchesContract($this->postJson('/api/v1/auth/forgot-password', ['email' => 'ann@example.test'])->assertStatus(202), 'post', '/api/v1/auth/forgot-password');
        $mail = Mail::sent(PasswordResetMail::class)->first();
        $this->assertInstanceOf(PasswordResetMail::class, $mail);
        parse_str((string) parse_url($mail->link, PHP_URL_QUERY), $query);
        $token = $query['token'] ?? '';
        $this->assertIsString($token);

        $this->assertMatchesContract($this->postJson('/api/v1/auth/reset-password', ['token' => 'x', 'email' => 'ann@example.test', 'password' => 'amber tundra lantern 7'])->assertStatus(422), 'post', '/api/v1/auth/reset-password');
        $this->assertMatchesContract($this->postJson('/api/v1/auth/reset-password', ['token' => $token, 'email' => 'ann@example.test', 'password' => 'amber tundra lantern 7'])->assertNoContent(), 'post', '/api/v1/auth/reset-password');
    }
}
