-- ============================================================================
-- Skenario Demo 05: Demonstrasi Stored Functions & Views Analitik
-- Sistem Rental Kendaraan Rendara
-- ============================================================================
-- Deskripsi:
-- Skrip ini mendemonstrasikan pemanggilan 3 stored function dan 2 view
-- analitik yang terintegrasi di kernel PostgreSQL Rendara.
-- ============================================================================

-- ============================================================================
-- 1. Demonstrasi Function fn_rental_days(start_date, end_date)
-- Menghitung durasi hari sewa inklusif (end - start + 1)
-- ============================================================================
SELECT 
    '2026-06-01'::date AS tgl_mulai,
    '2026-06-05'::date AS tgl_selesai,
    fn_rental_days('2026-06-01'::date, '2026-06-05'::date) AS durasi_hari;

-- ============================================================================
-- 2. Demonstrasi Function fn_calculate_total(vehicle_id, driver_id, start, end)
-- Menghitung total biaya: durasi_hari * (tarif_kendaraan + fee_sopir)
-- ============================================================================
SELECT 
    v.brand,
    v.model,
    v.daily_rate AS tarif_mobil,
    d.name AS nama_sopir,
    d.daily_fee AS fee_sopir,
    fn_calculate_total(v.id, d.id, '2026-07-01'::date, '2026-07-03'::date) AS total_3_hari
FROM vehicles v
CROSS JOIN drivers d
WHERE v.status = 'available' AND d.is_active = true
LIMIT 3;

-- ============================================================================
-- 3. Demonstrasi Function fn_available_vehicles(start_date, end_date)
-- Mengembalikan daftar kendaraan yang bebas dari perawatan & bentrok jadwal
-- ============================================================================
SELECT 
    id, 
    plate_number, 
    brand, 
    model, 
    daily_rate, 
    transmission
FROM fn_available_vehicles(CURRENT_DATE + 30, CURRENT_DATE + 35)
LIMIT 5;

-- ============================================================================
-- 4. Demonstrasi Analisis View v_monthly_revenue
-- Rekap pendapatan bulanan dari pembayaran berstatus 'verified'
-- ============================================================================
SELECT 
    month,
    total_transactions AS jumlah_transaksi,
    TO_CHAR(total_revenue, 'Rp 999,999,999,999') AS total_pendapatan
FROM v_monthly_revenue
ORDER BY month DESC
LIMIT 6;

-- ============================================================================
-- 5. Demonstrasi Analisis View v_rental_balance
-- Neraca sewa per rental (Total Sewa + Total Denda - Terbayar = Sisa Tagihan)
-- ============================================================================
SELECT 
    rental_id,
    booking_code,
    total_amount AS biaya_sewa,
    total_penalty AS denda,
    grand_total AS total_tagihan,
    total_paid AS sudah_dibayar,
    balance_due AS sisa_kewajiban
FROM v_rental_balance
ORDER BY rental_id DESC
LIMIT 5;
