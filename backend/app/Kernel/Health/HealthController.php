<?php

declare(strict_types=1);

namespace App\Kernel\Health;

use App\Kernel\Errors\ProblemDetails;
use App\Kernel\Health\Checks\ReadinessCheck;
use App\Kernel\Http\Middleware\AssignRequestId;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Psr\Log\LoggerInterface;
use Throwable;

final readonly class HealthController
{
    /**
     * @param  iterable<ReadinessCheck>  $checks
     */
    public function __construct(private iterable $checks, private LoggerInterface $logger) {}

    /** Liveness: the process answers; no dependencies are touched. */
    public function live(): JsonResponse
    {
        return new JsonResponse(['status' => 'ok']);
    }

    /** Readiness: every dependency needed to serve traffic is usable. */
    public function ready(Request $request): JsonResponse
    {
        $results = [];

        foreach ($this->checks as $check) {
            try {
                $check->check();
                $results[$check->name()] = 'ok';
            } catch (Throwable $e) {
                $results[$check->name()] = 'failing';
                $this->logger->warning('Readiness check failed', [
                    'check' => $check->name(),
                    'exception' => $e::class,
                ]);
            }
        }

        if (in_array('failing', $results, true)) {
            return (new ProblemDetails(
                status: 503,
                title: 'Service Unavailable',
                type: ProblemDetails::TYPE_DEPENDENCY,
                requestId: AssignRequestId::of($request),
                extensions: ['checks' => $results],
            ))->toResponse(['Retry-After' => '5']);
        }

        return new JsonResponse(['status' => 'ok', 'checks' => $results]);
    }
}
