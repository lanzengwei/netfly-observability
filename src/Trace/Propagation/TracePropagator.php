<?php

declare(strict_types=1);

namespace Netfly\HyperfObservability\Trace\Propagation;

use Netfly\HyperfObservability\Trace\SpanContext;
use Psr\Http\Message\ServerRequestInterface;

class TracePropagator
{
    public function extractFromRequest(ServerRequestInterface $request): ?SpanContext
    {
        $header = $request->getHeaderLine('traceparent');
        if (preg_match('/^00-([a-f0-9]{32})-([a-f0-9]{16})-([a-f0-9]{2})$/i', $header, $m)) {
            return new SpanContext(strtolower($m[1]), strtolower($m[2]), null, hexdec($m[3]) > 0);
        }
        $traceId = $request->getHeaderLine('x-b3-traceid');
        $spanId = $request->getHeaderLine('x-b3-spanid');
        if ($traceId !== '' && $spanId !== '') {
            return new SpanContext(strtolower($traceId), strtolower($spanId), null, $request->getHeaderLine('x-b3-sampled') !== '0');
        }
        return null;
    }

    public function inject(array &$headers, SpanContext $context): void
    {
        $headers['traceparent'] = sprintf('00-%s-%s-%s', $context->traceId, $context->spanId, $context->sampled ? '01' : '00');
        $headers['x-b3-traceid'] = $context->traceId;
        $headers['x-b3-spanid'] = $context->spanId;
        $headers['x-b3-sampled'] = $context->sampled ? '1' : '0';
    }
}
