<?php

namespace Cnhuzige\Emqx\Api;

/**
 * 告警
 *
 * 对应 /api/v5/alarms
 */
class Alarms extends AbstractApi
{
    /** 当前告警列表 */
    public function all(array $filters = []): array
    {
        $resp = $this->transport->request('GET', 'api/v5/alarms', $filters);
        return isset($resp['data']) && is_array($resp['data']) ? $resp['data'] : (array)$resp;
    }

    /** 历史告警 */
    public function history(array $filters = []): array
    {
        $resp = $this->transport->request('GET', 'api/v5/alarms', array_merge($filters, ['activated' => 'false']));
        return isset($resp['data']) && is_array($resp['data']) ? $resp['data'] : (array)$resp;
    }

    /** 清除全部告警 */
    public function clear(): bool
    {
        $this->transport->request('DELETE', 'api/v5/alarms');
        return true;
    }
}
