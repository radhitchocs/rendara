-- ==============================================================================
-- DEMO 06: PENGUJIAN SPATIAL HAVERSINE & BENCHMARK fn_partners_nearby
-- SISTEM RENTAL KENDARAAN "RENDARA"
-- ==============================================================================
--
-- File demonstrasi ini menunjukkan implementasi formula Haversine murni pada PostgreSQL
-- tanpa dependensi PostGIS, untuk mencari mitra rental terdekat dari koordinat pengguna.
--
-- Fitur yang diuji:
-- 1. fn_distance_km: Menghitung jarak geodesic (lingkaran besar) dalam kilometer.
-- 2. fn_partners_nearby: Mencari mitra aktif dalam radius tertentu berurut dari terdekat.
-- 3. fn_partners_with_availability: Memfilter ketersediaan unit armada pada rentang tanggal.
-- 4. Benchmark performa menggunakan EXPLAIN (ANALYZE, BUFFERS).
--
-- ==============================================================================

\echo '------------------------------------------------------------------------------'
\echo '1. CEK FUNGSI fn_distance_km (JARAK ANTARA DUA TITIK KOORDINAT)'
\echo '------------------------------------------------------------------------------'
-- Contoh: Jarak antara Balai Kota Surabaya (-7.2575, 112.7521)
-- dan Rungkut Mandiri (-7.319520, 112.782350)
SELECT 
    -7.2575 AS lat_surabaya_center, 
    112.7521 AS lng_surabaya_center,
    -7.319520 AS lat_rungkut, 
    112.782350 AS lng_rungkut,
    ROUND(fn_distance_km(-7.2575, 112.7521, -7.319520, 112.782350), 3) AS distance_km;

\echo ''
\echo '------------------------------------------------------------------------------'
\echo '2. MENCARI MITRA TERDEKAT DALAM RADIUS 15 KM DARI PUSAT KOTA SURABAYA'
\echo '------------------------------------------------------------------------------'
SELECT 
    p.id,
    p.name AS partner_name,
    p.address,
    p.phone,
    nearby.distance_km,
    p.latitude,
    p.longitude
FROM fn_partners_nearby(-7.2575, 112.7521, 15.0) nearby
JOIN partners p ON p.id = nearby.partner_id
ORDER BY nearby.distance_km ASC;

\echo ''
\echo '------------------------------------------------------------------------------'
\echo '3. EXPLAIN (ANALYZE, BUFFERS) QUERY fn_partners_nearby'
\echo '------------------------------------------------------------------------------'
EXPLAIN (ANALYZE, BUFFERS)
SELECT 
    partner_id,
    distance_km
FROM fn_partners_nearby(-7.2575, 112.7521, 25.0);

\echo ''
\echo '------------------------------------------------------------------------------'
\echo '4. QUERY PARTNER DENGAN KETERSEDIAAN UNIT MOBIL PADA TANGGAL TERTENTU'
\echo '------------------------------------------------------------------------------'
-- Memanggil fn_partners_with_availability untuk periode liburan
EXPLAIN (ANALYZE, BUFFERS)
SELECT 
    avail.partner_id,
    p.name AS partner_name,
    p.phone,
    vm.cars_count,
    vm.motorcycles_count,
    vm.starting_price
FROM fn_partners_with_availability('2026-08-01'::date, '2026-08-05'::date, 'car') avail
JOIN partners p ON p.id = avail.partner_id
LEFT JOIN v_partner_map vm ON vm.id = p.id;

\echo ''
\echo '------------------------------------------------------------------------------'
\echo '5. VIEW v_partner_map: AGREGASI ARMADA DAN TARIF MINIMAL PER MITRA'
\echo '------------------------------------------------------------------------------'
SELECT 
    id,
    name,
    latitude,
    longitude,
    cars_count,
    motorcycles_count,
    starting_price
FROM v_partner_map
ORDER BY name;
