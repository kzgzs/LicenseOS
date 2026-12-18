<!--
  版权所有 (c) 2026 XTZDDJ · 微信 XTZDDJ · QQ 248197309/68822685 · admin@djkz.top
  商业授权条件：保留本署名。移除/篡改署名即授权终止并构成侵权。
-->
# LicenseOS — 项目架构与服务器配置文档

> **版本**: V7 (终局) | **最后更新**: 2026-06  
> **定位**: 自进化数字经济生命体平台 (Self-Evolving Digital Marketplace Organism)

---

## 一、项目定位与目标

LicenseOS 是一个面向 **开发者/数字产品创作者** 的全生命周期 SaaS 市场平台，核心能力覆盖：

| 能力层            | 描述                               |
| -------------- | -------------------------------- |
| **License 管理** | 许可证生成、激活、域名绑定、过期检查               |
| **数字市场**       | 产品展示、分类、搜索、评价、购买、退款              |
| **开发者生态**      | 入驻申请、API Key、收入分成、提现             |
| **全球企业级**      | 多区域/多币种/KYC/税务/白标/GDPR           |
| **AI 智能平台**    | AI 生成插件、智能定价、SEO 内容、A/B 测试、AI 客服 |
| **自治生态系统**     | 治理规则引擎、AI Agent 编排、进化循环、价值分配     |
| **数字生命体**      | 感知层→决策层→生长层→变异层，自进化经济模型          |

---

## 二、版本演进路线

```
V1  ─ 核心 License 管理 + 基础市场
V2  ─ 商业版：Stripe/微信/支付宝支付、Webhook、SDK
V3  ─ 市场扩展：分类/搜索/评价/优惠券/订阅/退款
V3.1 ─ 生产加固：平台事件、失败重试、佣金追踪
V3.3 ─ 增长引擎：广告系统、企业账户、数据分析
V3.4 ─ 商业扩展：开发者等级、API 配额、CDN、产品翻译
V4  ─ 全球企业：多区域/多币种/KYC/税务/白标/GDPR/多币种账本
V5  ─ AI 平台：AI 生成插件/智能定价/SEO 内容/A-B 测试/AI 客服
V6  ─ 自治生态：治理规则/AI Agent/进化引擎/价值分配/生态克隆
V7  ─ 数字生命体：感知层/决策引擎/生长系统/变异引擎/DNA 遗传
```

---

## 三、技术栈

| 层级          | 技术选型                                          |
| ----------- | --------------------------------------------- |
| **框架**      | Laravel 11 (PHP 8.2+)                         |
| **后台面板**    | Filament v3.2 (自动发现 Resources/Pages/Widgets)  |
| **数据库**     | MySQL 8.0 (utf8mb4, InnoDB)                   |
| **缓存/队列**   | Redis 7 (队列 + 缓存 + 会话)                        |
| **搜索引擎**    | Meilisearch v1.6 (可选，降级到 DB LIKE)             |
| **Web 服务器** | Nginx 1.25 (反向代理 + 静态缓存 + 限流)                 |
| **容器化**     | Docker Compose (多阶段构建)                        |
| **支付**      | Stripe (主) / WeChat Pay / Alipay (网关接口模式)     |
| **认证**      | Laravel Sanctum (API Token)                   |
| **AI**      | OpenAI GPT-4 / GPT-3.5-turbo (通过 Services 封装) |
| **SSL**     | Let's Encrypt (certbot 自动续签)                  |

---

## 四、系统架构图

```
                        ┌─────────────────────────────┐
                        │       Nginx (80/443)        │
                        │  限流 · SSL · 静态缓存 · 路由 │
                        └──────────┬──────────────────┘
                                   │
                   ┌───────────────┼───────────────┐
                   ▼               ▼               ▼
           ┌──────────────┐ ┌───────────┐ ┌──────────────┐
           │  PHP-FPM App │ │  Queue Wkr│ │  Scheduler   │
           │  (Port 9000) │ │ (Supervisord)│ │  (Cron 1min)│
           └──────┬───────┘ └─────┬─────┘ └──────┬───────┘
                  │               │               │
          ┌───────┴───────────────┴───────────────┘
          ▼               ▼               ▼
   ┌────────────┐  ┌────────────┐  ┌──────────────┐
   │  MySQL 8   │  │   Redis 7  │  │ Meilisearch  │
   │ (Port 3306)│  │ (Port 6379)│  │ (Port 7700)  │
   └────────────┘  └────────────┘  └──────────────┘
```

---

## 五、Docker 容器编排

### 5.1 服务清单

| 容器                    | 镜像                      | 端口        | 职责                           |
| --------------------- | ----------------------- | --------- | ---------------------------- |
| `licenseos_app`       | 自建 PHP 8.3-FPM          | 9000 (内部) | 主应用 (PHP-FPM)                |
| `licenseos_queue`     | 同 app (queue stage)     | -         | Supervisor 管理队列 Worker       |
| `licenseos_scheduler` | 同 app (scheduler stage) | -         | Cron 每分钟触发 Laravel Scheduler |
| `licenseos_nginx`     | nginx:1.25-alpine       | 80, 443   | 反向代理、SSL、限流、静态缓存             |
| `licenseos_db`        | mysql:8.0               | 3306 (本地) | 持久化存储                        |
| `licenseos_redis`     | redis:7-alpine          | 6379 (本地) | 缓存 + 队列 + 会话                 |
| `licenseos_search`    | meilisearch:v1.6        | 7700 (本地) | 全文搜索引擎                       |

### 5.2 数据卷

| Volume         | 用途                         |
| -------------- | -------------------------- |
| `db_data`      | MySQL 数据持久化                |
| `redis_data`   | Redis AOF 持久化              |
| `search_data`  | Meilisearch 索引数据           |
| `storage_data` | Laravel storage/app (上传文件) |
| `log_data`     | PHP 日志                     |

### 5.3 网络

- 单一 bridge 网络：`licenseos_net`
- 容器间通过服务名通信（`db`, `redis`, `meilisearch`, `app`）
- 仅 Nginx 暴露 80/443 到公网
- MySQL/Redis/Meilisearch 仅绑定 127.0.0.1

