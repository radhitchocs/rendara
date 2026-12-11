<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Laporan: materialized view (diperbarui cron/tombol admin dengan REFRESH ... CONCURRENTLY) dan
 * function fn_report_*(p_start date, p_end date, p_unit_id bigint). p_unit_id NULL = semua unit;
 * aplikasi selalu mengisinya untuk laboran/TU sehingga pembatasan unit terjadi di query.
 */
return new class extends Migration
{
    public function up(): void
    {
        // ------------------------------------------------------------------
        // mv_room_utilization: menit terpakai per ruang × tanggal × jam × sumber (07.00–21.00 WIB)
        // ------------------------------------------------------------------
        DB::unprepared(<<<'SQL'
            CREATE MATERIALIZED VIEW mv_room_utilization AS
            WITH hours AS (
                SELECT o.room_id, o.source_type,
                       slot AS slot_start,
                       tstzrange(slot, slot + interval '1 hour', '[)') * o.period AS overlap
                FROM occupancies o
                CROSS JOIN LATERAL generate_series(
                    date_trunc('hour', lower(o.period) AT TIME ZONE 'Asia/Jakarta') AT TIME ZONE 'Asia/Jakarta',
                    upper(o.period) - interval '1 second',
                    interval '1 hour'
                ) AS slot
                WHERE o.room_id IS NOT NULL
                  AND o.state <> 'menunggu'
            )
            SELECT room_id,
                   (slot_start AT TIME ZONE 'Asia/Jakarta')::date AS slot_date,
                   EXTRACT(HOUR FROM slot_start AT TIME ZONE 'Asia/Jakarta')::smallint AS slot_hour,
                   source_type,
                   SUM(EXTRACT(EPOCH FROM upper(overlap) - lower(overlap)) / 60)::integer AS minutes
            FROM hours
            WHERE NOT isempty(overlap)
              AND EXTRACT(HOUR FROM slot_start AT TIME ZONE 'Asia/Jakarta') BETWEEN 7 AND 20
            GROUP BY 1, 2, 3, 4;

            CREATE UNIQUE INDEX mv_room_utilization_key ON mv_room_utilization (room_id, slot_date, slot_hour, source_type);
            CREATE INDEX mv_room_utilization_date ON mv_room_utilization (slot_date);
        SQL);

        // ------------------------------------------------------------------
        // mv_stock_demand: permintaan & puncak pemakaian stok per hari (slot 30 menit)
        // ------------------------------------------------------------------
        DB::unprepared(<<<'SQL'
            CREATE MATERIALIZED VIEW mv_stock_demand AS
            WITH requests AS (
                SELECT bi.asset_stock_id AS stock_id, b.status, bi.quantity, b.period,
                       (lower(b.period) AT TIME ZONE 'Asia/Jakarta')::date AS day
                FROM booking_items bi
                JOIN bookings b ON b.id = bi.booking_id
                WHERE bi.asset_stock_id IS NOT NULL AND b.status <> 'draft'
            ), slots AS (
                SELECT r.stock_id, r.day, s.slot, SUM(r.quantity) AS in_use
                FROM requests r
                CROSS JOIN LATERAL generate_series(lower(r.period), upper(r.period) - interval '1 second', interval '30 minutes') AS s(slot)
                WHERE r.status IN ('diajukan', 'disetujui_1', 'disetujui', 'dipinjam', 'terlambat', 'selesai')
                GROUP BY 1, 2, 3
            )
            SELECT r.stock_id, r.day,
                   COUNT(*)::integer AS requests,
                   SUM(r.quantity)::integer AS requested_quantity,
                   COUNT(*) FILTER (WHERE r.status IN ('ditolak', 'dibatalkan', 'kedaluwarsa'))::integer AS unfulfilled,
                   COALESCE((SELECT MAX(s.in_use) FROM slots s WHERE s.stock_id = r.stock_id AND s.day = r.day), 0)::integer AS peak_in_use
            FROM requests r
            GROUP BY r.stock_id, r.day;

            CREATE UNIQUE INDEX mv_stock_demand_key ON mv_stock_demand (stock_id, day);
        SQL);

        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION fn_refresh_report_views() RETURNS void
            LANGUAGE plpgsql SECURITY DEFINER SET search_path = public AS $$
            BEGIN
                REFRESH MATERIALIZED VIEW CONCURRENTLY mv_room_utilization;
                REFRESH MATERIALIZED VIEW CONCURRENTLY mv_stock_demand;
            END $$;
        SQL);

        // 1. Utilisasi ruang: ranking (RANK window) + jam puncak (mode)
        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION fn_report_room_utilization(p_start date, p_end date, p_unit_id bigint DEFAULT NULL)
            RETURNS TABLE (
                utilization_rank bigint, room_code varchar, room_name varchar, floor_name varchar, capacity integer,
                available_hours numeric, course_hours numeric, booking_hours numeric, maintenance_hours numeric,
                utilization_pct numeric, peak_hour text
            )
            LANGUAGE sql STABLE AS $$
                WITH rooms_in_scope AS (
                    SELECT r.id, r.code, r.name, f.name AS floor_name, r.capacity
                    FROM rooms r JOIN floors f ON f.id = r.floor_id
                    WHERE r.is_bookable AND (p_unit_id IS NULL OR r.unit_id = p_unit_id)
                ), usage AS (
                    SELECT u.room_id,
                           SUM(u.minutes) FILTER (WHERE u.source_type = 'kuliah') AS course_min,
                           SUM(u.minutes) FILTER (WHERE u.source_type = 'peminjaman') AS booking_min,
                           SUM(u.minutes) FILTER (WHERE u.source_type = 'perawatan') AS maintenance_min,
                           mode() WITHIN GROUP (ORDER BY u.slot_hour) FILTER (WHERE u.source_type <> 'perawatan') AS peak
                    FROM mv_room_utilization u
                    WHERE u.slot_date BETWEEN p_start AND p_end
                    GROUP BY u.room_id
                ), totals AS (
                    SELECT r.*, (p_end - p_start + 1) * 14 AS available,
                           COALESCE(u.course_min, 0) / 60.0 AS course_h,
                           COALESCE(u.booking_min, 0) / 60.0 AS booking_h,
                           COALESCE(u.maintenance_min, 0) / 60.0 AS maintenance_h,
                           u.peak
                    FROM rooms_in_scope r LEFT JOIN usage u ON u.room_id = r.id
                )
                SELECT RANK() OVER (ORDER BY course_h + booking_h DESC),
                       code, name, floor_name, capacity,
                       available::numeric, round(course_h, 1), round(booking_h, 1), round(maintenance_h, 1),
                       round(100.0 * (course_h + booking_h) / NULLIF(available, 0), 1),
                       CASE WHEN peak IS NULL THEN '-' ELSE lpad(peak::text, 2, '0') || '.00' END
                FROM totals
                ORDER BY 1, code;
            $$;
        SQL);

        // 1b. Heatmap jam × hari: rata-rata % ruang terpakai (generate_series untuk penyebut)
        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION fn_report_utilization_heatmap(p_start date, p_end date, p_unit_id bigint DEFAULT NULL)
            RETURNS TABLE (slot_label text, senin numeric, selasa numeric, rabu numeric, kamis numeric, jumat numeric, sabtu numeric, minggu numeric)
            LANGUAGE sql STABLE AS $$
                WITH rooms_in_scope AS (
                    SELECT id FROM rooms WHERE is_bookable AND (p_unit_id IS NULL OR unit_id = p_unit_id)
                ), days AS (
                    SELECT EXTRACT(ISODOW FROM d)::int AS dow, COUNT(*) AS n
                    FROM generate_series(p_start, p_end, interval '1 day') AS d
                    GROUP BY 1
                ), used AS (
                    SELECT EXTRACT(ISODOW FROM u.slot_date)::int AS dow, u.slot_hour, SUM(u.minutes) AS minutes
                    FROM mv_room_utilization u
                    WHERE u.slot_date BETWEEN p_start AND p_end AND u.source_type <> 'perawatan'
                      AND u.room_id IN (SELECT id FROM rooms_in_scope)
                    GROUP BY 1, 2
                ), grid AS (
                    SELECT h AS slot_hour, d.dow,
                           round(100.0 * COALESCE(u.minutes, 0) / NULLIF(d.n * (SELECT COUNT(*) FROM rooms_in_scope) * 60, 0), 1) AS pct
                    FROM generate_series(7, 20) AS h
                    CROSS JOIN days d
                    LEFT JOIN used u ON u.dow = d.dow AND u.slot_hour = h
                )
                SELECT lpad(slot_hour::text, 2, '0') || '.00–' || lpad((slot_hour + 1)::text, 2, '0') || '.00',
                       COALESCE(MAX(pct) FILTER (WHERE dow = 1), 0), COALESCE(MAX(pct) FILTER (WHERE dow = 2), 0),
                       COALESCE(MAX(pct) FILTER (WHERE dow = 3), 0), COALESCE(MAX(pct) FILTER (WHERE dow = 4), 0),
                       COALESCE(MAX(pct) FILTER (WHERE dow = 5), 0), COALESCE(MAX(pct) FILTER (WHERE dow = 6), 0),
                       COALESCE(MAX(pct) FILTER (WHERE dow = 7), 0)
                FROM grid
                GROUP BY slot_hour
                ORDER BY slot_hour;
            $$;
        SQL);

        // 2. Permintaan vs stok → rekomendasi pengadaan
        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION fn_report_stock_demand(p_start date, p_end date, p_unit_id bigint DEFAULT NULL)
            RETURNS TABLE (
                stock_code varchar, stock_name varchar, unit_name varchar, stock_quantity integer, requests bigint,
                requested_quantity bigint, unfulfilled bigint, peak_in_use integer, days_at_capacity bigint, recommendation text
            )
            LANGUAGE sql STABLE AS $$
                SELECT s.code, s.name, u.name, s.quantity,
                       COALESCE(SUM(d.requests), 0)::bigint,
                       COALESCE(SUM(d.requested_quantity), 0)::bigint,
                       COALESCE(SUM(d.unfulfilled), 0)::bigint,
                       COALESCE(MAX(d.peak_in_use), 0)::integer,
                       COUNT(*) FILTER (WHERE d.peak_in_use >= s.quantity)::bigint,
                       CASE
                           WHEN COUNT(*) FILTER (WHERE d.peak_in_use >= s.quantity) >= 3 THEN 'Tambah stok — sering penuh'
                           WHEN COUNT(*) FILTER (WHERE d.peak_in_use >= s.quantity) >= 1 THEN 'Pantau — pernah penuh'
                           WHEN COALESCE(MAX(d.peak_in_use), 0) = 0 THEN 'Jarang dipinjam'
                           ELSE 'Cukup'
                       END
                FROM asset_stocks s
                JOIN units u ON u.id = s.unit_id
                LEFT JOIN mv_stock_demand d ON d.stock_id = s.id AND d.day BETWEEN p_start AND p_end
                WHERE p_unit_id IS NULL OR s.unit_id = p_unit_id
                GROUP BY s.id, s.code, s.name, u.name, s.quantity
                ORDER BY 9 DESC, 6 DESC, s.code;
            $$;
        SQL);

        // 3. Lama persetujuan per unit & tingkat: rata-rata, median, p90 (percentile_cont) + total (GROUPING SETS)
        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION fn_report_approval_duration(p_start date, p_end date, p_unit_id bigint DEFAULT NULL)
            RETURNS TABLE (
                unit_name varchar, level_label text, decided bigint, approved bigint, rejected bigint,
                rejection_pct numeric, avg_hours numeric, median_hours numeric, p90_hours numeric, is_total boolean
            )
            LANGUAGE sql STABLE AS $$
                WITH decided AS (
                    SELECT un.name AS unit_name, a.level, a.decision,
                           EXTRACT(EPOCH FROM a.decided_at - a.created_at) / 3600.0 AS hours
                    FROM approvals a
                    JOIN bookings b ON b.id = a.booking_id
                    JOIN units un ON un.id = b.unit_id
                    WHERE a.decision IN ('disetujui', 'ditolak')
                      AND (a.decided_at AT TIME ZONE 'Asia/Jakarta')::date BETWEEN p_start AND p_end
                      AND (p_unit_id IS NULL OR b.unit_id = p_unit_id)
                )
                SELECT CASE WHEN GROUPING(unit_name) = 1 THEN 'TOTAL' ELSE unit_name END::varchar,
                       CASE WHEN GROUPING(level) = 1 THEN 'Semua' ELSE 'Tingkat ' || level END,
                       COUNT(*), COUNT(*) FILTER (WHERE decision = 'disetujui'), COUNT(*) FILTER (WHERE decision = 'ditolak'),
                       round(100.0 * COUNT(*) FILTER (WHERE decision = 'ditolak') / NULLIF(COUNT(*), 0), 1),
                       round(AVG(hours)::numeric, 1),
                       round(percentile_cont(0.5) WITHIN GROUP (ORDER BY hours)::numeric, 1),
                       round(percentile_cont(0.9) WITHIN GROUP (ORDER BY hours)::numeric, 1),
                       GROUPING(unit_name) = 1
                FROM decided
                GROUP BY GROUPING SETS ((unit_name, level), ())
                ORDER BY GROUPING(unit_name), unit_name, level;
            $$;
        SQL);

        // 4. Keterlambatan & kerusakan per peminjam
        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION fn_report_late_damage(p_start date, p_end date, p_unit_id bigint DEFAULT NULL)
            RETURNS TABLE (
                borrower_name varchar, borrower_role varchar, returns bigint, late_returns bigint, avg_late_minutes numeric,
                damaged bigint, penalty_points bigint, blocked_until text, points_rank bigint
            )
            LANGUAGE sql STABLE AS $$
                WITH returned AS (
                    SELECT b.user_id, h.late_minutes, h.is_damaged, b.id AS booking_id
                    FROM handovers h
                    JOIN bookings b ON b.id = h.booking_id
                    WHERE h.checked_in_at IS NOT NULL
                      AND (h.checked_in_at AT TIME ZONE 'Asia/Jakarta')::date BETWEEN p_start AND p_end
                      AND (p_unit_id IS NULL OR b.unit_id = p_unit_id)
                ), points AS (
                    SELECT p.user_id, SUM(p.points) AS points
                    FROM penalty_points p
                    LEFT JOIN bookings b ON b.id = p.booking_id
                    WHERE (p.created_at AT TIME ZONE 'Asia/Jakarta')::date BETWEEN p_start AND p_end
                      AND (p_unit_id IS NULL OR b.unit_id = p_unit_id)
                    GROUP BY p.user_id
                )
                SELECT u.name, u.role,
                       COUNT(r.booking_id),
                       COUNT(r.booking_id) FILTER (WHERE r.late_minutes > fn_rule('late_grace_minutes')),
                       round(AVG(r.late_minutes) FILTER (WHERE r.late_minutes > 0), 0),
                       COUNT(r.booking_id) FILTER (WHERE r.is_damaged),
                       COALESCE(MAX(pt.points), 0)::bigint,
                       CASE WHEN u.blocked_until > now() THEN to_char(u.blocked_until AT TIME ZONE 'Asia/Jakarta', 'DD-MM-YYYY') ELSE '-' END,
                       DENSE_RANK() OVER (ORDER BY COALESCE(MAX(pt.points), 0) DESC)
                FROM users u
                LEFT JOIN returned r ON r.user_id = u.id
                LEFT JOIN points pt ON pt.user_id = u.id
                WHERE u.role IN ('mahasiswa', 'ormawa', 'dosen')
                GROUP BY u.id, u.name, u.role, u.blocked_until
                HAVING COUNT(r.booking_id) > 0 OR COALESCE(MAX(pt.points), 0) > 0
                ORDER BY 9, 2;
            $$;
        SQL);

        // 5. Biaya perawatan per bulan per ruang/aset + kumulatif (SUM OVER)
        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION fn_report_maintenance_cost(p_start date, p_end date, p_unit_id bigint DEFAULT NULL)
            RETURNS TABLE (
                month_label text, target_name varchar, target_type text, jobs bigint, cost numeric, downtime_hours numeric, cumulative_cost numeric
            )
            LANGUAGE sql STABLE AS $$
                WITH monthly AS (
                    SELECT date_trunc('month', lower(m.period) AT TIME ZONE 'Asia/Jakarta')::date AS month,
                           COALESCE(r.name, a.name) AS target_name,
                           CASE WHEN m.room_id IS NOT NULL THEN 'Ruang' ELSE 'Aset' END AS target_type,
                           COUNT(*) AS jobs, SUM(m.cost) AS cost,
                           SUM(EXTRACT(EPOCH FROM upper(m.period) - lower(m.period)) / 3600.0) AS downtime
                    FROM maintenances m
                    LEFT JOIN rooms r ON r.id = m.room_id
                    LEFT JOIN assets a ON a.id = m.asset_id
                    WHERE m.status <> 'dibatalkan'
                      AND (lower(m.period) AT TIME ZONE 'Asia/Jakarta')::date BETWEEN p_start AND p_end
                      AND (p_unit_id IS NULL OR m.unit_id = p_unit_id)
                    GROUP BY 1, 2, 3
                )
                SELECT to_char(month, 'YYYY-MM'), target_name, target_type, jobs, cost::numeric(14,2), round(downtime::numeric, 1),
                       (SUM(cost) OVER (ORDER BY month, target_name ROWS UNBOUNDED PRECEDING))::numeric(14,2)
                FROM monthly
                ORDER BY month, target_name;
            $$;
        SQL);

        // 6. Rekap per unit dan per peminjam (GROUPING SETS dengan subtotal unit dan total)
        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION fn_report_booking_recap(p_start date, p_end date, p_unit_id bigint DEFAULT NULL)
            RETURNS TABLE (
                unit_name varchar, borrower_name varchar, bookings bigint, approved bigint, rejected bigint, cancelled bigint,
                waitlisted bigint, booked_hours numeric, is_total boolean
            )
            LANGUAGE sql STABLE AS $$
                WITH scoped AS (
                    SELECT un.name AS unit_name, u.name AS borrower_name, b.status, b.period,
                           EXISTS (SELECT 1 FROM waitlists w WHERE w.booking_id = b.id) AS was_waitlisted
                    FROM bookings b
                    JOIN units un ON un.id = b.unit_id
                    JOIN users u ON u.id = b.user_id
                    WHERE (lower(b.period) AT TIME ZONE 'Asia/Jakarta')::date BETWEEN p_start AND p_end
                      AND (p_unit_id IS NULL OR b.unit_id = p_unit_id)
                )
                SELECT CASE WHEN GROUPING(unit_name) = 1 THEN 'TOTAL' ELSE unit_name END::varchar,
                       CASE WHEN GROUPING(borrower_name) = 1 THEN '(subtotal)' ELSE borrower_name END::varchar,
                       COUNT(*),
                       COUNT(*) FILTER (WHERE status IN ('disetujui', 'dipinjam', 'terlambat', 'selesai')),
                       COUNT(*) FILTER (WHERE status = 'ditolak'),
                       COUNT(*) FILTER (WHERE status IN ('dibatalkan', 'kedaluwarsa')),
                       COUNT(*) FILTER (WHERE was_waitlisted),
                       round(SUM(EXTRACT(EPOCH FROM upper(period) - lower(period)) / 3600.0)
                             FILTER (WHERE status IN ('disetujui', 'dipinjam', 'terlambat', 'selesai'))::numeric, 1),
                       GROUPING(borrower_name) = 1
                FROM scoped
                GROUP BY GROUPING SETS ((unit_name, borrower_name), (unit_name), ())
                ORDER BY GROUPING(unit_name), unit_name, GROUPING(borrower_name), 3 DESC;
            $$;
        SQL);
    }

    public function down(): void
    {
        foreach (['room_utilization', 'utilization_heatmap', 'stock_demand', 'approval_duration', 'late_damage', 'maintenance_cost', 'booking_recap'] as $report) {
            DB::unprepared("DROP FUNCTION IF EXISTS fn_report_{$report}(date, date, bigint)");
        }
        DB::unprepared('DROP FUNCTION IF EXISTS fn_refresh_report_views()');
        DB::unprepared('DROP MATERIALIZED VIEW IF EXISTS mv_stock_demand');
        DB::unprepared('DROP MATERIALIZED VIEW IF EXISTS mv_room_utilization');
    }
};
