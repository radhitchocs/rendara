<?php

use App\Actions\ExpirePendingRentals;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\BookingStatusController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\MapController;
use App\Http\Controllers\PartnerProfileController;
use App\Http\Controllers\VehicleController;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes - Sistem Rental Kendaraan Rendara
|--------------------------------------------------------------------------
*/

// Landing Page
Route::get('/', [LandingController::class, 'index'])->name('home');

// Peta Interaktif Mitra Rental (JSON endpoint tanpa prefix /api untuk keamanan hosting/Vercel)
Route::get('/peta', [MapController::class, 'index'])->name('map.index');
Route::get('/peta/data', [MapController::class, 'data'])
    ->middleware('throttle:60,1')
    ->name('map.data');

// Profil Publik Mitra Rental
Route::get('/mitra/{slug}', [PartnerProfileController::class, 'show'])->name('partners.show');

// Katalog Armada & Detail
Route::get('/armada', [VehicleController::class, 'index'])->name('vehicles.index');
Route::get('/armada/{vehicle}', [VehicleController::class, 'show'])->name('vehicles.show');

// Alur Booking Online (Rate limited: 10 per menit)
Route::get('/booking', [BookingController::class, 'create'])->name('booking.create');
Route::post('/booking', [BookingController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('booking.store');

// Instruksi Pembayaran & Upload Bukti Transfer (Rate limited: 10 per menit)
Route::get('/booking/{code}/pembayaran', [BookingController::class, 'payment'])->name('booking.payment');
Route::post('/booking/{code}/pembayaran', [BookingController::class, 'uploadProof'])
    ->middleware('throttle:10,1')
    ->name('booking.upload-proof');

// Cek Status Booking Pelanggan (Rate limited: 15 per menit)
Route::get('/cek-booking', [BookingStatusController::class, 'index'])->name('booking.status');
Route::post('/cek-booking', [BookingStatusController::class, 'check'])
    ->middleware('throttle:15,1')
    ->name('booking.status.check');

// External Cron Webhook Endpoint (Token Protected)
Route::match(['get', 'post'], '/cron/expire-pending', function (Request $request, ExpirePendingRentals $action) {
    // X-Cron-Token / ?token= (cron eksternal) atau Authorization: Bearer (Vercel Cron Jobs, CRON_SECRET)
    $token = $request->header('X-Cron-Token') ?? $request->bearerToken() ?? $request->query('token') ?? $request->input('token');
    $expected = config('rendara.cron_token');

    if (! $expected || ! hash_equals((string) $expected, (string) $token)) {
        return response()->json(['error' => 'Unauthorized cron token'], 401);
    }

    $count = $action->execute();

    return response()->json([
        'success' => true,
        'expired_count' => $count,
        'message' => "Proses kedaluwarsa selesai. {$count} rental dibatalkan.",
    ]);
})->withoutMiddleware([VerifyCsrfToken::class]);
