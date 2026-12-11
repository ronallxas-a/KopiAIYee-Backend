<?php

declare(strict_types=1);

// Vercel's filesystem is read-only outside /tmp; redirect all writable Laravel paths before boot.
$envOrDefault = static function (string $key, string $fallback): string {
    $value = $_ENV[$key] ?? $_SERVER[$key] ?? getenv($key);

    return is_string($value) && $value !== '' ? $value : $fallback;
};

$storagePath = rtrim($envOrDefault('LARAVEL_STORAGE_PATH', '/tmp/storage'), '/\\');

$paths = [
    'LARAVEL_STORAGE_PATH' => $storagePath,
    'VIEW_COMPILED_PATH' => $storagePath.'/framework/views',
    'APP_CONFIG_CACHE' => '/tmp/bootstrap/cache/config.php',
    'APP_EVENTS_CACHE' => '/tmp/bootstrap/cache/events.php',
    'APP_PACKAGES_CACHE' => '/tmp/bootstrap/cache/packages.php',
    'APP_ROUTES_CACHE' => '/tmp/bootstrap/cache/routes-v7.php',
    'APP_SERVICES_CACHE' => '/tmp/bootstrap/cache/services.php',
];

$dirs = [
    $storagePath.'/app/private',
    $storagePath.'/app/public/menus',
    $storagePath.'/framework/cache/data',
    $storagePath.'/framework/sessions',
    $storagePath.'/framework/testing',
    $storagePath.'/framework/views',
    $storagePath.'/logs',
];

foreach ($paths as $key => $fallback) {
    $resolved = $envOrDefault($key, $fallback);
    $_ENV[$key] = $_SERVER[$key] = $resolved;
    putenv("{$key}={$resolved}");

    $dirs[] = str_ends_with($resolved, '.php') ? dirname($resolved) : $resolved;
}

foreach (array_unique($dirs) as $dir) {
    if (! is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
}

$mysqlSslCa = $envOrDefault('MYSQL_ATTR_SSL_CA', '');
if ($mysqlSslCa !== '') {
    if (str_contains($mysqlSslCa, 'BEGIN CERTIFICATE')) {
        $caFile = '/tmp/mysql-ca.pem';
        file_put_contents($caFile, str_replace('\n', "\n", $mysqlSslCa));
        $mysqlSslCa = $caFile;
    } elseif (! str_starts_with($mysqlSslCa, '/') && is_file($candidate = __DIR__.'/../'.ltrim($mysqlSslCa, '/\\'))) {
        $mysqlSslCa = realpath($candidate) ?: $candidate;
    }
    $_ENV['MYSQL_ATTR_SSL_CA'] = $_SERVER['MYSQL_ATTR_SSL_CA'] = $mysqlSslCa;
    putenv("MYSQL_ATTR_SSL_CA={$mysqlSslCa}");
}

// vercel-php uses api/index.php as PHP's built-in server router, which sets SCRIPT_NAME=/api/index.php
// and causes Symfony/Laravel to strip the /api prefix from every /api/* route.
$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['PHP_SELF'] = '/index.php';
$_SERVER['SCRIPT_FILENAME'] = __DIR__.'/../public/index.php';

if (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https') {
    $_SERVER['HTTPS'] = 'on';
    $_SERVER['SERVER_PORT'] = '443';
}

define('LARAVEL_START', microtime(true));

require __DIR__.'/../vendor/autoload.php';

/** @var \Illuminate\Foundation\Application $app */
$app = require_once __DIR__.'/../bootstrap/app.php';
$app->useStoragePath($storagePath);

$app->handleRequest(\Illuminate\Http\Request::capture());
