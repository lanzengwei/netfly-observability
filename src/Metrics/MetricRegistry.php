<?php

declare(strict_types=1);

namespace Netfly\HyperfObservability\Metrics;

use Netfly\HyperfObservability\Config\ObservabilityConfig;
use Netfly\HyperfObservability\Contract\MetricStorageInterface;

class MetricRegistry
{
    private ObservabilityConfig $config;
    private MetricStorageInterface $storage;

    public function __construct(ObservabilityConfig $config, MetricStorageInterface $storage)
    {
        $this->config = $config;
        $this->storage = $storage;
    }

    public function counter(string $name, array $labels = [], float $value = 1): void
    {
        if ($this->config->enabled('enabled') && $this->config->enabled('metrics.enabled')) {
            $this->storage->increment($name, $this->labels($labels), $value);
        }
    }

    public function gauge(string $name, array $labels, float $value): void
    {
        if ($this->config->enabled('enabled') && $this->config->enabled('metrics.enabled')) {
            $this->storage->gauge($name, $this->labels($labels), $value);
        }
    }

    public function histogram(string $name, float $value, array $labels = [], ?array $buckets = null): void
    {
        if ($this->config->enabled('enabled') && $this->config->enabled('metrics.enabled')) {
            $this->storage->observe($name, $this->labels($labels), $value, $buckets ?: (array) $this->config->get('metrics.buckets', []));
        }
    }

    public function render(): string
    {
        return $this->storage->render((string) $this->config->get('metrics.namespace', 'hyperf'));
    }

    private function labels(array $labels): array
    {
        return $this->config->labels() + $labels;
    }
}
