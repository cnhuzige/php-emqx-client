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
 * EMQX 5.x REST API 客户端（强制单例 + 静态直调，唯一实例入口 EmqxClient::instance()）
 *
 * 构造函数已私有化，外部 `new EmqxClient(...)` 会直接抛 Error。
 * 业务代码可直接静态调用 API（__callStatic 自动转发到单例），无需先取实例。
 *
 * 实现说明：PHP 的 __callStatic() 只在目标方法不存在或不可访问时才会触发，
 * 因此 clients()、publish() 等 API 方法声明为 protected —— 类外静态调用走 __callStatic()，
 * 类外实例调用走 __call()，两者落到同一份实现，`EmqxClient::clients()` 与 `$client->clients()` 都可用。
 *
 * 单节点（首次静态调用即自动初始化单例）：
 *   EmqxClient::configure(['base_url' => 'http://127.0.0.1:18083', 'api_key' => 'k', 'secret_key' => 's']);
 *
 *   EmqxClient::clients()->all();                  // 全量客户端数组（集群视图）
 *   EmqxClient::clients()->ids();                  // 全量 clientid 数组
 *   EmqxClient::clients()->get('868471086438227'); // 单个客户端详情，不存在返回 null
 *   EmqxClient::publish()->message('a/b', 'hi');   // 发布消息
 *   EmqxClient::nodes()->all();                    // 节点列表
 *   EmqxClient::cluster()->overview();             // 集群总览（节点/连接/版本聚合）
 *   EmqxClient::cluster()->health();               // 各入口可用性与耗时
 *   EmqxClient::stats()->overview();               // 总览
 *   EmqxClient::ping();                            // 健康检查
 *   EmqxClient::request('GET', 'api/v5/nodes');    // 未覆盖接口的通用请求
 *
 * 集群（多入口，失败自动切换）在启动时一次性配置即可，后续调用方式相同：
 *   EmqxClient::configure([
 *       'base_urls' => ['http://192.168.100.71:18083', 'http://192.168.100.72:18083', 'http://192.168.100.73:18083'],
 *       'strategy'  => 'failover',   // failover | round_robin | random
 *       'api_key'   => 'k',
 *       'secret_key'=> 's',
 *   ]);
 *
 * 常驻进程（Webman / Workerman / 队列）无需任何显式初始化：
 * 静态调用时按 EmqxClient::configure() → config('emqx') → Config::fromEnv() 的顺序自动初始化单例；
 * 框架集成（如 Laravel 的 ServiceProvider 注册容器单例）仍使用 EmqxClient::instance()，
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
     *   // 后续业务代码可直接静态调用，无需持有实例
     *   EmqxClient::clients()->ids();
     *   EmqxClient::publish()->message('topic', 'hi');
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
     * 不允许被静态代理转发的名字（小写）
     *
     * 覆盖自身静态入口、构造/析构等魔术方法与内部私有方法，避免递归转发或绕过封装。
     *
     * @var string[]
     */
    private const STATIC_PROXY_RESERVED = [
        'instance',
        'configure',
        'clearinstance',
        'resolveconfiguration',
        'frameworkconfiguration',
        'assertcredentials',
        'toconfigarray',
        'api',
    ];

    /**
     * 静态调用代理：把未定义的静态方法转发到单例的公开实例方法
     *
     * 业务代码无需再显式取实例，可直接静态调用 API：
     *   EmqxClient::clients()->ids();
     *   EmqxClient::publish()->message('a/b', 'hi');
     *   EmqxClient::cluster()->overview();
     *   EmqxClient::ping();
     *   EmqxClient::request('GET', 'api/v5/nodes');
     *
     * 首次静态调用即自动初始化单例，配置来源与 EmqxClient::instance() 完全一致
     * （configure() → config('emqx') → Config::fromEnv()），自动解析不到凭证时抛 \RuntimeException。
     *
     * 未知方法、非公开方法、静态方法以及 instance()/configure()/clearInstance() 等内部入口一律拒绝转发。
     *
     * @param string $name      被调用的静态方法名
     * @param array  $arguments 调用参数
     * @return mixed 被转发实例方法的返回值
     * @throws \BadMethodCallException 方法不存在或不允许通过静态代理调用时
     */
    public static function __callStatic(string $name, array $arguments)
    {
        $lower = strtolower($name);

        if (strpos($lower, '__') === 0 || in_array($lower, self::STATIC_PROXY_RESERVED, true)) {
            throw new \BadMethodCallException(sprintf(
                'EmqxClient::%s() 不允许通过静态代理调用。请直接使用 EmqxClient::instance() / configure() / clearInstance() 等公开静态入口。',
                $name
            ));
        }

        // 先校验方法本身，避免未知方法触发单例初始化（无凭证时的 RuntimeException 会掩盖真实错误）
        if (!method_exists(self::class, $name)) {
            throw new \BadMethodCallException(sprintf(
                'EmqxClient::%s() 不存在：单例上没有名为 %s() 的公开实例方法。可用的静态直调方法包括 clients()、publish()、cluster()、nodes()、stats()、alarms()、banned()、subscriptions()、ping()、request() 等。',
                $name,
                $name
            ));
        }

        $method = new \ReflectionMethod(self::class, $name);

        if ($method->isPrivate() || $method->isStatic() || $method->isAbstract()) {
            throw new \BadMethodCallException(sprintf(
                'EmqxClient::%s() 不允许通过静态代理调用：%s() 不是可外部调用的 API 方法。',
                $name,
                $name
            ));
        }

        return self::instance()->{$name}(...$arguments);
    }

    /**
     * 实例调用代理：$client->clients() 与 EmqxClient::clients() 行为完全一致
     *
     * PHP 语义限制：__callStatic() 只在目标方法不存在或不可访问时才会被触发，
     * 所以 API 实例方法统一声明为 protected —— 类外静态调用命中 __callStatic()，
     * 类外实例调用命中 __call()，两者最终都落到同一份 protected 实现上。
     * 对调用方而言，$client->clients() 与 EmqxClient::clients() 写法都不变。
     *
     * @param string $name      被调用的实例方法名
     * @param array  $arguments 调用参数
     * @return mixed 被转发实例方法的返回值
     * @throws \BadMethodCallException 方法不存在或不允许外部调用时
     */
    public function __call(string $name, array $arguments)
    {
        $lower = strtolower($name);

        if (strpos($lower, '__') === 0 || in_array($lower, self::STATIC_PROXY_RESERVED, true)) {
            throw new \BadMethodCallException(sprintf(
                'EmqxClient->%s() 不允许调用。请使用 EmqxClient::instance() / configure() / clearInstance() 等公开静态入口。',
                $name
            ));
        }

        if (!method_exists($this, $name)) {
            throw new \BadMethodCallException(sprintf(
                'EmqxClient->%s() 不存在：没有名为 %s() 的公开 API 方法。可用的方法包括 clients()、publish()、cluster()、nodes()、stats()、alarms()、banned()、subscriptions()、endpoints()、groups()、ping()、request()、isCluster()、lastNode()、getConfig()、getTransport()。',
                $name,
                $name
            ));
        }

        $method = new \ReflectionMethod($this, $name);

        if ($method->isPrivate() || $method->isStatic() || $method->isAbstract()) {
            throw new \BadMethodCallException(sprintf(
                'EmqxClient->%s() 不允许调用：%s() 不是可外部调用的 API 方法。',
                $name,
                $name
            ));
        }

        return $this->{$name}(...$arguments);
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

    protected function getConfig(): Config
    {
        return $this->config;
    }

    protected function getTransport(): HttpTransport
    {
        return $this->transport;
    }

    /** 是否集群模式（配置了多个入口） */
    protected function isCluster(): bool
    {
        return $this->transport->getPool()->isCluster();
    }

    /** 最近一次请求实际命中的入口 */
    protected function lastNode(): string
    {
        return $this->transport->lastNode();
    }

    /** 集群管理与聚合 */
    protected function cluster(): Cluster
    {
        return $this->api(Cluster::class);
    }

    /** 客户端相关 */
    protected function clients(): Clients
    {
        return $this->api(Clients::class);
    }

    /** 订阅相关 */
    protected function subscriptions(): Subscriptions
    {
        return $this->api(Subscriptions::class);
    }

    /** 消息发布 */
    protected function publish(): Publish
    {
        return $this->api(Publish::class);
    }

    /** 节点相关 */
    protected function nodes(): Nodes
    {
        return $this->api(Nodes::class);
    }

    /** 统计与监控 */
    protected function stats(): Stats
    {
        return $this->api(Stats::class);
    }

    /** 告警 */
    protected function alarms(): Alarms
    {
        return $this->api(Alarms::class);
    }

    /** 封禁 */
    protected function banned(): Banned
    {
        return $this->api(Banned::class);
    }

    /**
     * 底层通用请求，用于调用本包未覆盖的接口
     *
     * @return array|null
     */
    protected function request(string $method, string $path, array $query = [], $body = null, bool $allowNotFound = false): ?array
    {
        return $this->transport->request($method, $path, $query, $body, $allowNotFound);
    }

    /**
     * 列出全部接口定义（来自 EMQX swagger 自动生成）
     *
     * @param string|null $group 指定分组则只返回该组接口
     * @return array 每项形如 [group, method, path, path_params[], query_params[], has_body]
     */
    protected function endpoints(?string $group = null): array
    {
        return $group === null ? Definitions::ENDPOINTS : Definitions::byGroup($group);
    }

    /**
     * 分组 -> 接口数量
     *
     * @return array<string, int> 数量降序
     */
    protected function groups(): array
    {
        return Definitions::groupCount();
    }

    /**
     * 健康检查
     *
     * /api/v5/status 在 EMQX 中返回纯文本（emqx is running），非 JSON 时以 2xx 视为在线。
     * 集群模式下会自动切换入口。
     */
    protected function ping(): bool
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
