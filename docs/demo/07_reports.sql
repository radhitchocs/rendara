-- ============================================================================
-- Skenario Demo 07: Function Laporan (menu Laporan di panel admin)
-- Sistem Rental Kendaraan Rendara
-- ============================================================================
-- Deskripsi:
-- Enam function fn_report_* yang menjadi sumber data menu Laporan. Hasil yang
-- sama dipakai pratinjau PDF, pratinjau Excel, dan file .xlsx.
-- Parameter: (p_start date, p_end date, p_partner_id bigint)
--   p_partner_id NULL = semua mitra; akun mitra selalu dikunci ke mitranya.
-- Teknik yang diperlihatkan: CTE, agregat FILTER, window function (SUM OVER,
-- RANK), irisan rentang tanggal (daterange * daterange), LATERAL, GROUPING SETS.
-- Ganti periode di bawah sesuai data Anda.
-- ============================================================================

\set p_start '''2026-11-01'''
\set p_end '''2026-11-30'''

-- ============================================================================
-- 1. Pendapatan per hari per mitra + total berjalan (SUM(...) OVER)
-- ============================================================================
SELECT * FROM fn_report_revenue(:p_start, :p_end, NULL);

-- Filter mitra ditegakkan di query: hanya mitra id 1
SELECT * FROM fn_report_revenue(:p_start, :p_end, 1);

-- ============================================================================
-- 2. Transaksi sewa (booking dibuat dalam periode)
-- ============================================================================
SELECT booking_code, booked_on, partner_name, rent_days, with_driver, rental_status, bill_amount
FROM fn_report_rentals(:p_start, :p_end, NULL);

-- ============================================================================
-- 3. Piutang: sisa tagihan dari view v_rental_balance
-- ============================================================================
SELECT * FROM fn_report_receivables(:p_start, :p_end, NULL);

-- ============================================================================
-- 4. Utilisasi armada: irisan rentang sewa dengan periode + RANK()
--    upper(r) - lower(r) pada daterange '[)' = jumlah hari irisan
-- ============================================================================
SELECT utilization_rank, plate_number, rented_days, maintenance_days, idle_days, utilization_pct
FROM fn_report_fleet_utilization(:p_start, :p_end, NULL)
LIMIT 10;

-- Contoh operator irisan yang dipakai di dalam function
SELECT daterange('2026-11-28', '2026-12-03', '[]') * daterange('2026-11-01', '2026-11-30', '[]') AS irisan,
       upper(daterange('2026-11-28', '2026-12-03', '[]') * daterange('2026-11-01', '2026-11-30', '[]'))
     - lower(daterange('2026-11-28', '2026-12-03', '[]') * daterange('2026-11-01', '2026-11-30', '[]')) AS hari_dalam_periode;

-- ============================================================================
-- 5. Denda & perawatan per kendaraan, ditutup laba kotor
-- ============================================================================
SELECT * FROM fn_report_penalties_maintenance(:p_start, :p_end, NULL);

-- ============================================================================
-- 6. Kinerja mitra dengan baris TOTAL (GROUPING SETS ((name), ()))
-- ============================================================================
SELECT * FROM fn_report_partner_performance(:p_start, :p_end, NULL);

-- ============================================================================
-- 7. Rencana eksekusi: index FK baru (payments.rental_id, maintenances.vehicle_id, ...)
--    Jalankan setelah LargeRentalSeeder agar perbedaannya terlihat.
-- ============================================================================
EXPLAIN ANALYZE SELECT * FROM fn_report_partner_performance(:p_start, :p_end, NULL);

EXPLAIN ANALYZE
SELECT r.vehicle_id, SUM(pay.amount)
FROM payments pay
JOIN rentals r ON r.id = pay.rental_id
WHERE pay.status = 'verified'
GROUP BY r.vehicle_id;
