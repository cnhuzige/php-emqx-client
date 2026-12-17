<?php

namespace Cnhuzige\Emqx\Api;

/**
 * 集群管理与集群级聚合
 *
 * 对应 /api/v5/cluster、/api/v5/cluster/topology、/api/v5/nodes
 * 以及对多入口的探测与逐节点聚合。
 */
class Cluster extends AbstractApi
{
    /** 集群配置信息 GET /cluster */
    public function info(): array
    {
        return (array)$this->transport->request('GET', 'api/v5/cluster', [], null, true);
    }

    /** 集群拓扑（core / replicant 连接关系）GET /cluster/topology */
    public function topology(): array
    {
        return (array)$this->transport->request('GET', 'api/v5/cluster/topology', [], null, true);
    }

    /** 各节点异步邀请执行状态 GET /cluster/invitation */
    public function invitation(): array
    {
        return (array)$this->transport->request('GET', 'api/v5/cluster/invitation', [], null, true);
    }

    /** 强制节点退群 DELETE /cluster/{node}/force_leave */
    public function forceLeave(string $node): bool
    {
        $this->transport->request('DELETE', 'api/v5/cluster/' . rawurlencode($node) . '/force_leave', [], null, true);
        return true;
    }

    /**
     * 邀请节点入群 PUT /cluster/{node}/invite
     *
     * @param string $node 目标节点名，如 emqx@192.168.100.72
     * @param array  $body 请求体，按 EMQX 版本要求传入
     */
    public function invite(string $node, array $body = []): array
    {
        return (array)$this->transport->request('PUT', 'api/v5/cluster/' . rawurlencode($node) . '/invite', [], $body);
    }

    /** 异步邀请节点入群 PUT /cluster/{node}/invite_async */
    public function inviteAsync(string $node): bool
    {
        $this->transport->request('PUT', 'api/v5/cluster/' . rawurlencode($node) . '/invite_async', [], null, true);
        return true;
    }

    /**
     * 集群全部节点 GET /nodes（任一节点均返回全集群视图）
     */
    public function nodes(): array
    {
        return (array)$this->transport->request('GET', 'api/v5/nodes');
    }

    /** 单节点运行统计 GET /nodes/{node}/stats */
    public function nodeStats(string $node): array
    {
        return (array)$this->transport->request('GET', 'api/v5/nodes/' . rawurlencode($node) . '/stats');
    }

    /** 单节点运行指标 GET /nodes/{node}/metrics */
    public function nodeMetrics(string $node): array
    {
        return (array)$this->transport->request('GET', 'api/v5/nodes/' . rawurlencode($node) . '/metrics');
    }

    /** 单节点当前监控快照 GET /monitor_current/nodes/{node} */
    public function nodeMonitor(string $node): array
    {
        return (array)$this->transport->request('GET', 'api/v5/monitor_current/nodes/' . rawurlencode($node));
    }

    /**
     * 集群总览：节点数、状态分布、连接数汇总、版本一致性
     *
     * 汇总项仅在该节点信息真实包含对应字段时才参与累加，不做字段猜测。
     *
     * @return array
     */
    public function overview(): array
    {
        $nodes    = $this->nodes();
        $status   = [];
        $versions = [];
        $editions = [];
        $sumKeys  = ['connections', 'live_connections', 'cluster_sessions', 'client_count', 'session_count', 'subscriptions'];
        $totals   = array_fill_keys($sumKeys, 0);
        $details  = [];

        foreach ($nodes as $item) {
            if (!is_array($item)) {
                continue;
            }

            $state            = isset($item['node_status']) ? (string)$item['node_status'] : 'unknown';
            $status[$state]   = isset($status[$state]) ? $status[$state] + 1 : 1;

            if (isset($item['version'])) {
                $versions[(string)$item['version']] = true;
            }
            if (isset($item['edition'])) {
                $editions[(string)$item['edition']] = true;
            }

            foreach ($sumKeys as $key) {
                if (isset($item[$key]) && is_numeric($item[$key])) {
                    $totals[$key] += (int)$item[$key];
                }
            }

            $details[] = [
                'node'             => isset($item['node']) ? (string)$item['node'] : null,
                'node_status'      => $state,
                'role'             => isset($item['role']) ? (string)$item['role'] : null,
                'version'          => isset($item['version']) ? (string)$item['version'] : null,
                'edition'          => isset($item['edition']) ? (string)$item['edition'] : null,
                'uptime'           => isset($item['uptime']) ? (int)$item['uptime'] : null,
                'connections'      => isset($item['connections']) ? (int)$item['connections'] : null,
                'live_connections' => isset($item['live_connections']) ? (int)$item['live_connections'] : null,
                'cluster_sessions' => isset($item['cluster_sessions']) ? (int)$item['cluster_sessions'] : null,
                'client_count'     => isset($item['client_count']) ? (int)$item['client_count'] : null,
            ];
        }

        $runningCount = isset($status['running']) ? $status['running'] : 0;

        return [
            'node_count'      => count($nodes),
            'running_count'   => $runningCount,
            'all_running'     => $runningCount > 0 && $runningCount === count($nodes),
            'status_count'    => $status,
            'totals'          => $totals,
            'versions'        => array_keys($versions),
            'editions'        => array_keys($editions),
            'nodes'           => $details,
            'fetched_from'    => $this->transport->lastNode(),
            'strategy'        => $this->transport->getPool()->getStrategy(),
            'entry_count'     => $this->transport->getPool()->count(),
        ];
    }

