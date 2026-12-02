<?php

declare(strict_types=1);

namespace App\Kernel\Database\Integrity;

use Illuminate\Console\Command;
use Illuminate\Database\DatabaseManager;

/**
 * Writes database/schema/lumret.snapshot from the migrated schema (run after adding a migration, then review and
 * commit the diff with it). With --check it only compares and exits 1 on a difference (used by the restore drill).
 */
final class SchemaSnapshotCommand extends Command
{
    protected $signature = 'lumret:db:schema-snapshot {--check : Compare with the committed snapshot instead of writing it}';

    protected $description = 'Write (or --check) the schema snapshot database/schema/lumret.snapshot';

    public function handle(DatabaseManager $db): int
    {
        $path = database_path(SchemaSnapshot::PATH);
        $current = (new SchemaSnapshot($db->connection('pgsql_owner')))->generate();

        if ($this->option('check') === true) {
            if (file_get_contents($path) === $current) {
                $this->info('Schema matches the committed snapshot.');

                return self::SUCCESS;
            }
            $this->error('Schema differs from the committed snapshot '.$path);

            return self::FAILURE;
        }

        file_put_contents($path, $current);
        $this->info("Schema snapshot written to {$path} — review the diff and commit it with the migration.");

        return self::SUCCESS;
    }
}
