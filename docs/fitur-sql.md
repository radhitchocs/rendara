# Fitur SQL — kebutuhan bisnis → teknik PostgreSQL → lokasi

Prinsip: **aturan bisnis penting ditegakkan di database**. Aplikasi (Laravel/Filament) hanya membuat baris dan menerjemahkan error menjadi pesan Indonesia (`app/Exceptions/BookingRejected.php`). Setiap baris di bawah punya skrip demo di `database/sql-demo/`.

| Kebutuhan bisnis | Teknik SQL | Lokasi | Demo |
|---|---|---|---|
| Ruang/alat tidak boleh dipakai dua pihak bersamaan — termasuk bentrok dengan jadwal kuliah dan perawatan | Tabel pengunci tunggal `occupancies` + `EXCLUDE USING gist (resource_key WITH =, period WITH &&)` dengan `tstzrange`; extension `btree_gist` | `migrations/…000003_create_booking_tables.php`, `…000004_create_booking_engine.php` (`fn_occupy_booking_item`) | 01 |
| Peminjaman hanya 07.00–21.00 WIB, kelipatan 30 menit, satu hari | `CHECK` pada `tstzrange` (`AT TIME ZONE 'Asia/Jakarta'`) | `…000003` (`bookings_operating_hours`, `occupancies_operating_hours`) | 01 |
| Jadwal kuliah mingguan mengunci ruang tiap minggu, kecuali libur/UTS/UAS | `generate_series` per hari + `EXTRACT(ISODOW)` + `NOT EXISTS` kalender; trigger membentangkan ulang saat jadwal/kalender berubah | `fn_expand_course_schedule(s)`, `trg_course_schedules_expand`, `trg_calendar_exceptions_reexpand` | 02 |
| Alat berjumlah tidak boleh dipinjam melebihi stok pada jam yang beririsan, aman untuk pengajuan bersamaan | `pg_advisory_xact_lock` per stok + agregat `SUM` pinjaman aktif beririsan (`&&`) | `fn_check_stock`, `fn_stock_remaining` | 03, 07 |
| Mesin status peminjaman; transisi tidak sah ditolak | Trigger `BEFORE UPDATE` + daftar transisi | `fn_booking_transition_allowed`, `fn_trg_bookings_before` | 01, 10 |
| Kapasitas, akun terblokir, satu unit per pengajuan, waktu lampau | Validasi di trigger dengan SQLSTATE khusus (`SPJ0x`) | `fn_trg_bookings_before`, `fn_trg_booking_items_before` | 05 |
| Persetujuan bertingkat; tingkat 2 setelah tingkat 1; hanya pihak berwenang | Trigger `approvals` membaca konteks RLS (`fn_ctx_role`, `fn_ctx_unit_ids`) | `fn_trg_approvals_before/after` | 10 |
| Slot yang dilepas langsung diberikan ke antrean pertama yang masih muat | Function `SECURITY DEFINER` dengan `FOR UPDATE SKIP LOCKED` + subtransaksi `BEGIN … EXCEPTION` per kandidat | `fn_promote_waitlist`, `fn_trg_bookings_after` | 04, 07 |
| Dua approver tidak memproses pengajuan yang sama | `SELECT … FOR UPDATE SKIP LOCKED` | `ApprovalResource` (tombol "Proses berikutnya"), `TransitionBooking::claimNextApproval` | 07 |
| Keterlambatan & kerusakan → poin sanksi → blokir otomatis | Trigger `handovers` menghitung menit telat; trigger `penalty_points` menjumlah poin 90 hari; parameter di `rule_settings` | `fn_trg_handovers_*`, `fn_trg_penalty_points_block`, `fn_rule` | 05 |
| Perawatan ikut mengunci jadwal; status aset otomatis | Trigger sinkron ke `occupancies` dan `assets.status` | `fn_trg_maintenances_sync` | 08 |
| Pengelola unit hanya melihat/mengubah data unitnya | **Row Level Security** + `FORCE`; role `sipinjam_app` (tanpa BYPASSRLS) via `SET LOCAL ROLE`; konteks `set_config('app.*', …, true)` per transaksi | `…000005_enable_row_level_security.php`, `app/Http/Middleware/ApplyDatabaseContext.php` | 06 |
| Jejak perubahan status | Trigger audit generik (`to_jsonb`, `jsonb_each` untuk diff) | `fn_trg_audit` | 10 |
| Kedaluwarsa pengajuan & penandaan terlambat | Function `SECURITY DEFINER` dipanggil cron | `fn_expire_pending_bookings`, `fn_mark_overdue_bookings`, `/cron/run` | — |
| Laporan cepat tanpa menghitung ulang | `MATERIALIZED VIEW` + unique index + `REFRESH … CONCURRENTLY` | `mv_room_utilization`, `mv_stock_demand`, `fn_refresh_report_views` | 08 |
| Ranking ruang, heatmap, median persetujuan, biaya kumulatif, subtotal | CTE, `RANK`/`DENSE_RANK`, `mode() WITHIN GROUP`, `percentile_cont`, `SUM() OVER`, `GROUPING SETS`, `FILTER`, `generate_series` | `fn_report_*` (`…161102_create_report_views_and_functions.php`) | 09 |
| Cek ketersediaan & jam alternatif terdekat | `generate_series` slot 30 menit + `NOT EXISTS` irisan `tstzrange` | `BookingController::availability` | — |
| Status semua ruang satu lantai pada satu waktu | CTE + `DISTINCT ON` + `@>` (range contains) | `Floor::roomStatusesAt` | — |
| Integritas data master | `CHECK` (jenis, kapasitas, tingkat), `UNIQUE`, FK `RESTRICT`, semester tidak beririsan (`EXCLUDE` pada `daterange`), satu semester aktif (partial unique index) | `…000001`, `…000002` | — |
