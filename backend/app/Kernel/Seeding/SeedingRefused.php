<?php

declare(strict_types=1);

namespace App\Kernel\Seeding;

use RuntimeException;

final class SeedingRefused extends RuntimeException
{
    public static function inProduction(string $seeder): self
    {
        return new self("{$seeder} creates synthetic development data and refuses to run in production.");
    }
}
