# Demo SQL — SIPinjam FIK

Skrip untuk presentasi Basis Data Lanjut. Semua aturan bisnis penting ditegakkan **di PostgreSQL**; aplikasi hanya menerjemahkan errornya. Setiap skrip memakai `BEGIN … ROLLBACK`, jadi aman dijalankan berulang di database demo.

```bash
php artisan migrate:fresh --seed          # data Gedung Giri Santika II + skenario demo
psql -d <database> -f database/sql-demo/01_anti_bentrok.sql
```

## Urutan presentasi (±20 menit)

| No | Skrip | Yang ditunjukkan | Teknik |
|---|---|---|---|
| 1 | `01_anti_bentrok.sql` | Pinjam ruang di jam kuliah → ditolak; di luar jam kuliah → berhasil; pengajuan kedua beririsan → ditolak; jam 20.00–22.00 → ditolak | `EXCLUDE USING gist (resource_key WITH =, period WITH &&)`, `tstzrange`, `CHECK` |
| 2 | `02_generate_series_jadwal.sql` | Satu jadwal mingguan menjadi slot setiap minggu, UAS/libur dilewati; tambah libur → slot berkurang | `generate_series`, trigger pembentangan ulang |
| 3 | `03_stok_berjumlah.sql` | 8 dari 10 kabel dipinjam → permintaan 3 kabel di jam beririsan ditolak; di jam lain berhasil | trigger + `pg_advisory_xact_lock`, `fn_stock_remaining` |
| 4 | `04_waitlist_otomatis.sql` | Pemegang slot batal → antrean pertama naik otomatis, antrean kedua tetap menunggu | `fn_promote_waitlist`, `FOR UPDATE SKIP LOCKED`, subtransaksi |
| 5 | `05_sanksi_blokir.sql` | +3 poin → total 11 → akun diblokir, pengajuan berikutnya ditolak | trigger pada `penalty_points`, `rule_settings` |
| 6 | `06_rls_per_unit.sql` | Laboran hanya melihat peminjaman unitnya & tidak bisa mengubah ruang unit lain; mahasiswa hanya miliknya; publik 0 | Row Level Security + `FORCE`, role `sipinjam_app`, `set_config(..., true)` |
| 7 | `07_concurrency_skip_locked.sql` | **Dua sesi psql**: dua approver mengambil antrean berbeda; dua pengajuan stok diproses bergiliran | `FOR UPDATE SKIP LOCKED`, advisory lock |
| 8 | `08_materialized_view_laporan.sql` | MV laporan, refresh tanpa memblokir pembaca, `EXPLAIN ANALYZE` MV vs hitung ulang | `MATERIALIZED VIEW`, `REFRESH … CONCURRENTLY`, unique index |
| 9 | `09_window_cte_laporan.sql` | Isi 7 laporan menu Laporan | CTE, `RANK`/`DENSE_RANK`, `SUM() OVER`, `percentile_cont`, `mode()`, `GROUPING SETS`, `FILTER` |
| 10 | `10_audit_log.sql` | Jejak status lama → baru, kolom berubah, dan pelaku | trigger audit generik (`to_jsonb`, `jsonb_each`) |

## Kode error yang dipakai trigger

| SQLSTATE | Arti |
|---|---|
| `23P01` | Bentrok jadwal (exclusion constraint) — pesan menyebut ruang/aset, sumber pemakaian, dan jamnya |
| `23514` | Melanggar `CHECK` (mis. di luar jam operasional 07.00–21.00) |
| `SPJ01` | Stok alat berjumlah tidak cukup |
| `SPJ02` | Akun diblokir karena poin sanksi |
| `SPJ03` | Peserta melebihi kapasitas ruang |
| `SPJ04` | Transisi status / aksi tidak sah |
| `SPJ05` | Item dari unit pengelola berbeda dalam satu pengajuan |
| `SPJ06` | Ruang/alat tidak bisa dipinjam |
| `SPJ07` | Waktu mulai sudah lewat |
| `SPJ08` | Pengajuan tanpa item |
| `SPJ09` | Tidak berwenang memberi persetujuan |
