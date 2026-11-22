<?php

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Http\Request;

require __DIR__.'/../vendor/autoload.php';
$app = require_once __DIR__.'/../bootstrap/app.php';

$kernel = $app->make(Kernel::class);
$kernel->bootstrap();

$memStart = memory_get_usage(true);

// 1. Warm up router and boot providers
$request = Request::create('/', 'GET');
$response = $app->handle($request);

$memLanding = memory_get_usage(true);
$peakLanding = memory_get_peak_usage(true);

// 2. Simulate Catalog Request
$catRequest = Request::create('/armada', 'GET');
$catResponse = $app->handle($catRequest);

$memCatalog = memory_get_usage(true);
$peakCatalog = memory_get_peak_usage(true);

// 3. Simulate Admin Login Page
$adminRequest = Request::create('/admin/login', 'GET');
$adminResponse = $app->handle($adminRequest);

$memAdmin = memory_get_usage(true);
$peakTotal = memory_get_peak_usage(true);

echo json_encode([
    'baseline_memory_mb' => round($memStart / 1024 / 1024, 2),
    'landing_memory_mb' => round($memLanding / 1024 / 1024, 2),
    'catalog_memory_mb' => round($memCatalog / 1024 / 1024, 2),
    'admin_memory_mb' => round($memAdmin / 1024 / 1024, 2),
    'peak_memory_mb' => round($peakTotal / 1024 / 1024, 2),
], JSON_PRETTY_PRINT).PHP_EOL;
