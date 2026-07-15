<?php

declare(strict_types=1);

namespace Netfly\HyperfObservability\Trace;

use Hyperf\Context\Context;
use Netfly\HyperfObservability\Config\ObservabilityConfig;
use Netfly\HyperfObservability\Contract\SpanExporterInterface;
use Throwable;

class Tracer
{
    public const ACTIVE_CONTEXT = 'netfly.observability.trace.context';
    public const ACTIVE_SPAN = 'netfly.observability.trace.span';
    public const FINISHED_SPANS = 'netfly.observability.trace.finished_spans';
    public const BAGGAGE = 'netfly.observability.trace.baggage';

    private ObservabilityConfig $config;
    private SpanExporterInterface $exporter;

    public function __construct(ObservabilityConfig $config, SpanExporterInterface $exporter)
    {
        $this->config = $config;
        $this->exporter = $exporter;
    }

    public function startRoot(string $name, ?SpanContext $remote = null): Span
    {
        $context = $remote ? $remote->child() : SpanContext::root($this->shouldSample());
        $span = new Span($name, $context, $this->config->labels() + $this->baggage());
        Context::set(self::ACTIVE_CONTEXT, $context);
        Context::set(self::ACTIVE_SPAN, $span);
        return $span;
    }

    public function startSpan(string $name, ?SpanContext $parent = null): Span
    {
        $base = $parent ?: $this->currentContext();
        $context = $base ? $base->child() : SpanContext::root($this->shouldSample());
        $span = new Span($name, $context, $this->config->labels() + $this->baggage());
        Context::set(self::ACTIVE_CONTEXT, $context);
        Context::set(self::ACTIVE_SPAN, $span);
        return $span;
    }

    public function trace(string $name, callable $callback)
    {
        $parentSpan = $this->currentSpan();
        $parentContext = $this->currentContext();
        $span = $this->startSpan($name);
        try {
            return $callback($span);
        } catch (Throwable $e) {
            $span->recordException($e);
            throw $e;
        } finally {
            $this->finish($span);
            Context::set(self::ACTIVE_SPAN, $parentSpan);
            Context::set(self::ACTIVE_CONTEXT, $parentContext ?: $span->context());
        }
    }

    public function finish(Span $span): void
    {
        $span->finish();
        if (! $span->context()->sampled || ! $this->config->enabled('trace.enabled')) {
            return;
        }
        $spans = (array) Context::get(self::FINISHED_SPANS, []);
        $spans[] = $span;
        Context::set(self::FINISHED_SPANS, $spans);
    }

    public function flush(): void
    {
        $spans = (array) Context::get(self::FINISHED_SPANS, []);
        Context::set(self::FINISHED_SPANS, []);
        $payload = [];
        foreach ($spans as $span) {
            if ($span instanceof Span) {
                $payload[] = $span->toZipkin($this->config->serviceName());
            }
        }
        $this->exporter->export($payload);
    }

    public function currentSpan(): ?Span
    {
        $span = Context::get(self::ACTIVE_SPAN);
        return $span instanceof Span ? $span : null;
    }

    public function currentContext(): ?SpanContext
    {
        $context = Context::get(self::ACTIVE_CONTEXT);
        return $context instanceof SpanContext ? $context : null;
    }

    public function addContext(array $values): void
    {
        Context::set(self::BAGGAGE, array_merge($this->baggage(), $values));
    }

    public function baggage(): array
    {
        return (array) Context::get(self::BAGGAGE, []);
    }

    public function reset(): void
    {
        Context::set(self::ACTIVE_CONTEXT, null);
        Context::set(self::ACTIVE_SPAN, null);
        Context::set(self::FINISHED_SPANS, []);
        Context::set(self::BAGGAGE, []);
    }

    private function shouldSample(): bool
    {
        $rate = max(0.0, min(1.0, (float) $this->config->get('trace.sample_rate', 1.0)));
        return $rate >= 1.0 || ($rate > 0.0 && mt_rand() / mt_getrandmax() <= $rate);
    }
}