---

## 六、服务器配置详解

### 6.1 PHP 配置 (`docker/php/php.ini`)

```ini
memory_limit = 256M
max_execution_time = 60
upload_max_filesize = 64M
post_max_size = 64M
max_input_vars = 5000

; OPcache (生产环境优化)
opcache.enable = 1
opcache.memory_consumption = 128
opcache.max_accelerated_files = 10000
opcache.validate_timestamps = 0    ; 生产环境禁用时间戳检查

; 安全 Session
session.cookie_secure = On
session.cookie_httponly = On
session.cookie_samesite = "Lax"
```

### 6.2 PHP-FPM 配置 (`docker/php/php-fpm.conf`)

```ini
pm = dynamic
pm.max_children = 50
pm.start_servers = 5
pm.min_spare_servers = 3
pm.max_spare_servers = 10
pm.max_requests = 500
slowlog = /var/log/php/slow.log
request_slowlog_timeout = 10s
```

### 6.3 Nginx 配置 (`docker/nginx/default.conf`)

| 功能             | 配置                                                                         |
| -------------- | -------------------------------------------------------------------------- |
| **API 限流**     | `60r/m`，burst=20，nodelay                                                   |
| **Webhook 限流** | `10r/m`，burst=5，nodelay                                                    |
| **静态资源缓存**     | 30 天，`Cache-Control: public, immutable`                                    |
| **上传大小**       | `client_max_body_size 64M`                                                 |
| **安全头**        | X-Frame-Options, X-Content-Type-Options, X-XSS-Protection, Referrer-Policy |
| **隐藏敏感路径**     | `.env`, `.git`, `storage/logs/` 全部 deny                                    |
| **健康检查**       | `/health` 端点，返回 200 OK                                                     |
| **SSL**        | TLSv1.2/1.3，HSTS，Let's Encrypt 自动续签                                        |

### 6.4 队列 Worker (`docker/supervisor/supervisord.conf`)

| Worker          | 队列            | 进程数 | 超时  | 内存   |
| --------------- | ------------- | --- | --- | ---- |
| `queue-default` | default       | 2   | 60s | 128M |
| `queue-high`    | high, default | 2   | 90s | 256M |

### 6.5 MySQL 配置

```
--innodb-buffer-pool-size=256M
--max-connections=200
--character-set-server=utf8mb4
--collation-server=utf8mb4_unicode_ci
```

### 6.6 Redis 配置

```
--appendonly yes           # AOF 持久化
--maxmemory 128mb          # 最大内存
--maxmemory-policy allkeys-lru  # LRU 淘汰策略
```

---

## 七、数据库架构

### 7.1 迁移文件 (21 个)

| 序号  | 迁移文件                                         | 版本   | 内容                              |
| --- | -------------------------------------------- | ---- | ------------------------------- |
| 1   | `000001_create_tenants_table`                | V1   | 开发者租户                           |
| 2   | `000002_create_users_table`                  | V1   | 用户表                             |
| 3   | `000003_create_products_table`               | V1   | 产品表                             |
| 4   | `000005_create_licenses_table`               | V1   | 许可证表                            |
| 5   | `000006_create_activations_table`            | V1   | 激活记录                            |
| 6   | `000011_create_orders_table`                 | V1   | 订单表                             |
| 7   | `000012_create_commissions_table`            | V1   | 佣金表                             |
| 8   | `000020_create_developer_applications_table` | V2   | 入驻申请                            |
| 9   | `000021_create_api_keys_table`               | V2   | API 密钥                          |
| 10  | `000022_create_payouts_table`                | V2   | 提现表                             |
| 11  | `000023_create_events_table`                 | V2   | 平台事件                            |
| 12  | `000024_create_update_packages_table`        | V2   | 版本包                             |
| 13  | `000025_add_v21_fields`                      | V2.1 | 支付网关扩展                          |
| 14  | `000030_add_v3_marketplace_fields`           | V3   | 市场扩展字段                          |
| 15  | `000031_add_v3_1_production_tables`          | V3.1 | 生产表（优惠券/订阅/退款/产品浏览）             |
| 16  | `000032_add_v3_3_growth_tables`              | V3.3 | 增长表（广告/企业账户/收入记录/开发者等级）         |
| 17  | `000033_add_v3_4_commercial_tables`          | V3.4 | 商业扩展（API配额/CDN/产品翻译/白标）         |
| 18  | `000034_add_v4_global_enterprise_tables`     | V4   | 全球企业（区域/税务/KYC/GDPR/多币种账本）      |
| 19  | `000035_add_v5_ai_platform_tables`           | V5   | AI平台（任务/产品/内容/定价/AB测试/客服）       |
| 20  | `000036_add_v6_autonomous_ecosystem_tables`  | V6   | 自治生态（治理/Agent/进化/价值分配/克隆）       |
| 21  | `000037_add_v7_lifeform_tables`              | V7   | 数字生命体（信号流/决策/DNA/变异/生命周期/有机体状态） |

### 7.2 核心数据模型 (61 个 Model)

