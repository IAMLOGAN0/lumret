<?php

declare(strict_types=1);

namespace Tests\Feature\Kernel;

use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Tests refresh and truncate their database, so they must never reach the development database, whatever the
 * container or shell exports (phpunit.xml pins these in $_ENV and $_SERVER).
 */
final class TestEnvironmentTest extends TestCase
{
    #[Test]
    public function tests_always_run_in_the_testing_environment_against_the_test_database(): void
    {
        $this->assertSame('testing', $this->app->environment());
        $this->assertSame('lumret_test', config('database.connections.pgsql.database'));
        $this->assertSame('lumret_test', config('database.connections.pgsql_owner.database'));
        $this->assertSame('lumret_test', config('database.connections.pgsql_platform.database'));
        $this->assertEmpty(config('database.connections.pgsql.url'));
    }
}
