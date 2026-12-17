<?php

namespace Cnhuzige\Emqx\Api;

/**
 * 消息发布
 *
 * 对应 POST /api/v5/publish
 */
class Publish extends AbstractApi
{
    /**
     * 发布消息
     *
     * @param string $topic
     * @param array|string $payload 数组会自动 JSON 编码
     * @param int    $qos
     * @param bool   $retain
     * @param string|null $clientId 指定由某客户端发布（可选）
     * @param string $encoding payload 编码：plain | base64
     *
     * @return array EMQX 返回 { message_id: ... }
     */
    public function message(string $topic, $payload, int $qos = 0, bool $retain = false, ?string $clientId = null, string $encoding = 'plain'): array
    {
        if (is_array($payload) || is_object($payload)) {
            $payload  = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            $encoding = 'plain';
        }

        $body = [
            'topic'    => $topic,
            'payload'  => (string)$payload,
            'qos'      => $qos,
            'retain'   => $retain,
            'encoding' => $encoding,
        ];

        if ($clientId !== null && $clientId !== '') {
            $body['clientid'] = $clientId;
        }

        return (array)$this->transport->request('POST', 'api/v5/publish', [], $body);
    }

    /**
     * 批量发布
     *
     * @param array $messages 每项形如 ['topic' => 'a/b', 'payload' => 'hi', 'qos' => 0, 'retain' => false]
     */
    public function bulk(array $messages): array
    {
        return (array)$this->transport->request('POST', 'api/v5/publish/bulk', [], array_values($messages));
    }
}
