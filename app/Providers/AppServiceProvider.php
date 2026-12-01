<?php

namespace App\Providers;

use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Vercel terminates TLS at its edge proxy; force HTTPS for generated URLs.
        if (env('VERCEL') || env('VERCEL_ENV') === 'production') {
            URL::forceScheme('https');
        }
    }
}
