<?php

declare(strict_types=1);

namespace Tests\Unit\Kernel\Database;

use App\Kernel\Database\Ddl;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class DdlTest extends TestCase
{
    #[Test]
    public function allowed_values_builds_a_named_check_constraint(): void
    {
        $this->assertSame(
            'alter table "tenants" add constraint "tenants_status_allowed" check ("status" in (\'active\', \'suspended\', \'closed\'))',
            Ddl::allowedValuesSql('tenants', 'status', ['active', 'suspended', 'closed']),
        );
    }

    #[Test]
    public function check_builds_a_named_check_constraint(): void
    {
        $this->assertSame(
            'alter table "outbox_messages" add constraint "outbox_messages_attempts_non_negative" check (attempts >= 0)',
            Ddl::checkSql('outbox_messages', 'outbox_messages_attempts_non_negative', 'attempts >= 0'),
        );
    }

    #[Test]
    public function drop_constraint_is_the_inverse(): void
    {
        $this->assertSame(
            'alter table "tenants" drop constraint "tenants_status_allowed"',
            Ddl::dropConstraintSql('tenants', 'tenants_status_allowed'),
        );
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function badIdentifiers(): iterable
    {
        yield 'quote' => ['tenants"; drop table tenants; --'];
        yield 'space' => ['my table'];
        yield 'upper case' => ['Tenants'];
        yield 'leading digit' => ['1tenants'];
        yield 'empty' => [''];
        yield 'too long (64)' => [str_repeat('a', 64)];
    }

    #[Test]
    #[DataProvider('badIdentifiers')]
    public function identifiers_are_validated(string $identifier): void
    {
        $this->expectException(InvalidArgumentException::class);
        Ddl::allowedValuesSql($identifier, 'status', ['active']);
    }

    /**
     * @return iterable<string, array{list<string>}>
     */
    public static function badValueLists(): iterable
    {
        yield 'empty list' => [[]];
        yield 'quote injection' => [["active') or (true"]];
        yield 'space' => [['not active']];
        yield 'duplicate' => [['active', 'active']];
    }

    /**
     * @param  list<string>  $values
     */
    #[Test]
    #[DataProvider('badValueLists')]
    public function allowed_values_are_validated(array $values): void
    {
        $this->expectException(InvalidArgumentException::class);
        Ddl::allowedValuesSql('tenants', 'status', $values);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function badExpressions(): iterable
    {
        yield 'statement separator' => ['true); drop table tenants; --'];
        yield 'line comment' => ['true -- comment'];
        yield 'block comment' => ['true /* comment */'];
        yield 'empty' => ['  '];
    }

    #[Test]
    #[DataProvider('badExpressions')]
    public function check_expressions_cannot_smuggle_statements(string $expression): void
    {
        $this->expectException(InvalidArgumentException::class);
        Ddl::checkSql('tenants', 'tenants_x_check', $expression);
    }
}
