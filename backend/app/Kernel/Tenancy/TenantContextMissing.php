<?php

declare(strict_types=1);

namespace App\Kernel\Tenancy;

use RuntimeException;

final class TenantContextMissing extends RuntimeException
{
    public static function create(): self
    {
        return new self('No tenant context has been resolved for this request or job.');
    }
}
