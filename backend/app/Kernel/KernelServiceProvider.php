<?php

declare(strict_types=1);

namespace App\Kernel;

use App\Kernel\Database\DestructiveCommandGuard;
use App\Kernel\Database\Integrity\CheckIntegrityCommand;
use App\Kernel\Database\Integrity\SchemaSnapshotCommand;
use App\Kernel\Database\Partitions\MaintainPartitionsCommand;
use App\Kernel\Errors\ProblemRenderer;
use App\Kernel\Health\Checks\DatabaseCheck;
use App\Kernel\Health\Checks\ReadinessCheck;
use App\Kernel\Health\Checks\RedisCheck;
use App\Kernel\Health\HealthController;
use App\Kernel\Observability\ErrorReporter;
use App\Kernel\Observability\NullErrorReporter;
use App\Kernel\Observability\TracerProviderFactory;
use App\Kernel\Runtime\RuntimeAssets;
use App\Kernel\Tenancy\TenantContext;
use Illuminate\Contracts\Config\Repository as Config;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\ServiceProvider;
use OpenTelemetry\API\Trace\Propagation\TraceContextPropagator;
use OpenTelemetry\API\Trace\TracerProviderInterface;
use OpenTelemetry\Context\Propagation\TextMapPropagatorInterface;
use OpenTelemetry\SDK\Trace\TracerProviderInterface as SdkTracerProvider;
use Psr\Log\LoggerInterface;

final class KernelServiceProvider extends ServiceProvider
{
    public const string READINESS_TAG = 'lumret.readiness';

    public function register(): void
    {
        // One tenant context per request / job; reset automatically between them.
        $this->app->scoped(TenantContext::class);

        $this->app->singleton(TracerProviderInterface::class, static function (Application $app): TracerProviderInterface {
            /** @var Config $config */
            $config = $app->make(Config::class);
            /** @var array{enabled: bool, service_name: string, endpoint: string, sample_ratio: float} $tracing */
            $tracing = $config->array('observability.tracing');

            return TracerProviderFactory::fromConfig($tracing, (string) $app->environment());
        });
        $this->app->singleton(TextMapPropagatorInterface::class, static fn (): TextMapPropagatorInterface => TraceContextPropagator::getInstance());
        $this->app->singleton(ErrorReporter::class, NullErrorReporter::class);

        $this->app->singleton(ProblemRenderer::class, static function (Application $app): ProblemRenderer {
            /** @var Config $config */
            $config = $app->make(Config::class);

            return new ProblemRenderer((bool) $config->get('app.debug', false));
        });

        $this->app->singleton(RuntimeAssets::class, static function (Application $app): RuntimeAssets {
            /** @var Config $config */
            $config = $app->make(Config::class);

            return new RuntimeAssets(
                $config->string('lumret.runtime.manifest'),
                $config->string('lumret.runtime.entry'),
                $config->string('lumret.runtime.base_url'),
                $app->make(LoggerInterface::class),
            );
        });

        $this->app->tag([DatabaseCheck::class, RedisCheck::class], self::READINESS_TAG);

        $this->app->bind(HealthController::class, static function (Application $app): HealthController {
            /** @var iterable<ReadinessCheck> $checks only ReadinessCheck classes are tagged above */
            $checks = $app->tagged(self::READINESS_TAG);

            return new HealthController($checks, $app->make(LoggerInterface::class));
        });
    }

    public function boot(): void
    {
        DestructiveCommandGuard::apply((string) $this->app->environment());

        if ($this->app->runningInConsole()) {
            $this->commands([MaintainPartitionsCommand::class, CheckIntegrityCommand::class, SchemaSnapshotCommand::class]);
        }

        // Export buffered spans after the response has been sent (php-fpm keeps no background thread).
        $this->app->terminating(function (): void {
            $provider = $this->app->make(TracerProviderInterface::class);
            if ($provider instanceof SdkTracerProvider) {
                $provider->forceFlush();
            }
        });
    }
}
