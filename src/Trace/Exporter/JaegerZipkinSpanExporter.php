<?php

declare(strict_types=1);

namespace Netfly\HyperfObservability\Trace\Exporter;

use Netfly\HyperfObservability\Config\ObservabilityConfig;
use Netfly\HyperfObservability\Contract\SpanExporterInterface;

class JaegerZipkinSpanExporter implements SpanExporterInterface
{
    private ObservabilityConfig $config;

    public function __construct(ObservabilityConfig $config)
    {
        $this->config = $config;
    }

    public function export(array $spans): void
    {
        if ($spans === [] || ! $this->config->enabled('trace.enabled')) {
            return;
        }
        $endpoint = (string) $this->config->get('trace.jaeger_endpoint', 'http://jaeger:9411/api/v2/spans');
        $payload = json_encode($spans, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($payload === false) {
            return;
        }
        $context = stream_context_create([
            'http' => [
                'method' => 'POST',
                'header' => "Content-Type: application/json\r\n",
                'content' => $payload,
                'timeout' => (float) $this->config->get('trace.timeout', 0.2),
                'ignore_errors' => true,
            ],
        ]);
        @file_get_contents($endpoint, false, $context);
    }
}
