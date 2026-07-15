<?php

declare(strict_types=1);

namespace Netfly\HyperfObservability;

use Netfly\HyperfObservability\Aspect\AsyncAspect;
use Netfly\HyperfObservability\Aspect\GrpcAspect;
use Netfly\HyperfObservability\Aspect\HttpAspect;
use Netfly\HyperfObservability\Aspect\MySqlAspect;
use Netfly\HyperfObservability\Aspect\RabbitMqAspect;
use Netfly\HyperfObservability\Aspect\RedisAspect;
use Netfly\HyperfObservability\Config\ObservabilityConfig;
use Netfly\HyperfObservability\Contract\MetricStorageInterface;
use Netfly\HyperfObservability\Contract\SanitizerInterface;
use Netfly\HyperfObservability\Contract\SpanExporterInterface;
use Netfly\HyperfObservability\Listener\ExceptionListener;
use Netfly\HyperfObservability\Logging\ObservabilityLogger;
use Netfly\HyperfObservability\Logging\TraceProcessor;
use Netfly\HyperfObservability\Metrics\ComponentMetrics;
use Netfly\HyperfObservability\Metrics\MetricRegistry;
use Netfly\HyperfObservability\Metrics\Storage\InMemoryStorage;
use Netfly\HyperfObservability\Middleware\TraceMiddleware;
use Netfly\HyperfObservability\Trace\Exporter\JaegerZipkinSpanExporter;
use Netfly\HyperfObservability\Trace\Sanitizer;
use Netfly\HyperfObservability\Trace\Tracer;

class ConfigProvider
{
    public function __invoke(): array
    {
        return [
            'dependencies' => [
                SanitizerInterface::class => Sanitizer::class,
                SpanExporterInterface::class => JaegerZipkinSpanExporter::class,
                MetricStorageInterface::class => InMemoryStorage::class,
            ],
            'aspects' => [
                HttpAspect::class,
                GrpcAspect::class,
                MySqlAspect::class,
                RedisAspect::class,
                RabbitMqAspect::class,
                AsyncAspect::class,
            ],
            'listeners' => [
                ExceptionListener::class,
            ],
            'middlewares' => [
                'http' => [
                    TraceMiddleware::class,
                ],
            ],
            'annotations' => [
                'scan' => [
                    'paths' => [__DIR__],
                ],
            ],
            'publish' => [
                [
                    'id' => 'observability',
                    'description' => 'Hyperf observability configuration.',
                    'source' => __DIR__ . '/../config/observability.php',
                    'destination' => BASE_PATH . '/config/autoload/observability.php',
                ],
            ],
        ];
    }
}
