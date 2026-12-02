<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Kernel\Seeding\DevelopmentSeeder;
use Database\Factories\TenantFactory;
use Illuminate\Support\Facades\DB;

/**
 * Two synthetic demo tenants for development and demos. Idempotent by slug. Login credentials for their owners
 * are generated (and printed once) by the identity seeders of Phase 03 (03-T8) — there are no users before that.
 */
final class DemoTenantsSeeder extends DevelopmentSeeder
{
    public const array TENANTS = ['demo-alpha' => 'Demo Alpha', 'demo-beta' => 'Demo Beta'];

    public const array MODULES = ['surveys', 'respondents', 'delivery', 'reporting', 'cases'];

    public function run(): void
    {
        $db = DB::connection('pgsql_platform');
        $factory = new TenantFactory($db);

        foreach (self::TENANTS as $slug => $name) {
            $db->transaction(function () use ($db, $factory, $slug, $name): void {
                $existing = $db->table('tenants')->where('slug', $slug)->value('id');
                $tenantId = is_numeric($existing) ? (int) $existing : $factory->create(['slug' => $slug, 'name' => $name]);

                $db->table('tenant_modules')->insertOrIgnore(array_map(
                    static fn (string $module): array => ['tenant_id' => $tenantId, 'module' => $module],
                    self::MODULES,
                ));
                $db->table('tenant_settings')->insertOrIgnore([
                    'tenant_id' => $tenantId,
                    'key' => 'delivery.window',
                    'value' => json_encode(['from' => '08:00', 'to' => '20:00'], JSON_THROW_ON_ERROR),
                ]);
            });
            $this->command?->info("Demo tenant {$slug} ready.");
        }
    }
}