```
├── 基础业务 (V1-V2)
│   ├── Tenant         # 开发者租户
│   ├── User           # 用户 (admin/developer/customer)
│   ├── Product        # 数字产品 (wp_plugin/theme/saas/api)
│   ├── License        # 许可证
│   ├── Activation     # 域名激活
│   ├── Order          # 订单
│   ├── Commission     # 佣金
│   ├── ApiKey         # API密钥
│   ├── Payout         # 提现
│   ├── PlatformEvent  # 平台事件
│   └── UpdatePackage  # 版本更新包
│
├── 市场扩展 (V3-V3.4)
│   ├── Category       # 分类
│   ├── Review         # 评价
│   ├── Subscription   # 订阅
│   ├── Refund         # 退款
│   ├── Coupon         # 优惠券
│   ├── ProductView    # 产品浏览
│   ├── Ad             # 广告
│   ├── EnterpriseAccount  # 企业账户
│   ├── EnterpriseSeat     # 企业席位
│   ├── RevenueRecord  # 收入记录
│   ├── PlatformTier   # 开发者/用户等级
│   ├── ApiAccessTier  # API 访问层级
│   ├── ApiUsageLog    # API 使用日志
│   ├── CdnNode        # CDN 节点
│   ├── ProductTranslation # 产品翻译
│   └── WhiteLabel     # 白标定制
│
├── 全球企业级 (V4)
│   ├── Region         # 区域
│   ├── TaxRule        # 税务规则
│   ├── ExchangeRate   # 汇率
│   ├── KycVerification # KYC 认证
│   ├── Invoice        # 发票
│   ├── LedgerEntry    # 多币种账本
│   ├── PrivacyConsent # GDPR 隐私同意
│   └── DataRequest    # GDPR 数据请求
│
├── AI 智能平台 (V5)
│   ├── AiTask         # AI 任务
│   ├── AiProduct      # AI 生成产品
│   ├── AiContent      # AI 生成内容
│   ├── AiPricingLog   # AI 定价日志
│   ├── AiAbTest       # AI A/B 测试
│   ├── AiRecommendation # AI 推荐
│   ├── AiSupportSession # AI 客服会话
│   ├── AiSupportMessage # AI 客服消息
│   ├── AiMarketInsight  # AI 市场洞察
│   └── AiAutomationRule # AI 自动化规则
│
├── 自治生态系统 (V6)
│   ├── GovernanceRule  # 治理规则
│   ├── AiAgent         # AI Agent
│   ├── AgentAction     # Agent 动作
│   ├── ValueDistribution # 价值分配
│   ├── EvolutionCycle  # 进化周期
│   ├── EcosystemClone  # 生态克隆
│   ├── EcosystemMetric # 生态指标
│   └── EcosystemEvent  # 生态事件
│
└── 数字生命体 (V7)
    ├── SignalStream    # 环境感知信号流
    ├── Decision        # 神经决策
    ├── DnaProfile      # DNA 遗传档案
    ├── Mutation        # 变异实验
    ├── LifeCycleEvent  # 生命周期事件
    └── OrganismState   # 有机体状态快照
```

---

## 八、API 路由架构

### 8.1 公开 API (无需认证)

| 前缀                        | 端点数 | 功能                           |
| ------------------------- | --- | ---------------------------- |
| `/api/v2/webhook/*`       | 4   | Stripe/微信/支付宝 Webhook + 模拟支付 |
| `/api/v2/checkout/create` | 1   | 结账会话创建                       |
| `/api/v3/categories`      | 1   | 分类列表                         |
| `/api/v3/products`        | 2   | 产品列表 + 精选产品                  |
| `/api/v3/products/{slug}` | 2   | 产品详情 + 评价                    |
| `/api/v3/search`          | 1   | 全文搜索                         |
| `/api/v3/coupons/*`       | 2   | 优惠券验证/可用列表                   |
| `/api/v3/ads/*`           | 3   | 广告展示/点击/展示追踪                 |
| `/api/v3/enterprise/*`    | 2   | 企业计划公开信息                     |
| `/api/v3/public/*`        | 4   | 公开统计/热门/新品/分类                |

### 8.2 认证 API (Sanctum Token)

| 前缀                      | 端点数 | 功能                               |
| ----------------------- | --- | -------------------------------- |
| `/api/v2/license/*`     | 2   | 许可证激活/检查                         |
| `/api/v2/update/check`  | 1   | 版本更新检查                           |
| `/api/v3/purchase`      | 2   | 购买/购买历史                          |
| `/api/v3/refunds`       | 1   | 退款申请                             |
| `/api/v3/reviews`       | 2   | 评价提交/我的评价                        |
| `/api/v3/subscriptions` | 3   | 订阅管理                             |
| `/api/v4/tax/*`         | 2   | 税费计算                             |
| `/api/v4/regions/*`     | 3   | 区域管理                             |
| `/api/v4/kyc/*`         | 2   | KYC 提交/状态                        |
| `/api/v4/gdpr/*`        | 2   | GDPR 导出/删除                       |
| `/api/v4/ledger/*`      | 2   | 多币种账本                            |
| `/api/v4/white-label/*` | 4   | 白标管理                             |
| `/api/v5/ai/*`          | 18  | AI 全功能 (生成/定价/SEO/AB测试/推荐/市场/客服) |
| `/api/v6/ecosystem/*`   | 16  | 生态全功能 (治理/Agent/进化/价值/事件)        |
| `/api/v7/organism/*`    | 17  | 生命体全功能 (感知/决策/生长/DNA/变异/完整周期)    |

### 8.3 API 中间件

| 中间件                              | 功能                |
| -------------------------------- | ----------------- |
| `api.key` (ValidateApiKey)       | API Key 验证 + 配额检查 |
| `auth:sanctum`                   | Sanctum Token 认证  |
| `role` (CheckRole)               | 角色权限检查            |
| `api.quota` (ApiQuotaMiddleware) | API 调用配额限制        |
| `resolve.tenant` (ResolveTenant) | 租户自动解析            |

---

## 九、服务层架构

### 9.1 核心业务服务 (14个)

| 服务                      | 职责                             |
| ----------------------- | ------------------------------ |
| `LicenseService`        | 许可证生成/验证/激活/过期检查               |
| `PaymentService`        | 支付编排 (路由到具体网关)                 |
| `StripeService`         | Stripe 支付集成                    |
| `PaymentGatewayService` | 支付网关工厂 (Stripe/Adyen/Razorpay) |
| `CommissionService`     | 佣金计算                           |
| `PayoutService`         | 提现处理                           |
| `RefundService`         | 退款处理                           |
| `CouponService`         | 优惠券验证/折扣计算                     |
| `AnalyticsService`      | 销售数据分析                         |
| `RecommendationService` | 产品推荐                           |
| `SeoService`            | SEO 优化 (Meta/Sitemap/Schema)   |
| `UpdateService`         | 版本检查/更新分发                      |
| `EventService`          | 平台事件记录                         |
| `ApiQuotaService`       | API 配额管理                       |

