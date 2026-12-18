# Deploy SIPinjam FIK ke Vercel + Supabase (Gratis)

Panduan ini memasang SIPinjam FIK tanpa kartu kredit:

| Bagian | Layanan | Paket |
|---|---|---|
| Aplikasi Laravel + Filament | Vercel Function, runtime komunitas [`vercel-php`](https://github.com/vercel-community/php) (PHP 8.4), region Singapura `sin1` | Hobby |
| PostgreSQL (constraint, function, trigger, view) | Supabase Database | Free |
| Surat permohonan & foto serah-terima (privat), foto ruang (publik) | Supabase Storage (S3 compatible) | Free |
| Kedaluwarsa pengajuan, tandai terlambat, refresh laporan | Vercel Cron (1×/hari) + [cron-job.org](https://cron-job.org) (opsional, lebih sering) | Free |

> Paket Vercel Hobby hanya untuk penggunaan non-komersial. Untuk tugas kuliah aman.

Berkas yang dipakai: `vercel.json`, `.vercelignore`, `api/index.php`, script composer `vercel` (membangun aset Vite di dalam builder).

---

## 1. Siapkan Supabase

### 1.1 Buat project
1. Masuk ke [supabase.com](https://supabase.com) → **New project**.
2. Region: **Southeast Asia (Singapore)** — sama dengan region Vercel `sin1`.
3. Simpan **Database password** (di password manager, jangan di berkas proyek).

### 1.2 Catat connection string
**Project → Connect** (atau Settings → Database). Anda butuh dua:

| Untuk | Mode | Host | Port | User |
|---|---|---|---|---|
| Aplikasi di Vercel (runtime) | **Transaction pooler** | `aws-…-ap-southeast-1.pooler.supabase.com` | `6543` | `postgres.<project-ref>` |
| Migrasi dari laptop | **Session pooler** | host yang sama | `5432` | `postgres.<project-ref>` |

Database: `postgres`.

### 1.3 Jalankan migrasi dari laptop
Migrasi **tidak** dijalankan di Vercel. Dari folder proyek (nilai di bawah menimpa `.env` lokal hanya untuk perintah ini):

```bash
DB_HOST=aws-…-ap-southeast-1.pooler.supabase.com \
DB_PORT=5432 \
DB_DATABASE=postgres \
DB_USERNAME=postgres.<project-ref> \
DB_PASSWORD='<password-database>' \
DB_SSLMODE=require \
php artisan migrate --force --seed
```

Migrasi membuat ekstensi `btree_gist`, role `sipinjam_app` (RLS), exclusion constraint, function, trigger, policy, dan materialized view. `--seed` mengisi Gedung Giri Santika II, jadwal contoh, aset contoh, akun demo, dan skenario peminjaman.

> **Penting — keamanan:** seeder membuat 9 akun demo `@sipinjam.test` dengan kata sandi `password`. Di URL publik siapa pun bisa masuk ke `/admin`. **Ganti kata sandi semua akun itu segera** setelah deploy (Filament → Users), atau jalankan migrasi tanpa `--seed` lalu buat akun sendiri.


### 1.4 Storage
**Storage → New bucket**, buat dua bucket:

| Bucket | Akses | Isi |
|---|---|---|
| `rendara-proofs` (atau nama lain) | **Private** | Surat permohonan & foto serah-terima (signed URL 15 menit) |
| `rendara-media` (atau nama lain) | **Public** | Foto ruang |

Lalu **Storage → Settings → S3 Connection**:
- Catat **Endpoint** (`https://<project-ref>.supabase.co/storage/v1/s3`) dan **Region**.
- **New access key** → catat *Access key ID* dan *Secret access key*.

URL publik bucket media: `https://<project-ref>.supabase.co/storage/v1/object/public/rendara-media`.

---

## 2. Siapkan Vercel

### 2.1 Import repository
1. Push repo ke GitHub (boleh private).
2. [vercel.com/new](https://vercel.com/new) → **Import** repo → Framework Preset **Other**. Biarkan Build/Install/Output kosong — `vercel.json` sudah mengaturnya.

### 2.2 Environment variables
**Project → Settings → Environment Variables** (Production):

| Nama | Nilai |
|---|---|
| `APP_KEY` | hasil `php artisan key:generate --show` (jangan diganti-ganti setelah ada data) |
| `APP_URL` | `https://<nama-project>.vercel.app` |
| `DB_HOST` | host **transaction pooler** |
| `DB_PORT` | `6543` |
| `DB_DATABASE` | `postgres` |
| `DB_USERNAME` | `postgres.<project-ref>` |
| `DB_PASSWORD` | password database |
| `SUPABASE_STORAGE_ACCESS_KEY_ID` | access key ID |
| `SUPABASE_STORAGE_SECRET_ACCESS_KEY` | secret access key |
| `SUPABASE_STORAGE_REGION` | region S3 dari Supabase |
| `SUPABASE_STORAGE_ENDPOINT` | `https://<project-ref>.supabase.co/storage/v1/s3` |
| `SUPABASE_STORAGE_BUCKET` | `rendara-proofs` |
| `AWS_USE_PATH_STYLE_ENDPOINT` | `true` |
| `SUPABASE_MEDIA_BUCKET` | `rendara-media` |
| `SUPABASE_MEDIA_URL` | URL publik bucket media (lihat 1.4) |
| `CRON_SECRET` | string acak panjang, mis. hasil `openssl rand -hex 32` |
| `COMPOSER_NO_DEV` | `1` (paket dev tidak ikut, bundle lebih kecil) |
| `APP_NAME` | `SIPinjam FIK` |
| `SIPINJAM_EMAIL`, `SIPINJAM_WHATSAPP` | kontak TU (opsional) |
| `SIPINJAM_SHOW_DEMO_ACCOUNTS` | `true` saat demo, `false` bila akun asli dipakai (redeploy setelah diubah; akun demo tetap aktif, ganti kata sandinya lewat menu Pengguna) |

Nilai serverless lain sudah otomatis di `api/index.php` (bisa ditimpa di dashboard): `APP_ENV=production`, `APP_DEBUG=false`, storage & cache di `/tmp`, `LOG_CHANNEL=stderr`, session & cache di database, `TRUSTED_PROXIES=*`, `FILESYSTEM_DISK=s3`, `MEDIA_DISK=media`, `DB_SSLMODE=require`, `DB_DISABLE_PREPARES=true` (wajib untuk transaction pooler). **Jangan** mengisi `DB_EMULATE_PREPARES` di dashboard.

### 2.3 Deploy
Klik **Deploy**. Di log build harus terlihat composer memasang dependensi lalu menjalankan script `vercel` (`npm ci` → `npm run build`). Setiap push ke branch utama akan deploy ulang otomatis.

---

## 3. Cron (kedaluwarsa, terlambat, refresh laporan)

- **Vercel Cron** (otomatis dari `vercel.json`): `GET /cron/run` setiap hari pukul 00.00 WIB dengan header `Authorization: Bearer <CRON_SECRET>`. Paket Hobby hanya mengizinkan 1×/hari.
- **Lebih sering (disarankan)**: di [cron-job.org](https://cron-job.org) buat job tiap 15 menit:
  - URL: `https://<nama-project>.vercel.app/cron/run`
  - Header: `Authorization: Bearer <CRON_SECRET>`

Tanpa token yang cocok endpoint selalu membalas `401`.

---

## 4. Cek setelah deploy

1. `https://<app>/up` → 200.
2. `/` menampilkan denah; slider jam mengubah warna ruang.
3. Login `/admin`, **ganti kata sandi akun demo**.
4. Masuk sebagai mahasiswa → ajukan ruang pada jam kuliah → ditolak dengan pesan bentrok.
5. Masuk sebagai TU → setujui dari antrean; buka menu Laporan.

---

## 5. Batasan & pemecahan masalah

| Gejala | Penyebab / solusi |
|---|---|
| Akses pertama lambat (±1–2 dtk) | *Cold start* function setelah tidak dipakai. Normal di serverless. |
| Halaman tanpa CSS / `Vite manifest not found` | Script `vercel` gagal; cek log build (`npm ci` / `npm run build`). |
| Aset diblokir *mixed content* / redirect salah | `APP_URL` harus `https://…`; `TRUSTED_PROXIES=*` (default di `api/index.php`). |
| `prepared statement … already exists` | Pooler transaksi butuh `DB_DISABLE_PREPARES=true` (default di `api/index.php`). |
| `operator does not exist: boolean = integer` | `DB_EMULATE_PREPARES=true` aktif; hapus variabel itu dari dashboard (pakai `DB_DISABLE_PREPARES`). |
| `too many connections` | Pastikan port `6543` (transaction pooler), bukan koneksi langsung. |
| Foto unggahan admin tidak muncul | Bucket `rendara-media` harus **Public**; `SUPABASE_MEDIA_URL` benar. |
| Unggah foto admin kadang gagal | Berkas sementara Livewire disimpan di `/tmp` instance; bila unggah & simpan jatuh ke instance berbeda, ulangi unggah. Jarang terjadi pada lalu lintas rendah. |
| Error 500 | Lihat **Vercel → Logs** (log Laravel dikirim ke stderr). Jangan menyalakan `APP_DEBUG` di URL publik. |
| Request > 4,5 MB ditolak | Batas body Vercel Functions; bukti transfer dibatasi 2 MB sehingga aman. |

Batasan lain: filesystem tidak permanen (semua berkas harus ke Supabase Storage), tidak ada queue worker (aplikasi memakai `QUEUE_CONNECTION=sync`).
