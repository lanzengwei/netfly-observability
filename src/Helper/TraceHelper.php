<?php

declare(strict_types=1);

namespace Netfly\HyperfObservability\Helper;

use Netfly\HyperfObservability\Support\Container;
use Netfly\HyperfObservability\Trace\Propagation\TracePropagator;
use Netfly\HyperfObservability\Trace\Span;
use Netfly\HyperfObservability\Trace\Tracer;

class TraceHelper
{
    public static function span(string $name, callable $callback)
    {
        return self::tracer()->trace($name, $callback);
    }

    public static function startSpan(string $name): Span
    {
        return self::tracer()->startSpan($name);
    }

    public static function finishSpan(Span $span): void
    {
        self::tracer()->finish($span);
    }

    public static function context(array $values): void
    {
        self::tracer()->addContext($values);
    }

    public static function traceId(): ?string
    {
        $context = self::tracer()->currentContext();
        return $context ? $context->traceId : null;
    }

    public static function injectHeaders(array &$headers): void
    {
        $context = self::tracer()->currentContext();
        if ($context) (new TracePropagator())->inject($headers, $context);
    }

    private static function tracer(): Tracer
    {
        return Container::get()->get(Tracer::class);
    }
}
