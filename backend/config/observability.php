<?php

declare(strict_types=1);

return [

    /*
    | OpenTelemetry tracing. Disabled by default: no exporter, no network traffic. When enabled, spans are exported
    | over OTLP/HTTP (protobuf) to the collector; span attributes never contain query strings or personal data.
    */
    'tracing' => [
        'enabled' => (bool) env('OTEL_TRACES_ENABLED', false),
        'service_name' => env('OTEL_SERVICE_NAME', 'lumret-api'),
        'endpoint' => env('OTEL_EXPORTER_OTLP_ENDPOINT', 'http://127.0.0.1:4318'),
        'sample_ratio' => (float) env('OTEL_TRACES_SAMPLE_RATIO', 1.0),
    ],

];
