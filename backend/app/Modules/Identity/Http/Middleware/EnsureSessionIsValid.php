<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Middleware;

use App\Modules\Identity\Http\SessionAuthenticator;
use Closure;
use Illuminate\Config\Repository as Config;
use Illuminate\Contracts\Session\Session;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * F-006 / spec S5: on every request of a signed-in session, the session ends now (protected routes then answer 401)
 * when
 *  - the user is no longer active or the session's auth_version differs from the user's (the identity provider
 *    already returns no user for inactive or deleted accounts),
 *  - no request came for longer than the idle timeout (session.lifetime, 30 min), or
 *  - sign-in was longer ago than the absolute limit (lumret.sessions.absolute_minutes, 12 h).
 * The limits are checked here and not left to the session store, so they hold for every driver. A session without
 * the timestamps (started before they existed) counts as expired.
 */
final readonly class EnsureSessionIsValid
{
    public function __construct(private SessionAuthenticator $sessions, private Config $config) {}

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->hasSession() && $request->session()->has(SessionAuthenticator::AUTH_VERSION)) {
            $session = $request->session();
            if ($this->isValid($session)) {
                $session->put(SessionAuthenticator::LAST_ACTIVITY_AT, now()->getTimestamp());
            } else {
                $this->sessions->signOut($request);
            }
        }

        /** @var Response */
        return $next($request);
    }

    private function isValid(Session $session): bool
    {
        $now = now()->getTimestamp();
        $signedInAt = $session->get(SessionAuthenticator::SIGNED_IN_AT);
        $lastActivityAt = $session->get(SessionAuthenticator::LAST_ACTIVITY_AT);
        if (! is_int($signedInAt) || ! is_int($lastActivityAt)) {
            return false;
        }
        if ($now - $lastActivityAt > $this->minutes('session.lifetime') * 60) {
            return false;
        }
        if ($now - $signedInAt >= $this->minutes('lumret.sessions.absolute_minutes') * 60) {
            return false;
        }

        $user = $this->sessions->user();

        return $user !== null && $user->account->authVersion === $session->get(SessionAuthenticator::AUTH_VERSION);
    }

    private function minutes(string $key): int
    {
        return $this->config->integer($key);
    }
}
