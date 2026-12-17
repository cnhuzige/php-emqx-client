<?php

namespace Cnhuzige\Emqx\Transport;

use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\Exception\ConnectException;
use Cnhuzige\Emqx\Config;
use Cnhuzige\Emqx\Exception\AuthenticationException;
use Cnhuzige\Emqx\Exception\EmqxException;
use Cnhuzige\Emqx\Exception\NotFoundException;

/**
 * HTTP 传输层：统一处理鉴权、重试、JSON 编解码与错误映射
 *
 * 集群模式（配置多个 base_urls）下：
 *   - 按 strategy 选择入口；
 *   - 连接失败自动切换下一个入口（GET 遇 5xx 亦切换，写操作不重放）；
 *   - 失败入口进入冷却期，冷却结束自动恢复；
 *   - lastNode() 可查看实际命中的入口。
 */
class HttpTransport
{
    /** @var Config */
    private $config;

    /** @var GuzzleClient */
    private $http;

    /** @var NodePool */
    private $pool;

    public function __construct(Config $config, ?GuzzleClient $http = null)
    {
        $this->config = $config;
        $this->pool   = new NodePool(
            $config->getBaseUrls(),
            $config->getStrategy(),
            $config->getNodeCooldown()
        );

        $this->http = $http ?: new GuzzleClient([
            'timeout'         => $config->getTimeout(),
            'connect_timeout' => $config->getConnectTimeout(),
            'http_errors'     => false,
            'headers'         => [
                'Authorization' => $config->getAuthorizationHeader(),
                'Accept'        => 'application/json',
                'Content-Type'  => 'application/json',
            ],
        ]);
    }

    public function getConfig(): Config
    {
        return $this->config;
    }

    /** 集群入口节点池 */
    public function getPool(): NodePool
    {
        return $this->pool;
    }

    /** 最近一次请求命中的入口地址 */
    public function lastNode(): string
    {
        return $this->pool->lastUsed() ?: $this->pool->all()[0];
    }

    /**
     * 发起请求（集群模式下自动选入口 + 故障切换）
     *
     * @param string $method GET|POST|PUT|DELETE|PATCH
     * @param string $path   例如 api/v5/clients
     * @param array  $query  查询参数
     * @param mixed  $body   请求体，数组会自动 JSON 编码
     * @param bool   $allowNotFound 404 时是否返回 null 而不抛异常
     *
     * @return array|null 解析后的响应数据，204 等空响应返回 null
     */
    public function request(string $method, string $path, array $query = [], $body = null, bool $allowNotFound = false): ?array
    {
        $candidates = $this->pool->candidates();
        $rounds     = max(1, $this->config->getRetry() + 1);

        // 跨节点切换：单入口或显式关闭时不切换
        $switchable = $this->pool->isCluster() && $this->config->isCrossNodeRetry();
        $idempotent = strtoupper($method) === 'GET';

        $lastError = null;

        for ($round = 0; $round < $rounds; $round++) {
            $nodes = $round === 0 ? $candidates : $this->pool->candidates();

            foreach ($nodes as $index => $baseUrl) {
                try {
                    return $this->send($baseUrl, $method, $path, $query, $body, $allowNotFound);
                } catch (ConnectException $e) {
                    $this->pool->markFailure($baseUrl);
                    $lastError = $e;
                    if (!$switchable || $index === count($nodes) - 1) {
                        // 无更多节点可切换，交给下一轮退避重试
                        continue;
                    }
                } catch (EmqxException $e) {
                    // GET 且服务端 5xx，视为节点异常，尝试下一个入口
                    $status = $e->getHttpStatus();
                    if ($idempotent && $switchable && $status !== null && $status >= 500 && $index < count($nodes) - 1) {
                        $this->pool->markFailure($baseUrl);
                        $lastError = $e;
                        continue;
                    }
                    throw $e;
                }
            }

            if ($round < $rounds - 1) {
                usleep(200000 * ($round + 1));
            }
        }

        throw new EmqxException(
            'EMQX 连接失败：' . ($lastError ? $lastError->getMessage() : 'unknown'),
            null,
            0,
            null,
            $lastError
        );
    }

    /**
     * 指定入口发起请求（集群聚合、逐节点探测时使用）
     *
     * @return array|null
     */
    public function requestOn(string $baseUrl, string $method, string $path, array $query = [], $body = null, bool $allowNotFound = false): ?array
    {
        $baseUrl = rtrim(trim($baseUrl), '/');
        try {
            return $this->send($baseUrl, $method, $path, $query, $body, $allowNotFound);
        } catch (ConnectException $e) {
            $this->pool->markFailure($baseUrl);
            throw new EmqxException('EMQX 连接失败：' . $e->getMessage(), null, 0, null, $e);
        }
    }

    /**
     * 对全部入口顺序执行同一请求
     *
     * @param callable|null $onResult 可选回调 function(string $url, array|null $data, ?\Throwable $e)
     * @return array<string, array> 入口 => ['ok'=>bool, 'data'=>array|null, 'error'=>string|null]
     */
    public function requestEach(string $method, string $path, array $query = [], $body = null, ?callable $onResult = null): array
    {
        $result = [];
        foreach ($this->pool->all() as $baseUrl) {
            try {
                $data = $this->requestOn($baseUrl, $method, $path, $query, $body);
                $result[$baseUrl] = ['ok' => true, 'data' => $data, 'error' => null];
                if ($onResult) {
                    $onResult($baseUrl, $data, null);
                }
            } catch (\Throwable $e) {
                $result[$baseUrl] = ['ok' => false, 'data' => null, 'error' => $e->getMessage()];
                if ($onResult) {
                    $onResult($baseUrl, null, $e);
                }
            }
        }

        return $result;
    }

    /**
     * @return array|null
     */
    private function send(string $baseUrl, string $method, string $path, array $query, $body, bool $allowNotFound): ?array
    {
        $options = [];
        if ($query) {
            $options['query'] = $query;
        }
        if ($body !== null) {
            $options['json'] = $body;
        }

        $url      = rtrim($baseUrl, '/') . '/' . ltrim($path, '/');
        $response = $this->http->request($method, $url, $options);
        $data     = $this->parse($response->getStatusCode(), (string)$response->getBody(), $allowNotFound);

        $this->pool->markSuccess($baseUrl);

        return $data;
    }

    /**
     * @return array|null
     */
    private function parse(int $status, string $raw, bool $allowNotFound): ?array
    {
        $data = null;
        if ($raw !== '') {
            $decoded = json_decode($raw, true);
            $data = json_last_error() === JSON_ERROR_NONE ? $decoded : null;
        }

        if ($status >= 200 && $status < 300) {
            return $data;
        }

        $code    = is_array($data) && isset($data['code']) ? (string)$data['code'] : null;
        $message = is_array($data) && isset($data['message']) ? (string)$data['message'] : ('HTTP ' . $status);

        if ($status === 404) {
            if ($allowNotFound) {
                return null;
            }
            throw new NotFoundException($message, $code, $status, $raw);
        }

        if ($status === 401 || $status === 403) {
            throw new AuthenticationException($message, $code, $status, $raw);
        }

        throw new EmqxException($message, $code, $status, $raw);
    }
}
