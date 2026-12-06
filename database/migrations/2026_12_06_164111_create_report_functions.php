<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Function laporan (menu Laporan di panel admin). Semua menerima periode (tanggal WIB, inklusif)
 * dan p_partner_id: NULL = semua mitra, selain itu hanya data mitra tersebut. Aplikasi selalu
 * mengisi p_partner_id untuk akun mitra, sehingga pembatasan data terjadi di dalam query.
 *
 * Konvensi waktu: kolom timestamptz dikonversi dengan AT TIME ZONE 'Asia/Jakarta'; kolom timestamp
 * Laravel (created_at, disimpan UTC) lebih dulu ditandai UTC. Rental dihitung "terpakai" bila
 * statusnya confirmed/active/completed.
 */
return new class extends Migration
{
    public function up(): void
    {
        // 1. Pendapatan terverifikasi per hari per mitra + total berjalan (window function)
        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION fn_report_revenue(p_start date, p_end date, p_partner_id bigint DEFAULT NULL)
            RETURNS TABLE (
                paid_on date,
                partner_name varchar,
                transactions bigint,
                dp_amount numeric,
                full_amount numeric,
                penalty_amount numeric,
                revenue_total numeric,
                running_total numeric
            )
            LANGUAGE sql STABLE AS $$
                WITH verified AS (
                    SELECT
                        (COALESCE(pay.verified_at, pay.created_at AT TIME ZONE 'UTC') AT TIME ZONE 'Asia/Jakarta')::date AS paid_on,
                        v.partner_id,
                        pay.type,
                        pay.amount
                    FROM payments pay
                    JOIN rentals r ON r.id = pay.rental_id
                    JOIN vehicles v ON v.id = r.vehicle_id
                    WHERE pay.status = 'verified'
                      AND (p_partner_id IS NULL OR v.partner_id = p_partner_id)
                ), daily AS (
                    SELECT
                        paid_on,
                        partner_id,
                        COUNT(*) AS transactions,
                        COALESCE(SUM(amount) FILTER (WHERE type = 'dp'), 0) AS dp_amount,
                        COALESCE(SUM(amount) FILTER (WHERE type = 'full'), 0) AS full_amount,
                        COALESCE(SUM(amount) FILTER (WHERE type = 'penalty'), 0) AS penalty_amount,
                        SUM(amount) AS revenue_total
                    FROM verified
                    WHERE paid_on BETWEEN p_start AND p_end
                    GROUP BY paid_on, partner_id
                )
                SELECT
                    d.paid_on,
                    p.name,
                    d.transactions,
                    d.dp_amount::numeric(14,2),
                    d.full_amount::numeric(14,2),
                    d.penalty_amount::numeric(14,2),
                    d.revenue_total::numeric(14,2),
                    (SUM(d.revenue_total) OVER (ORDER BY d.paid_on, p.name ROWS UNBOUNDED PRECEDING))::numeric(14,2)
                FROM daily d
                JOIN partners p ON p.id = d.partner_id
                ORDER BY d.paid_on, p.name;
            $$;
        SQL);

        // 2. Transaksi sewa: booking yang dibuat dalam periode
        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION fn_report_rentals(p_start date, p_end date, p_partner_id bigint DEFAULT NULL)
            RETURNS TABLE (
                booking_code varchar,
                booked_on date,
                customer_name varchar,
                partner_name varchar,
                vehicle_label text,
                rent_start date,
                rent_end date,
                rent_days integer,
                with_driver boolean,
                rental_status varchar,
                bill_amount numeric
            )
            LANGUAGE sql STABLE AS $$
                SELECT
                    r.booking_code,
                    (r.created_at AT TIME ZONE 'UTC' AT TIME ZONE 'Asia/Jakarta')::date AS booked_on,
                    c.name,
                    p.name,
                    v.brand || ' ' || v.model || ' (' || v.plate_number || ')',
                    r.start_date,
                    r.end_date,
                    fn_rental_days(r.start_date, r.end_date),
                    r.driver_id IS NOT NULL,
                    r.status,
                    r.total_amount::numeric(14,2)
                FROM rentals r
                JOIN customers c ON c.id = r.customer_id
                JOIN vehicles v ON v.id = r.vehicle_id
                JOIN partners p ON p.id = v.partner_id
                WHERE (r.created_at AT TIME ZONE 'UTC' AT TIME ZONE 'Asia/Jakarta')::date BETWEEN p_start AND p_end
                  AND (p_partner_id IS NULL OR v.partner_id = p_partner_id)
                ORDER BY booked_on, r.booking_code;
            $$;
        SQL);

        // 3. Piutang: sewa terpakai yang masih punya sisa tagihan (memakai view v_rental_balance)
        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION fn_report_receivables(p_start date, p_end date, p_partner_id bigint DEFAULT NULL)
            RETURNS TABLE (
                booking_code varchar,
                customer_name varchar,
                customer_phone varchar,
                partner_name varchar,
                vehicle_label text,
                rent_end date,
                rental_status varchar,
                bill_amount numeric,
                penalty_amount numeric,
                paid_amount numeric,
                balance_due numeric,
                days_overdue integer
            )
            LANGUAGE sql STABLE AS $$
                SELECT
                    r.booking_code,
                    c.name,
                    c.phone,
                    p.name,
                    v.brand || ' ' || v.model || ' (' || v.plate_number || ')',
                    r.end_date,
                    r.status,
                    b.total_amount::numeric(14,2),
                    b.total_penalty::numeric(14,2),
                    b.total_paid::numeric(14,2),
                    b.balance_due::numeric(14,2),
                    GREATEST(0, (now() AT TIME ZONE 'Asia/Jakarta')::date - r.end_date)::integer AS days_overdue
                FROM v_rental_balance b
                JOIN rentals r ON r.id = b.rental_id
                JOIN customers c ON c.id = r.customer_id
                JOIN vehicles v ON v.id = r.vehicle_id
                JOIN partners p ON p.id = v.partner_id
                WHERE b.balance_due > 0
                  AND r.status IN ('confirmed', 'active', 'completed')
                  AND r.start_date BETWEEN p_start AND p_end
                  AND (p_partner_id IS NULL OR v.partner_id = p_partner_id)
                ORDER BY days_overdue DESC, b.balance_due DESC, r.booking_code;
            $$;
        SQL);

        // 4. Utilisasi armada: irisan rentang sewa/perawatan dengan periode (operator daterange *) + RANK()
        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION fn_report_fleet_utilization(p_start date, p_end date, p_partner_id bigint DEFAULT NULL)
            RETURNS TABLE (
                utilization_rank bigint,
                plate_number varchar,
                vehicle_label text,
                category_name varchar,
                partner_name varchar,
                period_days integer,
                rented_days integer,
                maintenance_days integer,
                idle_days integer,
                utilization_pct numeric,
                rental_value numeric
            )
            LANGUAGE sql STABLE AS $$
                WITH period AS (
                    SELECT daterange(p_start, p_end, '[]') AS span, (p_end - p_start + 1) AS days
                ), rented AS (
                    SELECT
                        r.vehicle_id,
                        SUM(upper(o.overlap) - lower(o.overlap)) AS rented_days,
                        SUM((upper(o.overlap) - lower(o.overlap)) * (r.daily_rate_snapshot + r.driver_fee_snapshot)) AS rental_value
                    FROM rentals r
                    CROSS JOIN period pr
                    CROSS JOIN LATERAL (SELECT daterange(r.start_date, r.end_date, '[]') * pr.span AS overlap) o
                    WHERE r.status IN ('confirmed', 'active', 'completed')
                      AND NOT isempty(o.overlap)
                    GROUP BY r.vehicle_id
                ), maintained AS (
                    SELECT
                        m.vehicle_id,
                        SUM(upper(o.overlap) - lower(o.overlap)) AS maintenance_days
                    FROM maintenances m
                    CROSS JOIN period pr
                    CROSS JOIN LATERAL (
                        SELECT daterange(m.started_at, GREATEST(m.started_at, COALESCE(m.finished_at, p_end)), '[]') * pr.span AS overlap
                    ) o
                    WHERE NOT isempty(o.overlap)
                    GROUP BY m.vehicle_id
                ), fleet AS (
                    SELECT
                        v.plate_number,
                        v.brand || ' ' || v.model AS vehicle_label,
                        vc.name AS category_name,
                        p.name AS partner_name,
                        pr.days AS period_days,
                        COALESCE(rt.rented_days, 0)::integer AS rented_days,
                        LEAST(COALESCE(mt.maintenance_days, 0), pr.days - COALESCE(rt.rented_days, 0))::integer AS maintenance_days,
                        COALESCE(rt.rental_value, 0) AS rental_value
                    FROM vehicles v
                    JOIN vehicle_categories vc ON vc.id = v.category_id
                    JOIN partners p ON p.id = v.partner_id
                    CROSS JOIN period pr
                    LEFT JOIN rented rt ON rt.vehicle_id = v.id
                    LEFT JOIN maintained mt ON mt.vehicle_id = v.id
                    WHERE p_partner_id IS NULL OR v.partner_id = p_partner_id
                )
                SELECT
                    RANK() OVER (ORDER BY f.rented_days DESC, f.rental_value DESC),
                    f.plate_number,
                    f.vehicle_label,
                    f.category_name,
                    f.partner_name,
                    f.period_days,
                    f.rented_days,
                    f.maintenance_days,
                    (f.period_days - f.rented_days - f.maintenance_days)::integer,
                    ROUND(100.0 * f.rented_days / f.period_days, 1),
                    f.rental_value::numeric(14,2)
                FROM fleet f
                ORDER BY 1, f.plate_number;
            $$;
        SQL);

        // 5. Denda & perawatan per kendaraan, ditutup laba kotor (pendapatan terverifikasi - biaya perawatan)
        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION fn_report_penalties_maintenance(p_start date, p_end date, p_partner_id bigint DEFAULT NULL)
            RETURNS TABLE (
                plate_number varchar,
                vehicle_label text,
                partner_name varchar,
                late_amount numeric,
                damage_amount numeric,
                fuel_amount numeric,
                other_amount numeric,
                penalty_total numeric,
                maintenance_jobs bigint,
                maintenance_cost numeric,
                maintenance_days integer,
                revenue_total numeric,
                gross_profit numeric
            )
            LANGUAGE sql STABLE AS $$
                WITH fines AS (
                    SELECT
                        r.vehicle_id,
                        COALESCE(SUM(pe.amount) FILTER (WHERE pe.type = 'late'), 0) AS late_amount,
                        COALESCE(SUM(pe.amount) FILTER (WHERE pe.type = 'damage'), 0) AS damage_amount,
                        COALESCE(SUM(pe.amount) FILTER (WHERE pe.type = 'fuel'), 0) AS fuel_amount,
                        COALESCE(SUM(pe.amount) FILTER (WHERE pe.type = 'other'), 0) AS other_amount,
                        SUM(pe.amount) AS penalty_total
                    FROM penalties pe
                    JOIN rentals r ON r.id = pe.rental_id
                    WHERE (pe.created_at AT TIME ZONE 'UTC' AT TIME ZONE 'Asia/Jakarta')::date BETWEEN p_start AND p_end
                    GROUP BY r.vehicle_id
                ), upkeep AS (
                    SELECT
                        m.vehicle_id,
                        COUNT(*) AS maintenance_jobs,
                        SUM(m.cost) AS maintenance_cost,
                        SUM(upper(o.overlap) - lower(o.overlap)) AS maintenance_days
                    FROM maintenances m
                    CROSS JOIN LATERAL (
                        SELECT daterange(m.started_at, GREATEST(m.started_at, COALESCE(m.finished_at, p_end)), '[]')
                             * daterange(p_start, p_end, '[]') AS overlap
                    ) o
                    WHERE m.started_at BETWEEN p_start AND p_end
                    GROUP BY m.vehicle_id
                ), income AS (
                    SELECT r.vehicle_id, SUM(pay.amount) AS revenue_total
                    FROM payments pay
                    JOIN rentals r ON r.id = pay.rental_id
                    WHERE pay.status = 'verified'
                      AND (COALESCE(pay.verified_at, pay.created_at AT TIME ZONE 'UTC') AT TIME ZONE 'Asia/Jakarta')::date BETWEEN p_start AND p_end
                    GROUP BY r.vehicle_id
                )
                SELECT
                    v.plate_number,
                    v.brand || ' ' || v.model,
                    p.name,
                    COALESCE(f.late_amount, 0)::numeric(14,2),
                    COALESCE(f.damage_amount, 0)::numeric(14,2),
                    COALESCE(f.fuel_amount, 0)::numeric(14,2),
                    COALESCE(f.other_amount, 0)::numeric(14,2),
                    COALESCE(f.penalty_total, 0)::numeric(14,2),
                    COALESCE(u.maintenance_jobs, 0),
                    COALESCE(u.maintenance_cost, 0)::numeric(14,2),
                    COALESCE(u.maintenance_days, 0)::integer,
                    COALESCE(i.revenue_total, 0)::numeric(14,2),
                    (COALESCE(i.revenue_total, 0) - COALESCE(u.maintenance_cost, 0))::numeric(14,2)
                FROM vehicles v
                JOIN partners p ON p.id = v.partner_id
                LEFT JOIN fines f ON f.vehicle_id = v.id
                LEFT JOIN upkeep u ON u.vehicle_id = v.id
                LEFT JOIN income i ON i.vehicle_id = v.id
                WHERE (f.vehicle_id IS NOT NULL OR u.vehicle_id IS NOT NULL OR i.vehicle_id IS NOT NULL)
                  AND (p_partner_id IS NULL OR v.partner_id = p_partner_id)
                ORDER BY 13 ASC, v.plate_number;
            $$;
        SQL);

        // 6. Kinerja mitra dengan baris TOTAL (GROUPING SETS)
        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION fn_report_partner_performance(p_start date, p_end date, p_partner_id bigint DEFAULT NULL)
            RETURNS TABLE (
                partner_name varchar,
                fleet_size bigint,
                bookings bigint,
                completed bigint,
                cancelled bigint,
                cancel_rate_pct numeric,
                revenue_total numeric,
                utilization_pct numeric,
                is_total boolean
            )
            LANGUAGE sql STABLE AS $$
                WITH scoped AS (
                    SELECT p.id, p.name
                    FROM partners p
                    WHERE p_partner_id IS NULL OR p.id = p_partner_id
                ), fleet AS (
                    SELECT v.partner_id, COUNT(*) AS fleet_size
                    FROM vehicles v
                    GROUP BY v.partner_id
                ), booking AS (
                    SELECT
                        v.partner_id,
                        COUNT(*) AS bookings,
                        COUNT(*) FILTER (WHERE r.status = 'completed') AS completed,
                        COUNT(*) FILTER (WHERE r.status = 'cancelled') AS cancelled
                    FROM rentals r
                    JOIN vehicles v ON v.id = r.vehicle_id
                    WHERE (r.created_at AT TIME ZONE 'UTC' AT TIME ZONE 'Asia/Jakarta')::date BETWEEN p_start AND p_end
                    GROUP BY v.partner_id
                ), income AS (
                    SELECT v.partner_id, SUM(pay.amount) AS revenue_total
                    FROM payments pay
                    JOIN rentals r ON r.id = pay.rental_id
                    JOIN vehicles v ON v.id = r.vehicle_id
                    WHERE pay.status = 'verified'
                      AND (COALESCE(pay.verified_at, pay.created_at AT TIME ZONE 'UTC') AT TIME ZONE 'Asia/Jakarta')::date BETWEEN p_start AND p_end
                    GROUP BY v.partner_id
                ), usage AS (
                    SELECT v.partner_id, SUM(upper(o.overlap) - lower(o.overlap)) AS rented_days
                    FROM rentals r
                    JOIN vehicles v ON v.id = r.vehicle_id
                    CROSS JOIN LATERAL (
                        SELECT daterange(r.start_date, r.end_date, '[]') * daterange(p_start, p_end, '[]') AS overlap
                    ) o
                    WHERE r.status IN ('confirmed', 'active', 'completed')
                      AND NOT isempty(o.overlap)
                    GROUP BY v.partner_id
                ), base AS (
                    SELECT
                        s.name,
                        COALESCE(f.fleet_size, 0) AS fleet_size,
                        COALESCE(b.bookings, 0) AS bookings,
                        COALESCE(b.completed, 0) AS completed,
                        COALESCE(b.cancelled, 0) AS cancelled,
                        COALESCE(i.revenue_total, 0) AS revenue_total,
                        COALESCE(u.rented_days, 0) AS rented_days
                    FROM scoped s
                    LEFT JOIN fleet f ON f.partner_id = s.id
                    LEFT JOIN booking b ON b.partner_id = s.id
                    LEFT JOIN income i ON i.partner_id = s.id
                    LEFT JOIN usage u ON u.partner_id = s.id
                )
                SELECT
                    CASE WHEN GROUPING(name) = 1 THEN 'TOTAL' ELSE name END::varchar,
                    SUM(fleet_size)::bigint,
                    SUM(bookings)::bigint,
                    SUM(completed)::bigint,
                    SUM(cancelled)::bigint,
                    COALESCE(ROUND(100.0 * SUM(cancelled) / NULLIF(SUM(bookings), 0), 1), 0),
                    SUM(revenue_total)::numeric(14,2),
                    COALESCE(ROUND(100.0 * SUM(rented_days) / NULLIF(SUM(fleet_size) * (p_end - p_start + 1), 0), 1), 0),
                    GROUPING(name) = 1
                FROM base
                GROUP BY GROUPING SETS ((name), ())
                ORDER BY GROUPING(name), SUM(revenue_total) DESC, name;
            $$;
        SQL);
    }

    public function down(): void
    {
        foreach (['revenue', 'rentals', 'receivables', 'fleet_utilization', 'penalties_maintenance', 'partner_performance'] as $report) {
            DB::unprepared("DROP FUNCTION IF EXISTS fn_report_{$report}(date, date, bigint)");
        }
    }
};
