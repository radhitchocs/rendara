-- ============================================================================
-- Demo 07 — Konkurensi: FOR UPDATE SKIP LOCKED & advisory lock (DUA SESI)
-- ----------------------------------------------------------------------------
-- Buka DUA terminal psql ke database yang sama, lalu jalankan langkah berikut
-- bergantian. (File ini bisa juga dijalankan utuh di satu sesi untuk melihat
-- query-nya; bagian dua sesi ada di komentar.)
--
-- A. Antrean persetujuan: dua approver tidak memproses pengajuan yang sama
--    Sesi 1:  BEGIN;
--             SELECT id, booking_id FROM approvals WHERE decision = 'menunggu'
--             ORDER BY created_at LIMIT 1 FOR UPDATE SKIP LOCKED;     -- dapat baris X
--    Sesi 2:  BEGIN;
--             SELECT id, booking_id FROM approvals WHERE decision = 'menunggu'
--             ORDER BY created_at LIMIT 1 FOR UPDATE SKIP LOCKED;     -- dapat baris Y (X dilewati, tidak menunggu)
--    Sesi 2:  ... tanpa SKIP LOCKED: FOR UPDATE   → sesi 2 MENUNGGU sampai sesi 1 selesai
--    Sesi 1/2: ROLLBACK;
--    (Dipakai tombol "Proses berikutnya" di panel dan fn_promote_waitlist.)
--
-- B. Stok berjumlah: pengajuan bersamaan diproses bergiliran (pg_advisory_xact_lock)
--    Sesi 1:  BEGIN; SELECT fn_check_stock((SELECT id FROM asset_stocks WHERE code='HDMI-TU'),
--                                            fn_wib_range('2030-01-08','09:00','11:00'), 8);
--    Sesi 2:  BEGIN; SELECT fn_check_stock((SELECT id FROM asset_stocks WHERE code='HDMI-TU'),
--                                            fn_wib_range('2030-01-08','09:00','11:00'), 8);   -- MENUNGGU kunci sesi 1
--    Sesi 1:  ROLLBACK;  → sesi 2 lanjut. Pada aplikasi, kunci ini menjamin dua pengajuan
--             8 + 8 kabel tidak sama-sama lolos ketika stoknya 10.
--
-- C. Bentrok ruang serentak: exclusion constraint memaksa sesi kedua menunggu lalu gagal
--    Sesi 1:  BEGIN; INSERT occupancies ... (lihat 01_anti_bentrok.sql langkah 3, tanpa ROLLBACK)
--    Sesi 2:  INSERT/UPDATE yang beririsan → menunggu sesi 1; setelah sesi 1 COMMIT → ERROR 23P01
-- ============================================================================
\pset pager off
\echo 'Satu sesi: dua klaim berturut-turut di transaksi yang sama mendapat baris berbeda bila memakai OFFSET; lihat komentar untuk demo dua sesi.'
BEGIN;
SELECT a.id, b.code, a.level, a.created_at
FROM approvals a JOIN bookings b ON b.id = a.booking_id
WHERE a.decision = 'menunggu'
ORDER BY a.created_at
LIMIT 1 FOR UPDATE OF a SKIP LOCKED;
SELECT locktype, mode, granted FROM pg_locks WHERE pid = pg_backend_pid() AND locktype IN ('transactionid', 'tuple', 'relation') LIMIT 5;
ROLLBACK;
