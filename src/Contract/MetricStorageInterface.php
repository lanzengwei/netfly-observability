<?php

declare(strict_types=1);

namespace Netfly\HyperfObservability\Contract;

interface MetricStorageInterface
{
    public function increment(string $name, array $labels, float $value = 1): void;
    public function gauge(string $name, array $labels, float $value): void;
    public function observe(string $name, array $labels, float $value, array $buckets): void;
    public function render(string $namespace): string;
}
