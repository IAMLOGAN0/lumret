<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Authentication;

use App\Modules\Identity\Application\Authentication\AccountRepository;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Auth\UserProvider;
use Illuminate\Contracts\Hashing\Hasher;
use SensitiveParameter;

/**
 * User provider "identity" for the session guard. Credential checks go through LoginService (throttling, audit),
 * so only lookups by id are supported here; inactive and deleted users are not returned.
 */
final readonly class IdentityUserProvider implements UserProvider
{
    public function __construct(private AccountRepository $accounts, private Hasher $hasher) {}

    public function retrieveById($identifier): ?Authenticatable
    {
        $account = is_numeric($identifier) ? $this->accounts->findById((int) $identifier) : null;

        return $account !== null && $account->active ? new IdentityUser($account) : null;
    }

    public function retrieveByToken($identifier, #[SensitiveParameter] $token): ?Authenticatable
    {
        return null;
    }

    public function updateRememberToken(Authenticatable $user, #[SensitiveParameter] $token): void {}

    /**
     * @param  array<string, mixed>  $credentials
     */
    public function retrieveByCredentials(#[SensitiveParameter] array $credentials): ?Authenticatable
    {
        return null;
    }

    /**
     * @param  array<string, mixed>  $credentials
     */
    public function validateCredentials(Authenticatable $user, #[SensitiveParameter] array $credentials): bool
    {
        $password = $credentials['password'] ?? null;

        return is_string($password) && $this->hasher->check($password, $user->getAuthPassword());
    }

    /**
     * @param  array<string, mixed>  $credentials
     */
    public function rehashPasswordIfRequired(Authenticatable $user, #[SensitiveParameter] array $credentials, bool $force = false): void {}
}
