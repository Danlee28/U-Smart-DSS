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
            $connectionName = (string) config('database.default');
            $connection = (array) config('database.connections.'.$connectionName, []);
            $url = parse_url((string) ($connection['url'] ?? '')) ?: [];
            $databasePath = $url['path'] ?? null;

            Log::info('Production database target loaded.', [
                'connection' => $connectionName,
                'driver' => $connection['driver'] ?? null,
                'host' => $url['host'] ?? ($connection['host'] ?? null),
                'port' => $url['port'] ?? ($connection['port'] ?? null),
                'database' => is_string($databasePath) && trim($databasePath, '/') !== ''
                    ? rawurldecode(ltrim($databasePath, '/'))
                    : ($connection['database'] ?? null),
            ]);

            $configuredHost = parse_url((string) config('app.url'), PHP_URL_HOST);
            if ($configuredHost && $configuredHost !== 'localhost') {
                URL::forceRootUrl((string) config('app.url'));
            }

            URL::forceScheme('https');
        }
    }
}
