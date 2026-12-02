<?php

declare(strict_types=1);

namespace App\Kernel\Ids;

/**
 * Public identifiers: 128 random bits, base64url without padding (22 characters). Used wherever an entity appears
 * in a URL or API; internal bigint ids are never exposed (docs/DATA_MODEL.md §1).
 */
final class PublicId
{
    public const string PATTERN = '/^[A-Za-z0-9_-]{22}$/';

    public static function generate(): string
    {
        return rtrim(strtr(base64_encode(random_bytes(16)), '+/', '-_'), '=');
    }

    public static function isValid(string $value): bool
    {
        return preg_match(self::PATTERN, $value) === 1;
    }
}
