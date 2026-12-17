<?php

namespace Cnhuzige\Emqx;

use Cnhuzige\Emqx\Api\Alarms;
use Cnhuzige\Emqx\Api\Cluster;
use Cnhuzige\Emqx\Api\Definitions;
use Cnhuzige\Emqx\Api\Banned;
use Cnhuzige\Emqx\Api\Clients;
use Cnhuzige\Emqx\Api\Nodes;
use Cnhuzige\Emqx\Api\Publish;
use Cnhuzige\Emqx\Api\Stats;
use Cnhuzige\Emqx\Api\Subscriptions;
use Cnhuzige\Emqx\Transport\HttpTransport;

/**
 * EMQX 5.x REST API 客户端（强制单例，唯一入口 EmqxClient::instance()）
 *
 * 构造函数已私有化，外部 `new EmqxClient(...)` 会直接抛 Error，只能通过静态工厂方法取实例。
 *
 * 单节点：
 *   $emqx = EmqxClient::instance(['base_url' => 'http://127.0.0.1:18083', 'api_key' => 'k', 'secret_key' => 's']);
 *
 * 集群（多入口，失败自动切换）：
 *   $emqx = EmqxClient::instance([
 *       'base_urls' => ['http://192.168.100.71:18083', 'http://192.168.100.72:18083', 'http://192.168.100.73:18083'],
 *       'strategy'  => 'failover',   // failover | round_robin | random
 *       'api_key'   => 'k',
 *       'secret_key'=> 's',
 *   ]);
 *
 *   $emqx->clients()->all();                 // 全量客户端数组（集群视图）
 *   $emqx->clients()->ids();                 // 全量 clientid 数组
 *   $emqx->clients()->get('868471086438227');// 单个客户端详情，不存在返回 null
 *   $emqx->publish()->message('a/b', 'hi');  // 发布消息
 *   $emqx->nodes()->all();                   // 节点列表
 *   $emqx->cluster()->overview();            // 集群总览（节点/连接/版本聚合）
 *   $emqx->cluster()->health();              // 各入口可用性与耗时
 *   $emqx->stats()->overview();              // 总览
 *
 * 常驻进程（Webman / Workerman / 队列）推荐直接 EmqxClient::instance()：
 * 不传参数即按 EmqxClient::configure() → config('emqx') → Config::fromEnv() 的顺序自动初始化单例；
 * 测试环境可用 EmqxClient::clearInstance() 重置。
 */
class EmqxClient
{
    /** @var Config */
    private $config;

    /** @var HttpTransport */
    private $transport;

    /** @var array<string, object> */
    private $apis = [];

    /** @var self|null */
    private static ?self $instance = null;

    /** @var array|Config|null configure() 注册的全局配置 */
    private static $globalConfig = null;

    /**
     * 注册全局配置（可选，优先级高于框架配置与环境变量）
     *
     * 适合在框架启动文件（Webman 的 config/bootstrap.php、Laravel 的 ServiceProvider 等）中一次性调用。
     * 调用后已创建的单例会被作废，下次 instance() 按新配置重建；传 null 表示撤销已注册的全局配置。
     *
     * 示例：
     *   EmqxClient::configure([
     *       'base_url'   => 'http://127.0.0.1:18083',
     *       'api_key'    => 'k',
     *       'secret_key' => 's',
     *   ]);
     *
     * @param array|Config|null $config EMQX 配置数组、Config 实例，或 null（撤销注册）
     * @return void
     * @throws \InvalidArgumentException 传入类型不合法时
     */
    public static function configure($config = null): void
    {
        if ($config !== null && !$config instanceof Config && !is_array($config)) {
            throw new \InvalidArgumentException(
                'EmqxClient::configure() expects an array or ' . Config::class . ', ' . gettype($config) . ' given'
            );
        }

        self::$globalConfig = $config;
        self::$instance     = null;
    }

