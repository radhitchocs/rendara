<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Row Level Security. Request web berjalan sebagai role `sipinjam_app` (SET LOCAL ROLE, tanpa hak
 * bypass) dengan konteks app.role / app.user_id / app.unit_ids per transaksi — lihat
 * App\Http\Middleware\ApplyDatabaseContext.
 *
 * - Katalog (rooms, assets, asset_stocks): semua boleh membaca (denah publik); ubah hanya unit pengelola.
 * - Transaksi (bookings, booking_items, approvals, handovers, maintenances): hanya pemilik pengajuan,
 *   pengelola unit terkait, atau pimpinan/superadmin.
 */
return new class extends Migration
{
    private const APP_ROLE = 'sipinjam_app';

    public function up(): void
    {
        $role = self::APP_ROLE;

        DB::unprepared(<<<SQL
            DO \$\$
            BEGIN
                IF NOT EXISTS (SELECT 1 FROM pg_roles WHERE rolname = '{$role}') THEN
                    CREATE ROLE {$role} NOLOGIN NOSUPERUSER NOBYPASSRLS;
                END IF;
            END \$\$;
            GRANT {$role} TO CURRENT_USER;
            GRANT USAGE ON SCHEMA public TO {$role};
            GRANT SELECT, INSERT, UPDATE, DELETE ON ALL TABLES IN SCHEMA public TO {$role};
            GRANT USAGE, SELECT, UPDATE ON ALL SEQUENCES IN SCHEMA public TO {$role};
            ALTER DEFAULT PRIVILEGES IN SCHEMA public GRANT SELECT, INSERT, UPDATE, DELETE ON TABLES TO {$role};
            ALTER DEFAULT PRIVILEGES IN SCHEMA public GRANT USAGE, SELECT, UPDATE ON SEQUENCES TO {$role};
        SQL);

        // Katalog: baca bebas, tulis per unit pengelola
        foreach (['rooms', 'assets', 'asset_stocks'] as $table) {
            DB::unprepared(<<<SQL
                ALTER TABLE {$table} ENABLE ROW LEVEL SECURITY;
                ALTER TABLE {$table} FORCE ROW LEVEL SECURITY;
                CREATE POLICY {$table}_read ON {$table} FOR SELECT USING (true);
                CREATE POLICY {$table}_insert ON {$table} FOR INSERT WITH CHECK (fn_ctx_can_manage(unit_id));
                CREATE POLICY {$table}_update ON {$table} FOR UPDATE USING (fn_ctx_can_manage(unit_id)) WITH CHECK (fn_ctx_can_manage(unit_id));
                CREATE POLICY {$table}_delete ON {$table} FOR DELETE USING (fn_ctx_can_manage(unit_id));
            SQL);
        }

        DB::unprepared(<<<'SQL'
            ALTER TABLE bookings ENABLE ROW LEVEL SECURITY;
            ALTER TABLE bookings FORCE ROW LEVEL SECURITY;
            CREATE POLICY bookings_scope ON bookings FOR ALL
                USING (
                    fn_ctx_sees_all()
                    OR user_id = fn_ctx_user_id()
                    OR (fn_ctx_role() IN ('laboran', 'tu') AND unit_id = ANY (fn_ctx_unit_ids()))
                )
                WITH CHECK (
                    fn_ctx_sees_all()
                    OR user_id = fn_ctx_user_id()
                    OR (fn_ctx_role() IN ('laboran', 'tu') AND unit_id = ANY (fn_ctx_unit_ids()))
                );

            ALTER TABLE maintenances ENABLE ROW LEVEL SECURITY;
            ALTER TABLE maintenances FORCE ROW LEVEL SECURITY;
            CREATE POLICY maintenances_scope ON maintenances FOR ALL
                USING (fn_ctx_sees_all() OR (fn_ctx_role() IN ('laboran', 'tu') AND unit_id = ANY (fn_ctx_unit_ids())))
                WITH CHECK (fn_ctx_role() IN ('system', 'superadmin') OR (fn_ctx_role() IN ('laboran', 'tu') AND unit_id = ANY (fn_ctx_unit_ids())));
        SQL);

        // Anak dari bookings: mengikuti visibilitas pengajuannya (subquery ikut tersaring RLS bookings)
        foreach (['booking_items', 'approvals', 'handovers'] as $table) {
            DB::unprepared(<<<SQL
                ALTER TABLE {$table} ENABLE ROW LEVEL SECURITY;
                ALTER TABLE {$table} FORCE ROW LEVEL SECURITY;
                CREATE POLICY {$table}_scope ON {$table} FOR ALL
                    USING (EXISTS (SELECT 1 FROM bookings b WHERE b.id = {$table}.booking_id))
                    WITH CHECK (EXISTS (SELECT 1 FROM bookings b WHERE b.id = {$table}.booking_id));
            SQL);
        }
    }

    public function down(): void
    {
        foreach (['rooms', 'assets', 'asset_stocks'] as $table) {
            DB::unprepared("DROP POLICY IF EXISTS {$table}_read ON {$table}; DROP POLICY IF EXISTS {$table}_insert ON {$table}; DROP POLICY IF EXISTS {$table}_update ON {$table}; DROP POLICY IF EXISTS {$table}_delete ON {$table}; ALTER TABLE {$table} DISABLE ROW LEVEL SECURITY;");
        }
        foreach (['bookings', 'maintenances', 'booking_items', 'approvals', 'handovers'] as $table) {
            DB::unprepared("DROP POLICY IF EXISTS {$table}_scope ON {$table}; ALTER TABLE {$table} DISABLE ROW LEVEL SECURITY;");
        }
    }
};
