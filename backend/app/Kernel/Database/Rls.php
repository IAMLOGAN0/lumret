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

    public const string USER_SETTING = 'app.user_id';

    /**
     * The signed-in user of the current transaction (DEC-020): `null` when unset, so comparisons are never true.
     */
    public const string CURRENT_USER_SQL = "nullif(current_setting('app.user_id', true), '')::bigint";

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
        return self::isolationSql('tenant_isolation', $table, $column, self::CURRENT_TENANT_SQL);
    }

    /**
     * @return list<string>
     */
    public static function disableTenantIsolationSql(string $table): array
    {
        return self::disableSql('tenant_isolation', $table);
    }

    /**
     * Global, user-owned tables (users and their credentials): rows of the signed-in user only (DEC-020).
     */
    public static function enableUserIsolation(string $table, string $column = 'user_id'): void
    {
        foreach (self::enableUserIsolationSql($table, $column) as $sql) {
            DB::statement($sql);
        }
    }

    public static function disableUserIsolation(string $table): void
    {
        foreach (self::disableUserIsolationSql($table) as $sql) {
            DB::statement($sql);
        }
    }

    /**
     * @param  string  $column  `user_id`, or `id` for the table `users`
     * @return list<string>
     */
    public static function enableUserIsolationSql(string $table, string $column = 'user_id'): array
    {
        return self::isolationSql('user_isolation', $table, $column, self::CURRENT_USER_SQL);
    }

    /**
     * @return list<string>
     */
    public static function disableUserIsolationSql(string $table): array
    {
        return self::disableSql('user_isolation', $table);
    }

    /**
     * @return list<string>
     */
    private static function isolationSql(string $policy, string $table, string $column, string $current): array
    {
        $t = Ddl::identifier($table);
        $condition = sprintf('%s = %s', Ddl::identifier($column), $current);

        return [
            "alter table {$t} enable row level security",
            "alter table {$t} force row level security",
            "create policy {$policy} on {$t} using ({$condition}) with check ({$condition})",
            sprintf('create policy platform_access on %s to %s using (true) with check (true)', $t, self::PLATFORM_ROLE),
        ];
    }

    /**
     * @return list<string>
     */
    private static function disableSql(string $policy, string $table): array
    {
        $t = Ddl::identifier($table);

        return [
            "drop policy if exists platform_access on {$t}",
            "drop policy if exists {$policy} on {$t}",
            "alter table {$t} no force row level security",
            "alter table {$t} disable row level security",
        ];
    }
}
