<?php

declare(strict_types=1);

namespace App\Modules\Identity\Infrastructure\Authentication;

use App\Modules\Identity\Application\Authentication\Account;
use App\Modules\Identity\Application\Authentication\AccountRepository;
use DateTimeImmutable;
use Illuminate\Database\ConnectionInterface;

/** Accounts through the platform role (DEC-020). */
final readonly class DatabaseAccountRepository implements AccountRepository
{
    private const array COLUMNS = ['id', 'public_id', 'email', 'name', 'locale', 'password', 'status', 'deleted_at', 'is_platform_admin', 'auth_version'];

    public function __construct(private ConnectionInterface $db) {}

    public function findByEmail(string $email): ?Account
    {
        return $this->account($this->db->table('users')->where('email', $email)->first(self::COLUMNS));
    }

    public function findById(int $id): ?Account
    {
        return $this->account($this->db->table('users')->where('id', $id)->first(self::COLUMNS));
    }

    public function recordLogin(int $id, DateTimeImmutable $at): void
    {
        $this->db->table('users')->where('id', $id)->update(['last_login_at' => $at]);
    }

    public function replacePasswordHash(int $id, string $hash): void
    {
        $this->db->table('users')->where('id', $id)->update(['password' => $hash]);
    }

    public function changePassword(int $id, string $hash, DateTimeImmutable $at): void
    {
        $this->db->table('users')->where('id', $id)->update([
            'password' => $hash,
            'auth_version' => $this->db->raw('auth_version + 1'),
            'updated_at' => $at,
        ]);
    }

    public function audit(string $action, ?int $actorUserId, DateTimeImmutable $at, array $changes = []): void
    {
        $this->db->table('audit_events')->insert([
            'tenant_id' => null,
            'occurred_at' => $at,
            'actor_type' => $actorUserId === null ? 'system' : 'user',
            'actor_id' => $actorUserId,
            'action' => $action,
            'subject_type' => $actorUserId === null ? null : 'user',
            'subject_id' => $actorUserId,
            'changes' => json_encode((object) $changes, JSON_THROW_ON_ERROR),
        ]);
    }

    private function account(?object $row): ?Account
    {
        if ($row === null) {
            return null;
        }
        $r = (array) $row;
        $s = static fn (string $key): string => is_scalar($r[$key] ?? null) ? (string) $r[$key] : '';

        return new Account(
            (int) $s('id'),
            $s('public_id'),
            $s('email'),
            $s('name'),
            $s('locale'),
            $s('password'),
            $s('status') === 'active' && ($r['deleted_at'] ?? null) === null,
            ($r['is_platform_admin'] ?? false) === true,
            (int) $s('auth_version'),
        );
    }
}
