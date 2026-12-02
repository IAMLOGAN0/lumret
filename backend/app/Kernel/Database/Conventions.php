<?php

declare(strict_types=1);

namespace App\Kernel\Database;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Schema\ColumnDefinition;

/**
 * Column and key conventions for migrations (docs/DATA_MODEL.md §1). Every LUMRET table is built with these
 * helpers so the integrity suite (02-T7) can check one shape.
 */
final class Conventions
{
    /**
     * `id bigint generated always as identity` — internal id, never exposed (public ids are random tokens).
     * For platform tables; the caller declares the primary key (`$table->primary('id')`).
     */
    public static function identity(Blueprint $table): ColumnDefinition
    {
        return $table->bigInteger('id')->generatedAs()->always();
    }

    /**
     * Keys of a tenant-owned table: `tenant_id bigint not null`, identity `id`, `primary key (tenant_id, id)`.
     * Row-level security is added by the tenant-table helper of 02-T3.
     */
    public static function tenantKeys(Blueprint $table): void
    {
        $table->bigInteger('tenant_id');
        self::identity($table);
        $table->primary(['tenant_id', 'id']);
    }

    /**
     * `tenant_id → tenants(id)`, restrict on delete: tenant rows never outlive or silently vanish with their tenant.
     */
    public static function belongsToTenant(Blueprint $table): void
    {
        $table->foreign('tenant_id')->references('id')->on('tenants')->restrictOnDelete();
    }

    /**
     * Composite foreign key `(tenant_id, <column>) → <references>(tenant_id, id)`: a row can never point into
     * another tenant. Deleting a referenced row is restricted; cascades are a deliberate per-table decision.
     */
    public static function tenantForeign(Blueprint $table, string $column, string $references): void
    {
        $table->foreign(['tenant_id', $column])
            ->references(['tenant_id', 'id'])
            ->on($references)
            ->restrictOnDelete();
    }

    /**
     * Case-insensitive text (`citext`, extension enabled by migration 2026_12_02_000001).
     */
    public static function citext(Blueprint $table, string $column): ColumnDefinition
    {
        return $table->rawColumn($column, 'citext');
    }

    /**
     * `created_at` / `updated_at` as `timestamptz not null default current_timestamp`.
     */
    public static function timestamps(Blueprint $table): void
    {
        $table->timestampTz('created_at')->useCurrent();
        $table->timestampTz('updated_at')->useCurrent();
    }
}
