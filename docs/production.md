# 生产环境建议

本地 Demo 默认追求可观察效果完整，生产环境需要更关注性能、成本、安全和数据保留策略。上线前建议按本文调整配置。

## 推荐配置

```env
OBSERVABILITY_ENABLED=true

OBS_SERVICE_NAME=order-service
OBS_PROJECT=mall
OBS_ENV=prod

OBS_TRACE_ENABLED=true
OBS_JAEGER_ENDPOINT=http://jaeger-collector:9411/api/v2/spans
OBS_TRACE_SAMPLE_RATE=0.05
OBS_TRACE_TIMEOUT=0.2

OBS_LOGGING_ENABLED=true
OBS_LOG_LEVEL=info

OBS_METRICS_ENABLED=true

OBS_CAPTURE_REQUEST=true
OBS_CAPTURE_RESPONSE=false
OBS_CAPTURE_EXCEPTION=true
OBS_CAPTURE_MAX_PAYLOAD_BYTES=2048

OBS_SANITIZE_ENABLED=true
OBS_ROUTE_BLACKLIST=/metrics,/health,/favicon.ico
```

## 环境差异建议

| 环境 | Trace 采样率 | 请求参数 | 响应参数 | 日志级别 | 说明 |
| --- | --- | --- | --- | --- | --- |
| dev | `1.0` | 开启 | 开启 | `debug` | 优先完整观察。 |
| test | `0.3` 到 `1.0` | 开启 | 关闭 | `info` | 兼顾压测和排查。 |
| prod | `0.01` 到 `0.1` | 按需开启 | 关闭 | `info` | 控制成本和风险。 |

## 性能优化

- 高 QPS 服务不要全量上报 Jaeger，建议 `OBS_TRACE_SAMPLE_RATE=0.01` 到 `0.1`。
- Jaeger 上报超时时间保持较低，例如 `OBS_TRACE_TIMEOUT=0.2`，避免 collector 异常拖慢主流程。
- 生产环境默认关闭响应体采集：`OBS_CAPTURE_RESPONSE=false`。
- 对大请求体限制采集大小：`OBS_CAPTURE_MAX_PAYLOAD_BYTES=2048`。
- Prometheus label 不要放用户 ID、订单 ID、手机号、TraceID 等高基数字段。
- 高基数字段放到 Loki 日志内容或 Jaeger span tag 中，不要作为 Loki label 或 Prometheus label。
- Promtail 应使用业务日志里的 `datetime` 作为 Loki timestamp，避免重启或补推历史日志时出现日志量尖峰。
- Loki 查询优先使用 label 过滤，不要直接全量关键词扫描。
- Grafana dashboard 按组件拆分，避免单页大量 PromQL/LogQL 同时查询。

## 安全建议

- 始终启用脱敏：`OBS_SANITIZE_ENABLED=true`。
- 将 `authorization`、`token`、`password`、`mobile`、`email` 等字段加入 `OBS_SENSITIVE_FIELDS`。
- 生产环境不要把 Grafana、Jaeger、Prometheus、Loki 直接暴露到公网。
- Grafana 建议接入企业 SSO 或网关认证。
- Jaeger 和 Loki 中可能包含业务参数，访问权限应按最小权限控制。
- 如果日志包含请求头，确认 `authorization`、`cookie` 已脱敏。

## 容量与保留策略

建议按数据类型分别规划：

| 数据 | 主要成本 | 建议 |
| --- | --- | --- |
| Trace | span 数量、存储写入 | 生产采样，异常链路可提高采样。 |
| 日志 | 行数、字段大小、保留周期 | 控制响应体采集，设置 Loki retention。 |
| 指标 | 时序数量、label 基数 | 控制 label，避免高基数。 |

Grafana 看板卡顿通常不是单个查询慢，而是同一页面同时触发太多查询。建议：

