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

require __DIR__.'/../public/index.php';
