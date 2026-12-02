<?php

namespace Abdullmng\Distance\Tests;

use Abdullmng\Distance\DistanceServiceProvider;
use Abdullmng\Distance\Facades\Distance;
use Orchestra\Testbench\TestCase as OrchestraTestCase;

abstract class TestCase extends OrchestraTestCase
{
    protected function getPackageProviders($app): array
    {
        return [
            DistanceServiceProvider::class,
        ];
    }

    protected function getPackageAliases($app): array
    {
        return [
            'Distance' => Distance::class,
        ];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('cache.default', 'array');
        $app['config']->set('distance.cache.enabled', true);
        $app['config']->set('distance.cache.duration', 1440);
    }
}
