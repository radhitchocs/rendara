<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Pekerjaan terjadwal: kedaluwarsa pengajuan, tandai terlambat, refresh materialized view laporan.
 * Semua lewat function SECURITY DEFINER di database.
 */
class CronController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $token = $request->header('X-Cron-Token') ?? $request->bearerToken() ?? $request->query('token');
        $expected = config('sipinjam.cron_token');

        if (! $expected || ! hash_equals((string) $expected, (string) $token)) {
            return response()->json(['error' => 'Unauthorized cron token'], 401);
        }

        $result = [
            'expired' => (int) DB::selectOne('SELECT fn_expire_pending_bookings() AS n')->n,
            'overdue' => (int) DB::selectOne('SELECT fn_mark_overdue_bookings() AS n')->n,
        ];

        if (DB::selectOne("SELECT to_regprocedure('fn_refresh_report_views()') AS fn")->fn) {
            DB::select('SELECT fn_refresh_report_views()');
            $result['refreshed'] = true;
        }

        return response()->json(['success' => true, ...$result]);
    }
}
