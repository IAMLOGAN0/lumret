<?php

declare(strict_types=1);

namespace App\Modules\Identity\Domain\Password;

/**
 * Commonly used passwords of at least 12 characters (shorter ones fail the length rule anyway), compared
 * case-insensitively. A bundled list keeps the check offline (no third-party lookups, CLAUDE.md §6).
 */
final class CommonPasswords
{
    private const array LIST = [
        '123456789012', '1234567890123', '12345678901234', '123456789123', '1234567891011', '111111111111',
        '000000000000', '123123123123', '121212121212', '987654321098', '1q2w3e4r5t6y', '1qaz2wsx3edc',
        'qwertyuiopas', 'qwertyuiop123', 'qwerty123456', 'qwertyqwerty', 'asdfghjklzxc', 'zxcvbnmasdfg',
        'abcdefghijkl', 'abcd12345678', 'abc123abc123', 'password1234', 'password12345', 'password123456',
        'passwordpassword', 'password1!password', 'p@ssw0rd1234', 'passw0rd1234', 'iloveyou1234', 'iloveyouiloveyou',
        'letmein12345', 'welcome12345', 'welcome123456', 'administrator', 'administrator1', 'admin1234567',
        'adminadmin123', 'changeme1234', 'trustno1trustno1', 'football1234', 'baseball1234', 'superman1234',
        'starwars1234', 'sunshine1234', 'princess1234', 'dragon123456', 'monkey123456', 'master123456',
        'whatever1234', 'computer1234', 'internet1234', 'qazwsxedcrfv', 'q1w2e3r4t5y6', 'zaq12wsxcde3',
        'aaaaaaaaaaaa', 'abcabcabcabc', 'heslo1234567', 'hesloheslo12', 'jelszo123456', 'haslo1234567',
        'passwort1234', 'passwort12345', 'correcthorsebatterystaple', 'lumretlumret', 'lumret123456',
    ];

    public static function contains(string $password): bool
    {
        return in_array(mb_strtolower($password), self::LIST, true);
    }
}
