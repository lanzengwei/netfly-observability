# AOP 自动埋点与手动埋点

组件支持两种埋点方式：

- AOP 自动埋点：业务代码无需显式调用埋点 API，由 Hyperf AOP 自动拦截。
- 手动埋点：业务代码通过工具类创建自定义 span、指标、日志。

两种方式可以同时使用。推荐由 AOP 负责基础组件链路，由手动埋点补充业务语义，例如订单号、租户 ID、支付渠道、风控结果等。

## 接入建议

| 场景 | 推荐方式 | 说明 |
| --- | --- | --- |
| HTTP 入口耗时、状态码、异常 | 自动埋点 | 由 `TraceMiddleware` 和 HTTP Aspect 处理。 |
| MySQL、Redis、GRPC、MQ 调用 | 自动埋点 | 由对应 Aspect 记录 span、日志、指标。 |
| 关键业务步骤 | 手动 span | 例如 `order.checkout`、`payment.charge`、`stock.reserve`。 |
| 业务计数和状态 | 手动指标 | 例如订单创建数、支付失败数、待处理任务数。 |
| 业务排查字段 | 手动日志 | 例如订单 ID、用户 ID、租户 ID、失败原因。 |

## AOP 自动埋点范围

默认注册的 Aspect：

| Aspect | 默认匹配范围 | 组件 |
| --- | --- | --- |
| `HttpAspect` | `App\Controller\*Controller::*` | HTTP |
| `GrpcAspect` | `App\Grpc\*::*` | GRPC |
| `MySqlAspect` | `Hyperf\Database\Connection::*` | MySQL |
| `RedisAspect` | `Hyperf\Redis\Redis::*` | Redis |
| `RabbitMqAspect` | `App\Amqp\Consumer\*::consume`、`App\Amqp\Consumer\*::consumeMessage`，可通过 `OBS_AOP_RABBITMQ_CLASSES` 覆盖 | MQ |
| `AsyncAspect` | `Hyperf\AsyncQueue\*::*` | 异步队列 |

每个自动 span 会记录：

- `component`：组件类型。
- `class`：被拦截类名。
- `method`：被拦截方法名。
- `arguments`：入参，受 `capture.request` 控制。
- `return`：返回值，受 `capture.response` 控制。
- 异常类型、异常信息、异常堆栈。
- 运行耗时、状态、慢请求或慢 SQL 标记。

## HTTP 根链路

`TraceMiddleware` 会为每个 HTTP 请求创建根 span，并完成：

- 提取上游 `traceparent` / B3 请求头。
- 生成或继承 TraceID。
- 记录 HTTP method、route、status code、耗时。
- 写入 HTTP 结构化日志。
- 记录 HTTP Prometheus 指标。
- 请求结束后 flush 到 Jaeger。

建议将 `/metrics`、`/health`、`/favicon.ico` 加入黑名单，避免健康检查污染链路：

```env
OBS_ROUTE_BLACKLIST=/metrics,/health,/favicon.ico
```

## 手动链路埋点

### 包裹一个业务步骤

```php
use Netfly\HyperfObservability\Helper\TraceHelper;

$result = TraceHelper::span('payment.charge', function ($span) use ($payload) {
    $span->setTag('payment.channel', $payload['channel']);
    $span->setTag('payment.amount', $payload['amount']);

    return charge($payload);
});
```

`TraceHelper::span()` 会自动：

- 创建子 span。
- 把 span 挂到当前请求 TraceID 下。
- 记录开始时间和结束时间。
- 回调抛出异常时标记 `error=true`。
- 回调结束后自动 finish span。

### 手动控制 span 生命周期

适合需要跨多个代码块完成的场景：

```php
use Netfly\HyperfObservability\Helper\TraceHelper;

$span = TraceHelper::startSpan('stock.reserve');

try {
    $span->setTag('sku_id', $skuId);
    $span->setTag('warehouse', $warehouse);
    reserveStock($skuId, $warehouse);
} finally {
    TraceHelper::finishSpan($span);
}
```

## 请求级上下文

请求级上下文会被追加到后续 span 和日志中，适合放业务排查字段：

```php
use Netfly\HyperfObservability\Helper\TraceHelper;

TraceHelper::context([
    'tenant_id' => $tenantId,
    'user_id' => $userId,
    'request_id' => $requestId,
]);
```

