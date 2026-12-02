<?php

declare(strict_types=1);

namespace Tests\Feature\Database;

use App\Kernel\Database\Conventions;
use App\Kernel\Database\Ddl;
use Illuminate\Database\QueryException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\RefreshDatabaseAsOwner;
use Tests\TestCase;

/**
 * Integration tests against the real PostgreSQL test database (docs/DATA_MODEL.md §1).
 * Fixture tables are created inside the test transaction (PostgreSQL DDL is transactional) and vanish on rollback.
 * DDL needs the schema owner, so this test runs entirely on the `pgsql_owner` connection.
 */
final class MigrationConventionsTest extends TestCase
{
    use RefreshDatabaseAsOwner;

    /** @var list<string> */
    protected array $connectionsToTransact = ['pgsql_owner'];

    protected function setUp(): void
    {
        parent::setUp();
        DB::setDefaultConnection('pgsql_owner');

        Schema::create('conv_parents', function (Blueprint $table): void {
            Conventions::tenantKeys($table);
            Conventions::citext($table, 'code');
            $table->text('status');
            Conventions::timestamps($table);
            $table->unique(['tenant_id', 'code']);
        });
        Ddl::allowedValues('conv_parents', 'status', ['active', 'closed']);

        Schema::create('conv_children', function (Blueprint $table): void {
            Conventions::tenantKeys($table);
            $table->bigInteger('parent_id');
            Conventions::timestamps($table);
            Conventions::tenantForeign($table, 'parent_id', 'conv_parents');
        });
    }

    private function parent(int $tenantId, string $code, string $status = 'active'): int
    {
        return DB::table('conv_parents')->insertGetId(['tenant_id' => $tenantId, 'code' => $code, 'status' => $status]);
    }

    #[Test]
    public function the_internal_id_is_generated_always_as_identity(): void
    {
        $column = DB::selectOne(
            "select is_identity, identity_generation, data_type from information_schema.columns
              where table_name = 'conv_parents' and column_name = 'id'",
        );

        $this->assertEquals((object) ['is_identity' => 'YES', 'identity_generation' => 'ALWAYS', 'data_type' => 'bigint'], $column);

        $this->expectException(QueryException::class);
        DB::insert("insert into conv_parents (tenant_id, id, code, status) values (1, 99, 'x', 'active')");
    }

    #[Test]
    public function the_primary_key_is_tenant_id_then_id(): void
    {
        $columns = DB::select(
            "select a.attname from pg_index i
               join pg_attribute a on a.attrelid = i.indrelid and a.attnum = any(i.indkey)
              where i.indrelid = 'conv_parents'::regclass and i.indisprimary
              order by array_position(i.indkey, a.attnum)",
        );

        $this->assertSame(['tenant_id', 'id'], collect($columns)->pluck('attname')->all());
    }

    #[Test]
    public function tenant_id_is_required(): void
    {
        $this->expectException(QueryException::class);
        DB::insert("insert into conv_parents (code, status) values ('x', 'active')");
    }

    #[Test]
    public function a_child_cannot_reference_a_parent_of_another_tenant(): void
    {
        $parentOfTenant1 = $this->parent(1, 'a');

        DB::insert('insert into conv_children (tenant_id, parent_id) values (1, ?)', [$parentOfTenant1]);
        $this->assertSame(1, DB::table('conv_children')->count());

        $this->expectException(QueryException::class);
        DB::insert('insert into conv_children (tenant_id, parent_id) values (2, ?)', [$parentOfTenant1]);
    }

    #[Test]
    public function a_referenced_parent_cannot_be_deleted(): void
    {
        $parent = $this->parent(1, 'a');
        DB::insert('insert into conv_children (tenant_id, parent_id) values (1, ?)', [$parent]);

        $this->expectException(QueryException::class);
        DB::delete('delete from conv_parents where tenant_id = 1 and id = ?', [$parent]);
    }

    #[Test]
    public function allowed_values_reject_anything_else(): void
    {
        $this->parent(1, 'ok', 'closed');

        $this->expectException(QueryException::class);
        $this->parent(1, 'bad', 'deleted');
    }

    #[Test]
    public function citext_keys_are_unique_case_insensitively_within_a_tenant(): void
    {
        $this->parent(1, 'Demo-Alpha');
        $this->parent(2, 'demo-alpha'); // another tenant: allowed

        $this->assertSame(1, DB::table('conv_parents')->where('tenant_id', 1)->where('code', 'DEMO-ALPHA')->count());

        $this->expectException(QueryException::class);
        $this->parent(1, 'demo-ALPHA');
    }

    #[Test]
    public function timestamps_are_timestamptz_with_defaults(): void
    {
        $columns = DB::select(
            "select column_name, data_type, is_nullable, column_default is not null as has_default
               from information_schema.columns
              where table_name = 'conv_parents' and column_name in ('created_at', 'updated_at')
              order by column_name",
        );

        $expected = static fn (string $name): object => (object) [
            'column_name' => $name, 'data_type' => 'timestamp with time zone', 'is_nullable' => 'NO', 'has_default' => true,
        ];
        $this->assertEquals([$expected('created_at'), $expected('updated_at')], $columns);
    }
}