- 总览看板只放核心 SLI。
- 组件看板拆分 HTTP、GRPC、MySQL、Redis、MQ。
- 日志和 TraceID 查询独立成 Logs and Trace 看板。

## 告警建议

可基于 Prometheus 配置告警：

| 告警 | 示例条件 |
| --- | --- |
| HTTP 5xx 增加 | `sum(rate(hyperf_http_errors_total{env="prod"}[5m])) > 1` |
| HTTP P99 过高 | `histogram_quantile(0.99, sum(rate(hyperf_http_request_duration_seconds_bucket{env="prod"}[5m])) by (le,route)) > 1` |
| 慢 SQL 增加 | `sum(increase(hyperf_mysql_slow_queries_total{env="prod"}[10m])) > 10` |
| Redis 错误 | `sum(rate(hyperf_redis_errors_total{env="prod"}[5m])) > 0` |
| MQ 堆积 | `hyperf_mq_backlog_messages{env="prod"} > 1000` |

告警中建议附带：

- Grafana 看板链接。
- Loki 查询链接。
- Jaeger 服务名和最近时间范围。

## 上线检查清单

上线前确认：

- `OBS_SERVICE_NAME` 与服务注册名一致。
- `OBS_PROJECT` 能区分不同业务项目。
- `OBS_ENV=prod`。
- `OBS_TRACE_SAMPLE_RATE` 已按 QPS 调整。
- `OBS_CAPTURE_RESPONSE=false`。
- `OBS_SANITIZE_ENABLED=true`。
- `/metrics` 已被 Prometheus 抓取。
- Grafana dashboard 变量能查到新服务。
- Loki 日志能按 `service`、`env` 检索，并能通过 `| json | extra_trace_id="TRACE_ID"` 按 TraceID 过滤。
- Jaeger 能按服务名查询到 trace。

## 扩展新组件

新增组件建议遵循以下步骤：

1. 在 `ComponentMetrics` 中新增组件指标方法。
2. 新增 Aspect 并继承 `AbstractAspect`。
3. 在 `config/observability.php` 增加组件开关和 AOP 开关。
4. 在 Grafana 中新增独立看板。
5. 在文档中补充配置说明和指标说明。

## 常见问题

### Jaeger 没有链路

检查：

- `OBS_TRACE_ENABLED=true`
- `OBS_TRACE_SAMPLE_RATE` 大于 `0`
- `OBS_JAEGER_ENDPOINT` 地址可访问
- Collector 是否开启 Zipkin v2 接收端口
- 服务是否真的产生了请求

本地 Demo 可检查：

```bash
curl http://localhost:16686/api/services
```

### Loki 没有日志

检查：

- `OBS_LOGGING_ENABLED=true`
- 日志路径 `OBS_LOG_PATH` 是否存在
- Promtail 是否挂载了业务日志目录
- Promtail pipeline 是否正确抽取 `extra.service`、`extra.env`、`extra.trace_id`
- Grafana Loki 数据源是否为 `Loki`

本地 Demo 可检查：

```bash
docker compose logs --tail=50 promtail
```

### Grafana 看板为空

先访问：

```text
http://localhost:9501/metrics
```

确认有指标后，再检查看板变量 `service` 和 `env` 是否选择正确。

### 日志无法跳转 Jaeger

检查 Grafana Loki datasource：

- `derivedFields.name=trace_id`
- `derivedFields.datasourceUid=Jaeger`
- `matcherRegex` 能匹配日志里的 `"trace_id":"..."`。

检查日志是否包含 TraceID：

```logql
{service="netfly-demo", env="dev"} | json | extra_trace_id != ""
```

### Prometheus 指标过多

通常是 label 基数过高。检查是否把以下字段放进 label：

- 用户 ID
- 订单 ID
- TraceID
- 手机号
- IP 明细
- SQL 明细

这些字段应放入 Loki 日志或 Jaeger span tag，不应作为 Prometheus label。
