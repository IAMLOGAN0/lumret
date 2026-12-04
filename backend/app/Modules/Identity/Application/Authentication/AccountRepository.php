<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\Authentication;

use DateTimeImmutable;

/**
 * Accounts through the platform role: authentication happens before any user context exists (DEC-020).
 * `active` is false for inactive and for deleted users.
 */
interface AccountRepository
{
    public function findByEmail(string $email): ?Account;

    public function findById(int $id): ?Account;

    public function recordLogin(int $id, DateTimeImmutable $at): void;

    public function replacePasswordHash(int $id, string $hash): void;

    /** New password and auth_version + 1: every existing session of the user ends (spec S5, S7). */
    public function changePassword(int $id, string $hash, DateTimeImmutable $at): void;

    /**
     * Platform-level audit event (users are global). Never pass e-mails, passwords or tokens in $changes.
     *
     * @param  array<string, scalar|null>  $changes
     */
    public function audit(string $action, ?int $actorUserId, DateTimeImmutable $at, array $changes = []): void;
}