    /**
     * 进程内单例工厂方法（唯一创建入口）
     *
     * 首次调用时决定配置来源，之后所有调用均返回同一实例，参数被忽略：
     *   1. 显式传入 $config（数组或 Config）——优先级最高，不做凭证校验，凭证错误由 EMQX 返回 401/403；
     *   2. 未传参时自动解析：configure() 注册的全局配置
     *      → 框架辅助函数 config('emqx')（Webman / Laravel 等）
     *      → Config::fromEnv()（EMQX_API_KEY / EMQX_SECRET_KEY / EMQX_BASE_URL / EMQX_BASE_URLS 等）。
     *
     * 自动解析出的 api_key / secret_key 均为空时抛 \RuntimeException，不会用空凭证静默构造客户端。
     *
     * 示例：
     *   // 方式一：.env 提供 EMQX_API_KEY / EMQX_SECRET_KEY / EMQX_BASE_URL(S)，业务代码无需任何配置
     *   $emqx = EmqxClient::instance();
     *
     *   // 方式二：框架 config/emqx.php 返回数组（Webman / Laravel），同样无需传参
     *   $emqx = EmqxClient::instance();
     *
     *   // 方式三：启动时先注册配置，业务代码再取单例
     *   EmqxClient::configure(['base_url' => 'http://127.0.0.1:18083', 'api_key' => 'k', 'secret_key' => 's']);
     *   $emqx = EmqxClient::instance();
     *
     *   // 方式四：显式传参（优先级最高，覆盖上面三种来源）
     *   $emqx = EmqxClient::instance(['base_url' => 'http://127.0.0.1:18083', 'api_key' => 'k', 'secret_key' => 's']);
     *
     *   // 后续业务代码直接复用同一实例
     *   $emqx->clients()->ids();
     *   $emqx->publish()->message('topic', 'hi');
     *
     * @param array|Config|null $config 显式配置，null 表示按优先级自动解析
     * @return self
     * @throws \RuntimeException 自动解析后仍无可用 api_key / secret_key 时
     */
    public static function instance($config = null): self
    {
        if (self::$instance !== null) {
            return self::$instance;
        }

        if ($config !== null) {
            self::$instance = new self($config);

            return self::$instance;
        }

        self::$instance = new self(self::resolveConfiguration());

        return self::$instance;
    }

    /**
     * 重置进程内单例（仅供测试环境使用）。
     * 清空后再次调用 instance() 将重新创建新客户端；configure() 注册的配置会保留。
     */
    public static function clearInstance(): void
    {
        self::$instance = null;
    }

    /**
     * 自动解析配置：configure() → config('emqx') → Config::fromEnv()
     *
     * @return array
     * @throws \RuntimeException 无可用 api_key / secret_key 时
     */
    private static function resolveConfiguration(): array
    {
        if (self::$globalConfig !== null) {
            $source = self::$globalConfig;
        } else {
            $source = self::frameworkConfiguration();
            if ($source === null) {
                $source = Config::fromEnv();
            }
        }

        $config = $source instanceof Config ? $source : new Config($source);
        self::assertCredentials($config);

        return self::toConfigArray($config);
    }

    /**
     * 读取框架辅助函数 config('emqx')（Webman / Laravel / ThinkPHP 等均提供）
     *
     * @return array|Config|null 未使用框架、未定义 emqx 配置或取值失败时返回 null
     */
    private static function frameworkConfiguration()
    {
        if (!function_exists('config')) {
            return null;
        }

        try {
            $config = \config('emqx');
        } catch (\Throwable $e) {
            return null;
        }

        if ($config instanceof Config) {
            return $config;
        }

        return is_array($config) && $config !== [] ? $config : null;
    }

    /**
     * 校验凭证，避免用空 api_key / secret_key 静默构造客户端
     *
     * @throws \RuntimeException
     */
    private static function assertCredentials(Config $config): void
    {
        if (trim($config->getApiKey()) !== '' && trim($config->getSecretKey()) !== '') {
            return;
        }

        throw new \RuntimeException(
            'EmqxClient::instance() 未能解析出可用的 EMQX 凭证（api_key 或 secret_key 为空）。请任选一种方式配置后重试：'
            . '1) 调用 EmqxClient::configure([...]) 注册全局配置；'
            . '2) 在框架配置目录提供 config/emqx.php 并返回配置数组（Webman / Laravel 经 config(\'emqx\') 读取）；'
            . '3) 设置环境变量 EMQX_API_KEY / EMQX_SECRET_KEY（可选 EMQX_BASE_URL / EMQX_BASE_URLS），由 Config::fromEnv() 读取。'
            . '也可继续显式传参：EmqxClient::instance($config)。'
        );
    }

