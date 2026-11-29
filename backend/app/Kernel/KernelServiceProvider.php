<?php

declare(strict_types=1);

namespace App\Kernel;

use App\Kernel\Errors\ProblemRenderer;
use App\Kernel\Health\Checks\DatabaseCheck;
use App\Kernel\Health\Checks\ReadinessCheck;
use App\Kernel\Health\Checks\RedisCheck;
use App\Kernel\Health\HealthController;
use App\Kernel\Tenancy\TenantContext;
use Illuminate\Contracts\Config\Repository as Config;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\ServiceProvider;
use Psr\Log\LoggerInterface;

final class KernelServiceProvider extends ServiceProvider
{
    public const string READINESS_TAG = 'lumret.readiness';

    public function register(): void
    {
        // One tenant context per request / job; reset automatically between them.
        $this->app->scoped(TenantContext::class);

        $this->app->singleton(ProblemRenderer::class, static function (Application $app): ProblemRenderer {
            /** @var Config $config */
            $config = $app->make(Config::class);

            return new ProblemRenderer((bool) $config->get('app.debug', false));
        });

        $this->app->tag([DatabaseCheck::class, RedisCheck::class], self::READINESS_TAG);

        $this->app->bind(HealthController::class, static function (Application $app): HealthController {
            /** @var iterable<ReadinessCheck> $checks only ReadinessCheck classes are tagged above */
            $checks = $app->tagged(self::READINESS_TAG);

            return new HealthController($checks, $app->make(LoggerInterface::class));
        });
    }
}
