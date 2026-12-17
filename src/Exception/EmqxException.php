<?php

namespace Cnhuzige\Emqx\Exception;

/**
 * EMQX 客户端基础异常
 */
class EmqxException extends \RuntimeException
{
    /** @var string|null EMQX 业务错误码，如 CLIENTID_NOT_FOUND */
    protected $emqxCode;

    /** @var int HTTP 状态码，网络层失败为 0 */
    protected $httpStatus;

    /** @var string|null 原始响应体 */
    protected $rawBody;

    public function __construct(
        string $message,
        ?string $emqxCode = null,
        int $httpStatus = 0,
        ?string $rawBody = null,
        ?\Throwable $previous = null
    ) {
        parent::__construct($message, $httpStatus, $previous);
        $this->emqxCode   = $emqxCode;
        $this->httpStatus = $httpStatus;
        $this->rawBody    = $rawBody;
    }

    public function getEmqxCode(): ?string
    {
        return $this->emqxCode;
    }

    public function getHttpStatus(): int
    {
        return $this->httpStatus;
    }

    public function getRawBody(): ?string
    {
        return $this->rawBody;
    }
}
