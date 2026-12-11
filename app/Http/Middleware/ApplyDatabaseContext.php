<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Menjalankan request di dalam satu transaksi sebagai role database `sipinjam_app` (tanpa hak bypass
 * RLS) dengan konteks pengguna: app.role, app.user_id, app.unit_ids. Nilainya berlaku hanya untuk
 * transaksi ini (set_config(..., true)) sehingga aman di Supabase transaction pooler.
 *
 * Aksi yang bisa gagal karena constraint database harus dibungkus DB::transaction() sendiri
 * (savepoint) agar error tidak membatalkan seluruh request.
 */
class ApplyDatabaseContext
{
    public const APP_ROLE = 'sipinjam_app';

    public function handle(Request $request, Closure $next): Response
    {
        if (DB::getDriverName() !== 'pgsql') {
            return $next($request);
        }

        return DB::transaction(function () use ($request, $next): Response {
            $user = $request->user();

            DB::statement('SET LOCAL ROLE '.self::APP_ROLE);
            DB::select(
                "select set_config('app.role', ?, true), set_config('app.user_id', ?, true), set_config('app.unit_ids', ?, true)",
                [
                    $user?->role->value ?? 'publik',
                    (string) ($user?->id ?? ''),
                    implode(',', $user?->managedUnitIds() ?? []),
                ],
            );

            try {
                return $next($request);
            } finally {
                self::reset();
            }
        });
    }

    /** Kembalikan ke role sesi (penting saat test memakai satu transaksi besar). */
    public static function reset(): void
    {
        try {
            DB::statement('RESET ROLE');
            DB::select("select set_config('app.role', '', true), set_config('app.user_id', '', true), set_config('app.unit_ids', '', true)");
        } catch (Throwable) {
            // Transaksi sudah gagal; rollback akan mengembalikan semuanya.
        }
    }
}