    /**
     * Config 对象转回构造数组
     *
     * 单入口时才回填 base_url，多入口保持 base_urls 原样，避免默认入口混进集群池。
     */
    private static function toConfigArray(Config $config): array
    {
        $urls = $config->getBaseUrls();

        $array = [
            'base_urls'        => $urls,
            'api_key'          => $config->getApiKey(),
            'secret_key'       => $config->getSecretKey(),
            'timeout'          => $config->getTimeout(),
            'connect_timeout'  => $config->getConnectTimeout(),
            'retry'            => $config->getRetry(),
            'page_size'        => $config->getPageSize(),
            'strategy'         => $config->getStrategy(),
            'node_cooldown'    => $config->getNodeCooldown(),
            'cross_node_retry' => $config->isCrossNodeRetry(),
        ];

        if (count($urls) === 1) {
            $array['base_url'] = $urls[0];
        }

        return $array;
    }

    /**
     * 私有构造：外部无法实例化，唯一入口为 EmqxClient::instance()
     *
     * @param array|Config|null $config 配置数组或 Config 实例，null 表示全部使用默认值
     * @throws \InvalidArgumentException 配置类型不合法时
     */
    private function __construct($config = null)
    {
        if ($config !== null && !$config instanceof Config && !is_array($config)) {
            throw new \InvalidArgumentException(
                'EmqxClient expects an array or ' . Config::class . ', ' . gettype($config) . ' given'
            );
        }

        $this->config    = $config instanceof Config ? $config : new Config($config ?: []);
        $this->transport = new HttpTransport($this->config);
    }

    public function getConfig(): Config
    {
        return $this->config;
    }

    public function getTransport(): HttpTransport
    {
        return $this->transport;
    }

    /** 是否集群模式（配置了多个入口） */
    public function isCluster(): bool
    {
        return $this->transport->getPool()->isCluster();
    }

    /** 最近一次请求实际命中的入口 */
    public function lastNode(): string
    {
        return $this->transport->lastNode();
    }

    /** 集群管理与聚合 */
    public function cluster(): Cluster
    {
        return $this->api(Cluster::class);
    }

    /** 客户端相关 */
    public function clients(): Clients
    {
        return $this->api(Clients::class);
    }

    /** 订阅相关 */
    public function subscriptions(): Subscriptions
    {
        return $this->api(Subscriptions::class);
    }

    /** 消息发布 */
    public function publish(): Publish
    {
        return $this->api(Publish::class);
    }

    /** 节点相关 */
    public function nodes(): Nodes
    {
        return $this->api(Nodes::class);
    }

    /** 统计与监控 */
    public function stats(): Stats
    {
        return $this->api(Stats::class);
    }

    /** 告警 */
    public function alarms(): Alarms
    {
        return $this->api(Alarms::class);
    }

    /** 封禁 */
    public function banned(): Banned
    {
        return $this->api(Banned::class);
    }

    /**
     * 底层通用请求，用于调用本包未覆盖的接口
     *
     * @return array|null
     */
    public function request(string $method, string $path, array $query = [], $body = null, bool $allowNotFound = false): ?array
    {
        return $this->transport->request($method, $path, $query, $body, $allowNotFound);
    }

    /**
     * 列出全部接口定义（来自 EMQX swagger 自动生成）
     *
     * @param string|null $group 指定分组则只返回该组接口
     * @return array 每项形如 [group, method, path, path_params[], query_params[], has_body]
     */
    public function endpoints(?string $group = null): array
    {
        return $group === null ? Definitions::ENDPOINTS : Definitions::byGroup($group);
    }

    /**
     * 分组 -> 接口数量
     *
     * @return array<string, int> 数量降序
     */
    public function groups(): array
    {
        return Definitions::groupCount();
    }

    /**
     * 健康检查
     *
     * /api/v5/status 在 EMQX 中返回纯文本（emqx is running），非 JSON 时以 2xx 视为在线。
     * 集群模式下会自动切换入口。
     */
    public function ping(): bool
    {
        try {
            $resp = $this->transport->request('GET', 'api/v5/status');
        } catch (\Throwable $e) {
            return false;
        }

        if (!is_array($resp)) {
            return true;
        }
        if (isset($resp['status'])) {
            return in_array((string)$resp['status'], ['ok', 'running'], true);
        }

        return true;
    }

    /**
     * @template T
     * @param class-string<T> $class
     * @return T
     */
    private function api(string $class)
    {
        if (!isset($this->apis[$class])) {
            $this->apis[$class] = new $class($this->transport);
        }
        return $this->apis[$class];
    }
}
