<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Database production dipakai ulang dari proyek Rendara (penyewaan kendaraan). migrate:fresh menghapus
 * tabelnya, tetapi function PostgreSQL-nya tertinggal. Function berikut tidak dipakai SIPinjam FIK dan
 * tidak dirujuk objek lain, jadi dihapus agar katalog hanya berisi objek SIPinjam.
 */
return new class extends Migration
{
    /** @var array<int, string> */
    private const LEFTOVER_FUNCTIONS = [
        'fn_calculate_total',
        'fn_distance_km',
        'fn_partners_nearby',
        'fn_partners_with_availability',
        'fn_rental_days',
        'fn_report_fleet_utilization',
        'fn_report_partner_performance',
        'fn_report_penalties_maintenance',
        'fn_report_receivables',
        'fn_report_rentals',
        'fn_report_revenue',
        'fn_trg_maintenances_sync_vehicle_status',
        'fn_trg_rentals_late_penalty',
        'fn_trg_rentals_sync_vehicle_status',
        'fn_trg_rentals_validate_partner_and_type',
    ];

    public function up(): void
    {
        // Tanpa CASCADE: bila ternyata masih ada objek yang bergantung, migrasi gagal alih-alih ikut menghapusnya.
        $functions = DB::select(
            "SELECT p.oid::regprocedure::text AS signature
             FROM pg_proc p JOIN pg_namespace n ON n.oid = p.pronamespace
             WHERE n.nspname = 'public' AND p.proname = ANY (?)",
            ['{'.implode(',', self::LEFTOVER_FUNCTIONS).'}'],
        );

        foreach ($functions as $function) {
            DB::unprepared("DROP FUNCTION {$function->signature}");
        }
    }

    /** Function Rendara tidak dibuat ulang; definisinya ada di repositori Rendara. */
    public function down(): void {}
};
