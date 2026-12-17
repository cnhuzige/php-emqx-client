<?php

namespace Cnhuzige\Emqx\Api;

/**
 * 封禁管理
 *
 * 对应 /api/v5/banned
 */
class Banned extends AbstractApi
{
    /** 封禁列表 */
    public function all(array $filters = []): array
    {
        $resp = $this->transport->request('GET', 'api/v5/banned', $filters);
        return isset($resp['data']) && is_array($resp['data']) ? $resp['data'] : (array)$resp;
    }

    /**
     * 添加封禁
     *
     * @param string $who  封禁对象：clientid | username | peerhost
     * @param string $value 取值
     * @param int    $seconds 封禁时长（秒）
     * @param string $reason
     * @param string $as 指定为 clientid / username / peerhost
     */
    public function ban(string $who, string $value, int $seconds = 300, string $reason = 'manual', string $as = 'clientid'): bool
    {
        $body = [
            'as'      => $as,
            'who'     => $value,
            'reason'  => $reason,
            'by'      => 'rest_api',
            'at'      => date('Y-m-d\TH:i:s'),
            'until'   => date('Y-m-d\TH:i:s', time() + $seconds),
        ];

        $this->transport->request('POST', 'api/v5/banned', [], $body);
        return true;
    }

    /** 解除封禁 */
    public function unban(string $who, string $value, string $as = 'clientid'): bool
    {
        $this->transport->request('DELETE', 'api/v5/banned', [
            'as'  => $as,
            'who' => $value,
        ]);
        return true;
    }
}
