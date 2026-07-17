# 配置参考

组件默认配置文件为 `config/observability.php`。在 Hyperf 项目中执行发布命令后，建议复制到：

```text
config/autoload/observability.php
```

配置支持两种方式：

- 直接修改 Hyperf 配置文件，适合固定配置。
- 使用环境变量覆盖，适合 dev、test、prod 多环境部署。

推荐生产环境使用环境变量管理差异，例如开发环境全量采样、生产环境低比例采样。

## 配置优先级与开关关系

采集是否生效由三层开关共同决定：

1. `enabled`：总开关。关闭后 Tracing、Logging、Metrics 全部停止。
2. 模块开关：`trace.enabled`、`logging.enabled`、`metrics.enabled`。
3. 组件开关：`components.http`、`components.grpc`、`components.mysql`、`components.redis`、`components.mq`、`components.runtime`。

例如 MySQL 指标是否采集，需要同时满足：

```text
enabled=true
metrics.enabled=true
components.mysql=true
```

AOP 自动埋点还需要同时满足：

```text
aop.enabled=true
aop.mysql=true
```

## 配置结构总览

```php
return [
    'enabled' => true,
    'service' => [],
    'trace' => [],
    'logging' => [],
    'metrics' => [],
    'components' => [],
    'aop' => [],
    'capture' => [],
    'sanitize' => [],
    'demo' => [],
];
```

各模块含义：

| 模块 | 说明 |
| --- | --- |
| `enabled` | 总开关，关闭后链路、日志、指标都不采集。 |
| `service` | 服务名称、项目名称、运行环境，用于 Jaeger、Loki、Prometheus 的统一标签。 |
| `trace` | Jaeger 链路追踪配置，包括上报地址、采样率、超时时间。 |
| `logging` | 结构化 JSON 日志配置。 |
| `metrics` | Prometheus 指标配置。 |
| `components` | HTTP、GRPC、MySQL、Redis、MQ、runtime 各组件指标开关。 |
| `aop` | AOP 自动埋点开关和慢请求、慢 SQL 阈值。 |
| `capture` | 请求头、请求参数、响应参数、异常堆栈采集开关。 |
| `sanitize` | 敏感字段脱敏配置。 |
| `demo` | 演示项目开关。 |

## 全局与服务标签配置

| 配置项 | 环境变量 | 默认值 | 说明 |
| --- | --- | --- | --- |
| `enabled` | `OBSERVABILITY_ENABLED` | `true` | 总开关。关闭后不采集链路、日志、指标。 |
| `service.name` | `OBS_SERVICE_NAME` / `APP_NAME` | `hyperf-service` | 服务名称。会作为 Jaeger service name、Loki label、Prometheus label。 |
| `service.env` | `OBS_ENV` / `APP_ENV` | `dev` | 运行环境，例如 `dev`、`test`、`prod`。 |
| `service.project` | `OBS_PROJECT` / `APP_PROJECT` | `default` | 项目名称，用于多项目隔离。 |

示例：

```env
OBS_SERVICE_NAME=order-service
OBS_PROJECT=mall
OBS_ENV=prod
```

这些标签会出现在：

- Jaeger span tags：`service`、`project`、`env`
- Loki 日志字段和 label：`service`、`project`、`env`
- Prometheus 指标 label：`service`、`project`、`env`

## Jaeger 链路追踪配置

| 配置项 | 环境变量 | 默认值 | 说明 |
| --- | --- | --- | --- |
| `trace.enabled` | `OBS_TRACE_ENABLED` | `true` | 是否启用链路追踪。 |
| `trace.exporter` | `OBS_TRACE_EXPORTER` | `jaeger_zipkin` | 上报器类型。当前实现使用 Jaeger 兼容的 Zipkin v2 接口。 |
| `trace.jaeger_endpoint` | `OBS_JAEGER_ENDPOINT` / `OBS_ZIPKIN_ENDPOINT` | `http://jaeger:9411/api/v2/spans` | Jaeger Collector 的 Zipkin v2 上报地址。 |
| `trace.sample_rate` | `OBS_TRACE_SAMPLE_RATE` | `1.0` | 客户端采样率，范围 `0.0` 到 `1.0`。 |
| `trace.timeout` | `OBS_TRACE_TIMEOUT` | `0.2` | 上报超时时间，单位秒。 |
| `trace.log_link_template` | `OBS_TRACE_LOG_LINK_TEMPLATE` | Grafana Explore URL | TraceID 跳转 Loki 日志的链接模板。 |

