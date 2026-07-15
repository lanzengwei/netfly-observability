# Jaeger 链路追踪指南

组件通过 Jaeger 兼容的 Zipkin v2 Collector 接口上报链路：

```env
OBS_JAEGER_ENDPOINT=http://jaeger:9411/api/v2/spans
OBS_TRACE_SAMPLE_RATE=1.0
```

每个采样请求都会生成：

- 128-bit TraceID。
- 64-bit SpanID。
- 父子 span 关系。
- span 开始时间、耗时、状态。
- 服务、项目、环境、组件标签。
- 请求参数、响应参数、异常信息，受 `capture` 配置控制。

## Span 命名规则

| 类型 | 示例 | 说明 |
| --- | --- | --- |
| HTTP 根 span | `GET /order` | 一次 HTTP 请求入口。 |
| 业务 span | `order.checkout` | 手动埋点或 Demo 业务步骤。 |
| MySQL span | `mysql.select products` | SQL 操作和表名。 |
| Redis span | `redis.get user_profile` | Redis 命令和 keyspace。 |
| GRPC span | `grpc.payment.PaymentService.Charge` | GRPC 服务和方法。 |
| MQ span | `rabbitmq.publish order.created` | MQ 操作和队列。 |

## TraceID 传播

组件支持两类链路传播头：

- W3C Trace Context：`traceparent`
- B3：`x-b3-traceid`、`x-b3-spanid`、`x-b3-sampled`

HTTP 入口会自动提取上游 TraceID。调用下游 HTTP、GRPC、MQ 时，可以使用：

```php
$headers = [];
TraceHelper::injectHeaders($headers);
```

下游服务如果也接入本组件，会自动继承同一个 TraceID。

## Jaeger 采样配置

客户端采样由组件配置控制：

```env
OBS_TRACE_SAMPLE_RATE=0.05
```

Demo 中 Jaeger 服务端采样配置位于：

```text
docker/jaeger/sampling.json
```

示例：

```json
{
  "default_strategy": {
    "type": "probabilistic",
    "param": 1.0
  }
}
```

建议：

| 环境 | 客户端采样率 | 说明 |
| --- | --- | --- |
| dev | `1.0` | 全量上报，便于观察和调试。 |
| test | `0.3` 到 `1.0` | 根据压测规模调整。 |
| prod | `0.01` 到 `0.1` | 根据 QPS、Jaeger 存储成本和排障需求调整。 |

## Jaeger 查询方法

1. 打开 <http://localhost:16686>。
2. 在 Service 中选择 `netfly-demo` 或你的服务名。
3. Operation 可以选择 `GET /order`、`order.checkout`、`mysql.insert orders` 等。
4. 使用 Min Duration 查找慢链路，例如 `500ms`。
5. 使用 Tags 查找异常链路，例如：

```text
error=true
```

6. 打开 Trace 详情，查看每个 span 的耗时、标签、异常和调用层级。

## 慢链路分析

建议按这个顺序看：

1. 根 span 总耗时是否异常。
2. 哪个子 span 占用时间最长。
3. 是否集中在 MySQL、Redis、GRPC、MQ 某个组件。
4. 慢 span 是否带有 `slow=true`、`timeout=true` 或 `error=true`。
5. 复制 TraceID 到 Loki 查询完整日志。

## 异常链路排查

异常请求会在 span 中记录：

- `error=true`
- `error.kind`
- `error.message`
- `error.stack`

同时 Loki 日志会记录相同 TraceID。排查流程：

1. 在 Jaeger 找到异常 trace。
2. 复制 TraceID。
3. 在 Grafana Loki 中查询：

```logql
{service="netfly-demo", env="dev"} | json | extra_trace_id="TRACE_ID"
```

TraceID 是高基数字段，保留在日志 JSON 中，不作为 Loki label。

## Jaeger 与 Loki 双向联动

Grafana 数据源中已配置：

- Loki `derivedFields`：从日志中的 `trace_id` 提取 TraceID，并跳转 Jaeger。
- Jaeger `tracesToLogsV2`：从 Jaeger trace 详情跳转到 Loki 日志查询。

配置文件：

```text
docker/grafana/provisioning/datasources/datasources.yml
```

联动效果：

- Loki 日志行 -> Jaeger 链路详情。
- Jaeger 链路详情 -> 同 TraceID 的 Loki 日志。

这套联动可以完整还原一次请求的链路、日志、耗时和异常上下文。

## API 验证

查询服务列表：

```bash
curl http://localhost:16686/api/services
```

查询某个服务的 traces：

```bash
curl 'http://localhost:16686/api/traces?service=netfly-demo&limit=5'
```

按 TraceID 查询：

```bash
curl http://localhost:16686/api/traces/TRACE_ID
```

如果 API 有数据但页面没有，通常是页面筛选条件、时间范围或服务名选择不正确。
