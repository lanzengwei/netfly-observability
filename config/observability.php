<?php

declare(strict_types=1);

$env = static function (string $key, $default = null) {
    $value = getenv($key);
    return $value === false ? $default : $value;
};
$bool = static fn (string $key, bool $default = false): bool => filter_var($env($key, $default ? 'true' : 'false'), FILTER_VALIDATE_BOOLEAN);
$float = static fn (string $key, float $default = 0.0): float => (float) $env($key, (string) $default);
$int = static fn (string $key, int $default = 0): int => (int) $env($key, (string) $default);
$csv = static fn (string $key, string $default = ''): array => array_values(array_filter(array_map('trim', explode(',', (string) $env($key, $default))), static fn (string $v): bool => $v !== ''));

return [
    'enabled' => $bool('OBSERVABILITY_ENABLED', true),
    'service' => [
        'name' => (string) $env('OBS_SERVICE_NAME', $env('APP_NAME', 'hyperf-service')),
        'env' => (string) $env('OBS_ENV', $env('APP_ENV', 'dev')),
        'project' => (string) $env('OBS_PROJECT', $env('APP_PROJECT', 'default')),
    ],
    'trace' => [
        'enabled' => $bool('OBS_TRACE_ENABLED', true),
        'exporter' => (string) $env('OBS_TRACE_EXPORTER', 'jaeger_zipkin'),
        'jaeger_endpoint' => (string) $env('OBS_JAEGER_ENDPOINT', $env('OBS_ZIPKIN_ENDPOINT', 'http://jaeger:9411/api/v2/spans')),
        'sample_rate' => $float('OBS_TRACE_SAMPLE_RATE', 1.0),
        'timeout' => $float('OBS_TRACE_TIMEOUT', 0.2),
        'log_link_template' => (string) $env('OBS_TRACE_LOG_LINK_TEMPLATE', 'http://localhost:3000/explore?left={"datasource":"Loki","queries":[{"expr":"{service=\"${service}\",env=\"${env}\"} | json | trace_id=\"${trace_id}\""}]}'),
    ],
    'logging' => [
        'enabled' => $bool('OBS_LOGGING_ENABLED', true),
        'level' => (string) $env('OBS_LOG_LEVEL', 'info'),
        'path' => (string) $env('OBS_LOG_PATH', (defined('BASE_PATH') ? BASE_PATH : getcwd()) . '/runtime/logs/observability.log'),
    ],
    'metrics' => [
        'enabled' => $bool('OBS_METRICS_ENABLED', true),
        'namespace' => (string) $env('OBS_METRICS_NAMESPACE', 'hyperf'),
        'path' => (string) $env('OBS_METRICS_PATH', '/metrics'),
        'buckets' => [0.001, 0.003, 0.005, 0.01, 0.025, 0.05, 0.1, 0.25, 0.5, 1, 2.5, 5, 10],
    ],
    'components' => [
        'http' => $bool('OBS_COMPONENT_HTTP_ENABLED', true),
        'grpc' => $bool('OBS_COMPONENT_GRPC_ENABLED', true),
        'mysql' => $bool('OBS_COMPONENT_MYSQL_ENABLED', true),
        'redis' => $bool('OBS_COMPONENT_REDIS_ENABLED', true),
        'mq' => $bool('OBS_COMPONENT_MQ_ENABLED', true),
        'runtime' => $bool('OBS_COMPONENT_RUNTIME_ENABLED', true),
    ],
    'aop' => [
        'enabled' => $bool('OBS_AOP_ENABLED', true),
        'http' => $bool('OBS_AOP_HTTP_ENABLED', true),
        'grpc' => $bool('OBS_AOP_GRPC_ENABLED', true),
        'mysql' => $bool('OBS_AOP_MYSQL_ENABLED', true),
        'redis' => $bool('OBS_AOP_REDIS_ENABLED', true),
        'rabbitmq' => $bool('OBS_AOP_RABBITMQ_ENABLED', true),
        'rabbitmq_classes' => $csv('OBS_AOP_RABBITMQ_CLASSES', 'App\\Amqp\\Consumer\\*::consume,App\\Amqp\\Consumer\\*::consumeMessage'),
        'async' => $bool('OBS_AOP_ASYNC_ENABLED', true),
        'route_blacklist' => $csv('OBS_ROUTE_BLACKLIST', '/metrics,/health'),
        'table_blacklist' => $csv('OBS_TABLE_BLACKLIST', ''),
        'slow_sql_ms' => $float('OBS_SLOW_SQL_MS', 200),
        'slow_request_ms' => $float('OBS_SLOW_REQUEST_MS', 1000),
    ],
    'capture' => [
        'enabled' => $bool('OBS_CAPTURE_ENABLED', true),
        'headers' => $bool('OBS_CAPTURE_HEADERS', true),
        'request' => $bool('OBS_CAPTURE_REQUEST', true),
        'response' => $bool('OBS_CAPTURE_RESPONSE', true),
        'exception' => $bool('OBS_CAPTURE_EXCEPTION', true),
        'max_payload_bytes' => $int('OBS_CAPTURE_MAX_PAYLOAD_BYTES', 4096),
    ],
    'sanitize' => [
        'enabled' => $bool('OBS_SANITIZE_ENABLED', true),
        'replacement' => (string) $env('OBS_SANITIZE_REPLACEMENT', '***'),
        'fields' => $csv('OBS_SENSITIVE_FIELDS', 'password,passwd,secret,token,authorization,phone,mobile,id_card,email,bank_card'),
    ],
    'demo' => [
        'enabled' => $bool('OBS_DEMO_ENABLED', false),
    ],
];
