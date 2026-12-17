<?php

namespace Cnhuzige\Emqx\Api;

/**
 * 订阅与主题
 *
 * 对应 /api/v5/subscriptions 与 /api/v5/topics
 */
class Subscriptions extends AbstractApi
{
    /** 分页查询订阅 */
    public function paginate(array $filters = []): array
    {
        return (array)$this->transport->request('GET', 'api/v5/subscriptions', $filters);
    }

    /** 全量订阅（自动翻页） */
    public function all(array $filters = [], ?int $limit = null): array
    {
        $limit = $limit ?: $this->transport->getConfig()->getPageSize();
        return $this->paginateAll('api/v5/subscriptions', $filters, $limit);
    }

    /** 指定客户端订阅列表（直接返回数组，客户端不存在返回空数组） */
    public function forClient(string $clientId): array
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

    /** 按主题过滤订阅 */
    public function byTopic(string $topic): array
    {
        return $this->all(['topic' => $topic]);
    }

    /** 主题列表 */
    public function topics(array $filters = []): array
    {
        return (array)$this->transport->request('GET', 'api/v5/topics', $filters);
    }

    /** 主题下的路由节点 */
    public function topicRoutes(string $topic): ?array
    {
        return $this->transport->request('GET', 'api/v5/topics/' . rawurlencode($topic), [], null, true);
    }
}
