<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Identity;

use App\Modules\Identity\Domain\Password\PasswordPolicy;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class PasswordPolicyTest extends TestCase
{
    /**
     * @return iterable<string, array{string, list<string>}>
     */
    public static function cases(): iterable
    {
        yield 'acceptable passphrase' => ['velvet orbit canyon 42', []];
        yield 'exactly 12' => ['Tz8#kq2!Lm4@', []];
        yield '11 characters' => ['Tz8#kq2!Lm4', [PasswordPolicy::TOO_SHORT]];
        yield '129 characters' => [str_repeat('x7', 64).'y', [PasswordPolicy::TOO_LONG]];
        yield 'contains the e-mail local part' => ['my-jana.novak-secret', [PasswordPolicy::CONTAINS_EMAIL]];
        yield 'local part in other case' => ['xxJANA.NOVAKxx99', [PasswordPolicy::CONTAINS_EMAIL]];
        yield 'common password' => ['Password1234', [PasswordPolicy::TOO_COMMON]];
        yield 'composition is not required' => ['aaaabbbbccccdddd', []];
        yield 'unicode counts characters, not bytes' => ['žluťoučký kůň', []];
        yield 'short and common' => ['qwerty', [PasswordPolicy::TOO_SHORT]];
    }

    /**
     * @param  list<string>  $expected
     */
    #[Test]
    #[DataProvider('cases')]
    public function the_policy(string $password, array $expected): void
    {
        $this->assertSame($expected, PasswordPolicy::violations($password, 'jana.novak@example.test'));
    }

    #[Test]
    public function short_local_parts_are_not_checked(): void
    {
        $this->assertSame([], PasswordPolicy::violations('ab-velvet-orbit-canyon', 'ab@example.test'));
    }
}
