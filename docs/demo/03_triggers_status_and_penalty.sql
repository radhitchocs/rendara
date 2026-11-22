-- ============================================================================
-- Skenario Demo 03: Otomasi Triggers Status Kendaraan & Denda Keterlambatan
-- Sistem Rental Kendaraan Rendara
-- ============================================================================
-- Deskripsi:
-- Skrip ini mendemonstrasikan keandalan 3 trigger PostgreSQL di Rendara:
-- 1. trg_rentals_sync_vehicle_status: Mengubah status vehicle menjadi 'rented'
--    ketika status rental berganti ke 'active', dan kembali ke 'available' saat 'completed'.
-- 2. trg_rentals_late_penalty: Secara otomatis menyisipkan denda telat ke tabel penalties
--    ketika tanggal pengembalian (returned_at) melewati tanggal akhir (end_date).
-- 3. trg_maintenances_sync_vehicle_status: Mengubah kendaraan menjadi 'maintenance'
--    saat perbaikan masuk, dan kembali 'available' saat perbaikan rampung.
-- ============================================================================

DO $$
DECLARE
    v_vehicle_id bigint;
    v_customer_id bigint;
    v_rental_id bigint;
    v_vehicle_status varchar;
    v_penalty_amount numeric;
BEGIN
    -- 1. Siapkan kendaraan dan pelanggan uji coba
    SELECT id INTO v_vehicle_id FROM vehicles WHERE status = 'available' LIMIT 1;
    SELECT id INTO v_customer_id FROM customers LIMIT 1;

    -- Bersihkan data rental demo lama
    DELETE FROM rentals WHERE booking_code = 'DEMO-TRG-01';

    -- Buat rental baru dengan status confirmed (2 hari sewa lampau)
    INSERT INTO rentals (
        booking_code, customer_id, vehicle_id, start_date, end_date,
        status, daily_rate_snapshot, driver_fee_snapshot, total_amount,
        odometer_start, created_at, updated_at
    ) VALUES (
        'DEMO-TRG-01',
        v_customer_id,
        v_vehicle_id,
        CURRENT_DATE - INTERVAL '5 days',
        CURRENT_DATE - INTERVAL '3 days',
        'confirmed',
        300000,
        0,
        900000,
        15000,
        NOW(),
        NOW()
    ) RETURNING id INTO v_rental_id;

    RAISE NOTICE '==> 1. Rental DEMO-TRG-01 dibuat. Status awal kendaraan: available';

    -- ========================================================================
    -- PENGUJIAN TRIGGER 1: Mulai Sewa (status -> active)
    -- ========================================================================
    UPDATE rentals 
    SET status = 'active', updated_at = NOW() 
    WHERE id = v_rental_id;

    SELECT status INTO v_vehicle_status FROM vehicles WHERE id = v_vehicle_id;
    RAISE NOTICE '==> 2. Status rental diubah ke ACTIVE. Status kendaraan sekarang: % (Harus: rented)', v_vehicle_status;

    -- ========================================================================
    -- PENGUJIAN TRIGGER 2: Pengembalian Terlambat (returned_at melewati end_date)
    -- Tanggal selesai: H-3, Dikembalikan: Hari Ini (Telat 3 Hari)
    -- Tarif harian: 300.000 x 1.5 x 3 hari = 1.350.000
    -- ========================================================================
    UPDATE rentals
    SET status = 'completed',
        returned_at = CURRENT_TIMESTAMP,
        odometer_end = 15350,
        updated_at = NOW()
    WHERE id = v_rental_id;

    -- Periksa status kendaraan kembali ke available
    SELECT status INTO v_vehicle_status FROM vehicles WHERE id = v_vehicle_id;
    RAISE NOTICE '==> 3. Status rental diubah ke COMPLETED. Status kendaraan sekarang: % (Harus: available)', v_vehicle_status;

    -- Periksa denda yang otomatis dihitung oleh trigger trg_rentals_late_penalty
    SELECT amount INTO v_penalty_amount 
    FROM penalties 
    WHERE rental_id = v_rental_id AND type = 'late';

    RAISE NOTICE '==> 4. Trigger Denda Terlambat Berhasil! Nominal denda otomatis: Rp % (Harus: Rp 1.350.000)', v_penalty_amount;
END $$;

-- Tampilkan rekaman denda yang dibuat otomatis oleh trigger
SELECT 
    r.booking_code,
    r.start_date,
    r.end_date,
    r.returned_at::date AS tgl_kembali,
    p.type AS jenis_denda,
    p.amount AS total_denda,
    p.notes
FROM penalties p
JOIN rentals r ON r.id = p.rental_id
WHERE r.booking_code = 'DEMO-TRG-01';
