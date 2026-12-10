-- ============================================================================
-- Demo 10 — Audit log otomatis (trigger fn_trg_audit)
-- ----------------------------------------------------------------------------
-- Setiap INSERT/UPDATE/DELETE pada bookings, approvals, handovers, maintenances,
-- waitlists, penalty_points dicatat: tabel, id, status lama → baru, kolom yang
-- berubah (jsonb), dan pelaku (app.user_id dari konteks aplikasi).
-- ============================================================================
\set ON_ERROR_STOP off
\pset pager off

SELECT id AS room_id, unit_id FROM rooms WHERE code = 'GS2-205' \gset r_
SELECT id AS tu FROM users WHERE email = 'tu@sipinjam.test' \gset

BEGIN;
-- Pelaku dicatat dari konteks yang dipasang aplikasi
SELECT set_config('app.user_id', :'tu', true);

INSERT INTO bookings (user_id, unit_id, purpose, participants, period)
VALUES ((SELECT id FROM users WHERE email = 'mahasiswa@sipinjam.test'), :r_unit_id, 'Demo: audit', 10, fn_wib_range('2030-01-10', '18:00', '19:00'))
RETURNING id AS b \gset
INSERT INTO booking_items (booking_id, item_type, room_id) VALUES (:b, 'ruang', :r_room_id);
UPDATE bookings SET status = 'diajukan' WHERE id = :b;
UPDATE approvals SET decision = 'disetujui', note = 'OK' WHERE booking_id = :b AND level = 1;

\echo '\n== Jejak perubahan peminjaman & persetujuannya =='
SELECT l.created_at, l.table_name, l.action, l.old_status, l.new_status, u.name AS pelaku,
       (SELECT string_agg(key, ', ') FROM jsonb_object_keys(l.changes) AS key) AS kolom_berubah
FROM audit_logs l LEFT JOIN users u ON u.id = l.actor_id
WHERE (l.table_name = 'bookings' AND l.record_id = :b)
   OR (l.table_name = 'approvals' AND l.record_id IN (SELECT id FROM approvals WHERE booking_id = :b))
ORDER BY l.id;
ROLLBACK;
\echo '\nSelesai (ROLLBACK).'
