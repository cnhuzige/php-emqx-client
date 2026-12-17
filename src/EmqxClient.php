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
 * EMQX 5.x REST API 客户端（统一入口）
 *
 * 单节点：
 *   $emqx = new EmqxClient(['base_url' => 'http://127.0.0.1:18083', 'api_key' => 'k', 'secret_key' => 's']);
 *
 * 集群（多入口，失败自动切换）：
 *   $emqx = new EmqxClient([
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

    /**
     * 进程内单例工厂方法（与原有 new 用法完全兼容）
     *
     * 首次调用时，若传入 $config 则按该配置构建完整客户端（含 HttpTransport），
     * 之后所有调用均返回同一个实例，$config 参数被忽略。
     * 若尚未初始化且未传入配置，抛出 \InvalidArgumentException。
     *
     * 示例：
     *   // 初始化（仅第一次需要配置）
     *   $emqx = EmqxClient::instance([
     *       'base_url' => 'http://127.0.0.1:18083',
     *       'api_key'  => 'k',
     *       'secret_key' => 's',
     *   ]);
     *
     *   // 后续业务代码直接使用同一实例即可
     *   $emqx->clients()->ids();
     *   $emqx->publish()->message('topic', 'hi');
     */
    public static function instance(?array $config = null): self
    {
        if (self::$instance === null && $config === null) {
            throw new \InvalidArgumentException(
                'EmqxClient::instance() must be called with configuration on the first invocation, e.g. EmqxClient::instance(["base_url" => "http://127.0.0.1:18083", "api_key" => "k", "secret_key" => "s"])'
            );
        }

        if (self::$instance === null) {
            self::$instance = new self($config);
        }

        return self::$instance;
    }

    /**
     * 重置进程内单例（仅供测试环境使用）。
     * 清空后再次调用 instance() 将重新创建新客户端。
     */
    public static function clearInstance(): void
    {
        self::$instance = null;
    }

    public function __construct(?array $config = null, ?HttpTransport $transport = null)
    {
        $this->config    = $config instanceof Config ? $config : new Config($config ?: []);
        $this->transport = $transport ?: new HttpTransport($this->config);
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