    /**
     * 各节点客户端分布（复用 Nodes 分组）
     *
     * @return array<string, int>
     */
    public function clientDistribution(): array
    {
        return (new Nodes($this->transport))->clientDistribution();
    }

    /**
     * 逐节点拉取运行统计
     *
     * @return array<string, array{ok: bool, data: array, error: string|null}>
     */
    public function allNodeStats(): array
    {
        return $this->forEachNode(function (string $node) {
            return $this->nodeStats($node);
        });
    }

    /**
     * 逐节点拉取运行指标
     *
     * @return array<string, array{ok: bool, data: array, error: string|null}>
     */
    public function allNodeMetrics(): array
    {
        return $this->forEachNode(function (string $node) {
            return $this->nodeMetrics($node);
        });
    }

    /**
     * 各入口健康探测（真实请求 /api/v5/nodes，含耗时）
     *
     * @return array{entries: array<string, array>, healthy: int, total: int, last_node: string}
     */
    public function health(): array
    {
        $entries = [];
        $healthy = 0;

        foreach ($this->transport->getPool()->all() as $url) {
            $start = microtime(true);
            try {
                $data = $this->transport->requestOn($url, 'GET', 'api/v5/nodes');
                $ms   = (int)round((microtime(true) - $start) * 1000);
                $healthy++;
                $entries[$url] = [
                    'ok'         => true,
                    'latency_ms' => $ms,
                    'node_count' => is_array($data) ? count($data) : 0,
                    'error'      => null,
                ];
            } catch (\Throwable $e) {
                $entries[$url] = [
                    'ok'         => false,
                    'latency_ms' => (int)round((microtime(true) - $start) * 1000),
                    'node_count' => 0,
                    'error'      => $e->getMessage(),
                ];
            }
        }

        return [
            'entries'   => $entries,
            'healthy'   => $healthy,
            'total'     => count($entries),
            'last_node' => $this->transport->lastNode(),
        ];
    }

    /** 配置的全部入口地址 */
    public function entries(): array
    {
        return $this->transport->getPool()->all();
    }

    /** 节点池当前状态（是否冷却、冷却时长） */
    public function poolStatus(): array
    {
        return $this->transport->getPool()->status();
    }

    /**
     * 对每个入口执行同一请求，返回逐入口结果
     *
     * 适合需要对照各节点数据的场景（如仅在单节点生效的接口）。
     *
     * @return array<string, array{ok: bool, data: array|null, error: string|null}>
     */
    public function broadcast(string $method, string $path, array $query = [], $body = null): array
    {
        return $this->transport->requestEach($method, $path, $query, $body);
    }

    /**
     * @param callable $fn function(string $node): array
     * @return array<string, array{ok: bool, data: array, error: string|null}>
     */
    private function forEachNode(callable $fn): array
    {
        $result = [];
        foreach ($this->nodes() as $item) {
            if (!is_array($item) || !isset($item['node'])) {
                continue;
            }
            $node = (string)$item['node'];
            try {
                $result[$node] = ['ok' => true, 'data' => (array)$fn($node), 'error' => null];
            } catch (\Throwable $e) {
                $result[$node] = ['ok' => false, 'data' => [], 'error' => $e->getMessage()];
            }
        }

        return $result;
    }
}
