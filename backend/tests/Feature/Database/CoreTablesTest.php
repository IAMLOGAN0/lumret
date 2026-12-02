<?php

declare(strict_types=1);

namespace Tests\Feature\Database;

use App\Kernel\Database\TenantDatabase;
use App\Kernel\Ids\PublicId;
use App\Kernel\Tenancy\TenantContext;
use Closure;
use Illuminate\Database\Connection;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\RefreshDatabaseAsOwner;
use Tests\TestCase;

/**
 * Phase 02 core tables (docs/DATA_MODEL.md §5) against the real roles. Rows are committed through the platform
 * role (as platform jobs will), so this test does not wrap transactions and truncates the tables afterwards.
 */
final class CoreTablesTest extends TestCase
{
    use RefreshDatabaseAsOwner;

    /** @var list<string> */
    protected array $connectionsToTransact = [];

    private int $alpha;

    private int $beta;

    protected function setUp(): void
    {
        parent::setUp();

        $this->truncate();
        $this->alpha = $this->tenant('alpha');
        $this->beta = $this->tenant('beta');
    }

    protected function tearDown(): void
    {
        $this->truncate();
        parent::tearDown();
    }

    private function truncate(): void
    {
        DB::connection('pgsql_owner')->statement(
            'truncate tenants, tenant_modules, tenant_settings, feature_flags, tenant_feature_flags,
                      audit_events, outbox_messages, seed_runs restart identity cascade',
        );
    }

    private function platform(): Connection
    {
        return DB::connection('pgsql_platform');
    }

    private function tenant(string $slug, string $status = 'active'): int
    {
        return $this->platform()->table('tenants')->insertGetId([
            'public_id' => PublicId::generate(),
            'slug' => $slug,
            'name' => ucfirst($slug).' Ltd',
            'status' => $status,
        ]);
    }

