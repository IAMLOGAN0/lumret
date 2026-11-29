<?php

declare(strict_types=1);

namespace App\Kernel\Observability;

use Throwable;

final class NullErrorReporter implements ErrorReporter
{
    public function report(Throwable $e): void {}
}
