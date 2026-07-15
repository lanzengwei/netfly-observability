<?php

declare(strict_types=1);

namespace Netfly\HyperfObservability\Metrics;

use Hyperf\HttpServer\Contract\ResponseInterface as HyperfResponse;
use Psr\Http\Message\ResponseInterface;

class MetricsController
{
    private MetricRegistry $metrics;
    private HyperfResponse $response;

    public function __construct(MetricRegistry $metrics, HyperfResponse $response)
    {
        $this->metrics = $metrics;
        $this->response = $response;
    }

    public function index(): ResponseInterface
    {
        return $this->response->raw($this->metrics->render())->withHeader('Content-Type', 'text/plain; version=0.0.4');
    }
}
