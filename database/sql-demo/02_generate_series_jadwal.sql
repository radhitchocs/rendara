-- ============================================================================
-- Demo 02 — Jadwal kuliah mingguan dibentangkan dengan generate_series
-- ----------------------------------------------------------------------------
-- Satu baris course_schedules (mis. "Senin 07.00–09.30") menjadi slot nyata di
-- occupancies untuk setiap Senin semester, kecuali tanggal libur/UTS/UAS di
-- academic_calendar_exceptions. Menambah/menghapus libur memicu pembentangan ulang.
-- ============================================================================
\set ON_ERROR_STOP off
\pset pager off

\echo '\n== 1) Satu jadwal mingguan R. Kelas 101 =='
SELECT cs.id, cs.course_name, cs.class_name, cs.day_of_week AS hari_iso, cs.starts_at, cs.ends_at, s.name AS semester
FROM course_schedules cs JOIN semesters s ON s.id = cs.semester_id JOIN rooms r ON r.id = cs.room_id
WHERE r.code = 'GS2-101' ORDER BY cs.day_of_week, cs.starts_at LIMIT 1 \gset jadwal_
SELECT :'jadwal_course_name' AS mata_kuliah, :'jadwal_semester' AS semester;

\echo '\n== 2) Inti pembentangan (sama dengan isi fn_expand_course_schedule) =='
SELECT d::date AS tanggal,
       to_char(d, 'TMDay') AS hari,
       EXISTS (SELECT 1 FROM academic_calendar_exceptions e
               WHERE e.blocks_courses AND d::date BETWEEN e.starts_on AND e.ends_on) AS dilewati
FROM course_schedules cs
JOIN semesters s ON s.id = cs.semester_id
CROSS JOIN LATERAL generate_series(s.starts_on, s.ends_on, interval '1 day') AS d
WHERE cs.id = :jadwal_id AND EXTRACT(ISODOW FROM d) = cs.day_of_week
ORDER BY d;

\echo '\n== 3) Hasil di occupancies (slot nyata) =='
SELECT count(*) AS jumlah_slot, min(lower(period)) AS pertama, max(lower(period)) AS terakhir
FROM occupancies WHERE course_schedule_id = :jadwal_id;

BEGIN;
\echo '\n== 4) Tambah libur fakultas di salah satu tanggal kuliah → trigger membentangkan ulang =='
INSERT INTO academic_calendar_exceptions (semester_id, name, kind, starts_on, ends_on, blocks_courses, created_at, updated_at)
SELECT cs.semester_id, 'Demo: libur fakultas', 'libur', (lower(o.period) AT TIME ZONE 'Asia/Jakarta')::date, (lower(o.period) AT TIME ZONE 'Asia/Jakarta')::date, true, now(), now()
FROM occupancies o JOIN course_schedules cs ON cs.id = o.course_schedule_id
WHERE o.course_schedule_id = :jadwal_id ORDER BY lower(o.period) LIMIT 1;
-- Hasil yang diharapkan: jumlah_slot berkurang 1 dibanding langkah 3
SELECT count(*) AS jumlah_slot_setelah_libur FROM occupancies WHERE course_schedule_id = :jadwal_id;
ROLLBACK;
\echo '\nSelesai (ROLLBACK).'
