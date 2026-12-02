<?php

declare(strict_types=1);

namespace App\Modules\Identity\Domain\Invitation;

use DateTimeImmutable;
use DateTimeInterface;

enum InvitationStatus: string
{
    case Pending = 'pending';
    case Expired = 'expired';
    case Revoked = 'revoked';
    case Accepted = 'accepted';

    public const int VALID_DAYS = 7;

    public static function of(
        DateTimeInterface $expiresAt,
        ?DateTimeInterface $acceptedAt,
        ?DateTimeInterface $revokedAt,
        DateTimeImmutable $now,
    ): self {
        return match (true) {
            $acceptedAt !== null => self::Accepted,
            $revokedAt !== null => self::Revoked,
            $expiresAt <= $now => self::Expired,
            default => self::Pending,
        };
    }
}
