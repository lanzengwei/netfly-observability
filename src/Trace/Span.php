<?php

declare(strict_types=1);

namespace Netfly\HyperfObservability\Trace;

use Throwable;

class Span
{
    private string $name;
    private SpanContext $context;
    private array $tags = [];
    private array $events = [];
    private float $start;
    private ?float $finish = null;

    public function __construct(string $name, SpanContext $context, array $tags = [])
    {
        $this->name = $name;
        $this->context = $context;
        $this->tags = $tags;
        $this->start = microtime(true);
    }

    public function context(): SpanContext
    {
        return $this->context;
    }

    public function setTag(string $key, $value): void
    {
        $this->tags[$key] = $value;
    }

    public function addEvent(string $name, array $attributes = []): void
    {
        $this->events[] = ['name' => $name, 'time' => microtime(true), 'attributes' => $attributes];
    }

    public function recordException(Throwable $e): void
    {
        $this->setTag('error', true);
        $this->setTag('error.kind', get_class($e));
        $this->setTag('error.message', $e->getMessage());
        $this->setTag('error.stack', $e->getTraceAsString());
        $this->addEvent('exception', ['message' => $e->getMessage()]);
    }

    public function finish(): void
    {
        $this->finish = $this->finish ?: microtime(true);
    }

    public function toZipkin(string $service): array
    {
        $this->finish();
        $tags = [];
        foreach ($this->tags as $key => $value) {
            $tags[$key] = is_scalar($value) || $value === null ? (string) $value : json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }
        $annotations = [];
        foreach ($this->events as $event) {
            $annotations[] = [
                'timestamp' => (int) round($event['time'] * 1000000),
                'value' => $event['name'] . ' ' . json_encode($event['attributes'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            ];
        }
        return array_filter([
            'traceId' => $this->context->traceId,
            'id' => $this->context->spanId,
            'parentId' => $this->context->parentSpanId,
            'name' => $this->name,
            'timestamp' => (int) round($this->start * 1000000),
            'duration' => max(1, (int) round(($this->finish - $this->start) * 1000000)),
            'localEndpoint' => ['serviceName' => $service],
            'tags' => $tags,
            'annotations' => $annotations,
        ], static fn ($value): bool => $value !== null && $value !== []);
    }
}
