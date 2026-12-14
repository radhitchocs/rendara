<?php

use App\Http\Middleware\ApplyDatabaseContext;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Setiap request web: role database sipinjam_app + konteks RLS (lihat ApplyDatabaseContext)
        $middleware->web(append: [ApplyDatabaseContext::class]);

        // Di belakang proxy/CDN (Vercel, Nginx, load balancer) agar skema HTTPS & IP klien benar.
        // Isi TRUSTED_PROXIES dengan '*' atau daftar IP dipisah koma; kosong = tidak memercayai proxy.
        if ($proxies = env('TRUSTED_PROXIES')) {
            $middleware->trustProxies(at: $proxies === '*' ? '*' : array_map('trim', explode(',', $proxies)));
        }
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Formulir basi (token CSRF habis setelah 2 jam, atau berganti karena masuk/keluar di tab lain):
        // kembali ke formulir dengan pesan, bukan halaman "419 Page Expired" polos.
        $exceptions->render(function (HttpException $e, Request $request) {
            if ($e->getStatusCode() !== 419 || $request->expectsJson() || $request->hasHeader('X-Livewire')) {
                return null;
            }

            return back()
                ->withInput($request->except(['password', 'password_confirmation', '_token']))
                ->with('error', 'Halaman sudah terlalu lama dibuka atau Anda baru masuk/keluar di tab lain. Silakan coba lagi.');
        });
    })->create();
