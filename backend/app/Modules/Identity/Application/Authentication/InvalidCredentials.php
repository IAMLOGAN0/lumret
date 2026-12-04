<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\Authentication;

use App\Kernel\Errors\ProblemException;

/** Unknown e-mail, wrong password, inactive or deleted user: one indistinguishable answer (spec S4). */
final class InvalidCredentials extends ProblemException
{
    public static function create(): self
    {
        return new self(401, 'urn:lumret:problem:invalid-credentials', 'Invalid credentials', 'The e-mail address or password is not correct.');
    }
}
