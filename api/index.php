<?php

/**
 * Entry point Rendara di Vercel (runtime komunitas `vercel-php`).
 *
 * 1. Default environment serverless: filesystem proyek read-only, hanya /tmp yang bisa
 *    ditulis, jadi storage, view terkompilasi, dan cache bootstrap dialihkan ke /tmp.
 *    Nilai yang diisi di dashboard Vercel tetap diutamakan.
 * 2. Berkas statis di public/ (aset Vite di public/build, gambar, aset Filament) dilayani
 *    langsung dengan header cache sehingga CDN Vercel menyimpannya setelah akses pertama.
 * 3. Selain itu diteruskan ke Laravel (padanan public/index.php).
 */

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

$defaults = [
    'APP_ENV' => 'production',
    'APP_DEBUG' => 'false',
    'LARAVEL_STORAGE_PATH' => '/tmp/storage',
    'VIEW_COMPILED_PATH' => '/tmp/storage/framework/views',
    'APP_CONFIG_CACHE' => '/tmp/bootstrap/config.php',
    'APP_EVENTS_CACHE' => '/tmp/bootstrap/events.php',
    'APP_PACKAGES_CACHE' => '/tmp/bootstrap/packages.php',
    'APP_ROUTES_CACHE' => '/tmp/bootstrap/routes.php',
    'APP_SERVICES_CACHE' => '/tmp/bootstrap/services.php',
    'LOG_CHANNEL' => 'stderr',
    'LOG_STDERR_FORMATTER' => 'App\\Logging\\CompactLineFormatter',
    'SESSION_DRIVER' => 'database',
    'CACHE_STORE' => 'database',
    'QUEUE_CONNECTION' => 'sync',
    'TRUSTED_PROXIES' => '*',
    'FILESYSTEM_DISK' => 's3',
    'MEDIA_DISK' => 'media',
    'DB_CONNECTION' => 'pgsql',
    'DB_SSLMODE' => 'require',
    'DB_DISABLE_PREPARES' => 'true',
];

foreach ($defaults as $key => $value) {
    if (getenv($key) === false && ! isset($_ENV[$key]) && ! isset($_SERVER[$key])) {
        putenv("{$key}={$value}");
        $_ENV[$key] = $_SERVER[$key] = $value;
    }
}

foreach (['/tmp/storage/framework/views', '/tmp/storage/framework/cache', '/tmp/storage/app/private', '/tmp/storage/logs', '/tmp/bootstrap'] as $dir) {
    is_dir($dir) || @mkdir($dir, 0775, true);
}

/*
|--------------------------------------------------------------------------
| Berkas statis dari public/
|--------------------------------------------------------------------------
*/
$publicPath = realpath(__DIR__.'/../public');
$uriPath = rawurldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
$file = $uriPath !== '/' ? realpath($publicPath.$uriPath) : false;

if (
    $file !== false
    && is_file($file)
    && str_starts_with($file, $publicPath.DIRECTORY_SEPARATOR)
    && ! str_starts_with(basename($file), '.')
    && strtolower(pathinfo($file, PATHINFO_EXTENSION)) !== 'php'
) {
    $types = [
        'css' => 'text/css; charset=utf-8',
        'js' => 'text/javascript; charset=utf-8',
        'mjs' => 'text/javascript; charset=utf-8',
        'json' => 'application/json',
        'map' => 'application/json',
        'svg' => 'image/svg+xml',
        'png' => 'image/png',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'webp' => 'image/webp',
        'gif' => 'image/gif',
        'ico' => 'image/x-icon',
        'woff2' => 'font/woff2',
        'woff' => 'font/woff',
        'txt' => 'text/plain; charset=utf-8',
    ];
    $extension = strtolower(pathinfo($file, PATHINFO_EXTENSION));

    header('Content-Type: '.($types[$extension] ?? 'application/octet-stream'));
    header('Content-Length: '.filesize($file));
    header('X-Content-Type-Options: nosniff');
    // Aset Vite ber-hash aman disimpan selamanya; sisanya 1 hari di CDN.
    header(str_starts_with($uriPath, '/build/')
        ? 'Cache-Control: public, max-age=31536000, s-maxage=31536000, immutable'
        : 'Cache-Control: public, max-age=3600, s-maxage=86400');

    readfile($file);

    return;
}

/*
|--------------------------------------------------------------------------
| Laravel
|--------------------------------------------------------------------------
*/
// vercel-php menjalankan berkas ini sebagai /api/index.php; tanpa ini Symfony menganggap "/api"
// sebagai base path dan route /api/... (data denah, cek ketersediaan) tidak pernah cocok.
// Ketiga nilai disamakan agar perhitungan base URL Symfony selalu menghasilkan "" apa pun isian launcher.
$_SERVER['SCRIPT_FILENAME'] = $publicPath.'/index.php';
$_SERVER['SCRIPT_NAME'] = $_SERVER['PHP_SELF'] = '/index.php';
unset($_SERVER['ORIG_SCRIPT_NAME'], $_SERVER['PATH_INFO'], $_SERVER['ORIG_PATH_INFO']);

define('LARAVEL_START', microtime(true));

require __DIR__.'/../vendor/autoload.php';

/** @var Application $app */
$app = require_once __DIR__.'/../bootstrap/app.php';

$app->handleRequest(Request::capture());
