<?php

declare(strict_types=1);

use App\Kernel\KernelServiceProvider;
use App\Modules\Identity\IdentityServiceProvider;
use App\Providers\AppServiceProvider;

return [
    KernelServiceProvider::class,
    IdentityServiceProvider::class,
    AppServiceProvider::class,
];
