<?php

namespace Cnhuzige\Emqx;

/**
 * EMQX 客户端配置
 *
 * 用法：
 *   new Config(['base_url' => 'http://127.0.0.1:18083', 'api_key' => 'xxx', 'secret_key' => 'yyy']);
 *   Config::fromEnv();   // 读取 EMQX_BASE_URL / EMQX_API_KEY / EMQX_SECRET_KEY
 */
class Config
{
    /** @var string */
    private $baseUrl;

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

    public function __construct(array $config = [])
    {
        $config = array_merge([
            'base_url'        => 'http://127.0.0.1:18083',
            'api_key'         => '',
            'secret_key'      => '',
            'timeout'         => 30,
            'connect_timeout' => 10,
            'retry'           => 1,
            'page_size'       => 1000,
        ], $config);

        $this->baseUrl        = rtrim((string)$config['base_url'], '/');
        $this->apiKey         = (string)$config['api_key'];
        $this->secretKey      = (string)$config['secret_key'];
        $this->timeout        = (float)$config['timeout'];
        $this->connectTimeout = (float)$config['connect_timeout'];
        $this->retry          = max(0, (int)$config['retry']);
        $this->pageSize       = max(1, (int)$config['page_size']);
    }

    /** 从环境变量构造 */
    public static function fromEnv(): self
    {
        return new static([
            'base_url'   => getenv('EMQX_BASE_URL') ?: 'http://127.0.0.1:18083',
            'api_key'    => getenv('EMQX_API_KEY') ?: '',
            'secret_key' => getenv('EMQX_SECRET_KEY') ?: '',
            'timeout'    => getenv('EMQX_TIMEOUT') ?: 30,
            'retry'      => getenv('EMQX_RETRY') ?: 1,
        ]);
    }

    public function getBaseUrl(): string
    {
        return $this->baseUrl;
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
            'base_url'        => $this->baseUrl,
            'api_key'         => $this->apiKey,
            'secret_key'      => '***',
            'timeout'         => $this->timeout,
            'connect_timeout' => $this->connectTimeout,
            'retry'           => $this->retry,
            'page_size'       => $this->pageSize,
        ];
    }
}