开发环境建议：

```env
OBS_TRACE_ENABLED=true
OBS_TRACE_SAMPLE_RATE=1.0
OBS_JAEGER_ENDPOINT=http://jaeger:9411/api/v2/spans
```

生产环境建议：

```env
OBS_TRACE_ENABLED=true
OBS_TRACE_SAMPLE_RATE=0.05
OBS_TRACE_TIMEOUT=0.2
OBS_JAEGER_ENDPOINT=http://jaeger-collector:9411/api/v2/spans
```

说明：

- `sample_rate=1.0` 表示全量上报，适合本地和测试环境。
- `sample_rate=0.05` 表示约 5% 请求上报，适合高 QPS 生产环境。
- `sample_rate=0` 会关闭链路采样，但日志和指标仍可继续工作。
- Demo 中还提供 Jaeger 服务端采样配置 `docker/jaeger/sampling.json`，用于 Jaeger 自身采样策略演示。

## 结构化日志配置

| 配置项 | 环境变量 | 默认值 | 说明 |
| --- | --- | --- | --- |
| `logging.enabled` | `OBS_LOGGING_ENABLED` | `true` | 是否启用结构化日志。 |
| `logging.level` | `OBS_LOG_LEVEL` | `info` | 日志级别，例如 `debug`、`info`、`warning`、`error`。 |
| `logging.path` | `OBS_LOG_PATH` | `runtime/logs/observability.log` | JSON 日志输出路径。Demo 中由 Promtail 采集到 Loki。 |

日志会自动包含：

- `message`
- `level_name`
- `datetime`
- `context.component`
- `extra.service`
- `extra.project`
- `extra.env`
- `extra.trace_id`
- `extra.span_id`

Promtail 会把 `datetime` 作为 Loki 日志时间戳，并抽取 `service`、`project`、`env`、`component`、`level` 等低基数字段作为 label。`extra.trace_id` 保留为 JSON 字段，不作为 Loki label，避免高基数字段导致 Loki stream 数量暴涨。

按 TraceID 查询日志时使用：

```logql
{service="netfly-demo", env="dev"} | json | extra_trace_id="TRACE_ID"
```

示例：

```env
OBS_LOGGING_ENABLED=true
OBS_LOG_LEVEL=info
OBS_LOG_PATH=/opt/www/runtime/logs/observability.log
```

生产建议：

- 正常业务使用 `info`。
- 排查问题短时间使用 `debug`。
- 不建议长期在生产环境记录完整响应体。

## Prometheus 指标配置

| 配置项 | 环境变量 | 默认值 | 说明 |
| --- | --- | --- | --- |
| `metrics.enabled` | `OBS_METRICS_ENABLED` | `true` | 是否启用指标采集。 |
| `metrics.namespace` | `OBS_METRICS_NAMESPACE` | `hyperf` | 指标前缀，例如 `hyperf_http_requests_total`。 |
| `metrics.path` | `OBS_METRICS_PATH` | `/metrics` | 指标暴露路径。 |
| `metrics.buckets` | 配置文件 | `0.001` 到 `10` 秒 | 直方图 bucket，用于耗时分布。 |

常见指标：

- `hyperf_http_requests_total`
- `hyperf_http_request_duration_seconds_bucket`
- `hyperf_grpc_requests_total`
- `hyperf_mysql_queries_total`
- `hyperf_redis_operations_total`
- `hyperf_mq_messages_total`
- `hyperf_runtime_memory_bytes`

