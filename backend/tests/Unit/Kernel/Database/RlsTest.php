<?php

declare(strict_types=1);

namespace Tests\Unit\Kernel\Database;

use App\Kernel\Database\Rls;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class RlsTest extends TestCase
{
    #[Test]
    public function tenant_isolation_enables_forces_and_adds_both_policies(): void
    {
        $context = "nullif(current_setting('app.tenant_id', true), '')::bigint";

        $this->assertSame([
            'alter table "tenant_settings" enable row level security',
            'alter table "tenant_settings" force row level security',
            "create policy tenant_isolation on \"tenant_settings\" using (\"tenant_id\" = {$context}) with check (\"tenant_id\" = {$context})",
            'create policy platform_access on "tenant_settings" to lumret_platform using (true) with check (true)',
        ], Rls::enableTenantIsolationSql('tenant_settings'));
    }

    #[Test]
    public function the_root_table_compares_its_own_id(): void
    {
        $this->assertStringContainsString(
            'using ("id" = nullif(',
            Rls::enableTenantIsolationSql('tenants', 'id')[2],
        );
    }

    #[Test]
    public function disabling_is_the_inverse(): void
    {
        $this->assertSame([
            'drop policy if exists platform_access on "tenant_settings"',
            'drop policy if exists tenant_isolation on "tenant_settings"',
            'alter table "tenant_settings" no force row level security',
            'alter table "tenant_settings" disable row level security',
        ], Rls::disableTenantIsolationSql('tenant_settings'));
    }

    #[Test]
    public function identifiers_are_validated(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Rls::enableTenantIsolationSql('x"; drop table tenants; --');
    }
}
