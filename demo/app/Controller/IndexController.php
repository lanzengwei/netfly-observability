<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\DemoScenarioService;
use Hyperf\HttpServer\Contract\ResponseInterface;
use Netfly\HyperfObservability\Helper\TraceHelper;

class IndexController
{
    private ResponseInterface $response;
    private DemoScenarioService $service;

    public function __construct(ResponseInterface $response, DemoScenarioService $service)
    {
        $this->response = $response;
        $this->service = $service;
    }

    public function index()
    {
        TraceHelper::context(['tenant_id' => 'tenant-demo', 'user_id' => 'u-1001']);
        return $this->json(['message' => 'hyperf-observability demo', 'trace_id' => TraceHelper::traceId()]);
    }

    public function order()
    {
        return $this->json($this->service->checkout('normal'));
    }

    public function simulate()
    {
        $scenarios = ['normal', 'slow_sql', 'timeout', 'sold_out', 'payment_failed', 'mq_retry'];
        return $this->json($this->service->checkout($scenarios[array_rand($scenarios)]));
    }

    public function grpcDemo()
    {
        return $this->json($this->service->grpcDemo());
    }

    public function error()
    {
        throw new \RuntimeException('demo exception for Jaeger/Loki/Prometheus');
    }

    private function json(array $payload)
    {
        return $this->response->json($payload);
    }
}
