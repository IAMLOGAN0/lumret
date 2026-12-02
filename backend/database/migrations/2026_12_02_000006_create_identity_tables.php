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
 * Identity (PHASE-03 spec S1, S3, S6, S7; DEC-020). Users are global; they and their credentials are visible to the
 * application only for the signed-in user (`app.user_id`). Lookups before authentication go through the platform
 * role inside the Identity module. Sessions live in Redis (DEC-019), so there is no sessions table.
 */
return new class extends Migration
{
    public function up(): void
    {
        // --- users: one row per person ---
        Schema::create('users', function (Blueprint $table): void {
            Conventions::identity($table)->primary();
            $table->text('public_id')->unique();
            Conventions::citext($table, 'email')->unique();
            $table->text('name');
            $table->text('password');
            $table->text('status')->default('active');
            $table->text('locale')->default('cs');
            $table->boolean('is_platform_admin')->default(false);
            $table->integer('auth_version')->default(1);
            $table->timestampTz('email_verified_at')->nullable();
            $table->timestampTz('last_login_at')->nullable();
            Conventions::timestamps($table);
            $table->timestampTz('deleted_at')->nullable();
        });
        Ddl::allowedValues('users', 'status', ['active', 'inactive']);
        Ddl::allowedValues('users', 'locale', ['cs', 'sk', 'de', 'hu', 'pl', 'en']);
        Ddl::check('users', 'users_public_id_format', "public_id ~ '^[A-Za-z0-9_-]{22}$'");
        Ddl::check('users', 'users_email_format', "email::text ~ '^[^@[:space:]]+@[^@[:space:]]+\\.[^@[:space:]]+$' and length(email) <= 254");
        Ddl::check('users', 'users_name_not_blank', 'length(btrim(name)) > 0');
        Ddl::check('users', 'users_auth_version_positive', 'auth_version > 0');
        Rls::enableUserIsolation('users', 'id');
        DB::statement('revoke insert, delete, truncate on users from lumret_app');

        // --- invitations to join a tenant (accepted by the invited e-mail, S3) ---
        Schema::create('user_invitations', function (Blueprint $table): void {
            Conventions::tenantKeys($table);
            Conventions::citext($table, 'email');
            $table->text('token_hash')->unique(); // sha256 (hex) of the token; tokens are never stored
            $table->bigInteger('invited_by_user_id')->nullable(); // null = platform (tenant owner invitation, DEC-004)
            $table->timestampTz('expires_at');
            $table->timestampTz('accepted_at')->nullable();
            $table->bigInteger('accepted_user_id')->nullable();
            $table->timestampTz('revoked_at')->nullable();
            Conventions::timestamps($table);
            Conventions::belongsToTenant($table);
            $table->foreign('invited_by_user_id')->references('id')->on('users')->restrictOnDelete();
            $table->foreign('accepted_user_id')->references('id')->on('users')->restrictOnDelete();
            $table->index('invited_by_user_id');
            $table->index('accepted_user_id');
            $table->index(['tenant_id', 'email']);
        });
        Ddl::check('user_invitations', 'user_invitations_token_hash_format', "token_hash ~ '^[0-9a-f]{64}$'");
        Ddl::check('user_invitations', 'user_invitations_accepted_consistent', '(accepted_at is null) = (accepted_user_id is null)');
        Rls::enableTenantIsolation('user_invitations');

        // --- password reset tokens (S7): platform role only ---
        Schema::create('password_reset_tokens', function (Blueprint $table): void {
            Conventions::identity($table)->primary();
            $table->bigInteger('user_id');
            $table->text('token_hash')->unique(); // sha256 (hex)
            $table->timestampTz('expires_at');
            $table->timestampTz('used_at')->nullable();
            $table->timestampTz('created_at')->useCurrent();
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            $table->index('user_id');
        });
        Ddl::check('password_reset_tokens', 'password_reset_tokens_token_hash_format', "token_hash ~ '^[0-9a-f]{64}$'");
        Rls::enableUserIsolation('password_reset_tokens');
        DB::statement('revoke all on password_reset_tokens from lumret_app, lumret_readonly');

        // --- TOTP (S6): secret encrypted by the application, last accepted time step against replay ---
        Schema::create('user_mfa_totp', function (Blueprint $table): void {
            $table->bigInteger('user_id')->primary();
            $table->text('secret');
            $table->timestampTz('confirmed_at')->nullable();
            $table->bigInteger('last_used_step')->nullable();
            Conventions::timestamps($table);
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });
        Rls::enableUserIsolation('user_mfa_totp');

        // --- recovery codes (S6): stored hashed, single use ---
        Schema::create('mfa_recovery_codes', function (Blueprint $table): void {
            Conventions::identity($table)->primary();
            $table->bigInteger('user_id');
            $table->text('code_hash');
            $table->timestampTz('used_at')->nullable();
            $table->timestampTz('created_at')->useCurrent();
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            $table->unique(['user_id', 'code_hash']);
        });
        Rls::enableUserIsolation('mfa_recovery_codes');

        // Credentials are never part of support/reporting reads.
        DB::statement('revoke all on user_mfa_totp, mfa_recovery_codes from lumret_readonly');
    }

    public function down(): void
    {
        Schema::dropIfExists('mfa_recovery_codes');
        Schema::dropIfExists('user_mfa_totp');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('user_invitations');
        Schema::dropIfExists('users');
    }
};
