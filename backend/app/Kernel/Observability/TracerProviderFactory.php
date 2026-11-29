<?php

declare(strict_types=1);

namespace App\Kernel\Observability;

use OpenTelemetry\API\Common\Time\Clock;
use OpenTelemetry\API\Trace\NoopTracerProvider;
use OpenTelemetry\API\Trace\TracerProviderInterface;
use OpenTelemetry\Contrib\Otlp\OtlpHttpTransportFactory;
use OpenTelemetry\Contrib\Otlp\SpanExporter;
use OpenTelemetry\SDK\Common\Attribute\Attributes;
use OpenTelemetry\SDK\Resource\ResourceInfo;
use OpenTelemetry\SDK\Resource\ResourceInfoFactory;
use OpenTelemetry\SDK\Trace\Sampler\ParentBased;
use OpenTelemetry\SDK\Trace\Sampler\TraceIdRatioBasedSampler;
use OpenTelemetry\SDK\Trace\SpanProcessor\BatchSpanProcessor;
use OpenTelemetry\SDK\Trace\TracerProvider;

final class TracerProviderFactory
{
    /**
     * @param  array{enabled: bool, service_name: string, endpoint: string, sample_ratio: float}  $config
     */
    public static function fromConfig(array $config, string $environment): TracerProviderInterface
    {
        if (! $config['enabled']) {
            return new NoopTracerProvider;
        }

        $transport = (new OtlpHttpTransportFactory)->create(
            rtrim($config['endpoint'], '/').'/v1/traces',
            'application/x-protobuf',
        );

        return TracerProvider::builder()
            ->addSpanProcessor(new BatchSpanProcessor(new SpanExporter($transport), Clock::getDefault()))
            ->setResource(self::resource($config['service_name'], $environment))
            ->setSampler(new ParentBased(new TraceIdRatioBasedSampler(max(0.0, min(1.0, $config['sample_ratio'])))))
            ->build();
    }

    public static function resource(string $serviceName, string $environment): ResourceInfo
    {
        return ResourceInfoFactory::emptyResource()->merge(ResourceInfo::create(Attributes::create([
            'service.name' => $serviceName,
            'deployment.environment.name' => $environment,
        ])));
    }
}
