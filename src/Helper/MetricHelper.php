<?php

declare(strict_types=1);

namespace Netfly\HyperfObservability\Helper;

use Netfly\HyperfObservability\Metrics\ComponentMetrics;
use Netfly\HyperfObservability\Metrics\MetricRegistry;
use Netfly\HyperfObservability\Support\Container;

class MetricHelper
{
    public static function counter(string $name, array $labels = [], float $value = 1): void
    {
        self::registry()->counter($name, $labels, $value);
    }

    public static function gauge(string $name, array $labels, float $value): void
    {
        self::registry()->gauge($name, $labels, $value);
    }

    public static function histogram(string $name, float $value, array $labels = []): void
    {
        self::registry()->histogram($name, $value, $labels);
    }

    public static function components(): ComponentMetrics
    {
        return Container::get()->get(ComponentMetrics::class);
    }

    private static function registry(): MetricRegistry
    {
        return Container::get()->get(MetricRegistry::class);
    }
}
