<?php

use Illuminate\Contracts\Console\Kernel;

require dirname(__DIR__).'/vendor/autoload.php';

$app = require dirname(__DIR__).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$connectionName = (string) config('database.default');
$connection = (array) config('database.connections.'.$connectionName, []);
$url = parse_url((string) ($connection['url'] ?? '')) ?: [];
$pdoLoaded = extension_loaded('pdo');
$pdoDrivers = $pdoLoaded ? PDO::getAvailableDrivers() : [];
$host = $url['host'] ?? ($connection['host'] ?? null);
$port = $url['port'] ?? ($connection['port'] ?? null);
$database = isset($url['path']) && trim($url['path'], '/') !== ''
    ? rawurldecode(ltrim($url['path'], '/'))
    : ($connection['database'] ?? null);
$username = $url['user'] ?? ($connection['username'] ?? null);
$password = $url['pass'] ?? ($connection['password'] ?? null);

fwrite(STDOUT, 'Runtime DB check: '.json_encode([
    'connection' => $connectionName,
    'driver' => $connection['driver'] ?? null,
    'host' => $host,
    'port' => $port,
    'database' => $database,
    'pdo_loaded' => $pdoLoaded,
    'pdo_drivers' => $pdoDrivers,
    'username_configured' => is_string($username) && $username !== '',
    'password_configured' => is_string($password) && $password !== '',
], JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR).PHP_EOL);

$localHosts = ['127.0.0.1', 'localhost', '::1'];
$validTarget = ($connection['driver'] ?? null) === 'mysql'
    && is_string($host) && $host !== '' && ! in_array(strtolower($host), $localHosts, true)
    && is_numeric($port) && (int) $port > 0
    && is_string($database) && $database !== '' && strtolower($database) !== 'laravel'
    && is_string($username) && $username !== ''
    && is_string($password) && $password !== '';

if (! $pdoLoaded || ! in_array('mysql', $pdoDrivers, true)) {
    fwrite(STDERR, "Startup stopped: PDO MySQL is unavailable. Set Railway variable RAILPACK_PHP_EXTENSIONS=pdo_mysql.\n");
    exit(1);
}

if (! $validTarget) {
    fwrite(STDERR, "Startup stopped: a complete remote MySQL target is required; set Railway MYSQL* or DB_* references.\n");
    exit(1);
}
