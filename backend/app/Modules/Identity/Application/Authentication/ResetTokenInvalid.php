<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\Authentication;

use App\Kernel\Errors\ProblemException;

/** Unknown, used, expired token or e-mail mismatch — one generic answer (spec S7). */
final class ResetTokenInvalid extends ProblemException
{
    public static function create(): self
    {
        return new self(422, 'urn:lumret:problem:reset-token-invalid', 'Reset link invalid', 'This password reset link is not valid. Request a new one.');
    }
}