    /**
     * @template T
     *
     * @param  Closure(): T  $callback
     * @return T
     */
    private function asTenant(int $tenantId, Closure $callback): mixed
    {
        $context = $this->app->make(TenantContext::class);
        $context->clear();
        $context->set($tenantId);

        try {
            return $this->app->make(TenantDatabase::class)->transaction($callback);
        } finally {
            $context->clear();
        }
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
    public function the_application_sees_only_its_own_tenant_row(): void
    {
        $this->assertSame(0, DB::table('tenants')->count());
        $this->assertSame(['alpha'], $this->asTenant($this->alpha, fn (): array => DB::table('tenants')->pluck('slug')->all()));
    }

    #[Test]
    public function tenant_defaults_and_constraints(): void
    {
        $row = $this->platform()->table('tenants')->where('id', $this->alpha)->first(['status', 'sending_paused', 'default_locale', 'timezone']);
        $this->assertEquals((object) ['status' => 'active', 'sending_paused' => false, 'default_locale' => 'cs', 'timezone' => 'Europe/Prague'], $row);

        $this->assertTrue($this->denied(fn () => $this->tenant('ALPHA')), 'slug is unique case-insensitively');
        $this->assertTrue($this->denied(fn () => $this->tenant('gamma', 'deleted')), 'status allowed values');
        $this->assertTrue($this->denied(fn () => $this->platform()->table('tenants')->insert(
            ['public_id' => 'not-a-token', 'slug' => 'delta', 'name' => 'Delta'],
        )), 'public_id shape');
        $this->assertTrue($this->denied(fn () => $this->platform()->table('tenants')->insert(
            ['public_id' => PublicId::generate(), 'slug' => 'epsilon', 'name' => 'Epsilon', 'default_locale' => 'fr'],
        )), 'locale allowed values');
        $this->assertTrue($this->denied(fn () => $this->platform()->table('tenants')->insert(
            ['public_id' => PublicId::generate(), 'slug' => 'Not A Slug', 'name' => 'Zeta'],
        )), 'slug shape');
    }

    #[Test]
    public function the_application_cannot_create_or_delete_tenants(): void
    {
        $this->assertTrue($this->denied(fn () => $this->asTenant($this->alpha, fn () => DB::table('tenants')->insert(
            ['public_id' => PublicId::generate(), 'slug' => 'rogue', 'name' => 'Rogue'],
        ))));
        $this->assertTrue($this->denied(fn () => $this->asTenant($this->alpha, fn () => DB::table('tenants')->where('id', $this->alpha)->delete())));
    }

    #[Test]
    public function settings_and_modules_are_unique_per_tenant_and_isolated(): void
    {
        $this->asTenant($this->alpha, function (): void {
            DB::table('tenant_settings')->insert(['tenant_id' => $this->alpha, 'key' => 'delivery.window', 'value' => '{"from":"08:00"}']);
            DB::table('tenant_modules')->insert(['tenant_id' => $this->alpha, 'module' => 'cases']);
        });
        $this->asTenant($this->beta, function (): void {
            DB::table('tenant_settings')->insert(['tenant_id' => $this->beta, 'key' => 'delivery.window', 'value' => '{"from":"09:00"}']);
        });

        $this->assertSame(['{"from": "08:00"}'], $this->asTenant($this->alpha, fn (): array => DB::table('tenant_settings')->pluck('value')->all()));
        $this->assertSame([], $this->asTenant($this->beta, fn (): array => DB::table('tenant_modules')->pluck('module')->all()));

        $this->assertTrue($this->denied(fn () => $this->asTenant($this->alpha, fn () => DB::table('tenant_settings')->insert(
            ['tenant_id' => $this->alpha, 'key' => 'delivery.window', 'value' => '{}'],
        ))), 'duplicate key per tenant');
        $this->assertTrue($this->denied(fn () => $this->asTenant($this->alpha, fn () => DB::table('tenant_modules')->insert(
            ['tenant_id' => $this->alpha, 'module' => 'Bad Module'],
        ))), 'module shape');
    }

    #[Test]
    public function tenant_rows_require_an_existing_tenant(): void
    {
        $this->assertTrue($this->denied(fn () => $this->platform()->table('tenant_settings')->insert(
            ['tenant_id' => 999_999, 'key' => 'x', 'value' => '{}'],
        )));
    }

    #[Test]
    public function feature_flags_are_platform_owned_with_tenant_overrides(): void
    {
        $flag = $this->platform()->table('feature_flags')->insertGetId(['key' => 'self_service_signup', 'description' => 'DEC-005']);

        $this->assertSame(['self_service_signup'], DB::table('feature_flags')->pluck('key')->all(), 'the application reads flags');
        $this->assertTrue($this->denied(fn () => DB::table('feature_flags')->insert(['key' => 'rogue', 'description' => 'x'])), 'but cannot define them');

        $this->asTenant($this->alpha, fn () => DB::table('tenant_feature_flags')->insert(
            ['tenant_id' => $this->alpha, 'feature_flag_id' => $flag, 'enabled' => true],
        ));
        $this->assertSame(0, $this->asTenant($this->beta, fn (): int => DB::table('tenant_feature_flags')->count()));
        $this->assertTrue($this->denied(fn () => $this->asTenant($this->alpha, fn () => DB::table('tenant_feature_flags')->insert(
            ['tenant_id' => $this->alpha, 'feature_flag_id' => 999_999, 'enabled' => true],
        ))), 'unknown flag');
    }

    #[Test]
    public function audit_events_are_append_only_and_tenant_scoped(): void
    {
        $this->asTenant($this->alpha, fn () => DB::table('audit_events')->insert(
            ['tenant_id' => $this->alpha, 'actor_type' => 'user', 'actor_id' => 7, 'action' => 'settings.updated', 'changes' => '{"key":"delivery.window"}'],
        ));
        $this->platform()->table('audit_events')->insert(['tenant_id' => null, 'actor_type' => 'platform', 'action' => 'tenant.created']);

        $this->assertSame(['settings.updated'], $this->asTenant($this->alpha, fn (): array => DB::table('audit_events')->pluck('action')->all()));
        $this->assertSame([], $this->asTenant($this->beta, fn (): array => DB::table('audit_events')->pluck('action')->all()));
        $this->assertSame(2, $this->platform()->table('audit_events')->count(), 'platform events are visible to the platform only');

        $this->assertTrue($this->denied(fn () => $this->asTenant($this->alpha, fn () => DB::table('audit_events')->update(['action' => 'tampered']))));
        $this->assertTrue($this->denied(fn () => $this->asTenant($this->alpha, fn () => DB::table('audit_events')->delete())));
        $this->assertTrue($this->denied(fn () => $this->platform()->table('audit_events')->delete()));
        $this->assertTrue($this->denied(fn () => $this->asTenant($this->alpha, fn () => DB::table('audit_events')->insert(
            ['tenant_id' => $this->alpha, 'actor_type' => 'robot', 'action' => 'x'],
        ))), 'actor type allowed values');
    }

    #[Test]
    public function partitions_are_reachable_only_through_the_partitioned_table(): void
    {
        $this->assertSame('p', DB::connection('pgsql_owner')->scalar("select relkind from pg_class where relname = 'audit_events'"));
        $this->assertTrue($this->denied(fn () => $this->asTenant($this->alpha, fn (): int => DB::table('audit_events_default')->count())));
    }

    #[Test]
    public function outbox_messages_are_written_by_the_application_and_published_by_the_platform(): void
    {
        $id = $this->asTenant($this->alpha, fn (): int => DB::table('outbox_messages')->insertGetId(
            ['tenant_id' => $this->alpha, 'event_type' => 'tenancy.settings_changed', 'payload' => '{"key":"delivery.window"}'],
        ));

        $this->assertTrue($this->denied(fn () => $this->asTenant($this->alpha, fn () => DB::table('outbox_messages')->where('id', $id)->update(['published_at' => now()]))));
        $this->assertSame(1, $this->platform()->table('outbox_messages')->where('id', $id)->update(['published_at' => now(), 'attempts' => 1]));
        $this->assertTrue($this->denied(fn () => $this->platform()->table('outbox_messages')->where('id', $id)->update(['attempts' => -1])));
    }

    #[Test]
    public function seed_runs_are_not_visible_to_the_application(): void
    {
        $this->assertTrue($this->denied(fn (): int => DB::table('seed_runs')->count()));

        $this->platform()->table('seed_runs')->insert(['seeder' => 'reference', 'version' => '1', 'checksum' => str_repeat('a', 64), 'environment' => 'testing']);
        $this->assertTrue($this->denied(fn () => $this->platform()->table('seed_runs')->insert(
            ['seeder' => 'reference', 'version' => '1', 'checksum' => str_repeat('b', 64), 'environment' => 'testing'],
        )), 'one run per seeder version');
    }
}
