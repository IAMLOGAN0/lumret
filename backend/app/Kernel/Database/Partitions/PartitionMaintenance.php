<?php

declare(strict_types=1);

namespace App\Kernel\Database\Partitions;

use Carbon\CarbonImmutable;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\QueryException;

/**
 * Creates monthly partitions ahead and drops partitions past their retention for every table registered in
 * `partitioned_tables` (docs/DATA_MODEL.md §4). Runs as the platform role through the owner's SECURITY DEFINER
 * functions; a failing table is reported and does not stop the others.
 */
final readonly class PartitionMaintenance
{
    public function __construct(private ConnectionInterface $platform) {}

    /**
     * @return list<PartitionResult>
     */
    public function run(CarbonImmutable $today): array
    {
        $date = $today->utc()->toDateString();
        $results = [];

        foreach ($this->platform->table('partitioned_tables')->orderBy('table_name')->get(['table_name', 'months_ahead']) as $row) {
            $table = is_string($row->table_name) ? $row->table_name : '';
            $monthsAhead = is_numeric($row->months_ahead) ? (int) $row->months_ahead : 0;

            try {
                $created = $this->names($this->platform->select(
                    'select name from lumret_ensure_partitions(?, ?, ?) as name',
                    [$table, $date, $monthsAhead + 1],
                ));
                $dropped = $this->names($this->platform->select(
                    'select name from lumret_drop_expired_partitions(?, ?) as name',
                    [$table, $date],
                ));
                $results[] = PartitionResult::ok($table, $created, $dropped);
            } catch (QueryException $e) {
                $results[] = PartitionResult::failed($table, $e->getPrevious()?->getMessage() ?? $e->getMessage());
            }
        }

        return $results;
    }

    /**
     * @param  array<array-key, mixed>  $rows
     * @return list<string>
     */
    private function names(array $rows): array
    {
        $names = [];
        foreach ($rows as $row) {
            $name = is_object($row) ? (((array) $row)['name'] ?? null) : null;
            if (is_string($name)) {
                $names[] = $name;
            }
        }

        return $names;
    }
}
