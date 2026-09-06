<?php

namespace NotifyMe\Laravel\Tests;

use NotifyMe\Laravel\NotifyMeServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

abstract class TestCase extends Orchestra
{
    /**
     * @param  \Illuminate\Foundation\Application  $app
     * @return list<class-string>
     */
    protected function getPackageProviders($app): array
    {
        return [NotifyMeServiceProvider::class];
    }

    /**
     * @param  \Illuminate\Foundation\Application  $app
     */
    protected function defineEnvironment($app): void
    {
        $app['config']->set('notifyme.base_url', 'https://notifyme.test');
        $app['config']->set('notifyme.api_key', 'nm_testkey');
        $app['config']->set('notifyme.api_secret', 'nms_testsecret');
        $app['config']->set('notifyme.retries', 3);
        // Keep the suite fast — the backoff itself isn't under test.
        $app['config']->set('notifyme.retry_delay', 0);
    }
}
