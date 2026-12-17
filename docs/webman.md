# Webman 集成教程

返回 [README](../README.md)｜[全量接口清单](API清单.md)

示例基于包 `cnhuzige/php-emqx-client` v1.0.0，Webman 1.5 / 2.x 通用。
所有 EMQX 参数集中在 `config/emqx.php`，业务代码不出现任何地址与密钥。

---

## 1. 安装

```bash
composer require cnhuzige/php-emqx-client
```

依赖 `guzzlehttp/guzzle ^7.4` 与 PHP >= 7.4，Webman 默认环境满足。

---

## 2. config/emqx.php —— 唯一配置入口

新建 `config/emqx.php`（包根目录自带的同名文件可直接复制过来改）：

```php
<?php
/**
 * EMQX REST API 配置
 *
 * base_urls 为空则退化为 base_url 单入口；
 * base_urls 大于 1 个时自动进入集群模式（多入口分流 + 故障切换）。
 */

// 支持 .env 中写成逗号分隔：EMQX_BASE_URLS=http://10.0.0.1:18083,http://10.0.0.2:18083
$urls = getenv('EMQX_BASE_URLS') ?: '';
$urls = array_values(array_filter(array_map('trim', preg_split('/[\s,;]+/', $urls, -1, PREG_SPLIT_NO_EMPTY))));

return [
    // 多入口（集群）。留空时使用下面的 base_url
    'base_urls'        => $urls,
    'base_url'         => getenv('EMQX_BASE_URL') ?: 'http://127.0.0.1:18083',

    // API Key / Secret Key（EMQX Dashboard → 系统 → API 密钥）
    'api_key'          => getenv('EMQX_API_KEY') ?: '',
    'secret_key'       => getenv('EMQX_SECRET_KEY') ?: '',

    // 选路策略：failover（默认，主入口优先，失败切下一个）
    //          round_robin（轮询）、random（随机）
    'strategy'         => getenv('EMQX_CLUSTER_STRATEGY') ?: 'failover',

    // 节点连接失败后的冷却秒数，冷却期内不再作为首选入口
    'node_cooldown'    => (int)(getenv('EMQX_NODE_COOLDOWN') ?: 30),

    // 多入口时是否允许 GET 请求跨节点重试（写操作永远不会重放）
    'cross_node_retry' => true,

    'timeout'          => (float)(getenv('EMQX_TIMEOUT') ?: 30),
    'connect_timeout'  => (float)(getenv('EMQX_CONNECT_TIMEOUT') ?: 10),
    'retry'            => (int)(getenv('EMQX_RETRY') ?: 1),

    // 自动翻页分页大小（all() / ids() 内部使用）
    'page_size'        => (int)(getenv('EMQX_PAGE_SIZE') ?: 1000),
];
```

对应 `.env`（Webman 启动时自动加载，`getenv()` 可直接读到）：

```ini
EMQX_BASE_URLS=http://192.168.100.71:18083,http://192.168.100.72:18083,http://192.168.100.73:18083
EMQX_API_KEY=your_api_key
EMQX_SECRET_KEY=your_secret_key
EMQX_CLUSTER_STRATEGY=failover
EMQX_NODE_COOLDOWN=30
EMQX_TIMEOUT=30
EMQX_PAGE_SIZE=1000
```

> 只填一个入口就是单机模式，无需改代码。

---

## 3. 强制单例 —— 唯一入口 EmqxClient::instance()

`EmqxClient` 的构造函数已私有化，外部直接实例化会立刻抛 `Error`，唯一入口是 `EmqxClient::instance()`：首次调用创建一个客户端，后续调用返回同一实例，HTTP 连接池自动复用。

配置已经集中在 `config/emqx.php`，业务代码不需要再传配置：

```php
use Cnhuzige\Emqx\EmqxClient;

// 自动读取 config('emqx')
$emqx = EmqxClient::instance();

// 后续任意位置直接复用同一实例
$ids   = $emqx->clients()->ids();
$count = count($ids);

// 测试环境重置单例后重新创建新客户端
EmqxClient::clearInstance();
```

`instance()` 未传参时的配置解析优先级：

| 优先级 | 来源 | 典型场景 |
| --- | --- | --- |
| 1 | `EmqxClient::configure($config)` | 在 `config/bootstrap.php` 中注册全局配置 |
| 2 | `config('emqx')` | Webman / Laravel 的配置文件（本教程推荐） |
| 3 | `Config::fromEnv()` | 只配了 `.env`，没有配置文件 |

需要显式指定时直接传参，优先级最高：

