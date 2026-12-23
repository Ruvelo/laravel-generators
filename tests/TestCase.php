<?php

declare(strict_types=1);

namespace Ruvelo\Generators\Tests;

use Orchestra\Testbench\TestCase as Orchestra;
use Ruvelo\Generators\GeneratorsServiceProvider;

abstract class TestCase extends Orchestra
{
    protected function getPackageProviders($app): array
    {
        return [GeneratorsServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('database.default', 'testing');
        $app['config']->set('database.connections.testing', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
            'foreign_key_constraints' => true,
        ]);
    }
}
