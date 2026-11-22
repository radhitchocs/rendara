<?php

use App\Actions\ExpirePendingRentals;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// External Cron Webhook Endpoint (Token Protected)
Route::match(['get', 'post'], '/cron/expire-pending', function (Request $request, ExpirePendingRentals $action) {
    $token = $request->header('X-Cron-Token') ?? $request->query('token') ?? $request->input('token');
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

Route::get('/', function () {
    return view('welcome');
});
