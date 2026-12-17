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
 */
class HttpTransport
{
    /** @var Config */
    private $config;

    /** @var GuzzleClient */
    private $http;

    public function __construct(Config $config, ?GuzzleClient $http = null)
    {
        $this->config = $config;
        $this->http   = $http ?: new GuzzleClient([
            'base_uri'        => $config->getBaseUrl() . '/',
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

    /**
     * 发起请求
     *
     * @param string $method GET|POST|PUT|DELETE
     * @param string $path   例如 api/v5/clients
     * @param array  $query  查询参数
     * @param mixed  $body   请求体，数组会自动 JSON 编码
     * @param bool   $allowNotFound 404 时是否返回 null 而不抛异常
     *
     * @return array|null 解析后的响应数据，204 等空响应返回 null
     */
    public function request(string $method, string $path, array $query = [], $body = null, bool $allowNotFound = false): ?array
    {
        $options = [];
        if ($query) {
            $options['query'] = $query;
        }
        if ($body !== null) {
            $options['json'] = $body;
        }

        $attempts = $this->config->getRetry() + 1;
        $lastError = null;

        for ($i = 0; $i < $attempts; $i++) {
            try {
                $response = $this->http->request($method, ltrim($path, '/'), $options);
                return $this->parse($response->getStatusCode(), (string)$response->getBody(), $allowNotFound);
            } catch (ConnectException $e) {
                $lastError = $e;
                if ($i < $attempts - 1) {
                    usleep(200000 * ($i + 1));
                }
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
