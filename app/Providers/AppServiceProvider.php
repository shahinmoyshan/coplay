<?php

namespace App\Providers;

use Spark\Foundation\Providers\ServiceProvider;

/**
 * This file contains the service providers for the web application.
 */
class AppServiceProvider extends ServiceProvider
{
    /**
     * Registers services in the application container.
     *
     * @return void
     */
    public function register(): void
    {
    }

    /**
     * Boots the service provider.
     *
     * @return void
     */
    public function boot(): void
    {
        // i am bootstrapping services
    }
}