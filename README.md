# Rendara - Sistem Rental Kendaraan Terpadu

[![Laravel](https://img.shields.io/badge/Laravel-12.x-FF2D20?style=flat&logo=laravel&logoColor=white)](https://laravel.com)
[![Filament](https://img.shields.io/badge/Filament-3.3.x-FFA500?style=flat)](https://filamentphp.com)
[![PostgreSQL](https://img.shields.io/badge/PostgreSQL-16-336791?style=flat&logo=postgresql&logoColor=white)](https://www.postgresql.org)
[![Tailwind CSS](https://img.shields.io/badge/Tailwind_CSS-3.4-38B2AC?style=flat&logo=tailwind-css&logoColor=white)](https://tailwindcss.com)
[![Alpine.js](https://img.shields.io/badge/Alpine.js-3.x-8BC0D0?style=flat&logo=alpine.js&logoColor=white)](https://alpinejs.dev)
[![Pest PHP](https://img.shields.io/badge/Pest-v4.x-6574CD?style=flat)](https://pestphp.com)
[![License](https://img.shields.io/badge/License-MIT-blue.svg)](LICENSE)

**Rendara** adalah aplikasi sistem rental kendaraan mobil modern (dengan opsi lepas kunci atau pendampingan sopir berpengalaman) yang dilengkapi dengan situs publik responsif (katalog armada, pencarian ketersediaan, reservasi online, instruksi pembayaran transfer manual, upload bukti, dan pelacakan status sewa) serta dashboard administratif berbasis **Filament v3** untuk pengelolaan operasional rental, pelanggan, verifikasi pembayaran, penanganan denda otomatis, dan jadwal perawatan armada.

Sistem ini dirancang khusus untuk memenuhi standar pengajuan **Hak Kekayaan Intelektual (HKI)** program komputer serta pemenuhan tugas akademik **Basis Data Lanjut** dengan demonstrasi fitur-fitur PostgreSQL tingkat tinggi.

---

## 🚀 Fitur Unggulan

### 1. Fitur Basis Data Lanjut (PostgreSQL Advanced Engine)
- **Anti Double-Booking (Exclusion Constraints)**: Pemanfaatan ekstensi `btree_gist` dan constraint `EXCLUDE` pada `daterange(start_date, end_date, '[]')` untuk menolak secara absolut tumpang tindih jadwal mobil atau sopir di tingkat kernel basis data (`SQLSTATE 23P01`).
- **Stored Functions PL/pgSQL**:
  - `fn_rental_days(p_start, p_end)`: Perhitungan durasi hari sewa inklusif.
  - `fn_calculate_total(vehicle_id, driver_id, start, end)`: Perhitungan biaya sewa terpusat.
  - `fn_available_vehicles(p_start, p_end)`: Filter performan kendaraan yang bebas servis dan tidak memiliki bentrok jadwal aktif.
- **Automated Database Triggers**:
  - `trg_rentals_sync_vehicle_status`: Sinkronisasi status kendaraan (`available` <-> `rented`).
  - `trg_rentals_late_penalty`: Deteksi dan kalkulasi denda keterlambatan otomatis (150% tarif harian) ketika pengembalian unit melewati tanggal sewa (`returned_at::date > end_date`).
  - `trg_maintenances_sync_vehicle_status`: Penguncian status kendaraan ke `maintenance` saat servis masuk.
- **Analytical Materialized Views**:
  - `v_monthly_revenue`: Analisis tren pendapatan bulanan dari pembayaran terverifikasi.
  - `v_rental_balance`: Neraca keuangan real-time per transaksi (biaya sewa + denda - terbayar = sisa tagihan).
- **Composite Indexing**: Indeks komposit `(vehicle_id, start_date, end_date)` yang dioptimalkan untuk pencarian ketersediaan pada dataset skala besar (20.000+ data).

### 2. Situs Publik (Public Web)
- **Landing Page Interaktif**: Hero pencarian tanggal, keunggulan armada, 6 unit unggulan, panduan sewa 4 langkah, info harga transparan, accordion FAQ interaktif (Alpine.js), dan floating tombol WhatsApp.
- **Katalog Armada (`/armada`)**: Filter berdasarkan rentang tanggal pemakaian (memanggil `fn_available_vehicles`), kategori mobil, transmisi, dan pengurutan harga.
- **Detail Mobil (`/armada/{vehicle}`)**: Spesifikasi lengkap (transmisi, kursi, bahan bakar, tahun rilis), syarat ketentuan lepas kunci vs sopir, dan CTA pemesanan langsung.
- **Formulir Booking Online (`/booking`)**: Kalkulator biaya real-time (Alpine.js), integrasi data NIK KTP (16 digit), validasi SIM A untuk lepas kunci, dan proteksi spam honeypot.
- **Instruksi Pembayaran (`/booking/{code}/pembayaran`)**: Rekening resmi perbankan, countdown batas waktu 24 jam, dan form upload bukti transfer (JPG/PNG maks 2 MB).
- **Lacak Status Pemesanan (`/cek-booking`)**: Pelacakan status real-time dengan verifikasi ganda (Kode Booking + No WhatsApp/HP), stepper proses, rincian biaya, riwayat pembayaran, dan denda.

### 3. Dashboard Admin (Filament v3)
- **Peran & Otorisasi**: Dikontrol murni via Laravel Policy (`Admin` untuk akses penuh master & user; `Staff` untuk operasional rental harian).
- **Manajemen Armada & Perawatan**: Pelacakan status unit, riwayat servis, biaya servis, upload foto unit.
- **Manajemen Rental**: Aksi cepat *Mulai Sewa* (odometer awal), *Kembalikan Unit* (odometer akhir, memicu trigger denda jika telat), dan *Batalkan Sewa*.
- **Antrean Verifikasi Pembayaran**: Tab khusus verifikasi bukti transfer, preview bukti dengan signed URL privat, aksi verifikasi atau tolak berbayar catatan.
- **Widget Statistik & Analitik**: Ringkasan armada tersedia/disewa, grafik pendapatan 6 bulan (dari `v_monthly_revenue`), tabel tagihan jatuh tempo hari ini, dan tabel pembayaran menunggu verifikasi.

---

## 🛠️ Stack Teknologi

- **Backend**: Laravel 12.x, PHP 8.3+, Filament Admin Panel v3.3
- **Frontend**: Blade Templating, Tailwind CSS v3.4, Alpine.js v3, Vite
- **Database**: PostgreSQL 16 (ekstensi `btree_gist`, PL/pgSQL stored procedures, triggers, views)
- **Penyimpanan Berkas**: Disk `public` (pengembangan) & S3 API Supabase Storage (produksi)
- **Testing & Kualitas Kode**: Pest PHP v4, PHPUnit 12, Laravel Pint (PSR-12)
- **Kontainerisasi**: Docker Multi-stage, Nginx, PHP-FPM Alpine

---

## 📋 Struktur Arsitektur Kode

```
app/
├── Actions/                  # Logika bisnis terisolasi (Single-Action Pattern)
│   ├── CreateBooking.php
│   ├── SubmitPaymentProof.php
│   ├── VerifyPayment.php
│   ├── RejectPayment.php
│   ├── StartRental.php
│   ├── ReturnRental.php
│   ├── CancelRental.php
│   └── ExpirePendingRentals.php
├── Enums/                    # PHP Backed Enums
│   ├── Role.php
│   ├── RentalStatus.php
│   ├── VehicleStatus.php
│   ├── PaymentStatus.php
│   ├── PaymentType.php
│   ├── PenaltyType.php
│   └── Transmission.php
├── Exceptions/               # Domain Exceptions
│   ├── ScheduleOverlapException.php (Menangkap SQLSTATE 23P01)
│   ├── InvalidRentalStatusTransitionException.php
│   └── InvalidOperationException.php
├── Filament/                 # Dashboard Admin Resources & Widgets
│   ├── Resources/            # Vehicle, Customer, Rental, Payment, Maintenance, dll.
│   └── Widgets/              # StatsOverview, RevenueChart, TodayDueRentals, dll.
├── Http/Controllers/         # Controller Publik Tipis
├── Http/Requests/            # Form Requests & Validasi
├── Models/                   # Eloquent Models & Relasi Database
└── Policies/                 # Laravel Authorization Policies
database/
├── migrations/               # DDL, btree_gist, Exclusion Constraints, Functions, Triggers, Views
└── seeders/                  # Seeder Database Awal & LargeRentalSeeder (20.000 data)
docs/
├── DEPLOY.md                 # Panduan deployment Suga + Supabase & Memory Profiling
├── DECISIONS.md              # Log keputusan desain & arsitektur teknis
├── THIRD_PARTY.md            # Pernyataan lisensi pihak ketiga untuk berkas HKI
├── erd.md                    # Entity-Relationship Diagram lengkap (Mermaid)
└── demo/                     # 5 Skrip SQL demonstrasi pengujian basis data lanjut
```

---

## 💻 Panduan Instalasi Lokal

### 1. Prasyarat Sistem
- PHP 8.3 atau lebih baru
- PostgreSQL 16 dengan ekstensi `btree_gist` aktif
- Composer 2.x
- Node.js 20+ & NPM

### 2. Langkah Instalasi
```bash
# 1. Clone repositori
git clone https://github.com/username/rendara.git
cd rendara

# 2. Salin environment file
cp .env.example .env

# 3. Install dependensi Composer & NPM
composer install
npm install

# 4. Generate Application Key
php artisan key:generate

# 5. Konfigurasikan koneksi PostgreSQL pada .env
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=rendara
DB_USERNAME=postgres
DB_PASSWORD=secret

# 6. Jalankan migrasi dan seeding data awal
php artisan migrate --seed

# 7. Hubungkan symlink storage publik
php artisan storage:link

# 8. Kompilasi aset frontend
npm run build

# 9. Jalankan server lokal
php artisan serve
```
Akses aplikasi melalui peramban web:
- **Situs Publik**: `http://localhost:8000`
- **Dashboard Admin**: `http://localhost:8000/admin`

---

## 🔑 Akun Demo Bawaan

| Peran (Role) | Email | Password | Hak Akses |
|---|---|---|---|
| **Admin** | `admin@rendara.id` | `password` | Akses penuh seluruh modul, manajemen user staf, hapus data master. |
| **Staff Operasional** | `staff@rendara.id` | `password` | Pengelolaan armada, verifikasi pembayaran, mulai sewa, dan pengembalian unit. |

---

## 🧪 Menjalankan Pengujian (Test Suite)

Pengujian fitur end-to-end dibangun menggunakan **Pest PHP** mencakup integritas database, pengecekan anti-overlap, domain actions, controller flow, policy otorisasi, dan dashboard admin:

```bash
# Menjalankan seluruh test suite (40 tests, 139 assertions)
./vendor/bin/pest

# Menjalankan pengujian spesifik
./vendor/bin/pest tests/Feature/DatabaseIntegrityTest.php
./vendor/bin/pest tests/Feature/ActionsTest.php
./vendor/bin/pest tests/Feature/FilamentDashboardTest.php
./vendor/bin/pest tests/Feature/PublicBookingFlowTest.php

# Memeriksa standardisasi kode PSR-12
./vendor/bin/pint --test
```

---

## 🔬 Menjalankan Skrip Demo Basis Data Lanjut

Tersedia 5 skrip demonstrasi SQL interaktif di direktori `docs/demo/`:

1. **`01_double_booking_overlap.sql`**: Simulasi dua sesi pemesanan paralel pada tanggal bentrok, mendemonstrasikan penolakan kernel PostgreSQL `SQLSTATE 23P01`.
   ```bash
   psql -h 127.0.0.1 -U postgres -d rendara -f docs/demo/01_double_booking_overlap.sql
   ```
2. **`02_isolation_and_locking.sql`**: Demonstrasi penguncian baris (`SELECT ... FOR UPDATE`) dan isolasi `REPEATABLE READ`.
3. **`03_triggers_status_and_penalty.sql`**: Pengujian trigger otomasi status armada dan denda keterlambatan saat `returned_at` melewati batas sewa.
4. **`04_index_performance_benchmark.sql`**: Benchmark perbandingan rencana eksekusi `EXPLAIN ANALYZE` (Index Scan vs Sequential Scan) pada 20.000 rekaman rental.
5. **`05_functions_and_views.sql`**: Pengujian pemanggilan stored function `fn_rental_days`, `fn_calculate_total`, `fn_available_vehicles`, serta kueri view `v_monthly_revenue` dan `v_rental_balance`.

---

## 🐳 Deployment & Efisiensi Memori (< 256 MiB)

Aplikasi telah diuji dan diukur penggunaan memorinya secara riil. Profiling memori mencatat penggunaan puncak hanya **42.5 MiB** (sangat aman di bawah kuota 256 MiB container Suga).

Panduan lengkap konfigurasi Supabase (PostgreSQL & Storage S3 privat), SSL, rate limiting, dan cron job pembersihan tersedia di [docs/DEPLOY.md](docs/DEPLOY.md).

Jalankan lokal via Docker Compose:
```bash
docker compose up -d --build
```

---

## 📜 Lisensi & HKI

Aplikasi ini dilisensikan di bawah [MIT License](LICENSE).
Dokumentasi komponen pihak ketiga untuk keperluan pendaftaran Hak Cipta tersedia pada [docs/THIRD_PARTY.md](docs/THIRD_PARTY.md).
Catatan keputusan desain teknis tercatat lengkap di [docs/DECISIONS.md](docs/DECISIONS.md).
