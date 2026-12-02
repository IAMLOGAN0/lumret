<?php

declare(strict_types=1);

namespace App\Kernel\Database\Integrity;

use Illuminate\Database\ConnectionInterface;

/**
 * Structural rules every migrated table must satisfy (docs/DATA_MODEL.md §1, §8), checked on the catalog.
 * Laravel's framework tables keep their own shape and are exempt.
 */
final readonly class SchemaRules
{
    /** Framework tables (Laravel's shape, platform-level). */
    public const array FRAMEWORK_TABLES = ['migrations', 'jobs', 'job_batches', 'failed_jobs'];

    /** Tenant tables that also hold platform-level rows (tenant_id null), see DATA_MODEL §5.2. */
    public const array NULLABLE_TENANT_ID = ['audit_events', 'outbox_messages'];

    public function __construct(private ConnectionInterface $db) {}

    /**
     * @return list<string> one line per violation; empty = OK
     */
    public function violations(): array
    {
        $exempt = "array['".implode("','", self::FRAMEWORK_TABLES)."']";
        $nullable = "array['".implode("','", self::NULLABLE_TENANT_ID)."']";
        $tables = "c.relnamespace = 'public'::regnamespace and c.relkind in ('r', 'p') and not c.relispartition
                   and c.relname <> all ({$exempt})";

        $rules = [
            'no primary key' => "select c.relname as t from pg_class c
                                  where {$tables}
                                    and not exists (select 1 from pg_constraint k where k.conrelid = c.oid and k.contype = 'p')",

            'id is not generated always as identity' => "select c.relname as t from pg_class c
                                  join pg_attribute a on a.attrelid = c.oid and a.attname = 'id' and not a.attisdropped
                                  where {$tables} and a.attidentity <> 'a'",

            'tenant_id is nullable' => "select c.relname as t from pg_class c
                                  join pg_attribute a on a.attrelid = c.oid and a.attname = 'tenant_id' and not a.attisdropped
                                  where {$tables} and not a.attnotnull and c.relname <> all ({$nullable})",

            'tenant_id has no foreign key to tenants(id)' => "select c.relname as t from pg_class c
                                  join pg_attribute a on a.attrelid = c.oid and a.attname = 'tenant_id' and not a.attisdropped
                                  where {$tables}
                                    and not exists (select 1 from pg_constraint k
                                                     where k.conrelid = c.oid and k.contype = 'f'
                                                       and k.confrelid = 'public.tenants'::regclass and k.conkey = array[a.attnum])",

            'column uses timestamp without time zone' => "select c.relname || '.' || a.attname as t from pg_class c
                                  join pg_attribute a on a.attrelid = c.oid and a.attnum > 0 and not a.attisdropped
                                  where {$tables} and a.atttypid = 'timestamp'::regtype",

            'column uses json instead of jsonb' => "select c.relname || '.' || a.attname as t from pg_class c
                                  join pg_attribute a on a.attrelid = c.oid and a.attnum > 0 and not a.attisdropped
                                  where {$tables} and a.atttypid = 'json'::regtype",

            'foreign key without an index leading with its columns' => "select c.relname || '.' || k.conname as t
                                  from pg_constraint k join pg_class c on c.oid = k.conrelid
                                  where {$tables} and k.contype = 'f'
                                    and not exists (
                                        select 1 from pg_index x
                                         where x.indrelid = k.conrelid
                                           and (x.indkey::int2[])[0:array_length(k.conkey, 1) - 1] @> k.conkey
                                           and (x.indkey::int2[])[0:array_length(k.conkey, 1) - 1] <@ k.conkey)",

            'enum type (use text + check constraint)' => "select t.typname as t from pg_type t
                                  where t.typnamespace = 'public'::regnamespace and t.typtype = 'e'",
        ];

        $violations = [];
        foreach ($rules as $rule => $sql) {
            foreach ($this->db->select($sql.' order by 1') as $row) {
                $name = ((array) $row)['t'] ?? '?';
                $violations[] = (is_string($name) ? $name : '?').": {$rule}";
            }
        }

        return $violations;
    }
}
