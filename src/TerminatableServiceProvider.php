<?php

declare(strict_types=1);

namespace Salahmyn\Terminatable;

use Illuminate\Support\ServiceProvider;

class TerminatableServiceProvider extends ServiceProvider
{
    /**
     * Bootstrap any package services.
     */
    public function boot(): void
    {
        // Publish configuration file
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/config/terminatable.php' => config_path('terminatable.php'),
            ], 'terminatable-config');
        }

        // Merge configuration
        $this->mergeConfigFrom(
            __DIR__.'/config/terminatable.php',
            'terminatable'
        );
    }

    /**
     * Register any package services.
     */
    public function register(): void
    {
        //
    }
}
