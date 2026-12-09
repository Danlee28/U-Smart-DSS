
<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Log;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Use Laravel's default middleware groups without the student email gate.
        if (env('APP_ENV', 'production') === 'production') {
            $middleware->trustProxies(
                at: '*',
                headers: Request::HEADER_X_FORWARDED_FOR
                    | Request::HEADER_X_FORWARDED_HOST
                    | Request::HEADER_X_FORWARDED_PORT
                    | Request::HEADER_X_FORWARDED_PROTO,
            );
        }
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->report(function (QueryException $exception): bool {
            $connectionName = $exception->getConnectionName()
                ?: (string) config('database.default');

            $connection = (array) config(
                'database.connections.'.$connectionName,
                []
            );

            $url = parse_url((string) ($connection['url'] ?? '')) ?: [];
            $databasePath = $url['path'] ?? null;

            Log::error('Database query failed.', [
                'connection' => $connectionName,
                'driver' => $connection['driver'] ?? null,
                'host' => $url['host'] ?? ($connection['host'] ?? null),
                'port' => $url['port'] ?? ($connection['port'] ?? null),
                'database' => is_string($databasePath)
                    && trim($databasePath, '/') !== ''
                    ? rawurldecode(ltrim($databasePath, '/'))
                    : ($connection['database'] ?? null),
                'sql_state' => $exception->errorInfo[0] ?? null,
                'driver_code' => $exception->errorInfo[1] ?? null,
                'error_message' => $exception->getMessage(),
                'exception' => get_class($exception),
            ]);

            // Prevent Laravel's default report from logging SQL bindings.
            return false;
        });
    })->create();