注意：

- 不要把手机号、身份证、银行卡、token 等敏感字段作为明文字段写入上下文。
- 高基数字段适合放在日志或 span tag，不要放到 Prometheus label。

## 获取和传播 TraceID

获取当前 TraceID：

```php
$traceId = TraceHelper::traceId();
```

向下游服务注入链路头：

```php
$headers = [];
TraceHelper::injectHeaders($headers);
```

注入后的 header 会包含 W3C Trace Context 或 B3 信息，下游服务接入组件后可以自动继承 TraceID。

HTTP 客户端示例：

```php
$headers = [];
TraceHelper::injectHeaders($headers);

$client->get('http://inventory-service/reserve', [
    'headers' => $headers,
]);
```

MQ 生产者示例：

```php
$headers = [];
TraceHelper::injectHeaders($headers);

$message = [
    'headers' => $headers,
    'payload' => $payload,
];
```

## 手动指标埋点

```php
use Netfly\HyperfObservability\Helper\MetricHelper;

MetricHelper::counter('business_orders_total', ['status' => 'success']);
MetricHelper::histogram('business_order_checkout_seconds', 0.124, ['source' => 'api']);
MetricHelper::gauge('business_pending_jobs', ['queue' => 'order.created'], 42);
```

指标命名规则：

- `counter('business_orders')` 暴露为 `hyperf_business_orders_total`。
- `histogram('business_order_checkout_seconds')` 暴露为 `_bucket`、`_sum`、`_count` 三类序列。
- `gauge('business_pending_jobs')` 暴露为 `hyperf_business_pending_jobs`。

组件指标辅助方法：

```php
MetricHelper::components()->mysql('select', 'orders', 'ok', 0.04, false);
MetricHelper::components()->redis('get', 'user_profile', 'ok', 0.003, true);
MetricHelper::components()->grpc('payment.PaymentService', 'Charge', 'ok', 0.08);
MetricHelper::components()->mq('order.created', 'publish', 'ok', 0.01, 1, 0);
```

Prometheus label 建议：

- 适合：`status`、`route`、`method`、`component`、`queue`、`operation`。
- 不适合：`user_id`、`order_id`、`trace_id`、手机号、邮箱、token。

## 手动日志埋点

```php
use Netfly\HyperfObservability\Helper\LogHelper;

LogHelper::info('checkout completed', [
    'component' => 'business',
    'order_id' => $orderId,
]);

LogHelper::warning('stock low', [
    'component' => 'business',
    'sku_id' => $skuId,
    'left' => $left,
]);

LogHelper::error('checkout failed', [
    'component' => 'business',
    'reason' => $e->getMessage(),
]);
```

日志会自动补充 `trace_id` 和 `span_id`，便于 Loki 与 Jaeger 联动查询。

## 推荐业务埋点模板

```php
use Netfly\HyperfObservability\Helper\LogHelper;
use Netfly\HyperfObservability\Helper\MetricHelper;
use Netfly\HyperfObservability\Helper\TraceHelper;

return TraceHelper::span('order.checkout', function ($span) use ($order) {
    TraceHelper::context([
        'tenant_id' => $order['tenant_id'],
        'user_id' => $order['user_id'],
    ]);

    $span->setTag('order_id', $order['id']);
    $span->setTag('amount', $order['amount']);

    try {
        $result = checkout($order);

        MetricHelper::counter('business_orders_total', ['status' => 'success']);
        LogHelper::info('order checkout completed', [
            'component' => 'business',
            'order_id' => $order['id'],
        ]);

        return $result;
    } catch (\Throwable $e) {
        MetricHelper::counter('business_orders_total', ['status' => 'failed']);
        LogHelper::error('order checkout failed', [
            'component' => 'business',
            'order_id' => $order['id'],
            'reason' => $e->getMessage(),
        ]);

        throw $e;
    }
});
```

## 验证埋点是否生效

1. 请求业务接口。
2. 在响应或日志中找到 TraceID。
3. Jaeger 查询对应 TraceID，确认业务 span 出现在调用树中。
4. Loki 查询同 TraceID：

```logql
{service="你的服务名", env="你的环境"} | json | extra_trace_id="TRACE_ID"
```

5. Prometheus 查询自定义指标：

```promql
hyperf_business_orders_total
```
