<?php

declare(strict_types=1);

namespace App\Kernel\Observability;

use App\Kernel\Http\Middleware\AssignRequestId;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use OpenTelemetry\API\Trace\SpanKind;
use OpenTelemetry\API\Trace\StatusCode;
use OpenTelemetry\API\Trace\TracerProviderInterface;
use OpenTelemetry\Context\Propagation\TextMapPropagatorInterface;
use Symfony\Component\HttpFoundation\Response;

/**
 * One server span per request, named after the route template ("GET health/ready"), never the concrete path:
 * paths and query strings can carry tokens or personal data, so neither is recorded.
 */
final readonly class TraceRequests
{
    public function __construct(
        private TracerProviderInterface $tracerProvider,
        private TextMapPropagatorInterface $propagator,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $carrier = array_map(static fn (array $values): string => implode(',', $values), $request->headers->all());
        $parent = $this->propagator->extract($carrier);

        $method = $request->getMethod();
        $span = $this->tracerProvider->getTracer('lumret.http')
            ->spanBuilder($method !== '' ? $method : 'HTTP')
            ->setSpanKind(SpanKind::KIND_SERVER)
            ->setParent($parent)
            ->setAttribute('http.request.method', $request->getMethod())
            ->startSpan();
        $scope = $span->activate();

        try {
            /** @var Response $response */
            $response = $next($request);

            $route = $request->route();
            $template = $route instanceof Route ? $route->uri() : null;
            $span->updateName($request->getMethod().' '.($template ?? 'unmatched'));
            if ($template !== null) {
                $span->setAttribute('http.route', $template);
            }
            $span->setAttribute('http.response.status_code', $response->getStatusCode());
            $span->setAttribute('lumret.request_id', AssignRequestId::of($request));
            if ($response->getStatusCode() >= 500) {
                $span->setStatus(StatusCode::STATUS_ERROR);
            }

            return $response;
        } finally {
            $scope->detach();
            $span->end();
        }
    }
}
