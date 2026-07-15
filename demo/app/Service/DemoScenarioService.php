<?php

declare(strict_types=1);

namespace App\Service;

use Netfly\HyperfObservability\Helper\LogHelper;
use Netfly\HyperfObservability\Helper\MetricHelper;
use Netfly\HyperfObservability\Helper\TraceHelper;
use RuntimeException;

class DemoScenarioService
{
    public function checkout(string $scenario): array
    {
        return TraceHelper::span('order.checkout', function ($span) use ($scenario): array {
            $requestId = uniqid('req_', true);
            TraceHelper::context(['request_id' => $requestId, 'tenant_id' => 'tenant-demo', 'user_id' => 'u-1001']);
            $span->setTag('scenario', $scenario);
            LogHelper::info('checkout started', ['component' => 'business', 'scenario' => $scenario, 'request_id' => $requestId]);
            try {
                $this->redis('get', 'user_profile', true);
                $this->mysql('select', 'products', $scenario === 'slow_sql');
                $this->grpc('inventory.InventoryService', 'Reserve', $scenario === 'timeout', $scenario === 'sold_out');
                $this->redis('get', 'promotion_rule', random_int(1, 100) <= 70);
                $this->grpc('payment.PaymentService', 'Charge', false, $scenario === 'payment_failed');
                $this->mysql('insert', 'orders', $scenario === 'slow_sql');
                $this->mq($scenario === 'mq_retry');
                MetricHelper::counter('business_demo_results', ['scenario' => $scenario, 'status' => 'success']);
                LogHelper::info('checkout completed', ['component' => 'business', 'scenario' => $scenario, 'request_id' => $requestId]);
                return ['status' => 'success', 'scenario' => $scenario, 'trace_id' => TraceHelper::traceId()];
            } catch (RuntimeException $e) {
                MetricHelper::counter('business_demo_results', ['scenario' => $scenario, 'status' => 'failed']);
                LogHelper::error('checkout failed', ['component' => 'business', 'scenario' => $scenario, 'request_id' => $requestId, 'reason' => $e->getMessage()]);
                throw $e;
            }
        });
    }

    public function grpcDemo(): array
    {
        $this->grpc('demo.GreeterService', 'SayHello', false, false);
        return ['status' => 'ok', 'trace_id' => TraceHelper::traceId()];
    }

    private function redis(string $operation, string $keyspace, bool $hit): void
    {
        TraceHelper::span('redis.' . $operation . ' ' . $keyspace, function () use ($operation, $keyspace, $hit): void {
            $duration = $this->duration(2, 60);
            MetricHelper::components()->redis($operation, $keyspace, 'ok', $duration, $hit);
            MetricHelper::components()->redisConnections((float) random_int(1, 20));
            LogHelper::info('redis command completed', ['component' => 'redis', 'operation' => $operation, 'keyspace' => $keyspace, 'hit' => $hit, 'duration_ms' => round($duration * 1000, 3)]);
        });
    }

    private function mysql(string $operation, string $table, bool $slow): void
    {
        TraceHelper::span('mysql.' . $operation . ' ' . $table, function () use ($operation, $table, $slow): void {
            $duration = $this->duration(10, $slow ? 700 : 120);
            MetricHelper::components()->mysql($operation, $table, 'ok', $duration, $duration > 0.2);
            MetricHelper::components()->mysqlPool((float) random_int(3, 16), (float) random_int(3, 20));
            LogHelper::info('sql completed', ['component' => 'mysql', 'operation' => $operation, 'table' => $table, 'slow' => $duration > 0.2, 'duration_ms' => round($duration * 1000, 3)]);
        });
    }

    private function grpc(string $service, string $method, bool $timeout, bool $failed): void
    {
        TraceHelper::span('grpc.' . $service . '.' . $method, function () use ($service, $method, $timeout, $failed): void {
            $duration = $this->duration(20, $timeout ? 1400 : 180);
            $status = $timeout ? 'timeout' : ($failed ? 'failed' : 'ok');
            MetricHelper::components()->grpc($service, $method, $status, $duration, $timeout);
            LogHelper::info('grpc call completed', ['component' => 'grpc', 'grpc_service' => $service, 'grpc_method' => $method, 'status' => $status, 'duration_ms' => round($duration * 1000, 3)]);
            if ($timeout || $failed) throw new RuntimeException($timeout ? 'inventory_timeout' : 'grpc_failed');
        });
    }

    private function mq(bool $retry): void
    {
        TraceHelper::span('rabbitmq.publish order.created', function () use ($retry): void {
            $duration = $this->duration(5, $retry ? 320 : 80);
            $retries = $retry ? random_int(1, 3) : 0;
            MetricHelper::components()->mq('order.created', 'publish', $retry ? 'retry' : 'ok', $duration, 1, $retries);
            MetricHelper::components()->mqLag('order.created', (float) random_int(0, $retry ? 800 : 160));
            LogHelper::info('mq message published', ['component' => 'mq', 'queue' => 'order.created', 'status' => $retry ? 'retry' : 'ok', 'retries' => $retries, 'duration_ms' => round($duration * 1000, 3)]);
        });
    }

    private function duration(int $minMs, int $maxMs): float
    {
        $ms = random_int($minMs, $maxMs);
        usleep($ms * 1000);
        return $ms / 1000;
    }
}
