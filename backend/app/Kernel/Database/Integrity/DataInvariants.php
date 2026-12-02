<?php

declare(strict_types=1);

namespace App\Kernel\Database\Integrity;

use App\Kernel\Database\Ddl;
use Illuminate\Database\ConnectionInterface;

/**
 * Invariants over the data itself, run nightly as the platform role (sees every tenant through `platform_access`).
 * Each module adds its invariants here as its tables arrive (TESTING_STRATEGY §1 "Data integrity").
 */
final readonly class DataInvariants
{
    public function __construct(private ConnectionInterface $platform) {}

    /**
     * @return list<string> one line per violation; empty = OK
     */
    public function violations(): array
    {
        $violations = [];

        // Orphans: a constraint added NOT VALID was never checked against existing rows.
        foreach ($this->platform->select(
            "select c.relname || '.' || k.conname as name
               from pg_constraint k join pg_class c on c.oid = k.conrelid
              where c.relnamespace = 'public'::regnamespace and not k.convalidated
              order by 1",
        ) as $row) {
            $violations[] = $this->name($row).': constraint not validated (existing rows unchecked)';
        }

        // Rows in a default partition mean partition maintenance fell behind; they block their month (DATA_MODEL §4).
        foreach ($this->platform->table('partitioned_tables')->orderBy('table_name')->pluck('table_name') as $table) {
            if (! is_string($table)) {
                continue;
            }
            $count = $this->platform->scalar(sprintf(
                'select count(*) from %s where tableoid = to_regclass(?)',
                Ddl::identifier($table),
            ), ["{$table}_default"]);
            if (is_int($count) && $count > 0) {
                $violations[] = "{$table}: {$count} row(s) in the default partition";
            }
        }

        $published = $this->platform->table('outbox_messages')->whereColumn('published_at', '<', 'occurred_at')->count();
        if ($published > 0) {
            $violations[] = "outbox_messages: {$published} row(s) published before they occurred";
        }

        return $violations;
    }

    private function name(mixed $row): string
    {
        $name = is_object($row) ? (((array) $row)['name'] ?? '?') : '?';

        return is_string($name) ? $name : '?';
    }
}
