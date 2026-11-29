<?php

declare(strict_types=1);

namespace Tests\Contract;

use Illuminate\Testing\TestResponse;
use Osteel\OpenApi\Testing\ValidatorBuilder;
use Osteel\OpenApi\Testing\ValidatorInterface;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

/**
 * Validates real responses against api/openapi/lumret-v1.yaml (the contract is the source of truth).
 * Spec location: env LUMRET_OPENAPI_SPEC, else ../api/openapi/lumret-v1.yaml relative to the backend.
 */
abstract class ContractTestCase extends TestCase
{
    private static ?ValidatorInterface $validator = null;

    public static function specPath(): string
    {
        $fromEnv = getenv('LUMRET_OPENAPI_SPEC');
        $path = is_string($fromEnv) && $fromEnv !== '' ? $fromEnv : dirname(__DIR__, 3).'/api/openapi/lumret-v1.yaml';

        if (! is_file($path)) {
            throw new RuntimeException("OpenAPI contract not found at {$path}");
        }

        return $path;
    }

    protected function validator(): ValidatorInterface
    {
        return self::$validator ??= ValidatorBuilder::fromYamlFile(self::specPath())->getValidator();
    }

    /**
     * @param  TestResponse<Response>  $response
     */
    protected function assertMatchesContract(TestResponse $response, string $method, string $path): void
    {
        $this->assertTrue(
            $this->validator()->validate($response->baseResponse, $path, $method),
            "Response of {$method} {$path} does not match the OpenAPI contract",
        );
    }
}
