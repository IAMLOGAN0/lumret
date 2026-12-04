<?php

declare(strict_types=1);

namespace App\Modules\Identity\Infrastructure\Authentication;

use App\Modules\Identity\Application\Authentication\PasswordResetRepository;
use App\Modules\Identity\Application\Authentication\PasswordResetToken;
use Closure;
use DateTimeImmutable;
use Illuminate\Database\ConnectionInterface;

/** Reset tokens are reachable only through the platform role (the application role has no privileges). */
final readonly class DatabasePasswordResetRepository implements PasswordResetRepository
{
    public function __construct(private ConnectionInterface $db) {}

    public function create(int $userId, string $tokenHash, DateTimeImmutable $expiresAt): void
    {
        $this->db->table('password_reset_tokens')->insert(['user_id' => $userId, 'token_hash' => $tokenHash, 'expires_at' => $expiresAt]);
    }

    public function findUsable(string $tokenHash, DateTimeImmutable $now): ?PasswordResetToken
    {
        $row = $this->db->table('password_reset_tokens')
            ->where('token_hash', $tokenHash)->whereNull('used_at')->where('expires_at', '>', $now)
            ->lockForUpdate()->first(['id', 'user_id']);
        if ($row === null) {
            return null;
        }
        $r = (array) $row;

        return new PasswordResetToken(is_numeric($r['id'] ?? null) ? (int) $r['id'] : 0, is_numeric($r['user_id'] ?? null) ? (int) $r['user_id'] : 0);
    }

    public function consume(PasswordResetToken $token, DateTimeImmutable $at): void
    {
        $this->db->table('password_reset_tokens')->where('user_id', $token->userId)->whereNull('used_at')->update(['used_at' => $at]);
    }

    public function transaction(Closure $work): mixed
    {
        return $this->db->transaction($work);
    }
}
