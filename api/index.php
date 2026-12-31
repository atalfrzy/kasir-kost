<?php

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

/*
|--------------------------------------------------------------------------
| Vercel Functions bootstrap
|--------------------------------------------------------------------------
|
| The deployment filesystem is read-only except for /tmp, so Laravel caches
| and compiled Blade views must live there before the application boots.
|
*/
if (getenv('VERCEL') !== false || getenv('VERCEL_ENV') !== false) {
    // Laravel only treats paths starting with "/" or "\" as absolute cache paths.
    $tempDir = str_replace('\\', '/', sys_get_temp_dir());
    $tempDir = rtrim(preg_replace('/^[A-Za-z]:/', '', $tempDir), '/');
    $viewsDir = $tempDir.'/views';

    $writablePaths = [
        'APP_CONFIG_CACHE' => $tempDir.'/config.php',
        'APP_EVENTS_CACHE' => $tempDir.'/events.php',
        'APP_PACKAGES_CACHE' => $tempDir.'/packages.php',
        'APP_ROUTES_CACHE' => $tempDir.'/routes.php',
        'APP_SERVICES_CACHE' => $tempDir.'/services.php',
        'VIEW_COMPILED_PATH' => $viewsDir,
    ];

    foreach ($writablePaths as $key => $path) {
        if (! getenv($key)) {
            putenv("{$key}={$path}");
            $_ENV[$key] = $path;
            $_SERVER[$key] = $path;
        }
    }

    if (! is_dir($viewsDir)) {
        @mkdir($viewsDir, 0777, true);
    }
}

require __DIR__.'/../vendor/autoload.php';

/** @var Application $app */
$app = require_once __DIR__.'/../bootstrap/app.php';

$app->handleRequest(Request::capture());