### 9.2 企业级服务 (7个)

| 服务                  | 职责                        |
| ------------------- | ------------------------- |
| `RegionService`     | 多区域解析/路由                  |
| `TaxService`        | 多税种计算 (VAT/GST/Sales Tax) |
| `LedgerService`     | 多币种复式记账                   |
| `KycService`        | KYC 身份认证                  |
| `GdprService`       | GDPR 数据导出/删除              |
| `WhiteLabelService` | 白标定制管理                    |
| `EnterpriseService` | 企业账户/席位管理                 |

### 9.3 AI 智能服务 (5个)

| 服务                        | 职责                              |
| ------------------------- | ------------------------------- |
| `AI\AIBrainService`       | AI 核心 (OpenAI 封装，Token/Cost 追踪) |
| `AI\PluginFactoryService` | AI 插件生成工厂                       |
| `AI\PricingAIService`     | 智能定价优化                          |
| `AI\GrowthAIService`      | 增长引擎 (SEO/AB测试/推荐)              |
| `AI\SupportAIService`     | AI 智能客服                         |
| `AI\MarketAIService`      | 市场情报分析                          |

### 9.4 V6 自治生态服务 (5个)

| 服务                            | 职责                          |
| ----------------------------- | --------------------------- |
| `Ecosystem\GovernanceEngine`  | 自治规则引擎 (条件评估→自动执行)          |
| `Ecosystem\AgentOrchestrator` | AI Agent 编排 (5种类型Agent自动调度) |
| `Ecosystem\ValueEngine`       | 动态价值分配 (开发者/平台/Agent/推荐)    |
| `Ecosystem\EvolutionEngine`   | 进化循环 (适应度→复制→淘汰)            |
| `Ecosystem\EcosystemHealth`   | 生态健康仪表盘                     |

### 9.5 V7 数字生命体服务 (4个)

| 服务                        | 职责                           |
| ------------------------- | ---------------------------- |
| `LifeForm\SenseLayer`     | 感知层 — 实时采集 5 类信号源            |
| `LifeForm\DecisionEngine` | 决策引擎 — 6 种决策类型，优先级+人工审批      |
| `LifeForm\GrowthOrgan`    | 生长系统 — 自动创建产品/DNA 复制/市场扩展    |
| `LifeForm\MutationEngine` | 变异引擎 — 14天A/B测试，自动判定成功/中性/失败 |

---

## 十、Filament 后台管理面板

**路径**: `/admin`  
**框架**: Filament v3.2  
**认证**: Laravel Auth (super_admin)  
**资源自动发现**: `app/Filament/Resources/`

### 10.1 资源清单 (34 个 Resource)

| 分组     | 资源                           | 说明                         |
| ------ | ---------------------------- | -------------------------- |
| **核心** | TenantResource               | 租户管理                       |
|        | ProductResource              | 产品管理 (CRUD)                |
|        | OrderResource                | 订单管理                       |
|        | LicenseResource              | 许可证管理 (CRUD)               |
|        | CommissionResource           | 佣金记录                       |
| **市场** | CategoryResource             | 分类管理 (CRUD)                |
|        | ReviewResource               | 评价审核                       |
|        | SubscriptionResource         | 订阅管理                       |
|        | RefundResource               | 退款管理                       |
| **商业** | AdResource                   | 广告管理 (CRUD)                |
|        | EnterpriseAccountResource    | 企业账户 (CRUD)                |
|        | DeveloperApplicationResource | 入驻审核                       |
|        | ApiKeyResource               | API Key 管理 (CRUD)          |
|        | PayoutResource               | 提现审核                       |
| **全球** | RegionResource               | 区域管理                       |
|        | TaxRuleResource              | 税务规则                       |
|        | KycVerificationResource      | KYC 审核                     |
|        | WhiteLabelResource           | 白标管理                       |
|        | LedgerEntryResource          | 多币种账本                      |
| **AI** | AiTaskResource               | AI 任务                      |
|        | AiProductResource            | AI 产品                      |
|        | AiContentResource            | AI 内容                      |
| **V6** | GovernanceRuleResource       | 治理规则                       |
|        | AiAgentResource              | AI Agent                   |
|        | EvolutionCycleResource       | 进化周期                       |
| **V7** | SignalStreamResource         | 信号流                        |
|        | DecisionResource             | 决策管理 (含 Approve/Reject 操作) |
|        | DnaProfileResource           | DNA 档案                     |
|        | MutationResource             | 变异实验                       |
|        | LifeCycleEventResource       | 生命周期事件                     |
| **运维** | FailedJobResource            | 失败任务                       |
|        | PlatformEventResource        | 平台事件                       |
|        | UpdatePackageResource        | 更新包管理 (CRUD)               |

---

## 十一、定时任务 (Scheduler)

| 命令                           | 频率         | 功能                  |
| ---------------------------- | ---------- | ------------------- |
| `platform:process-events`    | 每分钟        | 处理未处理的平台事件          |
| `license:expire-check`       | 每天         | 检查过期许可证             |
| `ads:expire`                 | 每天 00:05   | 过期广告下线              |
| `api:reset-quotas`           | 每月1号 00:00 | 重置 API 配额           |
| `enterprise:billing`         | 每月1号 01:00 | 企业月度计费              |
| `tiers:evaluate`             | 每周一 02:00  | 开发者等级评估             |
| `exchange:rates-update`      | 每6小时       | 汇率更新                |
| `white-label:billing`        | 每月1号 03:00 | 白标月度计费              |
| `gdpr:process-pending`       | 每天 04:00   | 处理 GDPR 请求          |
| `ai:optimize`                | 每天 05:00   | AI 优化 (定价+AB测试+SEO) |
| `ai:market-analysis --full`  | 每周一 06:00  | 完整市场分析              |
| `ecosystem:cycle --full`     | 每小时        | V6 完整生态循环           |
| `ecosystem:cycle --snapshot` | 每天 00:00   | V6 生态健康快照           |
| `lifeform:cycle --full`      | 每30分钟      | V7 完整生命周期           |
| `lifeform:cycle --snapshot`  | 每小时        | V7 有机体状态快照          |

