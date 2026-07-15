# Netfly Hyperf Observability 上会演讲稿

适用场景：项目汇报 + 技术评审  
建议时长：8 到 10 分钟  
主线：先讲为什么做，再讲做了什么，最后讲怎么落地和后续规划。

## 开场

各位好，今天我汇报的是 Netfly Hyperf Observability 这个可观测性组件。

这个项目的目标，是为 Hyperf/PHP 微服务提供一套统一的可观测能力，覆盖链路追踪、结构化日志和指标监控三部分。简单来说，就是希望业务服务接入后，遇到接口慢、组件异常、数据库慢查询、Redis 或 MQ 问题时，可以快速从 Grafana、Jaeger 和 Loki 里定位到问题链路，而不是只靠零散日志和人工排查。

当前项目已经提供了 Composer 组件源码、本地 Docker 演示环境、Grafana 拆分看板，以及完整的接入、配置、验收和生产建议文档。

## 一、为什么要做

我们现在做微服务排障时，常见问题有几个。

第一，日志、链路、指标是分散的。接口报错时，我们可能能看到一条日志，但很难知道这次请求调用了哪些组件，MySQL、Redis、GRPC、MQ 哪一步慢了，哪一步失败了。

第二，排查依赖经验。比如一个接口慢了，通常要先看日志，再猜 SQL，再看服务间调用，再排队列或缓存。这个过程比较依赖人对业务和代码的熟悉程度。

第三，多项目、多环境下数据容易混在一起。不同服务、不同环境如果没有统一标签，Grafana 查询和日志检索都会变得比较乱。

所以这个组件想解决的问题，是把一次请求中的链路、日志和指标串起来，并且统一带上 `service`、`project`、`env` 这些维度，让排查路径更稳定、更标准。

## 二、项目做了什么

目前项目主要提供三类能力。

第一类是 Jaeger 链路追踪。

组件会生成 TraceID 和 SpanID，通过父子 span 串联一次请求里的 HTTP、GRPC、MySQL、Redis、MQ 和业务自定义 span。这样我们可以在 Jaeger 里看到完整调用树，包括每个环节的耗时、状态和错误信息。

第二类是 Loki 结构化日志。

日志以 JSON 格式输出，里面会自动携带服务名、项目、环境、TraceID、SpanID、组件类型、耗时、错误堆栈等字段。这样日志不再只是文本，而是可以被 Loki 和 Grafana 按字段检索。

第三类是 Prometheus 指标。

组件暴露 `/metrics` 端点，提供 HTTP 请求数、错误数、耗时分布，以及 MySQL、Redis、GRPC、MQ 等组件的指标。Grafana 看板可以直接展示 QPS、错误率、P99、慢 SQL、Redis 命中情况、MQ 发送和失败情况等。

除了这三类数据能力，组件还支持两种接入方式。

一种是 AOP 自动埋点，基于 Hyperf AOP 自动拦截 Controller、GRPC、MySQL、Redis、MQ 等调用，尽量降低业务改造成本。

另一种是手动业务埋点，通过 `TraceHelper`、`MetricHelper`、`LogHelper` 让业务在关键流程里补充自己的 span、指标和日志。

## 三、整体架构和数据流

从架构上看，这套方案可以分成应用侧采集、数据存储和 Grafana 展示三层。

应用侧是 Hyperf 服务。请求进入后，`TraceMiddleware` 会创建根 span，后续 AOP 或手动埋点继续创建子 span。业务运行过程中，同时产生结构化日志和 Prometheus 指标。

链路数据通过 Zipkin v2 协议上报到 Jaeger。

日志写入本地 `runtime/logs/observability.log`，再由 Promtail 采集并推送到 Loki。

指标由 Prometheus 定时抓取 `/metrics`。

最后 Grafana 统一接入 Prometheus、Loki 和 Jaeger 三个数据源，并提供 Overview、HTTP、GRPC、MySQL、Redis、MQ、Logs and Trace 等拆分看板。

这套数据流的好处是，三个系统各司其职：Prometheus 负责趋势和指标，Loki 负责日志检索，Jaeger 负责单次请求的调用链分析。Grafana 作为统一入口，把它们组织到一套排查路径里。

## 四、Grafana 看板和排查路径

我们在 Grafana 里没有把所有内容堆到一个大看板，而是拆成多个组件看板。

Overview 看整体请求量、错误量和系统概览。

HTTP 看接口 QPS、状态码、错误率和耗时。

MySQL 看 SQL 调用、慢 SQL 和耗时分布。

Redis 看命令调用、命中情况和错误。

GRPC 和 MQ 分别看服务间调用和消息链路。

Logs and Trace 看板用于查结构化日志、错误日志，以及通过 TraceID 跳转 Jaeger。

实际排查时，一般路径是这样的：

