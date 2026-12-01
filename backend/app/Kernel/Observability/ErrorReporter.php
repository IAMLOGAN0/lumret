<?php

declare(strict_types=1);

namespace App\Kernel\Observability;

use Throwable;

/**
 * Hook for an external error-tracking service. Laravel already logs every reported exception (JSON, redacted);
 * this hook additionally forwards it. No vendor is chosen yet (DEPENDENCIES §3), so the default does nothing.
 */
interface ErrorReporter
{
    public function report(Throwable $e): void;
}
