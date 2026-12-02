<?php

declare(strict_types=1);

namespace Tests\Feature\Database;

use App\Kernel\Database\Integrity\DataInvariants;
use App\Kernel\Database\Integrity\SchemaSnapshot;
use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\PendingCommand;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\RefreshDatabaseAsOwner;
use Tests\TestCase;

/**
 * Migration round trip and data invariants (TESTING_STRATEGY §1). Needs committed state across connections and
 * runs migrations itself, so no transaction wraps it; tearDown leaves the schema migrated and the tables empty.
 */
final class DataIntegrityTest extends TestCase
{
    use RefreshDatabaseAsOwner;

    /** @var list<string> */
    protected array $connectionsToTransact = [];

    protected function tearDown(): void
    {
        $this->owner()->statement('alter table tenant_settings drop constraint if exists probe_not_valid');
        $this->owner()->statement('truncate tenants, audit_events, outbox_messages restart identity cascade');
        parent::tearDown();
    }

    private function owner(): Connection
    {
        return DB::connection('pgsql_owner');
    }

    private function platform(): Connection
    {
        return DB::connection('pgsql_platform');
    }

    /**
     * @return list<string>
     */
    private function publicTables(): array
    {
        /** @var list<string> */
        return collect($this->owner()->select(
            "select relname from pg_class where relnamespace = 'public'::regnamespace and relkind in ('r', 'p') order by 1",
        ))->pluck('relname')->all();
    }

    private function integrity(): PendingCommand
    {
        return $this->command('lumret:db:integrity');
    }

    /**
     * @param  array<string, mixed>  $parameters
     */
    private function command(string $name, array $parameters = []): PendingCommand
    {
        $command = $this->artisan($name, $parameters);
        $this->assertInstanceOf(PendingCommand::class, $command);

        return $command;
    }

    #[Test]
    public function migrations_go_up_down_and_up_again_to_the_identical_schema(): void
    {
        $before = (new SchemaSnapshot($this->owner()))->generate();

        $this->command('migrate:reset', ['--database' => 'pgsql_owner', '--force' => true])->assertSuccessful()->run();
        $this->assertSame(['migrations'], $this->publicTables(), 'every down() removes what its up() created');

        $this->command('migrate', ['--database' => 'pgsql_owner', '--force' => true])->assertSuccessful()->run();
        $this->assertSame($before, (new SchemaSnapshot($this->owner()))->generate());
    }

    #[Test]
    public function a_clean_database_has_no_invariant_violations(): void
    {
        $this->assertSame([], (new DataInvariants($this->platform()))->violations());
        $this->integrity()->expectsOutputToContain('Database integrity: OK')->assertSuccessful();
    }

    #[Test]
    public function rows_in_a_default_partition_are_reported(): void
    {
        $this->platform()->table('audit_events')->insert(['actor_type' => 'system', 'action' => 'probe.far_future', 'occurred_at' => '2095-01-01 00:00:00+00']);

        $this->assertSame(['audit_events: 1 row(s) in the default partition'], (new DataInvariants($this->platform()))->violations());
        $this->integrity()->expectsOutputToContain('default partition')->assertFailed();
    }

    #[Test]
    public function unvalidated_constraints_are_reported(): void
    {
        $this->owner()->statement('alter table tenant_settings add constraint probe_not_valid check (true) not valid');

        $this->assertSame(
            ['tenant_settings.probe_not_valid: constraint not validated (existing rows unchecked)'],
            (new DataInvariants($this->platform()))->violations(),
        );
    }

    #[Test]
    public function outbox_messages_published_before_they_occurred_are_reported(): void
    {
        $this->platform()->table('outbox_messages')->insert([
            'event_type' => 'probe.event', 'payload' => '{}',
            'occurred_at' => '2026-12-02 10:00:00+00', 'published_at' => '2026-12-02 09:00:00+00',
        ]);

        $this->assertSame(['outbox_messages: 1 row(s) published before they occurred'], (new DataInvariants($this->platform()))->violations());
    }
}
