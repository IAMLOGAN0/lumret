<?php

declare(strict_types=1);

namespace App\Kernel\Logging;

use Illuminate\Log\Logger;
use Monolog\Handler\FormattableHandlerInterface;

/**
 * Logging "tap": applies the JSON line format to every handler of a channel.
 */
final class UseJsonLines
{
    public function __invoke(Logger $logger): void
    {
        $monolog = $logger->getLogger();

        if (! $monolog instanceof \Monolog\Logger) {
            return;
        }

        foreach ($monolog->getHandlers() as $handler) {
            if ($handler instanceof FormattableHandlerInterface) {
                $handler->setFormatter(new JsonLineFormatter);
            }
        }
    }
}
