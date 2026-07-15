<?php

declare(strict_types=1);

namespace Netfly\HyperfObservability\Logging;

use Netfly\HyperfObservability\Config\ObservabilityConfig;
use Netfly\HyperfObservability\Trace\Tracer;

class TraceProcessor
{
    private ObservabilityConfig $config;
    private Tracer $tracer;

    public function __construct(ObservabilityConfig $config, Tracer $tracer)
    {
        $this->config = $config;
        $this->tracer = $tracer;
    }

    public function __invoke($record)
    {
        $context = $this->tracer->currentContext();
        $extra = [
            'service' => $this->config->serviceName(),
            'env' => $this->config->env(),
            'project' => $this->config->project(),
            'trace_id' => $context ? $context->traceId : null,
            'span_id' => $context ? $context->spanId : null,
        ];

        if (is_object($record) && $record instanceof \ArrayAccess && isset($record['extra'])) {
            $record['extra'] = array_merge((array) $record['extra'], $extra);
            return $record;
        }

        if (is_array($record)) {
            $record = array_merge($record, $extra);
            $record['extra'] = array_merge($record['extra'] ?? [], $extra);
        }

        return $record;
    }
}
