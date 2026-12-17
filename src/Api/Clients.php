<?php

namespace Cnhuzige\Emqx\Api;

/**
 * 客户端管理
 *
 * 对应 /api/v5/clients
 */
class Clients extends AbstractApi
{
    /**
     * 分页查询客户端
     *
     * @param array $filters 支持 node / username / clientid / conn_state / ip_address / proto_name / limit / page 等
     */
    public function paginate(array $filters = []): array
    {
        return (array)$this->transport->request('GET', 'api/v5/clients', $filters);
    }

    /**
     * 拉取全量客户端（自动翻页）
     */
    public function all(array $filters = [], ?int $limit = null): array
    {
        $limit = $limit ?: $this->transport->getConfig()->getPageSize();
        return $this->paginateAll('api/v5/clients', $filters, $limit);
    }

    /**
     * 全量 clientid 列表
     */
    public function ids(array $filters = []): array
    {
        return array_values(array_filter(array_map(static function ($row) {
            return isset($row['clientid']) ? $row['clientid'] : null;
        }, $this->all($filters))));
    }

    /**
     * 全量在线 clientid 列表
     */
    public function onlineIds(array $filters = []): array
    {
        $filters['conn_state'] = 'connected';
        return $this->ids($filters);
    }

    /**
     * 单个客户端详情
     *
     * @return array|null 不存在返回 null
     */
    public function get(string $clientId): ?array
    {
        return $this->transport->request(
            'GET',
            'api/v5/clients/' . rawurlencode($clientId),
            [],
            null,
            true
        );
    }

    /** 判断客户端是否在线 */
    public function isOnline(string $clientId): bool
    {
        $client = $this->get($clientId);
        return is_array($client) && !empty($client['connected']);
    }

    /** 踢下线 */
    public function kickout(string $clientId): bool
    {
        $this->transport->request('DELETE', 'api/v5/clients/' . rawurlencode($clientId));
        return true;
    }

    /**
     * 批量踢下线
     *
     * @param string[] $clientIds
     */
    public function kickoutBatch(array $clientIds): bool
    {
        if (!$clientIds) {
            return true;
        }
        $this->transport->request('POST', 'api/v5/clients/kickout/bulk', [], array_values($clientIds));
        return true;
    }

    /** 客户端订阅列表 */
    public function subscriptions(string $clientId): array
    {
        $resp = $this->transport->request(
            'GET',
            'api/v5/clients/' . rawurlencode($clientId) . '/subscriptions',
            [],
            null,
            true
        );
        if ($resp === null) {
            return [];
        }
        return isset($resp['data']) && is_array($resp['data']) ? $resp['data'] : (array)$resp;
    }

    /** 代客户端订阅主题 */
    public function subscribe(string $clientId, string $topic, int $qos = 0): bool
    {
        $this->transport->request('POST', 'api/v5/clients/' . rawurlencode($clientId) . '/subscribe', [], [
            'topic' => $topic,
            'qos'   => $qos,
        ]);
        return true;
    }

    /** 代客户端取消订阅 */
    public function unsubscribe(string $clientId, string $topic): bool
    {
        $this->transport->request('POST', 'api/v5/clients/' . rawurlencode($clientId) . '/unsubscribe', [], [
            'topic' => $topic,
        ]);
        return true;
    }

    /** 客户端认证信息 */
    public function authInfo(string $clientId): ?array
    {
        return $this->transport->request('GET', 'api/v5/clients/' . rawurlencode($clientId) . '/authn', [], null, true);
    }
}
