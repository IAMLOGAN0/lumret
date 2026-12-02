<?php

declare(strict_types=1);

namespace Tests\Feature\Database;

use App\Kernel\Database\Integrity\SchemaRules;
use App\Kernel\Database\Integrity\SchemaSnapshot;
use App\Kernel\Database\RlsAudit;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\PendingCommand;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\RefreshDatabaseAsOwner;
use Tests\TestCase;

/**
 * Schema part of the data-integrity suite (TESTING_STRATEGY §1, blocking from Phase 02). Runs as the owner inside
 * a rolled-back transaction, so fixture tables with deliberate violations never persist.
 */
final class SchemaIntegrityTest extends TestCase
{
    use RefreshDatabaseAsOwner;

    /** @var list<string> */
    protected array $connectionsToTransact = ['pgsql_owner'];

    private function rules(): SchemaRules
    {
        return new SchemaRules(DB::connection('pgsql_owner'));
    }

    #[Test]
    public function the_migrated_schema_matches_the_committed_snapshot(): void
    {
        $committed = file_get_contents(database_path(SchemaSnapshot::PATH));
        $this->assertIsString($committed);

        $this->assertSame(
            $committed,
            (new SchemaSnapshot(DB::connection('pgsql_owner')))->generate(),
            'The schema differs from database/schema/lumret.snapshot. If the change is intended, run '
            .'`php artisan lumret:db:schema-snapshot` and commit the reviewed diff with the migration.',
        );
    }

    #[Test]
    public function the_snapshot_check_command_passes_on_the_migrated_schema_and_fails_on_a_change(): void
    {
        $this->snapshotCheck()->expectsOutputToContain('Schema matches the committed snapshot.')->assertSuccessful()->run();

        DB::connection('pgsql_owner')->statement('create table drift_probe (id bigint generated always as identity primary key)');
        $this->snapshotCheck()->expectsOutputToContain('Schema differs')->assertFailed()->run();
    }

    private function snapshotCheck(): PendingCommand
    {
        $command = $this->artisan('lumret:db:schema-snapshot', ['--check' => true]);
        $this->assertInstanceOf(PendingCommand::class, $command);

        return $command;
    }

    #[Test]
    public function the_migrated_schema_follows_every_rule(): void
    {
        $this->assertSame([], $this->rules()->violations());
        $this->assertSame([], (new RlsAudit(DB::connection('pgsql_owner')))->violations());
    }

    #[Test]
    public function the_rules_detect_each_kind_of_violation(): void
    {
        $owner = DB::connection('pgsql_owner');
        $owner->statement('create table bad_no_pk (x integer)');
        $owner->statement('create table bad_serial (id bigserial primary key)');
        $owner->statement('create table bad_tenant (tenant_id bigint, id bigint generated always as identity, primary key (id))');
        $owner->statement('create table bad_types (id bigint generated always as identity primary key, at timestamp, data json)');
        $owner->statement('create table bad_fk (id bigint generated always as identity primary key, flag_id bigint references feature_flags (id))');
        $owner->statement("create type bad_mood as enum ('happy')");

        $violations = $this->rules()->violations();

        foreach ([
            'bad_no_pk: no primary key',
            'bad_serial: id is not generated always as identity',
            'bad_tenant: tenant_id is nullable',
            'bad_tenant: tenant_id has no foreign key to tenants(id)',
            'bad_types.at: column uses timestamp without time zone',
            'bad_types.data: column uses json instead of jsonb',
            'bad_fk.bad_fk_flag_id_fkey: foreign key without an index leading with its columns',
            'bad_mood: enum type (use text + check constraint)',
        ] as $expected) {
            $this->assertContains($expected, $violations);
        }
        $this->assertCount(8, $violations);
    }

    #[Test]
    public function an_index_leading_with_the_foreign_key_columns_satisfies_the_rule(): void
    {
        $owner = DB::connection('pgsql_owner');
        $owner->statement('create table ok_fk (id bigint generated always as identity primary key, flag_id bigint references feature_flags (id), note text)');
        $owner->statement('create index ok_fk_flag_note on ok_fk (flag_id, note)');

        $this->assertSame([], $this->rules()->violations());
    }
}
