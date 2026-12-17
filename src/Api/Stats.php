<?php

namespace Cnhuzige\Emqx\Api;

/**
 * 统计与监控
 *
 * 对应 /api/v5/stats /api/v5/metrics /api/v5/monitor /api/v5/monitor_current
 */
class Stats extends AbstractApi
{
    /** 集群统计 */
    public function stats(): array
    {
        return (array)$this->transport->request('GET', 'api/v5/stats');
    }

    /** 集群指标 */
    public function metrics(): array
    {
        return (array)$this->transport->request('GET', 'api/v5/metrics');
    }

    /** 当前监控快照 */
    public function monitorCurrent(): array
    {
        return (array)$this->transport->request('GET', 'api/v5/monitor_current');
    }

    /** 监控历史 */
    public function monitor(array $filters = []): array
    {
        return (array)$this->transport->request('GET', 'api/v5/monitor', $filters);
    }

    /**
     * 总览：统计 + 指标合并
     */
    public function overview(): array
    {
        $stats   = $this->stats();
        $metrics = [];
        try {
            $metrics = $this->metrics();
        } catch (\Throwable $e) {
            // 指标接口失败不影响统计结果
        }

        return [
            'stats'   => $stats,
            'metrics' => $metrics,
        ];
    }
}
