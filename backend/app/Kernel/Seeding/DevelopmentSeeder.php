<?php

declare(strict_types=1);

namespace App\Kernel\Seeding;

use Illuminate\Database\Seeder;

/**
 * Base class for seeders that create synthetic development/test data (demo tenants, volume data). They refuse to
 * run in production, whichever way they are invoked (docs/DEVELOPMENT_RULES.md §6). Only reference data may be
 * seeded in production.
 */
abstract class DevelopmentSeeder extends Seeder
{
    /**
     * @param  array<array-key, mixed>  $parameters
     */
    public function __invoke(array $parameters = []): mixed
    {
        if (app()->isProduction()) {
            throw SeedingRefused::inProduction(static::class);
        }

        return parent::__invoke($parameters);
    }
}
