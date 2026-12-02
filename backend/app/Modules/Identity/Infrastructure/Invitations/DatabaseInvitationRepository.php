<?php

declare(strict_types=1);

namespace App\Modules\Identity\Infrastructure\Invitations;

use App\Kernel\Ids\PublicId;
use App\Modules\Identity\Application\Invitations\ExistingAccount;
use App\Modules\Identity\Application\Invitations\InvitationRecord;
use App\Modules\Identity\Application\Invitations\InvitationRepository;
use Carbon\CarbonImmutable;
use Closure;
use DateTimeImmutable;
use Illuminate\Database\ConnectionInterface;
use RuntimeException;

/**
 * Invitations through the platform role (`pgsql_platform`): looked up by token hash before any tenant or user
 * context exists (DEC-020). Only this module's repositories use that connection for identity data.
 */
final readonly class DatabaseInvitationRepository implements InvitationRepository
{
    public function __construct(private ConnectionInterface $db) {}

    public function create(int $tenantId, string $email, string $tokenHash, ?int $invitedByUserId, DateTimeImmutable $expiresAt): int
    {
        return $this->db->table('user_invitations')->insertGetId([
            'tenant_id' => $tenantId,
            'email' => $email,
            'token_hash' => $tokenHash,
            'invited_by_user_id' => $invitedByUserId,
            'expires_at' => $expiresAt,
        ]);
    }

    public function findByTokenHash(string $tokenHash): ?InvitationRecord
    {
        $row = $this->query()->where('i.token_hash', $tokenHash)->first();

        return $row === null ? null : $this->record($row);
    }

    public function transaction(Closure $work): mixed
    {
        return $this->db->transaction($work);
    }

    public function lock(int $invitationId): InvitationRecord
    {
        $row = $this->query()->where('i.id', $invitationId)->lockForUpdate()->first();
        if ($row === null) {
            throw new RuntimeException('Invitation vanished while locked.');
        }

        return $this->record($row);
    }

    public function findAccount(string $email): ?ExistingAccount
    {
        $row = $this->db->table('users')->where('email', $email)
            ->first(['id', 'password', 'status', 'deleted_at', 'email_verified_at']);
        if ($row === null) {
            return null;
        }

        return new ExistingAccount(
            $this->int($row->id),
            is_string($row->password) ? $row->password : '',
            $row->status === 'active' && $row->deleted_at === null,
            $row->email_verified_at !== null,
        );
    }

    public function createAccount(string $email, string $name, string $passwordHash, string $locale, DateTimeImmutable $verifiedAt): int
    {
        return $this->db->table('users')->insertGetId([
            'public_id' => PublicId::generate(),
            'email' => $email,
            'name' => $name,
            'password' => $passwordHash,
            'locale' => $locale,
            'email_verified_at' => $verifiedAt,
        ]);
    }

    public function markEmailVerified(int $userId, DateTimeImmutable $at): void
    {
        $this->db->table('users')->where('id', $userId)->whereNull('email_verified_at')
            ->update(['email_verified_at' => $at, 'updated_at' => $at]);
    }

    public function recordAcceptance(InvitationRecord $invitation, int $userId, bool $accountCreated, DateTimeImmutable $at): void
    {
        $this->db->table('user_invitations')->where('id', $invitation->id)
            ->update(['accepted_at' => $at, 'accepted_user_id' => $userId, 'updated_at' => $at]);

        // Ids only: no e-mail or name leaves the identity tables (logs/outbox/audit carry no personal data).
        $this->db->table('outbox_messages')->insert([
            'tenant_id' => $invitation->tenantId,
            'event_type' => 'identity.invitation_accepted',
            'payload' => json_encode([
                'invitation_id' => $invitation->id,
                'user_id' => $userId,
                'account_created' => $accountCreated,
            ], JSON_THROW_ON_ERROR),
            'occurred_at' => $at,
            'available_at' => $at,
        ]);
        $this->db->table('audit_events')->insert([
            'tenant_id' => $invitation->tenantId,
            'occurred_at' => $at,
            'actor_type' => 'user',
            'actor_id' => $userId,
            'action' => 'identity.invitation_accepted',
            'subject_type' => 'user_invitation',
            'subject_id' => $invitation->id,
            'changes' => json_encode(['account_created' => $accountCreated], JSON_THROW_ON_ERROR),
        ]);
    }

    private function query(): \Illuminate\Database\Query\Builder
    {
        return $this->db->table('user_invitations as i')
            ->join('tenants as t', 't.id', '=', 'i.tenant_id')
            ->select(['i.id', 'i.tenant_id', 't.name as tenant_name', 'i.email', 'i.expires_at', 'i.accepted_at', 'i.revoked_at']);
    }

    private function record(object $row): InvitationRecord
    {
        $r = (array) $row;

        return new InvitationRecord(
            $this->int($r['id'] ?? null),
            $this->int($r['tenant_id'] ?? null),
            is_string($r['tenant_name'] ?? null) ? $r['tenant_name'] : '',
            is_string($r['email'] ?? null) ? $r['email'] : '',
            $this->date($r['expires_at'] ?? null) ?? CarbonImmutable::createFromTimestamp(0),
            $this->date($r['accepted_at'] ?? null),
            $this->date($r['revoked_at'] ?? null),
        );
    }

    private function int(mixed $value): int
    {
        return is_numeric($value) ? (int) $value : throw new RuntimeException('Expected a numeric id.');
    }

    private function date(mixed $value): ?CarbonImmutable
    {
        return is_string($value) ? CarbonImmutable::parse($value)->utc() : null;
    }
}