```php
$emqx = EmqxClient::instance([
    'base_url'   => 'http://127.0.0.1:18083',
    'api_key'    => getenv('EMQX_API_KEY'),
    'secret_key' => getenv('EMQX_SECRET_KEY'),
]);
```

`config/emqx.php` 与 `.env` 都没给出 `api_key` / `secret_key` 时抛 `\RuntimeException`，不会用空凭证发起请求：

```php
try {
    $emqx = EmqxClient::instance();
} catch (\RuntimeException $e) {
    echo $e->getMessage(); // 提示 configure() / config('emqx') / 环境变量 三种途径
}
```

配置不放在 config 目录时，也可以在启动文件里注册：

```php
// config/bootstrap.php
use Cnhuzige\Emqx\EmqxClient;

EmqxClient::configure([
    'base_urls'  => ['http://192.168.100.71:18083', 'http://192.168.100.72:18083'],
    'api_key'    => getenv('EMQX_API_KEY'),
    'secret_key' => getenv('EMQX_SECRET_KEY'),
]);
```

---

## 4. app/controller/EmqxController.php

```php
<?php

namespace app\controller;

use Cnhuzige\Emqx\EmqxClient;
use support\Request;
use support\Response;

class EmqxController
{
    /** 健康检查：入口是否可用、当前命中哪个节点 */
    public function health(Request $request): Response
    {
        $emqx = EmqxClient::instance();

        return json([
            'online'    => $emqx->ping(),
            'cluster'   => $emqx->isCluster(),
            'last_node' => $emqx->lastNode(),
            'entries'   => $emqx->getConfig()->getBaseUrls(),
            'health'    => $emqx->isCluster() ? $emqx->cluster()->health() : [],
        ]);
    }

    /** 集群总览：节点数、连接数、版本聚合 */
    public function overview(Request $request): Response
    {
        return json(EmqxClient::instance()->cluster()->overview());
    }

    /** 全量 clientid（不落库，直接返数组） */
    public function clientIds(Request $request): Response
    {
        $filters = array_filter([
            'username'  => $request->get('username'),
            'connected' => $request->get('connected'),
        ], static fn($v) => $v !== null && $v !== '');

        $ids = EmqxClient::instance()->clients()->ids($filters);

        return json(['total' => count($ids), 'clientids' => $ids]);
    }

    /** 单客户端详情 + 订阅 */
    public function client(Request $request, string $clientId): Response
    {
        $emqx = EmqxClient::instance();
        $info = $emqx->clients()->get($clientId);

        if ($info === null) {
            return json(['code' => 404, 'msg' => 'clientid 不存在'], 404);
        }

        return json([
            'client'        => $info,
            'subscriptions' => $emqx->clients()->subscriptions($clientId),
        ]);
    }

    /** 下发指令 */
    public function publish(Request $request): Response
    {
        $data = (array)$request->post();

        $topic   = (string)($data['topic'] ?? '');
        $payload = (string)($data['payload'] ?? '');
        if ($topic === '') {
            return json(['code' => 400, 'msg' => 'topic 不能为空'], 400);
        }

        $res = EmqxClient::instance()->publish()->message(
            $topic,
            $payload,
            (int)($data['qos'] ?? 0),
            (bool)($data['retain'] ?? false)
        );

        return json(['code' => 0, 'result' => $res]);
    }
}
```

---

## 5. 路由：config/route.php

在 `config/route.php` 末尾追加（不要在文件顶部 return 之前写）：

```php
use Webman\Route;
use app\controller\EmqxController;

Route::group('/api/emqx', function () {
    Route::get('/health',            [EmqxController::class, 'health']);
    Route::get('/overview',          [EmqxController::class, 'overview']);
    Route::get('/clients',           [EmqxController::class, 'clientIds']);
    Route::get('/clients/{clientId}', [EmqxController::class, 'client']);
    Route::post('/publish',          [EmqxController::class, 'publish']);
});
```

验证：

```bash
curl http://127.0.0.1:8787/api/emqx/health
curl http://127.0.0.1:8787/api/emqx/overview
curl "http://127.0.0.1:8787/api/emqx/clients?username=lamp"
curl -X POST http://127.0.0.1:8787/api/emqx/publish \
     -H "Content-Type: application/json" \
     -d "{\"topic\":\"zhl/down/868471086438227\",\"payload\":\"{\\\"cmd\\\":\\\"on\\\"}\"}"
```

---

## 6. 定时采集：config/process.php

进程类 `app/process/EmqxCrontab.php`：

