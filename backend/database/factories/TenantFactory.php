<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Kernel\Ids\PublicId;
use Illuminate\Database\ConnectionInterface;

/**
 * Synthetic tenants (no real names; random suffixes). Writes through the given connection — the platform role in
 * seeders and tests, because tenants are created by the platform (DEC-004).
 */
final readonly class TenantFactory
{
    public function __construct(private ConnectionInterface $db) {}

    /**
     * @param  array{slug?: string, name?: string, status?: string, default_locale?: string, sending_paused?: bool}  $overrides
     */
    public function create(array $overrides = []): int
    {
        $suffix = bin2hex(random_bytes(5));

        return $this->db->table('tenants')->insertGetId(array_merge([
            'public_id' => PublicId::generate(),
            'slug' => "test-{$suffix}",
            'name' => "Test Tenant {$suffix}",
        ], $overrides));
    }
}
