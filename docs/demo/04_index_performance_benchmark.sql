-- ============================================================================
-- Skenario Demo 04: Benchmark Kinerja Indeks pada 20.000 Rekaman Rental
-- Sistem Rental Kendaraan Rendara
-- ============================================================================
-- Deskripsi:
-- Skrip ini membandingkan rencana eksekusi kueri ketersediaan armada kendaraan
-- sebelum dan sesudah memanfaatkan indeks komposit:
-- idx_rentals_vehicle_dates ON rentals(vehicle_id, start_date, end_date)
-- Data diuji terhadap 20.000 rekaman rental yang dihasilkan oleh LargeRentalSeeder.
-- ============================================================================

-- Pastikan tabel rentals memiliki data skala besar
SELECT COUNT(*) AS total_records_in_rentals FROM rentals;

-- ============================================================================
-- PENGUJIAN 1: Rencana Eksekusi MENGGUNAKAN INDEKS KOMPOSIT (Default Production)
-- ============================================================================
EXPLAIN (ANALYZE, BUFFERS, TIMING)
SELECT v.id, v.brand, v.model, v.daily_rate
FROM vehicles v
WHERE v.status != 'maintenance'
  AND NOT EXISTS (
      SELECT 1 FROM rentals r
      WHERE r.vehicle_id = v.id
        AND r.status IN ('pending_payment', 'awaiting_verification', 'confirmed', 'active')
        AND r.start_date <= '2026-06-15'::date
        AND r.end_date >= '2026-06-10'::date
  );

-- ============================================================================
-- PENGUJIAN 2: Simulasi Sequential Scan (Nonaktifkan Scan Indeks Sementara)
-- ============================================================================
SET enable_indexscan = off;
SET enable_bitmapscan = off;

EXPLAIN (ANALYZE, BUFFERS, TIMING)
SELECT v.id, v.brand, v.model, v.daily_rate
FROM vehicles v
WHERE v.status != 'maintenance'
  AND NOT EXISTS (
      SELECT 1 FROM rentals r
      WHERE r.vehicle_id = v.id
        AND r.status IN ('pending_payment', 'awaiting_verification', 'confirmed', 'active')
        AND r.start_date <= '2026-06-15'::date
        AND r.end_date >= '2026-06-10'::date
  );

-- Kembalikan pengaturan optimal PostgreSQL
SET enable_indexscan = on;
SET enable_bitmapscan = on;

-- ============================================================================
-- Analisis Statistik Indeks
-- ============================================================================
SELECT 
    schemaname, 
    relname AS table_name, 
    indexrelname AS index_name, 
    idx_scan AS number_of_scans, 
    idx_tup_read AS tuples_read, 
    idx_tup_fetch AS tuples_fetched
FROM pg_stat_user_indexes
WHERE relname IN ('rentals', 'vehicles')
ORDER BY idx_scan DESC;
