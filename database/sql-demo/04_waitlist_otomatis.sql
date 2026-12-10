-- ============================================================================
-- Demo 04 — Daftar tunggu naik otomatis saat slot dilepas
-- ----------------------------------------------------------------------------
-- Pengajuan antre = booking berstatus draft + baris waitlists. Saat pemegang slot
-- dibatalkan/ditolak, trigger memanggil fn_promote_waitlist: antrean tertua yang
-- masih muat diajukan otomatis (FOR UPDATE SKIP LOCKED, dicoba satu per satu).
-- ============================================================================
\set ON_ERROR_STOP off
\set VERBOSITY default
\pset pager off

SELECT id AS room_id, unit_id FROM rooms WHERE code = 'GS2-205' \gset r_

BEGIN;
\echo '\n== 1) Mahasiswa memegang R. Kelas 205, 8 Jan 2030 18.00–20.00 =='
INSERT INTO bookings (user_id, unit_id, purpose, participants, period)
VALUES ((SELECT id FROM users WHERE email = 'mahasiswa@sipinjam.test'), :r_unit_id, 'Demo: pemegang slot', 20, fn_wib_range('2030-01-08', '18:00', '20:00'))
RETURNING id AS holder \gset
INSERT INTO booking_items (booking_id, item_type, room_id) VALUES (:holder, 'ruang', :r_room_id);
UPDATE bookings SET status = 'diajukan' WHERE id = :holder;

\echo '\n== 2) Dosen dan ormawa mengantre untuk jam yang beririsan =='
INSERT INTO bookings (user_id, unit_id, purpose, participants, period)
VALUES ((SELECT id FROM users WHERE email = 'dosen@sipinjam.test'), :r_unit_id, 'Demo: antrean 1', 30, fn_wib_range('2030-01-08', '19:00', '20:00'))
RETURNING id AS q1 \gset
INSERT INTO booking_items (booking_id, item_type, room_id) VALUES (:q1, 'ruang', :r_room_id);
INSERT INTO waitlists (booking_id, created_at, updated_at) VALUES (:q1, now(), now());
INSERT INTO bookings (user_id, unit_id, purpose, participants, period)
VALUES ((SELECT id FROM users WHERE email = 'ormawa@sipinjam.test'), :r_unit_id, 'Demo: antrean 2', 25, fn_wib_range('2030-01-08', '18:30', '19:30'))
RETURNING id AS q2 \gset
INSERT INTO booking_items (booking_id, item_type, room_id) VALUES (:q2, 'ruang', :r_room_id);
INSERT INTO waitlists (booking_id, created_at, updated_at) VALUES (:q2, now() + interval '1 second', now());

SELECT b.purpose, b.status, w.status AS antrean FROM bookings b LEFT JOIN waitlists w ON w.booking_id = b.id WHERE b.id IN (:holder, :q1, :q2) ORDER BY b.id;

\echo '\n== 3) Pemegang slot membatalkan → antrean pertama naik otomatis =='
UPDATE bookings SET status = 'dibatalkan' WHERE id = :holder;
-- Hasil yang diharapkan: antrean 1 → diajukan (dinaikkan); antrean 2 tetap draft (masih bentrok dengan antrean 1)
SELECT b.purpose, b.status, w.status AS antrean, w.promoted_at IS NOT NULL AS dinaikkan
FROM bookings b LEFT JOIN waitlists w ON w.booking_id = b.id WHERE b.id IN (:holder, :q1, :q2) ORDER BY b.id;
ROLLBACK;
\echo '\nSelesai (ROLLBACK).'
