<?php

declare(strict_types=1);

namespace Database\Factories;

use Illuminate\Database\ConnectionInterface;

/**
 * Tenant-aware factory: the tenant is a constructor argument and cannot be overridden per row, so a factory can
 * never write into an unintended tenant. Every factory for a tenant-owned table follows this shape.
 */
final readonly class TenantSettingFactory
{
    public function __construct(
        private ConnectionInterface $db,
        private int $tenantId,
    ) {}

    /**
     * @param  array{key?: string, value?: string}  $overrides  value is JSON
     */
    public function create(array $overrides = []): int
    {
        return $this->db->table('tenant_settings')->insertGetId([
            'key' => $overrides['key'] ?? 'test.setting_'.bin2hex(random_bytes(4)),
            'value' => $overrides['value'] ?? '{}',
            'tenant_id' => $this->tenantId,
        ]);
    }
}
