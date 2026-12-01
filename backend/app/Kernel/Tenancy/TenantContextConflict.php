<?php

declare(strict_types=1);

namespace App\Kernel\Tenancy;

use LogicException;

final class TenantContextConflict extends LogicException
{
    public static function alreadySet(): self
    {
        return new self('The tenant context is already set to a different tenant.');
    }
}
