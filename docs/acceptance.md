# 验收与排障清单

本文用于交付验收，目标是证明三类可观测能力都正常工作：

- Jaeger 链路追踪。
- Loki 结构化日志。
- Prometheus 指标采集。
- Grafana 日志跳转 Jaeger。

## 1. 启动服务

```bash
docker compose up -d --build
docker compose --profile demo-data up -d demo-loadgen
```

检查容器：

```bash
docker compose ps
```

预期服务均为 `Up`：

- `demo`
- `demo-loadgen`
- `grafana`
- `jaeger`
- `loki`
- `prometheus`
- `promtail`

## 2. 检查 Demo 流量

```bash
docker compose logs --tail=20 demo-loadgen
```

预期能看到持续请求：

```text
120 /order 200
121 /simulate 200
122 /error 500
```

出现 `500` 是正常现象，Demo 会故意产生异常链路。

## 3. 验证 Prometheus 指标

```bash
curl 'http://localhost:9090/api/v1/query?query=hyperf_http_requests_total'
curl 'http://localhost:9090/api/v1/query?query=hyperf_grpc_requests_total'
curl 'http://localhost:9090/api/v1/query?query=hyperf_mysql_queries_total'
curl 'http://localhost:9090/api/v1/query?query=hyperf_redis_operations_total'
curl 'http://localhost:9090/api/v1/query?query=hyperf_mq_messages_total'
```

验收标准：

- API 返回 `status=success`。
- `data.result` 不为空。
- 指标 label 中包含 `service`、`project`、`env`、`component`。

## 4. 验证 Loki 日志

查询最近日志：

```bash
curl --get 'http://localhost:3100/loki/api/v1/query_range' \
  --data-urlencode 'query={service="netfly-demo", env="dev"}' \
  --data-urlencode 'limit=5'
```

验收标准：

- 返回日志流不为空。
- stream label 中包含 `service=netfly-demo`、`env=dev`。
- 日志字段中包含 `extra_trace_id`。
- stream label 中不应包含 `trace_id`，避免高基数字段造成 Loki stream 数量暴涨。

查询错误日志：

```bash
curl --get 'http://localhost:3100/loki/api/v1/query_range' \
  --data-urlencode 'query={service="netfly-demo", env="dev", level="ERROR"} | json' \
  --data-urlencode 'limit=5'
```

## 5. 验证 Jaeger 链路

查询服务列表：

```bash
curl http://localhost:16686/api/services
```

验收标准：

- 返回列表中包含 `netfly-demo`。

查询 traces：

```bash
curl 'http://localhost:16686/api/traces?service=netfly-demo&limit=5'
```

验收标准：

- 返回 trace 不为空。
- 单个 trace 中包含多个 span，例如 HTTP、MySQL、Redis、GRPC、MQ。

## 6. 验证同一个 TraceID 的日志和链路

从 Loki 日志中取一个 `trace_id`，然后查询 Jaeger：

```bash
curl http://localhost:16686/api/traces/TRACE_ID
```

再用同一个 TraceID 查询 Loki：

```bash
curl --get 'http://localhost:3100/loki/api/v1/query_range' \
  --data-urlencode 'query={service="netfly-demo", env="dev"} | json | extra_trace_id="TRACE_ID"' \
  --data-urlencode 'limit=20'
```

验收标准：

- Jaeger 返回 span。
- Loki 返回同 TraceID 的日志。
- span 和日志能对应同一次请求。

## 7. 验证 Grafana 日志跳转 Jaeger

1. 打开 <http://localhost:3000>。
2. 进入 `Hyperf Observability - Logs and Trace`。
3. 选择 `service=netfly-demo`、`env=dev`。
4. 展开一条日志。
5. 点击 `trace_id` 派生链接。
6. 页面跳转到 Jaeger Trace 详情。

验收标准：

- 日志面板能展示 JSON 日志。
- 日志详情中 `trace_id` 可点击。
- 点击后 Jaeger 能打开对应 Trace。

## 8. 文档与配置验收

运行交付检查：

```bash
docker run --rm -v ${PWD}:/workspace -w /workspace php:8.2-cli php tests/check_delivery.php
```

预期输出：

```text
Delivery checks passed.
```

验证 Composer 配置：

```bash
docker run --rm -v ${PWD}:/workspace -w /workspace composer:2 composer validate --no-check-publish --strict
```

预期：

```text
./composer.json is valid
```

## 9. 常见失败定位

| 现象 | 优先检查 |
| --- | --- |
| Prometheus 没指标 | Demo 是否被请求、`/metrics` 是否可访问、Prometheus target 是否 up。 |
| Loki 没日志 | Promtail 日志、Demo 日志路径、volume 挂载。 |
| Jaeger 没链路 | `OBS_TRACE_SAMPLE_RATE`、`OBS_JAEGER_ENDPOINT`、Jaeger 9411 端口。 |
| Grafana 看板为空 | 看板变量 `service`、`env`，右上角时间范围。 |
| 日志不能跳 Jaeger | Loki datasource `derivedFields`，日志中是否有 `trace_id`。 |
