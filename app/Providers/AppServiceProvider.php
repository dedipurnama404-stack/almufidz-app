<?php

namespace App\Providers;

use App\Console\Commands\ServeCommand;
use Illuminate\Foundation\Console\ServeCommand as FoundationServeCommand;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->extend(
            FoundationServeCommand::class,
            fn ($command, $app): ServeCommand => $app->make(ServeCommand::class),
        );
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        FoundationServeCommand::$passthroughVariables = array_values(array_unique([
            ...FoundationServeCommand::$passthroughVariables,
            'TEMP',
            'TMP',
            'TMPDIR',
            'USERPROFILE',
            'LOCALAPPDATA',
        ]));
    }
}
