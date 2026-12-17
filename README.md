# cnhuzige/php-emqx-client

[![Packagist Version](https://img.shields.io/packagist/v/cnhuzige/php-emqx-client.svg)](https://packagist.org/packages/cnhuzige/php-emqx-client)
[![Packagist Downloads](https://img.shields.io/packagist/dt/cnhuzige/php-emqx-client.svg)](https://packagist.org/packages/cnhuzige/php-emqx-client)
[![PHP Version](https://img.shields.io/packagist/php-v/cnhuzige/php-emqx-client.svg)](https://packagist.org/packages/cnhuzige/php-emqx-client)
[![License](https://img.shields.io/github/license/cnhuzige/php-emqx-client.svg)](https://github.com/cnhuzige/php-emqx-client/blob/main/LICENSE)

EMQX 5.x REST API 的 PHP 客户端库。标准 Composer 包结构，PSR-4 自动加载，可直接 `composer require` 安装到任意 PHP 项目（Webman / Laravel / 原生 PHP 均可）。

## 环境要求

| 项 | 版本 |
| --- | --- |
| PHP | >= 7.4 |
| 扩展 | ext-json、ext-mbstring |
| 依赖 | guzzlehttp/guzzle ^7.4 |

## 安装

```bash
composer require cnhuzige/php-emqx-client
```

包已发布到 Packagist：[cnhuzige/php-emqx-client](https://packagist.org/packages/cnhuzige/php-emqx-client)。

使用开发分支（仓库尚无正式 tag 时）：

```bash
composer require cnhuzige/php-emqx-client:dev-main
```

本地路径安装（改包调试时）：

```json
{
    "repositories": [
        { "type": "path", "url": "../emqx-client" }
    ],
    "require": {
        "cnhuzige/php-emqx-client": "*"
    }
}
```

## 快速开始

`EmqxClient` 是**强制单例**：构造函数已私有化，外部 `new EmqxClient(...)` 会直接报 `Error`，唯一入口是 `EmqxClient::instance()`。首次调用传入配置，之后复用同一实例。

```php
require __DIR__ . '/vendor/autoload.php';

use Cnhuzige\Emqx\EmqxClient;

$emqx = EmqxClient::instance([
    'base_url'   => 'http://127.0.0.1:18083',
    'api_key'    => 'your_api_key',
    'secret_key' => 'your_secret_key',
    'timeout'    => 30,   // 可选，默认 30 秒
    'retry'      => 1,    // 可选，连接失败重试次数
    'page_size'  => 1000, // 可选，翻页每页条数
]);

// 健康检查
var_dump($emqx->ping()); // true

// 全量 clientid（自动翻页，返回数组，不落文件）
$ids = $emqx->clients()->ids();
echo count($ids);

// 单个客户端详情，不存在返回 null
$client = $emqx->clients()->get('868471086438227');

// 发布消息
$emqx->publish()->message('zhl/down/868471086438227', ['cmd' => 'reboot'], 0);
```

### 单例用法（唯一入口）

`EmqxClient` 只允许通过静态工厂方法获取实例，常驻进程里复用同一个客户端，HTTP 连接池随之复用：

```php
use Cnhuzige\Emqx\EmqxClient;

// 首次调用传入配置，构建客户端实例；后续调用忽略参数并返回同一实例
$emqx = EmqxClient::instance([
    'base_url'   => 'http://127.0.0.1:18083',
    'api_key'    => 'your_api_key',
    'secret_key' => 'your_secret_key',
]);

// 后续请求复用同一实例
$ids   = $emqx->clients()->ids();
$count = count($ids);
```

注意：构造函数已私有化，外部直接实例化（`new EmqxClient`）会立即抛 `Error: Call to private EmqxClient::__construct()`，必须走上面的工厂方法。

#### 自动初始化：`EmqxClient::instance()` 不带参数

单例尚未创建且调用未传参时，`instance()` 按下列优先级自动解析配置，业务代码无需关心配置从哪来：

| 优先级 | 来源 | 说明 |
| --- | --- | --- |
| 1 | `EmqxClient::configure($config)` | 启动阶段注册的全局配置，数组或 `Config` 实例 |
| 2 | `config('emqx')` | 存在 `config()` 辅助函数时读取（Webman / Laravel 通用） |
| 3 | `Config::fromEnv()` | 回落到环境变量 `EMQX_API_KEY` / `EMQX_SECRET_KEY` / `EMQX_BASE_URL(S)` |

显式传参 `EmqxClient::instance($config)` 优先级最高，命中后不再走上面的自动解析。

**方式一：`.env`（密钥不进代码库）**

```ini
EMQX_BASE_URLS=http://10.0.0.1:18083,http://10.0.0.2:18083
EMQX_API_KEY=your_api_key
EMQX_SECRET_KEY=your_secret_key
```

```php
$emqx = EmqxClient::instance(); // 自动读取环境变量
```

**方式二：`config/emqx.php`（Webman / Laravel）**

```php
// config/emqx.php 返回配置数组
return [
    'base_url'   => 'http://127.0.0.1:18083',
    'api_key'    => env('EMQX_API_KEY'),
    'secret_key' => env('EMQX_SECRET_KEY'),
];
```

```php
$emqx = EmqxClient::instance(); // 自动读取 config('emqx')
```

**方式三：`configure()` 注册全局配置**

```php
// 进程启动阶段（如 config/bootstrap.php）执行一次
EmqxClient::configure([
    'base_url'   => 'http://127.0.0.1:18083',
    'api_key'    => 'your_api_key',
    'secret_key' => 'your_secret_key',
]);

// 业务代码直接取单例
$emqx = EmqxClient::instance();
```

自动解析出的 `api_key` 或 `secret_key` 为空时抛 `\RuntimeException` 并提示三种配置途径，不会用空凭证构造客户端：

```php
try {
    $emqx = EmqxClient::instance();
} catch (\RuntimeException $e) {
    echo $e->getMessage(); // configure() / config('emqx') / 环境变量
}
```

测试环境重置单例（`configure()` 注册的配置会保留）：

```php
EmqxClient::clearInstance(); // 清空后再次调用 instance() 将重新创建新客户端
```

## 集群支持

EMQX 集群的 REST API 本身即集群视图（`/api/v5/clients`、`/api/v5/nodes` 返回的是全集群数据），
本包的集群支持解决的是**多入口的可用性与分流**，外加集群级聚合与探测。

### 多入口配置

```php
$emqx = EmqxClient::instance([
    'base_urls' => [
        'http://192.168.100.71:18083',
        'http://192.168.100.72:18083',
        'http://192.168.100.73:18083',
    ],
    'strategy'         => 'failover', // failover | round_robin | random
    'node_cooldown'    => 30,         // 入口失败后的冷却秒数
    'cross_node_retry' => true,       // 是否允许跨节点切换重试
    'api_key'          => 'your_api_key',
    'secret_key'       => 'your_secret_key',
]);
```

单入口仍用 `base_url`，两者互不影响；配置了 `base_urls` 时不再注入默认 `127.0.0.1`。

### 入口选择策略

| 策略 | 行为 | 适用场景 |
| --- | --- | --- |
| `failover`（默认） | 固定优先第一台，失败后顺延下一台 | 主备入口，出口地址稳定 |
| `round_robin` | 每次请求轮转下一个入口 | 分散 Dashboard 压力 |
| `random` | 随机入口 | 简单负载分散 |

### 故障切换规则

- 连接失败（拒绝连接 / connect timeout）：自动切换下一入口，失败入口进入 `node_cooldown` 秒冷却
- GET 请求遇 5xx：视为该入口异常，切换下一入口；写操作（POST/PUT/DELETE/PATCH）不跨节点重放，避免重复写入
- 所有入口都在冷却时仍会强制尝试，保证不断服
- `$emqx->lastNode()` 返回本次实际命中的入口地址

### 集群聚合与探测

```php
// 集群总览：节点数、状态分布、连接数汇总、版本一致性
$overview = $emqx->cluster()->overview();
// ['node_count'=>3, 'running_count'=>3, 'all_running'=>true,
//  'status_count'=>['running'=>3], 'totals'=>['connections'=>1167, ...],
//  'versions'=>['5.8.8'], 'editions'=>['Opensource'], 'nodes'=>[...],
//  'fetched_from'=>'http://192.168.100.71:18083', 'strategy'=>'failover', 'entry_count'=>3]

// 各入口健康探测（真实请求 /api/v5/nodes，含耗时）
$health = $emqx->cluster()->health();
// ['entries'=>['http://192.168.100.71:18083'=>['ok'=>true,'latency_ms'=>12,'node_count'=>3], ...],
//  'healthy'=>3, 'total'=>3, 'last_node'=>'http://192.168.100.71:18083']

// 各节点客户端分布
$dist = $emqx->cluster()->clientDistribution();   // ['emqx@192.168.100.71'=>324, ...]

// 逐节点统计 / 指标（单节点失败不阻断其余节点）
$nodeStats   = $emqx->cluster()->allNodeStats();
$nodeMetrics = $emqx->cluster()->allNodeMetrics();

// 对每个入口执行同一请求，返回逐入口结果
$perEntry = $emqx->cluster()->broadcast('GET', 'api/v5/stats');

// 集群管理接口
$emqx->cluster()->info();               // GET    /cluster
$emqx->cluster()->topology();           // GET    /cluster/topology
$emqx->cluster()->invitation();         // GET    /cluster/invitation
$emqx->cluster()->forceLeave($node);    // DELETE /cluster/{node}/force_leave
$emqx->cluster()->invite($node, $body); // PUT    /cluster/{node}/invite
$emqx->cluster()->inviteAsync($node);   // PUT    /cluster/{node}/invite_async
```

`overview()` 只在节点信息真实包含对应字段时累加（`connections`、`live_connections`、`cluster_sessions`、`client_count`、`session_count`、`subscriptions`），不做字段猜测；EMQX 版本间字段差异以 `nodes` 明细为准。

## 接口一览

### clients() —— `/api/v5/clients`

| 方法 | 说明 | 返回 |
| --- | --- | --- |
| `paginate(array $filters)` | 单页查询 | `{data, meta}` |
| `all(array $filters)` | 全量客户端（自动翻页） | `array` |
| `ids(array $filters)` | 全量 clientid | `string[]` |
| `onlineIds(array $filters)` | 在线 clientid | `string[]` |
| `get(string $clientId)` | 客户端详情 | `array\|null` |
| `isOnline(string $clientId)` | 是否在线 | `bool` |
| `kickout(string $clientId)` | 踢下线 | `bool` |
| `kickoutBatch(string[])` | 批量踢下线 | `bool` |
| `subscriptions(string $clientId)` | 客户端订阅列表 | `array` |
| `subscribe($clientId, $topic, $qos)` | 代订阅 | `bool` |
| `unsubscribe($clientId, $topic)` | 代退订 | `bool` |
| `authInfo(string $clientId)` | 认证信息 | `array\|null` |

过滤器示例：`['username' => 'lamp', 'conn_state' => 'connected', 'node' => 'emqx@node1']`

### subscriptions() —— `/api/v5/subscriptions`

| 方法 | 说明 |
| --- | --- |
| `paginate(array $filters)` | 单页订阅 |
| `all(array $filters)` | 全量订阅 |
| `forClient(string $clientId)` | 指定客户端订阅，客户端不存在返回 `[]` |
| `byTopic(string $topic)` | 按主题过滤 |
| `topics(array $filters)` | 主题列表 |
| `topicRoutes(string $topic)` | 主题路由节点 |

### publish() —— `/api/v5/publish`

| 方法 | 说明 |
| --- | --- |
| `message($topic, $payload, $qos = 0, $retain = false, $clientId = null, $encoding = 'plain')` | 发布单条，数组 payload 自动 JSON 编码 |
| `bulk(array $messages)` | 批量发布 |

### cluster() —— `/api/v5/cluster` `/api/v5/nodes`

集群管理：`info()`、`topology()`、`invitation()`、`forceLeave($node)`、`invite($node, $body)`、`inviteAsync($node)`

集群聚合与探测：`overview()`、`health()`、`clientDistribution()`、`allNodeStats()`、`allNodeMetrics()`、
`broadcast($method, $path, $query, $body)`、`entries()`、`poolStatus()`、`nodes()`、`nodeStats($node)`、`nodeMetrics($node)`、`nodeMonitor($node)`

### nodes() —— `/api/v5/nodes`

`all()`、`get($node)`、`stats($node)`、`metrics($node)`、`clientDistribution()`

### stats() —— `/api/v5/stats` `/api/v5/metrics`

`stats()`、`metrics()`、`monitor()`、`monitorCurrent()`、`overview()`（统计与指标合并）

### alarms() / banned()

`alarms()->all()`、`alarms()->history()`、`alarms()->clear()`
`banned()->all()`、`banned()->ban($who, $value, $seconds, $reason, $as)`、`banned()->unban($who, $value, $as)`

### 通用兜底

```php
// 调用本包未封装的接口
$ret = $emqx->request('GET', 'api/v5/listeners', ['limit' => 100]);
```

## 异常

| 异常类 | 触发场景 |
| --- | --- |
| `Exception\EmqxException` | 基础异常，含 `getEmqxCode()` / `getHttpStatus()` / `getRawBody()` |
| `Exception\AuthenticationException` | HTTP 401/403，如 `BAD_API_KEY_OR_SECRET` |
| `Exception\NotFoundException` | HTTP 404，如 `CLIENTID_NOT_FOUND` |

配置相关还会抛两个原生异常：`\RuntimeException`（`instance()` 自动解析后仍无可用 `api_key` / `secret_key`）、`\InvalidArgumentException`（`configure()` 收到的配置类型不合法）。

```php
use Cnhuzige\Emqx\Exception\AuthenticationException;
use Cnhuzige\Emqx\Exception\NotFoundException;

try {
    $emqx->clients()->get('not-exist');
} catch (NotFoundException $e) {
    // 用 get() 时内部已放行 404 返回 null，此处仅作演示
}
```

## 环境变量方式配置

```php
use Cnhuzige\Emqx\Config;
use Cnhuzige\Emqx\EmqxClient;

// 单例自动初始化：未显式配置时回落到环境变量
$emqx = EmqxClient::instance();

// 也可先把环境变量配置注册为全局配置，再由单例读取
EmqxClient::configure(Config::fromEnv());
$emqx = EmqxClient::instance();
```

支持：`EMQX_BASE_URL`、`EMQX_BASE_URLS`（逗号分隔多入口，优先于 `EMQX_BASE_URL`）、`EMQX_API_KEY`、`EMQX_SECRET_KEY`、`EMQX_TIMEOUT`、`EMQX_RETRY`、`EMQX_CLUSTER_STRATEGY`、`EMQX_NODE_COOLDOWN`

## Webman 集成

完整教程（配置 → 控制器 → 路由 → 定时任务 → 方法速查）：
**https://github.com/cnhuzige/php-emqx-client/blob/main/docs/webman.md**

核心思路：所有 EMQX 参数集中在 `config/emqx.php`，业务代码不出现地址与密钥。

### 进程内单例（推荐）

包内置 `EmqxClient::instance()` / `clearInstance()`，配置集中放在 `config/emqx.php`，业务代码只调单例：

```php
use Cnhuzige\Emqx\EmqxClient;

// 自动读取 config('emqx')，无需手动传配置
$emqx = EmqxClient::instance();

// 测试环境重置后重新创建新客户端
// EmqxClient::clearInstance();
```

详见 [docs/webman.md](../docs/webman.md)。另一种做法是把客户端注册到容器：

---

**1. `config/emqx.php`**

```php
<?php
$urls = getenv('EMQX_BASE_URLS') ?: '';
$urls = array_values(array_filter(array_map('trim', preg_split('/[\s,;]+/', $urls, -1, PREG_SPLIT_NO_EMPTY))));

return [
    'base_urls'        => $urls,                                        // 留空则退化为 base_url 单入口
    'base_url'         => getenv('EMQX_BASE_URL') ?: 'http://127.0.0.1:18083',
    'api_key'          => getenv('EMQX_API_KEY') ?: '',
    'secret_key'       => getenv('EMQX_SECRET_KEY') ?: '',
    'strategy'         => getenv('EMQX_CLUSTER_STRATEGY') ?: 'failover', // failover | round_robin | random
    'node_cooldown'    => (int)(getenv('EMQX_NODE_COOLDOWN') ?: 30),
    'cross_node_retry' => true,
    'timeout'          => 30,
    'connect_timeout'  => 10,
    'retry'            => 1,
    'page_size'        => 1000,                                          // all()/ids() 自动翻页
];
```

`.env`：

```ini
EMQX_BASE_URLS=http://10.0.0.1:18083,http://10.0.0.2:18083,http://10.0.0.3:18083
EMQX_API_KEY=your_api_key
EMQX_SECRET_KEY=your_secret_key
```

**2. 容器注册（`config/container.php`）**

```php
use Cnhuzige\Emqx\EmqxClient;

return [
    EmqxClient::class => function () {
        return EmqxClient::instance();
    },
];
```

**3. 控制器里直接取用**

```php
use Cnhuzige\Emqx\EmqxClient;
use support\Request;
use support\Response;

public function index(Request $request): Response
{
    /** @var EmqxClient $emqx */
    $emqx = container(EmqxClient::class);

    return json([
        'online'    => $emqx->ping(),
        'cluster'   => $emqx->isCluster(),
        'last_node' => $emqx->lastNode(),
        'overview'  => $emqx->cluster()->overview(),
        'clientids' => $emqx->clients()->ids(['username' => 'lamp']),
    ]);
}
```

**4. 定时采集（`workerman/crontab`，6 位含秒）**

```php
use Workerman\Crontab\Crontab;
use Cnhuzige\Emqx\EmqxClient;

// 常驻定时进程内，count 必须为 1，避免多进程重复采集
new Crontab('*/30 * * * * *', function () {
    /** @var EmqxClient $emqx */
    $emqx = container(EmqxClient::class);
    $ids  = $emqx->clients()->onlineIds();
    // $ids 直接在内存使用，不落文件
});
```

> 多入口时写操作（POST/PUT/DELETE/PATCH）不会跨节点重放，只有 GET 会切换重试；
> 401/403 直接抛 `AuthenticationException`，不靠切入口掩盖凭证问题。

## Laravel 集成

`config/app.php` 注册：

```php
'providers' => [
    Cnhuzige\Emqx\Integration\Laravel\EmqxServiceProvider::class,
],
```

```bash
php artisan vendor:publish --tag=emqx-config
```

使用：

```php
$ids = app(\Cnhuzige\Emqx\EmqxClient::class)->clients()->ids();
// 或
$ids = app('emqx')->clients()->ids();
```

## 全量接口清单（293 个）

接口清单由实例 swagger 自动解析生成，不是手工整理：

- `docs/API清单.md`：按 39 个分组排列的完整表格（方法、路径、路径参数、查询参数、Body、说明）
- `docs/api_endpoints.csv`：同数据 CSV，便于筛选/导入表格

当前清单口径（EMQX API 5.8.8，Base path `/api/v5`）：

| 指标 | 数值 |
| --- | --- |
| path 数量 | 194 |
| 接口数量 | 293 |
| 分组数量 | 39 |
| 已废弃接口 | 1 |

| 分组 | 数量 | 分组 | 数量 | 分组 | 数量 |
| --- | --- | --- | --- | --- | --- |
| Authorization | 25 | Configs | 17 | Authentication | 14 |
| Gateway Listeners | 14 | Clients | 14 | Actions | 13 |
| MQTT | 13 | Sources | 13 | Rules | 12 |
| Bridges | 11 | Gateway Authentication | 11 | Listeners | 10 |
| Plugins | 9 | Connectors | 9 | Trace | 8 |
| Dashboard | 8 | Metrics | 7 | ExHook | 7 |
| Relup | 7 | Data Backup | 6 | Cluster | 6 |
| Gateway Clients | 6 | Retainer | 6 | Monitor | 5 |
| API Keys | 5 | LwM2M Gateways | 4 | Nodes | 4 |
| Gateways | 4 | Slow Subscriptions | 4 | Banned | 4 |
| Telemetry | 3 | Alarms | 3 | Topics | 2 |
| Auto Subscribe | 2 | Publish | 2 | Error Codes | 2 |
| Status | 1 | CoAP Gateways | 1 | Subscriptions | 1 |

本包只对高频分组（Clients / Subscriptions / Publish / Nodes / Stats / Alarms / Banned）做了显式封装，其余接口用通用调用：

```php
// 通用调用：method + path + query + body
$emqx->request('GET', 'api/v5/listeners', ['limit' => 100]);
$emqx->request('POST', 'api/v5/plugins/emqx_web_hook/enable/true');

// 接口自省
$all   = $emqx->endpoints();          // 全部 293 条
$conf  = $emqx->endpoints('Configs'); // 指定分组
$stat  = $emqx->groups();             // 分组 -> 数量
$hit   = \Cnhuzige\Emqx\Api\Definitions::search('listener'); // 关键字检索
```

`Definitions::ENDPOINTS` 每项结构：`[group, method, path, path_params[], query_params[], has_body]`。

## 目录结构

```
emqx-client/
├── composer.json
├── config/emqx.php                    # 可发布的示例配置
├── docs/
│   ├── webman.md                      # Webman 集成教程（配置/控制器/路由/定时任务）
│   ├── API清单.md                      # 293 个接口完整清单
│   └── api_endpoints.csv              # 同数据 CSV
├── src/
│   ├── EmqxClient.php                 # 统一入口
│   ├── Config.php                     # 配置对象
│   ├── Api/                           # 接口分组
│   │   ├── AbstractApi.php
│   │   ├── Definitions.php            # 全量接口定义（自动生成）
│   │   ├── Clients.php
│   │   ├── Subscriptions.php
│   │   ├── Publish.php
│   │   ├── Nodes.php
│   │   ├── Cluster.php                # 集群管理 + 集群聚合
│   │   ├── Stats.php
│   │   ├── Alarms.php
│   │   └── Banned.php
│   ├── Exception/
│   │   ├── EmqxException.php
│   │   ├── AuthenticationException.php
│   │   └── NotFoundException.php
│   ├── Integration/Laravel/
│   │   └── EmqxServiceProvider.php
│   └── Transport/
│       ├── HttpTransport.php          # 鉴权 + 重试 + 错误映射 + 多入口切换
│       └── NodePool.php               # 入口节点池（策略/冷却）
└── README.md
```

## 说明

- 鉴权为 HTTP Basic：`base64(api_key:secret_key)`，对应 EMQX Dashboard「API 密钥」页面生成的值
- 列表接口统一按 `meta.hasnext` 自动翻页，带 `maxPages` 保护（默认 1000 页）
- `all()/ids()` 返回内存数组，不写文件；需要持久化由业务层自行处理
- 客户端为无状态对象，API 分组实例按需创建并缓存于客户端内部
- 集群模式仅影响请求走哪个入口，业务接口返回的仍是 EMQX 集群级数据，无需业务层再手工合并节点结果
- `Definitions.php` 与 `docs/` 由 swagger 自动生成，升级 EMQX 后重新生成即可对齐
