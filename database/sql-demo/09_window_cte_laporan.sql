-- ============================================================================
-- Demo 09 — Window function, CTE, percentile, GROUPING SETS di laporan
-- ----------------------------------------------------------------------------
-- Semua laporan menu Laporan adalah function fn_report_*(awal, akhir, unit).
-- Parameter unit NULL = semua unit; aplikasi mengunci laboran/TU ke unitnya.
-- ============================================================================
\pset pager off
\set awal '''2026-12-01'''
\set akhir '''2026-12-31'''

\echo '\n== 1) Ranking utilisasi ruang (RANK() OVER, mode() WITHIN GROUP) =='
SELECT utilization_rank, room_name, course_hours, booking_hours, utilization_pct, peak_hour
FROM fn_report_room_utilization(:awal, :akhir, NULL) LIMIT 10;

\echo '\n== 2) Heatmap jam × hari (generate_series + FILTER) =='
SELECT * FROM fn_report_utilization_heatmap(:awal, :akhir, NULL);

\echo '\n== 3) Lama persetujuan: median & P90 (percentile_cont) + baris TOTAL (GROUPING SETS) =='
SELECT * FROM fn_report_approval_duration(:awal, :akhir, NULL);

\echo '\n== 4) Biaya perawatan dengan total berjalan (SUM() OVER ... ROWS UNBOUNDED PRECEDING) =='
SELECT * FROM fn_report_maintenance_cost(:awal, :akhir, NULL);

\echo '\n== 5) Rekap per unit & peminjam dengan subtotal dan total (GROUPING SETS) =='
SELECT * FROM fn_report_booking_recap(:awal, :akhir, NULL);

\echo '\n== 6) Laporan yang sama, dikunci ke satu unit (Tata Usaha) =='
SELECT * FROM fn_report_booking_recap(:awal, :akhir, (SELECT id FROM units WHERE code = 'TU-FIK'));

\echo '\n== 7) Permintaan vs stok (rekomendasi pengadaan) & sanksi per peminjam (DENSE_RANK) =='
SELECT * FROM fn_report_stock_demand(:awal, :akhir, NULL);
SELECT * FROM fn_report_late_damage(:awal, :akhir, NULL);
