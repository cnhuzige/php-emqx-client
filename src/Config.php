<?php

namespace Cnhuzige\Emqx;

/**
 * EMQX 客户端配置
 *
 * 单节点：
 *   new Config(['base_url' => 'http://127.0.0.1:18083', 'api_key' => 'xxx', 'secret_key' => 'yyy']);
 *
 * 集群（多入口）：
 *   new Config([
 *       'base_urls'     => [
 *           'http://192.168.100.71:18083',
 *           'http://192.168.100.72:18083',
 *           'http://192.168.100.73:18083',
 *       ],
 *       'strategy'      => 'failover',  // failover | round_robin | random
 *       'node_cooldown' => 30,          // 节点连接失败后的冷却秒数
 *       'api_key'       => 'xxx',
 *       'secret_key'    => 'yyy',
 *   ]);
 *
 *   Config::fromEnv();   // EMQX_BASE_URLS / EMQX_BASE_URL / EMQX_API_KEY / EMQX_SECRET_KEY
 */
class Config
{
    const STRATEGY_FAILOVER    = 'failover';
    const STRATEGY_ROUND_ROBIN = 'round_robin';
    const STRATEGY_RANDOM      = 'random';

    /** @var string[] 入口地址列表，第一个为主入口 */
    private $baseUrls = [];

    /** @var string */
    private $apiKey;

    /** @var string */
    private $secretKey;

    /** @var float */
    private $timeout;

    /** @var float */
    private $connectTimeout;

    /** @var int */
    private $retry;

    /** @var int */
    private $pageSize;

    /** @var string failover|round_robin|random */
    private $strategy;

    /** @var int 节点失败冷却秒数 */
    private $nodeCooldown;

    /** @var bool 多入口时是否允许跨节点切换重试 */
    private $crossNodeRetry;

    public function __construct(array $config = [])
    {
        $given       = $config;
        $config      = array_merge([
            'base_url'         => 'http://127.0.0.1:18083',
            'base_urls'        => [],
            'api_key'          => '',
            'secret_key'       => '',
            'timeout'          => 30,
            'connect_timeout'  => 10,
            'retry'            => 1,
            'page_size'        => 1000,
            'strategy'         => self::STRATEGY_FAILOVER,
            'node_cooldown'    => 30,
            'cross_node_retry' => true,
        ], $config);

        $urls = $config['base_urls'];
        if (is_string($urls)) {
            $urls = preg_split('/[\s,;]+/', $urls, -1, PREG_SPLIT_NO_EMPTY);
        }
        $urls = is_array($urls) ? $urls : [];

        // 显式给出 base_urls 时，不再注入默认 base_url（避免默认 127.0.0.1 混入集群池）
        $explicitBaseUrl = isset($given['base_url']) && trim((string)$given['base_url']) !== '';
        if (!$urls || $explicitBaseUrl) {
            array_unshift($urls, $config['base_url']);
        }

        $this->baseUrls       = $this->normalizeUrls($urls);
        $this->apiKey         = (string)$config['api_key'];
        $this->secretKey      = (string)$config['secret_key'];
        $this->timeout        = (float)$config['timeout'];
        $this->connectTimeout = (float)$config['connect_timeout'];
        $this->retry          = max(0, (int)$config['retry']);
        $this->pageSize       = max(1, (int)$config['page_size']);
        $this->strategy       = $this->normalizeStrategy((string)$config['strategy']);
        $this->nodeCooldown   = max(0, (int)$config['node_cooldown']);
        $this->crossNodeRetry = (bool)$config['cross_node_retry'];
    }

    /** 从环境变量构造 */
    public static function fromEnv(): self
    {
        $config = [
            'api_key'       => getenv('EMQX_API_KEY') ?: '',
            'secret_key'    => getenv('EMQX_SECRET_KEY') ?: '',
            'timeout'       => getenv('EMQX_TIMEOUT') ?: 30,
            'retry'         => getenv('EMQX_RETRY') ?: 1,
            'strategy'      => getenv('EMQX_CLUSTER_STRATEGY') ?: self::STRATEGY_FAILOVER,
            'node_cooldown' => getenv('EMQX_NODE_COOLDOWN') ?: 30,
        ];

        $urls = getenv('EMQX_BASE_URLS');
        if ($urls !== false && trim((string)$urls) !== '') {
            $config['base_urls'] = (string)$urls;
        } else {
            $config['base_url'] = getenv('EMQX_BASE_URL') ?: 'http://127.0.0.1:18083';
        }

        return new static($config);
    }

    /**
     * @param array $urls
     * @return string[]
     */
    private function normalizeUrls(array $urls): array
    {
        $list = [];
        foreach ($urls as $url) {
            $url = rtrim(trim((string)$url), '/');
            if ($url === '' || in_array($url, $list, true)) {
                continue;
            }
            $list[] = $url;
        }

        return $list ?: ['http://127.0.0.1:18083'];
    }

    private function normalizeStrategy(string $strategy): string
    {
        $strategy = strtolower(trim($strategy));
        $valid    = [self::STRATEGY_FAILOVER, self::STRATEGY_ROUND_ROBIN, self::STRATEGY_RANDOM];

        return in_array($strategy, $valid, true) ? $strategy : self::STRATEGY_FAILOVER;
    }

    /** 主入口（第一个） */
    public function getBaseUrl(): string
    {
        return $this->baseUrls[0];
    }

    /**
     * 全部入口地址
     *
     * @return string[]
     */
    public function getBaseUrls(): array
    {
        return $this->baseUrls;
    }

    /** 是否配置了多个入口（集群模式） */
    public function isCluster(): bool
    {
        return count($this->baseUrls) > 1;
    }

    public function getStrategy(): string
    {
        return $this->strategy;
    }

    public function getNodeCooldown(): int
    {
        return $this->nodeCooldown;
    }

    public function isCrossNodeRetry(): bool
    {
        return $this->crossNodeRetry;
    }

    public function getApiKey(): string
    {
        return $this->apiKey;
    }

    public function getSecretKey(): string
    {
        return $this->secretKey;
    }

    public function getTimeout(): float
    {
        return $this->timeout;
    }

    public function getConnectTimeout(): float
    {
        return $this->connectTimeout;
    }

    public function getRetry(): int
    {
        return $this->retry;
    }

    public function getPageSize(): int
    {
        return $this->pageSize;
    }

    /** Basic 鉴权头，格式 base64(api_key:secret_key) */
    public function getAuthorizationHeader(): string
    {
        return 'Basic ' . base64_encode($this->apiKey . ':' . $this->secretKey);
    }

    public function toArray(): array
    {
        return [
            'base_url'         => $this->getBaseUrl(),
            'base_urls'        => $this->baseUrls,
            'strategy'         => $this->strategy,
            'node_cooldown'    => $this->nodeCooldown,
            'cross_node_retry' => $this->crossNodeRetry,
            'api_key'          => $this->apiKey,
            'secret_key'       => '***',
            'timeout'          => $this->timeout,
            'connect_timeout'  => $this->connectTimeout,
            'retry'            => $this->retry,
            'page_size'        => $this->pageSize,
        ];
    }
}
