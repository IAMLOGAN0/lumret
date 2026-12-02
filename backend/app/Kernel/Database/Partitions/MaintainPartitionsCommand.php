<?php

declare(strict_types=1);

namespace App\Kernel\Database\Partitions;

use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Database\DatabaseManager;
use Psr\Log\LoggerInterface;

/**
 * Daily partition maintenance (scheduled in routes/console.php). Exit code 1 when any table failed, so the
 * scheduler run is visible as failed; details go to the log (no personal data: table and partition names only).
 */
final class MaintainPartitionsCommand extends Command
{
    protected $signature = 'lumret:partitions:maintain';

    protected $description = 'Create monthly partitions ahead and drop partitions past their retention period';

    public function handle(DatabaseManager $db, LoggerInterface $logger): int
    {
        $maintenance = new PartitionMaintenance($db->connection('pgsql_platform'));
        $failed = false;

        foreach ($maintenance->run(CarbonImmutable::now('UTC')) as $result) {
            if ($result->hasFailed()) {
                $failed = true;
                $this->error("{$result->table}: failed — {$result->error}");
                $logger->error('partition maintenance failed', ['table' => $result->table, 'error' => $result->error]);

                continue;
            }

            $this->info(sprintf(
                '%s: ok (created: %s; dropped: %s)',
                $result->table,
                $result->created === [] ? 'none' : implode(', ', $result->created),
                $result->dropped === [] ? 'none' : implode(', ', $result->dropped),
            ));
            $logger->info('partition maintenance', ['table' => $result->table, 'created' => $result->created, 'dropped' => $result->dropped]);
        }

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
