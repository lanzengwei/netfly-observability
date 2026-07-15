# Grafana 与 Loki 使用指南

本地演示环境会自动在 Grafana 中配置三个数据源：

- `Prometheus`：指标数据源。
- `Loki`：结构化日志数据源。
- `Jaeger`：链路追踪数据源。

Grafana 地址：<http://localhost:3000>，默认账号密码为 `admin` / `admin`。Demo 环境同时启用了匿名 Admin，便于本地演示。

## 看板列表

看板文件位于 `docker/grafana/dashboards/`：

| 文件 | 看板 | 说明 |
| --- | --- | --- |
| `hyperf-overview.json` | Overview | 总览看板，展示请求量、错误量、运行时资源、组件概览。 |
| `hyperf-http.json` | HTTP | HTTP QPS、状态码、错误、耗时分布、热力图。 |
| `hyperf-grpc.json` | GRPC | GRPC 调用量、失败数、超时数、耗时。 |
| `hyperf-mysql.json` | MySQL | SQL QPS、慢 SQL、错误、连接池。 |
| `hyperf-redis.json` | Redis | Redis 命令 OPS、耗时、命中率、错误数。 |
| `hyperf-mq.json` | MQ | 消息量、失败数、重试数、堆积数。 |
| `hyperf-logs-trace.json` | Logs and Trace | Loki 日志、TraceID 查询、Jaeger 跳转。 |

看板按组件拆分，避免把所有 PromQL 和 LogQL 堆在一个页面导致 Grafana 查询过重。

## 看板变量

常用变量：

| 变量 | 说明 |
| --- | --- |
| `service` | 服务名称，例如 `netfly-demo`。 |
| `env` | 环境，例如 `dev`、`test`、`prod`。 |
| `component` | 组件类型，例如 `http`、`mysql`、`redis`。 |
| `trace_id` | 日志链路看板中的 TraceID 过滤输入框。 |

如果看板为空，先检查变量是否选择了正确服务和环境，再检查右上角时间范围是否覆盖数据产生时间。

## 常用 PromQL

HTTP QPS：

```promql
sum(rate(hyperf_http_requests_total{service="$service",env="$env"}[5m])) by (route,status)
```

HTTP 错误率：

```promql
sum(rate(hyperf_http_errors_total{service="$service",env="$env"}[5m])) by (route)
/
sum(rate(hyperf_http_requests_total{service="$service",env="$env"}[5m])) by (route)
```

HTTP P99：

```promql
histogram_quantile(0.99, sum(rate(hyperf_http_request_duration_seconds_bucket{service="$service",env="$env"}[5m])) by (le,route))
```

慢 SQL 数：

```promql
sum(increase(hyperf_mysql_slow_queries_total{service="$service",env="$env"}[30m])) by (operation,table)
```

MQ 堆积：

```promql
hyperf_mq_backlog_messages{service="$service",env="$env"}
```

## 常用 Loki 查询

按服务查询：

```logql
{service="netfly-demo", env="dev"}
```

按组件查询：

```logql
{service="netfly-demo", env="dev", component="mysql"}
```

按 TraceID 查询：

```logql
{service="netfly-demo", env="dev"} | json | extra_trace_id="TRACE_ID"
```

`trace_id` 属于高基数字段，不建议提升为 Loki label。当前 Demo 保留在日志 JSON 的 `extra.trace_id` 中，通过 `| json` 解析后的 `extra_trace_id` 过滤。

按错误日志查询：

```logql
{service="netfly-demo", env="dev", level="ERROR"} | json
```

关键词查询：

```logql
{service="netfly-demo", env="dev"} |= "checkout failed"
```

查看某组件最近 5 分钟日志量：

```logql
sum(count_over_time({service="netfly-demo", env="dev"} | json | context_route!="/metrics" [5m])) by (component)
```

## Jaeger + Loki 联动

Grafana 的 Loki 数据源配置了 `derivedFields`，会识别日志 JSON 中的 `trace_id` 字段，并生成 Jaeger 跳转链接。

