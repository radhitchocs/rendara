# Kamus Data — Basis Data Rendara

Daftar tabel, kolom, dan constraint basis data **Rendara** (PostgreSQL 14+). Seluruh isi diambil dari skema hasil migrasi (`information_schema`, `pg_constraint`, `pg_indexes`), jadi nama constraint dan index sama persis dengan database.

Diagram relasi: [`erd.md`](erd.md) · gambar nama asli [`erd.png`](erd.png) / [`erd.svg`](erd.svg) · gambar bahasa Indonesia [`erd-id.png`](erd-id.png) / [`erd-id.svg`](erd-id.svg).

Kolom **Istilah** adalah terjemahan yang dipakai di gambar ERD bahasa Indonesia; nama yang berlaku di database tetap kolom **Kolom**/**Tabel**.

**Keterangan kolom tabel**

| Singkatan | Arti |
|---|---|
| PK | Primary key |
| FK | Foreign key (tujuan & aksi `ON DELETE` di kolom Keterangan) |
| UK | Unique |
| NULL | `Ya` = boleh kosong, `Tidak` = wajib (`NOT NULL`) |
| `timestamp` | `timestamp without time zone` (kolom `created_at`/`updated_at` Laravel, disimpan dalam UTC sesuai `config/app.php`) |
| `timestamptz` | `timestamp with time zone` |

Semua `id` bertipe `bigint` dengan default `nextval('<tabel>_id_seq')` (auto increment). Semua foreign key memakai `ON DELETE RESTRICT`: data induk tidak bisa dihapus selama masih dirujuk (riwayat transaksi tidak boleh hilang).

---

## Daftar tabel

### Tabel inti (domain)

| No | Tabel | Istilah | Fungsi | Relasi utama |
|---|---|---|---|---|
| 1 | `partners` | Mitra | Mitra rental (toko/usaha rental) beserta lokasi peta dan rekening | induk `users`, `vehicles`, `drivers` |
| 2 | `users` | Pengguna | Akun panel admin: admin, staf, dan pengelola mitra | → `partners`; induk `payments.verified_by` |
| 3 | `customers` | Penyewa | Data penyewa (identitas KTP & SIM) | induk `rentals` |
| 4 | `vehicle_categories` | Kategori Kendaraan | Kategori kendaraan (mis. MPV, SUV, Matic) per jenis mobil/motor | induk `vehicles` |
| 5 | `vehicles` | Kendaraan | Armada kendaraan milik mitra | → `partners`, `vehicle_categories`; induk `rentals`, `maintenances` |
| 6 | `drivers` | Sopir | Sopir milik mitra (khusus sewa mobil) | → `partners`; induk `rentals` |
| 7 | `rentals` | Penyewaan | Transaksi booking/sewa | → `customers`, `vehicles`, `drivers`; induk `payments`, `penalties` |
| 8 | `payments` | Pembayaran | Pembayaran transfer + bukti dan verifikasinya | → `rentals`, `users` |
| 9 | `penalties` | Denda | Denda (telat, kerusakan, BBM, lainnya) | → `rentals` |
| 10 | `maintenances` | Perawatan | Riwayat perawatan kendaraan | → `vehicles` |

### Tabel pendukung framework (Laravel)

Tidak masuk ERD domain; dibuat otomatis oleh migrasi bawaan Laravel.

| Tabel | Fungsi |
|---|---|
| `sessions` | Sesi login (driver session `database`) |
| `cache`, `cache_locks` | Cache aplikasi & lock (driver cache `database`) |
| `jobs`, `job_batches`, `failed_jobs` | Antrian job (aplikasi memakai `QUEUE_CONNECTION=sync`, tabel disiapkan saja) |
| `password_reset_tokens` | Token reset kata sandi |
| `migrations` | Catatan migrasi yang sudah dijalankan |

### Objek basis data lain

| Jenis | Nama |
|---|---|
| View | `v_partner_map`, `v_rental_balance`, `v_monthly_revenue` |
| Function | `fn_distance_km`, `fn_partners_nearby`, `fn_partners_with_availability`, `fn_available_vehicles`, `fn_rental_days`, `fn_calculate_total` |
| Function laporan | `fn_report_revenue`, `fn_report_rentals`, `fn_report_receivables`, `fn_report_fleet_utilization`, `fn_report_penalties_maintenance`, `fn_report_partner_performance` |
| Trigger | `trg_rentals_validate_partner_and_type`, `trg_rentals_sync_vehicle_status`, `trg_rentals_late_penalty`, `trg_maintenances_sync_vehicle_status` |
| Extension | `btree_gist` (untuk exclusion constraint) |

---

## 1. `partners` — Mitra rental

| No | Kolom | Istilah | Tipe | NULL | Default | Key | Keterangan |
|---|---|---|---|---|---|---|---|
| 1 | `id` | id | bigint | Tidak | auto increment | PK | ID mitra |
| 2 | `name` | nama | varchar(255) | Tidak | | | Nama usaha rental |
| 3 | `slug` | slug | varchar(255) | Tidak | | UK | Penanda URL halaman mitra (`/mitra/{slug}`) |
| 4 | `description` | deskripsi | text | Ya | | | Deskripsi singkat mitra |
| 5 | `address` | alamat | text | Tidak | | | Alamat lengkap |
| 6 | `latitude` | lintang | numeric(9,6) | Tidak | | | Lintang lokasi; CHECK −90 s.d. 90 |
| 7 | `longitude` | bujur | numeric(9,6) | Tidak | | | Bujur lokasi; CHECK −180 s.d. 180 |
| 8 | `phone` | telepon | varchar(255) | Tidak | | | Nomor telepon |
| 9 | `whatsapp` | whatsapp | varchar(255) | Tidak | | | Nomor WhatsApp (format 62…) |
| 10 | `instagram` | instagram | varchar(255) | Ya | | | Username Instagram |
| 11 | `logo_path` | berkas_logo | varchar(255) | Ya | | | Path logo di storage media |
| 12 | `cover_path` | berkas_sampul | varchar(255) | Ya | | | Path foto sampul di storage media |
| 13 | `opening_hours` | jam_buka | jsonb | Tidak | | | Jam buka 7 hari, bentuk standar `{"senin": {"open": "08:00", "close": "20:00", "closed": false, "all_day": false}, …}`; dibaca/ditulis lewat cast `App\Casts\OpeningHours` (jam WIB, tutup < buka = lewat tengah malam) |
| 14 | `bank_name` | nama_bank | varchar(255) | Tidak | | | Nama bank tujuan transfer |
| 15 | `bank_account_no` | nomor_rekening | varchar(255) | Tidak | | | Nomor rekening |
| 16 | `bank_account_holder` | atas_nama_rekening | varchar(255) | Tidak | | | Atas nama rekening |
| 17 | `is_active` | aktif | boolean | Tidak | `true` | | Mitra tampil di situs publik |
| 18 | `created_at` | dibuat_pada | timestamp | Ya | | | Waktu dibuat |
| 19 | `updated_at` | diubah_pada | timestamp | Ya | | | Waktu diubah |

| Constraint / Index | Jenis | Definisi |
|---|---|---|
| `partners_pkey` | PRIMARY KEY | `(id)` |
| `partners_slug_unique` | UNIQUE | `(slug)` |
| `partners_latitude_check` | CHECK | `latitude BETWEEN -90 AND 90` |
| `partners_longitude_check` | CHECK | `longitude BETWEEN -180 AND 180` |
| `partners_is_active_index` | INDEX btree | `(is_active)` |
| `partners_latitude_longitude_index` | INDEX btree | `(latitude, longitude)` — pencarian berdasarkan koordinat |

## 2. `users` — Akun panel admin

| No | Kolom | Istilah | Tipe | NULL | Default | Key | Keterangan |
|---|---|---|---|---|---|---|---|
| 1 | `id` | id | bigint | Tidak | auto increment | PK | ID pengguna |
| 2 | `name` | nama | varchar(255) | Tidak | | | Nama pengguna |
| 3 | `email` | email | varchar(255) | Tidak | | UK | Email login |
| 4 | `email_verified_at` | email_terverifikasi_pada | timestamp | Ya | | | Waktu verifikasi email |
| 5 | `password` | kata_sandi | varchar(255) | Tidak | | | Hash kata sandi (bcrypt) |
| 6 | `role` | peran | varchar(20) | Tidak | `'staff'` | | Peran: `admin`, `staff`, `partner` |
| 7 | `partner_id` | id_mitra | bigint | Ya | | FK | → `partners.id` (RESTRICT); wajib terisi hanya untuk role `partner` |
| 8 | `remember_token` | token_ingat_saya | varchar(100) | Ya | | | Token "ingat saya" |
| 9 | `created_at` | dibuat_pada | timestamp | Ya | | | Waktu dibuat |
| 10 | `updated_at` | diubah_pada | timestamp | Ya | | | Waktu diubah |

| Constraint / Index | Jenis | Definisi |
|---|---|---|
| `users_pkey` | PRIMARY KEY | `(id)` |
| `users_email_unique` | UNIQUE | `(email)` |
| `users_partner_id_foreign` | FOREIGN KEY | `partner_id → partners(id) ON DELETE RESTRICT` |
| `users_role_check` | CHECK | `role IN ('admin','staff','partner')` |
| `users_partner_id_check` | CHECK | `(role = 'partner' AND partner_id IS NOT NULL) OR (role <> 'partner' AND partner_id IS NULL)` |

## 3. `customers` — Penyewa

| No | Kolom | Istilah | Tipe | NULL | Default | Key | Keterangan |
|---|---|---|---|---|---|---|---|
| 1 | `id` | id | bigint | Tidak | auto increment | PK | ID penyewa |
| 2 | `name` | nama | varchar(255) | Tidak | | | Nama sesuai KTP |
| 3 | `phone` | telepon | varchar(255) | Tidak | | | Nomor HP/WhatsApp |
| 4 | `email` | email | varchar(255) | Ya | | | Email (opsional) |
| 5 | `nik` | nik | char(16) | Tidak | | UK | NIK KTP 16 digit; satu NIK = satu penyewa |
| 6 | `driver_license_no` | nomor_sim | varchar(255) | Ya | | | Nomor SIM A (wajib bila sewa mobil lepas kunci) |
| 7 | `address` | alamat | text | Tidak | | | Alamat penyewa |
| 8 | `created_at` | dibuat_pada | timestamp | Ya | | | Waktu dibuat |
| 9 | `updated_at` | diubah_pada | timestamp | Ya | | | Waktu diubah |

| Constraint / Index | Jenis | Definisi |
|---|---|---|
| `customers_pkey` | PRIMARY KEY | `(id)` |
| `customers_nik_unique` | UNIQUE | `(nik)` |
| `customers_phone_index` | INDEX btree | `(phone)` |

## 4. `vehicle_categories` — Kategori kendaraan

| No | Kolom | Istilah | Tipe | NULL | Default | Key | Keterangan |
|---|---|---|---|---|---|---|---|
| 1 | `id` | id | bigint | Tidak | auto increment | PK | ID kategori |
| 2 | `type` | jenis | varchar(20) | Tidak | `'car'` | UK* | Jenis: `car` (mobil) atau `motorcycle` (motor) |
| 3 | `name` | nama | varchar(255) | Tidak | | | Nama kategori, mis. "MPV", "Matic" |
| 4 | `slug` | slug | varchar(255) | Tidak | | UK* | Penanda URL filter |
| 5 | `created_at` | dibuat_pada | timestamp | Ya | | | Waktu dibuat |
| 6 | `updated_at` | diubah_pada | timestamp | Ya | | | Waktu diubah |

\* Unique gabungan `(type, slug)`.

| Constraint / Index | Jenis | Definisi |
|---|---|---|
| `vehicle_categories_pkey` | PRIMARY KEY | `(id)` |
| `vehicle_categories_type_slug_unique` | UNIQUE | `(type, slug)` |
| `vehicle_categories_type_check` | CHECK | `type IN ('car','motorcycle')` |

## 5. `vehicles` — Armada kendaraan

| No | Kolom | Istilah | Tipe | NULL | Default | Key | Keterangan |
|---|---|---|---|---|---|---|---|
| 1 | `id` | id | bigint | Tidak | auto increment | PK | ID kendaraan |
| 2 | `partner_id` | id_mitra | bigint | Tidak | | FK | → `partners.id` (RESTRICT); pemilik kendaraan |
| 3 | `category_id` | id_kategori | bigint | Tidak | | FK | → `vehicle_categories.id` (RESTRICT) |
| 4 | `plate_number` | nomor_polisi | varchar(255) | Tidak | | UK | Nomor polisi |
| 5 | `brand` | merek | varchar(255) | Tidak | | | Merek, mis. Toyota |
| 6 | `model` | model | varchar(255) | Tidak | | | Model, mis. Avanza |
| 7 | `year` | tahun | smallint | Tidak | | | Tahun pembuatan |
| 8 | `transmission` | transmisi | varchar(20) | Tidak | | | `manual` atau `automatic` |
| 9 | `seats` | jumlah_kursi | smallint | Tidak | | | Jumlah kursi (motor = 2) |
| 10 | `fuel_type` | jenis_bbm | varchar(255) | Tidak | | | Jenis BBM |
| 11 | `daily_rate` | tarif_harian | numeric(12,2) | Tidak | | | Tarif sewa per hari (Rp) |
| 12 | `status` | status | varchar(20) | Tidak | `'available'` | | `available`, `rented`, `maintenance`; disinkronkan trigger |
| 13 | `photo_path` | berkas_foto | varchar(255) | Ya | | | Path foto di storage media |
| 14 | `description` | deskripsi | text | Ya | | | Keterangan tambahan |
| 15 | `created_at` | dibuat_pada | timestamp | Ya | | | Waktu dibuat |
| 16 | `updated_at` | diubah_pada | timestamp | Ya | | | Waktu diubah |

| Constraint / Index | Jenis | Definisi |
|---|---|---|
| `vehicles_pkey` | PRIMARY KEY | `(id)` |
| `vehicles_plate_number_unique` | UNIQUE | `(plate_number)` |
| `vehicles_partner_id_foreign` | FOREIGN KEY | `partner_id → partners(id) ON DELETE RESTRICT` |
| `vehicles_category_id_foreign` | FOREIGN KEY | `category_id → vehicle_categories(id) ON DELETE RESTRICT` |
| `vehicles_transmission_check` | CHECK | `transmission IN ('manual','automatic')` |
| `vehicles_status_check` | CHECK | `status IN ('available','rented','maintenance')` |
| `vehicles_partner_id_status_index` | INDEX btree | `(partner_id, status)` — armada per mitra |
| `vehicles_status_category_id_index` | INDEX btree | `(status, category_id)` — filter katalog |

## 6. `drivers` — Sopir

| No | Kolom | Istilah | Tipe | NULL | Default | Key | Keterangan |
|---|---|---|---|---|---|---|---|
| 1 | `id` | id | bigint | Tidak | auto increment | PK | ID sopir |
| 2 | `partner_id` | id_mitra | bigint | Tidak | | FK | → `partners.id` (RESTRICT); mitra tempat sopir bekerja |
| 3 | `name` | nama | varchar(255) | Tidak | | | Nama sopir |
| 4 | `phone` | telepon | varchar(255) | Tidak | | | Nomor HP |
| 5 | `daily_fee` | biaya_harian | numeric(12,2) | Tidak | | | Biaya sopir per hari (Rp) |
| 6 | `is_active` | aktif | boolean | Tidak | `true` | | Sopir bisa dipilih saat booking |
| 7 | `created_at` | dibuat_pada | timestamp | Ya | | | Waktu dibuat |
| 8 | `updated_at` | diubah_pada | timestamp | Ya | | | Waktu diubah |

| Constraint / Index | Jenis | Definisi |
|---|---|---|
| `drivers_pkey` | PRIMARY KEY | `(id)` |
| `drivers_partner_id_foreign` | FOREIGN KEY | `partner_id → partners(id) ON DELETE RESTRICT` |
| `drivers_partner_id_index` | INDEX btree | `(partner_id)` |

## 7. `rentals` — Transaksi sewa

| No | Kolom | Istilah | Tipe | NULL | Default | Key | Keterangan |
|---|---|---|---|---|---|---|---|
| 1 | `id` | id | bigint | Tidak | auto increment | PK | ID rental |
| 2 | `booking_code` | kode_booking | varchar(255) | Tidak | | UK | Kode booking `RND-XXXXXXXX` untuk cek status |
| 3 | `customer_id` | id_penyewa | bigint | Tidak | | FK | → `customers.id` (RESTRICT) |
| 4 | `vehicle_id` | id_kendaraan | bigint | Tidak | | FK | → `vehicles.id` (RESTRICT) |
| 5 | `driver_id` | id_sopir | bigint | Ya | | FK | → `drivers.id` (RESTRICT); kosong = lepas kunci |
| 6 | `start_date` | tanggal_mulai | date | Tidak | | | Tanggal mulai sewa |
| 7 | `end_date` | tanggal_selesai | date | Tidak | | | Tanggal selesai sewa (inklusif); CHECK ≥ `start_date` |
| 8 | `returned_at` | dikembalikan_pada | timestamptz | Ya | | | Waktu kendaraan benar-benar dikembalikan |
| 9 | `status` | status | varchar(255) | Tidak | `'pending_payment'` | | `pending_payment`, `awaiting_verification`, `confirmed`, `active`, `completed`, `cancelled` |
| 10 | `daily_rate_snapshot` | tarif_harian_saat_pesan | numeric(12,2) | Tidak | | | Tarif harian saat booking (tidak ikut berubah bila tarif kendaraan diubah) |
| 11 | `driver_fee_snapshot` | biaya_sopir_saat_pesan | numeric(12,2) | Tidak | `0` | | Biaya sopir harian saat booking |
| 12 | `total_amount` | total_tagihan | numeric(12,2) | Tidak | | | Total tagihan dari `fn_calculate_total` |
| 13 | `odometer_start` | km_awal | integer | Ya | | | Kilometer saat serah terima |
| 14 | `odometer_end` | km_akhir | integer | Ya | | | Kilometer saat kembali |
| 15 | `notes` | catatan | text | Ya | | | Catatan penyewa/staf |
| 16 | `expires_at` | batas_bayar | timestamptz | Ya | | | Batas bayar; lewat batas → dibatalkan cron (default 24 jam) |
| 17 | `created_at` | dibuat_pada | timestamp | Ya | | | Waktu dibuat |
| 18 | `updated_at` | diubah_pada | timestamp | Ya | | | Waktu diubah |

| Constraint / Index | Jenis | Definisi |
|---|---|---|
| `rentals_pkey` | PRIMARY KEY | `(id)` |
| `rentals_booking_code_unique` | UNIQUE | `(booking_code)` |
| `rentals_customer_id_foreign` | FOREIGN KEY | `customer_id → customers(id) ON DELETE RESTRICT` |
| `rentals_vehicle_id_foreign` | FOREIGN KEY | `vehicle_id → vehicles(id) ON DELETE RESTRICT` |
| `rentals_driver_id_foreign` | FOREIGN KEY | `driver_id → drivers(id) ON DELETE RESTRICT` |
| `rentals_dates_check` | CHECK | `end_date >= start_date` |
| `rentals_status_check` | CHECK | `status IN ('pending_payment','awaiting_verification','confirmed','active','completed','cancelled')` |
| `rentals_no_vehicle_overlap` | EXCLUDE (gist) | `(vehicle_id WITH =, daterange(start_date, end_date, '[]') WITH &&) WHERE status IN ('pending_payment','awaiting_verification','confirmed','active')` — satu kendaraan tidak bisa dibooking di tanggal yang bertumpuk |
| `rentals_no_driver_overlap` | EXCLUDE (gist) | Sama untuk `driver_id`, hanya bila `driver_id IS NOT NULL` — satu sopir tidak bisa dipesan ganda |
| `rentals_status_index` | INDEX btree | `(status)` |
| `rentals_vehicle_id_start_date_end_date_index` | INDEX btree | `(vehicle_id, start_date, end_date)` — cek ketersediaan |
| `rentals_customer_id_index` | INDEX btree | `(customer_id)` |
| `rentals_driver_id_index` | INDEX btree | `(driver_id)` |

## 8. `payments` — Pembayaran

| No | Kolom | Istilah | Tipe | NULL | Default | Key | Keterangan |
|---|---|---|---|---|---|---|---|
| 1 | `id` | id | bigint | Tidak | auto increment | PK | ID pembayaran |
| 2 | `rental_id` | id_penyewaan | bigint | Tidak | | FK | → `rentals.id` (RESTRICT) |
| 3 | `type` | jenis | varchar(255) | Tidak | | | `dp` (uang muka), `full` (pelunasan), `penalty` (bayar denda) |
| 4 | `amount` | jumlah | numeric(12,2) | Tidak | | | Nominal transfer (Rp) |
| 5 | `method` | metode | varchar(255) | Tidak | `'transfer'` | | Metode bayar (saat ini transfer bank) |
| 6 | `sender_name` | nama_pengirim | varchar(255) | Tidak | | | Nama pemilik rekening pengirim |
| 7 | `proof_path` | berkas_bukti | varchar(255) | Ya | | | Path bukti transfer di storage privat |
| 8 | `status` | status | varchar(255) | Tidak | `'pending'` | | `pending`, `verified`, `rejected` |
| 9 | `verified_by` | diverifikasi_oleh | bigint | Ya | | FK | → `users.id` (RESTRICT); staf yang memverifikasi |
| 10 | `verified_at` | diverifikasi_pada | timestamptz | Ya | | | Waktu verifikasi |
| 11 | `rejection_note` | alasan_ditolak | text | Ya | | | Alasan penolakan |
| 12 | `created_at` | dibuat_pada | timestamp | Ya | | | Waktu dibuat |
| 13 | `updated_at` | diubah_pada | timestamp | Ya | | | Waktu diubah |

| Constraint / Index | Jenis | Definisi |
|---|---|---|
| `payments_pkey` | PRIMARY KEY | `(id)` |
| `payments_rental_id_foreign` | FOREIGN KEY | `rental_id → rentals(id) ON DELETE RESTRICT` |
| `payments_verified_by_foreign` | FOREIGN KEY | `verified_by → users(id) ON DELETE RESTRICT` |
| `payments_type_check` | CHECK | `type IN ('dp','full','penalty')` |
| `payments_status_check` | CHECK | `status IN ('pending','verified','rejected')` |
| `payments_status_index` | INDEX btree | `(status)` — antrean verifikasi |
| `payments_rental_id_status_index` | INDEX btree | `(rental_id, status)` — join laporan & saldo per rental |

## 9. `penalties` — Denda

| No | Kolom | Istilah | Tipe | NULL | Default | Key | Keterangan |
|---|---|---|---|---|---|---|---|
| 1 | `id` | id | bigint | Tidak | auto increment | PK | ID denda |
| 2 | `rental_id` | id_penyewaan | bigint | Tidak | | FK | → `rentals.id` (RESTRICT) |
| 3 | `type` | jenis | varchar(255) | Tidak | | | `late` (telat), `damage` (kerusakan), `fuel` (BBM), `other` |
| 4 | `amount` | jumlah | numeric(12,2) | Tidak | | | Nominal denda (Rp) |
| 5 | `notes` | catatan | text | Ya | | | Keterangan |
| 6 | `created_at` | dibuat_pada | timestamp | Ya | | | Waktu dibuat |
| 7 | `updated_at` | diubah_pada | timestamp | Ya | | | Waktu diubah |

| Constraint / Index | Jenis | Definisi |
|---|---|---|
| `penalties_pkey` | PRIMARY KEY | `(id)` |
| `penalties_rental_id_foreign` | FOREIGN KEY | `rental_id → rentals(id) ON DELETE RESTRICT` |
| `penalties_type_check` | CHECK | `type IN ('late','damage','fuel','other')` |
| `penalties_rental_id_index` | INDEX btree | `(rental_id)` |

Denda `late` dibuat otomatis oleh trigger `trg_rentals_late_penalty`: hari telat × `daily_rate_snapshot` × 1,5.

## 10. `maintenances` — Perawatan kendaraan

| No | Kolom | Istilah | Tipe | NULL | Default | Key | Keterangan |
|---|---|---|---|---|---|---|---|
| 1 | `id` | id | bigint | Tidak | auto increment | PK | ID perawatan |
| 2 | `vehicle_id` | id_kendaraan | bigint | Tidak | | FK | → `vehicles.id` (RESTRICT) |
| 3 | `description` | uraian | text | Tidak | | | Uraian pekerjaan |
| 4 | `cost` | biaya | numeric(12,2) | Tidak | | | Biaya (Rp) |
| 5 | `started_at` | tanggal_mulai | date | Tidak | | | Tanggal mulai |
| 6 | `finished_at` | tanggal_selesai | date | Ya | | | Tanggal selesai; kosong = masih dirawat (status kendaraan `maintenance`) |
| 7 | `created_at` | dibuat_pada | timestamp | Ya | | | Waktu dibuat |
| 8 | `updated_at` | diubah_pada | timestamp | Ya | | | Waktu diubah |

| Constraint / Index | Jenis | Definisi |
|---|---|---|
| `maintenances_pkey` | PRIMARY KEY | `(id)` |
| `maintenances_vehicle_id_foreign` | FOREIGN KEY | `vehicle_id → vehicles(id) ON DELETE RESTRICT` |
| `maintenances_vehicle_id_started_at_index` | INDEX btree | `(vehicle_id, started_at)` — laporan perawatan |

---

## Ringkasan relasi

| Tabel induk | Tabel anak | Kolom FK | Kardinalitas | ON DELETE |
|---|---|---|---|---|
| `partners` | `users` | `partner_id` | 1 : 0..N (opsional) | RESTRICT |
| `partners` | `vehicles` | `partner_id` | 1 : 0..N | RESTRICT |
| `partners` | `drivers` | `partner_id` | 1 : 0..N | RESTRICT |
| `vehicle_categories` | `vehicles` | `category_id` | 1 : 0..N | RESTRICT |
| `customers` | `rentals` | `customer_id` | 1 : 0..N | RESTRICT |
| `vehicles` | `rentals` | `vehicle_id` | 1 : 0..N | RESTRICT |
| `drivers` | `rentals` | `driver_id` | 0..1 : 0..N (opsional) | RESTRICT |
| `vehicles` | `maintenances` | `vehicle_id` | 1 : 0..N | RESTRICT |
| `rentals` | `payments` | `rental_id` | 1 : 0..N | RESTRICT |
| `rentals` | `penalties` | `rental_id` | 1 : 0..N | RESTRICT |
| `users` | `payments` | `verified_by` | 0..1 : 0..N (opsional) | RESTRICT |

## Function, trigger, dan view

| Nama | Jenis | Parameter → hasil | Fungsi |
|---|---|---|---|
| `fn_distance_km` | Function | `(p_lat1, p_lng1, p_lat2, p_lng2 numeric)` → `numeric` | Jarak Haversine (km) |
| `fn_partners_nearby` | Function | `(p_lat, p_lng, p_radius_km numeric)` → `TABLE(partner_id, distance_km)` | Mitra aktif dalam radius, urut terdekat |
| `fn_partners_with_availability` | Function | `(p_start, p_end date, p_type text)` → `TABLE(partner_id)` | Mitra yang punya armada kosong pada rentang tanggal |
| `fn_available_vehicles` | Function | `(p_start, p_end date, p_type text, p_partner_id bigint)` → `SETOF vehicles` | Kendaraan yang bisa dibooking pada rentang tanggal |
| `fn_rental_days` | Function | `(p_start, p_end date)` → `integer` | Lama sewa (inklusif) |
| `fn_calculate_total` | Function | `(p_vehicle_id, p_driver_id bigint, p_start, p_end date)` → `numeric` | Total = hari × (tarif + biaya sopir) |
| `fn_report_revenue` | Function laporan | `(p_start, p_end date, p_partner_id bigint)` → `TABLE` | Pendapatan terverifikasi per hari per mitra + total berjalan |
| `fn_report_rentals` | Function laporan | sama | Booking yang dibuat dalam periode |
| `fn_report_receivables` | Function laporan | sama | Sewa terpakai yang masih punya sisa tagihan |
| `fn_report_fleet_utilization` | Function laporan | sama | Hari tersewa/perawatan/menganggur per kendaraan + peringkat |
| `fn_report_penalties_maintenance` | Function laporan | sama | Denda per jenis, biaya perawatan, laba kotor per kendaraan |
| `fn_report_partner_performance` | Function laporan | sama | Kinerja per mitra + baris TOTAL (`GROUPING SETS`) |
| `trg_rentals_validate_partner_and_type` | Trigger BEFORE INSERT/UPDATE `rentals` | `fn_trg_rentals_validate_partner_and_type()` | Tolak sopir untuk motor & sopir beda mitra (SQLSTATE 23514) |
| `trg_rentals_sync_vehicle_status` | Trigger AFTER UPDATE `rentals` | `fn_trg_rentals_sync_vehicle_status()` | `vehicles.status` → `rented` / `available` mengikuti status rental |
| `trg_rentals_late_penalty` | Trigger AFTER UPDATE `rentals` | `fn_trg_rentals_late_penalty()` | Buat denda `late` saat `returned_at` > `end_date` |
| `trg_maintenances_sync_vehicle_status` | Trigger AFTER INSERT/UPDATE `maintenances` | `fn_trg_maintenances_sync_vehicle_status()` | `vehicles.status` → `maintenance` selama perawatan belum selesai |
| `v_partner_map` | View | — | Mitra aktif + jumlah mobil/motor + tarif termurah (data peta) |
| `v_rental_balance` | View | — | Tagihan + denda − pembayaran terverifikasi per rental |
| `v_monthly_revenue` | View | — | Pendapatan terverifikasi per bulan |
