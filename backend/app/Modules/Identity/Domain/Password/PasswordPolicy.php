<?php

declare(strict_types=1);

namespace App\Modules\Identity\Domain\Password;

use Normalizer;

/**
 * Password policy (PHASE-03 spec S2, NIST SP 800-63B): 12–128 characters after NFC normalisation, any characters,
 * not containing the e-mail's local part, not a commonly used password. No composition rules, no expiry.
 */
final class PasswordPolicy
{
    public const int MIN_LENGTH = 12;

    public const int MAX_LENGTH = 128;

    public const string TOO_SHORT = 'too_short';

    public const string TOO_LONG = 'too_long';

    public const string CONTAINS_EMAIL = 'contains_email';

    public const string TOO_COMMON = 'too_common';

    /**
     * @return list<string> violated rules (constants above); empty = acceptable
     */
    public static function violations(string $password, string $email): array
    {
        $normalized = Normalizer::normalize($password, Normalizer::FORM_C);
        $password = is_string($normalized) ? $normalized : $password;
        $length = mb_strlen($password);
        $violations = [];

        if ($length < self::MIN_LENGTH) {
            $violations[] = self::TOO_SHORT;
        }
        if ($length > self::MAX_LENGTH) {
            $violations[] = self::TOO_LONG;
        }

        $local = mb_strtolower(explode('@', $email, 2)[0]);
        if (mb_strlen($local) >= 3 && str_contains(mb_strtolower($password), $local)) {
            $violations[] = self::CONTAINS_EMAIL;
        }

        if (CommonPasswords::contains($password)) {
            $violations[] = self::TOO_COMMON;
        }

        return $violations;
    }
}
