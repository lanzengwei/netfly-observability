<?php

declare(strict_types=1);

$root = dirname(__DIR__);
$required = [
    'composer.json',
    'config/observability.php',
    'src/ConfigProvider.php',
    'src/Trace/Exporter/JaegerZipkinSpanExporter.php',
    'src/Trace/Tracer.php',
    'src/Metrics/MetricsController.php',
    'src/Logging/ObservabilityLogger.php',
    'src/Middleware/TraceMiddleware.php',
    'docker-compose.yml',
    'docker/grafana/provisioning/datasources/datasources.yml',
    'docker/jaeger/sampling.json',
    'demo/composer.json',
    'demo/Dockerfile',
    'README.md',
    'docs/jaeger.md',
    'docs/grafana-loki.md',
    'docs/configuration.md',
];

$errors = [];

foreach ($required as $file) {
    if (! is_file($root . '/' . $file)) {
        $errors[] = "Missing {$file}";
    }
}

$checks = [
    'config/observability.php' => ['jaeger_endpoint', 'sample_rate', 'slow_request_ms', 'slow_sql_ms'],
    'docker-compose.yml' => ['jaeger', 'prometheus', 'loki', 'promtail', 'grafana'],
    'docker/grafana/provisioning/datasources/datasources.yml' => ['Jaeger', 'derivedFields', 'trace_id'],
    'docker/jaeger/sampling.json' => ['probabilistic', 'default_strategy'],
    'README.md' => ['Jaeger', 'Loki', 'Prometheus', 'Grafana'],
    'docs/jaeger.md' => ['TraceID', 'Jaeger', 'Loki'],
];

foreach ($checks as $file => $needles) {
    $path = $root . '/' . $file;
    $contents = is_file($path) ? (string) file_get_contents($path) : '';
    foreach ($needles as $needle) {
        if (stripos($contents, $needle) === false) {
            $errors[] = "{$file} must mention {$needle}";
        }
    }
}

foreach (glob($root . '/src/Aspect/*Aspect.php') ?: [] as $aspect) {
    if (basename($aspect) === 'AbstractAspect.php') {
        continue;
    }
    $contents = (string) file_get_contents($aspect);
    if (strpos($contents, '$this->trace(') === false) {
        $errors[] = basename($aspect) . ' must call AbstractAspect::trace()';
    }
}

if ($errors !== []) {
    fwrite(STDERR, implode(PHP_EOL, $errors) . PHP_EOL);
    exit(1);
}

echo "Delivery checks passed." . PHP_EOL;
