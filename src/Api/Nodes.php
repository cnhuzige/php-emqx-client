<?php

namespace Cnhuzige\Emqx\Api;

/**
 * 集群节点
 *
 * 对应 /api/v5/nodes
 */
class Nodes extends AbstractApi
{
    /** 节点列表 */
    public function all(): array
    {
        return (array)$this->transport->request('GET', 'api/v5/nodes');
    }

    /** 单节点信息 */
    public function get(string $node): ?array
    {
        return $this->transport->request('GET', 'api/v5/nodes/' . rawurlencode($node), [], null, true);
    }

    /** 节点统计 */
    public function stats(string $node): array
    {
        return (array)$this->transport->request('GET', 'api/v5/nodes/' . rawurlencode($node) . '/stats');
    }

    /** 节点指标 */
    public function metrics(string $node): array
    {
        return (array)$this->transport->request('GET', 'api/v5/nodes/' . rawurlencode($node) . '/metrics');
    }

    /**
     * 各节点客户端数量分布
     *
     * @return array<string, int> [ 'emqx@node1' => 324, ... ]
     */
    public function clientDistribution(): array
    {
        $result = [];
        foreach ($this->all() as $node) {
            $name = isset($node['node']) ? (string)$node['node'] : null;
            if ($name === null) {
                continue;
            }
            $result[$name] = isset($node['client_count']) ? (int)$node['client_count'] : 0;
        }
        return $result;
    }
}
