<?php

declare(strict_types=1);

namespace App\Kernel\Seeding;

use RuntimeException;

final class ReferenceDataChanged extends RuntimeException
{
    public static function withoutNewVersion(string $seeder, string $version): self
    {
        return new self("Reference data of '{$seeder}' changed but version {$version} was already applied — raise the version.");
    }
}
