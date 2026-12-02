<?php

declare(strict_types=1);

namespace Tests\Feature\Database;

use App\Kernel\Database\DestructiveCommandGuard;
use Illuminate\Testing\PendingCommand;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Destructive database commands are refused outside local/testing before any database access (CLAUDE.md §6).
 */
final class DestructiveCommandGuardTest extends TestCase
{
    protected function tearDown(): void
    {
        DestructiveCommandGuard::apply('testing');
        parent::tearDown();
    }

    /**
     * @return iterable<string, array{string, array<string, mixed>}>
     */
    public static function destructiveCommands(): iterable
    {
        yield 'migrate:fresh' => ['migrate:fresh', ['--force' => true]];
        yield 'migrate:refresh' => ['migrate:refresh', ['--force' => true]];
        yield 'migrate:reset' => ['migrate:reset', ['--force' => true]];
        yield 'migrate:rollback' => ['migrate:rollback', ['--force' => true]];
        yield 'db:wipe' => ['db:wipe', ['--force' => true]];
    }

    /**
     * @param  array<string, mixed>  $parameters
     */
    #[Test]
    #[DataProvider('destructiveCommands')]
    public function destructive_commands_are_refused_on_staging_and_production(string $command, array $parameters): void
    {
        foreach (['production', 'staging'] as $environment) {
            $this->assertTrue(DestructiveCommandGuard::apply($environment));

            $pending = $this->artisan($command, $parameters);
            $this->assertInstanceOf(PendingCommand::class, $pending);
            $pending->expectsOutputToContain('prohibited from running in this environment')->assertFailed()->run();
        }
    }

    #[Test]
    public function local_and_testing_allow_them(): void
    {
        $this->assertFalse(DestructiveCommandGuard::apply('local'));
        $this->assertFalse(DestructiveCommandGuard::apply('testing'));
    }

    #[Test]
    public function the_kernel_applies_the_guard_for_the_running_environment(): void
    {
        // Booted in "testing" (phpunit.xml): allowed. Any other name is refused, including typos of allowed ones.
        $this->assertFalse(DestructiveCommandGuard::apply((string) $this->app->environment()));
        $this->assertTrue(DestructiveCommandGuard::apply('Local'));
        $this->assertTrue(DestructiveCommandGuard::apply(''));
    }
}
