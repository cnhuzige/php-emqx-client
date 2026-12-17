<?php

namespace Cnhuzige\Emqx\Api;

use Cnhuzige\Emqx\Transport\HttpTransport;

/**
 * API 分组基类
 */
abstract class AbstractApi
{
    /** @var HttpTransport */
    protected $transport;

    public function __construct(HttpTransport $transport)
    {
        $this->transport = $transport;
    }

    /**
     * 分页拉取全部数据
     *
     * EMQX 5.x 列表接口返回 { data: [...], meta: { page, limit, count, hasnext } }
     *
     * @param string $path
     * @param array  $query
     * @param int    $limit  每页条数
     * @param int    $maxPages 最大页数保护
     */
    protected function paginateAll(string $path, array $query = [], int $limit = 1000, int $maxPages = 1000): array
    {
        $page   = 1;
        $result = [];

        while ($page <= $maxPages) {
            $query['page']  = $page;
            $query['limit'] = $limit;

            $resp = $this->transport->request('GET', $path, $query);
            $rows = isset($resp['data']) && is_array($resp['data']) ? $resp['data'] : [];
            $result = array_merge($result, $rows);

            $hasNext = isset($resp['meta']['hasnext']) ? (bool)$resp['meta']['hasnext'] : false;
            if (!$hasNext || !$rows) {
                break;
            }
            $page++;
        }

        return $result;
    }
}
