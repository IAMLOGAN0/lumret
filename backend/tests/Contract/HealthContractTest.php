<?php

declare(strict_types=1);

namespace Tests\Contract;

use Illuminate\Routing\Router;
use Illuminate\Support\Facades\DB;
use Osteel\OpenApi\Testing\Exceptions\ValidationException;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\Yaml\Yaml;

final class HealthContractTest extends ContractTestCase
{
    #[Test]
    public function liveness_matches_the_contract(): void
    {
        $this->assertMatchesContract($this->get('/health/live'), 'get', '/health/live');
    }

    #[Test]
    public function readiness_ok_matches_the_contract(): void
    {
        $response = $this->get('/health/ready')->assertOk();

        $this->assertMatchesContract($response, 'get', '/health/ready');
    }

    #[Test]
    public function readiness_failure_matches_the_contract(): void
    {
        $connection = config()->string('database.default');
        config(["database.connections.{$connection}.port" => 1]);
        DB::purge($connection);

        $response = $this->get('/health/ready')->assertStatus(503);

        $this->assertMatchesContract($response, 'get', '/health/ready');
    }

    #[Test]
    public function the_validator_rejects_a_response_that_breaks_the_contract(): void
    {
        // Guards the contract test itself: a body with an undeclared state must be rejected.
        $response = $this->get('/health/live');
        $response->baseResponse->setContent('{"status":"degraded"}');

        $this->expectException(ValidationException::class);
        $this->validator()->validate($response->baseResponse, '/health/live', 'get');
    }

    #[Test]
    public function every_machine_route_is_described_in_the_contract(): void
    {
        /** @var array{paths: array<string, array<string, mixed>>} $spec */
        $spec = Yaml::parseFile(self::specPath());

        $missing = [];
        foreach ($this->app->make(Router::class)->getRoutes()->getRoutes() as $route) {
            $path = '/'.ltrim($route->uri(), '/');
            // Server-rendered HTML pages (e.g. /r/...) are not part of the API contract.
            if (preg_match('#^/(api|health|public|import|webhooks)(/|$)#', $path) !== 1) {
                continue;
            }
            foreach ($route->methods() as $method) {
                if ($method === 'HEAD') {
                    continue;
                }
                if (! isset($spec['paths'][$path][strtolower($method)])) {
                    $missing[] = "{$method} {$path}";
                }
            }
        }

        $this->assertSame([], $missing, 'Routes missing from api/openapi/lumret-v1.yaml');
    }
}