Jaeger 数据源配置了 `tracesToLogsV2`，可以在链路详情中反查 Loki 日志。

当前联动配置位于 `docker/grafana/provisioning/datasources/datasources.yml`：

```yaml
- name: Loki
  uid: Loki
  type: loki
  jsonData:
    derivedFields:
      - name: trace_id
        matcherRegex: '"trace_id":"([a-f0-9]{32})"'
        datasourceUid: Jaeger
        url: '$${__value.raw}'

- name: Jaeger
  uid: Jaeger
  type: jaeger
  jsonData:
    tracesToLogsV2:
      datasourceUid: Loki
      filterByTraceID: true
      customQuery: true
      query: '{service="$${__tags.service}", env="$${__tags.env}"} | json | extra_trace_id="$${__trace.traceId}"'
```

Promtail 会从 Monolog 3 JSON 日志中抽取 `datetime` 作为 Loki 日志时间戳，避免重启或补推历史日志时把旧日志集中写到当前时间窗口。

TraceID 保留在日志 JSON 中，不写入 Loki label。Grafana 日志看板中的 TraceID 输入框通过 `| json` 后的 `extra_trace_id` 过滤：

```logql
{service="$service", env="$env", component=~"$component"} | json | context_route!="/metrics" | extra_trace_id=~"$trace_id.*"
```

使用方式：

1. 打开 `Hyperf Observability - Logs and Trace` 看板。
2. 选择 `service=netfly-demo`、`env=dev`。
3. 在日志面板中展开一条日志。
4. 找到 `trace_id` 字段，点击 Jaeger 派生链接。
5. 在 Jaeger Trace 详情中查看完整调用链。
6. 在 Jaeger Trace 详情中使用 Logs 入口，反查同 TraceID 的 Loki 日志。

## 日志字段说明

当前 JSON 日志使用 Monolog 3 结构，常见字段如下：

| 字段 | 说明 |
| --- | --- |
| `message` | 日志消息，例如 `http request completed`。 |
| `level_name` | 日志级别，例如 `INFO`、`ERROR`。 |
| `datetime` | 日志时间。 |
| `context.component` | 组件类型，例如 `http`、`mysql`、`business`。 |
| `context.duration_ms` | 当前操作耗时，单位毫秒。 |
| `extra.service` | 服务名称。 |
| `extra.project` | 项目名称。 |
| `extra.env` | 环境。 |
| `extra.trace_id` | TraceID。 |
| `extra.span_id` | SpanID。 |

Promtail 会额外抽取为 Loki label：

| Label | 来源 |
| --- | --- |
| `service` | `extra.service` |
| `project` | `extra.project` |
| `env` | `extra.env` |
| `component` | `context.component` |
| `level` | `level_name` |

`extra.trace_id` 不作为 Loki label，避免每个请求生成一个新 stream。需要按 TraceID 检索时使用 `| json | extra_trace_id="TRACE_ID"`。

## 排查流程建议

1. 在 Overview 看板确认是否有请求量和错误量。
2. 在 HTTP、MySQL、Redis、MQ 看板定位异常组件。
3. 打开 Logs and Trace 看板，用组件、错误级别或关键词过滤日志。
4. 点击日志中的 TraceID 跳转 Jaeger。
5. 在 Jaeger 中查看完整调用链、耗时排序和异常 span。
6. 从 Jaeger 回到 Loki 查看同 TraceID 的完整日志时间线。

## 性能与卡顿优化

- 优先使用组件拆分看板，不要把所有指标放在一个 dashboard。
- LogQL 尽量先使用 label 过滤，例如 `{service="netfly-demo", env="dev", component="mysql"}`。
- 时间范围先控制在最近 15 分钟或 1 小时。
- TraceID 查询使用 JSON 字段：`| json | extra_trace_id="TRACE_ID"`。
- 日志量统计和日志列表默认排除 `/metrics`，避免 Prometheus 抓取日志淹没业务日志。
- 不要在生产 Loki 中长期保留大量响应体日志。
