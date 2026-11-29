<?php

declare(strict_types=1);

namespace App\Kernel\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Explicit marker (alias "public") for routes that are intentionally reachable without authentication.
 * It performs no work; the route registry test requires every route to carry either an auth middleware or this marker.
 */
final class MarkPublic
{
    public const string ALIAS = 'public';

    public function handle(Request $request, Closure $next): Response
    {
        /** @var Response */
        return $next($request);
    }
}
