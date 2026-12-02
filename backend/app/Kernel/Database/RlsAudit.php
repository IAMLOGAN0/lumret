<?php

declare(strict_types=1);

namespace App\Kernel\Database;

use Illuminate\Database\ConnectionInterface;

/**
 * Finds tenant tables without complete row-level security (docs/DATA_MODEL.md §3). Run by the test suite in CI,
 * so a migration that forgets RLS fails the build.
 *
 * A tenant table is any ordinary or partitioned table in `public` with a `tenant_id` column, plus the root
 * table `tenants`. Each must have RLS enabled and forced, and both policies `tenant_isolation` (reading
 * `app.tenant_id`) and `platform_access`.
 */
final readonly class RlsAudit
{
    public function __construct(private ConnectionInterface $db) {}

    /**
     * @return list<string> one line per problem, e.g. "invitations: row level security not forced"; empty = OK
     */
    public function violations(): array
    {
        return [
            ...$this->scoped('tenant_isolation', 'app.tenant_id', "c.relname = 'tenants' or exists (select 1 from pg_attribute a where a.attrelid = c.oid and a.attname = 'tenant_id' and not a.attisdropped)"),
            ...$this->scoped('user_isolation', 'app.user_id', "c.relname = 'users' or (exists (select 1 from pg_attribute a where a.attrelid = c.oid and a.attname = 'user_id' and not a.attisdropped) and not exists (select 1 from pg_attribute a where a.attrelid = c.oid and a.attname = 'tenant_id' and not a.attisdropped))"),
            ...$this->accessiblePartitions(),
        ];
    }

    /**
     * Tables selected by $scope must have RLS enabled + forced, the isolation policy reading $setting, and
     * platform_access. Tenant tables: `tenant_id` (+ `tenants`). User tables: `user_id` without `tenant_id` (+ `users`).
     *
     * @return list<string>
     */
    private function scoped(string $policy, string $setting, string $scope): array
    {
        $tables = $this->db->select(
            "select c.relname as name, c.relrowsecurity as enabled, c.relforcerowsecurity as forced,
                    coalesce((select bool_or(p.polname = ?
                                             and pg_get_expr(p.polqual, p.polrelid) like ?
                                             and pg_get_expr(p.polwithcheck, p.polrelid) like ?)
                                from pg_policy p where p.polrelid = c.oid), false) as has_isolation,
                    coalesce((select bool_or(p.polname = 'platform_access')
                                from pg_policy p where p.polrelid = c.oid), false) as has_platform
               from pg_class c
               join pg_namespace n on n.oid = c.relnamespace
              where n.nspname = 'public'
                and c.relkind in ('r', 'p')
                and not c.relispartition
                and ({$scope})
              order by c.relname",
            [$policy, "%{$setting}%", "%{$setting}%"],
        );

        $violations = [];
        foreach ($tables as $table) {
            $row = (array) $table;
            $name = is_string($row['name'] ?? null) ? $row['name'] : '?';
            $checks = [
                'enabled' => 'row level security not enabled',
                'forced' => 'row level security not forced',
                'has_isolation' => "policy {$policy} missing",
                'has_platform' => 'policy platform_access missing',
            ];
            foreach ($checks as $column => $problem) {
                if (($row[$column] ?? false) !== true) {
                    $violations[] = "{$name}: {$problem}";
                }
            }
        }

        return $violations;
    }

    /**
     * @return list<string>
     */
    private function accessiblePartitions(): array
    {
        $violations = [];
        // A partition queried directly does not apply its parent's policies, so no role may read or write it.
        $partitions = $this->db->select(
            "select c.relname as name
               from pg_class c
               join pg_namespace n on n.oid = c.relnamespace
              where n.nspname = 'public' and c.relispartition
                and exists (select 1 from unnest(array['lumret_app', 'lumret_platform', 'lumret_readonly']) as r(role)
                             where exists (select 1 from pg_roles where rolname = r.role)
                               and has_table_privilege(r.role, c.oid, 'select,insert,update,delete,truncate'))
              order by c.relname",
        );
        foreach ($partitions as $partition) {
            $name = ((array) $partition)['name'] ?? '?';
            $violations[] = (is_string($name) ? $name : '?').': partition directly accessible';
        }

        return $violations;
    }
}