---

## 十二、事件驱动架构

### 12.1 事件 → 监听器映射

| 事件                     | 监听器                                                                               | 触发场景                       |
| ---------------------- | --------------------------------------------------------------------------------- | -------------------------- |
| `OrderPaid`            | GenerateLicense, CalculateCommission, UpdateProductStats, RecordCommissionRevenue | 订单支付完成                     |
| `OrderRefunded`        | ReverseCommission                                                                 | 订单退款                       |
| `PayoutRequested`      | ProcessPayout                                                                     | 提现申请                       |
| `AdClicked`            | RecordAdRevenue                                                                   | 广告被点击                      |
| `EnterpriseSubscribed` | RecordEnterpriseRevenue                                                           | 企业订阅                       |
| `OrderProcessedV4`     | ProcessOrderV4                                                                    | V4订单处理 (税+发票+账本)           |
| `KycSubmitted`         | ProcessKycSubmission                                                              | KYC 提交 → 风险评估              |
| `GdprRequested`        | ProcessGdprRequest                                                                | GDPR 导出/删除                 |
| `WhiteLabelActivated`  | RecordWhiteLabelRevenue                                                           | 白标激活                       |
| `AiProductGenerated`   | ProcessAiProduct                                                                  | AI 产品生成 → 自动 SEO + 定价      |
| `EvolutionCompleted`   | ProcessEvolution                                                                  | V6 进化完成 → 自动 SEO + 描述 + AB |
| `SignalDetected`       | ProcessSignal                                                                     | V7 信号检测 → 记录 + 高优标记        |
| `DecisionExecuted`     | ProcessDecision                                                                   | V7 决策执行 → 记录生命周期           |

### 12.2 队列 Jobs

| Job                       | 队列      | 功能             |
| ------------------------- | ------- | -------------- |
| `ProcessOrderPaidJob`     | default | 异步处理订单支付后续流程   |
| `ProcessPayoutJob`        | high    | 异步处理提现到 Stripe |
| `ProcessPlatformEventJob` | default | 异步处理平台事件       |

---

## 十三、支付网关

采用 **策略模式** (Strategy Pattern)：

```
PaymentGatewayInterface
├── StripeGateway      # Stripe (全球信用卡)
├── AdyenGateway       # Adyen (欧洲企业级)
└── RazorpayGateway    # Razorpay (印度市场)
```

加上独立的：

- **WeChat Pay** — 微信支付 (中国区)
- **Alipay** — 支付宝 (中国区)

---

## 十四、部署流程

### 14.1 首次部署

```bash
# 1. 克隆代码
git clone <repo> && cd LicenseOS

# 2. 配置环境
cp .env.production .env
# 编辑 .env 填入真实密钥

# 3. 一键部署
bash docker/scripts/deploy.sh --first-time

# 4. 配置 SSL (可选)
bash docker/scripts/setup-ssl.sh your-domain.com admin@your-domain.com
```

### 14.2 后续更新

```bash
git pull
bash docker/scripts/deploy.sh
```

### 14.3 生产优化 (自动执行)

```bash
php artisan config:cache   # 配置缓存
php artisan route:cache    # 路由缓存
php artisan view:cache     # 视图缓存
php artisan event:cache    # 事件缓存
```

---

## 十五、V7 数字生命体核心流程

```
    ┌──────────────────────────────────────────────────────────────┐
    │                    完整生命周期 (每30分钟)                     │
    │                                                              │
    │  ┌─────────┐    ┌──────────┐    ┌─────────┐    ┌──────────┐ │
    │  │  感知    │───▶│  决策    │───▶│  生长   │───▶│  变异    │ │
    │  │ Sense   │    │ Think    │    │ Grow    │    │ Mutate   │ │
    │  └─────────┘    └──────────┘    └─────────┘    └──────────┘ │
    │       │              │               │              │       │
    │  5类信号源      6种决策类型     4种生长动作     14天AB测试   │
    │  · 用户行为     · 创建产品     · 生成新产品    · 价格变异   │
    │  · 收入变化     · 调整价格     · DNA复制       · 功能变异   │
    │  · 产品趋势     · 下架产品     · 进入新市场    · 受众变异   │
    │  · 市场缺口     · 进入市场     · 优化转化      · UI变异     │
    │  · 搜索趋势     · DNA复制                                    │
    │                 · 优化转化     ┌──────────────────────┐      │
    │                                │   DNA 遗传蓝图       │      │
    │                                │ · pricing_model      │      │
    │                                │ · feature_set        │      │
    │                                │ · target_audience    │      │
    │                                │ · growth_pattern     │      │
    │                                │ · seo_strategy       │      │
    │                                │ · ui_pattern         │      │
    │                                │                      │      │
    │                                │ fitness ≥ 70 → 优势  │      │
    │                                │ 成功变异 → 新DNA菌株  │      │
    │                                └──────────────────────┘      │
    │                                                              │
    │  ⚠️ 关键决策需人工审批 (human_approval_required)              │
    └──────────────────────────────────────────────────────────────┘
```

---

## 十六、环境配置变量

