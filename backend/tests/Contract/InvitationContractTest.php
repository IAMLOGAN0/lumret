<?php

declare(strict_types=1);

namespace Tests\Contract;

use App\Kernel\Ids\PublicId;
use App\Modules\Identity\Application\Invitations\InvitationService;
use Database\Factories\TenantFactory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\RefreshDatabaseAsOwner;

final class InvitationContractTest extends ContractTestCase
{
    use RefreshDatabaseAsOwner;

    /** @var list<string> */
    protected array $connectionsToTransact = [];

    private const string SHOW = '/api/v1/invitations/{token}';

    private const string ACCEPT = '/api/v1/invitations/{token}/accept';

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

    private function invite(string $email): string
    {
        $tenant = (new TenantFactory(DB::connection('pgsql_platform')))->create();

        return $this->app->make(InvitationService::class)->issue($tenant, $email, null);
    }

    #[Test]
    public function show_and_accept_match_the_contract(): void
    {
        $token = $this->invite('new@example.test');

        $this->assertMatchesContract($this->getJson("/api/v1/invitations/{$token}")->assertOk(), 'get', self::SHOW);
        $this->assertMatchesContract(
            $this->postJson("/api/v1/invitations/{$token}/accept", ['name' => 'N', 'password' => 'velvet orbit canyon 42', 'locale' => 'en'])->assertCreated(),
            'post',
            self::ACCEPT,
        );
        $this->assertMatchesContract($this->getJson("/api/v1/invitations/{$token}")->assertStatus(410), 'get', self::SHOW);
        $this->assertMatchesContract($this->getJson('/api/v1/invitations/'.str_repeat('A', 43))->assertNotFound(), 'get', self::SHOW);
    }

    #[Test]
    public function error_responses_of_accept_match_the_contract(): void
    {
        $token = $this->invite('new@example.test');
        $this->assertMatchesContract(
            $this->postJson("/api/v1/invitations/{$token}/accept", ['name' => 'N', 'password' => 'short'])->assertStatus(422),
            'post',
            self::ACCEPT,
        );

        DB::connection('pgsql_platform')->table('users')->insert([
            'public_id' => PublicId::generate(), 'email' => 'known@example.test', 'name' => 'K', 'password' => Hash::make('velvet orbit canyon 42'),
        ]);
        $known = $this->invite('known@example.test');
        $this->assertMatchesContract(
            $this->postJson("/api/v1/invitations/{$known}/accept", ['password' => 'not the password'])->assertStatus(401),
            'post',
            self::ACCEPT,
        );
    }
}
