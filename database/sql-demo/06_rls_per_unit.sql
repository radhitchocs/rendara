-- ============================================================================
-- Demo 06 — Row Level Security per unit
-- ----------------------------------------------------------------------------
-- Aplikasi menjalankan setiap request sebagai role sipinjam_app (tanpa BYPASSRLS)
-- dengan konteks per transaksi: app.role, app.user_id, app.unit_ids.
-- Katalog ruang/aset boleh dibaca semua, tetapi hanya bisa diubah unit pengelolanya;
-- peminjaman hanya terlihat oleh pemohon, pengelola unitnya, dan pimpinan.
-- ============================================================================
\set ON_ERROR_STOP off
\pset pager off

SELECT tablename, policyname, cmd FROM pg_policies WHERE schemaname = 'public' ORDER BY tablename, policyname;
SELECT relname AS tabel, relrowsecurity AS rls, relforcerowsecurity AS force FROM pg_class
WHERE relname IN ('rooms', 'assets', 'asset_stocks', 'bookings', 'booking_items', 'approvals', 'handovers', 'maintenances') ORDER BY 1;

\echo '\nTanpa konteks (pemilik tabel / proses sistem): semua peminjaman'
SELECT count(*) AS semua_peminjaman FROM bookings;

SELECT u.id AS lab_user, u.unit_id AS lab_unit FROM users u WHERE u.email = 'laboran.sainsdata@sipinjam.test' \gset
SELECT id AS mhs_user FROM users WHERE email = 'mahasiswa@sipinjam.test' \gset

BEGIN;
SET LOCAL ROLE sipinjam_app;
\echo '\n== 1) Sebagai Laboran Sains Data =='
SELECT set_config('app.role', 'laboran', true), set_config('app.user_id', :'lab_user', true), set_config('app.unit_ids', :'lab_unit', true);
SELECT b.code, u.name AS unit, b.status FROM bookings b JOIN units u ON u.id = b.unit_id;
\echo 'Mengubah kapasitas R. Kelas 205 milik TU → UPDATE 0 (tersaring RLS)'
UPDATE rooms SET capacity = 1 WHERE code = 'GS2-205';
\echo 'Mengubah kapasitas Lab. Sains Data miliknya → UPDATE 1'
UPDATE rooms SET capacity = 41 WHERE code = 'GS2-LAB-SAINSDATA';

\echo '\n== 2) Sebagai mahasiswa: hanya pengajuannya sendiri =='
SELECT set_config('app.role', 'mahasiswa', true), set_config('app.user_id', :'mhs_user', true), set_config('app.unit_ids', '', true);
SELECT b.code, b.purpose, b.status FROM bookings b ORDER BY b.id;

\echo '\n== 3) Pengunjung publik: 0 peminjaman, tetapi katalog ruang terbaca =='
SELECT set_config('app.role', 'publik', true), set_config('app.user_id', '', true);
SELECT (SELECT count(*) FROM bookings) AS peminjaman_terlihat, (SELECT count(*) FROM rooms) AS ruang_terlihat;
ROLLBACK;
\echo '\nSelesai (ROLLBACK).'
