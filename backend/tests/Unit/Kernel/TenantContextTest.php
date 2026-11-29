<?php

declare(strict_types=1);

namespace Tests\Unit\Kernel;

use App\Kernel\Tenancy\TenantContext;
use App\Kernel\Tenancy\TenantContextConflict;
use App\Kernel\Tenancy\TenantContextMissing;
use Illuminate\Support\Facades\Context;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class TenantContextTest extends TestCase
{
    private function context(): TenantContext
    {
        return $this->app->make(TenantContext::class);
    }

    #[Test]
    public function reading_an_unset_context_fails_closed(): void
    {
        $this->assertFalse($this->context()->has());
        $this->expectException(TenantContextMissing::class);
        $this->context()->id();
    }

    #[Test]
    public function a_set_tenant_is_returned_and_added_to_the_log_context(): void
    {
        $this->context()->set(42);

        $this->assertTrue($this->context()->has());
        $this->assertSame(42, $this->context()->id());
        $this->assertSame(42, Context::get('tenant_id'));
    }

    #[Test]
    public function setting_the_same_tenant_twice_is_idempotent(): void
    {
        $this->context()->set(7);
        $this->context()->set(7);

        $this->assertSame(7, $this->context()->id());
    }

    #[Test]
    public function switching_to_another_tenant_is_refused(): void
    {
        $this->context()->set(7);

        $this->expectException(TenantContextConflict::class);
        $this->context()->set(8);
    }

    #[Test]
    public function non_positive_ids_are_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->context()->set(0);
    }

    #[Test]
    public function clear_resets_the_context_and_the_log_context(): void
    {
        $this->context()->set(5);
        $this->context()->clear();

        $this->assertFalse($this->context()->has());
        $this->assertFalse(Context::has('tenant_id'));
    }

    #[Test]
    public function the_context_is_scoped_and_reset_between_lifecycles(): void
    {
        $this->context()->set(9);
        $this->app->forgetScopedInstances();

        $this->assertFalse($this->context()->has());
    }
}
