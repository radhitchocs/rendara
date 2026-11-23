# Rendara - Platform Agregator Rental Kendaraan & Peta Mitra

[![Laravel](https://img.shields.io/badge/Laravel-12.x-FF2D20?style=flat&logo=laravel&logoColor=white)](https://laravel.com)
[![Filament](https://img.shields.io/badge/Filament-3.3.x-FFA500?style=flat)](https://filamentphp.com)
[![PostgreSQL](https://img.shields.io/badge/PostgreSQL-16-336791?style=flat&logo=postgresql&logoColor=white)](https://www.postgresql.org)
[![Leaflet](https://img.shields.io/badge/Leaflet-1.9.4-199900?style=flat&logo=leaflet&logoColor=white)](https://leafletjs.com)
[![Tailwind CSS](https://img.shields.io/badge/Tailwind_CSS-3.4-38B2AC?style=flat&logo=tailwind-css&logoColor=white)](https://tailwindcss.com)
[![Alpine.js](https://img.shields.io/badge/Alpine.js-3.x-8BC0D0?style=flat&logo=alpine.js&logoColor=white)](https://alpinejs.dev)
[![Pest PHP](https://img.shields.io/badge/Pest-v4.x-6574CD?style=flat)](https://pestphp.com)
[![License](https://img.shields.io/badge/License-MIT-blue.svg)](LICENSE)

**Rendara** adalah platform pihak ketiga (marketplace/agregator) rental kendaraan (**mobil** dan **motor**) terpadu yang menghubungkan pelanggan dengan berbagai usaha rental lokal (**Mitra**) di Surabaya dan sekitarnya. 

Aplikasi ini dilengkapi dengan **Peta Mitra Interaktif** berbasis Leaflet + OpenStreetMap (dengan pin teardrop kustom per kategori armada), katalog kendaraan terpadu, reservasi online instan, verifikasi pembayaran transfer manual langsung ke rekening mitra, serta dashboard multi-tenant berbasis **Filament v3** dengan isolasi data ketat antar mitra.

Sistem ini dirancang khusus untuk memenuhi standar pengajuan **Hak Kekayaan Intelektual (HKI)** program komputer serta pemenuhan tugas akademik **Basis Data Lanjut** dengan demonstrasi fitur-fitur PostgreSQL tingkat tinggi (Exclusion Constraints anti-bentrok, Spatial Haversine tanpa PostGIS, Automated Triggers, dan Materialized/Aggregated Views).

---

## 🚀 Fitur Unggulan

### 1. Fitur Basis Data Lanjut (PostgreSQL Advanced Engine)
- **Anti Double-Booking (Exclusion Constraints)**: Pemanfaatan ekstensi `btree_gist` dan constraint `EXCLUDE` pada `daterange(start_date, end_date, '[]')` untuk menolak secara absolut tumpang tindih jadwal mobil, motor, atau sopir di tingkat kernel basis data (`SQLSTATE 23P01`).
- **Geospasial Murni Tanpa PostGIS (Haversine Formula)**:
  - `fn_distance_km(lat1, lng1, lat2, lng2)`: Kalkulasi jarak lengkungan bumi akurat dengan fungsi trigonometri PostgreSQL bawaan.
  - `fn_partners_nearby(p_lat, p_lng, p_radius_km)`: Pencarian mitra rental terdekat berdasarkan radius koordinat pengguna (< 0.5 ms via B-Tree index).
  - `fn_partners_with_availability(p_start, p_end, p_type)`: Filter mitra pada peta yang memiliki unit tersedia pada tanggal pemakaian.
- **Stored Functions PL/pgSQL**:
  - `fn_rental_days(p_start, p_end)`: Perhitungan durasi hari sewa inklusif.
  - `fn_calculate_total(vehicle_id, driver_id, start, end)`: Perhitungan biaya sewa terpusat.
  - `fn_available_vehicles(p_start, p_end, p_type, p_partner_id)`: Filter performan kendaraan yang bebas servis dan tidak bentrok jadwal dengan filter opsional tipe kendaraan dan mitra.
- **Automated Database Triggers**:
  - `trg_rentals_sync_vehicle_status`: Sinkronisasi status kendaraan (`available` <-> `rented`).
  - `trg_rentals_late_penalty`: Deteksi dan kalkulasi denda keterlambatan otomatis (150% tarif harian) ketika pengembalian unit melewati tanggal sewa (`returned_at::date > end_date`).
  - `trg_maintenances_sync_vehicle_status`: Penguncian status kendaraan ke `maintenance` saat servis masuk.
  - `trg_rentals_validate_partner_and_driver`: Validasi konsistensi bahwa sopir harus milik mitra yang sama dengan kendaraan dan opsi sopir dilarang untuk motor.
- **Analytical & Map Views**:
  - `v_partner_map`: Agregasi data mitra aktif, koordinat lokasi, jumlah armada mobil & motor siap pakai, serta harga mulai dari (*starting price*).
  - `v_monthly_revenue`: Analisis tren pendapatan bulanan dari pembayaran terverifikasi.
  - `v_rental_balance`: Neraca keuangan real-time per transaksi (biaya sewa + denda - terbayar = sisa tagihan).

### 2. Peta Mitra Interaktif & Situs Publik
- **Peta Mitra Interaktif (`/peta`)**:
  - Peta Leaflet interaktif dengan tile OpenStreetMap CartoDB Positron.
  - Pin kustom SVG berbentuk teardrop (kuning/amber untuk Mobil, toska/teal untuk Motor, indigo untuk Keduanya).
  - Fitur pencarian nama mitra/lokasi, chip filter tipe kendaraan, pemilih tanggal ketersediaan, serta tombol deteksi lokasi pengguna (Geolocation GPS).
  - Panel samping (drawer/sidebar) responsif dengan kartu mitra, jam buka-tutup, jumlah unit, dan tombol rute Google Maps.
  - Endpoint data GeoJSON/JSON performan tinggi di `/peta/data`.
- **Profil Mitra (`/mitra/{slug}`)**: Halaman etalase khusus tiap mitra rental berisi informasi kontak, alamat, jam operasional mingguan, rekening pembayaran, dan katalog armada mobil & motor milik mitra tersebut.
- **Landing Page Terpadu (`/`)**: Hero pencarian tanggal & kategori, CTA jelajah peta, armada unggulan, mitra terpopuler, alur sewa 4 langkah, FAQ interaktif, dan CTA "Gabung Jadi Mitra" via WhatsApp.
- **Katalog Armada (`/armada`)**: Filter berdasarkan rentang tanggal pemakaian (memanggil `fn_available_vehicles`), filter mitra rental, tipe kendaraan (mobil/motor), kategori, transmisi, dan pengurutan harga.
- **Detail Kendaraan (`/armada/{vehicle}`)**: Spesifikasi lengkap (transmisi, kursi, bahan bakar, tahun), kartu profil mitra penyedia, dan ketentuan sewa.
- **Formulir Booking Online (`/booking`)**: Kalkulator biaya real-time (Alpine.js), proteksi sopir hanya untuk mobil, validasi SIM A untuk mobil lepas kunci (SIM opsional untuk motor), dan honeypot spam protection.
- **Instruksi Pembayaran (`/booking/{code}/pembayaran`)**: Rekening bank resmi milik Mitra penyedia kendaraan, countdown batas waktu 24 jam, dan form upload bukti transfer (JPG/PNG maks 2 MB).
- **Lacak Status Pemesanan (`/cek-booking`)**: Pelacakan status real-time dengan verifikasi ganda (Kode Booking + No WhatsApp/HP), stepper proses, detail mitra, riwayat pembayaran, dan rincian denda.

### 3. Dashboard Admin & Multi-Tenant Mitra (Filament v3)
- **Peran & Otorisasi Multi-Tenant**:
  - `admin`: Akses global seluruh mitra, kelola user & staff, manajemen data mitra (`PartnerResource`), konfigurasi sistem.
  - `staff`: Akses operasional global lintas mitra (monitoring armada & verifikasi darurat) tanpa akses kelola user/mitra.
  - `partner`: Akses terisolasi ketat (**multi-tenant**) hanya pada data mitranya sendiri (kendaraan, sopir, rental, pembayaran, perawatan, dan pelanggan yang pernah menyewa di mitranya). Diterapkan di level Eloquent Query Scope dan Laravel Policy.
- **Manajemen Mitra (`PartnerResource`)**: Pendaftaran mitra baru, penentuan koordinat latitude/longitude, jam operasional mingguan, nomor WhatsApp, dan rekening bank.
- **Manajemen Armada & Perawatan**: Pelacakan status unit, upload foto, jadwal servis dan biaya perawatan.
- **Manajemen Rental & Verifikasi Pembayaran**: Aksi cepat *Mulai Sewa* (odometer awal), *Kembalikan Unit* (odometer akhir, otomatis denda jika telat), dan tab verifikasi bukti transfer dengan preview signed URL privat.
- **Widget Statistik Berbasis Peran**: Ringkasan armada, grafik pendapatan 6 bulan, dan antrean verifikasi pembayaran yang otomatis tersaring sesuai kepemilikan mitra staff yang sedang login.

---

## 🛠️ Stack Teknologi

- **Backend**: Laravel 12.x, PHP 8.3+, Filament Admin Panel v3.3
- **Frontend**: Blade Templating, Tailwind CSS v3.4, Alpine.js v3, Leaflet v1.9.4, Vite
- **Database**: PostgreSQL 16 (ekstensi `btree_gist`, PL/pgSQL stored procedures, triggers, views, Haversine spatial math)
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
│   ├── Role.php              # admin, staff, partner
│   ├── VehicleType.php       # car, motorcycle
│   ├── RentalStatus.php
│   ├── VehicleStatus.php
│   ├── PaymentStatus.php
│   └── Transmission.php
├── Filament/                 # Dashboard Admin & Partner Portal
│   ├── Resources/            # Partner, Vehicle, Customer, Rental, Payment, Maintenance, dll.
│   └── Widgets/              # StatsOverview, RevenueChart, TodayDueRentals, PendingPayments
├── Http/Controllers/         # Controller Publik Tipis
│   ├── MapController.php     # /peta & /peta/data
│   ├── PartnerProfileController.php # /mitra/{slug}
│   ├── LandingController.php
│   ├── VehicleCatalogController.php
│   ├── BookingController.php
│   └── CheckBookingController.php
├── Models/                   # Partner, Vehicle, Driver, Customer, Rental, Payment, dll.
└── Policies/                 # Multi-Tenant & RBAC Policies (Partner, Vehicle, Rental, Payment, dll.)
database/
├── migrations/               # DDL, btree_gist, Exclusion Constraints, Spatial Functions, Triggers, Views
└── seeders/                  # Seeder Database (9 Mitra Surabaya, 30 Armada Mobil & Motor)
docs/
├── CHANGES.md                # Dokumentasi pivot arsitektur dari single-rental ke multi-mitra
├── DEPLOY.md                 # Panduan deployment Suga + Supabase & Memory Profiling (< 256 MiB)
├── DECISIONS.md              # Log keputusan desain & arsitektur teknis
├── THIRD_PARTY.md            # Pernyataan lisensi pihak ketiga untuk berkas HKI
├── erd.md                    # Entity-Relationship Diagram lengkap (Mermaid)
└── demo/                     # 6 Skrip SQL demonstrasi pengujian basis data lanjut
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

# 6. Jalankan migrasi dan seeding data awal (9 Mitra Surabaya & 30 Kendaraan)
php artisan migrate:fresh --seed

# 7. Hubungkan symlink storage publik
php artisan storage:link

# 8. Kompilasi aset frontend (Tailwind CSS, Alpine.js, Leaflet)
npm run build

# 9. Jalankan server lokal
php artisan serve
```

Akses aplikasi melalui peramban web:
- **Situs Publik**: `http://localhost:8000`
- **Peta Mitra Interaktif**: `http://localhost:8000/peta`
- **Dashboard Admin & Partner**: `http://localhost:8000/admin`

---

## 🔑 Akun Demo Bawaan

| Peran (Role) | Mitra / Entitas | Email | Password | Hak Akses |
|---|---|---|---|---|
| **Admin Platform** | Rendara Central | `admin@rendara.id` | `password` | Akses penuh seluruh platform, kelola mitra, staff, user, dan master data. |
| **Staff Platform** | Rendara Central | `staff@rendara.id` | `password` | Monitoring armada lintas mitra dan verifikasi pembayaran darurat. |
| **Staff Mitra 1** | Surabaya Auto Trans | `partner1@rendara.id` | `password` | Terisolasi: hanya kelola armada mobil, rental, dan pembayaran mitra 1. |
| **Staff Mitra 2** | Rungkut Motor Rent | `partner2@rendara.id` | `password` | Terisolasi: hanya kelola armada motor, rental, dan pembayaran mitra 2. |

---

## 🧪 Menjalankan Pengujian (Test Suite)

Pengujian fitur dibangun menyeluruh menggunakan **Pest PHP** mencakup integritas database PostgreSQL, isolasi multi-tenant antar mitra, domain actions, controller flow, peta interaktif, policy otorisasi, dan dashboard Filament:

```bash
# Menjalankan seluruh test suite (65 tests, 268 assertions)
./vendor/bin/pest

# Menjalankan pengujian isolasi multi-tenant antar mitra
./vendor/bin/pest tests/Feature/PartnerIsolationTest.php

# Menjalankan pengujian peta interaktif dan alur publik mitra
./vendor/bin/pest tests/Feature/PublicMapAndPartnerFlowTest.php

# Menjalankan pengujian integritas database & constraints
./vendor/bin/pest tests/Feature/DatabaseIntegrityTest.php

# Memeriksa standardisasi kode PSR-12
./vendor/bin/pint --test
```

---

## 🔬 Menjalankan Skrip Demo Basis Data Lanjut

Tersedia 6 skrip demonstrasi SQL interaktif di direktori `docs/demo/`:

1. **`01_double_booking_overlap.sql`**: Simulasi dua sesi pemesanan paralel pada tanggal bentrok, mendemonstrasikan penolakan kernel PostgreSQL `SQLSTATE 23P01`.
   ```bash
   psql -h 127.0.0.1 -U postgres -d rendara -f docs/demo/01_double_booking_overlap.sql
   ```
2. **`02_isolation_and_locking.sql`**: Demonstrasi penguncian baris (`SELECT ... FOR UPDATE`) dan isolasi `REPEATABLE READ`.
3. **`03_triggers_status_and_penalty.sql`**: Pengujian trigger otomasi status armada dan denda keterlambatan saat `returned_at` melewati batas sewa.
4. **`04_index_performance_benchmark.sql`**: Benchmark perbandingan rencana eksekusi `EXPLAIN ANALYZE` (Index Scan vs Sequential Scan) pada 20.000 rekaman rental.
5. **`05_functions_and_views.sql`**: Pengujian pemanggilan stored function `fn_rental_days`, `fn_calculate_total`, `fn_available_vehicles`, serta kueri view `v_monthly_revenue` dan `v_rental_balance`.
6. **`06_spatial_and_nearby_benchmark.sql`**: Demonstrasi kalkulasi jarak Haversine murni (`fn_distance_km`), pencarian radius terdekat (`fn_partners_nearby`), dan query agregasi peta (`v_partner_map`) dengan benchmark `EXPLAIN ANALYZE` (< 0.5 ms).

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
Rangkuman pivot arsitektur tersedia pada [docs/CHANGES.md](docs/CHANGES.md).  
Catatan keputusan desain teknis tercatat lengkap di [docs/DECISIONS.md](docs/DECISIONS.md).
