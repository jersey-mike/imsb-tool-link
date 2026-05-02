<?php

namespace JerseyMike\ImsbLink;

use Illuminate\Support\ServiceProvider;

class ImsbServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/imsb.php', 'imsb');
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__ . '/../database/migrations');
        $this->loadViewsFrom(__DIR__ . '/../resources/views', 'imsb');

        if (config('imsb.routes.enabled', true)) {
            $this->loadRoutesFrom(__DIR__ . '/../routes/web.php');
        }

        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__ . '/../config/imsb.php' => config_path('imsb.php'),
            ], 'imsb-config');

            $this->publishes([
                __DIR__ . '/../database/migrations' => database_path('migrations'),
            ], 'imsb-migrations');

            $this->publishes([
                __DIR__ . '/../resources/views' => resource_path('views/vendor/imsb'),
            ], 'imsb-views');
        }
    }
}