| 变量                      | 说明                | 默认值                     |
| ----------------------- | ----------------- | ----------------------- |
| `APP_NAME`              | 应用名称              | LicenseOS               |
| `APP_ENV`               | 环境                | production              |
| `APP_KEY`               | 加密密钥 (自动生成)       | -                       |
| `APP_URL`               | 应用 URL            | https://your-domain.com |
| `DB_HOST`               | 数据库主机             | db                      |
| `DB_DATABASE`           | 数据库名              | licenseos               |
| `DB_USERNAME`           | 数据库用户             | licenseos               |
| `DB_PASSWORD`           | 数据库密码             | -                       |
| `CACHE_DRIVER`          | 缓存驱动              | redis                   |
| `SESSION_DRIVER`        | 会话驱动              | redis                   |
| `QUEUE_CONNECTION`      | 队列驱动              | redis                   |
| `STRIPE_KEY`            | Stripe 公钥         | -                       |
| `STRIPE_SECRET`         | Stripe 私钥         | -                       |
| `STRIPE_WEBHOOK_SECRET` | Stripe Webhook 密钥 | -                       |
| `WECHAT_APP_ID`         | 微信 AppID          | -                       |
| `WECHAT_MCH_ID`         | 微信商户号             | -                       |
| `ALIPAY_APP_ID`         | 支付宝 AppID         | -                       |
| `PLATFORM_FEE_RATE`     | 平台佣金比例            | 10 (%)                  |
| `PAYOUT_MIN_AMOUNT`     | 最低提现金额            | 10                      |
| `PAYOUT_DELAY_DAYS`     | 提现延迟天数            | 7                       |
| `MEILISEARCH_HOST`      | Meilisearch 地址    | http://meilisearch:7700 |
| `MEILISEARCH_KEY`       | Meilisearch 主密钥   | -                       |
| `REDIS_HOST`            | Redis 主机          | redis                   |
| `MAIL_MAILER`           | 邮件驱动              | smtp                    |

---

## 十七、安全设计

| 层面     | 措施                                             |
| ------ | ---------------------------------------------- |
| **网络** | Nginx 限流 (API 60r/m, Webhook 10r/m)，敏感路径屏蔽     |
| **传输** | TLS 1.2/1.3，HSTS，HTTP→HTTPS 重定向                |
| **认证** | Sanctum Token (API)，Session Cookie (Web)       |
| **会话** | Secure + HttpOnly + SameSite=Lax + Strict Mode |
| **数据** | 数据库仅本地访问，Redis 仅本地访问                           |
| **合规** | GDPR 数据导出/删除，KYC 身份认证                          |
| **风控** | 人工审批关键决策 (V7)，AI Agent 自治边界                    |
| **审计** | 多币种账本 (不可变)，平台事件日志，生态事件日志                      |

---

## 十八、项目统计

| 指标              | 数量   |
| --------------- | ---- |
| **数据库迁移**       | 21 个 |
| **数据模型**        | 61 个 |
| **服务类**         | 44 个 |
| **API 控制器**     | 36 个 |
| **Filament 资源** | 34 个 |
| **事件**          | 13 个 |
| **监听器**         | 14 个 |
| **队列 Job**      | 3 个  |
| **定时任务**        | 15 个 |
| **Artisan 命令**  | 12 个 |
| **API 端点**      | ~80+ |
| **Docker 容器**   | 7 个  |

---

## 十九、推广联盟 v2 与高价值产品专业销售体系（2026-12-17）

### 19.1 推广联盟 v2（优化）

**分账规则（核心变更）**
- 平台基础服务费与推广佣金池分开计算；佣金池出自开发者份额，不叠加在平台收入之上。
- 佣金池比例 `affiliate_pool_rate`（默认 10%），两级分配 `affiliate_level1_share` / `affiliate_level2_share`（默认 70/30，合计必须 100，后台保存时校验）。
- 无上级时直接推广者获得佣金池 100%；自推自买不计佣；产品级开关 `products.affiliate_enabled` + 全局开关 `affiliate_enabled`。
- 订单创建时固化费率快照 `orders.affiliate_rate_snapshot`（平台费率/池比例/两级比例/确认期/Cookie 天数），成交后按快照计算，费率调整不追溯。

**两级关系**
- `users.affiliate_parent_id` 唯一上级；注册时读取推广 Cookie 绑定，登录用户首次有效触点也可绑定（`AffiliateRelationshipService::bindParent`，行锁 + 防循环）。
- 建立后不可自行更换；后台用户列表「纠正推广上级」操作留痕 `affiliate_relationship_logs`，不追溯历史订单佣金。
- 专业销售人员（资格 trial/active）不参与推广上下级体系（双向隔离）。

**佣金账户与提现闭环**
- 用户四态账户：`affiliate_pending`（待确认）→ `affiliate_balance`（可提现）→ `affiliate_frozen`（提现冻结）→ `affiliate_withdrawn`（累计已提现）。
- 确认期 `affiliate_confirm_days`（默认 7 天），命令 `affiliate:confirm-commissions`（每小时）将到期佣金转入可提现余额。
- 提现：申请冻结（行锁防并发/防重复，存在处理中申请即拒绝）→ 后台审核 → 登记真实付款流水号+凭证 → 扣冻结计已提现；拒绝/失败/撤销释放冻结。`AffiliateWithdrawalService` + `affiliate_withdrawals` 表。
- 退款冲回：`CommissionService::reverseForOrder` 保留佣金记录标记 `reversed`（不物理删除），按状态冲回待确认/可提现余额，开发者余额同步扣回。
- 开发者另保留「内部划转」到开发者账户余额（`affiliate/transfer`）。

**归因与统计**
- `TrackAffiliateReferral`：?ref= 最后有效触点覆盖 Cookie；脱敏访问记录 `affiliate_referral_visits`。
- 推广中心：访问/成交客户/成交订单/成交金额、两级团队、四态佣金、提现记录、规则展示。

**后台**
- 设置页「推广联盟」标签：全局开关、池比例、两级比例、确认期、Cookie、最低提现。
- `AffiliateWithdrawalResource`（审核/登记付款/拒绝/失败）、佣金列表含两级/池/状态列、用户列表含上级纠正与资格暂停。

### 19.2 高价值产品专业销售体系（新增）

**产品与市场**
- `products.sales_mode`：normal / professional（仅询价、不公开标价）/ both；`business_type`：开发者授权/平台经营/站外采购。
- 专用市场 `/pro-market`；professional 产品普通详情页 302 至专用市场，普通市场列表不展示。

**资格与授权**
- `sales_profiles`：申请（真实姓名/电话/经历/资源/合规承诺）→ 后台审核 pending/trial/active/suspended/revoked + 等级。
- `sales_authorizations`：产品×销售多对多授权，含区域/行业范围、有效期、报价权限与上下限、全部需审批开关、链接权限、收益规则（percent/fixed）、结算观察期天数。

