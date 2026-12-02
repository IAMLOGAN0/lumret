<?php

declare(strict_types=1);

namespace App\Kernel\Database;

use Illuminate\Support\Facades\DB;

/**
 * Row-level security for tenant-owned tables (docs/DATA_MODEL.md §3). Used by migrations.
 *
 * Two permissive policies per table:
 *   tenant_isolation — every role: rows of the tenant in `app.tenant_id` only; no context → no rows
 *   platform_access  — role lumret_platform only: all rows (named cross-tenant jobs)
 * `force` applies the policies to the table owner as well (a superuser still bypasses them).
 */
final class Rls
{
    public const string TENANT_SETTING = 'app.tenant_id';

    public const string PLATFORM_ROLE = 'lumret_platform';

    /**
     * The tenant id of the current transaction as SQL: `null` when unset, so comparisons are never true.
     */
    public const string CURRENT_TENANT_SQL = "nullif(current_setting('app.tenant_id', true), '')::bigint";

    public static function enableTenantIsolation(string $table, string $column = 'tenant_id'): void
    {
        foreach (self::enableTenantIsolationSql($table, $column) as $sql) {
            DB::statement($sql);
        }
    }

    public static function disableTenantIsolation(string $table): void
    {
        foreach (self::disableTenantIsolationSql($table) as $sql) {
            DB::statement($sql);
        }
    }

    /**
     * @param  string  $column  `tenant_id`, or `id` for the root table `tenants`
     * @return list<string>
     */
    public static function enableTenantIsolationSql(string $table, string $column = 'tenant_id'): array
    {
        $t = Ddl::identifier($table);
        $condition = sprintf('%s = %s', Ddl::identifier($column), self::CURRENT_TENANT_SQL);

        return [
            "alter table {$t} enable row level security",
            "alter table {$t} force row level security",
            "create policy tenant_isolation on {$t} using ({$condition}) with check ({$condition})",
            sprintf('create policy platform_access on %s to %s using (true) with check (true)', $t, self::PLATFORM_ROLE),
        ];
    }

    /**
     * @return list<string>
     */
    public static function disableTenantIsolationSql(string $table): array
    {
        $t = Ddl::identifier($table);

        return [
            "drop policy if exists platform_access on {$t}",
            "drop policy if exists tenant_isolation on {$t}",
            "alter table {$t} no force row level security",
            "alter table {$t} disable row level security",
        ];
    }
}
