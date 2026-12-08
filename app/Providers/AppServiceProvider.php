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
            $databaseUrl = parse_url((string) ($database['url'] ?? '')) ?: [];
            $effectiveHost = $databaseUrl['host'] ?? ($database['host'] ?? null);
            $effectivePort = $databaseUrl['port'] ?? ($database['port'] ?? null);
            $effectiveDatabase = isset($databaseUrl['path']) && trim($databaseUrl['path'], '/') !== ''
                ? rawurldecode(ltrim($databaseUrl['path'], '/'))
                : ($database['database'] ?? null);
            Log::info('Production database configuration loaded.', [
                'connection' => $connection,
                'driver' => $database['driver'] ?? null,
                'host' => $effectiveHost,
                'port' => $effectivePort,
                'database' => $effectiveDatabase,
            ]);

            if (($database['driver'] ?? null) === 'mysql'
                && (! filled($effectiveHost) || ! filled($effectiveDatabase) || ! filled($database['username'] ?? null))) {
                Log::warning('Production MySQL configuration is incomplete.', [
                    'connection' => $connection,
                    'driver' => $database['driver'] ?? null,
                    'host' => $effectiveHost,
                    'port' => $effectivePort,
                    'database' => $effectiveDatabase,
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
