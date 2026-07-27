<?php

namespace Sandip\FileAccess\Native;

use Illuminate\Support\ServiceProvider;
use Sandip\FileAccess\Native\Commands\CopyAssetsCommand;

class FileAccessServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(FileAccess::class, fn () => new FileAccess);
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([
                CopyAssetsCommand::class,
            ]);
        }
    }
}
