<?php

declare(strict_types=1);

namespace Tests\Feature\Database;

use App\Kernel\Database\RlsAudit;
use Carbon\CarbonImmutable;
use Illuminate\Database\Connection;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\PendingCommand;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\RefreshDatabaseAsOwner;
use Tests\TestCase;

/**
 * Monthly partition management (docs/DATA_MODEL.md §4). The functions run DDL, so fixtures are committed: a probe
 * partitioned table is registered in setUp and removed in tearDown. Dates in 2090+ keep clear of real partitions.
 */
final class PartitionMaintenanceTest extends TestCase
{
    use RefreshDatabaseAsOwner;

    /** @var list<string> */
    protected array $connectionsToTransact = [];

    private const string PROBE = 'part_probe_events';

    protected function setUp(): void
    {
        parent::setUp();

        $this->dropProbe();
        $this->owner()->statement('create table part_probe_events (id bigint generated always as identity, ts timestamptz not null, primary key (id, ts)) partition by range (ts)');
        $this->owner()->statement('create table part_probe_events_default partition of part_probe_events default');
        $this->owner()->statement('revoke all on part_probe_events_default from lumret_app, lumret_platform, lumret_readonly');
        $this->owner()->table('partitioned_tables')->insert(['table_name' => self::PROBE, 'retention_months' => 2, 'months_ahead' => 0]);
    }

    protected function tearDown(): void
    {
        $this->dropProbe();
        parent::tearDown();
    }

