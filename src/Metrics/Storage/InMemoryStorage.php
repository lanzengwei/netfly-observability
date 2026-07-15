<?php

declare(strict_types=1);

namespace Netfly\HyperfObservability\Metrics\Storage;

use Netfly\HyperfObservability\Contract\MetricStorageInterface;

class InMemoryStorage implements MetricStorageInterface
{
    private array $counters = [];
    private array $gauges = [];
    private array $histograms = [];

    public function increment(string $name, array $labels, float $value = 1): void
    {
        $key = $this->key($name, $labels);
        $this->counters[$key] = $this->counters[$key] ?? ['name' => $name, 'labels' => $labels, 'value' => 0.0];
        $this->counters[$key]['value'] += $value;
    }

    public function gauge(string $name, array $labels, float $value): void
    {
        $this->gauges[$this->key($name, $labels)] = ['name' => $name, 'labels' => $labels, 'value' => $value];
    }

    public function observe(string $name, array $labels, float $value, array $buckets): void
    {
        $key = $this->key($name, $labels);
        if (! isset($this->histograms[$key])) {
            $this->histograms[$key] = ['name' => $name, 'labels' => $labels, 'buckets' => array_fill_keys(array_map('strval', $buckets), 0), 'sum' => 0.0, 'count' => 0];
        }
        foreach ($buckets as $bucket) {
            if ($value <= (float) $bucket) {
                $this->histograms[$key]['buckets'][(string) $bucket]++;
            }
        }
        $this->histograms[$key]['sum'] += $value;
        $this->histograms[$key]['count']++;
    }

    public function render(string $namespace): string
    {
        $lines = [];
        foreach ($this->counters as $metric) {
            $lines[] = $this->line($namespace . '_' . $metric['name'] . '_total', $metric['labels'], $metric['value']);
        }
        foreach ($this->gauges as $metric) {
            $lines[] = $this->line($namespace . '_' . $metric['name'], $metric['labels'], $metric['value']);
        }
        foreach ($this->histograms as $metric) {
            $base = $namespace . '_' . $metric['name'];
            foreach ($metric['buckets'] as $le => $count) {
                $lines[] = $this->line($base . '_bucket', $metric['labels'] + ['le' => $le], $count);
            }
            $lines[] = $this->line($base . '_bucket', $metric['labels'] + ['le' => '+Inf'], $metric['count']);
            $lines[] = $this->line($base . '_sum', $metric['labels'], $metric['sum']);
            $lines[] = $this->line($base . '_count', $metric['labels'], $metric['count']);
        }
        return implode("\n", $lines) . "\n";
    }

    private function key(string $name, array $labels): string
    {
        ksort($labels);
        return $name . ':' . http_build_query($labels);
    }

    private function line(string $name, array $labels, $value): string
    {
        ksort($labels);
        $pairs = [];
        foreach ($labels as $key => $label) {
            $pairs[] = $key . '="' . addcslashes((string) $label, "\\\"\n") . '"';
        }
        return $name . '{' . implode(',', $pairs) . '} ' . $value;
    }
}
