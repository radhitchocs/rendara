# Rendara — Platform Agregator Rental Mobil & Motor dengan Peta Mitra

[![Laravel](https://img.shields.io/badge/Laravel-12.x-FF2D20?style=flat&logo=laravel&logoColor=white)](https://laravel.com)
[![Filament](https://img.shields.io/badge/Filament-3.3-FFA500?style=flat)](https://filamentphp.com)
[![PostgreSQL](https://img.shields.io/badge/PostgreSQL-16-336791?style=flat&logo=postgresql&logoColor=white)](https://www.postgresql.org)
[![OpenLayers](https://img.shields.io/badge/OpenLayers-10.7-1F6B75?style=flat&logo=openlayers&logoColor=white)](https://openlayers.org)
[![Tailwind CSS](https://img.shields.io/badge/Tailwind_CSS-4.x-38B2AC?style=flat&logo=tailwind-css&logoColor=white)](https://tailwindcss.com)
[![Alpine.js](https://img.shields.io/badge/Alpine.js-3.x-8BC0D0?style=flat&logo=alpine.js&logoColor=white)](https://alpinejs.dev)
[![Pest](https://img.shields.io/badge/Pest-4.x-6574CD?style=flat)](https://pestphp.com)

**Rendara** adalah platform pihak ketiga (marketplace/agregator) rental kendaraan **mobil** dan **motor** yang menghubungkan pelanggan dengan usaha rental lokal (**Mitra**) di Surabaya dan sekitarnya. Pelanggan mencari mitra lewat **peta interaktif**, memilih armada, memesan online, lalu mentransfer langsung ke rekening mitra. Mitra mengelola armada dan pesanannya sendiri lewat dashboard **Filament** yang terisolasi antar mitra.

Proyek ini disusun untuk tugas **Basis Data Lanjut** — logika kritis (anti bentrok jadwal, sinkron status, denda, perhitungan biaya, pencarian terdekat) ditegakkan langsung oleh **PostgreSQL** — sekaligus sebagai berkas pendaftaran **HKI** program komputer.

---

## Daftar Isi

1. [Fitur Basis Data Lanjut](#1-fitur-basis-data-lanjut-postgresql)
2. [Situs Publik & Peta Mitra](#2-situs-publik--peta-mitra)
3. [Dashboard Admin & Multi-Mitra](#3-dashboard-admin--multi-mitra-filament)
4. [Stack Teknologi](#4-stack-teknologi)
5. [Struktur Kode](#5-struktur-kode)
6. [Instalasi Lokal](#6-instalasi-lokal)
7. [Akun Demo](#7-akun-demo)
8. [Pengujian](#8-pengujian)
9. [Skrip Demo Basis Data Lanjut](#9-skrip-demo-basis-data-lanjut)
10. [Deployment & Memori](#10-deployment--memori)
11. [Dokumentasi & HKI](#11-dokumentasi--hki)

---

## 1. Fitur Basis Data Lanjut (PostgreSQL)

Seluruh fitur di bawah ditulis sebagai migration SQL mentah di `database/migrations/`.

**Constraint**
- **Anti double booking** — ekstensi `btree_gist` + exclusion constraint pada `daterange(start_date, end_date, '[]')`:
  - `rentals_no_vehicle_overlap`: satu kendaraan tidak bisa dipesan pada tanggal yang beririsan.
  - `rentals_no_driver_overlap`: satu sopir tidak bisa bertugas ganda.
  - Hanya berlaku untuk status aktif (`pending_payment`, `awaiting_verification`, `confirmed`, `active`). Pelanggaran menghasilkan `SQLSTATE 23P01`, ditangkap Laravel (`CreateBooking`) dan diubah menjadi pesan ramah.
- CHECK constraint untuk enum (status, tipe, transmisi, peran) dan aturan data (`end_date >= start_date`, rentang latitude/longitude mitra, user `partner` wajib punya `partner_id`).

**Function (PL/pgSQL)**

| Function | Kegunaan |
|---|---|
| `fn_rental_days(start, end)` | Durasi sewa inklusif (`end - start + 1`). |
| `fn_calculate_total(vehicle_id, driver_id, start, end)` | Total biaya = hari × (tarif kendaraan + fee sopir). |
| `fn_available_vehicles(start, end, type, partner_id)` | Kendaraan bebas servis dan tanpa jadwal bentrok (filter tipe & mitra opsional). |
| `fn_distance_km(lat1, lng1, lat2, lng2)` | Jarak Haversine murni — **tanpa PostGIS**. |
| `fn_partners_nearby(lat, lng, radius_km)` | Mitra terdekat dalam radius, diurutkan jarak. |
| `fn_partners_with_availability(start, end, type)` | Mitra yang punya unit tersedia pada tanggal tertentu. |

**Trigger**

| Trigger | Aksi |
|---|---|
| `trg_rentals_sync_vehicle_status` | Status kendaraan `available` ⇄ `rented` mengikuti status rental. |
| `trg_rentals_late_penalty` | Denda keterlambatan otomatis (hari telat × tarif × 1,5) saat `returned_at` melewati `end_date`, tanpa duplikat. |
| `trg_maintenances_sync_vehicle_status` | Kendaraan dikunci `maintenance` selama servis berjalan. |
| `trg_rentals_validate_partner_and_type` | Sopir wajib milik mitra yang sama dengan kendaraan; motor dilarang memakai sopir. |

**View**

| View | Isi |
|---|---|
| `v_monthly_revenue` | Pendapatan bulanan dari pembayaran `verified`. |
| `v_rental_balance` | Per rental: total + denda, terbayar, sisa tagihan. |
| `v_partner_map` | Mitra aktif, koordinat, jumlah armada mobil/motor siap pakai, harga mulai. |

**Konkurensi** — pembuatan booking dibungkus `DB::transaction`; keputusan akhir ketersediaan selalu oleh constraint database, bukan pengecekan PHP.

---

## 2. Situs Publik & Peta Mitra

Tampilan publik mengikuti sistem visual proyek acuan `wia-umkm` (spesifikasi di [`docs/fidelity/SPEC.md`](docs/fidelity/SPEC.md)): netral hitam-putih, Montserrat, kapsul membulat, ilustrasi peta.

- **Splash pembuka** — animasi logo, wordmark, dan rute yang "mendarat" ke hero (sekali per sesi, hanya di `/` dan `/peta`, dilewati bila pengguna memilih *kurangi gerakan*).
- **Landing (`/`)** — hero "cari. jelajahi. temukan.", jenis armada, cara kerja 3 langkah, peta mitra tertanam, daftar mitra pilihan dengan harga mulai, FAQ, ajakan gabung mitra via WhatsApp admin.
- **Peta Mitra (`/peta`)**
  - OpenLayers 10.7 dengan tile **Thunderforest Atlas** (fallback OpenStreetMap bila kunci tidak diisi), atribusi sesuai syarat provider.
  - Pin tetes per tipe (Mobil oranye, Motor biru, Mobil & Motor ungu) dengan animasi goyang saat dipilih; kamera terbang ke pin dengan memperhitungkan area panel.
  - Pencarian langsung, chip filter (Semua, Mobil, Motor, per kategori), filter **tanggal ketersediaan**, tombol **rental terdekat** (geolokasi → `fn_partners_nearby`).
  - Panel daftar dengan detail (foto, deskripsi, alamat + arah, jam buka per hari, WhatsApp, Instagram, tombol *Lihat Armada*) dan popup di atas pin.
  - **Mobile-first**: bottom sheet 3 posisi yang bisa diseret, mode layar penuh otomatis di landing, tombol Kembali/Esc keluar layar penuh.
  - Data dari `GET /peta/data` (JSON, rate limit 60/menit).
- **Profil Mitra (`/mitra/{slug}`)** — foto, status buka, jam operasional per hari, kontak, rekening pembayaran mitra, katalog armada dengan filter tipe.
- **Katalog Armada (`/armada`)** — filter tipe, mitra (bisa dicari), kategori (dikelompokkan Mobil/Motor), rentang tanggal (`fn_available_vehicles`), dan urutan; filter langsung diterapkan.
- **Booking (`/booking`)** — pilih kendaraan lewat dropdown pencarian (dikelompokkan per mitra, ada badge & harga), preset durasi, sopir hanya milik mitra kendaraan, kalkulasi biaya langsung, SIM A wajib hanya untuk mobil lepas kunci, honeypot anti-spam.
- **Pembayaran (`/booking/{code}/pembayaran`)** — rekening mitra penyedia, batas waktu 24 jam, unggah bukti transfer drag & drop dengan pratinjau (JPG/PNG ≤ 2 MB).
- **Cek Booking (`/cek-booking`)** — verifikasi kode booking + nomor HP, stepper status, riwayat pembayaran, dan denda.

**Komponen UI yang bisa dipakai ulang**: `<x-ui.select>` (dropdown & dropdown pencarian: keyboard penuh, ARIA, grup, bottom sheet di HP), `<x-ui.file-drop>`, `<x-ui.submit>` (status memuat, anti klik ganda), `<x-lucide>` (ikon), dan komponen peta `x-map.*`. Semua halaman publik diaudit responsif pada 320–1440 px.

---

## 3. Dashboard Admin & Multi-Mitra (Filament)

| Peran | Akses |
|---|---|
| `admin` | Seluruh platform: mitra (`PartnerResource`), user, master data, semua transaksi. |
| `staff` | Operasional lintas mitra (monitoring armada, verifikasi pembayaran) tanpa kelola user/mitra. |
| `partner` | Hanya data mitranya sendiri: kendaraan, sopir, rental, pembayaran, perawatan, pelanggan yang pernah menyewa di mitranya. Ditegakkan lewat query scope Filament + Laravel Policy. |

- Resource: Partner, Vehicle, VehicleCategory, Driver, Customer, Rental, Payment, Maintenance, User.
- Aksi rental: *Mulai Sewa* (odometer awal), *Kembalikan* (odometer akhir, denda otomatis), *Batalkan*; aksi pembayaran: *Verifikasi* / *Tolak* dengan pratinjau bukti via signed URL privat. Semua aksi memanggil class di `app/Actions`.
- Widget: ringkasan armada, grafik pendapatan, rental jatuh tempo hari ini, antrean verifikasi pembayaran — otomatis tersaring sesuai mitra pengguna.
- **Laporan** (menu *Laporan*): Pendapatan, Transaksi Sewa, Piutang, Utilisasi Armada, Denda & Perawatan, Kinerja Mitra.
  - Filter periode (maks. 366 hari) & mitra; akun mitra selalu terkunci ke datanya sendiri di level query (`fn_report_*(…, p_partner_id)`).
  - Pratinjau **PDF** (dibuat di browser dengan jsPDF) dan pratinjau **Excel** bergaya lembar kerja; unduh PDF atau .xlsx (OpenSpout). Keempatnya memakai hasil `Report::build()` yang sama.

---

## 4. Stack Teknologi

| Lapisan | Teknologi |
|---|---|
| Backend | Laravel 12, PHP 8.3+, Filament 3.3 |
| Database | PostgreSQL 16 (`btree_gist`, PL/pgSQL, trigger, view) |
| Frontend | Blade, Tailwind CSS 4, Alpine.js 3, Vite 8 |
| Peta | OpenLayers 10.7 (di-*lazy-load*), Thunderforest Atlas / OpenStreetMap |
| Tipografi & ikon | Montserrat Variable (self-hosted via Fontsource), Lucide |
| Penyimpanan berkas | Disk `public` (lokal), Supabase Storage / S3 (produksi, bucket privat) |
| Kualitas | Pest 4, PHPUnit 12, Laravel Pint |
| Kontainer | Docker multi-stage, Nginx, PHP-FPM |

---

## 5. Struktur Kode

```
app/
├── Actions/            # Use case bisnis (dipanggil controller & Filament)
│                       # CreateBooking, SubmitPaymentProof, VerifyPayment, RejectPayment,
│                       # StartRental, ReturnRental, CancelRental, ExpirePendingRentals
├── Enums/              # RentalStatus, VehicleStatus, VehicleType, PaymentStatus, PaymentType,
│                       # PenaltyType, Role, Transmission
├── Filament/           # Resources & Widgets dashboard
├── Http/Controllers/   # LandingController, MapController, PartnerProfileController,
│                       # VehicleController, BookingController, BookingStatusController
├── Models/
└── Policies/           # Otorisasi per peran & isolasi mitra
config/rendara.php      # Konfigurasi bisnis & peta (dibaca dari .env)
database/
├── migrations/         # Tabel + SQL mentah: exclusion constraint, function, trigger, view
└── seeders/            # DatabaseSeeder (9 mitra Surabaya, 32 armada, 8 sopir)
                        # LargeRentalSeeder (20.000 rental untuk benchmark index)
resources/
├── css/app.css         # Token desain (satu sumber warna/radius/font) + animasi
├── js/
│   ├── map/            # map-section.js (Alpine), map-engine.js (OpenLayers), map-utils.js
│   ├── ui/select.js    # Dropdown & dropdown pencarian
│   ├── splash.js       # Splash pembuka
│   └── reveal.js       # Animasi muncul saat di-scroll
├── images/pins/        # Pin peta SVG
└── views/
    ├── components/     # map/*, landing/*, site/*, ui/*, lucide, vehicle-card, status-badge
    ├── landing/, map/, partner/, vehicles/, booking/
    └── vendor/pagination/
docs/                   # PRD, ERD + kamus data, keputusan desain, deploy, lisensi pihak ketiga, demo SQL
scripts/                # measure_memory.php, fidelity/ (generator ikon & pin), erd/ (gambar ERD)
tests/Feature/          # Pest
```

---

## 6. Instalasi Lokal

**Prasyarat**: PHP 8.3+, Composer 2, Node.js 20+, PostgreSQL 16 (ekstensi `btree_gist` tersedia).

```bash
git clone <url-repositori> rendara && cd rendara
cp .env.example .env
composer install
npm install
php artisan key:generate
```

Atur koneksi database di `.env`:

```dotenv
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=rendara
DB_USERNAME=postgres
DB_PASSWORD=secret

# Opsional: tile peta Thunderforest Atlas (kosongkan untuk OpenStreetMap)
THUNDERFOREST_API_KEY=
```

Lalu:

```bash
php artisan migrate:fresh --seed   # skema + data demo
php artisan storage:link
npm run build                      # atau: npm run dev
php artisan serve
```

| Halaman | URL |
|---|---|
| Situs publik | http://localhost:8000 |
| Peta mitra | http://localhost:8000/peta |
| Dashboard | http://localhost:8000/admin |

> Kunci Thunderforest gratis untuk *Hobby Project* di [manage.thunderforest.com](https://manage.thunderforest.com). Kunci hanya dibaca saat runtime dari `.env`, tidak ikut ter-*build* ke aset.

---

## 7. Akun Demo

Semua kata sandi: `password`.

| Peran | Email | Cakupan |
|---|---|---|
| Admin | `admin@rendara.id` | Seluruh platform. |
| Staff | `staff@rendara.id` | Operasional lintas mitra. |
| Mitra 1 | `partner1@rendara.id` | Surabaya Auto Trans saja. |
| Mitra 2 | `partner2@rendara.id` | Rungkut Motor Rent saja. |

---

## 8. Pengujian

```bash
php artisan test                 # 75 test, 302 assertion
php artisan test --filter=DatabaseIntegrity   # constraint, function, trigger, view
php artisan test --filter=PartnerIsolation    # isolasi data antar mitra
php artisan test --filter=Actions             # booking, bentrok, transisi status, denda, kedaluwarsa
vendor/bin/pint --test           # gaya kode
```

Database test memakai `rendara_test` (lihat `phpunit.xml`).

---

## 9. Skrip Demo Basis Data Lanjut

Tujuh skrip di `docs/demo/`, jalankan dengan:

```bash
psql -d rendara -f docs/demo/<nama-skrip>.sql
```

| Skrip | Demonstrasi |
|---|---|
| `01_double_booking_overlap.sql` | Dua pemesanan beririsan untuk kendaraan yang sama; yang kedua ditolak `23P01`. |
| `02_isolation_and_locking.sql` | `SELECT … FOR UPDATE` dan perbandingan isolation level. |
| `03_triggers_status_and_penalty.sql` | Sebelum/sesudah: sinkron status kendaraan & denda keterlambatan otomatis. |
| `04_index_performance_benchmark.sql` | `EXPLAIN ANALYZE` kueri ketersediaan tanpa vs dengan index komposit. |
| `05_functions_and_views.sql` | Pemanggilan `fn_*` dan kueri `v_monthly_revenue`, `v_rental_balance`. |
| `06_spatial_and_nearby_benchmark.sql` | Jarak Haversine, `fn_partners_nearby`, `v_partner_map`. |
| `07_reports.sql` | Enam function laporan `fn_report_*`: window function, irisan `daterange`, `GROUPING SETS`, `EXPLAIN ANALYZE`. |

Untuk skrip 04, isi dulu 20.000 rental agar perbandingan index bermakna:

```bash
php artisan db:seed --class=LargeRentalSeeder
```

---

## 10. Deployment & Memori

**Gratis tanpa kartu kredit: Vercel + Supabase** — panduan langkah demi langkah di [`docs/DEPLOY-VERCEL.md`](docs/DEPLOY-VERCEL.md) (runtime `vercel-php` PHP 8.4 region Singapura, Supabase Postgres + Storage, Vercel Cron).

Alternatif berbasis container (server biasa):

- Image Docker multi-stage (aset + `composer --no-dev`), Nginx + PHP-FPM (`pm.max_children = 5`), OPcache, tanpa Redis dan tanpa queue worker; migrasi hanya bila `RUN_MIGRATIONS=true`.
- Target batas RAM 256 MiB. Puncak memori **per proses PHP** yang terukur dengan `scripts/measure_memory.php` adalah 42,5 MiB (lihat [`docs/DEPLOY.md`](docs/DEPLOY.md)). Pengukuran total container dengan `docker stats` di bawah beban belum didokumentasikan.
- Kedaluwarsa booking yang belum dibayar: `php artisan rentals:expire-pending` atau endpoint cron bertoken `/cron/expire-pending`.

```bash
docker compose up -d --build
```

Panduan Supabase (PostgreSQL pooler, Storage S3 privat), HTTPS, dan cron ada di [`docs/DEPLOY.md`](docs/DEPLOY.md).

---

## 11. Dokumentasi & HKI

| Dokumen | Isi |
|---|---|
| [`docs/PRD.md`](docs/PRD.md) | Kebutuhan produk. |
| [`docs/erd.md`](docs/erd.md) | ERD (Mermaid) + skema relasi; gambar bahasa Indonesia [`docs/erd-id.png`](docs/erd-id.png) dan nama asli database [`docs/erd.png`](docs/erd.png) (+ versi `.svg`). |
| [`docs/kamus-data.md`](docs/kamus-data.md) | Kamus data: daftar tabel, kolom, constraint, index, function, trigger, view. |
| [`docs/DECISIONS.md`](docs/DECISIONS.md) | Log keputusan desain & teknis (DEC-001 s.d. DEC-030). |
| [`docs/CHANGES.md`](docs/CHANGES.md) | Pivot dari rental tunggal ke multi-mitra. |
| [`docs/fidelity/SPEC.md`](docs/fidelity/SPEC.md) | Spesifikasi visual acuan peta & landing. |
| [`docs/DEPLOY-VERCEL.md`](docs/DEPLOY-VERCEL.md) | Deploy gratis ke Vercel + Supabase. |
| [`docs/DEPLOY.md`](docs/DEPLOY.md) | Deploy container (Docker) & memori. |
| [`docs/THIRD_PARTY.md`](docs/THIRD_PARTY.md) | Daftar pustaka pihak ketiga beserta lisensinya. |
