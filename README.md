# SIPinjam FIK

**Sistem Peminjaman Ruang & Aset Fakultas Ilmu Komputer UPN "Veteran" Jawa Timur.** MVP: Gedung Giri Santika II (FIK 2), skema siap banyak gedung.

Proyek mata kuliah **Basis Data Lanjut** dan rencana pendaftaran **HKI** (hak cipta program komputer).

## Masalah yang diselesaikan

Sebelum meminjam ruang, peminjam perlu tahu ruang mana yang kosong, apakah jadwalnya bentrok dengan kuliah, peminjaman lain, atau perawatan, dan sampai mana pengajuannya diproses. Pengelola perlu satu tempat untuk persetujuan, serah-terima alat, dan data pemakaian ruang.

SIPinjam FIK:
- **menjamin tidak ada bentrok di level database** — kuliah, peminjaman, dan perawatan memakai satu pengunci jadwal;
- menampilkan **denah interaktif** gedung dengan status tiap ruang pada jam yang dipilih;
- mengatur **persetujuan bertingkat**, **daftar tunggu otomatis**, **serah-terima**, dan **sanksi poin** dengan blokir otomatis;
- menyediakan **9 laporan** (PDF/Excel): utilisasi ruang, heatmap, permintaan alat, lama persetujuan, keterlambatan, biaya perawatan, rekap, riwayat peminjaman, dan jadwal kuliah.

## Fitur

| Area | Fitur |
|---|---|
| Denah | SVG 3 lantai dari data (`floors.plan_json`), pemilih lantai bergaya lift, tanggal + slider jam, status warna + pola + teks, tooltip, panel/bottom sheet dengan jadwal hari itu, filter (kapasitas, jenis, fasilitas, kosong di jam X–Y), zoom/geser/pinch, akses keyboard |
| Peminjam | Masuk, ajukan ruang + alat ber-nomor seri + alat berjumlah, surat permohonan (ormawa), cek ketersediaan langsung dengan jam & ruang alternatif, daftar tunggu, pengajuan saya, batal, poin sanksi |
| Pengelola (Filament) | Dasbor per peran, antrean persetujuan (Proses berikutnya — `SKIP LOCKED`), serah-terima & pengembalian (checklist + foto), perawatan, ruang/aset/stok/jadwal + **import CSV**, denah, audit log, laporan |
| Database | Exclusion constraint `tstzrange`, `generate_series` jadwal berulang, stok dengan advisory lock, mesin status, waitlist `SKIP LOCKED`, sanksi & blokir, **RLS per unit**, materialized view + `REFRESH CONCURRENTLY`, window function / `GROUPING SETS` / `percentile_cont`, audit trigger — rincian di [`docs/fitur-sql.md`](docs/fitur-sql.md) |

## Stack

Laravel 12 · PHP 8.4 · PostgreSQL 14+ (`btree_gist`) · Filament 3 · Livewire 3 · Blade + Alpine.js · Tailwind CSS 4 · Vite · jsPDF (PDF laporan di browser) · OpenSpout (Excel) · Pest. Deploy: Vercel (`vercel-php`) + Supabase (Postgres + Storage).

## Menjalankan lokal

```bash
composer install && npm install
cp .env.example .env && php artisan key:generate
# .env: DB_CONNECTION=pgsql, DB_DATABASE=sipinjam (PostgreSQL lokal)
php artisan migrate:fresh --seed
npm run build            # atau: npm run dev
php artisan serve        # http://localhost:8000  ·  panel: /admin
php artisan test
```

Seeder mengisi Gedung Giri Santika II (31 ruang dari papan denah, denah 3 lantai), unit pengelola, fasilitas, aset contoh, jadwal kuliah contoh semester berjalan, akun demo, dan 12 skenario peminjaman relatif terhadap hari ini.

## Akun demo

Seeder membuat akun demo berikut dengan kata sandi `password`. Selama `SIPINJAM_SHOW_DEMO_ACCOUNTS=true` (bawaan), daftar ini juga tampil di halaman **Masuk** dan emailnya bisa diklik untuk mengisi formulir.

| Peran | Email | Tempat |
|---|---|---|
| Mahasiswa | `mahasiswa@sipinjam.test`, `mahasiswa2@sipinjam.test` | Situs |
| Ormawa | `ormawa@sipinjam.test` | Situs |
| Dosen | `dosen@sipinjam.test` | Situs |
| Laboran | `laboran@sipinjam.test` (Lab INSYDE), `laboran.sainsdata@sipinjam.test` | Panel |
| Tata Usaha | `tu@sipinjam.test` | Panel |
| Pimpinan (Wakil Dekan II) | `pimpinan@sipinjam.test` | Panel |
| Superadmin | `superadmin@sipinjam.test` | Panel |

### Menyembunyikan daftar akun demo

Atur `SIPINJAM_SHOW_DEMO_ACCOUNTS=false`:

- **Lokal:** ubah di `.env`, lalu `php artisan config:clear` (bila konfigurasi pernah di-cache).
- **Production (Vercel):** Settings › Environment Variables › `SIPINJAM_SHOW_DEMO_ACCOUNTS` = `false` untuk **Production**, lalu **Redeploy**. Perubahan environment variable baru terbaca setelah deploy ulang.

