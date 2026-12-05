<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http;

use App\Modules\Identity\Application\Authentication\Account;
use App\Modules\Identity\Http\Authentication\IdentityUser;
use Illuminate\Auth\SessionGuard;
use Illuminate\Contracts\Auth\Factory as AuthFactory;
use Illuminate\Http\Request;
use LogicException;

/**
 * Starts and ends staff sessions (spec S4, S5): new session id on sign-in and sign-out, and the user's auth_version
 * stored in the session so a password reset or deactivation ends it on the next request. Sign-in time and last
 * activity are stored for the idle and absolute limits (EnsureSessionIsValid).
 */
final readonly class SessionAuthenticator
{
    public const string AUTH_VERSION = 'identity.auth_version';

    public const string PASSWORD_CONFIRMED_AT = 'identity.password_confirmed_at';

    public const string SIGNED_IN_AT = 'identity.signed_in_at';

    public const string LAST_ACTIVITY_AT = 'identity.last_activity_at';

    public function __construct(private AuthFactory $auth) {}

    public function signIn(Request $request, Account $account): void
    {
        $this->guard()->login(new IdentityUser($account));
        $request->session()->regenerate(true);
        $now = now()->getTimestamp();
        $request->session()->put([
            self::AUTH_VERSION => $account->authVersion,
            self::SIGNED_IN_AT => $now,
            self::LAST_ACTIVITY_AT => $now,
        ]);
    }

    public function signOut(Request $request): void
    {
        $this->guard()->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
    }

    public function user(): ?IdentityUser
    {
        $user = $this->guard()->user();

        return $user instanceof IdentityUser ? $user : null;
    }

    private function guard(): SessionGuard
    {
        $guard = $this->auth->guard('web');

        return $guard instanceof SessionGuard ? $guard : throw new LogicException('The web guard must be a session guard.');
    }
}
