<?php

namespace Cnhuzige\Emqx;

use Cnhuzige\Emqx\Api\Alarms;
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
 * 用法：
 *   $emqx = new EmqxClient(['base_url' => 'http://127.0.0.1:18083', 'api_key' => 'k', 'secret_key' => 's']);
 *
 *   $emqx->clients()->all();                 // 全量客户端数组
 *   $emqx->clients()->ids();                 // 全量 clientid 数组
 *   $emqx->clients()->get('868471086438227');// 单个客户端详情，不存在返回 null
 *   $emqx->publish()->message('a/b', 'hi');  // 发布消息
 *   $emqx->nodes()->all();                   // 节点列表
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

    /** 健康检查：/api/v5/status 返回 ok */
    public function ping(): bool
    {
        $resp = $this->transport->request('GET', 'api/v5/status');
        return is_array($resp) && isset($resp['status']) && $resp['status'] === 'ok';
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
