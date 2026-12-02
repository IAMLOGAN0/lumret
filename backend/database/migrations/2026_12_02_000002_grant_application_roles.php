<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Privileges of the application roles (docs/DATA_MODEL.md §2). The roles themselves are cluster-level and carry
 * passwords, so they are provisioned outside migrations (infra/docker/postgres/roles.sql).
 *
 * Default privileges cover every table the owner creates later; tables that must be narrower (append-only audit,
 * platform-only tables) revoke in their own migration. The migration ledger is owner-only.
 */
return new class extends Migration
{
    public function up(): void
    {
        $missing = DB::select(
            "select r from unnest(array['lumret_app', 'lumret_platform', 'lumret_readonly']) as r
              where not exists (select 1 from pg_roles where rolname = r)",
        );
        if ($missing !== []) {
            throw new RuntimeException(
                'Database roles missing — provision them first (infra/docker/postgres/roles.sql, run by scripts/dev.sh).',
            );
        }

        DB::statement('grant usage on schema public to lumret_app, lumret_platform, lumret_readonly');

        DB::statement('grant select, insert, update, delete on all tables in schema public to lumret_app, lumret_platform');
        DB::statement('grant select on all tables in schema public to lumret_readonly');
        DB::statement('grant usage, select on all sequences in schema public to lumret_app, lumret_platform');

        DB::statement('alter default privileges in schema public grant select, insert, update, delete on tables to lumret_app, lumret_platform');
        DB::statement('alter default privileges in schema public grant select on tables to lumret_readonly');
        DB::statement('alter default privileges in schema public grant usage, select on sequences to lumret_app, lumret_platform');

        DB::statement('revoke all on table migrations from lumret_app, lumret_platform, lumret_readonly');
        DB::statement('revoke all on sequence migrations_id_seq from lumret_app, lumret_platform, lumret_readonly');
    }

    public function down(): void
    {
        DB::statement('alter default privileges in schema public revoke all on sequences from lumret_app, lumret_platform');
        DB::statement('alter default privileges in schema public revoke all on tables from lumret_app, lumret_platform, lumret_readonly');
        DB::statement('revoke all on all sequences in schema public from lumret_app, lumret_platform, lumret_readonly');
        DB::statement('revoke all on all tables in schema public from lumret_app, lumret_platform, lumret_readonly');
        DB::statement('revoke usage on schema public from lumret_app, lumret_platform, lumret_readonly');
    }
};
