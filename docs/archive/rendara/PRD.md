# PRD: Sistem Rental Kendaraan (Rendara)

Dokumen untuk Tugas Basis Data Lanjut dan pengajuan HKI. Nama produk: **Rendara**.

## 1. Ringkasan

Rendara adalah sistem rental kendaraan (mobil, dengan opsi sopir) berisi landing page publik dengan katalog dan booking online, serta dashboard admin untuk mengelola armada, pelanggan, rental, verifikasi pembayaran, denda, dan perawatan. Pembayaran lewat transfer manual dengan upload bukti transfer, diverifikasi admin.

**Tujuan**

- Menyediakan sistem utuh dan rapi untuk didaftarkan HKI.
- Mendemonstrasikan fitur PostgreSQL lanjutan: exclusion constraint, trigger, function, view, index, dan transaksi/concurrency.
- Tampilan modern dan profesional, kode bersih dan mudah dikembangkan.

**Bukan tujuan (jangan dibuat)**: payment gateway, akun login pelanggan, multi-cabang, promo/voucher, notifikasi email/WhatsApp otomatis, aplikasi mobile, multi-bahasa, review/rating, GPS tracking.

## 2. Tech stack

| Lapisan | Pilihan |
| --- | --- |
| Backend | Laravel versi stabil terbaru, PHP 8.3 atau lebih baru |
| Admin | Filament versi stabil terbaru yang kompatibel dengan Laravel tersebut |
| Database | PostgreSQL (Supabase) |
| Landing | Blade + Tailwind CSS + Alpine.js (tanpa SPA) |
| File bukti transfer | Disk `s3` Laravel ke Supabase Storage (bucket privat), disk lokal saat development |
| Test | Pest |
| Deploy | Docker di Suga (free tier), session/cache/queue memakai `database` atau `sync` |

Versi paket diverifikasi lewat Composer sebelum scaffolding. Jangan menambah paket besar di luar daftar ini (tidak perlu Spatie permission, Livewire tambahan, Redis, Horizon, dsb.).

## 3. Peran pengguna

| Peran | Akses |
| --- | --- |
| Pengunjung/pelanggan (tanpa login) | Landing, katalog, booking, upload bukti transfer, cek status booking |
| Staff | Dashboard: kelola kendaraan, pelanggan, rental, pembayaran, perawatan |
| Admin | Semua akses staff + kelola user, hapus data master, pengaturan |

Peran disimpan sebagai kolom enum `role` di `users` dan dikontrol lewat Laravel Policy.

## 4. Alur utama

### 4.1 Booking online

1. Pengunjung memilih kendaraan dan tanggal, lalu mengisi form (nama, HP, email opsional, NIK, no. SIM bila tanpa sopir, alamat, opsi sopir).
2. Sistem menghitung total dan membuat rental berstatus `pending_payment` beserta `booking_code`. Pelanggan dicari atau dibuat berdasarkan NIK.
3. Jika tanggal bentrok, database menolak (exclusion constraint) dan UI menampilkan pesan ramah.
4. Halaman instruksi: rekening tujuan (dari config), total, batas waktu bayar, form upload bukti (jpg/png, maks 2 MB). Setelah upload, status menjadi `awaiting_verification`.
5. Admin membuka antrean verifikasi, melihat bukti, lalu **Verifikasi** (rental menjadi `confirmed`) atau **Tolak** dengan catatan (rental kembali `pending_payment`, pelanggan bisa upload ulang).
6. Pelanggan memantau status di halaman Cek Booking (kode + nomor HP).

### 4.2 Operasional

- **Mulai sewa** (check-out): admin mengisi odometer awal, status `active`, kendaraan `rented`.
- **Pengembalian** (check-in): admin mengisi odometer akhir dan waktu kembali, status `completed`, kendaraan `available`. Denda keterlambatan dibuat otomatis oleh trigger. Admin dapat menambah denda lain (kerusakan, BBM).
- **Batalkan**: status `cancelled`, slot jadwal dilepas.
- **Kedaluwarsa**: rental `pending_payment` lebih dari 24 jam (configurable) otomatis `cancelled` lewat artisan command `rentals:expire-pending`, plus endpoint opsional berbasis token untuk dipanggil cron eksternal.

### 4.3 Status rental

`pending_payment` -> `awaiting_verification` -> `confirmed` -> `active` -> `completed`

Tambahan transisi: `awaiting_verification` -> `pending_payment` (bukti ditolak); status apa pun sebelum `active` -> `cancelled`. Transisi lain dilarang (dikontrol di Enum `RentalStatus` lewat method `canTransitionTo()`).

