-- ============================================================================
-- Demo 01 — Anti-bentrok di level database (EXCLUDE USING gist + tstzrange)
-- SIPinjam FIK · Gedung Giri Santika II
-- ----------------------------------------------------------------------------
-- Tabel occupancies adalah pengunci tunggal untuk slot kuliah, item peminjaman,
-- dan perawatan:
--   EXCLUDE USING gist (resource_key WITH =, period WITH &&)
-- Skrip ini: (1) mengambil jadwal kuliah R. Kelas 101 berikutnya, (2) mencoba
-- meminjam ruang itu di jam kuliah → DITOLAK, (3) meminjam di luar jam kuliah →
-- BERHASIL, (4) pengajuan kedua yang beririsan → DITOLAK.
-- Semua perubahan di-ROLLBACK di akhir, aman dijalankan berulang.
--
-- Jalankan:  psql -d <database> -f database/sql-demo/01_anti_bentrok.sql
-- ============================================================================
\set ON_ERROR_STOP off
\set VERBOSITY default
\pset pager off

\echo '\n== 1) Jadwal kuliah R. Kelas 101 berikutnya (dibentangkan generate_series) =='
SELECT o.room_id, r.unit_id, r.name AS ruang, o.label AS kuliah,
       (lower(o.period) AT TIME ZONE 'Asia/Jakarta')::date AS tanggal,
       to_char(lower(o.period) AT TIME ZONE 'Asia/Jakarta', 'HH24:MI') || '–' ||
       to_char(upper(o.period) AT TIME ZONE 'Asia/Jakarta', 'HH24:MI') AS jam,
       o.period AS periode
FROM occupancies o
JOIN rooms r ON r.id = o.room_id
WHERE r.code = 'GS2-101' AND o.source_type = 'kuliah' AND lower(o.period) > now()
ORDER BY lower(o.period)
LIMIT 1 \gset demo_

SELECT :'demo_ruang' AS ruang, :'demo_kuliah' AS kuliah, :'demo_tanggal' AS tanggal, :'demo_jam' AS jam;

BEGIN;

\echo '\n== 2) Pengajuan 30 menit setelah kuliah dimulai (beririsan) =='
INSERT INTO bookings (user_id, unit_id, purpose, participants, period)
VALUES ((SELECT id FROM users WHERE email = 'mahasiswa@sipinjam.test'), :demo_unit_id, 'Demo: rapat himpunan', 20,
        tstzrange(lower(:'demo_periode'::tstzrange) + interval '30 minutes',
                  lower(:'demo_periode'::tstzrange) + interval '150 minutes', '[)'))
RETURNING id AS b1, code \gset
INSERT INTO booking_items (booking_id, item_type, room_id) VALUES (:b1, 'ruang', :demo_room_id);

SAVEPOINT sebelum_ajukan;
-- Hasil yang diharapkan: ERROR 23P01 "R. Kelas 101 sudah terpakai (kuliah: ...)"
UPDATE bookings SET status = 'diajukan' WHERE id = :b1;
ROLLBACK TO SAVEPOINT sebelum_ajukan;

\echo '\n== 3) Pengajuan di hari yang sama pukul 18.00–20.00 (di luar jam kuliah) =='
INSERT INTO bookings (user_id, unit_id, purpose, participants, period)
VALUES ((SELECT id FROM users WHERE email = 'mahasiswa@sipinjam.test'), :demo_unit_id, 'Demo: belajar bersama', 20,
        fn_wib_range(:'demo_tanggal'::date, '18:00', '20:00'))
RETURNING id AS b2 \gset
INSERT INTO booking_items (booking_id, item_type, room_id) VALUES (:b2, 'ruang', :demo_room_id);
-- Hasil yang diharapkan: UPDATE 1, slot terkunci dengan state "menunggu"
UPDATE bookings SET status = 'diajukan' WHERE id = :b2;
SELECT b.code, b.status, o.state, o.period
FROM bookings b JOIN occupancies o ON o.booking_id = b.id WHERE b.id = :b2;

\echo '\n== 4) Pengajuan lain 19.00–21.00 untuk ruang yang sama (beririsan dengan langkah 3) =='
INSERT INTO bookings (user_id, unit_id, purpose, participants, period)
VALUES ((SELECT id FROM users WHERE email = 'dosen@sipinjam.test'), :demo_unit_id, 'Demo: kelas pengganti', 30,
        fn_wib_range(:'demo_tanggal'::date, '19:00', '21:00'))
RETURNING id AS b3 \gset
INSERT INTO booking_items (booking_id, item_type, room_id) VALUES (:b3, 'ruang', :demo_room_id);
SAVEPOINT sebelum_ajukan_2;
-- Hasil yang diharapkan: ERROR 23P01 "... sudah terpakai (peminjaman: "Demo: belajar bersama") ..."
UPDATE bookings SET status = 'diajukan' WHERE id = :b3;
ROLLBACK TO SAVEPOINT sebelum_ajukan_2;

\echo '\n== 5) Jam operasional dijaga CHECK constraint (20.00–22.00 ditolak) =='
SAVEPOINT sebelum_jam;
-- Hasil yang diharapkan: ERROR 23514 bookings_operating_hours
INSERT INTO bookings (user_id, unit_id, purpose, participants, period)
VALUES ((SELECT id FROM users WHERE email = 'dosen@sipinjam.test'), :demo_unit_id, 'Demo: di luar jam', 10,
        fn_wib_range(:'demo_tanggal'::date, '20:00', '22:00'));
ROLLBACK TO SAVEPOINT sebelum_jam;

ROLLBACK;
\echo '\nSelesai. Semua perubahan dibatalkan (ROLLBACK).'
