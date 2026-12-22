<?php

namespace Stepanenko3\NovaHealth\Tests;

use Laravel\Nova\Nova;
use Orchestra\Testbench\TestCase as Orchestra;
use Spatie\Health\HealthServiceProvider;
use Spatie\Health\ResultStores\CacheHealthResultStore;
use Stepanenko3\NovaHealth\NovaHealth;
use Stepanenko3\NovaHealth\ToolServiceProvider;

abstract class TestCase extends Orchestra
{
    protected NovaHealth $tool;

    protected function setUp(): void
    {
        parent::setUp();

        Nova::flush();
        Nova::tools([$this->tool = new NovaHealth()]);
    }

    protected function getPackageProviders($app): array
    {
        return [HealthServiceProvider::class, ToolServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        // Laravel Nova is not installed in tests: tests/Fixtures/nova-stub stands in
        // for the few Nova classes this package uses. Its middleware group is empty.
        $app['router']->middlewareGroup('nova', []);
        $app['config']->set('cache.default', 'array');
        $app['config']->set('health.result_stores', [CacheHealthResultStore::class => ['store' => 'array']]);
    }
}
