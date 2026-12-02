<?php

declare(strict_types=1);

namespace Tests\Feature\Database;

use App\Kernel\Database\Conventions;
use App\Kernel\Database\Rls;
use App\Kernel\Database\RlsAudit;
use App\Kernel\Database\TenantDatabase;
use App\Kernel\Tenancy\TenantContext;
use App\Kernel\Tenancy\TenantContextMissing;
use Closure;
use Illuminate\Database\Connection;
use Illuminate\Database\QueryException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\RefreshDatabaseAsOwner;
use Tests\TestCase;

/**
 * Row-level security against the real roles (docs/DATA_MODEL.md §2–§3, SEC-XT-11).
 *
 * Each role has its own connection, so fixtures must be committed: this test does not wrap transactions and
 * creates/drops its fixture tables as the schema owner.
 */
final class RowLevelSecurityTest extends TestCase
{
    use RefreshDatabaseAsOwner;

    /** @var list<string> */
    protected array $connectionsToTransact = [];

    private const string TABLE = 'rls_probe_items';

    protected function setUp(): void
    {
        parent::setUp();

        $this->dropFixtures();
        Schema::connection('pgsql_owner')->create(self::TABLE, function (Blueprint $table): void {
            Conventions::tenantKeys($table);
            $table->text('label');
        });
        foreach (Rls::enableTenantIsolationSql(self::TABLE) as $sql) {
            $this->owner()->statement($sql);
        }

        $this->platform()->table(self::TABLE)->insert([
            ['tenant_id' => 1, 'label' => 'a1'],
            ['tenant_id' => 1, 'label' => 'b1'],
            ['tenant_id' => 2, 'label' => 'c2'],
        ]);
    }

    protected function tearDown(): void
    {
        $this->dropFixtures();
        parent::tearDown();
    }

    private function dropFixtures(): void
    {
        $this->owner()->statement('drop table if exists rls_probe_items, rls_probe_unprotected, rls_probe_unforced');
    }

    private function owner(): Connection
    {
        return DB::connection('pgsql_owner');
    }

    private function platform(): Connection
    {
        return DB::connection('pgsql_platform');
    }

    /**
     * Runs $callback as the application role inside a transaction with tenant context $tenantId.
     *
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

    /**
     * @return list<string>
     */
    private function labels(): array
    {
        /** @var list<string> */
        return DB::table(self::TABLE)->orderBy('label')->pluck('label')->all();
    }

    #[Test]
    public function the_application_role_cannot_bypass_row_level_security(): void
    {
        $role = DB::selectOne('select current_user as name, rolsuper, rolbypassrls from pg_roles where rolname = current_user');

        $this->assertEquals((object) ['name' => 'lumret_app', 'rolsuper' => false, 'rolbypassrls' => false], $role);
    }

    #[Test]
    public function without_tenant_context_the_application_sees_zero_rows(): void
    {
        $this->assertSame([], $this->labels());
        $this->assertSame(0, DB::table(self::TABLE)->count());
    }

    #[Test]
    public function with_tenant_context_the_application_sees_only_that_tenant(): void
    {
        $this->assertSame(['a1', 'b1'], $this->asTenant(1, fn (): array => $this->labels()));
        $this->assertSame(['c2'], $this->asTenant(2, fn (): array => $this->labels()));
    }

    #[Test]
    public function the_context_is_local_to_the_transaction(): void
    {
        $this->asTenant(1, fn (): array => $this->labels());

        // Same pooled connection, transaction finished: the setting is gone.
        $this->assertSame([], $this->labels());
        $this->assertEquals(
            (object) ['v' => ''],
            DB::selectOne("select coalesce(current_setting('app.tenant_id', true), '') as v"),
        );
    }

    #[Test]
    public function a_tenant_cannot_write_rows_of_another_tenant(): void
    {
        $this->expectException(QueryException::class);
        $this->expectExceptionMessage('row-level security');

        $this->asTenant(1, fn (): bool => DB::table(self::TABLE)->insert(['tenant_id' => 2, 'label' => 'forged']));
    }

    #[Test]
    public function a_tenant_cannot_move_its_rows_to_another_tenant(): void
    {
        $this->expectException(QueryException::class);
        $this->expectExceptionMessage('row-level security');

        $this->asTenant(1, fn (): int => DB::table(self::TABLE)->where('label', 'a1')->update(['tenant_id' => 2]));
    }

    #[Test]
    public function foreign_rows_are_invisible_to_update_and_delete(): void
    {
        $affected = $this->asTenant(1, fn (): array => [
            DB::table(self::TABLE)->where('label', 'c2')->update(['label' => 'hijacked']),
            DB::table(self::TABLE)->where('label', 'c2')->delete(),
        ]);

        $this->assertSame([0, 0], $affected);
        $this->assertSame(['a1', 'b1', 'c2'], $this->platform()->table(self::TABLE)->orderBy('label')->pluck('label')->all());
    }

    #[Test]
    public function the_platform_role_sees_all_tenants(): void
    {
        $this->assertSame(3, $this->platform()->table(self::TABLE)->count());
    }

    #[Test]
    public function a_tenant_transaction_without_context_fails_closed(): void
    {
        $this->app->make(TenantContext::class)->clear();

        $this->expectException(TenantContextMissing::class);
        $this->app->make(TenantDatabase::class)->transaction(fn (): int => DB::table(self::TABLE)->count());
    }

    #[Test]
    public function the_application_role_has_no_ddl_and_no_access_to_the_migration_ledger(): void
    {
        $denied = 0;
        foreach (['create table app_probe (id bigint)', 'select count(*) from migrations'] as $sql) {
            try {
                DB::statement($sql);
            } catch (QueryException) {
                $denied++;
            }
        }

        $this->assertSame(2, $denied);
    }

    #[Test]
    public function every_tenant_table_of_the_migrated_schema_has_row_level_security(): void
    {
        $this->assertSame([], $this->app->make(RlsAudit::class)->violations());
    }

    #[Test]
    public function the_audit_reports_a_tenant_table_without_row_level_security(): void
    {
        Schema::connection('pgsql_owner')->create('rls_probe_unprotected', function (Blueprint $table): void {
            Conventions::tenantKeys($table);
        });
        Schema::connection('pgsql_owner')->create('rls_probe_unforced', function (Blueprint $table): void {
            Conventions::tenantKeys($table);
        });
        $this->owner()->statement('alter table rls_probe_unforced enable row level security');

        $violations = $this->app->make(RlsAudit::class)->violations();

        $this->assertContains('rls_probe_unprotected: row level security not enabled', $violations);
        $this->assertContains('rls_probe_unprotected: policy tenant_isolation missing', $violations);
        $this->assertContains('rls_probe_unforced: row level security not forced', $violations);
        $this->assertContains('rls_probe_unforced: policy platform_access missing', $violations);
        $this->assertNotContains('rls_probe_unforced: row level security not enabled', $violations);
    }
}
