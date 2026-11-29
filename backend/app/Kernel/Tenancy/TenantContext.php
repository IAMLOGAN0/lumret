<?php

declare(strict_types=1);

namespace App\Kernel\Tenancy;

use Illuminate\Log\Context\Repository as LogContext;
use InvalidArgumentException;

/**
 * The tenant on whose behalf the current request or job runs.
 *
 * Registered as a *scoped* binding: one instance per request / queued job, reset between them.
 * It is set exclusively by trusted resolvers (authenticated membership, API client, device key,
 * signed public token) — never from request input. Reading it while unset fails closed.
 */
final class TenantContext
{
    private ?int $tenantId = null;

    public function __construct(private readonly LogContext $logContext) {}

    public function set(int $tenantId): void
    {
        if ($tenantId <= 0) {
            throw new InvalidArgumentException('Tenant id must be a positive integer.');
        }

        if ($this->tenantId !== null && $this->tenantId !== $tenantId) {
            throw TenantContextConflict::alreadySet();
        }

        $this->tenantId = $tenantId;
        $this->logContext->add('tenant_id', $tenantId);
    }

    /**
     * @throws TenantContextMissing when no tenant has been resolved
     */
    public function id(): int
    {
        return $this->tenantId ?? throw TenantContextMissing::create();
    }

    public function has(): bool
    {
        return $this->tenantId !== null;
    }

    public function clear(): void
    {
        $this->tenantId = null;
        $this->logContext->forget('tenant_id');
    }
}
