-- ============================================================================
-- Demo 03 — Stok alat berjumlah tidak bisa terlampaui (trigger + advisory lock)
-- ----------------------------------------------------------------------------
-- Kabel HDMI punya stok 10. fn_check_stock mengunci stok dengan
-- pg_advisory_xact_lock lalu menjumlah pinjaman aktif yang beririsan waktunya.
-- ============================================================================
\set ON_ERROR_STOP off
\set VERBOSITY default
\pset pager off

SELECT id AS stok_id, quantity AS stok FROM asset_stocks WHERE code = 'HDMI-TU' \gset hdmi_
SELECT id AS unit_id FROM units WHERE code = 'TU-FIK' \gset tu_
\echo 'Stok kabel HDMI:' :hdmi_stok

BEGIN;
\echo '\n== 1) Mahasiswa meminjam 8 kabel, 8 Jan 2030 09.00–11.00 =='
INSERT INTO bookings (user_id, unit_id, purpose, participants, period)
VALUES ((SELECT id FROM users WHERE email = 'mahasiswa@sipinjam.test'), :tu_unit_id, 'Demo: lomba', 10, fn_wib_range('2030-01-08', '09:00', '11:00'))
RETURNING id AS b1 \gset
INSERT INTO booking_items (booking_id, item_type, asset_stock_id, quantity) VALUES (:b1, 'stok', :hdmi_stok_id, 8);
UPDATE bookings SET status = 'diajukan' WHERE id = :b1;
SELECT fn_stock_remaining(:hdmi_stok_id, fn_wib_range('2030-01-08', '10:00', '12:00')) AS sisa_10_12;

\echo '\n== 2) Dosen meminjam 3 kabel 10.00–12.00 (beririsan, sisa hanya 2) =='
INSERT INTO bookings (user_id, unit_id, purpose, participants, period)
VALUES ((SELECT id FROM users WHERE email = 'dosen@sipinjam.test'), :tu_unit_id, 'Demo: seminar', 30, fn_wib_range('2030-01-08', '10:00', '12:00'))
RETURNING id AS b2 \gset
INSERT INTO booking_items (booking_id, item_type, asset_stock_id, quantity) VALUES (:b2, 'stok', :hdmi_stok_id, 3);
SAVEPOINT s1;
-- Hasil yang diharapkan: ERROR SPJ01 Stok "Kabel HDMI 5 m" tidak cukup: tersisa 2 dari 10, diminta 3.
UPDATE bookings SET status = 'diajukan' WHERE id = :b2;
ROLLBACK TO SAVEPOINT s1;

\echo '\n== 3) Peminjaman yang sama pukul 11.00–13.00 (tidak beririsan) → berhasil =='
UPDATE bookings SET period = fn_wib_range('2030-01-08', '11:00', '13:00') WHERE id = :b2;
UPDATE bookings SET status = 'diajukan' WHERE id = :b2;
SELECT code, status FROM bookings WHERE id IN (:b1, :b2);
ROLLBACK;
\echo '\nSelesai (ROLLBACK). Uji dua sesi bersamaan ada di 07_concurrency_skip_locked.sql.'