## 5. Kebutuhan fungsional

### 5.1 Landing page publik

- `/` Landing: navbar, hero dengan form cari (tanggal ambil/kembali + kategori), keunggulan, armada unggulan (6 dari DB), cara sewa 4 langkah, info harga mulai dari + opsi sopir, FAQ, CTA, footer kontak, tombol WhatsApp mengambang.
- `/armada` Katalog dengan filter kategori, transmisi, rentang tanggal (hanya menampilkan yang tersedia), dan urutan harga. Detail di `/armada/{vehicle}`.
- `/booking` Form booking. `/booking/{code}/pembayaran` Instruksi + upload bukti. `/cek-booking` Cek status.
- Keamanan: CSRF, rate limit pada form booking dan cek booking, honeypot field, validasi file (mime dan ukuran), bukti transfer di bucket privat dengan signed URL singkat untuk admin.
- Responsif mobile-first, SEO dasar (title, meta description, Open Graph), semua teks Bahasa Indonesia.

### 5.2 Dashboard admin (Filament)

| Resource | Catatan |
| --- | --- |
| VehicleCategory, Vehicle | Upload foto, filter status/kategori, badge status berwarna |
| Customer | Pencarian nama/NIK/HP, relation manager riwayat rental |
| Driver | Aktif/nonaktif |
| Rental | Filter status/tanggal, aksi: Mulai Sewa, Kembalikan, Batalkan; relation manager Payments dan Penalties; tampil total, terbayar, sisa |
| Payment | Antrean verifikasi (tab Pending), preview bukti, aksi Verifikasi/Tolak, badge jumlah pending di navigasi |
| Maintenance | Mulai/selesai perawatan |
| User | Hanya admin |

Widget dashboard: StatsOverview (kendaraan tersedia, sedang disewa, rental aktif, pendapatan bulan ini), RevenueChart (6 bulan, dari view), tabel Jatuh Tempo Hari Ini/Terlambat, tabel Pembayaran Menunggu Verifikasi.

> **Amandemen (Des 2026, DEC-030) — Menu Laporan.** Enam laporan dari function PostgreSQL `fn_report_*(p_start, p_end, p_partner_id)`: Pendapatan, Transaksi Sewa, Piutang, Utilisasi Armada, Denda & Perawatan, Kinerja Mitra. Filter periode & mitra (akun mitra dikunci di query), pratinjau PDF/Excel, unduh PDF (dibuat di browser) dan .xlsx (OpenSpout). Satu sumber data untuk semua format.

UI Filament cukup memakai tema default dengan brand (nama, logo, warna primer). Jangan membuat custom page berlebihan.

## 6. Desain database

Semua tabel memakai `id` bigserial dan `timestamps` kecuali dinyatakan lain. Uang memakai `numeric(12,2)`. Enum disimpan sebagai `varchar` + CHECK constraint, dan di PHP dipetakan ke backed Enum.

| Tabel | Kolom |
| --- | --- |
| `users` | name, email (unique), password, role (admin/staff) |
| `customers` | name, phone, email (null), nik char(16) unique, driver_license_no (null), address |
| `vehicle_categories` | name (unique), slug (unique) |
| `vehicles` | category_id FK, plate_number unique, brand, model, year smallint, transmission (manual/automatic), seats smallint, fuel_type, daily_rate, status (available/rented/maintenance), photo_path null, description null |
| `drivers` | name, phone, daily_fee, is_active bool |
| `rentals` | booking_code unique, customer_id FK, vehicle_id FK, driver_id FK null, start_date date, end_date date, returned_at timestamptz null, status, daily_rate_snapshot, driver_fee_snapshot, total_amount, odometer_start int null, odometer_end int null, notes null, expires_at timestamptz null |
| `payments` | rental_id FK, type (dp/full/penalty), amount, method (default transfer), sender_name, proof_path null, status (pending/verified/rejected), verified_by FK users null, verified_at null, rejection_note null |
| `penalties` | rental_id FK, type (late/damage/fuel/other), amount, notes null |
| `maintenances` | vehicle_id FK, description, cost numeric, started_at date, finished_at date null |

**Relasi**: category 1-N vehicles; customer 1-N rentals; vehicle 1-N rentals dan maintenances; driver 1-N rentals; rental 1-N payments dan penalties; user 1-N payments (verifier). Semua FK memakai `restrictOnDelete` (data historis tidak boleh hilang tanpa sengaja). Total snapshot (`*_snapshot`, `total_amount`) sengaja disimpan agar perubahan tarif tidak mengubah riwayat.

