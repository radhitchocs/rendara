# Catatan Keputusan — SIPinjam FIK

Keputusan proyek sebelumnya (Rendara, rental kendaraan) diarsipkan di `docs/archive/rendara/DECISIONS.md`.

### SP-001: Pivot dari Rendara ke peminjaman ruang & aset FIK
- **Konteks**: Dosen menolak konsep Rendara karena datanya bergantung pada mitra rental yang tidak bisa diakses.
- **Keputusan**: Sistem peminjaman ruang & aset FIK, MVP satu gedung (Giri Santika II); data master dikumpulkan sendiri dari papan denah. Skema siap banyak gedung (`buildings → floors(plan_json) → rooms`).
- **Dampak**: Mesin Rendara dipakai ulang (exclusion constraint, mesin status, menu Laporan PDF/Excel, deploy Vercel), domain rental dihapus.

### SP-002: `occupancies` sebagai pengunci jadwal tunggal
- **Konteks**: Exclusion constraint hanya bekerja dalam satu tabel, padahal bentrok bisa terjadi antara kuliah, peminjaman, dan perawatan.
- **Keputusan**: Semua pemakaian ruang/aset ber-nomor seri ditulis trigger ke `occupancies` dengan `resource_key` ('room:ID' / 'asset:ID') dan `EXCLUDE USING gist (resource_key WITH =, period WITH &&)`. Alat berjumlah tidak eksklusif → dicek `fn_check_stock` dengan advisory lock.
- **Dampak**: Satu sumber kebenaran untuk denah, cek ketersediaan, dan laporan.

### SP-003: RLS dengan role aplikasi tanpa bypass
- **Konteks**: Pemilik tabel dan superuser melewati RLS; Supabase memakai transaction pooler sehingga `SET` sesi bisa bocor.
- **Keputusan**: Setiap request web berjalan di satu transaksi dengan `SET LOCAL ROLE sipinjam_app` + `set_config('app.role'|'app.user_id'|'app.unit_ids', …, true)`; tabel `FORCE ROW LEVEL SECURITY`. Function inti yang perlu melihat semua data (stok, daftar tunggu, cron, refresh MV, audit) `SECURITY DEFINER`. Proses tanpa role aplikasi (migrasi, seeder, cron) = konteks `system`. Katalog ruang/aset terbaca semua (denah publik) tetapi hanya bisa diubah unit pengelolanya.
- **Dampak**: Aksi yang bisa gagal karena constraint dibungkus `DB::transaction()` (savepoint) agar request tetap berjalan. Filament tetap memfilter unit sebagai lapisan kedua.

### SP-004: Peminjaman satu hari, 07.00–21.00, kelipatan 30 menit; satu unit per pengajuan
- **Keputusan**: Ditegakkan `CHECK` pada `tstzrange` dan trigger item. Peminjaman lintas hari & lintas unit menjadi pengembangan lanjutan.

### SP-005: Denah dari data, bukan gambar
- **Keputusan**: Bentuk ruang disimpan di `floors.plan_json` (viewBox, rect per kode ruang, pintu, dekorasi); Blade merender SVG di server dan Alpine mewarnai status (Alpine `x-for` tidak berjalan di dalam SVG). Komponen yang sama dipakai situs publik dan Filament (`x-load-src`).
- **Dampak**: Gedung lain cukup ditambah datanya. Status ditandai warna + pola + teks (aksesibilitas).

### SP-006: Laporan dari materialized view
- **Keputusan**: `mv_room_utilization` dan `mv_stock_demand` + `REFRESH … CONCURRENTLY` (cron dan tombol). Tujuh `fn_report_*` dengan parameter unit yang dikunci untuk laboran/TU. Mesin PDF (browser) & Excel (OpenSpout) dari Rendara dipakai ulang.

### SP-007: Placeholder ditandai
- **Keputusan**: Data yang belum dicek lapangan `is_verified = false`, tampil berlencana; import CSV menandai terverifikasi. Daftar asumsi di `docs/data-belum-terverifikasi.md`.
