<?php

declare(strict_types=1);

namespace Tests\Concerns;

use Illuminate\Foundation\Testing\RefreshDatabase;

/**
 * RefreshDatabase, but migrations run as the schema owner (connection `pgsql_owner`): the application role
 * `lumret_app` has no DDL rights (docs/DATA_MODEL.md §2). Test transactions still use the application connection.
 */
trait RefreshDatabaseAsOwner
{
    use RefreshDatabase;

    /**
     * @return array<string, mixed>
     */
    protected function migrateFreshUsing(): array
    {
        return [
            '--database' => 'pgsql_owner',
            '--drop-views' => $this->shouldDropViews(),
            '--drop-types' => $this->shouldDropTypes(),
            '--seed' => false,
        ];
    }
}
