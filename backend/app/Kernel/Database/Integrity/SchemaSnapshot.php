<?php

declare(strict_types=1);

namespace App\Kernel\Database\Integrity;

use Illuminate\Database\ConnectionInterface;

/**
 * A deterministic text description of the `public` schema: tables, columns, constraints, indexes, row-level
 * security, privileges of the application roles, functions and extensions. Committed as
 * `database/schema/lumret.snapshot`; a test fails when the migrated schema differs, so every schema change is
 * reviewed as a diff (docs/DATA_MODEL.md §8).
 *
 * Partitions are left out (their names follow the calendar); the partitioned parent and its partition key are in.
 */
final readonly class SchemaSnapshot
{
    public const string PATH = 'schema/lumret.snapshot';

    private const array ROLES = ['lumret_app', 'lumret_platform', 'lumret_readonly'];

    public function __construct(private ConnectionInterface $db) {}

    public function generate(): string
    {
        $lines = ['# LUMRET schema snapshot — regenerate with: php artisan lumret:db:schema-snapshot (review the diff)'];

        $tables = "c.relnamespace = 'public'::regnamespace and c.relkind in ('r', 'p') and not c.relispartition";

        foreach ($this->db->select("select c.relname as t, c.relkind as k, coalesce(pg_get_partkeydef(c.oid), '') as part,
                                           c.relrowsecurity as rls, c.relforcerowsecurity as forced
                                      from pg_class c where {$tables} order by 1") as $row) {
            $r = (array) $row;
            $lines[] = sprintf('table %s%s rls=%s force=%s', $this->s($r['t']), $r['k'] === 'p' ? ' partition by '.$this->s($r['part']) : '', $this->b($r['rls']), $this->b($r['forced']));
        }

        foreach ($this->db->select("select c.relname as t, a.attname as col, format_type(a.atttypid, a.atttypmod) as type,
                                           a.attnotnull as nn, a.attidentity as ident,
                                           coalesce(pg_get_expr(d.adbin, d.adrelid), '') as def
                                      from pg_class c
                                      join pg_attribute a on a.attrelid = c.oid and a.attnum > 0 and not a.attisdropped
                                      left join pg_attrdef d on d.adrelid = c.oid and d.adnum = a.attnum
                                     where {$tables} order by 1, a.attnum") as $row) {
            $r = (array) $row;
            $lines[] = sprintf(
                'column %s.%s %s%s%s%s',
                $this->s($r['t']), $this->s($r['col']), $this->s($r['type']),
                $r['nn'] === true ? ' not null' : '',
                $r['ident'] === 'a' ? ' identity always' : ($r['ident'] === 'd' ? ' identity by default' : ''),
                $this->s($r['def']) !== '' ? ' default '.$this->s($r['def']) : '',
            );
        }

        foreach ($this->db->select("select c.relname as t, k.conname as name, pg_get_constraintdef(k.oid) as def
                                      from pg_constraint k join pg_class c on c.oid = k.conrelid
                                     where {$tables} order by 1, 2") as $row) {
            $r = (array) $row;
            $lines[] = sprintf('constraint %s.%s %s', $this->s($r['t']), $this->s($r['name']), $this->s($r['def']));
        }

        foreach ($this->db->select("select c.relname as t, i.relname as name, pg_get_indexdef(i.oid) as def
                                      from pg_index x
                                      join pg_class c on c.oid = x.indrelid
                                      join pg_class i on i.oid = x.indexrelid
                                     where {$tables} order by 1, 2") as $row) {
            $r = (array) $row;
            $lines[] = sprintf('index %s.%s %s', $this->s($r['t']), $this->s($r['name']), $this->s($r['def']));
        }

        foreach ($this->db->select("select c.relname as t, p.polname as name, p.polcmd as cmd, p.polpermissive as permissive,
                                           coalesce((select string_agg(case when r = 0 then 'public' else r::regrole::text end, ',' order by 1)
                                                       from unnest(p.polroles) as r), '') as roles,
                                           coalesce(pg_get_expr(p.polqual, p.polrelid), '') as qual,
                                           coalesce(pg_get_expr(p.polwithcheck, p.polrelid), '') as chk
                                      from pg_policy p join pg_class c on c.oid = p.polrelid
                                     where {$tables} order by 1, 2") as $row) {
            $r = (array) $row;
            $lines[] = sprintf(
                'policy %s.%s cmd=%s permissive=%s roles=%s using (%s) check (%s)',
                $this->s($r['t']), $this->s($r['name']), $this->s($r['cmd']), $this->b($r['permissive']),
                $this->s($r['roles']), $this->s($r['qual']), $this->s($r['chk']),
            );
        }

        foreach ($this->db->select("select c.relname as t, c.oid::bigint as oid from pg_class c where {$tables} order by 1") as $row) {
            $r = (array) $row;
            foreach (self::ROLES as $role) {
                $privileges = [];
                foreach (['select', 'insert', 'update', 'delete', 'truncate'] as $privilege) {
                    if ($this->db->scalar(
                        'select exists (select 1 from pg_roles where rolname = ?) and has_table_privilege(?, ?::oid, ?)',
                        [$role, $role, $r['oid'], $privilege],
                    ) === true) {
                        $privileges[] = $privilege;
                    }
                }
                $lines[] = sprintf('grant %s.%s %s', $this->s($r['t']), $role, $privileges === [] ? 'none' : implode(',', $privileges));
            }
        }

        foreach ($this->db->select("select p.proname as name, pg_get_function_identity_arguments(p.oid) as args,
                                           p.prosecdef as definer, md5(p.prosrc) as body,
                                           coalesce(array_to_string(p.proconfig, ' '), '') as config,
                                           coalesce(array_to_string(p.proacl, ' '), '') as acl
                                      from pg_proc p
                                     where p.pronamespace = 'public'::regnamespace
                                       and not exists (select 1 from pg_depend d where d.objid = p.oid and d.deptype = 'e')
                                     order by 1, 2") as $row) {
            $r = (array) $row;
            $lines[] = sprintf(
                'function %s(%s) security_definer=%s config=[%s] acl=[%s] body_md5=%s',
                $this->s($r['name']), $this->s($r['args']), $this->b($r['definer']), $this->s($r['config']), $this->s($r['acl']), $this->s($r['body']),
            );
        }

        foreach ($this->db->select("select extname as name from pg_extension where extname <> 'plpgsql' order by 1") as $row) {
            $lines[] = 'extension '.$this->s(((array) $row)['name']);
        }

        return implode("\n", $lines)."\n";
    }

    private function s(mixed $value): string
    {
        return is_scalar($value) ? (string) $value : '';
    }

    private function b(mixed $value): string
    {
        return $value === true ? 'yes' : 'no';
    }
}
