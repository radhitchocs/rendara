# Panduan Deployment Rendara (Suga + Supabase)

Dokumen ini menjelaskan langkah-langkah deployment sistem rental kendaraan **Rendara** ke lingkungan produksi menggunakan platform **Suga** (sebagai container runtime web server) dan **Supabase** (sebagai basis data terkelola PostgreSQL serta penyimpanan bukti transfer privat berbasis S3 API).

---

## 1. Arsitektur Produksi

```
                        +----------------------------+
                        |      Pengunjung / Admin    |
                        +--------------+-------------+
                                       | HTTPS (Port 443)
                                       v
                        +----------------------------+
                        |         Suga PaaS          |
                        | (Docker Container Runtime) |
                        |  - Nginx Reverse Proxy     |
                        |  - PHP 8.3 FPM (Alpine)    |
                        |  - Non-root User (rendara) |
                        |  - RAM Limit: 256 MiB      |
                        +-------+------------+-------+
                                |            |
         Direct SSL Connection  |            | S3 API (Signed URLs)
               (Port 5432)      |            | (Bucket: rendara-proofs)
                                v            v
                +----------------------------+-----------------------+
                |                       Supabase                     |
                |  - PostgreSQL 16 (btree_gist, triggers, views)     |
                |  - Supabase Storage (Private S3 Bucket)            |
                +----------------------------------------------------+
```

---

## 2. Pengukuran & Optimalisasi RAM (< 256 MiB)

Rendara dirancang sangat efisien untuk berjalan stabil di bawah batas memori **256 MiB**.

### Hasil Pengukuran Nyata (Memory Benchmark)
Hasil pengujian profiling runtime memori menggunakan skrip `scripts/measure_memory.php`:

| Skenario Pengujian | Penggunaan RAM (MiB) | Persentase dari 256 MiB |
|---|---|---|
| **Baseline Booting Laravel** | 32.00 MiB | 12.5% |
| **Kunjungan Landing Page (`/`)** | 38.50 MiB | 15.0% |
| **Pencarian Katalog Armada (`/armada`)** | 38.50 MiB | 15.0% |
| **Portal Dashboard Admin Filament (`/admin`)** | 42.50 MiB | 16.6% |
| **Peak Memory Tertinggi** | **42.50 MiB** | **16.6%** |

### Strategi Efisiensi Memori
1. **PHP-FPM Process Manager**: Dikonfigurasi dengan `pm = dynamic`, `pm.max_children = 5`, `pm.start_servers = 2`, `pm.min_spare_servers = 1`, `pm.max_spare_servers = 3`.
2. **OPcache Pre-compilation**: Mengalokasikan 64 MiB untuk OPcache bytecode tanpa revalidasi timestamp (`validate_timestamps = 0`) di produksi.
3. **Driver Tanpa Redis**: Sesi dan cache menggunakan tabel database PostgreSQL, `QUEUE_CONNECTION=sync`, menghindari overhead daemon tambahan.

---

## 3. Konfigurasi Supabase (PostgreSQL & Storage)

