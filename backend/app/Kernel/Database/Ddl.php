<?php

declare(strict_types=1);

namespace App\Kernel\Database;

use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * DDL the schema builder cannot express (check constraints), generated from validated parts only.
 *
 * Used by migrations; never by request-handling code (no runtime DDL, docs/ARCHITECTURE.md §6).
 * Identifiers and literal values are validated against strict patterns, so generated SQL never contains
 * interpolated free text (docs/DEVELOPMENT_RULES.md §3).
 */
final class Ddl
{
    private const string IDENTIFIER = '/^[a-z_][a-z0-9_]{0,62}$/';

    private const string VALUE = '/^[a-z0-9][a-z0-9_.-]{0,99}$/';

    /**
     * `check (<column> in (...))` — the project's replacement for PostgreSQL enum types (docs/DATA_MODEL.md §1).
     * Constraint name: `<table>_<column>_allowed`.
     *
     * @param  list<string>  $values
     */
    public static function allowedValues(string $table, string $column, array $values): void
    {
        DB::statement(self::allowedValuesSql($table, $column, $values));
    }

    /**
     * @param  list<string>  $values
     */
    public static function allowedValuesSql(string $table, string $column, array $values): string
    {
        if ($values === []) {
            throw new InvalidArgumentException('An allowed-values constraint needs at least one value.');
        }
        if (count(array_unique($values)) !== count($values)) {
            throw new InvalidArgumentException('Allowed values must be unique.');
        }

        $literals = array_map(static function (string $value): string {
            if (preg_match(self::VALUE, $value) !== 1) {
                throw new InvalidArgumentException('Invalid allowed value: only lower-case letters, digits, "_", "." and "-".');
            }

            return "'{$value}'";
        }, $values);

        return sprintf(
            'alter table %s add constraint %s check (%s in (%s))',
            self::identifier($table),
            self::identifier("{$table}_{$column}_allowed"),
            self::identifier($column),
            implode(', ', $literals),
        );
    }

    /**
     * A named check constraint with an expression written in the migration's source code (never runtime input).
     */
    public static function check(string $table, string $name, string $expression): void
    {
        DB::statement(self::checkSql($table, $name, $expression));
    }

    public static function checkSql(string $table, string $name, string $expression): string
    {
        $expression = trim($expression);
        if ($expression === '' || preg_match('/;|--|\/\*/', $expression) === 1) {
            throw new InvalidArgumentException('A check expression must be a single expression without ";" or comments.');
        }

        return sprintf(
            'alter table %s add constraint %s check (%s)',
            self::identifier($table),
            self::identifier($name),
            $expression,
        );
    }

    public static function dropConstraint(string $table, string $name): void
    {
        DB::statement(self::dropConstraintSql($table, $name));
    }

    public static function dropConstraintSql(string $table, string $name): string
    {
        return sprintf('alter table %s drop constraint %s', self::identifier($table), self::identifier($name));
    }

    /**
     * A quoted PostgreSQL identifier: lower-case snake_case, at most 63 bytes.
     */
    public static function identifier(string $name): string
    {
        if (preg_match(self::IDENTIFIER, $name) !== 1) {
            throw new InvalidArgumentException('Invalid identifier: lower-case snake_case, at most 63 characters.');
        }

        return "\"{$name}\"";
    }
}
