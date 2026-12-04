<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Middleware;

use App\Modules\Identity\Http\SessionAuthenticator;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * F-006 / spec S5: on every request of a signed-in session, the user must still be active and the session's
 * auth_version must match the user's. Otherwise the session ends now; protected routes then answer 401.
 * (The identity provider already returns no user for inactive or deleted accounts.)
 */
final readonly class EnsureSessionIsValid
{
    public function __construct(private SessionAuthenticator $sessions) {}

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->hasSession() && $request->session()->has(SessionAuthenticator::AUTH_VERSION)) {
            $user = $this->sessions->user();
            $version = $request->session()->get(SessionAuthenticator::AUTH_VERSION);
            if ($user === null || $user->account->authVersion !== $version) {
                $this->sessions->signOut($request);
            }
        }

        /** @var Response */
        return $next($request);
    }
}
