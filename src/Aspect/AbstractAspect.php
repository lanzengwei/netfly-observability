<?php

declare(strict_types=1);

namespace Netfly\HyperfObservability\Aspect;

use Hyperf\Di\Aop\AbstractAspect as HyperfAspect;
use Hyperf\Di\Aop\ProceedingJoinPoint;
use Netfly\HyperfObservability\Config\ObservabilityConfig;
use Netfly\HyperfObservability\Contract\SanitizerInterface;
use Netfly\HyperfObservability\Trace\Tracer;
use Throwable;

abstract class AbstractAspect extends HyperfAspect
{
    protected ObservabilityConfig $config;
    protected Tracer $tracer;
    protected SanitizerInterface $sanitizer;

    public function __construct(ObservabilityConfig $config, Tracer $tracer, SanitizerInterface $sanitizer)
    {
        $this->config = $config;
        $this->tracer = $tracer;
        $this->sanitizer = $sanitizer;
    }

    protected function trace(string $component, string $name, ProceedingJoinPoint $point, array $tags = [])
    {
        if (! $this->config->aopEnabled($component)) {
            return $point->process();
        }
        $span = $this->tracer->startSpan($name);
        $span->setTag('component', $component);
        $span->setTag('class', $this->className($point));
        $span->setTag('method', $this->methodName($point));
        if ($this->config->capture('request')) {
            $span->setTag('arguments', $this->sanitizer->sanitize($this->arguments($point)));
        }
        foreach ($tags as $key => $value) {
            $span->setTag($key, $this->sanitizer->sanitize($value));
        }
        try {
            $result = $point->process();
            if ($this->config->capture('response')) $span->setTag('return', $this->sanitizer->sanitize($result));
            return $result;
        } catch (Throwable $e) {
            $span->recordException($e);
            throw $e;
        } finally {
            $this->tracer->finish($span);
        }
    }

    protected function operationName(string $component, ProceedingJoinPoint $point): string
    {
        return $component . '.' . $this->className($point) . '::' . $this->methodName($point);
    }

    private function className(ProceedingJoinPoint $point): string
    {
        return property_exists($point, 'className') ? (string) $point->className : 'unknown';
    }

    private function methodName(ProceedingJoinPoint $point): string
    {
        return property_exists($point, 'methodName') ? (string) $point->methodName : 'unknown';
    }

    private function arguments(ProceedingJoinPoint $point): array
    {
        return property_exists($point, 'arguments') && is_array($point->arguments) ? $point->arguments : [];
    }
}
