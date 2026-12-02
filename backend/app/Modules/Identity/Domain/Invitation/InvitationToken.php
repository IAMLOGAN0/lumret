<?php

declare(strict_types=1);

namespace App\Modules\Identity\Domain\Invitation;

/**
 * Invitation tokens: 256 random bits, base64url (43 characters). Only the SHA-256 hash (hex) is stored, so a
 * database read never yields a usable link (PHASE-03 spec S3).
 */
final class InvitationToken
{
    public static function generate(): string
    {
        return rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
    }

    public static function isWellFormed(string $token): bool
    {
        return preg_match('/^[A-Za-z0-9_-]{43}$/', $token) === 1;
    }

    public static function hash(string $token): string
    {
        return hash('sha256', $token);
    }
}
