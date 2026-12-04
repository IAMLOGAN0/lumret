<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Authentication;

use App\Modules\Identity\Application\Authentication\Account;
use Illuminate\Contracts\Auth\Authenticatable;
use LogicException;

/**
 * The signed-in user for Laravel's session guard. Carries only what request handling needs; no "remember me"
 * (sessions end by timeout, spec S5).
 */
final readonly class IdentityUser implements Authenticatable
{
    public function __construct(public Account $account) {}

    public function getAuthIdentifierName(): string
    {
        return 'id';
    }

    public function getAuthIdentifier(): int
    {
        return $this->account->id;
    }

    public function getAuthPasswordName(): string
    {
        return 'password';
    }

    public function getAuthPassword(): string
    {
        return $this->account->passwordHash;
    }

    public function getRememberToken(): string
    {
        return '';
    }

    public function setRememberToken($value): void
    {
        throw new LogicException('LUMRET sessions have no "remember me" token.');
    }

    public function getRememberTokenName(): string
    {
        return '';
    }
}
