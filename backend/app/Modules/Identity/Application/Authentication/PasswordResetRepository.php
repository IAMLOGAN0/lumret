<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\Authentication;

use Closure;
use DateTimeImmutable;

interface PasswordResetRepository
{
    public function create(int $userId, string $tokenHash, DateTimeImmutable $expiresAt): void;

    /** The unused, unexpired token with this hash, locked for update (inside transaction()). */
    public function findUsable(string $tokenHash, DateTimeImmutable $now): ?PasswordResetToken;

    /** Marks this token used and every other unused token of the user as used (spec S7). */
    public function consume(PasswordResetToken $token, DateTimeImmutable $at): void;

    /**
     * @template T
     *
     * @param  Closure(): T  $work
     * @return T
     */
    public function transaction(Closure $work): mixed;
}
