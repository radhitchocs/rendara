-- ============================================================================
-- Demo 05 — Poin sanksi dan blokir otomatis
-- ----------------------------------------------------------------------------
-- Terlambat +3, rusak +5 (dicatat trigger saat pengembalian). Total ≥ 10 dalam
-- 90 hari → users.blocked_until diisi; trigger menolak pengajuan berikutnya.
-- Nilai ambang di tabel rule_settings.
-- ============================================================================
\set ON_ERROR_STOP off
\set VERBOSITY default
\pset pager off

SELECT key, value, description FROM rule_settings ORDER BY key;

SELECT u.id AS user_id, u.name FROM users u WHERE u.email = 'mahasiswa2@sipinjam.test' \gset m_
\echo '\n== 1) Poin mahasiswa kedua saat ini (dari seeder: telat + rusak) =='
SELECT reason, points, note FROM penalty_points WHERE user_id = :m_user_id ORDER BY id;
SELECT sum(points) AS total_poin FROM penalty_points WHERE user_id = :m_user_id;

BEGIN;
\echo '\n== 2) Terlambat lagi (+3) → total 11 → akun diblokir otomatis =='
INSERT INTO penalty_points (user_id, reason, points, note) VALUES (:m_user_id, 'terlambat', 3, 'Demo: terlambat 40 menit');
SELECT name, blocked_until AT TIME ZONE 'Asia/Jakarta' AS diblokir_sampai FROM users WHERE id = :m_user_id;

\echo '\n== 3) Pengajuan baru dari akun ini ditolak =='
INSERT INTO bookings (user_id, unit_id, purpose, participants, period)
VALUES (:m_user_id, (SELECT id FROM units WHERE code = 'TU-FIK'), 'Demo: setelah diblokir', 5, fn_wib_range('2030-01-09', '18:00', '19:00'))
RETURNING id AS b \gset
INSERT INTO booking_items (booking_id, item_type, room_id) VALUES (:b, 'ruang', (SELECT id FROM rooms WHERE code = 'GS2-205'));
SAVEPOINT s1;
-- Hasil yang diharapkan: ERROR SPJ02 Akun diblokir sampai ... karena poin sanksi.
UPDATE bookings SET status = 'diajukan' WHERE id = :b;
ROLLBACK TO SAVEPOINT s1;
ROLLBACK;
\echo '\nSelesai (ROLLBACK).'
