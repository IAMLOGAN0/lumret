<?php

declare(strict_types=1);

namespace App\Kernel\Database\Integrity;

use Illuminate\Console\Command;
use Illuminate\Database\DatabaseManager;

/**
 * Writes database/schema/lumret.snapshot from the migrated schema. Run after adding a migration, then review and
 * commit the diff together with the migration.
 */
final class SchemaSnapshotCommand extends Command
{
    protected $signature = 'lumret:db:schema-snapshot';

    protected $description = 'Write the schema snapshot (database/schema/lumret.snapshot) from the migrated schema';

    public function handle(DatabaseManager $db): int
    {
        $path = database_path(SchemaSnapshot::PATH);
        file_put_contents($path, (new SchemaSnapshot($db->connection('pgsql_owner')))->generate());
        $this->info("Schema snapshot written to {$path} — review the diff and commit it with the migration.");

        return self::SUCCESS;
    }
}
