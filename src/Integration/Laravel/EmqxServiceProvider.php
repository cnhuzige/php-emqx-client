<?php

namespace Cnhuzige\Emqx\Integration\Laravel;

use Illuminate\Support\ServiceProvider;
use Cnhuzige\Emqx\Config;
use Cnhuzige\Emqx\EmqxClient;

/**
 * Laravel / Lumen 服务提供者（可选，需 illuminate/support）
 */
class EmqxServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../../../config/emqx.php', 'emqx');

        $this->app->singleton(EmqxClient::class, function () {
            return new EmqxClient(new Config((array)config('emqx', [])));
        });

        $this->app->alias(EmqxClient::class, 'emqx');
    }

    public function boot(): void
    {
        if (function_exists('config_path')) {
            $this->publishes([
                __DIR__ . '/../../../config/emqx.php' => config_path('emqx.php'),
            ], 'emqx-config');
        }
    }
}
