<?php

declare(strict_types=1);

namespace Tests\Feature\Kernel;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class RequestIdTest extends TestCase
{
    #[Test]
    public function a_request_id_is_generated_when_none_is_sent(): void
    {
        $response = $this->get('/health/live');

        $response->assertOk();
        $id = $response->headers->get('X-Request-Id');
        $this->assertIsString($id);
        $this->assertMatchesRegularExpression('/^[0-9A-HJKMNP-TV-Z]{26}$/', $id, 'expected a ULID');
    }

    #[Test]
    public function a_well_formed_inbound_request_id_is_kept(): void
    {
        $this->get('/health/live', ['X-Request-Id' => 'abc-12345-def'])
            ->assertHeader('X-Request-Id', 'abc-12345-def');
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function malformedIds(): iterable
    {
        yield 'too short' => ['abc'];
        yield 'header injection attempt' => ['abcdefgh; drop'];
        yield 'too long' => [str_repeat('a', 65)];
        yield 'non ascii' => ['ééééééééé'];
    }

    #[Test]
    #[DataProvider('malformedIds')]
    public function a_malformed_inbound_request_id_is_replaced(string $inbound): void
    {
        $id = $this->get('/health/live', ['X-Request-Id' => $inbound])->headers->get('X-Request-Id');

        $this->assertNotSame($inbound, $id);
        $this->assertMatchesRegularExpression('/^[0-9A-HJKMNP-TV-Z]{26}$/', (string) $id);
    }

    #[Test]
    public function error_responses_also_carry_the_request_id(): void
    {
        $response = $this->getJson('/api/v1/does-not-exist', ['X-Request-Id' => 'req-00000001']);

        $response->assertNotFound()
            ->assertHeader('X-Request-Id', 'req-00000001')
            ->assertJsonPath('request_id', 'req-00000001');
    }
}
