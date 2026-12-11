-- ============================================================================
-- Demo 08 — Materialized view untuk laporan + REFRESH CONCURRENTLY
-- ----------------------------------------------------------------------------
-- mv_room_utilization: menit terpakai per ruang × tanggal × jam × sumber.
-- mv_stock_demand: permintaan & puncak pemakaian stok per hari.
-- Diperbarui cron (/cron/run) dan tombol "Perbarui data" lewat
-- fn_refresh_report_views() (SECURITY DEFINER) tanpa mengunci pembaca.
-- ============================================================================
\pset pager off
\timing on

SELECT matviewname, ispopulated FROM pg_matviews WHERE schemaname = 'public';
SELECT indexname, indexdef FROM pg_indexes WHERE tablename IN ('mv_room_utilization', 'mv_stock_demand');

\echo '\n== Isi mv_room_utilization (contoh) =='
SELECT r.name, u.slot_date, u.slot_hour, u.source_type, u.minutes
FROM mv_room_utilization u JOIN rooms r ON r.id = u.room_id
ORDER BY u.slot_date DESC, u.slot_hour LIMIT 8;

\echo '\n== Refresh tanpa memblokir pembaca (butuh unique index) =='
SELECT fn_refresh_report_views();

\echo '\n== Rencana eksekusi laporan: membaca MV, bukan menghitung ulang dari occupancies =='
EXPLAIN (ANALYZE, COSTS OFF)
SELECT room_id, SUM(minutes) FROM mv_room_utilization
WHERE slot_date BETWEEN date_trunc('month', now())::date AND now()::date GROUP BY room_id;

\echo '\n== Pembanding: agregasi langsung dari occupancies (lebih berat) =='
EXPLAIN (ANALYZE, COSTS OFF)
SELECT o.room_id, SUM(EXTRACT(EPOCH FROM upper(o.period) - lower(o.period)) / 60)
FROM occupancies o WHERE o.period && tstzrange(date_trunc('month', now()), now()) GROUP BY o.room_id;
