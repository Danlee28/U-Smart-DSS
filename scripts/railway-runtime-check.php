<?php

use Illuminate\Contracts\Console\Kernel;

require dirname(__DIR__).'/vendor/autoload.php';

$app = require dirname(__DIR__).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$connectionName = (string) config('database.default');
$connection = (array) config('database.connections.'.$connectionName, []);
$url = parse_url((string) ($connection['url'] ?? '')) ?: [];
$pdoLoaded = extension_loaded('pdo');
$drivers = $pdoLoaded ? PDO::getAvailableDrivers() : [];
$host = $url['host'] ?? ($connection['host'] ?? null);
$port = $url['port'] ?? ($connection['port'] ?? null);
$database = isset($url['path']) && trim($url['path'], '/') !== ''
    ? rawurldecode(ltrim($url['path'], '/'))
    : ($connection['database'] ?? null);

fwrite(STDOUT, 'Runtime database diagnostic: '.json_encode([
    'connection' => $connectionName,
    'driver' => $connection['driver'] ?? null,
    'host' => $host,
    'port' => $port,
    'database' => $database,
    'pdo_loaded' => $pdoLoaded,
    'pdo_drivers' => $drivers,
], JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR).PHP_EOL);

$localHosts = ['127.0.0.1', 'localhost', '::1'];
if (! $pdoLoaded || ! in_array('mysql', $drivers, true)) {
    fwrite(STDERR, "Startup aborted: PDO MySQL driver is not loaded. Set RAILPACK_PHP_EXTENSIONS=pdo_mysql.\n");
    exit(1);
}

if (($connection['driver'] ?? null) !== 'mysql'
    || ! is_string($host)
    || $host === ''
    || in_array(strtolower($host), $localHosts, true)
    || ! is_string($database)
    || $database === ''
    || strtolower($database) === 'laravel') {
    fwrite(STDERR, "Startup aborted: production MySQL connection is not configured with a remote host and database.\n");
    exit(1);
}