**Constraint tambahan**

- `rentals`: CHECK `end_date >= start_date`. Durasi hari = `end_date - start_date + 1` (inklusif).
- Index: `rentals(vehicle_id, start_date, end_date)`, `rentals(status)`, `payments(status)`, `vehicles(status, category_id)`, `customers(phone)`.

## 7. Fitur PostgreSQL lanjutan (wajib, ditulis sebagai migration SQL mentah)

**7.1 Exclusion constraint (anti double booking)**

```sql
CREATE EXTENSION IF NOT EXISTS btree_gist;

ALTER TABLE rentals ADD CONSTRAINT rentals_no_vehicle_overlap
  EXCLUDE USING gist (vehicle_id WITH =, daterange(start_date, end_date, '[]') WITH &&)
  WHERE (status IN ('pending_payment','awaiting_verification','confirmed','active'));

ALTER TABLE rentals ADD CONSTRAINT rentals_no_driver_overlap
  EXCLUDE USING gist (driver_id WITH =, daterange(start_date, end_date, '[]') WITH &&)
  WHERE (driver_id IS NOT NULL AND status IN ('pending_payment','awaiting_verification','confirmed','active'));
```

Pelanggaran menghasilkan SQLSTATE `23P01`, yang harus ditangkap di Laravel dan diubah menjadi pesan ramah.

**7.2 Function**

- `fn_rental_days(p_start date, p_end date) returns int`.
- `fn_calculate_total(p_vehicle_id bigint, p_driver_id bigint, p_start date, p_end date) returns numeric`: hari x (tarif kendaraan + coalesce(fee sopir, 0)).
- `fn_available_vehicles(p_start date, p_end date) returns setof vehicles`: kendaraan tidak sedang `maintenance` dan tanpa rental aktif yang bentrok.

**7.3 Trigger**

- `trg_rentals_sync_vehicle_status` (AFTER UPDATE OF status ON rentals): ke `active` set kendaraan `rented`; ke `completed` atau `cancelled` dari `active` set kendaraan `available` (kecuali sedang `maintenance`).
- `trg_rentals_late_penalty` (AFTER UPDATE OF returned_at ON rentals): bila status menjadi `completed` dan `returned_at::date > end_date`, insert ke `penalties` tipe `late` sebesar hari_telat x daily_rate_snapshot x 1.5 (hindari duplikat).
- `trg_maintenances_sync_vehicle_status`: insert dengan `finished_at` null set kendaraan `maintenance`; saat `finished_at` terisi set `available` (bila tidak ada rental aktif).

**7.4 View**

- `v_monthly_revenue`: total pembayaran berstatus `verified` per bulan.
- `v_rental_balance`: per rental, total + denda, terbayar (verified), sisa.

**7.5 Konkurensi**: pembuatan booking dibungkus `DB::transaction`; keputusan akhir ketersediaan selalu oleh constraint database, bukan pengecekan di PHP semata.

## 8. Arsitektur kode

```
app/
  Enums/            RentalStatus, VehicleStatus, PaymentStatus, PaymentType, Role, ...
  Models/           Eloquent + relasi + scope (tanpa logika bisnis berat)
  Actions/          CreateBooking, SubmitPaymentProof, VerifyPayment, RejectPayment,
                    StartRental, ReturnRental, CancelRental, ExpirePendingRentals
  Policies/
  Http/Controllers/ LandingController, VehicleController, BookingController, BookingStatusController
  Http/Requests/    StoreBookingRequest, UploadProofRequest
  Console/Commands/ ExpirePendingRentals
  Filament/Resources, Filament/Widgets
database/migrations/  tabel + migration SQL mentah (constraint, function, trigger, view)
database/seeders/     data demo realistis
resources/views/      layouts, components, landing, vehicles, booking
docs/                 PRD.md, erd.md (Mermaid), demo/*.sql, README tugas
tests/Feature, tests/Unit
```

Aturan: logika bisnis ada di Actions (satu class = satu use case, dipanggil dari controller dan Filament action), Controller tipis, tidak ada query di Blade, konfigurasi bisnis (rekening, durasi kedaluwarsa, kontak, nomor WhatsApp) di `config/rendara.php` yang dibaca dari `.env`.

## 9. UI/UX

