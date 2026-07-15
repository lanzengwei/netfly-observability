# 指标字典与 PromQL

本组件通过 `/metrics` 暴露 Prometheus 文本格式指标。默认 namespace 为 `hyperf`，因此内部指标名 `http_requests` 会暴露为：

```text
hyperf_http_requests_total
```

所有组件指标都会自动带上公共标签：

| 标签 | 说明 | 示例 |
| --- | --- | --- |
| `service` | 服务名称 | `netfly-demo` |
| `project` | 项目名称 | `netfly` |
| `env` | 运行环境 | `dev` |
| `component` | 组件类型 | `http`、`mysql`、`redis` |

## 指标类型说明

| 类型 | 后缀 | 适用场景 |
| --- | --- | --- |
| Counter | `_total` | 请求数、错误数、消息数、重试数。 |
| Histogram | `_bucket`、`_sum`、`_count` | 请求耗时、SQL 耗时、Redis 命令耗时。 |
| Gauge | 无固定后缀 | 当前连接数、队列堆积、内存、协程数。 |

Histogram 默认 buckets：

```text
0.001, 0.003, 0.005, 0.01, 0.025, 0.05, 0.1, 0.25, 0.5, 1, 2.5, 5, 10
```

单位为秒。

## HTTP 指标

| 指标 | 类型 | 关键标签 | 说明 |
| --- | --- | --- | --- |
| `hyperf_http_requests_total` | Counter | `route`、`method`、`status` | HTTP 请求总数。 |
| `hyperf_http_errors_total` | Counter | `route`、`method`、`status` | 4xx、5xx 或显式错误请求数。 |
| `hyperf_http_request_duration_seconds_bucket` | Histogram | `route`、`method`、`le` | HTTP 请求耗时分布。 |
| `hyperf_http_request_duration_seconds_sum` | Histogram | `route`、`method` | HTTP 请求耗时总和。 |
| `hyperf_http_request_duration_seconds_count` | Histogram | `route`、`method` | HTTP 请求耗时采样数。 |

常用 PromQL：

```promql
sum(rate(hyperf_http_requests_total{service="$service",env="$env"}[5m])) by (route,status)
```

```promql
sum(rate(hyperf_http_errors_total{service="$service",env="$env"}[5m])) by (route,status)
/
sum(rate(hyperf_http_requests_total{service="$service",env="$env"}[5m])) by (route,status)
```

```promql
histogram_quantile(0.99, sum(rate(hyperf_http_request_duration_seconds_bucket{service="$service",env="$env"}[5m])) by (le,route))
```

## GRPC 指标

| 指标 | 类型 | 关键标签 | 说明 |
| --- | --- | --- | --- |
| `hyperf_grpc_requests_total` | Counter | `grpc_service`、`grpc_method`、`status` | GRPC 调用总数。 |
| `hyperf_grpc_errors_total` | Counter | `grpc_service`、`grpc_method`、`status` | GRPC 失败调用数。 |
| `hyperf_grpc_timeouts_total` | Counter | `grpc_service`、`grpc_method` | GRPC 超时次数。 |
| `hyperf_grpc_request_duration_seconds_bucket` | Histogram | `grpc_service`、`grpc_method`、`le` | GRPC 调用耗时分布。 |

常用 PromQL：

```promql
sum(rate(hyperf_grpc_requests_total{service="$service",env="$env"}[5m])) by (grpc_service,grpc_method,status)
```

```promql
sum(rate(hyperf_grpc_timeouts_total{service="$service",env="$env"}[5m])) by (grpc_service,grpc_method)
```

```promql
histogram_quantile(0.95, sum(rate(hyperf_grpc_request_duration_seconds_bucket{service="$service",env="$env"}[5m])) by (le,grpc_service,grpc_method))
```

## MySQL 指标

| 指标 | 类型 | 关键标签 | 说明 |
| --- | --- | --- | --- |
| `hyperf_mysql_queries_total` | Counter | `operation`、`table`、`status` | SQL 执行次数。 |
| `hyperf_mysql_errors_total` | Counter | `operation`、`table`、`status` | SQL 错误次数。 |
| `hyperf_mysql_slow_queries_total` | Counter | `operation`、`table` | 慢 SQL 次数。 |
| `hyperf_mysql_query_duration_seconds_bucket` | Histogram | `operation`、`table`、`le` | SQL 执行耗时分布。 |
| `hyperf_mysql_pool_used_connections` | Gauge | `component` | 当前使用连接数。 |
| `hyperf_mysql_pool_idle_connections` | Gauge | `component` | 当前空闲连接数。 |

常用 PromQL：

```promql
sum(rate(hyperf_mysql_queries_total{service="$service",env="$env"}[5m])) by (operation,table,status)
```

```promql
sum(increase(hyperf_mysql_slow_queries_total{service="$service",env="$env"}[30m])) by (operation,table)
```

