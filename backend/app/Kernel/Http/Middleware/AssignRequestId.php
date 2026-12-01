<?php

declare(strict_types=1);

namespace App\Kernel\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Log\Context\Repository as LogContext;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Gives every request a correlation id: a well-formed inbound X-Request-Id is kept, anything else is replaced by a ULID.
 * The id is added to the log context (and therefore to queued jobs) and echoed in the response.
 */
final class AssignRequestId
{
    public const string HEADER = 'X-Request-Id';

    public const string ATTRIBUTE = 'request_id';

    private const string ACCEPTED_FORMAT = '/^[A-Za-z0-9-]{8,64}$/';

    public function __construct(private readonly LogContext $logContext) {}

    public function handle(Request $request, Closure $next): Response
    {
        $incoming = $request->headers->get(self::HEADER);
        $requestId = is_string($incoming) && preg_match(self::ACCEPTED_FORMAT, $incoming) === 1
            ? $incoming
            : (string) Str::ulid();

        $request->attributes->set(self::ATTRIBUTE, $requestId);
        $this->logContext->add(self::ATTRIBUTE, $requestId);

        /** @var Response $response */
        $response = $next($request);
        $response->headers->set(self::HEADER, $requestId);

        return $response;
    }

    public static function of(Request $request): ?string
    {
        $value = $request->attributes->get(self::ATTRIBUTE);

        return is_string($value) ? $value : null;
    }
}
