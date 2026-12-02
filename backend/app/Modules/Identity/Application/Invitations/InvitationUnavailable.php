<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\Invitations;

use App\Kernel\Errors\ProblemException;

/**
 * Unknown, malformed, expired, revoked or already accepted — one message for all (spec S3); only the status differs
 * (404 unknown, 410 no longer usable).
 */
final class InvitationUnavailable extends ProblemException
{
    public const string TYPE = 'urn:lumret:problem:invitation-unavailable';

    public static function unknown(): self
    {
        return new self(404, self::TYPE, 'Invitation unavailable', 'This invitation link is not valid. Ask for a new invitation.');
    }

    public static function gone(): self
    {
        return new self(410, self::TYPE, 'Invitation unavailable', 'This invitation link is not valid. Ask for a new invitation.');
    }
}
