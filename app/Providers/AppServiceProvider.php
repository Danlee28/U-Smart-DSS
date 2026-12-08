<?php

namespace App\Providers;

use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Log;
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
            $connection = (string) config('database.default');
            $database = (array) config('database.connections.'.$connection, []);
            Log::info('Production database configuration loaded.', [
                'connection' => $connection,
                'driver' => $database['driver'] ?? null,
                'host' => $database['host'] ?? null,
                'database' => $database['database'] ?? null,
            ]);

            if (($database['driver'] ?? null) === 'mysql'
                && (! filled($database['host'] ?? null) || ! filled($database['database'] ?? null) || ! filled($database['username'] ?? null))) {
                Log::warning('Production MySQL configuration is incomplete.', [
                    'connection' => $connection,
                    'driver' => $database['driver'] ?? null,
                    'host' => $database['host'] ?? null,
                    'database' => $database['database'] ?? null,
                ]);
            }

            $configuredHost = parse_url((string) config('app.url'), PHP_URL_HOST);
            if ($configuredHost && $configuredHost !== 'localhost') {
                URL::forceRootUrl((string) config('app.url'));
            }
            URL::forceScheme('https');
        }
    }
}
