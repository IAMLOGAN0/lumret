<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Kernel\Seeding\ReferenceDataChanged;
use Illuminate\Database\Connection;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Platform reference data — the only seeder allowed in production. Idempotent: a version is applied once and
 * recorded in `seed_runs` with a checksum; changing the data requires a new VERSION (a changed checksum under an
 * applied version is refused, so environments never drift silently).
 */
final class ReferenceDataSeeder extends Seeder
{
    public const string NAME = 'reference';

    public const string VERSION = '1';

    /**
     * @return array{feature_flags: list<array{key: string, description: string, default_enabled: bool}>}
     */
    public static function data(): array
    {
        return [
            'feature_flags' => [
                // DEC-005: self-service sign-up is a possible future option, off by default.
                ['key' => 'self_service_signup', 'description' => 'Self-service tenant sign-up (DEC-005)', 'default_enabled' => false],
            ],
        ];
    }

    public function run(): void
    {
        $db = DB::connection('pgsql_platform');
        $checksum = hash('sha256', json_encode(self::data(), JSON_THROW_ON_ERROR));

        $db->transaction(function () use ($db, $checksum): void {
            // Serialises concurrent runs (e.g. two deploys) on this seeder.
            $db->select('select pg_advisory_xact_lock(hashtext(?))', ['seed:'.self::NAME]);

            $applied = $db->table('seed_runs')->where('seeder', self::NAME)->where('version', self::VERSION)->value('checksum');
            if ($applied !== null) {
                if ($applied !== $checksum) {
                    throw ReferenceDataChanged::withoutNewVersion(self::NAME, self::VERSION);
                }
                $this->command?->info('Reference data version '.self::VERSION.' already applied.');

                return;
            }

            $this->apply($db);
            $db->table('seed_runs')->insert([
                'seeder' => self::NAME,
                'version' => self::VERSION,
                'checksum' => $checksum,
                'environment' => (string) app()->environment(),
            ]);
            $this->command?->info('Reference data version '.self::VERSION.' applied.');
        });
    }

    private function apply(Connection $db): void
    {
        $db->table('feature_flags')->upsert(self::data()['feature_flags'], ['key'], ['description', 'default_enabled']);
    }
}