```php
<?php

namespace app\process;

use Cnhuzige\Emqx\EmqxClient;
use Workerman\Crontab\Crontab;

/**
 * 常驻定时进程（workerman/crontab 语法为 6 位，含秒）
 */
class EmqxCrontab
{
    public function onWorkerStart(): void
    {
        // 每 30 秒采集一次全量在线 clientid，复用进程内单例实例
        new Crontab('*/30 * * * * *', static function () {
            try {
                $emqx = EmqxClient::instance();
                $ids   = $emqx->clients()->onlineIds();
                echo sprintf(
                    "[%s] emqx online=%d entry=%s\n",
                    date('Y-m-d H:i:s'),
                    count($ids),
                    $emqx->lastNode()
                );
                // 需要落库时在此写 MySQL / Redis，客户端本身不写文件、不落库
            } catch (\Throwable $e) {
                echo "emqx collect error: " . $e->getMessage() . "\n";
            }
        });
    }
}
```

在 `config/process.php` 的返回数组中追加一项（`count` 必须为 1，避免多进程重复采集）：

```php
return [
    // ... 原有 worker / monitor 配置保持不动

    'emqx-crontab' => [
        'handler'     => app\process\EmqxCrontab::class,
        'count'       => 1,
        'reloadable'  => false,
        'constructor' => [],
    ],
];
```

依赖安装（若未装）：

```bash
composer require workerman/crontab
```

---

## 7. 方法速查（v1.0.0 实际签名）

| 调用 | 说明 |
|---|---|
| `$emqx->ping()` | 健康检查，返回 bool，集群模式自动切入口 |
| `$emqx->isCluster()` | 是否配置了多入口 |
| `$emqx->lastNode()` | 最近一次请求实际命中哪个入口 |
| `clients()->all($filters, $limit)` | 全量客户端数组，自动翻页 |
| `clients()->ids($filters)` | 全量 clientid 数组（只返数组，不落库） |
| `clients()->onlineIds($filters)` | 全量在线 clientid |
| `clients()->get($clientId)` | 单个详情，不存在返回 `null` |
| `clients()->isOnline($clientId)` | 是否在线 |
| `clients()->subscriptions($clientId)` | 该客户端订阅列表 |
| `clients()->subscribe($clientId, $topic, $qos)` | 代客户端订阅 |
| `clients()->unsubscribe($clientId, $topic)` | 取消订阅 |
| `clients()->kickout($clientId)` | 踢下线 |
| `clients()->authInfo($clientId)` | 认证信息 |
| `publish()->message($topic, $payload, $qos, $retain)` | 发布单条消息 |
| `publish()->bulk($messages)` | 批量发布 |
| `cluster()->overview()` | 集群聚合：节点数、连接数、版本 |
| `cluster()->health()` | 各入口可用性与耗时 |
| `cluster()->poolStatus()` | 入口池状态与冷却情况 |
| `cluster()->clientDistribution()` | 各节点客户端分布 |
| `cluster()->nodes()` | 集群节点列表 |
| `cluster()->allNodeStats()` / `allNodeMetrics()` | 全部节点统计 / 指标 |
| `nodes()->all()` / `nodes()->get($node)` | 节点列表 / 单节点 |
| `stats()->overview()` / `stats()->metrics()` | 概览 / 指标 |
| `subscriptions()->byTopic($topic)` | 按主题反查订阅 |
| `$emqx->request($method, $path, $query, $body)` | 调用未封装的接口 |
| `$emqx->endpoints($group)` | 内置 293 条接口清单 |

---

## 8. 注意事项

1. **不要写死密钥**：`config/emqx.php` 只从 `.env` 取值，`.env` 必须进 `.gitignore`。
2. **单例只在单进程内有效**：Webman 多进程（`count > 1`）时每个进程各自持有客户端，集群入口的冷却状态不跨进程共享；对状态敏感的场景建议把 `strategy` 设为 `failover` 并把主入口固定为同一个。
3. **写操作不跨节点重放**：POST/PUT/DELETE/PATCH 遇到 5xx 不会切到另一节点，避免重复下发；只有 GET 会跨节点重试。
4. **401/403 不切换节点**：直接抛 `AuthenticationException`，说明 Key/Secret 不匹配，不要靠切入口掩盖。
5. **改完 `config/emqx.php` 要 reload**：`php start.php reload`（不重启业务连接）。
6. `clients()->all()` 默认按 `page_size` 自动翻页，1167 个 clientid 一次调用约 2 次 HTTP 请求，不要在外层再手写分页循环。
