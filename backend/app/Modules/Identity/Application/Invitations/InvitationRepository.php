<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\Invitations;

use Closure;
use DateTimeImmutable;

/**
 * Persistence port of invitations. The implementation works through the platform role: invitations are found by
 * token before any tenant or user context exists (DEC-020).
 */
interface InvitationRepository
{
    public function create(int $tenantId, string $email, string $tokenHash, ?int $invitedByUserId, DateTimeImmutable $expiresAt): int;

    public function findByTokenHash(string $tokenHash): ?InvitationRecord;

    /**
     * @template T
     *
     * @param  Closure(): T  $work
     * @return T
     */
    public function transaction(Closure $work): mixed;

    /** Re-reads the invitation with a row lock (inside transaction()). */
    public function lock(int $invitationId): InvitationRecord;

    public function findAccount(string $email): ?ExistingAccount;

    public function createAccount(string $email, string $name, string $passwordHash, string $locale, DateTimeImmutable $verifiedAt): int;

    public function markEmailVerified(int $userId, DateTimeImmutable $at): void;

    /**
     * Marks the invitation accepted and, in the same transaction, writes the outbox event
     * `identity.invitation_accepted` (membership follows in Phase 04) and a tenant-scoped audit event.
     */
    public function recordAcceptance(InvitationRecord $invitation, int $userId, bool $accountCreated, DateTimeImmutable $at): void;
}
