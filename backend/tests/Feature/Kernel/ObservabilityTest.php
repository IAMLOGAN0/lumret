<?php

declare(strict_types=1);

namespace Tests\Feature\Kernel;

use App\Kernel\Observability\ErrorReporter;
use App\Kernel\Observability\TracerProviderFactory;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use OpenTelemetry\API\Trace\NoopTracerProvider;
use OpenTelemetry\API\Trace\SpanKind;
use OpenTelemetry\API\Trace\StatusCode;
use OpenTelemetry\API\Trace\TracerProviderInterface;
use OpenTelemetry\SDK\Trace\ImmutableSpan;
use OpenTelemetry\SDK\Trace\SpanExporter\InMemoryExporter;
use OpenTelemetry\SDK\Trace\SpanProcessor\SimpleSpanProcessor;
use OpenTelemetry\SDK\Trace\TracerProvider;
use PHPUnit\Framework\Attributes\Test;
use RuntimeException;
use Tests\TestCase;
use Throwable;

final class ObservabilityTest extends TestCase
{
    private InMemoryExporter $exporter;

    protected function setUp(): void
    {
        parent::setUp();

        $this->exporter = new InMemoryExporter;
        $this->app->instance(TracerProviderInterface::class, new TracerProvider(new SimpleSpanProcessor($this->exporter)));
    }

    /**
     * @return list<ImmutableSpan>
     */
    private function spans(): array
    {
        /** @var list<ImmutableSpan> $spans */
        $spans = array_values($this->exporter->getSpans());

        return $spans;
    }

    private function onlySpan(): ImmutableSpan
    {
        $spans = $this->spans();
        $this->assertCount(1, $spans);

        return $spans[0];
    }

    #[Test]
    public function every_request_produces_one_server_span_named_after_the_route_template(): void
    {
        $this->get('/health/live', ['X-Request-Id' => 'trace-test-0001'])->assertOk();

        $span = $this->onlySpan();
        $this->assertSame('GET health/live', $span->getName());
        $this->assertSame(SpanKind::KIND_SERVER, $span->getKind());
        $attributes = $span->getAttributes()->toArray();
        $this->assertSame('GET', $attributes['http.request.method']);
        $this->assertSame('health/live', $attributes['http.route']);
        $this->assertSame(200, $attributes['http.response.status_code']);
        $this->assertSame('trace-test-0001', $attributes['lumret.request_id']);
    }

    #[Test]
    public function spans_never_contain_the_query_string_or_concrete_path(): void
    {
        $this->get('/health/live?email=jana@example.com&token=secret123')->assertOk();

        $encoded = (string) json_encode($this->onlySpan()->getAttributes()->toArray());
        $this->assertStringNotContainsString('jana', $encoded);
        $this->assertStringNotContainsString('secret123', $encoded);
        $this->assertStringNotContainsString('?', $encoded);
    }

    #[Test]
    public function an_incoming_w3c_traceparent_is_continued(): void
    {
        $traceId = '4bf92f3577b34da6a3ce929d0e0e4736';
        $this->get('/health/live', ['traceparent' => "00-{$traceId}-00f067aa0ba902b7-01"])->assertOk();

        $span = $this->onlySpan();
        $this->assertSame($traceId, $span->getTraceId());
        $this->assertSame('00f067aa0ba902b7', $span->getParentSpanId());
    }

    #[Test]
    public function server_errors_mark_the_span_as_error_and_record_the_exception(): void
    {
        Route::middleware('public')->get('/api/v1/_test/boom', static function (): never {
            throw new RuntimeException('boom');
        });

        $this->get('/api/v1/_test/boom')->assertStatus(500);

        $span = $this->onlySpan();
        $this->assertSame(StatusCode::STATUS_ERROR, $span->getStatus()->getCode());
        $events = array_map(static fn ($event): string => $event->getName(), $span->getEvents());
        $this->assertContains('exception', $events);
    }

    #[Test]
    public function reported_exceptions_reach_the_error_reporter_exactly_once(): void
    {
        $spy = new class implements ErrorReporter
        {
            /** @var list<Throwable> */
            public array $reported = [];

            public function report(Throwable $e): void
            {
                $this->reported[] = $e;
            }
        };
        $this->app->instance(ErrorReporter::class, $spy);
        Route::middleware('public')->get('/api/v1/_test/boom', static function (): never {
            throw new RuntimeException('tracked');
        });

        $this->get('/api/v1/_test/boom')->assertStatus(500);

        $this->assertCount(1, $spy->reported);
        $this->assertSame('tracked', $spy->reported[0]->getMessage());
    }

    #[Test]
    public function client_errors_are_not_error_spans(): void
    {
        $this->get('/api/v1/unknown')->assertNotFound();

        $span = $this->onlySpan();
        $this->assertNotSame(StatusCode::STATUS_ERROR, $span->getStatus()->getCode());
        $this->assertSame('GET unmatched', $span->getName());
    }

    #[Test]
    public function tracing_is_disabled_by_default_and_then_exports_nothing(): void
    {
        $this->assertFalse(config('observability.tracing.enabled'));
        $provider = TracerProviderFactory::fromConfig(
            ['enabled' => false, 'service_name' => 'lumret-api', 'endpoint' => 'http://127.0.0.1:1', 'sample_ratio' => 1.0],
            'testing',
        );

        $this->assertInstanceOf(NoopTracerProvider::class, $provider);
    }

    #[Test]
    public function the_json_log_channel_redacts_personal_data_end_to_end(): void
    {
        $stream = fopen('php://memory', 'w+');
        $this->assertIsResource($stream);
        config(['logging.channels.json.handler_with.stream' => $stream, 'logging.default' => 'json']);
        Log::forgetChannel('json');

        Log::warning('Bounce for {address}', ['address' => 'jana@example.com', 'password' => 'hunter2', 'phone' => '+420 601 234 567']);

        rewind($stream);
        $line = (string) stream_get_contents($stream);
        $this->assertStringContainsString('Bounce for [email]', $line);
        $this->assertStringNotContainsString('jana@example.com', $line);
        $this->assertStringNotContainsString('hunter2', $line);
        $this->assertStringNotContainsString('601 234 567', $line);
    }
}