```promql
histogram_quantile(0.95, sum(rate(hyperf_mysql_query_duration_seconds_bucket{service="$service",env="$env"}[5m])) by (le,operation,table))
```

## Redis 指标

| 指标 | 类型 | 关键标签 | 说明 |
| --- | --- | --- | --- |
| `hyperf_redis_operations_total` | Counter | `operation`、`keyspace`、`status` | Redis 命令执行次数。 |
| `hyperf_redis_errors_total` | Counter | `operation`、`keyspace`、`status` | Redis 命令失败次数。 |
| `hyperf_redis_hits_total` | Counter | `keyspace` | Redis 命中次数。 |
| `hyperf_redis_misses_total` | Counter | `keyspace` | Redis 未命中次数。 |
| `hyperf_redis_operation_duration_seconds_bucket` | Histogram | `operation`、`keyspace`、`le` | Redis 命令耗时分布。 |
| `hyperf_redis_connections_used` | Gauge | `component` | Redis 已用连接数。 |

常用 PromQL：

```promql
sum(rate(hyperf_redis_operations_total{service="$service",env="$env"}[5m])) by (operation,keyspace,status)
```

```promql
sum(rate(hyperf_redis_hits_total{service="$service",env="$env"}[5m]))
/
(
  sum(rate(hyperf_redis_hits_total{service="$service",env="$env"}[5m]))
  +
  sum(rate(hyperf_redis_misses_total{service="$service",env="$env"}[5m]))
)
```

## MQ 指标

| 指标 | 类型 | 关键标签 | 说明 |
| --- | --- | --- | --- |
| `hyperf_mq_messages_total` | Counter | `queue`、`operation`、`status` | MQ 生产或消费消息数。 |
| `hyperf_mq_failures_total` | Counter | `queue`、`operation`、`status` | MQ 失败消息数。 |
| `hyperf_mq_retries_total` | Counter | `queue`、`operation` | MQ 重试次数。 |
| `hyperf_mq_operation_duration_seconds_bucket` | Histogram | `queue`、`operation`、`le` | MQ 生产或消费耗时分布。 |
| `hyperf_mq_backlog_messages` | Gauge | `queue` | MQ 堆积消息数。 |

常用 PromQL：

```promql
sum(rate(hyperf_mq_messages_total{service="$service",env="$env"}[5m])) by (queue,operation,status)
```

```promql
sum(rate(hyperf_mq_failures_total{service="$service",env="$env"}[5m])) by (queue,operation)
```

```promql
hyperf_mq_backlog_messages{service="$service",env="$env"}
```

## Runtime 指标

| 指标 | 类型 | 关键标签 | 说明 |
| --- | --- | --- | --- |
| `hyperf_runtime_memory_bytes` | Gauge | `component` | 当前内存使用量。 |
| `hyperf_runtime_memory_peak_bytes` | Gauge | `component` | 进程峰值内存。 |
| `hyperf_runtime_cpu_usage_percent` | Gauge | `component` | 当前 load 近似值。 |
| `hyperf_runtime_coroutines` | Gauge | `component` | 当前 Swoole 协程数量。 |

## 业务自定义指标

业务代码可以通过 `MetricHelper` 自定义指标：

```php
MetricHelper::counter('business_demo_results', [
    'scenario' => 'normal',
    'status' => 'success',
]);
```

暴露后的指标名：

```text
hyperf_business_demo_results_total
```

建议：

- 业务指标名使用业务域前缀，例如 `business_`、`order_`、`payment_`。
- label 数量保持克制，避免高基数。
- 用户 ID、订单 ID、TraceID 不要作为 Prometheus label。

## Grafana 看板对应关系

| 看板 | 主要指标 |
| --- | --- |
| `Hyperf Observability - Overview` | 请求量、错误量、组件概览、运行时资源。 |
| `Hyperf Observability - HTTP` | HTTP QPS、错误率、状态码、耗时分布。 |
| `Hyperf Observability - GRPC` | GRPC 调用量、失败率、超时、耗时。 |
| `Hyperf Observability - MySQL` | SQL QPS、慢 SQL、错误、连接池。 |
| `Hyperf Observability - Redis` | Redis OPS、命中率、错误、连接数。 |
| `Hyperf Observability - MQ` | 消息量、失败、重试、堆积。 |
| `Hyperf Observability - Logs and Trace` | Loki 日志、TraceID 检索、Jaeger 跳转。 |

## 指标验证命令

本地 Demo：

```bash
curl http://localhost:9501/metrics
```

Prometheus API：

```bash
curl 'http://localhost:9090/api/v1/query?query=hyperf_http_requests_total'
```

如果指标为空，先确认：

1. 业务接口已经被请求过。
2. `OBS_METRICS_ENABLED=true`。
3. 对应组件开关为 `true`。
4. Prometheus 配置已抓取 Demo `/metrics`。

