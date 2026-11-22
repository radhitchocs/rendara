-- ============================================================================
-- Skenario Demo 01: Pencegahan Double-Booking Melalui Exclusion Constraint
-- Sistem Rental Kendaraan Rendara
-- ============================================================================
-- Deskripsi:
-- Skrip ini mendemonstrasikan bagaimana PostgreSQL menolak transaksi penyewaan
-- yang memiliki rentang tanggal bentrok (overlapping) pada kendaraan yang sama
-- menggunakan ekstensi btree_gist dan constraint EXCLUDE.
-- Pelanggaran akan memicu error SQLSTATE 23P01 (exclusion_violation).
-- ============================================================================

-- Bersihkan data demo sebelumnya bila ada
DELETE FROM rentals WHERE booking_code IN ('DEMO-SESSI-1', 'DEMO-SESSI-2');

-- Ambil ID kendaraan yang berstatus available dan customer valid
DO $$
DECLARE
    v_vehicle_id bigint;
    v_customer_id bigint;
BEGIN
    SELECT id INTO v_vehicle_id FROM vehicles WHERE status = 'available' LIMIT 1;
    SELECT id INTO v_customer_id FROM customers LIMIT 1;

    RAISE NOTICE '==> Menggunakan Kendaraan ID: %, Customer ID: %', v_vehicle_id, v_customer_id;

    -- ========================================================================
    -- SESI 1: Pelanggan Pertama berhasil memesan tanggal 10 s/d 15 bulan depan
    -- ========================================================================
    INSERT INTO rentals (
        booking_code, customer_id, vehicle_id, start_date, end_date,
        status, daily_rate_snapshot, driver_fee_snapshot, total_amount,
        expires_at, created_at, updated_at
    ) VALUES (
        'DEMO-SESSI-1',
        v_customer_id,
        v_vehicle_id,
        CURRENT_DATE + INTERVAL '10 days',
        CURRENT_DATE + INTERVAL '15 days',
        'pending_payment',
        350000,
        0,
        2100000,
        NOW() + INTERVAL '24 hours',
        NOW(),
        NOW()
    );

    RAISE NOTICE '==> Sesi 1 BERHASIL dibuat untuk tanggal % s/d %', 
        (CURRENT_DATE + INTERVAL '10 days')::date, 
        (CURRENT_DATE + INTERVAL '15 days')::date;

    -- ========================================================================
    -- SESI 2: Pelanggan Kedua mencoba memesan tanggal 12 s/d 14 (Tumpang Tindih)
    -- ========================================================================
    BEGIN
        INSERT INTO rentals (
            booking_code, customer_id, vehicle_id, start_date, end_date,
            status, daily_rate_snapshot, driver_fee_snapshot, total_amount,
            expires_at, created_at, updated_at
        ) VALUES (
            'DEMO-SESSI-2',
            v_customer_id,
            v_vehicle_id,
            CURRENT_DATE + INTERVAL '12 days',
            CURRENT_DATE + INTERVAL '14 days',
            'pending_payment',
            350000,
            0,
            1050000,
            NOW() + INTERVAL '24 hours',
            NOW(),
            NOW()
        );

        RAISE EXCEPTION 'KEGAGALAN: Transaksi sesi 2 seharusnya ditolak oleh database!';
    EXCEPTION
        WHEN exclusion_violation THEN
            -- Tangkap SQLSTATE 23P01
            RAISE NOTICE '==> SUKSES TERUJI: PostgreSQL menolak penyisipan data Sesi 2!';
            RAISE NOTICE '==> Kode Kesalahan: SQLSTATE 23P01 (exclusion_violation)';
            RAISE NOTICE '==> Pesan Kernel: Pelanggaran constraint rentals_no_vehicle_overlap';
    END;
END $$;

-- Periksa hasil akhir: Hanya DEMO-SESSI-1 yang tersimpan
SELECT booking_code, vehicle_id, start_date, end_date, status
FROM rentals
WHERE booking_code IN ('DEMO-SESSI-1', 'DEMO-SESSI-2');
