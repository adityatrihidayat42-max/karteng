<?php

namespace App\\Providers;

use Illuminate\\Support\\Facades\\URL;
use Illuminate\\Support\\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Vercel terminates TLS at its edge proxy. Force HTTPS for all
        // Laravel-generated asset, form, and navigation URLs in production.
        if (env('VERCEL') || env('VERCEL_ENV') === 'production') {
            URL::forceScheme('https');
        }
    }
}
