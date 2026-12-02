<?php

declare(strict_types=1);

use App\Kernel\Database\Conventions;
use App\Kernel\Database\Ddl;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Monthly partition management (docs/DATA_MODEL.md §4).
 *
 * Creating and dropping partitions is DDL, which only the schema owner may run, while maintenance runs as the
 * platform role. Two SECURITY DEFINER functions owned by the schema owner bridge that, restricted to the tables in
 * `partitioned_tables`. Months are UTC months. Every new partition loses all direct privileges: a partition queried
 * directly would not apply the parent's row-level security.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('partitioned_tables', function (Blueprint $table): void {
            $table->text('table_name')->primary();
            $table->integer('retention_months')->nullable(); // null = keep every partition
            $table->integer('months_ahead')->default(3);
            Conventions::timestamps($table);
        });
        Ddl::check('partitioned_tables', 'partitioned_tables_table_name_format', "table_name ~ '^[a-z][a-z0-9_]{0,50}$'");
        Ddl::check('partitioned_tables', 'partitioned_tables_retention_positive', 'retention_months is null or retention_months > 0');
        Ddl::check('partitioned_tables', 'partitioned_tables_months_ahead_range', 'months_ahead between 0 and 24');
        DB::statement('revoke all on partitioned_tables from lumret_app, lumret_readonly');
        DB::statement('revoke insert, update, delete on partitioned_tables from lumret_platform');

        DB::statement(<<<'SQL'
            create or replace function lumret_ensure_partitions(p_table text, p_from date, p_months integer)
            returns setof text
            language plpgsql
            security definer
            set search_path = public, pg_temp
            set timezone = 'UTC'
            as $fn$
            declare
                v_month date;
                v_name text;
            begin
                if not exists (select 1 from partitioned_tables where table_name = p_table) then
                    raise exception 'table % is not registered for partition maintenance', p_table;
                end if;
                if p_months is null or p_months < 1 or p_months > 36 then
                    raise exception 'months must be between 1 and 36';
                end if;

                for i in 0 .. p_months - 1 loop
                    v_month := (date_trunc('month', p_from) + make_interval(months => i))::date;
                    v_name := format('%s_y%s', p_table, to_char(v_month, 'YYYY"m"MM'));
                    if to_regclass(v_name) is null then
                        execute format('create table %I partition of %I for values from (%L) to (%L)',
                                       v_name, p_table, v_month::timestamptz, (v_month + interval '1 month')::timestamptz);
                        execute format('revoke all on %I from lumret_app, lumret_platform, lumret_readonly', v_name);
                        return next v_name;
                    end if;
                end loop;
            end
            $fn$
            SQL);

        DB::statement(<<<'SQL'
            create or replace function lumret_drop_expired_partitions(p_table text, p_today date)
            returns setof text
            language plpgsql
            security definer
            set search_path = public, pg_temp
            set timezone = 'UTC'
            as $fn$
            declare
                v_retention integer;
                v_cutoff date;
                v_partition text;
            begin
                select retention_months into v_retention from partitioned_tables where table_name = p_table;
                if not found then
                    raise exception 'table % is not registered for partition maintenance', p_table;
                end if;
                if v_retention is null then
                    return;
                end if;

                -- A partition goes when its whole month ended on or before the cutoff.
                v_cutoff := (date_trunc('month', p_today) - make_interval(months => v_retention))::date;

                for v_partition in
                    select c.relname
                      from pg_inherits i
                      join pg_class c on c.oid = i.inhrelid
                     where i.inhparent = p_table::regclass
                       and c.relname ~ ('^' || p_table || '_y[0-9]{4}m[0-9]{2}$')
                       and to_date(right(c.relname, 7), 'YYYY"m"MM') + interval '1 month' <= v_cutoff
                     order by c.relname
                loop
                    execute format('drop table %I', v_partition);
                    return next v_partition;
                end loop;
            end
            $fn$
            SQL);

        DB::statement('revoke all on function lumret_ensure_partitions(text, date, integer) from public');
        DB::statement('revoke all on function lumret_drop_expired_partitions(text, date) from public');
        DB::statement('grant execute on function lumret_ensure_partitions(text, date, integer) to lumret_platform');
        DB::statement('grant execute on function lumret_drop_expired_partitions(text, date) to lumret_platform');

        DB::table('partitioned_tables')->insert(['table_name' => 'audit_events', 'retention_months' => 24, 'months_ahead' => 3]);
        DB::select("select * from lumret_ensure_partitions('audit_events', (now() at time zone 'utc')::date, 4)");
    }

    public function down(): void
    {
        DB::statement('drop function if exists lumret_drop_expired_partitions(text, date)');
        DB::statement('drop function if exists lumret_ensure_partitions(text, date, integer)');
        // Monthly partitions of audit_events stay attached (dropping them would delete audit history);
        // the table and its partitions go with 2026_12_02_000003 when that is rolled back.
        Schema::dropIfExists('partitioned_tables');
    }
};
