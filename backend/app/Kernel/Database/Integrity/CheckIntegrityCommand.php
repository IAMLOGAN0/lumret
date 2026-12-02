<?php

declare(strict_types=1);

namespace App\Kernel\Database\Integrity;

use App\Kernel\Database\RlsAudit;
use Illuminate\Console\Command;
use Illuminate\Database\DatabaseManager;
use Psr\Log\LoggerInterface;

/**
 * Nightly data-integrity check (scheduled in routes/console.php): schema rules, row-level security and data
 * invariants. Exit code 1 on any violation. Output and log contain table/constraint names only.
 */
final class CheckIntegrityCommand extends Command
{
    protected $signature = 'lumret:db:integrity';

    protected $description = 'Check schema rules, row-level security and data invariants';

    public function handle(DatabaseManager $db, LoggerInterface $logger): int
    {
        $platform = $db->connection('pgsql_platform');
        $violations = [
            ...(new SchemaRules($platform))->violations(),
            ...(new RlsAudit($platform))->violations(),
            ...(new DataInvariants($platform))->violations(),
        ];

        if ($violations === []) {
            $this->info('Database integrity: OK');
            $logger->info('database integrity ok');

            return self::SUCCESS;
        }

        foreach ($violations as $violation) {
            $this->error($violation);
        }
        $logger->error('database integrity violations', ['violations' => $violations]);

        return self::FAILURE;
    }
}
