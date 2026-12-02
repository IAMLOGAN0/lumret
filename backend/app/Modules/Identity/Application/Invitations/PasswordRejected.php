<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\Invitations;

use App\Kernel\Errors\ProblemDetails;
use App\Kernel\Errors\ProblemException;

/**
 * The password breaks the policy (spec S2). Same shape as a validation error, with one message per broken rule.
 */
final class PasswordRejected extends ProblemException
{
    /**
     * @param  list<string>  $violations  PasswordPolicy rule codes
     */
    public static function because(array $violations): self
    {
        return new self(422, ProblemDetails::TYPE_VALIDATION, 'Validation failed', extensions: [
            'errors' => ['password' => array_map(static fn (string $rule): string => "password.{$rule}", $violations)],
        ]);
    }
}
