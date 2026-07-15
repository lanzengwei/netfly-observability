<?php

declare(strict_types=1);

namespace Netfly\HyperfObservability\Metrics;

use Netfly\HyperfObservability\Config\ObservabilityConfig;

class ComponentMetrics
{
    private ObservabilityConfig $config;
    private MetricRegistry $metrics;

    public function __construct(ObservabilityConfig $config, MetricRegistry $metrics)
    {
        $this->config = $config;
        $this->metrics = $metrics;
    }

    public function http(string $route, string $method, string $status, float $duration, bool $error = false): void
    {
        if (! $this->config->componentEnabled('http')) return;
        $labels = ['component' => 'http', 'route' => $route, 'method' => $method, 'status' => $status];
        $this->metrics->counter('http_requests', $labels);
        $this->metrics->histogram('http_request_duration_seconds', $duration, ['component' => 'http', 'route' => $route, 'method' => $method]);
        if ($error || preg_match('/^[45]\d\d$/', $status)) $this->metrics->counter('http_errors', $labels);
    }

    public function grpc(string $service, string $method, string $status, float $duration, bool $timeout = false): void
    {
        if (! $this->config->componentEnabled('grpc')) return;
        $labels = ['component' => 'grpc', 'grpc_service' => $service, 'grpc_method' => $method, 'status' => $status];
        $this->metrics->counter('grpc_requests', $labels);
        $this->metrics->histogram('grpc_request_duration_seconds', $duration, ['component' => 'grpc', 'grpc_service' => $service, 'grpc_method' => $method]);
        if ($status !== 'ok') $this->metrics->counter('grpc_errors', $labels);
        if ($timeout) $this->metrics->counter('grpc_timeouts', ['component' => 'grpc', 'grpc_service' => $service, 'grpc_method' => $method]);
    }

    public function mysql(string $operation, string $table, string $status, float $duration, bool $slow = false): void
    {
        if (! $this->config->componentEnabled('mysql')) return;
        $labels = ['component' => 'mysql', 'operation' => $operation, 'table' => $table, 'status' => $status];
        $this->metrics->counter('mysql_queries', $labels);
        $this->metrics->histogram('mysql_query_duration_seconds', $duration, ['component' => 'mysql', 'operation' => $operation, 'table' => $table]);
        if ($slow) $this->metrics->counter('mysql_slow_queries', ['component' => 'mysql', 'operation' => $operation, 'table' => $table]);
        if ($status !== 'ok') $this->metrics->counter('mysql_errors', $labels);
    }

    public function mysqlPool(float $used, float $idle): void
    {
        if ($this->config->componentEnabled('mysql')) {
            $this->metrics->gauge('mysql_pool_used_connections', ['component' => 'mysql'], $used);
            $this->metrics->gauge('mysql_pool_idle_connections', ['component' => 'mysql'], $idle);
        }
    }

    public function redis(string $operation, string $keyspace, string $status, float $duration, bool $hit = true): void
    {
        if (! $this->config->componentEnabled('redis')) return;
        $labels = ['component' => 'redis', 'operation' => $operation, 'keyspace' => $keyspace, 'status' => $status];
        $this->metrics->counter('redis_operations', $labels);
        $this->metrics->histogram('redis_operation_duration_seconds', $duration, ['component' => 'redis', 'operation' => $operation, 'keyspace' => $keyspace]);
        $this->metrics->counter($hit ? 'redis_hits' : 'redis_misses', ['component' => 'redis', 'keyspace' => $keyspace]);
        if ($status !== 'ok') $this->metrics->counter('redis_errors', $labels);
    }

    public function redisConnections(float $used): void
    {
        if ($this->config->componentEnabled('redis')) $this->metrics->gauge('redis_connections_used', ['component' => 'redis'], $used);
    }

    public function mq(string $queue, string $operation, string $status, float $duration, int $messages = 1, int $retries = 0): void
    {
        if (! $this->config->componentEnabled('mq')) return;
        $labels = ['component' => 'mq', 'queue' => $queue, 'operation' => $operation, 'status' => $status];
        $this->metrics->counter('mq_messages', $labels, $messages);
        $this->metrics->histogram('mq_operation_duration_seconds', $duration, ['component' => 'mq', 'queue' => $queue, 'operation' => $operation]);
        if ($status !== 'ok') $this->metrics->counter('mq_failures', $labels);
        if ($retries > 0) $this->metrics->counter('mq_retries', ['component' => 'mq', 'queue' => $queue, 'operation' => $operation], $retries);
    }

    public function mqLag(string $queue, float $lag): void
    {
        if ($this->config->componentEnabled('mq')) $this->metrics->gauge('mq_backlog_messages', ['component' => 'mq', 'queue' => $queue], $lag);
    }

    public function runtime(): void
    {
        if (! $this->config->componentEnabled('runtime')) return;
        $this->metrics->gauge('runtime_memory_bytes', ['component' => 'runtime'], (float) memory_get_usage(true));
        $this->metrics->gauge('runtime_memory_peak_bytes', ['component' => 'runtime'], (float) memory_get_peak_usage(true));
        $load = function_exists('sys_getloadavg') ? sys_getloadavg() : [0];
        $this->metrics->gauge('runtime_cpu_usage_percent', ['component' => 'runtime'], (float) ($load[0] ?? 0));
        if (class_exists(\Swoole\Coroutine::class)) {
            $stats = \Swoole\Coroutine::stats();
            $this->metrics->gauge('runtime_coroutines', ['component' => 'runtime'], (float) ($stats['coroutine_num'] ?? 0));
        }
    }
}