Setelah itu panel "Akun demo" hilang dari halaman Masuk. **Akunnya tetap ada dan tetap bisa dipakai** oleh siapa pun yang tahu email dan kata sandinya. Sebelum dipakai sungguhan, masuk sebagai superadmin → **Pengguna**, lalu ganti kata sandi akun demo (kolom **Kata sandi**) atau hapus akun yang tidak dipakai. Pastikan masih ada minimal satu superadmin dengan kata sandi baru sebelum menghapus `superadmin@sipinjam.test`.

## Konfigurasi

Variabel khusus SIPinjam di `.env` (lokal) atau Environment Variables Vercel (production; deploy ulang setelah mengubah):

| Variabel | Bawaan | Fungsi |
|---|---|---|
| `SIPINJAM_SHOW_DEMO_ACCOUNTS` | `true` | Tampilkan daftar akun demo di halaman Masuk. Set `false` bila akun asli dipakai |
| `CRON_SECRET` | — | Token `/cron/run` (kedaluwarsa pengajuan, tandai terlambat, perbarui laporan). Vercel Cron mengirimnya otomatis setiap 00.00 WIB. Tanpa nilai, endpoint selalu menolak (401) |
| `SIPINJAM_CRON_TOKEN` | — | Sama dengan `CRON_SECRET` untuk server non-Vercel. Bila diisi, nilainya dipakai lebih dulu daripada `CRON_SECRET` |
| `SIPINJAM_DEFAULT_BUILDING` | `GS2` | Kode gedung yang tampil di denah situs peminjam |
| `SIPINJAM_EMAIL`, `SIPINJAM_WHATSAPP` | contoh | Kontak Tata Usaha di situs |

Migrasi database **tidak** dijalankan otomatis oleh Vercel. Jalankan `php artisan migrate --force` ke database production sebelum push kode yang membutuhkan objek database baru (lihat [`docs/DEPLOY-VERCEL.md`](docs/DEPLOY-VERCEL.md)).

## Mengisi data asli

Kapasitas, fasilitas, jadwal kuliah, dan inventaris masih **placeholder** (`is_verified = false`, berlencana di UI). Daftar lengkap: [`docs/data-belum-terverifikasi.md`](docs/data-belum-terverifikasi.md).

1. Masuk panel sebagai TU/superadmin → **Ruang**, **Aset**, **Stok alat**, atau **Jadwal kuliah**.
2. **Import CSV** → unduh contoh CSV → isi → unggah. Baris dengan kode yang sama diperbarui dan ditandai terverifikasi; jadwal yang bentrok gagal dan tercantum di daftar baris gagal.
3. Kalender akademik (libur/UTS/UAS) di menu **Kalender akademik** — jadwal kuliah otomatis dibentangkan ulang.

## Demo Basis Data Lanjut

Sepuluh skrip `psql` di [`database/sql-demo/`](database/sql-demo/README.md) (anti-bentrok, generate_series, stok, waitlist, sanksi, RLS, konkurensi dua sesi, materialized view, window/CTE, audit). Semua di-`ROLLBACK`.

```bash
psql -d <database> -f database/sql-demo/01_anti_bentrok.sql
```

## Dokumentasi

| Dokumen | Isi |
|---|---|
| [`docs/erd/`](docs/erd/) | ERD per kelompok (6 diagram Graphviz dari katalog PostgreSQL, dibuat `scripts/erd/`) |
| [`docs/erd.md`](docs/erd.md) · [`docs/erd.png`](docs/erd.png) | ERD lengkap satu gambar (Mermaid dari skema) |
| [`docs/kamus-data.md`](docs/kamus-data.md) | Kamus data otomatis: kolom, constraint, index, function, trigger, policy |
| [`docs/fitur-sql.md`](docs/fitur-sql.md) | Kebutuhan bisnis → teknik SQL → lokasi file |
| [`docs/panduan-pengguna.md`](docs/panduan-pengguna.md) | Panduan per peran (lampiran HKI) |
| [`docs/data-belum-terverifikasi.md`](docs/data-belum-terverifikasi.md) | Asumsi & placeholder yang perlu dicek |
| [`docs/DECISIONS.md`](docs/DECISIONS.md) | Catatan keputusan desain |
| [`docs/DEPLOY-VERCEL.md`](docs/DEPLOY-VERCEL.md) | Deploy Vercel + Supabase |
| [`docs/THIRD_PARTY.md`](docs/THIRD_PARTY.md) | Pustaka pihak ketiga & pernyataan orisinalitas |
| [`docs/laporan/`](docs/laporan/) | Laporan akhir Basis Data Lanjut (.docx + .pdf) |
| [`docs/manual-book/`](docs/manual-book/) | Buku petunjuk penggunaan per peran (.docx + .pdf) |
| [`docs/screenshots/`](docs/screenshots/) | Tangkapan layar production untuk laporan dan manual book |
| [`scripts/laporan/`](scripts/laporan/) | Pembuat laporan & manual book (Python, tanpa dependensi) dan pengambil screenshot (Chrome headless) |
| `docs/archive/rendara/` | Dokumen proyek sebelumnya |

## Di luar lingkup MVP (pengembangan lanjutan)

Gedung lain (tinggal tambah data), peminjaman kendaraan dinas, peminjaman lintas hari & lintas unit, notifikasi email/WhatsApp, integrasi SIAKAD untuk jadwal & akun, QR untuk serah-terima.
