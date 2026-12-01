<?php

declare(strict_types=1);

namespace App\Kernel\Http\Middleware;

use Closure;
use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Strict security headers for server-rendered public pages (survey runtime, previews).
 * Scripts run only from our origin with a per-request nonce; no inline handlers, no eval, no framing, no referrer
 * (public URLs carry tokens).
 */
final readonly class PublicPageSecurityHeaders
{
    public const string NONCE_ATTRIBUTE = 'csp_nonce';

    public function __construct(private ViewFactory $views) {}

    public function handle(Request $request, Closure $next): Response
    {
        $nonce = base64_encode(random_bytes(18));
        $request->attributes->set(self::NONCE_ATTRIBUTE, $nonce);
        $this->views->share('cspNonce', $nonce);

        /** @var Response $response */
        $response = $next($request);

        $response->headers->set('Content-Security-Policy', implode('; ', [
            "default-src 'self'",
            "script-src 'self' 'nonce-{$nonce}'",
            "style-src 'self'",
            "img-src 'self' data:",
            "connect-src 'self'",
            "font-src 'self'",
            "object-src 'none'",
            "base-uri 'none'",
            "form-action 'self'",
            "frame-ancestors 'none'",
        ]));
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'no-referrer');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');

        return $response;
    }
}
