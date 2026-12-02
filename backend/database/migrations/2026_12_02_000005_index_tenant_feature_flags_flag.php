<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Index for the foreign key tenant_feature_flags.feature_flag_id (found by the schema rules of 02-T7): without it,
 * deleting or checking a feature flag scans every tenant's overrides.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenant_feature_flags', function (Blueprint $table): void {
            $table->index('feature_flag_id');
        });
    }

    public function down(): void
    {
        Schema::table('tenant_feature_flags', function (Blueprint $table): void {
            $table->dropIndex(['feature_flag_id']);
        });
    }
};
