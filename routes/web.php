<?php

use App\Http\Controllers\BookingController;
use App\Http\Controllers\CronController;
use App\Http\Controllers\FloorPlanController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LoginController;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::view('panduan', 'guide')->name('guide');

// Data denah interaktif (JSON)
Route::prefix('api')->name('api.')->middleware('throttle:600,1')->group(function () {
    Route::get('floors/{floor}/status', [FloorPlanController::class, 'status'])->name('floors.status');
    Route::get('rooms/available', [FloorPlanController::class, 'available'])->name('rooms.available');
    Route::get('rooms/{room:code}/timeline', [FloorPlanController::class, 'timeline'])->name('rooms.timeline');
    Route::get('buildings/{building:code}/day', [FloorPlanController::class, 'day'])->name('buildings.day');
});

// Masuk / keluar (situs publik)
Route::middleware('guest')->group(function () {
    Route::get('masuk', [LoginController::class, 'create'])->name('login');
    Route::post('masuk', [LoginController::class, 'store'])->middleware('throttle:login');
});
Route::post('keluar', [LoginController::class, 'destroy'])->middleware('auth')->name('logout');

Route::get('api/availability', [BookingController::class, 'availability'])
    ->middleware('throttle:120,1')->name('api.availability');

// Pengajuan peminjaman
Route::middleware('auth')->prefix('pengajuan')->name('bookings.')->group(function () {
    Route::get('/', [BookingController::class, 'index'])->name('index');
    Route::get('baru', [BookingController::class, 'create'])->name('create');
    Route::post('/', [BookingController::class, 'store'])->middleware('throttle:20,1')->name('store');
    Route::get('{booking:code}', [BookingController::class, 'show'])->name('show');
    Route::post('{booking:code}/batal', [BookingController::class, 'cancel'])->name('cancel');
});

// Cron (Vercel Cron: Authorization: Bearer CRON_SECRET; cron-job.org: header X-Cron-Token)
Route::match(['get', 'post'], 'cron/run', CronController::class)
    ->withoutMiddleware([VerifyCsrfToken::class])->name('cron.run');

// Berkas privat (surat permohonan, foto serah-terima) untuk disk lokal; di S3 memakai signed URL
Route::get('berkas/{path}', function (string $path) {
    abort_if(auth()->user()->role->isBorrower(), 403);
    abort_unless(Storage::disk(config('filesystems.default'))->exists($path), 404);

    return Storage::disk(config('filesystems.default'))->response($path);
})->where('path', '.*')->middleware('auth')->name('files.private');
