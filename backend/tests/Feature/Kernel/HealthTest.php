<?php

declare(strict_types=1);

namespace Tests\Feature\Kernel;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Integration tests: they talk to the real PostgreSQL and Redis of the test environment.
 */
final class HealthTest extends TestCase
{
    #[Test]
    public function liveness_is_ok_without_touching_dependencies(): void
    {
        $this->breakDatabase();

        $this->get('/health/live')->assertOk()->assertExactJson(['status' => 'ok']);
    }

    #[Test]
    public function readiness_is_ok_when_database_and_redis_answer(): void
    {
        $this->get('/health/ready')
            ->assertOk()
            ->assertExactJson(['status' => 'ok', 'checks' => ['database' => 'ok', 'redis' => 'ok']]);
    }

    #[Test]
    public function readiness_is_503_when_the_database_is_unreachable(): void
    {
        $this->breakDatabase();

        $this->get('/health/ready')
            ->assertStatus(503)
            ->assertHeader('Content-Type', 'application/problem+json')
            ->assertHeader('Retry-After', '5')
            ->assertJsonPath('type', 'urn:lumret:problem:dependency-unavailable')
            ->assertJsonPath('checks', ['database' => 'failing', 'redis' => 'ok']);
    }

    #[Test]
    public function readiness_is_503_when_redis_is_unreachable(): void
    {
        config(['database.redis.default.port' => 1, 'database.redis.default.timeout' => 1]);
        Redis::purge('default');

        $response = $this->get('/health/ready');

        $response->assertStatus(503)->assertJsonPath('checks', ['database' => 'ok', 'redis' => 'failing']);
        $this->assertStringNotContainsString('Connection refused', (string) $response->getContent());
    }

    private function breakDatabase(): void
    {
        $connection = config()->string('database.default');
        config(["database.connections.{$connection}.port" => 1]);
        DB::purge($connection);
    }
}
