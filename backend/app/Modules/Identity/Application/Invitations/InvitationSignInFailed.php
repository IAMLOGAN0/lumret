<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\Invitations;

use App\Kernel\Errors\ProblemException;

/**
 * The invited e-mail already has an account and the password given does not sign it in (wrong password, inactive
 * or deleted account — indistinguishable, spec S4).
 */
final class InvitationSignInFailed extends ProblemException
{
    public static function create(): self
    {
        return new self(401, 'urn:lumret:problem:invalid-credentials', 'Invalid credentials', 'The password does not match this account.');
    }
}
