<?php

declare(strict_types=1);

use App\Kernel\Database\Conventions;
use App\Kernel\Database\Ddl;
use App\Kernel\Database\Rls;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 02 core tables (docs/DATA_MODEL.md §5): tenants, tenant_modules, tenant_settings, feature_flags,
 * tenant_feature_flags, audit_events (partitioned), outbox_messages, seed_runs.
 *
 * Privileges narrower than the defaults of 2026_12_02_000002 are revoked here, next to the table they concern.
 */
return new class extends Migration
{
    private const string KEY = "'^[a-z][a-z0-9_]*$'";

    private const string DOTTED_KEY = "'^[a-z][a-z0-9_]*(\\.[a-z][a-z0-9_]*)*$'";

    private const string EVENT_NAME = "'^[a-z][a-z0-9_]*(\\.[a-z][a-z0-9_]*)+$'";

    public function up(): void
    {
        // --- tenants: the root; created by platform administrators (DEC-004) ---
        Schema::create('tenants', function (Blueprint $table): void {
            Conventions::identity($table)->primary();
            $table->text('public_id')->unique();
            Conventions::citext($table, 'slug')->unique();
            $table->text('name');
            $table->text('status')->default('active');
            $table->boolean('sending_paused')->default(false); // R1.7
            $table->text('default_locale')->default('cs');
            $table->text('timezone')->default('Europe/Prague');
            Conventions::timestamps($table);
        });
        Ddl::allowedValues('tenants', 'status', ['active', 'suspended', 'closed']);
        Ddl::allowedValues('tenants', 'default_locale', ['cs', 'sk', 'de', 'hu', 'pl', 'en']);
        Ddl::check('tenants', 'tenants_public_id_format', "public_id ~ '^[A-Za-z0-9_-]{22}$'");
        Ddl::check('tenants', 'tenants_slug_format', "slug::text ~ '^[a-z0-9]([a-z0-9-]{0,61}[a-z0-9])?$'");
        Ddl::check('tenants', 'tenants_name_not_blank', 'length(btrim(name)) > 0');
        Ddl::check('tenants', 'tenants_timezone_not_blank', 'length(btrim(timezone)) > 0');
        Rls::enableTenantIsolation('tenants', 'id');
        DB::statement('revoke insert, delete on tenants from lumret_app');

        // --- tenant_modules: the tenant's package (capability = role ∩ package, Phase 04) ---
        Schema::create('tenant_modules', function (Blueprint $table): void {
            Conventions::tenantKeys($table);
            $table->text('module');
            $table->boolean('enabled')->default(true);
            Conventions::timestamps($table);
            $table->unique(['tenant_id', 'module']);
            Conventions::belongsToTenant($table);
        });
        Ddl::check('tenant_modules', 'tenant_modules_module_format', 'module ~ '.self::KEY);
        Rls::enableTenantIsolation('tenant_modules');

        // --- tenant_settings: typed by a settings DTO per key ---
        Schema::create('tenant_settings', function (Blueprint $table): void {
            Conventions::tenantKeys($table);
            $table->text('key');
            $table->jsonb('value');
            Conventions::timestamps($table);
            $table->unique(['tenant_id', 'key']);
            Conventions::belongsToTenant($table);
        });
        Ddl::check('tenant_settings', 'tenant_settings_key_format', 'key ~ '.self::DOTTED_KEY);
        Rls::enableTenantIsolation('tenant_settings');

        // --- feature_flags: platform definitions; the application only reads them ---
        Schema::create('feature_flags', function (Blueprint $table): void {
            Conventions::identity($table)->primary();
            $table->text('key')->unique();
            $table->text('description');
            $table->boolean('default_enabled')->default(false);
            Conventions::timestamps($table);
        });
        Ddl::check('feature_flags', 'feature_flags_key_format', 'key ~ '.self::KEY);
        DB::statement('revoke insert, update, delete on feature_flags from lumret_app');

        // --- tenant_feature_flags: per-tenant overrides ---
        Schema::create('tenant_feature_flags', function (Blueprint $table): void {
            Conventions::tenantKeys($table);
            $table->bigInteger('feature_flag_id');
            $table->boolean('enabled');
            Conventions::timestamps($table);
            $table->unique(['tenant_id', 'feature_flag_id']);
            Conventions::belongsToTenant($table);
            $table->foreign('feature_flag_id')->references('id')->on('feature_flags')->restrictOnDelete();
        });
        Rls::enableTenantIsolation('tenant_feature_flags');

        // --- audit_events: append-only, monthly partitions (02-T5 creates them ahead; the default partition is the
        //     safety net). tenant_id null = platform event, invisible under the tenant policy. ---
        DB::statement(<<<'SQL'
            create table audit_events (
                id bigint generated always as identity,
                tenant_id bigint references tenants (id) on delete restrict,
                occurred_at timestamptz not null default current_timestamp,
                actor_type text not null,
                actor_id bigint,
                impersonator_id bigint,
                action text not null,
                subject_type text,
                subject_id bigint,
                request_id text,
                changes jsonb not null default '{}'::jsonb,
                primary key (id, occurred_at)
            ) partition by range (occurred_at)
            SQL);
        DB::statement('create table audit_events_default partition of audit_events default');
        DB::statement('create index audit_events_tenant_id_occurred_at_index on audit_events (tenant_id, occurred_at)');
        Ddl::allowedValues('audit_events', 'actor_type', ['user', 'api_client', 'system', 'platform']);
        Ddl::check('audit_events', 'audit_events_action_format', 'action ~ '.self::EVENT_NAME);
        Rls::enableTenantIsolation('audit_events');
        DB::statement('revoke update, delete, truncate on audit_events from lumret_app, lumret_platform');
        DB::statement('revoke all on audit_events_default from lumret_app, lumret_platform, lumret_readonly');

        // --- outbox_messages: written with the domain change, published by a platform job ---
        Schema::create('outbox_messages', function (Blueprint $table): void {
            Conventions::identity($table)->primary();
            $table->bigInteger('tenant_id')->nullable();
            $table->text('event_type');
            $table->jsonb('payload');
            $table->timestampTz('occurred_at')->useCurrent();
            $table->timestampTz('available_at')->useCurrent();
            $table->timestampTz('published_at')->nullable();
            $table->integer('attempts')->default(0);
            $table->text('last_error')->nullable();
            $table->index(['tenant_id', 'occurred_at']);
            Conventions::belongsToTenant($table);
        });
        DB::statement('create index outbox_messages_unpublished_index on outbox_messages (available_at) where published_at is null');
        Ddl::check('outbox_messages', 'outbox_messages_event_type_format', 'event_type ~ '.self::EVENT_NAME);
        Ddl::check('outbox_messages', 'outbox_messages_attempts_non_negative', 'attempts >= 0');
        Rls::enableTenantIsolation('outbox_messages');
        DB::statement('revoke update, delete on outbox_messages from lumret_app');

        // --- seed_runs: one row per seeder version (02-T6); not visible to the application ---
        Schema::create('seed_runs', function (Blueprint $table): void {
            Conventions::identity($table)->primary();
            $table->text('seeder');
            $table->text('version');
            $table->text('checksum');
            $table->text('environment');
            $table->timestampTz('ran_at')->useCurrent();
            $table->unique(['seeder', 'version']);
        });
        DB::statement('revoke all on seed_runs from lumret_app, lumret_readonly');
    }

    public function down(): void
    {
        Schema::dropIfExists('seed_runs');
        Schema::dropIfExists('outbox_messages');
        DB::statement('drop table if exists audit_events');
        Schema::dropIfExists('tenant_feature_flags');
        Schema::dropIfExists('feature_flags');
        Schema::dropIfExists('tenant_settings');
        Schema::dropIfExists('tenant_modules');
        Schema::dropIfExists('tenants');
    }
};