先在 Overview 或 HTTP 看板发现错误率或耗时异常。然后进入对应组件看板，比如 MySQL 或 Redis，定位是哪个组件异常。接着打开 Logs and Trace，用服务、环境、组件、错误级别或 TraceID 过滤日志。最后点击日志中的 TraceID 跳到 Jaeger，看这次请求完整调用链和具体异常 span。

这样排查路径从“凭经验猜”变成了“指标发现问题，日志提供上下文，链路定位根因”。

## 五、这次实现里的几个关键设计

这里重点说明几个设计取舍。

第一，统一标签。

链路、日志和指标都会带 `service`、`project`、`env`。这样多项目、多环境的数据可以隔离，也方便 Grafana 变量统一筛选。

第二，避免高基数字段进入 label。

像用户 ID、订单 ID、TraceID 这类字段，每次请求都可能不同。如果放进 Prometheus label 或 Loki label，会导致时序或 stream 数量暴涨。项目里 TraceID 保留在日志 JSON 字段中，通过 `| json | extra_trace_id="TRACE_ID"` 查询，而不是作为 Loki label。

第三，Promtail 使用日志自身时间戳。

我们让 Promtail 使用日志里的 `datetime` 作为 Loki timestamp。这样 Promtail 重启或补推历史日志时，不会把旧日志集中写到当前时间窗口，避免 Grafana 上出现异常尖峰。

第四，排除 `/metrics` 等噪声路由。

Prometheus 会持续抓取 `/metrics`，如果这些日志进入主日志统计，会淹没真实业务日志。所以文档和看板里都建议把 `/metrics`、`/health`、`/favicon.ico` 加入黑名单，日志看板也会排除 `/metrics`。

## 六、本地演示环境

项目提供了完整 Docker 演示环境。

执行 `docker compose up -d --build` 后，会启动 Hyperf Demo、Grafana、Prometheus、Loki、Promtail 和 Jaeger。

Demo API 在 `9501`，Grafana 在 `3000`，Jaeger 在 `16686`，Prometheus 在 `9090`，Loki 在 `3100`。

为了方便演示，还提供了 `demo-loadgen` 持续造数容器。它会循环请求 `/`、`/order`、`/simulate`、`/grpc-demo`、`/error`，模拟正常链路、慢 SQL、GRPC 调用、MQ、异常请求等场景。

现场演示时，可以从 Grafana 看板进入，先看整体指标，再进入某个组件看板，最后通过 Logs and Trace 跳到 Jaeger 链路详情。

## 七、生产落地建议

生产环境需要重点关注性能、成本和安全。

Trace 不建议全量采样。高 QPS 服务可以把 `OBS_TRACE_SAMPLE_RATE` 设置在 `0.01` 到 `0.1` 之间，开发和测试环境可以适当提高。

日志方面，生产环境建议关闭完整响应体采集，限制 payload 大小，并开启敏感字段脱敏。比如 token、authorization、password、mobile、email 等字段都应该脱敏。

指标方面，重点控制 label 基数，不要把用户 ID、订单 ID、TraceID 这类高基数字段放进 Prometheus label。

Grafana、Jaeger、Prometheus、Loki 不建议直接暴露公网，应该接入公司统一认证或网关。

上线前的验收可以按文档里的 checklist 走，包括 `/metrics` 是否可访问、Jaeger 是否能查到服务、Loki 是否能查到结构化日志、TraceID 是否能在日志和链路之间互相跳转。

## 八、当前交付内容

当前项目已经交付了几部分内容。

第一是 Composer 组件源码，核心在 `src/` 目录。

第二是默认配置文件 `config/observability.php`。

第三是 Docker 本地演示环境，包括 `docker-compose.yml`、Grafana、Prometheus、Loki、Promtail、Jaeger 配置。

第四是 Hyperf Demo 项目，用于模拟 HTTP、MySQL、Redis、GRPC、MQ 和异常场景。

第五是 Grafana 拆分看板，覆盖 Overview、HTTP、GRPC、MySQL、Redis、MQ、Logs and Trace。

第六是中文文档，包括接入说明、配置说明、指标字典、Jaeger 指南、Grafana/Loki 指南、Docker 演示、生产建议和验收清单。

## 九、后续计划

后续可以从三个方向继续完善。

第一，增强更多组件的自动埋点，比如更多数据库客户端、缓存客户端或异步任务场景。

第二，补充生产级部署模板，比如独立 Loki、Prometheus、Jaeger 的集群化配置和 retention 策略。

第三，完善告警规则，把 HTTP 5xx、P99、慢 SQL、Redis 错误、MQ 堆积等指标沉淀成可复用的 Prometheus alert rules。

## 结尾

总结一下，Netfly Hyperf Observability 的核心价值，是为 Hyperf 服务提供一套低侵入、可演示、可落地的统一可观测方案。

它把 Trace、Log、Metric 三类数据打通，让我们可以从 Grafana 发现问题，从 Loki 查看上下文，从 Jaeger 定位具体调用链。这样后续业务服务接入后，排障链路会更清晰，定位效率也会更稳定。

以上就是本次汇报，谢谢大家。