**询价与接待锁定**
- `InquiryBotService`：按产品类型分步收集需求（必要字段：称呼/联系方式/使用场景），齐全后通知全部有效授权销售；机器人回复不构成锁定。
- 首条有效人工消息原子锁定：`UPDATE sales_inquiries SET assigned... WHERE id=? AND assigned_sales_profile_id IS NULL`，数据库保证仅一人胜出；他人仅见通用提示（不泄露接待人身份/联系方式/聊天/报价）；未接待授权销售仅见脱敏摘要。
- 跟进时限 `sales_follow_up_hours`（默认 48h）提醒、`sales_follow_up_review_hours`（默认 120h）转平台复核；客户无回应不自动取消接待权；主动放弃/平台转交均留痕 `sales_activity_logs`。

**报价与专属链接**
- `sales_quotes` + `sales_quote_versions`（追加式版本历史）；权限区间内自动生效，超出或 requires_approval 必须平台审批；报价固化分账规则 `revenue_snapshot`。
- 流程：创建→审批→发送→客户确认→生成链接；`sales_purchase_links` 64 位随机令牌、有效期、撤销、新链接自动撤销旧链接。
- `/buy/{token}` 展示报价快照金额（客户端不可改），支持指定客户身份绑定；成交/撤销/过期自动关闭，仅保留关闭提示。

**成交与结算**
- `ProcessProfessionalSaleListener`（OrderPaid）：关闭链接、报价/询价 won、生成不可变 `sales_transaction_snapshots`（模型层禁止 update/delete）、按观察期生成 `sales_settlements`。
- 分账：平台费（快照费率）→ 销售收益（报价固化规则，封顶开发者毛收入）→ 开发者余额；专业订单绝不产生推广佣金。
- 命令：`sales:settlements-release`（观察期释放）、`sales:expire-links`（链接/报价过期）、`sales:follow-up-check`（跟进检查）。
- 退款：结算转 exception，佣金标记冲回，快照依法保留。

**工作台与纪律**
- `/sales` 工作台（移动端友好）：新询价/洽谈/已报价/成交分栏、收益三态、结算列表、违规申诉。
- `sales_violations`：证据认定→警告/暂停询价/暂停/取消资格，支持申诉复核。

**后台资源**：SalesProfile / SalesAuthorization / SalesInquiry / SalesQuote / SalesPurchaseLink / SalesSettlement / SalesViolation（导航组「专业销售」），设置页含跟进时限参数。

### 19.3 测试

- `phpunit.xml` + `tests/`（34 用例）：两级分账/快照不追溯/确认期/退款冲回、提现冻结与并发防护、接待原子锁定/报价审批/链接生命周期/快照不可变/观察期释放/体系隔离、前后台页面冒烟与界面增强。
- 测试库：独立容器 `licenseos-test-db`（mariadb:11，127.0.0.1:3307，库 licenseos_test），运行 `php vendor/bin/phpunit`。
- 生产部署：运行 `deploy/migrate.php` 应用 `2026_12_17_000001/000002` 两个迁移（不碰账号密码）；调度器已注册 4 个新命令。

### 19.4 待办（用户建议，下一迭代实现）

- 高价值产品创建逻辑与普通产品保持一致：同样支持扫描识别、一键注入（插件/主题元数据等）；差异仅在于专业销售模式不公开标价（价格字段隐藏或可选），成交走「询价 → 报价 → 专属链接」链路。

## 二十、全产品类型上传自动化（2026-12-18）

统一顺序：上传 zip → 安全扫描（前端 AJAX + 服务端双重）→ 自动识别产品类型 → 元数据/封面自动填入 → 原样保存（绝不创建时注入）→ 详情页一键注入（可撤销）。

- 类型识别：`ProductTypeDetectorService`，优先级 licenseos.json 声明 > WP 头部 > 技术栈特征（manifest.json/composer.json/go.mod/package.json/csproj/AndroidManifest/swift 等）> 内容特征（pdf/mp4/html）> 兜底 other；前端自动选中并允许手动更改。
- 清单模板：`app/SDK/manifests/{type}.json` 覆盖全部 17 种类型，含 sdk 来源/深层路径/对接方式（auto/manual/none）与类型专属 requires；路由 `developer.products.manifest-template?type=` 下载，创建页提供入口。
- 封面提取：`ProductAssetExtractorService`，WP 按 assets/banner-772x250 等官方约定，其它按 cover/banner/icon/screenshot 约定（最多两层目录），存 public covers/auto，表单 hidden auto_cover_path 提交，手动上传优先。
- 元数据兜底：包内无元数据时按文件名 + 1.0.0 默认值填入并提示下载清单模板。
- 深层 SDK 路径（平台补放时；开发者自带 SDK 保留原位置）：
  - wp_plugin/wp_theme：`{主目录}/includes/licenseos/licenseos-sdk.php`
  - php 栈（web_app/laravel_package/source_code 等）：`includes/licenseos/licenseos-sdk.php`
  - js 栈（含 chrome_extension/shopify_app）：`lib/licenseos/licenseos-sdk.js`
  - python：`lib/licenseos/licenseos_sdk.py`（importlib 按相对路径加载）
  - go：`internal/licenseos/licenseos.go`（自动按 go.mod 模块名补 import）
  - .NET：`src/LicenseOS/LicenseOSHelper.cs`（EquiLedger 专属钩子仅在包内含 EquiLedger 时插入）
  - android：`app/src/main/java/com/licenseos/sdk/LicenseOSHelper.java`（manual 对接）
  - ios：`Sources/LicenseOS/LicenseOSHelper.swift`（manual）
  - figma：`src/licenseos/licenseos-sdk.ts`（manual）
- 内容型（template/ebook/course/other 及移动端助手模式）：注入 `licenseos.json`（保留开发者原元数据合并配置）+ `licenseos-integrity.json` 逐文件哈希清单；verifyInjection 走 content 模式；uninject 还原原始清单并移除平台补放文件。
- 修复：Python 配置块正则分隔符与注释前缀冲突（Unknown modifier）；扫描器 set_time_limit(5) 不恢复导致后续进程超时（try/finally 还原）。
- 测试：`tests/Feature/ProductAutomationTest.php` 6 用例覆盖识别/自动填表/封面/原样保存/五栈深层注入与撤销/内容模式/模板下载。