完整指标说明见 [指标字典与 PromQL](metrics.md)。

## 组件指标开关

| 配置项 | 环境变量 | 默认值 | 说明 |
| --- | --- | --- | --- |
| `components.http` | `OBS_COMPONENT_HTTP_ENABLED` | `true` | HTTP 请求指标。 |
| `components.grpc` | `OBS_COMPONENT_GRPC_ENABLED` | `true` | GRPC 调用指标。 |
| `components.mysql` | `OBS_COMPONENT_MYSQL_ENABLED` | `true` | MySQL 查询、慢 SQL、连接池指标。 |
| `components.redis` | `OBS_COMPONENT_REDIS_ENABLED` | `true` | Redis 命令、命中率、连接数指标。 |
| `components.mq` | `OBS_COMPONENT_MQ_ENABLED` | `true` | MQ 生产消费、失败、重试、堆积指标。 |
| `components.runtime` | `OBS_COMPONENT_RUNTIME_ENABLED` | `true` | 内存、CPU load、协程数等运行时指标。 |

如果只想关闭 Redis 指标：

```env
OBS_COMPONENT_REDIS_ENABLED=false
```

如果生产环境暂时不采集 MQ：

```env
OBS_COMPONENT_MQ_ENABLED=false
OBS_AOP_RABBITMQ_ENABLED=false
```

## AOP 自动埋点配置

| 配置项 | 环境变量 | 默认值 | 说明 |
| --- | --- | --- | --- |
| `aop.enabled` | `OBS_AOP_ENABLED` | `true` | AOP 自动埋点总开关。 |
| `aop.http` | `OBS_AOP_HTTP_ENABLED` | `true` | Controller 方法 span。 |
| `aop.grpc` | `OBS_AOP_GRPC_ENABLED` | `true` | GRPC 方法 span。 |
| `aop.mysql` | `OBS_AOP_MYSQL_ENABLED` | `true` | MySQL 调用 span。 |
| `aop.redis` | `OBS_AOP_REDIS_ENABLED` | `true` | Redis 调用 span。 |
| `aop.rabbitmq` | `OBS_AOP_RABBITMQ_ENABLED` | `true` | RabbitMQ/MQ 调用 span。 |
| `aop.rabbitmq_classes` | `OBS_AOP_RABBITMQ_CLASSES` | `App\Amqp\Consumer\*::consume,App\Amqp\Consumer\*::consumeMessage` | RabbitMQ AOP 匹配范围。不要配置为 `Hyperf\Amqp\*::*`，避免织入 `ConsumerManager`、`Builder` 等框架内部类。 |
| `aop.async` | `OBS_AOP_ASYNC_ENABLED` | `true` | 异步队列 span。 |
| `aop.route_blacklist` | `OBS_ROUTE_BLACKLIST` | `/metrics,/health` | 不需要采集的路由。 |
| `aop.table_blacklist` | `OBS_TABLE_BLACKLIST` | 空 | 不需要采集详情的表名。 |
| `aop.slow_sql_ms` | `OBS_SLOW_SQL_MS` | `200` | 慢 SQL 阈值，单位毫秒。 |
| `aop.slow_request_ms` | `OBS_SLOW_REQUEST_MS` | `1000` | 慢请求阈值，单位毫秒。 |

示例：

```env
OBS_AOP_ENABLED=true
OBS_AOP_MYSQL_ENABLED=true
OBS_SLOW_SQL_MS=300
OBS_SLOW_REQUEST_MS=1500
OBS_ROUTE_BLACKLIST=/metrics,/health,/favicon.ico
```

## 参数采集配置

