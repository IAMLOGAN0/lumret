<?php

declare(strict_types=1);

namespace App\Kernel\Database;

use App\Kernel\Tenancy\TenantContext;
use App\Kernel\Tenancy\TenantContextMissing;
use Closure;
use Illuminate\Database\DatabaseManager;

/**
 * Runs work on tenant data inside a transaction that carries the tenant for row-level security:
 * `set_config('app.tenant_id', <id>, true)` ≙ `SET LOCAL`, so the setting ends with the transaction and never
 * leaks to the next request or job on a pooled connection (docs/DATA_MODEL.md §3).
 *
 * The id comes from TenantContext only (never request input). Without a context it fails closed; outside such a
 * transaction tenant tables return no rows.
 */
final readonly class TenantDatabase
{
    public function __construct(
        private TenantContext $context,
        private DatabaseManager $db,
    ) {}

    /**
     * @template T
     *
     * @param  Closure(): T  $callback
     * @return T
     *
     * @throws TenantContextMissing
     */
    public function transaction(Closure $callback, ?string $connection = null): mixed
    {
        $tenantId = $this->context->id();
        $db = $this->db->connection($connection);

        return $db->transaction(static function () use ($db, $tenantId, $callback): mixed {
            $db->select('select set_config(?, ?, true)', [Rls::TENANT_SETTING, (string) $tenantId]);

            return $callback();
        });
    }
}
