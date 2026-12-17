<?php

namespace Cnhuzige\Emqx\Transport;

use Cnhuzige\Emqx\Config;

/**
 * 集群入口节点池
 *
 * 负责多入口地址的排序、轮询与故障冷却：
 *   - failover    : 固定优先第一个可用入口，失败后顺延到下一个
 *   - round_robin : 每次请求轮转下一个入口，分散压力
 *   - random      : 随机入口
 * 连接失败的入口进入冷却期（node_cooldown 秒），冷却期内不被优先选中。
 */
class NodePool
{
    /** @var string[] */
    private $urls = [];

    /** @var string */
    private $strategy;

    /** @var int */
    private $cooldown;

    /** @var array<string, int> url => 最近一次失败时间戳 */
    private $failedAt = [];

    /** @var int */
    private $cursor = 0;

    /** @var string|null */
    private $lastUsed;

    public function __construct(array $urls, string $strategy = Config::STRATEGY_FAILOVER, int $cooldown = 30)
    {
        foreach ($urls as $url) {
            $url = rtrim(trim((string)$url), '/');
            if ($url !== '' && !in_array($url, $this->urls, true)) {
                $this->urls[] = $url;
            }
        }
        if (!$this->urls) {
            $this->urls = ['http://127.0.0.1:18083'];
        }
        $this->strategy = $strategy;
        $this->cooldown = max(0, $cooldown);
    }

    /**
     * @return string[]
     */
    public function all(): array
    {
        return $this->urls;
    }

    public function count(): int
    {
        return count($this->urls);
    }

    public function isCluster(): bool
    {
        return count($this->urls) > 1;
    }

    public function getStrategy(): string
    {
        return $this->strategy;
    }

    public function getCooldown(): int
    {
        return $this->cooldown;
    }

    /** 最近一次实际使用的入口 */
    public function lastUsed(): ?string
    {
        return $this->lastUsed;
    }

    public function setLastUsed(string $url): void
    {
        $this->lastUsed = $url;
    }

    /** 是否处于冷却期 */
    public function isDown(string $url): bool
    {
        if (!isset($this->failedAt[$url])) {
            return false;
        }
        if ($this->cooldown <= 0) {
            return false;
        }

        return (time() - $this->failedAt[$url]) < $this->cooldown;
    }

    public function markSuccess(string $url): void
    {
        unset($this->failedAt[$url]);
        $this->lastUsed = $url;
    }

    public function markFailure(string $url): void
    {
        $this->failedAt[$url] = time();
    }

    /**
     * 本次请求的候选入口（有序）
     *
     * 冷却中的入口被排到最后；全部冷却时仍返回全部，保证可用性优先。
     *
     * @return string[]
     */
    public function candidates(): array
    {
        $healthy = [];
        $down    = [];
        foreach ($this->urls as $url) {
            if ($this->isDown($url)) {
                $down[] = $url;
            } else {
                $healthy[] = $url;
            }
        }

        $healthy = $this->order($healthy);
        if (!$healthy) {
            // 全部冷却：强制尝试，按策略排序
            return $this->order($down);
        }

        return array_merge($healthy, $this->order($down));
    }

    /** 轮转取下一个入口（供需要主动分流时使用） */
    public function next(): string
    {
        $list = $this->candidates();
        $url  = $list[0] ?? $this->urls[0];
        if ($this->strategy === Config::STRATEGY_ROUND_ROBIN) {
            $this->cursor = ($this->cursor + 1) % max(1, count($this->urls));
        }

        return $url;
    }

    /**
     * @param string[] $urls
     * @return string[]
     */
    private function order(array $urls): array
    {
        if (count($urls) < 2) {
            return $urls;
        }

        if ($this->strategy === Config::STRATEGY_RANDOM) {
            shuffle($urls);
            return $urls;
        }

        if ($this->strategy === Config::STRATEGY_ROUND_ROBIN) {
            $offset = $this->cursor % count($urls);
            return array_merge(array_slice($urls, $offset), array_slice($urls, 0, $offset));
        }

        return $urls;
    }

    /**
     * 节点池状态快照
     *
     * @return array<string, array{down: bool, down_for: int}>
     */
    public function status(): array
    {
        $result = [];
        foreach ($this->urls as $url) {
            $result[$url] = [
                'down'     => $this->isDown($url),
                'down_for' => isset($this->failedAt[$url]) ? max(0, time() - $this->failedAt[$url]) : 0,
            ];
        }

        return $result;
    }
}
