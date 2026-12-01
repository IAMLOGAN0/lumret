<?php

declare(strict_types=1);

namespace App\Kernel\Health\Checks;

interface ReadinessCheck
{
    /** Stable, non-sensitive name reported to clients (e.g. "database"). */
    public function name(): string;

    /** Returns normally when the dependency is usable; throws otherwise. */
    public function check(): void;
}
