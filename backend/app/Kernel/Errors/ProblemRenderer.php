<?php

declare(strict_types=1);

namespace App\Kernel\Errors;

use App\Kernel\Http\Middleware\AssignRequestId;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

/**
 * Renders every exception on machine-facing paths as RFC 9457 problem details.
 * Messages of unexpected exceptions are only exposed when debug mode is on.
 */
final readonly class ProblemRenderer
{
    /** Path prefixes answered with problem+json (HTML surfaces such as public survey pages keep HTML errors). */
    private const array MACHINE_PATHS = ['api/*', 'health/*', 'public/*', 'import/*', 'webhooks/*'];

    public function __construct(private bool $debug) {}

    public function handles(Request $request): bool
    {
        return $request->is(...self::MACHINE_PATHS) || $request->expectsJson();
    }

    public function render(Throwable $e, Request $request): JsonResponse
    {
        $requestId = AssignRequestId::of($request);

        if ($e instanceof ValidationException) {
            return (new ProblemDetails(
                status: 422,
                title: 'Validation failed',
                type: ProblemDetails::TYPE_VALIDATION,
                requestId: $requestId,
                extensions: ['errors' => $e->errors()],
            ))->toResponse();
        }

        if ($e instanceof ProblemException) {
            return (new ProblemDetails(
                status: $e->status,
                title: $e->title,
                type: $e->type,
                detail: $e->detail,
                requestId: $requestId,
                extensions: $e->extensions,
            ))->toResponse($e->headers);
        }

        if ($e instanceof AuthenticationException) {
            return $this->http(401, $requestId);
        }

        if ($e instanceof HttpExceptionInterface) {
            /** @var array<string, string> $headers */
            $headers = $e->getHeaders();

            return $this->http($e->getStatusCode(), $requestId, $headers);
        }

        return (new ProblemDetails(
            status: 500,
            title: $this->title(500),
            detail: $this->debug ? $e::class.': '.$e->getMessage() : null,
            requestId: $requestId,
        ))->toResponse();
    }

    /**
     * @param  array<string, string>  $headers
     */
    private function http(int $status, ?string $requestId, array $headers = []): JsonResponse
    {
        return (new ProblemDetails(status: $status, title: $this->title($status), requestId: $requestId))
            ->toResponse($headers);
    }

    private function title(int $status): string
    {
        return Response::$statusTexts[$status] ?? 'Error';
    }
}
