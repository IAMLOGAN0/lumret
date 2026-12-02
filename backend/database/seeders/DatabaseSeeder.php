<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * `php artisan db:seed`: reference data everywhere; synthetic development data (demo tenants) everywhere except
 * production. Development seeders also refuse production on their own (DevelopmentSeeder).
 */
final class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(ReferenceDataSeeder::class);

        if (! app()->isProduction()) {
            $this->call(DemoTenantsSeeder::class);
        }
    }
}
