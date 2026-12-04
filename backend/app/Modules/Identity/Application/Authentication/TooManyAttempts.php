<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\Authentication;

use App\Kernel\Errors\ProblemException;

final class TooManyAttempts extends ProblemException
{
    public static function retryAfter(int $seconds): self
    {
        $seconds = max(1, $seconds);

        return new self(429, 'urn:lumret:problem:too-many-attempts', 'Too many attempts', 'Wait before trying again.', headers: ['Retry-After' => (string) $seconds]);
    }
}