## 二十一、授权安全整改（防旧证书/防过期放行/防 SDK 篡改）

- 服务端产品绑定：`license/activate`、`license/check` 前置 `verifyProductBinding`——请求带 `product`（slug）时，许可证必须归属该产品；产品删除重建后旧证书一律 `invalid + reason=product_mismatch`。未传 `product` 保持旧兼容。
- 过期真阻断：`LicenseService::check` 到期自动置 expired；WP SDK 门槛全部判定点改用 `verifyLicenseForGate`（本地到期快判 + 6 小时服务端复核缓存 + 7 天离线宽限），非 valid 立即回写状态并只显示激活表单；信息条实时复核同步状态。
- 篡改/黑名单：激活记录 `is_tampered` → check 返回 `tampered`；域名在 `blacklisted_domains`（JSON 数组，兼容逗号分隔）→ 返回 `suspended`。
- WP 注入守卫：守卫内嵌 SDK 期望哈希（`SiteSetting sdk_hash_{slug}`），每次 admin_init 快速校验 SDK 存在与哈希；被改/被删即置 `licenseos_tampered`，即使 SDK 被删也关闭本产品全部后台页面（CSS 隐藏 + 风险提示，仅匹配本产品 page），提示回平台重新下载。`licenseos_check_license` 请求体补 product。
- 通用五栈入口钩子内嵌 SDK 哈希：php 不符即输出风险页并 exit；js 置 `global.__LICENSEOS_TAMPERED__`，createServer 包装器对全部请求回 403 风险页；py 置环境变量 `LICENSEOS_TAMPERED`，is_valid 拒绝；go `licenseos.VerifySDK` + `Tampered`，IsValid 拒绝；.NET `LicenseOSMeta.Tampered`，IsValidAsync 拒绝。各 SDK 上报 `code_hash=sdk-tampered` 触发平台冻结。
- 创建产品页顺序：上传 ZIP → 安全扫描 → 自动识别类型（上传区移到类型选择之前）。
- 修复：Go SDK 头部 C 风格块注释内嵌注释导致编译失败（改 // 行注释）；Tampered/VerifySDK 声明移出 CONFIG 注入区避免被填充覆盖；ZipArchive 会话内新增条目不可立即读取（SDK 哈希改用源文件内容计算）。
- 测试：`tests/Feature/LicenseSecurityTest.php` 8 用例（重建拒旧证书/兼容/过期/篡改/黑名单/WP 哈希守卫/通用钩子哈希/创建页顺序）。全量 49 用例 358 断言通过。

## 二十二、永久作废与站点指纹（"作废"替代"毁灭"）

- 烧证书烧死：`LicenseService::activate` 不再重置篡改标记；证书级 `is_tampered` 即永久作废，激活/校验一律返回 tampered，只能管理员解封。
- 管理员申诉解封：控制台证书列表新增「解封」操作（仅作废证书可见），调用 `LicenseService::unburn`——清证书与激活记录标记，并把关联域名/指纹移出黑名单；列表新增「已作废」状态列。
- 站点指纹：`activations.fingerprint`（增量迁移，可空）；WP 用站点地址+一次性安装标识（`licenseos_install_id`），Web App/JS 用独立安装标识文件，Python/Go/.NET 用主机名+产品标识。激活/校验/完整性上报均携带指纹。
- 指纹黑名单：`blacklisted_fingerprints`（JSON）；篡改上报同时拉黑域名与指纹；校验命中指纹黑名单返回 suspended——换域名也逃不掉。
- 更新通道断供：`authorizeDownload` 拒绝作废与过期证书，破解版拿不到新包。
- 风控弹窗法律警示：WP 弹窗、注入守卫风险页、通用 PHP/JS 风险页统一提示"破解、篡改授权代码属侵权行为，平台已记录取证并永久作废本证书，情节严重者将依法追究法律责任"。
- 测试：安全用例扩至 13 个（作废不可复活/指纹黑名单/上报烧证书+拉黑/解封清理/下载断供）。全量 54 用例 379 断言通过；本地库已增量迁移。

## 二十三、版权署名与全类型手动更新

- 版权署名：`deploy/add-copyright.php` 幂等批量工具，为项目自有源码（606 个文件）顶部添加署名"版权所有 (c) 2026 XTZDDJ · 微信 XTZDDJ · QQ 248197309/68822685 · admin@djkz.top / 商业授权条件：保留本署名。移除/篡改署名即授权终止并构成侵权。"；按文件类型用对应注释语法（PHP 在 <?php 之后、blade 用 {{-- --}}、py/sh 用 #、js/go/cs/css 用块注释、md/html 用 HTML 注释）；排除 vendor/node_modules/storage/编译产物/JSON/二进制；已含署名自动跳过。SDK 文件署名纳入 SDK 哈希监控，删署名即触发篡改风控。
- 全类型手动更新：注入配置新增 version 字段（inject 增 version 参数，三处调用传产品版本）。
  - PHP Web App / JS：/licenseos 授权页显示当前版本，发现新版本出现"立即更新"按钮，一键下载最新注入包覆盖应用根目录（授权状态文件不在包内自动保留）；PHP 用 ZipArchive、JS 用系统 tar。
  - Python：check_update()/apply_update()；Go：CheckUpdate()/ApplyUpdate()（archive/zip，防目录穿越）；.NET：CheckUpdateAsync()/ApplyUpdateAsync()（ZipFile 覆盖解压）。
  - 内容型（ebook/template/course 等）无运行时，更新方式为平台产品页重新下载最新包。
  - 更新下载走 authorizeDownload：作废/过期证书拒绝，破解版拿不到新包。
- 测试：新增非 WP 更新检查返回新版本+带证书下载链接、注入含版本号与更新 UI 用例。全量 56 用例 391 断言通过。
