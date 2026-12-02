<?php

declare(strict_types=1);

namespace App\Kernel\Database;

use Illuminate\Support\Facades\DB;

/**
 * Destructive database commands (migrate:fresh, migrate:refresh, migrate:reset, migrate:rollback, db:wipe) run only
 * in the local and testing environments — LUMRET's own development and CI databases (CLAUDE.md §6). Everywhere else
 * Laravel refuses them before touching the database. Schema changes outside local/CI go forward only
 * (expand/contract, docs/DATA_MODEL.md §8).
 */
final class DestructiveCommandGuard
{
    public const array ALLOWED_ENVIRONMENTS = ['local', 'testing'];

    /**
     * @return bool true when destructive commands are now prohibited
     */
    public static function apply(string $environment): bool
    {
        $prohibited = ! in_array($environment, self::ALLOWED_ENVIRONMENTS, true);
        DB::prohibitDestructiveCommands($prohibited);

        return $prohibited;
    }
}
