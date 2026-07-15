<?php

declare(strict_types=1);

namespace Netfly\HyperfObservability\Middleware;

use Netfly\HyperfObservability\Config\ObservabilityConfig;
use Netfly\HyperfObservability\Contract\SanitizerInterface;
use Netfly\HyperfObservability\Helper\LogHelper;
use Netfly\HyperfObservability\Metrics\ComponentMetrics;
use Netfly\HyperfObservability\Trace\Propagation\TracePropagator;
use Netfly\HyperfObservability\Trace\Tracer;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Throwable;

class TraceMiddleware implements MiddlewareInterface
{
    private ObservabilityConfig $config;
    private Tracer $tracer;
    private ComponentMetrics $metrics;
    private SanitizerInterface $sanitizer;

    public function __construct(ObservabilityConfig $config, Tracer $tracer, ComponentMetrics $metrics, SanitizerInterface $sanitizer)
    {
        $this->config = $config;
        $this->tracer = $tracer;
        $this->metrics = $metrics;
        $this->sanitizer = $sanitizer;
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        if (! $this->config->enabled('enabled')) {
            return $handler->handle($request);
        }
        $route = $request->getUri()->getPath() ?: '/';
        $method = strtoupper($request->getMethod());
        $start = microtime(true);
        $root = $this->tracer->startRoot($method . ' ' . $route, (new TracePropagator())->extractFromRequest($request));
        $root->setTag('component', 'http');
        $root->setTag('http.route', $route);
        $root->setTag('http.method', $method);
        if ($this->config->capture('headers')) $root->setTag('http.headers', $this->sanitizer->sanitize($request->getHeaders()));
        if ($this->config->capture('request')) $root->setTag('http.request', $this->sanitizer->sanitize($request->getParsedBody() ?: $request->getQueryParams()));

        try {
            $response = $handler->handle($request);
            $status = (string) $response->getStatusCode();
            $duration = microtime(true) - $start;
            $root->setTag('http.status_code', $status);
            $this->metrics->http($route, $method, $status, $duration);
            LogHelper::info('http request completed', ['component' => 'http', 'route' => $route, 'method' => $method, 'status' => $status, 'duration_ms' => round($duration * 1000, 3)]);
            return $response;
        } catch (Throwable $e) {
            $duration = microtime(true) - $start;
            $root->recordException($e);
            $this->metrics->http($route, $method, '500', $duration, true);
            LogHelper::error('http request failed', ['component' => 'http', 'route' => $route, 'status' => '500', 'duration_ms' => round($duration * 1000, 3), 'exception' => ['message' => $e->getMessage(), 'trace' => $e->getTraceAsString()]]);
            throw $e;
        } finally {
            $this->tracer->finish($root);
            $this->tracer->flush();
            $this->metrics->runtime();
        }
    }
}