### 3.1 Basis Data PostgreSQL
1. Buat project baru di [Supabase Dashboard](https://database.new).
2. Catat kredensial basis data dari menu **Project Settings -> Database**:
   - **Host**: `db.<PROJECT-REF>.supabase.co`
   - **Port**: `5432` *(Gunakan direct connection untuk migrasi awal karena PostgreSQL exclusion constraint dan gist index memerlukan akses DDL langsung)*
   - **Database**: `postgres`
   - **User**: `postgres`
   - **Password**: `[PASSWORD_DATABASE_ANDA]`
3. Ekstensi `btree_gist`:
   Migrasi Rendara otomatis mengeksekusi `CREATE EXTENSION IF NOT EXISTS btree_gist;`. Supabase mendukung ekstensi ini secara langsung.

### 3.2 Supabase Storage (Bukti Transfer Privat)
1. Buka menu **Storage** di Supabase Dashboard.
2. Buat bucket baru dengan nama: `rendara-proofs`.
3. **PENTING**: Centang opsi **Private Bucket** (Public: `OFF`). Struk pembayaran pelanggan berisi informasi finansial sensitif dan hanya boleh diakses melalui temporary signed URL dari controller admin Rendara.
4. Masuk ke **Project Settings -> Storage -> S3 Access Keys**:
   - Klik **Generate new secret key**.
   - Catat `Access Key ID` dan `Secret Access Key`.
   - Endpoint S3 Supabase: `https://<PROJECT-REF>.supabase.co/storage/v1/s3`
   - Region: Sesuaikan dengan region project Supabase Anda (misal: `ap-southeast-1` atau `us-east-1`).

---

## 4. Konfigurasi Lingkungan Produksi (.env)

Buat environment variables berikut di dashboard Suga:

```env
APP_NAME="Rendara"
APP_ENV=production
APP_KEY=base64:YOUR_GENERATED_APP_KEY
APP_DEBUG=false
APP_URL=https://rendara.suga.app

LOG_CHANNEL=stderr
LOG_LEVEL=warning

# Database PostgreSQL Supabase (Direct Connection)
DB_CONNECTION=pgsql
DB_HOST=db.YOUR_PROJECT_REF.supabase.co
DB_PORT=5432
DB_DATABASE=postgres
DB_USERNAME=postgres
DB_PASSWORD=YOUR_STRONG_PASSWORD
DB_SSLMODE=require

# Sesi & Cache (Menggunakan Database)
SESSION_DRIVER=database
CACHE_STORE=database
QUEUE_CONNECTION=sync

# Storage Bukti Transfer (Supabase S3 API)
FILESYSTEM_DISK=s3
AWS_ACCESS_KEY_ID=YOUR_SUPABASE_S3_ACCESS_KEY
AWS_SECRET_ACCESS_KEY=YOUR_SUPABASE_S3_SECRET_KEY
AWS_DEFAULT_REGION=ap-southeast-1
AWS_BUCKET=rendara-proofs
AWS_ENDPOINT=https://YOUR_PROJECT_REF.supabase.co/storage/v1/s3
AWS_USE_PATH_STYLE_ENDPOINT=true

# Rekening Resmi Transfer Bank
RENDARA_BANK_NAME="Bank Central Asia (BCA)"
RENDARA_BANK_ACCOUNT="8830192831"
RENDARA_BANK_HOLDER="PT Rendara Transportasi Indonesia"

# Kontak Resmi Rendara
RENDARA_CONTACT_PHONE="0812-9876-5432"
RENDARA_CONTACT_EMAIL="halo@rendara.id"
RENDARA_CONTACT_WHATSAPP="6281298765432"
RENDARA_CONTACT_ADDRESS="Jl. Sudirman No. 128, Jakarta Pusat 10220"

# Token Cron Pembersihan Booking Kedaluwarsa
RENDARA_CRON_TOKEN=rendara_secret_cron_token_32_chars_long

# Eksekusi Otomatis saat Booting Container
RUN_MIGRATIONS=true
SEED_DATABASE=false
```

---

> Deploy gratis tanpa server (Vercel + Supabase): lihat [`DEPLOY-VERCEL.md`](DEPLOY-VERCEL.md).

## 5. Deployment ke Suga

1. Hubungkan repository Git Anda ke Suga.
2. Tentukan Build Configuration:
   - **Type**: `Dockerfile`
   - **Context**: `.`
   - **Dockerfile Path**: `Dockerfile`
3. Tambahkan seluruh environment variables pada Bagian 4.
4. Klik **Deploy**.
   Container akan menjalankan:
   - Multi-stage Node build untuk kompilasi CSS & JS (`npm run build`).
   - Multi-stage Composer untuk dependensi PHP optimal (`composer install --no-dev --optimize-autoloader`).
   - Inisialisasi Nginx & PHP-FPM di bawah user non-root `rendara`.
   - Menjalankan migrasi database otomatis `php artisan migrate --force`.
5. Seeding Data Master Awal (Opsional):
   Buka terminal SSH / Web Console di Suga, lalu jalankan:
   ```bash
   php artisan db:seed --force
   ```
   Kredensial akun bawaan seeder:
   - **Admin Rendara**: `admin@rendara.id` / `password` (Akses penuh semua mitra dan master data)
   - **Staff Rendara**: `staff@rendara.id` / `password` (Operasional lintas mitra)
   - **Staff Mitra 1**: `partner1@rendara.id` / `password` (Hanya kelola data Surabaya Auto Trans)
   - **Staff Mitra 2**: `partner2@rendara.id` / `password` (Hanya kelola data Rungkut Motor Rent)

---

## 6. Penjadwalan Pembersihan Otomatis (Cron Job)

Rental dengan status `pending_payment` yang melewati batas waktu 24 jam harus dibatalkan otomatis agar slot armada dilepas kembali.

Pilih salah satu metode:
1. **Cron Internal (crontab)**:
   ```bash
   * * * * * cd /var/www/html && php artisan schedule:run >> /dev/null 2>&1
   ```
2. **Cron Webhook Eksternal (misal: cron-job.org / EasyCron)**:
   Panggil URL webhook aman Rendara setiap 15 menit:
   - **URL**: `https://rendara.suga.app/cron/expire-pending`
   - **HTTP Header**: `X-Cron-Token: rendara_secret_cron_token_32_chars_long`
   - **Method**: `POST` atau `GET`
