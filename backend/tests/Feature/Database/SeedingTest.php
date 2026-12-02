<?php

declare(strict_types=1);

namespace Tests\Feature\Database;

use App\Kernel\Database\TenantDatabase;
use App\Kernel\Ids\PublicId;
use App\Kernel\Seeding\ReferenceDataChanged;
use App\Kernel\Seeding\SeedingRefused;
use App\Kernel\Tenancy\TenantContext;
use Database\Factories\TenantFactory;
use Database\Factories\TenantSettingFactory;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoTenantsSeeder;
use Database\Seeders\ReferenceDataSeeder;
use Illuminate\Database\Connection;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\RefreshDatabaseAsOwner;
use Tests\TestCase;

/**
 * Seed framework (docs/DEVELOPMENT_RULES.md §6): reference data idempotent and allowed everywhere; development
 * seeders refuse production; factories always need a tenant. Seeders write through the platform role (committed),
 * so tables are truncated around each test.
 */
final class SeedingTest extends TestCase
{
    use RefreshDatabaseAsOwner;

    /** @var list<string> */
    protected array $connectionsToTransact = [];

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
        DB::connection('pgsql_owner')->statement(
            'truncate tenants, tenant_modules, tenant_settings, feature_flags, tenant_feature_flags, seed_runs restart identity cascade',
        );
    }

    private function platform(): Connection
    {
        return DB::connection('pgsql_platform');
    }

    /**
     * @param  class-string<Seeder>  $class
     */
    private function runSeeder(string $class): void
    {
        $seeder = $this->app->make($class);
        $this->assertInstanceOf(Seeder::class, $seeder);
        $seeder->__invoke();
    }

    private function inProduction(): void
    {
        $this->app->detectEnvironment(static fn (): string => 'production');
        $this->assertTrue($this->app->isProduction());
    }

    #[Test]
    public function reference_data_is_seeded_once_and_recorded(): void
    {
        $this->runSeeder(ReferenceDataSeeder::class);
        $this->runSeeder(ReferenceDataSeeder::class);

        $this->assertSame(['self_service_signup'], $this->platform()->table('feature_flags')->pluck('key')->all());
        $this->assertFalse((bool) $this->platform()->table('feature_flags')->where('key', 'self_service_signup')->value('default_enabled'), 'DEC-005: off');

        $runs = $this->platform()->table('seed_runs')->get(['seeder', 'version', 'environment']);
        $this->assertCount(1, $runs);
        $this->assertEquals((object) ['seeder' => 'reference', 'version' => ReferenceDataSeeder::VERSION, 'environment' => 'testing'], $runs->first());
    }

    #[Test]
    public function changed_reference_data_without_a_new_version_is_refused(): void
    {
        $this->platform()->table('seed_runs')->insert([
            'seeder' => 'reference', 'version' => ReferenceDataSeeder::VERSION, 'checksum' => str_repeat('0', 64), 'environment' => 'testing',
        ]);

        $this->expectException(ReferenceDataChanged::class);
        $this->runSeeder(ReferenceDataSeeder::class);
    }

    #[Test]
    public function reference_data_may_be_seeded_in_production(): void
    {
        $this->inProduction();
        $this->runSeeder(ReferenceDataSeeder::class);

        $this->assertSame(1, $this->platform()->table('feature_flags')->count());
    }

    #[Test]
    public function development_seeders_refuse_production(): void
    {
        $this->inProduction();

        $this->expectException(SeedingRefused::class);
        $this->runSeeder(DemoTenantsSeeder::class);
    }

    #[Test]
    public function the_database_seeder_in_production_seeds_reference_data_only(): void
    {
        $this->inProduction();
        $this->runSeeder(DatabaseSeeder::class);

        $this->assertSame(1, $this->platform()->table('feature_flags')->count());
        $this->assertSame(0, $this->platform()->table('tenants')->count());
    }

    #[Test]
    public function demo_tenants_are_seeded_idempotently_and_isolated(): void
    {
        $this->runSeeder(DatabaseSeeder::class);
        $this->runSeeder(DatabaseSeeder::class);

        $tenants = $this->platform()->table('tenants')->orderBy('slug')->get(['id', 'slug', 'public_id']);
        $this->assertSame(['demo-alpha', 'demo-beta'], $tenants->pluck('slug')->all());
        foreach ($tenants as $tenant) {
            $this->assertTrue(PublicId::isValid(is_string($tenant->public_id) ? $tenant->public_id : ''));
        }

        $alpha = $this->platform()->table('tenants')->where('slug', 'demo-alpha')->value('id');
        $this->assertIsInt($alpha);
        $context = $this->app->make(TenantContext::class);
        $context->set($alpha);
        $visible = $this->app->make(TenantDatabase::class)->transaction(
            fn (): array => [DB::table('tenant_modules')->distinct()->pluck('tenant_id')->all(), DB::table('tenant_settings')->distinct()->pluck('tenant_id')->all()],
        );
        $context->clear();

        $this->assertSame([[$alpha], [$alpha]], $visible);
        $this->assertGreaterThan(0, $this->platform()->table('tenant_modules')->where('tenant_id', $alpha)->count());
    }

    #[Test]
    public function the_tenant_factory_creates_valid_distinct_synthetic_tenants(): void
    {
        $factory = new TenantFactory($this->platform());
        $ids = array_map(static fn (): int => $factory->create(), range(1, 20));

        $this->assertCount(20, array_unique($ids));
        $this->assertSame(20, $this->platform()->table('tenants')->where('slug', 'like', 'test-%')->count());
        $this->assertSame(['alpha'], [$this->platform()->table('tenants')->where('id', $factory->create(['slug' => 'alpha']))->value('slug')]);
    }

    #[Test]
    public function tenant_owned_factories_write_into_the_given_tenant_only(): void
    {
        $tenants = new TenantFactory($this->platform());
        $a = $tenants->create();
        $b = $tenants->create();

        (new TenantSettingFactory($this->platform(), $a))->create(['key' => 'delivery.window']);
        (new TenantSettingFactory($this->platform(), $a))->create();

        $this->assertSame(2, $this->platform()->table('tenant_settings')->where('tenant_id', $a)->count());
        $this->assertSame(0, $this->platform()->table('tenant_settings')->where('tenant_id', $b)->count());
    }
}
