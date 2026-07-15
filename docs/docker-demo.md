# Docker 本地演示环境

本项目提供完整的一键演示环境：

- Hyperf Demo 应用。
- Jaeger。
- Prometheus。
- Grafana。
- Loki。
- Promtail。
- 持续造数容器 `demo-loadgen`。

## 环境要求

- Docker Desktop 或 Docker Engine。
- Docker Compose v2。
- 本地端口未被占用：`9501`、`3000`、`16686`、`9090`、`3100`、`9411`。

## 一键启动

```bash
docker compose up -d --build
```

启动后查看服务状态：

```bash
docker compose ps
```

预期服务：

| 服务 | 说明 |
| --- | --- |
| `demo` | Hyperf Demo 应用。 |
| `jaeger` | Jaeger all-in-one，接收 Zipkin v2 span。 |
| `prometheus` | 抓取 Demo `/metrics`。 |
| `loki` | 存储结构化日志。 |
| `promtail` | 采集 Demo 日志并推送 Loki。 |
| `grafana` | 展示指标、日志和链路联动。 |

## 持续造数据

后台持续造数：

```bash
docker compose --profile demo-data up -d demo-loadgen
```

查看造数日志：

```bash
docker compose logs -f demo-loadgen
```

停止持续造数：

```bash
docker compose stop demo-loadgen
```

造数容器会循环请求：

- `/`
- `/order`
- `/simulate`
- `/grpc-demo`
- `/error`

其中 `/simulate` 会随机产生正常请求、慢请求、异常请求、MQ 重试等场景。

也可以在 Windows PowerShell 中执行一次性造数脚本：

```powershell
.\demo\scripts\generate-demo-data.ps1 -Count 120
```

## 服务地址

| 服务 | 地址 | 说明 |
| --- | --- | --- |
| Demo API | <http://localhost:9501> | Hyperf Demo。 |
| Grafana | <http://localhost:3000> | 指标、日志、链路联动看板。 |
| Jaeger | <http://localhost:16686> | Trace 查询。 |
| Prometheus | <http://localhost:9090> | PromQL 查询。 |
| Loki | <http://localhost:3100> | Loki API。 |

Grafana 默认账号密码：`admin` / `admin`。Demo 环境也启用了匿名 Admin。

## Demo 路由

| 路由 | 说明 |
| --- | --- |
| `/` | 基础响应，返回当前 TraceID。 |
| `/order` | 正常下单链路，包含 Redis、MySQL、GRPC、MQ、业务 span。 |
| `/simulate` | 随机模拟正常、慢 SQL、超时、库存不足、支付失败、MQ 重试。 |
| `/grpc-demo` | 模拟 GRPC 调用。 |
| `/error` | 触发异常链路和错误日志。 |
| `/metrics` | Prometheus 指标暴露端点。 |

手动请求示例：

```bash
curl http://localhost:9501/order
curl http://localhost:9501/simulate
curl http://localhost:9501/error
curl http://localhost:9501/metrics
```

## 数据流说明

1. Demo 接收 HTTP 请求。
2. `TraceMiddleware` 创建根 span，并生成 TraceID。
3. Demo 内部模拟 Redis、MySQL、GRPC、MQ 调用。
4. span 通过 `OBS_JAEGER_ENDPOINT` 上报 Jaeger。
5. JSON 日志写入 `runtime/logs/observability.log`。
6. Promtail 采集日志并推送 Loki。
7. Prometheus 抓取 `/metrics`。
8. Grafana 展示指标、日志，并支持 Jaeger/Loki 联动。

## 验证指标

访问 Demo 指标端点：

```bash
curl http://localhost:9501/metrics
```

通过 Prometheus API 查询：

```bash
curl 'http://localhost:9090/api/v1/query?query=hyperf_http_requests_total'
curl 'http://localhost:9090/api/v1/query?query=hyperf_mysql_queries_total'
curl 'http://localhost:9090/api/v1/query?query=hyperf_redis_operations_total'
```

预期返回 `status: success`，并且 `data.result` 不为空。

## 验证日志

通过 Loki API 查询：

```bash
curl --get 'http://localhost:3100/loki/api/v1/query_range' \
  --data-urlencode 'query={service="netfly-demo", env="dev"}' \
  --data-urlencode 'limit=5'
```

按 TraceID 查询：

```bash
curl --get 'http://localhost:3100/loki/api/v1/query_range' \
  --data-urlencode 'query={service="netfly-demo", env="dev"} | json | extra_trace_id="TRACE_ID"' \
  --data-urlencode 'limit=20'
```

## 验证 Jaeger

查询服务列表：

```bash
curl http://localhost:16686/api/services
```

查询 Demo traces：

```bash
curl 'http://localhost:16686/api/traces?service=netfly-demo&limit=5'
```

Jaeger 页面中选择：

- Service：`netfly-demo`
- Operation：`GET /order` 或 `GET /simulate`
- Lookback：最近 1 小时

## 验证 Grafana 跳转 Jaeger

1. 打开 <http://localhost:3000>。
2. 进入 `Hyperf Observability - Logs and Trace` 看板。
3. 确认变量 `service=netfly-demo`、`env=dev`。
4. 展开一条日志，找到 `trace_id` 字段。
5. 点击 `trace_id` 派生链接，跳转到 Jaeger。
6. 在 Jaeger Trace 详情中确认 spans 和日志 TraceID 一致。

## 常见问题

### 端口冲突

如果端口被占用，修改 `docker-compose.yml` 中对应端口映射。例如：

```yaml
ports:
  - "3001:3000"
```

### Grafana 看板为空

检查：

```bash
docker compose ps
docker compose logs --tail=50 demo
docker compose logs --tail=50 prometheus
```

确认已经请求过 Demo 接口，并且 Prometheus 能访问 `demo:9501/metrics`。

### Loki 没有日志

检查：

```bash
docker compose logs --tail=50 promtail
docker compose logs --tail=50 loki
```

确认 Demo 日志 volume 已挂载到 Promtail：

```text
demo-logs:/var/log/hyperf:ro
```

### Jaeger 没有链路

检查：

```bash
docker compose logs --tail=50 jaeger
docker compose logs --tail=50 demo
```

确认环境变量：

```env
OBS_TRACE_ENABLED=true
OBS_TRACE_SAMPLE_RATE=1
OBS_JAEGER_ENDPOINT=http://jaeger:9411/api/v2/spans
```

## 停止与清理

停止所有服务：

```bash
docker compose down
```

清理日志 volume：

```bash
docker volume rm netfly-observability_demo-logs
```

如果需要重新构建：

```bash
docker compose down
docker compose up -d --build
docker compose --profile demo-data up -d demo-loadgen
```
