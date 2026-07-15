<?php

declare(strict_types=1);

namespace Netfly\HyperfObservability\Trace;

class SpanContext
{
    public string $traceId;
    public string $spanId;
    public ?string $parentSpanId;
    public bool $sampled;

    public function __construct(string $traceId, string $spanId, ?string $parentSpanId = null, bool $sampled = true)
    {
        $this->traceId = $traceId;
        $this->spanId = $spanId;
        $this->parentSpanId = $parentSpanId;
        $this->sampled = $sampled;
    }

    public static function root(bool $sampled = true): self
    {
        return new self(self::id(16), self::id(8), null, $sampled);
    }

    public function child(): self
    {
        return new self($this->traceId, self::id(8), $this->spanId, $this->sampled);
    }

    private static function id(int $bytes): string
    {
        return bin2hex(random_bytes($bytes));
    }
}
