<?php

declare(strict_types=1);

namespace Ruvelo\Generators;

use Illuminate\Support\ServiceProvider;
use Ruvelo\Generators\Commands\MigrationMakeCommand;
use Ruvelo\Generators\Commands\PivotMigrationMakeCommand;

class GeneratorsServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([
                MigrationMakeCommand::class,
                PivotMigrationMakeCommand::class,
            ]);
        }
    }
}