- Gaya modern, bersih, profesional, tidak terlihat seperti template generik, dengan satu palet dan satu keluarga font yang konsisten di seluruh situs publik.
  - *Amandemen (DEC-016, DEC-017)*: palet awal navy `#0F172A` + amber `#F59E0B` dengan Plus Jakarta Sans diganti sistem visual proyek acuan `wia-umkm`: netral hitam-putih (token OKLCH shadcn *neutral*), Montserrat variabel, peta OpenLayers + Thunderforest Atlas. Seluruh token didefinisikan sekali di `resources/css/app.css`.
- Kartu kendaraan jelas (foto, nama, spesifikasi ringkas, harga per hari, tombol Pesan). Form booking singkat, ada ringkasan harga langsung, validasi inline.
- Status memakai badge warna yang konsisten di publik maupun admin.
- Gambar kendaraan: gunakan placeholder lokal di `public/images` (jangan hotlink). Foto asli diunggah lewat admin.
- Aksesibilitas dasar: kontras, label form, fokus terlihat, alt text.

## 10. Non-fungsional

- Efisien di RAM 256 MiB: `APP_DEBUG=false`, opcache, `php artisan optimize`, jumlah worker PHP-FPM kecil, tanpa Redis dan tanpa worker queue.
- Tidak ada secret di repo. Semua lewat `.env`; sediakan `.env.example` lengkap.
- Kode mengikuti PSR-12 (Laravel Pint), tipe eksplisit, tanpa kode mati.

## 11. Deployment

- `Dockerfile` multi-stage (build asset + composer `--no-dev --optimize-autoloader`, runtime ramping, nginx + php-fpm, port dari env). Entrypoint menjalankan cache config/route/view; migrasi dijalankan hanya bila `RUN_MIGRATIONS=true`.
- Database: connection string pooler Supabase. Untuk migrasi gunakan session pooler atau koneksi langsung. Jika memakai transaction pooler saat runtime, nonaktifkan prepared statement (`PDO::ATTR_EMULATE_PREPARES => true`). *Amandemen (DEC-027): dipakai `Pdo\Pgsql::ATTR_DISABLE_PREPARES` (`DB_DISABLE_PREPARES=true`), karena emulasi membuat boolean dikirim sebagai integer.* Verifikasi ke dokumentasi Supabase terbaru.
- Storage bukti transfer: Supabase Storage (S3 compatible), bucket privat.
- Set trusted proxies, `APP_URL`, dan paksa HTTPS di produksi.
- Dokumentasikan langkah deploy ke Suga di `docs/DEPLOY.md`.

## 12. Skenario demo untuk tugas Basis Data Lanjut (folder `docs/demo/`)

1. **Double booking**: dua sesi `psql`, keduanya insert rental kendaraan sama di tanggal beririsan; sesi kedua ditolak `23P01`. Sertakan skrip dan penjelasan.
2. **Isolation/locking**: contoh `SELECT ... FOR UPDATE` dan perbandingan isolation level.
3. **Trigger**: skrip sebelum/sesudah untuk status kendaraan dan denda keterlambatan otomatis.
4. **Index**: `EXPLAIN ANALYZE` kueri ketersediaan tanpa dan dengan index komposit pada data seed besar (generate minimal 20.000 rental).
5. **View dan function**: contoh pemanggilan `fn_available_vehicles` dan `v_monthly_revenue`.

## 13. Kriteria penerimaan

- Booking online end-to-end berjalan: booking, upload bukti, verifikasi admin, mulai sewa, pengembalian, denda otomatis.
- Booking bentrok selalu ditolak dan tidak pernah menghasilkan data ganda, termasuk saat dua request bersamaan.
- Semua transisi status ilegal ditolak. Pest test lulus (booking overlap, transisi status, verifikasi/tolak pembayaran, trigger denda, kedaluwarsa, validasi upload).
- Landing dan dashboard tampil baik di mobile dan desktop.
- `docker build` sukses, aplikasi berjalan di bawah batas RAM 256 MiB (laporkan penggunaan memori yang terukur).
- Seeder menghasilkan data demo yang membuat dashboard terlihat hidup.

## 14. Catatan HKI

Kode dan desain harus orisinal. Dokumentasikan library pihak ketiga beserta lisensinya (Laravel, Filament, Tailwind, Alpine umumnya MIT) di `docs/THIRD_PARTY.md`. Siapkan deskripsi program (tujuan, fitur, arsitektur, ERD, tangkapan layar) dari folder `docs/`. Persyaratan resmi pendaftaran dicek langsung ke DJKI atau kampus.
