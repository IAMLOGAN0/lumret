<?php

declare(strict_types=1);

namespace Tests\Feature\Kernel;

use App\Kernel\Logging\JsonLineFormatter;
use App\Kernel\Tenancy\TenantContext;
use DateTimeImmutable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Monolog\Level;
use Monolog\LogRecord;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class JsonLogTest extends TestCase
{
    #[Test]
    public function log_lines_are_json_with_request_and_tenant_ids(): void
    {
        $stream = fopen('php://memory', 'w+');
        $this->assertIsResource($stream);

        // Same definition as the production "json" channel, but writing to memory.
        config(['logging.channels.json.handler_with.stream' => $stream, 'logging.default' => 'json']);
        Log::forgetChannel('json');

        Route::middleware('public')->get('/api/v1/_test/log', function (TenantContext $tenant): array {
            $tenant->set(77);
            Log::info('hello from test', ['answer' => 42]);

            return [];
        });

        $this->get('/api/v1/_test/log', ['X-Request-Id' => 'log-test-0001'])->assertOk();

        rewind($stream);
        $lines = array_values(array_filter(explode("\n", (string) stream_get_contents($stream))));
        $this->assertCount(1, $lines);

        /** @var array<string, mixed> $entry */
        $entry = json_decode($lines[0], true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame('info', $entry['level']);
        $this->assertSame('hello from test', $entry['message']);
        $this->assertSame('log-test-0001', $entry['request_id']);
        $this->assertSame(77, $entry['tenant_id']);
        $this->assertSame(['answer' => 42], $entry['context']);
        $this->assertArrayHasKey('timestamp', $entry);
    }

    #[Test]
    public function empty_context_and_extra_are_json_objects(): void
    {
        $formatter = new JsonLineFormatter;
        $line = $formatter->format(new LogRecord(new DateTimeImmutable, 'test', Level::Info, 'no context'));

        $this->assertStringContainsString('"context":{}', $line);
        $this->assertStringContainsString('"extra":{}', $line);
        $this->assertStringContainsString('"request_id":null', $line);
    }
}