    private function dropProbe(): void
    {
        $this->owner()->table('partitioned_tables')->where('table_name', self::PROBE)->delete();
        $this->owner()->statement('drop table if exists part_probe_events');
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
    private function ensure(string $from, int $months): array
    {
        /** @var list<string> */
        return collect($this->platform()->select('select name from lumret_ensure_partitions(?, ?, ?) as name', [self::PROBE, $from, $months]))->pluck('name')->all();
    }

    /**
     * @return list<string>
     */
    private function dropExpired(string $today): array
    {
        /** @var list<string> */
        return collect($this->platform()->select('select name from lumret_drop_expired_partitions(?, ?) as name', [self::PROBE, $today]))->pluck('name')->all();
    }

    /**
     * @return list<string>
     */
    private function partitions(string $table): array
    {
        /** @var list<string> */
        return $this->owner()->table('pg_inherits')
            ->join('pg_class', 'pg_class.oid', '=', 'pg_inherits.inhrelid')
            ->whereRaw('pg_inherits.inhparent = ?::regclass', [$table])
            ->orderBy('pg_class.relname')
            ->pluck('pg_class.relname')
            ->all();
    }

    private function maintain(): PendingCommand
    {
        $command = $this->artisan('lumret:partitions:maintain');
        $this->assertInstanceOf(PendingCommand::class, $command);

        return $command;
    }

    #[Test]
    public function audit_events_are_registered_and_partitioned_ahead_by_the_migration(): void
    {
        $this->assertEquals(
            (object) ['retention_months' => 24, 'months_ahead' => 3],
            $this->owner()->table('partitioned_tables')->where('table_name', 'audit_events')->first(['retention_months', 'months_ahead']),
        );

        $month = CarbonImmutable::now('UTC')->startOfMonth();
        $existing = $this->partitions('audit_events');
        foreach (range(0, 3) as $ahead) {
            $this->assertContains('audit_events_'.$month->addMonths($ahead)->format('\yY\mm'), $existing);
        }
    }

    #[Test]
    public function partitions_are_created_per_utc_month_and_only_once(): void
    {
        $this->assertSame(['part_probe_events_y2090m01', 'part_probe_events_y2090m02', 'part_probe_events_y2090m03'], $this->ensure('2090-01-15', 3));
        $this->assertSame([], $this->ensure('2090-01-01', 3));

        $this->owner()->table(self::PROBE)->insert([['ts' => '2090-02-28 23:59:59+00'], ['ts' => '2090-03-01 00:00:00+00']]);
        $this->assertSame(
            ['part_probe_events_y2090m02', 'part_probe_events_y2090m03'],
            $this->owner()->table(self::PROBE)->orderBy('ts')->selectRaw('tableoid::regclass::text as part')->pluck('part')->all(),
        );
    }

    #[Test]
    public function new_partitions_are_not_directly_accessible_and_the_audit_checks_it(): void
    {
        $this->ensure('2090-01-01', 1);

        foreach (['lumret_app', 'lumret_platform', 'lumret_readonly'] as $role) {
            $this->assertFalse((bool) $this->owner()->scalar(
                "select has_table_privilege(?, 'part_probe_events_y2090m01', 'select,insert,update,delete')",
                [$role],
            ), $role);
        }
        $this->assertSame([], $this->app->make(RlsAudit::class)->violations());

        $this->owner()->statement('grant select on part_probe_events_y2090m01 to lumret_app');
        $this->assertContains('part_probe_events_y2090m01: partition directly accessible', $this->app->make(RlsAudit::class)->violations());
    }

    #[Test]
    public function partitions_past_the_retention_period_are_dropped(): void
    {
        $this->ensure('2090-01-01', 6);

        // retention 2 months, today 2090-06-10 → cutoff 2090-04-01: partitions ending on or before it go.
        $this->assertSame(['part_probe_events_y2090m01', 'part_probe_events_y2090m02', 'part_probe_events_y2090m03'], $this->dropExpired('2090-06-10'));
        $this->assertSame(['part_probe_events_default', 'part_probe_events_y2090m04', 'part_probe_events_y2090m05', 'part_probe_events_y2090m06'], $this->partitions(self::PROBE));
        $this->assertSame([], $this->dropExpired('2090-06-10'));
    }

    #[Test]
    public function tables_without_retention_keep_every_partition(): void
    {
        $this->owner()->table('partitioned_tables')->where('table_name', self::PROBE)->update(['retention_months' => null]);
        $this->ensure('2090-01-01', 2);

        $this->assertSame([], $this->dropExpired('2099-01-01'));
    }

    #[Test]
    public function only_registered_tables_can_be_maintained(): void
    {
        $this->expectException(QueryException::class);
        $this->expectExceptionMessage('not registered for partition maintenance');
        $this->platform()->select("select * from lumret_ensure_partitions('tenants', '2090-01-01', 1)");
    }

    #[Test]
    public function the_application_role_cannot_run_partition_maintenance(): void
    {
        $this->expectException(QueryException::class);
        $this->expectExceptionMessage('permission denied');
        DB::select("select * from lumret_ensure_partitions('part_probe_events', '2090-01-01', 1)");
    }

    #[Test]
    public function rows_waiting_in_the_default_partition_block_creation_of_their_month(): void
    {
        $this->owner()->table(self::PROBE)->insert(['ts' => '2091-05-10 12:00:00+00']);

        $this->expectException(QueryException::class);
        $this->ensure('2091-05-01', 1);
    }

    #[Test]
    public function the_maintenance_command_processes_every_registered_table(): void
    {
        $this->maintain()
            ->expectsOutputToContain('audit_events: ok')
            ->expectsOutputToContain('part_probe_events: ok')
            ->assertSuccessful();

        $this->assertContains('part_probe_events_'.CarbonImmutable::now('UTC')->format('\yY\mm'), $this->partitions(self::PROBE));
    }

    #[Test]
    public function the_maintenance_command_reports_a_failing_table_and_still_runs_the_others(): void
    {
        // A row for the current month waits in the default partition, so that month's partition cannot be created.
        $this->owner()->table(self::PROBE)->insert(['ts' => CarbonImmutable::now('UTC')->toIso8601String()]);

        $this->maintain()
            ->expectsOutputToContain('part_probe_events: failed')
            ->expectsOutputToContain('audit_events: ok')
            ->assertFailed();
    }
}