| 配置项 | 环境变量 | 默认值 | 说明 |
| --- | --- | --- | --- |
| `capture.enabled` | `OBS_CAPTURE_ENABLED` | `true` | 参数采集总开关。 |
| `capture.headers` | `OBS_CAPTURE_HEADERS` | `true` | 是否记录请求头。 |
| `capture.request` | `OBS_CAPTURE_REQUEST` | `true` | 是否记录请求参数、AOP 入参。 |
| `capture.response` | `OBS_CAPTURE_RESPONSE` | `true` | 是否记录响应参数、AOP 返回值。 |
| `capture.exception` | `OBS_CAPTURE_EXCEPTION` | `true` | 是否记录异常堆栈。 |
| `capture.max_payload_bytes` | `OBS_CAPTURE_MAX_PAYLOAD_BYTES` | `4096` | 单个 payload 最大保留字节数。 |

生产环境建议：

```env
OBS_CAPTURE_REQUEST=true
OBS_CAPTURE_RESPONSE=false
OBS_CAPTURE_EXCEPTION=true
OBS_CAPTURE_MAX_PAYLOAD_BYTES=2048
```

说明：

- 请求参数可帮助定位问题，但必须配合脱敏。
- 响应参数体积通常更大，生产环境建议关闭。
- `max_payload_bytes` 会截断过大的请求或响应，降低日志体积和敏感数据风险。

## 敏感字段脱敏配置

| 配置项 | 环境变量 | 默认值 | 说明 |
| --- | --- | --- | --- |
| `sanitize.enabled` | `OBS_SANITIZE_ENABLED` | `true` | 是否启用脱敏。 |
| `sanitize.replacement` | `OBS_SANITIZE_REPLACEMENT` | `***` | 脱敏后的替换值。 |
| `sanitize.fields` | `OBS_SENSITIVE_FIELDS` | `password,passwd,secret,token,authorization,phone,mobile,id_card,email,bank_card` | 需要脱敏的字段名。 |

示例：

```env
OBS_SANITIZE_ENABLED=true
OBS_SANITIZE_REPLACEMENT=***
OBS_SENSITIVE_FIELDS=password,token,authorization,email,mobile,id_card,bank_card
```

字段匹配建议：

- 使用业务中真实出现的字段名，例如 `pay_password`、`access_token`、`refresh_token`。
- 不要只依赖网关脱敏，组件侧也应保持开启。

## 推荐配置模板

### 开发环境

```env
OBSERVABILITY_ENABLED=true
OBS_TRACE_SAMPLE_RATE=1.0
OBS_CAPTURE_REQUEST=true
OBS_CAPTURE_RESPONSE=true
OBS_CAPTURE_EXCEPTION=true
OBS_LOG_LEVEL=debug
OBS_SANITIZE_ENABLED=true
```

### 测试环境

```env
OBSERVABILITY_ENABLED=true
OBS_TRACE_SAMPLE_RATE=0.5
OBS_CAPTURE_REQUEST=true
OBS_CAPTURE_RESPONSE=false
OBS_CAPTURE_EXCEPTION=true
OBS_LOG_LEVEL=info
OBS_SANITIZE_ENABLED=true
```

### 生产环境

```env
OBSERVABILITY_ENABLED=true
OBS_TRACE_SAMPLE_RATE=0.05
OBS_TRACE_TIMEOUT=0.2
OBS_CAPTURE_REQUEST=true
OBS_CAPTURE_RESPONSE=false
OBS_CAPTURE_EXCEPTION=true
OBS_CAPTURE_MAX_PAYLOAD_BYTES=2048
OBS_SANITIZE_ENABLED=true
OBS_LOG_LEVEL=info
OBS_ROUTE_BLACKLIST=/metrics,/health,/favicon.ico
```

## 配置变更后的验证

修改配置后建议按顺序验证：

1. 重启 Hyperf 服务。
2. 请求业务接口生成数据。
3. 访问 `/metrics`，确认 Prometheus 指标出现。
4. 打开 Jaeger，确认服务名能被查询到。
5. 打开 Grafana Loki，执行：

```logql
{service="你的服务名", env="你的环境"}
```

6. 找到一条带 `trace_id` 的日志，点击 Jaeger 派生链接。
