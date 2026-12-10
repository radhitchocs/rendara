<?php

use App\Http\Controllers\FloorPlanController;
use App\Http\Controllers\HomeController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');

// Data denah interaktif (JSON)
Route::prefix('api')->name('api.')->middleware('throttle:180,1')->group(function () {
    Route::get('floors/{floor}/status', [FloorPlanController::class, 'status'])->name('floors.status');
    Route::get('rooms/available', [FloorPlanController::class, 'available'])->name('rooms.available');
    Route::get('rooms/{room:code}/timeline', [FloorPlanController::class, 'timeline'])->name('rooms.timeline');
});
