<?php

namespace NotifyMe\Laravel;

use Illuminate\Support\ServiceProvider;

class NotifyMeServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/notifyme.php', 'notifyme');

        $this->app->singleton(Client::class, function ($app) {
            return new Client(
                baseUrl: (string) $app['config']->get('notifyme.base_url'),
                apiKey: (string) $app['config']->get('notifyme.api_key'),
                apiSecret: (string) $app['config']->get('notifyme.api_secret'),
                timeout: (int) $app['config']->get('notifyme.timeout', 10),
                retries: (int) $app['config']->get('notifyme.retries', 3),
                retryDelay: (int) $app['config']->get('notifyme.retry_delay', 200),
            );
        });

        $this->app->alias(Client::class, 'notifyme');
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/notifyme.php' => config_path('notifyme.php'),
            ], 'notifyme-config');
        }
    }
}
