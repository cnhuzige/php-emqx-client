<?php

/*
 * 示例配置（发布到项目 config 目录后使用）
 * 不要把真实密钥提交到版本库，建议用 env() 读取。
 */
return [
    'base_url'        => env('EMQX_BASE_URL', 'http://127.0.0.1:18083'),
    'api_key'         => env('EMQX_API_KEY', ''),
    'secret_key'      => env('EMQX_SECRET_KEY', ''),
    'timeout'         => env('EMQX_TIMEOUT', 30),
    'connect_timeout' => env('EMQX_CONNECT_TIMEOUT', 10),
    'retry'           => env('EMQX_RETRY', 1),
    'page_size'       => env('EMQX_PAGE_SIZE', 1000),
];
