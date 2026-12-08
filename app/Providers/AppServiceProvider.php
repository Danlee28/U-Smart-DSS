<?php

namespace App\Providers;

use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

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
        if ($this->app->environment('production')) {
            $configuredHost = parse_url((string) config('app.url'), PHP_URL_HOST);
            if ($configuredHost && $configuredHost !== 'localhost') {
                URL::forceRootUrl((string) config('app.url'));
            }
            URL::forceScheme('https');
        }
    }
}
