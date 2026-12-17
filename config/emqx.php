<?php

/*
 * 示例配置（发布到项目 config 目录后使用）
 * 不要把真实密钥提交到版本库，建议用 env() 读取。
 */
return [
    // 单入口模式
    'base_url'         => env('EMQX_BASE_URL', 'http://127.0.0.1:18083'),

    // 集群多入口模式：填写后优先于 base_url，数组或逗号分隔字符串均可
    // 'base_urls'     => [
    //     'http://192.168.100.71:18083',
    //     'http://192.168.100.72:18083',
    //     'http://192.168.100.73:18083',
    // ],
    'base_urls'        => env('EMQX_BASE_URLS', []),

    // 入口选择策略：failover（主备）| round_robin（轮询）| random（随机）
    'strategy'         => env('EMQX_CLUSTER_STRATEGY', 'failover'),

    // 入口连接失败后的冷却秒数，冷却期内不再优先选中
    'node_cooldown'    => env('EMQX_NODE_COOLDOWN', 30),

    // 多入口时是否允许跨节点切换重试（写操作仅在连接失败时切换，5xx 只对 GET 切换）
    'cross_node_retry' => env('EMQX_CROSS_NODE_RETRY', true),

    'api_key'          => env('EMQX_API_KEY', ''),
    'secret_key'       => env('EMQX_SECRET_KEY', ''),
    'timeout'          => env('EMQX_TIMEOUT', 30),
    'connect_timeout'  => env('EMQX_CONNECT_TIMEOUT', 10),
    'retry'            => env('EMQX_RETRY', 1),
    'page_size'        => env('EMQX_PAGE_SIZE', 1000),
];
