# Kamus Data — SIPinjam FIK

> Dihasilkan otomatis dari skema database oleh `scripts/erd/build-kamus-data.py`. Jangan diedit manual; jalankan ulang setelah migrasi berubah.

Diagram relasi: [`erd.md`](erd.md) (Mermaid) · gambar [`erd.png`](erd.png) / [`erd.svg`](erd.svg).

**Keterangan:** PK = primary key, FK = foreign key, UK = unique. Kolom `timestamp` (tanpa zona) disimpan UTC; `timestamptz`/`tstzrange` bebas zona dan ditampilkan WIB.

## Daftar tabel

| No | Tabel | Fungsi |
|---|---|---|
| 1 | [`units`](#units) | Unit pengelola (fakultas, TU, pimpinan, prodi, laboratorium); pemilik ruang & aset |
| 2 | [`users`](#users) | Akun: peminjam (mahasiswa, ormawa, dosen) dan pengelola (laboran, TU, pimpinan, superadmin) |
| 3 | [`buildings`](#buildings) | Gedung beserta jam operasional |
| 4 | [`floors`](#floors) | Lantai + denah (plan_json) yang dibaca renderer denah |
| 5 | [`rooms`](#rooms) | Ruang; bisa/tidak dipinjam, kapasitas, tingkat persetujuan, status verifikasi lapangan |
| 6 | [`facilities`](#facilities) | Master fasilitas ruang |
| 7 | [`room_facility`](#room-facility) | Fasilitas yang ada di tiap ruang (+ jumlah) |
| 8 | [`assets`](#assets) | Alat ber-nomor seri — satu unit untuk satu peminjam per waktu |
| 9 | [`asset_stocks`](#asset-stocks) | Alat berjumlah (mis. kabel HDMI) — total pinjaman beririsan ≤ stok |
| 10 | [`semesters`](#semesters) | Semester; tidak boleh beririsan, hanya satu aktif |
| 11 | [`academic_calendar_exceptions`](#academic-calendar-exceptions) | Libur/UTS/UAS yang meniadakan jadwal kuliah |
| 12 | [`course_schedules`](#course-schedules) | Jadwal kuliah mingguan; dibentangkan ke occupancies |
| 13 | [`bookings`](#bookings) | Pengajuan peminjaman (mesin status ditegakkan trigger) |
| 14 | [`booking_items`](#booking-items) | Ruang/aset/stok dalam satu pengajuan (satu unit pengelola) |
| 15 | [`approvals`](#approvals) | Persetujuan bertingkat (1: pengelola, 2: pimpinan) |
| 16 | [`handovers`](#handovers) | Serah-terima & pengembalian, keterlambatan, kerusakan |
| 17 | [`waitlists`](#waitlists) | Antrean pengajuan; dinaikkan otomatis saat slot dilepas |
| 18 | [`penalty_points`](#penalty-points) | Poin sanksi; total ≥ ambang memblokir akun |
| 19 | [`maintenances`](#maintenances) | Perawatan ruang/aset; ikut mengunci jadwal |
| 20 | [`occupancies`](#occupancies) | Pengunci jadwal tunggal: slot kuliah, item peminjaman, perawatan (EXCLUDE) |
| 21 | [`audit_logs`](#audit-logs) | Jejak perubahan otomatis (trigger) |
| 22 | [`rule_settings`](#rule-settings) | Parameter aturan bisnis (poin sanksi, ambang blokir, batas persetujuan) |

Tabel framework (tidak di ERD): `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, `password_reset_tokens`, `migrations`, `imports`, `exports`, `failed_import_rows`, `notifications`.

Materialized view: `mv_room_utilization`, `mv_stock_demand`.

## units

Unit pengelola (fakultas, TU, pimpinan, prodi, laboratorium); pemilik ruang & aset

| Kolom | Tipe | NULL | Default | Key | Keterangan |
|---|---|---|---|---|---|
| `id` | bigint | Tidak |  | PK | Kunci utama |
| `code` | character varying(30) | Tidak |  | UK | Kode unik |
| `name` | character varying(255) | Tidak |  |  | Nama |
| `type` | character varying(20) | Tidak |  |  | fakultas / tata_usaha / pimpinan / prodi / lab / lainnya |
| `parent_id` | bigint | Ya |  | FK | Unit induk |
| `created_at` | timestamp(0) without time zone | Ya |  |  | Waktu dibuat (UTC) |
| `updated_at` | timestamp(0) without time zone | Ya |  |  | Waktu diubah (UTC) |

| Constraint / index | Jenis | Definisi |
|---|---|---|
| `units_type_check` | CHECK | `CHECK (((type)::text = ANY ((ARRAY['fakultas'::character varying, 'tata_usaha'::character varying, 'pimpinan'::character varying, 'prodi'::character varying, 'lab'::character varying, 'lainnya'::character varying])::text[])))` |
| `units_parent_id_foreign` | FOREIGN KEY | `FOREIGN KEY (parent_id) REFERENCES units(id) ON DELETE SET NULL` |
| `units_code_unique` | UNIQUE | `UNIQUE (code)` |

## users

Akun: peminjam (mahasiswa, ormawa, dosen) dan pengelola (laboran, TU, pimpinan, superadmin)

| Kolom | Tipe | NULL | Default | Key | Keterangan |
|---|---|---|---|---|---|
| `id` | bigint | Tidak |  | PK | Kunci utama |
| `name` | character varying(255) | Tidak |  |  | Nama |
| `email` | character varying(255) | Tidak |  | UK |  |
| `email_verified_at` | timestamp(0) without time zone | Ya |  |  |  |
| `password` | character varying(255) | Tidak |  |  |  |
| `role` | character varying(20) | Tidak | 'mahasiswa'::character varying |  | mahasiswa / ormawa / dosen / laboran / tu / pimpinan / superadmin |
| `identity_number` | character varying(30) | Ya |  |  | NIM/NIP |
| `phone` | character varying(20) | Ya |  |  |  |
| `blocked_until` | timestamp(0) with time zone | Ya |  |  | Diblokir sampai (diisi trigger sanksi) |
| `remember_token` | character varying(100) | Ya |  |  |  |
| `created_at` | timestamp(0) without time zone | Ya |  |  | Waktu dibuat (UTC) |
| `updated_at` | timestamp(0) without time zone | Ya |  |  | Waktu diubah (UTC) |
| `unit_id` | bigint | Ya |  | FK | Unit yang dikelola (wajib untuk laboran/TU) |

| Constraint / index | Jenis | Definisi |
|---|---|---|
| `users_role_check` | CHECK | `CHECK (((role)::text = ANY ((ARRAY['mahasiswa'::character varying, 'ormawa'::character varying, 'dosen'::character varying, 'laboran'::character varying, 'tu'::character varying, 'pimpinan'::character varying, 'superadmin'::character varying])::text[])))` |
| `users_unit_required_check` | CHECK | `CHECK ((((role)::text <> ALL ((ARRAY['laboran'::character varying, 'tu'::character varying])::text[])) OR (unit_id IS NOT NULL)))` |
| `users_unit_id_foreign` | FOREIGN KEY | `FOREIGN KEY (unit_id) REFERENCES units(id) ON DELETE RESTRICT` |
| `users_email_unique` | UNIQUE | `UNIQUE (email)` |

## buildings

Gedung beserta jam operasional

| Kolom | Tipe | NULL | Default | Key | Keterangan |
|---|---|---|---|---|---|
| `id` | bigint | Tidak |  | PK | Kunci utama |
| `code` | character varying(20) | Tidak |  | UK | Kode unik |
| `name` | character varying(255) | Tidak |  |  | Nama |
| `short_name` | character varying(40) | Ya |  |  | Nama singkat (mis. FIK 2) |
| `address` | text | Ya |  |  |  |
| `opens_at` | time(0) without time zone | Tidak | '07:00:00'::time without time zone |  | Jam buka |
| `closes_at` | time(0) without time zone | Tidak | '21:00:00'::time without time zone |  | Jam tutup |
| `is_verified` | boolean | Tidak | false |  | Sudah diverifikasi lapangan |
| `created_at` | timestamp(0) without time zone | Ya |  |  | Waktu dibuat (UTC) |
| `updated_at` | timestamp(0) without time zone | Ya |  |  | Waktu diubah (UTC) |

| Constraint / index | Jenis | Definisi |
|---|---|---|
| `buildings_hours_check` | CHECK | `CHECK ((opens_at < closes_at))` |
| `buildings_code_unique` | UNIQUE | `UNIQUE (code)` |

## floors

Lantai + denah (plan_json) yang dibaca renderer denah

| Kolom | Tipe | NULL | Default | Key | Keterangan |
|---|---|---|---|---|---|
| `id` | bigint | Tidak |  | PK | Kunci utama |
| `building_id` | bigint | Tidak |  | FK,UK |  |
| `number` | smallint | Tidak |  | UK | Nomor lantai |
| `name` | character varying(255) | Tidak |  |  | Nama |
| `plan_json` | jsonb | Ya |  |  | Denah: viewBox, outline, rooms[{code,x,y,w,h,door}], decor |
| `created_at` | timestamp(0) without time zone | Ya |  |  | Waktu dibuat (UTC) |
| `updated_at` | timestamp(0) without time zone | Ya |  |  | Waktu diubah (UTC) |

| Constraint / index | Jenis | Definisi |
|---|---|---|
| `floors_building_id_foreign` | FOREIGN KEY | `FOREIGN KEY (building_id) REFERENCES buildings(id) ON DELETE RESTRICT` |
| `floors_building_id_number_unique` | UNIQUE | `UNIQUE (building_id, number)` |

## rooms

Ruang; bisa/tidak dipinjam, kapasitas, tingkat persetujuan, status verifikasi lapangan

| Kolom | Tipe | NULL | Default | Key | Keterangan |
|---|---|---|---|---|---|
| `id` | bigint | Tidak |  | PK | Kunci utama |
| `floor_id` | bigint | Tidak |  | FK | Lantai |
| `unit_id` | bigint | Ya |  | FK | Unit pengelola |
| `code` | character varying(30) | Tidak |  | UK | Kode unik |
| `name` | character varying(255) | Tidak |  |  | Nama |
| `room_type` | character varying(20) | Tidak |  |  | kelas / lab / seminar / kantor / perpustakaan / toilet / teknis / lainnya |
| `capacity` | integer | Ya |  |  | Kapasitas orang |
| `is_bookable` | boolean | Tidak | true |  | Bisa dipinjam |
| `approval_levels` | smallint | Tidak | '1'::smallint |  | Jumlah tingkat persetujuan (1/2) |
| `description` | text | Ya |  |  |  |
| `photo_path` | character varying(255) | Ya |  |  | Foto ruang (disk media) |
| `is_verified` | boolean | Tidak | false |  | Sudah diverifikasi lapangan |
| `created_at` | timestamp(0) without time zone | Ya |  |  | Waktu dibuat (UTC) |
| `updated_at` | timestamp(0) without time zone | Ya |  |  | Waktu diubah (UTC) |

| Constraint / index | Jenis | Definisi |
|---|---|---|
| `rooms_approval_levels_check` | CHECK | `CHECK ((approval_levels = ANY (ARRAY[1, 2])))` |
| `rooms_bookable_check` | CHECK | `CHECK (((NOT is_bookable) OR ((unit_id IS NOT NULL) AND (capacity IS NOT NULL))))` |
| `rooms_capacity_check` | CHECK | `CHECK (((capacity IS NULL) OR (capacity > 0)))` |
| `rooms_type_check` | CHECK | `CHECK (((room_type)::text = ANY ((ARRAY['kelas'::character varying, 'lab'::character varying, 'seminar'::character varying, 'kantor'::character varying, 'perpustakaan'::character varying, 'toilet'::character varying, 'teknis'::character varying, 'lainnya'::character varying])::text[])))` |
| `rooms_floor_id_foreign` | FOREIGN KEY | `FOREIGN KEY (floor_id) REFERENCES floors(id) ON DELETE RESTRICT` |
| `rooms_unit_id_foreign` | FOREIGN KEY | `FOREIGN KEY (unit_id) REFERENCES units(id) ON DELETE RESTRICT` |
| `rooms_code_unique` | UNIQUE | `UNIQUE (code)` |
| `rooms_floor_id_index` | INDEX | `btree (floor_id)` |
| `rooms_unit_id_index` | INDEX | `btree (unit_id)` |

## facilities

Master fasilitas ruang

| Kolom | Tipe | NULL | Default | Key | Keterangan |
|---|---|---|---|---|---|
| `id` | bigint | Tidak |  | PK | Kunci utama |
| `code` | character varying(30) | Tidak |  | UK | Kode unik |
| `name` | character varying(255) | Tidak |  |  | Nama |
| `icon` | character varying(40) | Ya |  |  |  |
| `created_at` | timestamp(0) without time zone | Ya |  |  | Waktu dibuat (UTC) |
| `updated_at` | timestamp(0) without time zone | Ya |  |  | Waktu diubah (UTC) |

| Constraint / index | Jenis | Definisi |
|---|---|---|
| `facilities_code_unique` | UNIQUE | `UNIQUE (code)` |

## room_facility

Fasilitas yang ada di tiap ruang (+ jumlah)

| Kolom | Tipe | NULL | Default | Key | Keterangan |
|---|---|---|---|---|---|
| `room_id` | bigint | Tidak |  | PK,FK | Ruang |
| `facility_id` | bigint | Tidak |  | PK,FK | Fasilitas |
| `quantity` | smallint | Tidak | '1'::smallint |  | Jumlah fasilitas |

| Constraint / index | Jenis | Definisi |
|---|---|---|
| `room_facility_quantity_check` | CHECK | `CHECK ((quantity > 0))` |
| `room_facility_facility_id_foreign` | FOREIGN KEY | `FOREIGN KEY (facility_id) REFERENCES facilities(id) ON DELETE CASCADE` |
| `room_facility_room_id_foreign` | FOREIGN KEY | `FOREIGN KEY (room_id) REFERENCES rooms(id) ON DELETE CASCADE` |

## assets

Alat ber-nomor seri — satu unit untuk satu peminjam per waktu

| Kolom | Tipe | NULL | Default | Key | Keterangan |
|---|---|---|---|---|---|
| `id` | bigint | Tidak |  | PK | Kunci utama |
| `unit_id` | bigint | Tidak |  | FK | Unit pengelola |
| `room_id` | bigint | Ya |  | FK | Lokasi simpan |
| `code` | character varying(40) | Tidak |  | UK | Kode unik |
| `name` | character varying(255) | Tidak |  |  | Nama |
| `category` | character varying(40) | Tidak |  |  | Kategori alat |
| `brand` | character varying(60) | Ya |  |  |  |
| `serial_number` | character varying(80) | Ya |  |  | Nomor seri |
| `status` | character varying(20) | Tidak | 'tersedia'::character varying |  | tersedia / dipinjam / perawatan / rusak (diperbarui trigger) |
| `approval_levels` | smallint | Tidak | '1'::smallint |  | Jumlah tingkat persetujuan (1/2) |
| `estimated_value` | numeric(14,2) | Ya |  |  | Perkiraan nilai (Rp) |
| `is_bookable` | boolean | Tidak | true |  |  |
| `is_verified` | boolean | Tidak | false |  | Sudah diverifikasi lapangan |
| `notes` | text | Ya |  |  |  |
| `created_at` | timestamp(0) without time zone | Ya |  |  | Waktu dibuat (UTC) |
| `updated_at` | timestamp(0) without time zone | Ya |  |  | Waktu diubah (UTC) |

| Constraint / index | Jenis | Definisi |
|---|---|---|
| `assets_approval_levels_check` | CHECK | `CHECK ((approval_levels = ANY (ARRAY[1, 2])))` |
| `assets_status_check` | CHECK | `CHECK (((status)::text = ANY ((ARRAY['tersedia'::character varying, 'dipinjam'::character varying, 'perawatan'::character varying, 'rusak'::character varying])::text[])))` |
| `assets_room_id_foreign` | FOREIGN KEY | `FOREIGN KEY (room_id) REFERENCES rooms(id) ON DELETE SET NULL` |
| `assets_unit_id_foreign` | FOREIGN KEY | `FOREIGN KEY (unit_id) REFERENCES units(id) ON DELETE RESTRICT` |
| `assets_code_unique` | UNIQUE | `UNIQUE (code)` |
| `assets_unit_id_index` | INDEX | `btree (unit_id)` |

## asset_stocks

Alat berjumlah (mis. kabel HDMI) — total pinjaman beririsan ≤ stok

| Kolom | Tipe | NULL | Default | Key | Keterangan |
|---|---|---|---|---|---|
| `id` | bigint | Tidak |  | PK | Kunci utama |
| `unit_id` | bigint | Tidak |  | FK | Unit pengelola |
| `room_id` | bigint | Ya |  | FK | Ruang |
| `code` | character varying(40) | Tidak |  | UK | Kode unik |
| `name` | character varying(255) | Tidak |  |  | Nama |
| `category` | character varying(40) | Tidak |  |  |  |
| `quantity` | integer | Tidak |  |  | Jumlah stok |
| `unit_label` | character varying(20) | Tidak | 'buah'::character varying |  | Satuan |
| `approval_levels` | smallint | Tidak | '1'::smallint |  | Jumlah tingkat persetujuan (1/2) |
| `is_verified` | boolean | Tidak | false |  | Sudah diverifikasi lapangan |
| `created_at` | timestamp(0) without time zone | Ya |  |  | Waktu dibuat (UTC) |
| `updated_at` | timestamp(0) without time zone | Ya |  |  | Waktu diubah (UTC) |

| Constraint / index | Jenis | Definisi |
|---|---|---|
| `asset_stocks_approval_levels_check` | CHECK | `CHECK ((approval_levels = ANY (ARRAY[1, 2])))` |
| `asset_stocks_quantity_check` | CHECK | `CHECK ((quantity >= 0))` |
| `asset_stocks_room_id_foreign` | FOREIGN KEY | `FOREIGN KEY (room_id) REFERENCES rooms(id) ON DELETE SET NULL` |
| `asset_stocks_unit_id_foreign` | FOREIGN KEY | `FOREIGN KEY (unit_id) REFERENCES units(id) ON DELETE RESTRICT` |
| `asset_stocks_code_unique` | UNIQUE | `UNIQUE (code)` |
| `asset_stocks_unit_id_index` | INDEX | `btree (unit_id)` |

## semesters

Semester; tidak boleh beririsan, hanya satu aktif

| Kolom | Tipe | NULL | Default | Key | Keterangan |
|---|---|---|---|---|---|
| `id` | bigint | Tidak |  | PK | Kunci utama |
| `name` | character varying(255) | Tidak |  |  | Nama |
| `starts_on` | date | Tidak |  |  |  |
| `ends_on` | date | Tidak |  |  |  |
| `is_active` | boolean | Tidak | false |  | Semester berjalan |
| `created_at` | timestamp(0) without time zone | Ya |  |  | Waktu dibuat (UTC) |
| `updated_at` | timestamp(0) without time zone | Ya |  |  | Waktu diubah (UTC) |

| Constraint / index | Jenis | Definisi |
|---|---|---|
| `semesters_dates_check` | CHECK | `CHECK ((ends_on >= starts_on))` |
| `semesters_no_overlap` | EXCLUDE | `EXCLUDE USING gist (daterange(starts_on, ends_on, '[]'::text) WITH &&)` |
| `semesters_single_active` | INDEX | `btree (is_active) WHERE is_active` |

## academic_calendar_exceptions

Libur/UTS/UAS yang meniadakan jadwal kuliah

| Kolom | Tipe | NULL | Default | Key | Keterangan |
|---|---|---|---|---|---|
| `id` | bigint | Tidak |  | PK | Kunci utama |
| `semester_id` | bigint | Ya |  | FK |  |
| `name` | character varying(255) | Tidak |  |  | Nama |
| `kind` | character varying(20) | Tidak |  |  | libur / uts / uas / lainnya |
| `starts_on` | date | Tidak |  |  |  |
| `ends_on` | date | Tidak |  |  |  |
| `blocks_courses` | boolean | Tidak | true |  | Meniadakan kuliah pada rentang ini |
| `created_at` | timestamp(0) without time zone | Ya |  |  | Waktu dibuat (UTC) |
| `updated_at` | timestamp(0) without time zone | Ya |  |  | Waktu diubah (UTC) |

| Constraint / index | Jenis | Definisi |
|---|---|---|
| `ace_dates_check` | CHECK | `CHECK ((ends_on >= starts_on))` |
| `ace_kind_check` | CHECK | `CHECK (((kind)::text = ANY ((ARRAY['libur'::character varying, 'uts'::character varying, 'uas'::character varying, 'lainnya'::character varying])::text[])))` |
| `academic_calendar_exceptions_semester_id_foreign` | FOREIGN KEY | `FOREIGN KEY (semester_id) REFERENCES semesters(id) ON DELETE CASCADE` |

## course_schedules

Jadwal kuliah mingguan; dibentangkan ke occupancies

| Kolom | Tipe | NULL | Default | Key | Keterangan |
|---|---|---|---|---|---|
| `id` | bigint | Tidak |  | PK | Kunci utama |
| `semester_id` | bigint | Tidak |  | FK |  |
| `room_id` | bigint | Tidak |  | FK | Ruang |
| `course_code` | character varying(20) | Ya |  |  |  |
| `course_name` | character varying(255) | Tidak |  |  |  |
| `class_name` | character varying(20) | Ya |  |  |  |
| `lecturer` | character varying(255) | Ya |  |  |  |
| `study_program` | character varying(60) | Ya |  |  |  |
| `day_of_week` | smallint | Tidak |  |  | Hari ISO (1 = Senin) |
| `starts_at` | time(0) without time zone | Tidak |  |  | Jam mulai |
| `ends_at` | time(0) without time zone | Tidak |  |  | Jam selesai |
| `is_verified` | boolean | Tidak | false |  | Sudah diverifikasi lapangan |
| `created_at` | timestamp(0) without time zone | Ya |  |  | Waktu dibuat (UTC) |
| `updated_at` | timestamp(0) without time zone | Ya |  |  | Waktu diubah (UTC) |

| Constraint / index | Jenis | Definisi |
|---|---|---|
| `course_schedules_day_check` | CHECK | `CHECK (((day_of_week >= 1) AND (day_of_week <= 7)))` |
| `course_schedules_time_check` | CHECK | `CHECK (((starts_at < ends_at) AND (starts_at >= '07:00:00'::time without time zone) AND (ends_at <= '21:00:00'::time without time zone)))` |
| `course_schedules_room_id_foreign` | FOREIGN KEY | `FOREIGN KEY (room_id) REFERENCES rooms(id) ON DELETE RESTRICT` |
| `course_schedules_semester_id_foreign` | FOREIGN KEY | `FOREIGN KEY (semester_id) REFERENCES semesters(id) ON DELETE CASCADE` |
| `course_schedules_semester_id_room_id_index` | INDEX | `btree (semester_id, room_id)` |

## bookings

Pengajuan peminjaman (mesin status ditegakkan trigger)

| Kolom | Tipe | NULL | Default | Key | Keterangan |
|---|---|---|---|---|---|
| `id` | bigint | Tidak |  | PK | Kunci utama |
| `code` | character varying(20) | Tidak | fn_new_booking_code() | UK | Kode unik |
| `user_id` | bigint | Tidak |  | FK | Pengguna/peminjam |
| `unit_id` | bigint | Tidak |  | FK | Unit pengelola |
| `purpose` | character varying(255) | Tidak |  |  | Tujuan kegiatan |
| `description` | text | Ya |  |  |  |
| `organization` | character varying(255) | Ya |  |  | Nama ormawa/himpunan |
| `participants` | integer | Tidak | 1 |  | Jumlah peserta |
| `status` | character varying(20) | Tidak | 'draft'::character varying |  | draft / diajukan / disetujui_1 / disetujui / dipinjam / selesai / ditolak / dibatalkan / kedaluwarsa / terlambat |
| `required_levels` | smallint | Tidak | '1'::smallint |  | Tingkat persetujuan (dihitung trigger dari item) |
| `letter_path` | character varying(255) | Ya |  |  | Surat permohonan (ormawa, disk privat) |
| `submitted_at` | timestamp(0) with time zone | Ya |  |  |  |
| `approved_at` | timestamp(0) with time zone | Ya |  |  |  |
| `cancelled_at` | timestamp(0) with time zone | Ya |  |  |  |
| `cancel_reason` | text | Ya |  |  |  |
| `expires_at` | timestamp(0) with time zone | Ya |  |  | Batas persetujuan; lewat → kedaluwarsa |
| `created_at` | timestamp(0) without time zone | Ya |  |  | Waktu dibuat (UTC) |
| `updated_at` | timestamp(0) without time zone | Ya |  |  | Waktu diubah (UTC) |
| `period` | tstzrange | Tidak |  |  | Rentang waktu [mulai, selesai) WIB, tstzrange |

| Constraint / index | Jenis | Definisi |
|---|---|---|
| `bookings_levels_check` | CHECK | `CHECK ((required_levels = ANY (ARRAY[1, 2])))` |
| `bookings_operating_hours` | CHECK | `CHECK (((((lower(period) AT TIME ZONE 'Asia/Jakarta'::text))::date = ((upper(period) AT TIME ZONE 'Asia/Jakarta'::text))::date) AND (((lower(period) AT TIME ZONE 'Asia/Jakarta'::text))::time without time zone >= '07:00:00'::time without time zone) AND (((upper(period) AT TIME ZONE 'Asia/Jakarta'::text))::time without time zone <= '21:00:00'::time without time zone) AND (((EXTRACT(minute FROM (lower(period) AT TIME ZONE 'Asia/Jakarta'::text)))::integer % 30) = 0) AND (((EXTRACT(minute FROM (upper(period) AT TIME ZONE 'Asia/Jakarta'::text)))::integer % 30) = 0)))` |
| `bookings_participants_check` | CHECK | `CHECK ((participants > 0))` |
| `bookings_period_check` | CHECK | `CHECK (((NOT isempty(period)) AND (NOT lower_inf(period)) AND (NOT upper_inf(period))))` |
| `bookings_status_check` | CHECK | `CHECK (((status)::text = ANY ((ARRAY['draft'::character varying, 'diajukan'::character varying, 'disetujui_1'::character varying, 'disetujui'::character varying, 'dipinjam'::character varying, 'selesai'::character varying, 'ditolak'::character varying, 'dibatalkan'::character varying, 'kedaluwarsa'::character varying, 'terlambat'::character varying])::text[])))` |
| `bookings_unit_id_foreign` | FOREIGN KEY | `FOREIGN KEY (unit_id) REFERENCES units(id) ON DELETE RESTRICT` |
| `bookings_user_id_foreign` | FOREIGN KEY | `FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT` |
| `bookings_code_unique` | UNIQUE | `UNIQUE (code)` |
| `bookings_period_gist` | INDEX | `gist (period)` |
| `bookings_unit_id_status_index` | INDEX | `btree (unit_id, status)` |
| `bookings_user_id_index` | INDEX | `btree (user_id)` |

## booking_items

Ruang/aset/stok dalam satu pengajuan (satu unit pengelola)

| Kolom | Tipe | NULL | Default | Key | Keterangan |
|---|---|---|---|---|---|
| `id` | bigint | Tidak |  | PK | Kunci utama |
| `booking_id` | bigint | Tidak |  | FK | Pengajuan peminjaman |
| `item_type` | character varying(10) | Tidak |  |  | ruang / aset / stok |
| `room_id` | bigint | Ya |  | FK | Ruang |
| `asset_id` | bigint | Ya |  | FK | Aset ber-nomor seri |
| `asset_stock_id` | bigint | Ya |  | FK | Stok alat berjumlah |
| `quantity` | integer | Tidak | 1 |  | Jumlah (stok); 1 untuk ruang/aset |
| `created_at` | timestamp(0) without time zone | Ya |  |  | Waktu dibuat (UTC) |
| `updated_at` | timestamp(0) without time zone | Ya |  |  | Waktu diubah (UTC) |

| Constraint / index | Jenis | Definisi |
|---|---|---|
| `booking_items_quantity_check` | CHECK | `CHECK (((quantity > 0) AND (((item_type)::text = 'stok'::text) OR (quantity = 1))))` |
| `booking_items_target_check` | CHECK | `CHECK (((num_nonnulls(room_id, asset_id, asset_stock_id) = 1) AND ((((item_type)::text = 'ruang'::text) AND (room_id IS NOT NULL)) OR (((item_type)::text = 'aset'::text) AND (asset_id IS NOT NULL)) OR (((item_type)::text = 'stok'::text) AND (asset_stock_id IS NOT NULL)))))` |
| `booking_items_asset_id_foreign` | FOREIGN KEY | `FOREIGN KEY (asset_id) REFERENCES assets(id) ON DELETE RESTRICT` |
| `booking_items_asset_stock_id_foreign` | FOREIGN KEY | `FOREIGN KEY (asset_stock_id) REFERENCES asset_stocks(id) ON DELETE RESTRICT` |
| `booking_items_booking_id_foreign` | FOREIGN KEY | `FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE` |
| `booking_items_room_id_foreign` | FOREIGN KEY | `FOREIGN KEY (room_id) REFERENCES rooms(id) ON DELETE RESTRICT` |
| `booking_items_asset_stock_id_index` | INDEX | `btree (asset_stock_id)` |
| `booking_items_booking_id_index` | INDEX | `btree (booking_id)` |

## approvals

Persetujuan bertingkat (1: pengelola, 2: pimpinan)

| Kolom | Tipe | NULL | Default | Key | Keterangan |
|---|---|---|---|---|---|
| `id` | bigint | Tidak |  | PK | Kunci utama |
| `booking_id` | bigint | Tidak |  | FK,UK | Pengajuan peminjaman |
| `level` | smallint | Tidak |  | UK | Tingkat 1/2 |
| `approver_role` | character varying(20) | Tidak |  |  | pengelola / pimpinan |
| `approver_id` | bigint | Ya |  | FK | Pemberi keputusan |
| `decision` | character varying(20) | Tidak | 'menunggu'::character varying |  | menunggu / disetujui / ditolak / dibatalkan |
| `note` | text | Ya |  |  | Catatan/alasan |
| `decided_at` | timestamp(0) with time zone | Ya |  |  |  |
| `created_at` | timestamp(0) without time zone | Ya |  |  | Waktu dibuat (UTC) |
| `updated_at` | timestamp(0) without time zone | Ya |  |  | Waktu diubah (UTC) |

| Constraint / index | Jenis | Definisi |
|---|---|---|
| `approvals_decision_check` | CHECK | `CHECK (((decision)::text = ANY ((ARRAY['menunggu'::character varying, 'disetujui'::character varying, 'ditolak'::character varying, 'dibatalkan'::character varying])::text[])))` |
| `approvals_level_check` | CHECK | `CHECK ((level = ANY (ARRAY[1, 2])))` |
| `approvals_role_check` | CHECK | `CHECK (((approver_role)::text = ANY ((ARRAY['pengelola'::character varying, 'pimpinan'::character varying])::text[])))` |
| `approvals_approver_id_foreign` | FOREIGN KEY | `FOREIGN KEY (approver_id) REFERENCES users(id) ON DELETE SET NULL` |
| `approvals_booking_id_foreign` | FOREIGN KEY | `FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE` |
| `approvals_booking_id_level_unique` | UNIQUE | `UNIQUE (booking_id, level)` |
| `approvals_decision_created_at_index` | INDEX | `btree (decision, created_at)` |

## handovers

Serah-terima & pengembalian, keterlambatan, kerusakan

| Kolom | Tipe | NULL | Default | Key | Keterangan |
|---|---|---|---|---|---|
| `id` | bigint | Tidak |  | PK | Kunci utama |
| `booking_id` | bigint | Tidak |  | FK,UK | Pengajuan peminjaman |
| `checked_out_at` | timestamp(0) with time zone | Tidak |  |  |  |
| `checked_out_by` | bigint | Ya |  | FK |  |
| `condition_out` | jsonb | Tidak | '{}'::jsonb |  | Checklist kondisi saat diserahkan |
| `notes_out` | text | Ya |  |  |  |
| `photo_out_path` | character varying(255) | Ya |  |  |  |
| `checked_in_at` | timestamp(0) with time zone | Ya |  |  |  |
| `checked_in_by` | bigint | Ya |  | FK |  |
| `condition_in` | jsonb | Ya |  |  | Checklist kondisi saat kembali |
| `notes_in` | text | Ya |  |  |  |
| `photo_in_path` | character varying(255) | Ya |  |  |  |
| `is_damaged` | boolean | Tidak | false |  | Ada kerusakan |
| `damage_note` | text | Ya |  |  |  |
| `late_minutes` | integer | Tidak | 0 |  | Menit terlambat (dihitung trigger) |
| `created_at` | timestamp(0) without time zone | Ya |  |  | Waktu dibuat (UTC) |
| `updated_at` | timestamp(0) without time zone | Ya |  |  | Waktu diubah (UTC) |

| Constraint / index | Jenis | Definisi |
|---|---|---|
| `handovers_dates_check` | CHECK | `CHECK (((checked_in_at IS NULL) OR (checked_in_at >= checked_out_at)))` |
| `handovers_booking_id_foreign` | FOREIGN KEY | `FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE` |
| `handovers_checked_in_by_foreign` | FOREIGN KEY | `FOREIGN KEY (checked_in_by) REFERENCES users(id) ON DELETE SET NULL` |
| `handovers_checked_out_by_foreign` | FOREIGN KEY | `FOREIGN KEY (checked_out_by) REFERENCES users(id) ON DELETE SET NULL` |
| `handovers_booking_id_unique` | UNIQUE | `UNIQUE (booking_id)` |

## waitlists

Antrean pengajuan; dinaikkan otomatis saat slot dilepas

| Kolom | Tipe | NULL | Default | Key | Keterangan |
|---|---|---|---|---|---|
| `id` | bigint | Tidak |  | PK | Kunci utama |
| `booking_id` | bigint | Tidak |  | FK,UK | Pengajuan peminjaman |
| `status` | character varying(20) | Tidak | 'menunggu'::character varying |  | menunggu / dinaikkan / batal / kedaluwarsa |
| `promoted_at` | timestamp(0) with time zone | Ya |  |  |  |
| `created_at` | timestamp(0) without time zone | Ya |  |  | Waktu dibuat (UTC) |
| `updated_at` | timestamp(0) without time zone | Ya |  |  | Waktu diubah (UTC) |

| Constraint / index | Jenis | Definisi |
|---|---|---|
| `waitlists_status_check` | CHECK | `CHECK (((status)::text = ANY ((ARRAY['menunggu'::character varying, 'dinaikkan'::character varying, 'batal'::character varying, 'kedaluwarsa'::character varying])::text[])))` |
| `waitlists_booking_id_foreign` | FOREIGN KEY | `FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE` |
| `waitlists_booking_id_unique` | UNIQUE | `UNIQUE (booking_id)` |
| `waitlists_status_created_at_index` | INDEX | `btree (status, created_at)` |

## penalty_points

Poin sanksi; total ≥ ambang memblokir akun

| Kolom | Tipe | NULL | Default | Key | Keterangan |
|---|---|---|---|---|---|
| `id` | bigint | Tidak |  | PK | Kunci utama |
| `user_id` | bigint | Tidak |  | FK | Pengguna/peminjam |
| `booking_id` | bigint | Ya |  | FK | Pengajuan peminjaman |
| `reason` | character varying(20) | Tidak |  |  | terlambat / rusak / tidak_hadir / lainnya |
| `points` | smallint | Tidak |  |  | Poin |
| `note` | text | Ya |  |  |  |
| `created_by` | bigint | Ya |  | FK |  |
| `created_at` | timestamp(0) with time zone | Tidak | CURRENT_TIMESTAMP |  | Waktu dibuat (UTC) |

| Constraint / index | Jenis | Definisi |
|---|---|---|
| `penalty_points_points_check` | CHECK | `CHECK ((points > 0))` |
| `penalty_points_reason_check` | CHECK | `CHECK (((reason)::text = ANY ((ARRAY['terlambat'::character varying, 'rusak'::character varying, 'tidak_hadir'::character varying, 'lainnya'::character varying])::text[])))` |
| `penalty_points_booking_id_foreign` | FOREIGN KEY | `FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE SET NULL` |
| `penalty_points_created_by_foreign` | FOREIGN KEY | `FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL` |
| `penalty_points_user_id_foreign` | FOREIGN KEY | `FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE` |
| `penalty_points_user_id_created_at_index` | INDEX | `btree (user_id, created_at)` |

## maintenances

Perawatan ruang/aset; ikut mengunci jadwal

| Kolom | Tipe | NULL | Default | Key | Keterangan |
|---|---|---|---|---|---|
| `id` | bigint | Tidak |  | PK | Kunci utama |
| `unit_id` | bigint | Tidak |  | FK | Unit pengelola |
| `room_id` | bigint | Ya |  | FK | Ruang |
| `asset_id` | bigint | Ya |  | FK | Aset ber-nomor seri |
| `title` | character varying(255) | Tidak |  |  |  |
| `description` | text | Ya |  |  |  |
| `cost` | numeric(14,2) | Tidak | '0'::numeric |  | Biaya (Rp) |
| `status` | character varying(20) | Tidak | 'terjadwal'::character varying |  | terjadwal / berjalan / selesai / dibatalkan |
| `created_by` | bigint | Ya |  | FK |  |
| `created_at` | timestamp(0) without time zone | Ya |  |  | Waktu dibuat (UTC) |
| `updated_at` | timestamp(0) without time zone | Ya |  |  | Waktu diubah (UTC) |
| `period` | tstzrange | Tidak |  |  | Rentang waktu [mulai, selesai) WIB, tstzrange |

| Constraint / index | Jenis | Definisi |
|---|---|---|
| `maintenances_cost_check` | CHECK | `CHECK ((cost >= (0)::numeric))` |
| `maintenances_period_check` | CHECK | `CHECK (((NOT isempty(period)) AND (NOT lower_inf(period)) AND (NOT upper_inf(period))))` |
| `maintenances_status_check` | CHECK | `CHECK (((status)::text = ANY ((ARRAY['terjadwal'::character varying, 'berjalan'::character varying, 'selesai'::character varying, 'dibatalkan'::character varying])::text[])))` |
| `maintenances_target_check` | CHECK | `CHECK ((num_nonnulls(room_id, asset_id) = 1))` |
| `maintenances_asset_id_foreign` | FOREIGN KEY | `FOREIGN KEY (asset_id) REFERENCES assets(id) ON DELETE RESTRICT` |
| `maintenances_created_by_foreign` | FOREIGN KEY | `FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL` |
| `maintenances_room_id_foreign` | FOREIGN KEY | `FOREIGN KEY (room_id) REFERENCES rooms(id) ON DELETE RESTRICT` |
| `maintenances_unit_id_foreign` | FOREIGN KEY | `FOREIGN KEY (unit_id) REFERENCES units(id) ON DELETE RESTRICT` |
| `maintenances_unit_id_index` | INDEX | `btree (unit_id)` |

## occupancies

Pengunci jadwal tunggal: slot kuliah, item peminjaman, perawatan (EXCLUDE)

| Kolom | Tipe | NULL | Default | Key | Keterangan |
|---|---|---|---|---|---|
| `id` | bigint | Tidak |  | PK | Kunci utama |
| `resource_key` | character varying(40) | Tidak |  |  | 'room:<id>' atau 'asset:<id>' — kunci exclusion constraint |
| `room_id` | bigint | Ya |  | FK | Ruang |
| `asset_id` | bigint | Ya |  | FK | Aset ber-nomor seri |
| `source_type` | character varying(20) | Tidak |  |  | kuliah / peminjaman / perawatan |
| `course_schedule_id` | bigint | Ya |  | FK |  |
| `booking_item_id` | bigint | Ya |  | FK |  |
| `booking_id` | bigint | Ya |  | FK | Pengajuan peminjaman |
| `maintenance_id` | bigint | Ya |  | FK |  |
| `state` | character varying(20) | Tidak |  |  | kuliah / menunggu / disetujui / dipinjam / selesai / perawatan |
| `label` | character varying(255) | Ya |  |  | Keterangan (mata kuliah / tujuan / pekerjaan) |
| `created_at` | timestamp(0) with time zone | Tidak | CURRENT_TIMESTAMP |  | Waktu dibuat (UTC) |
| `period` | tstzrange | Tidak |  |  | Rentang waktu [mulai, selesai) WIB, tstzrange |

| Constraint / index | Jenis | Definisi |
|---|---|---|
| `occupancies_operating_hours` | CHECK | `CHECK ((((source_type)::text = 'perawatan'::text) OR ((((lower(period) AT TIME ZONE 'Asia/Jakarta'::text))::date = ((upper(period) AT TIME ZONE 'Asia/Jakarta'::text))::date) AND (((lower(period) AT TIME ZONE 'Asia/Jakarta'::text))::time without time zone >= '07:00:00'::time without time zone) AND (((upper(period) AT TIME ZONE 'Asia/Jakarta'::text))::time without time zone <= '21:00:00'::time without time zone) AND (((EXTRACT(minute FROM (lower(period) AT TIME ZONE 'Asia/Jakarta'::text)))::integer % 30) = 0) AND (((EXTRACT(minute FROM (upper(period) AT TIME ZONE 'Asia/Jakarta'::text)))::integer % 30) = 0))))` |
| `occupancies_resource_check` | CHECK | `CHECK (((num_nonnulls(room_id, asset_id) = 1) AND ((resource_key)::text =` |
| `occupancies_source_check` | CHECK | `CHECK (((((source_type)::text = 'kuliah'::text) AND (course_schedule_id IS NOT NULL) AND (num_nonnulls(booking_item_id, maintenance_id) = 0)) OR (((source_type)::text = 'peminjaman'::text) AND (booking_item_id IS NOT NULL) AND (booking_id IS NOT NULL) AND (num_nonnulls(course_schedule_id, maintenance_id) = 0)) OR (((source_type)::text = 'perawatan'::text) AND (maintenance_id IS NOT NULL) AND (num_nonnulls(course_schedule_id, booking_item_id) = 0))))` |
| `occupancies_state_check` | CHECK | `CHECK (((state)::text = ANY ((ARRAY['kuliah'::character varying, 'menunggu'::character varying, 'disetujui'::character varying, 'dipinjam'::character varying, 'selesai'::character varying, 'perawatan'::character varying])::text[])))` |
| `occupancies_asset_id_foreign` | FOREIGN KEY | `FOREIGN KEY (asset_id) REFERENCES assets(id) ON DELETE CASCADE` |
| `occupancies_booking_id_foreign` | FOREIGN KEY | `FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE` |
| `occupancies_booking_item_id_foreign` | FOREIGN KEY | `FOREIGN KEY (booking_item_id) REFERENCES booking_items(id) ON DELETE CASCADE` |
| `occupancies_course_schedule_id_foreign` | FOREIGN KEY | `FOREIGN KEY (course_schedule_id) REFERENCES course_schedules(id) ON DELETE CASCADE` |
| `occupancies_maintenance_id_foreign` | FOREIGN KEY | `FOREIGN KEY (maintenance_id) REFERENCES maintenances(id) ON DELETE CASCADE` |
| `occupancies_room_id_foreign` | FOREIGN KEY | `FOREIGN KEY (room_id) REFERENCES rooms(id) ON DELETE CASCADE` |
| `occupancies_no_overlap` | EXCLUDE | `EXCLUDE USING gist (resource_key WITH =, period WITH &&)` |
| `occupancies_booking_id_index` | INDEX | `btree (booking_id)` |
| `occupancies_course_schedule_id_index` | INDEX | `btree (course_schedule_id)` |
| `occupancies_maintenance_id_index` | INDEX | `btree (maintenance_id)` |

## audit_logs

Jejak perubahan otomatis (trigger)

| Kolom | Tipe | NULL | Default | Key | Keterangan |
|---|---|---|---|---|---|
| `id` | bigint | Tidak |  | PK | Kunci utama |
| `table_name` | character varying(40) | Tidak |  |  |  |
| `record_id` | bigint | Tidak |  |  |  |
| `action` | character varying(10) | Tidak |  |  |  |
| `old_status` | character varying(20) | Ya |  |  |  |
| `new_status` | character varying(20) | Ya |  |  |  |
| `changes` | jsonb | Ya |  |  | Kolom yang berubah (jsonb) |
| `actor_id` | bigint | Ya |  |  | Pelaku (app.user_id) |
| `created_at` | timestamp(0) with time zone | Tidak | CURRENT_TIMESTAMP |  | Waktu dibuat (UTC) |

| Constraint / index | Jenis | Definisi |
|---|---|---|
| `audit_logs_table_name_record_id_index` | INDEX | `btree (table_name, record_id)` |

## rule_settings

Parameter aturan bisnis (poin sanksi, ambang blokir, batas persetujuan)

| Kolom | Tipe | NULL | Default | Key | Keterangan |
|---|---|---|---|---|---|
| `key` | character varying(50) | Tidak |  | PK | Nama aturan |
| `value` | integer | Tidak |  |  | Nilai |
| `description` | character varying(255) | Tidak |  |  |  |

## Function

| Nama | Parameter | Hasil | Catatan |
|---|---|---|---|
| `fn_booking_is_active` | p_status text | boolean |  |
| `fn_booking_transition_allowed` | p_from text, p_to text | boolean |  |
| `fn_calculate_total` | p_vehicle_id bigint, p_driver_id bigint, p_start date, p_end date | numeric |  |
| `fn_check_stock` | p_stock_id bigint, p_period tstzrange, p_qty integer, p_exclude_item bigint | integer | SECURITY DEFINER |
| `fn_ctx_can_manage` | p_unit_id bigint | boolean |  |
| `fn_ctx_role` | - | text |  |
| `fn_ctx_sees_all` | - | boolean |  |
| `fn_ctx_unit_ids` | - | bigint[] |  |
| `fn_ctx_user_id` | - | bigint |  |
| `fn_distance_km` | p_lat1 numeric, p_lng1 numeric, p_lat2 numeric, p_lng2 numeric | numeric |  |
| `fn_expand_course_schedule` | p_schedule_id bigint | integer |  |
| `fn_expand_course_schedules` | p_semester_id bigint | integer |  |
| `fn_expire_pending_bookings` | - | integer | SECURITY DEFINER |
| `fn_mark_overdue_bookings` | - | integer | SECURITY DEFINER |
| `fn_new_booking_code` | - | text |  |
| `fn_occupancy_state` | p_status text | text |  |
| `fn_occupy_booking_item` | p_item_id bigint | void | SECURITY DEFINER |
| `fn_partners_nearby` | p_lat numeric, p_lng numeric, p_radius_km numeric | TABLE(partner_id bigint, distance_km numeric) |  |
| `fn_partners_with_availability` | p_start date, p_end date, p_type text | TABLE(partner_id bigint) |  |
| `fn_promote_waitlist` | p_freed_booking_id bigint | bigint | SECURITY DEFINER |
| `fn_refresh_report_views` | - | void | SECURITY DEFINER |
| `fn_rental_days` | p_start date, p_end date | integer |  |
| `fn_report_approval_duration` | p_start date, p_end date, p_unit_id bigint | TABLE(unit_name character varying, level_label text, decided bigint, approved bigint, rejected bigint, rejection_pct numeric, avg_hours numeric, median_hours numeric, p90_hours numeric, is_total boolean) |  |
| `fn_report_booking_recap` | p_start date, p_end date, p_unit_id bigint | TABLE(unit_name character varying, borrower_name character varying, bookings bigint, approved bigint, rejected bigint, cancelled bigint, waitlisted bigint, booked_hours numeric, is_total boolean) |  |
| `fn_report_fleet_utilization` | p_start date, p_end date, p_partner_id bigint | TABLE(utilization_rank bigint, plate_number character varying, vehicle_label text, category_name character varying, partner_name character varying, period_days integer, rented_days integer, maintenance_days integer, idle_days integer, utilization_pct numeric, rental_value numeric) |  |
| `fn_report_late_damage` | p_start date, p_end date, p_unit_id bigint | TABLE(borrower_name character varying, borrower_role character varying, returns bigint, late_returns bigint, avg_late_minutes numeric, damaged bigint, penalty_points bigint, blocked_until text, points_rank bigint) |  |
| `fn_report_maintenance_cost` | p_start date, p_end date, p_unit_id bigint | TABLE(month_label text, target_name character varying, target_type text, jobs bigint, cost numeric, downtime_hours numeric, cumulative_cost numeric) |  |
| `fn_report_partner_performance` | p_start date, p_end date, p_partner_id bigint | TABLE(partner_name character varying, fleet_size bigint, bookings bigint, completed bigint, cancelled bigint, cancel_rate_pct numeric, revenue_total numeric, utilization_pct numeric, is_total boolean) |  |
| `fn_report_penalties_maintenance` | p_start date, p_end date, p_partner_id bigint | TABLE(plate_number character varying, vehicle_label text, partner_name character varying, late_amount numeric, damage_amount numeric, fuel_amount numeric, other_amount numeric, penalty_total numeric, maintenance_jobs bigint, maintenance_cost numeric, maintenance_days integer, revenue_total numeric, gross_profit numeric) |  |
| `fn_report_receivables` | p_start date, p_end date, p_partner_id bigint | TABLE(booking_code character varying, customer_name character varying, customer_phone character varying, partner_name character varying, vehicle_label text, rent_end date, rental_status character varying, bill_amount numeric, penalty_amount numeric, paid_amount numeric, balance_due numeric, days_overdue integer) |  |
| `fn_report_rentals` | p_start date, p_end date, p_partner_id bigint | TABLE(booking_code character varying, booked_on date, customer_name character varying, partner_name character varying, vehicle_label text, rent_start date, rent_end date, rent_days integer, with_driver boolean, rental_status character varying, bill_amount numeric) |  |
| `fn_report_revenue` | p_start date, p_end date, p_partner_id bigint | TABLE(paid_on date, partner_name character varying, transactions bigint, dp_amount numeric, full_amount numeric, penalty_amount numeric, revenue_total numeric, running_total numeric) |  |
| `fn_report_room_utilization` | p_start date, p_end date, p_unit_id bigint | TABLE(utilization_rank bigint, room_code character varying, room_name character varying, floor_name character varying, capacity integer, available_hours numeric, course_hours numeric, booking_hours numeric, maintenance_hours numeric, utilization_pct numeric, peak_hour text) |  |
| `fn_report_stock_demand` | p_start date, p_end date, p_unit_id bigint | TABLE(stock_code character varying, stock_name character varying, unit_name character varying, stock_quantity integer, requests bigint, requested_quantity bigint, unfulfilled bigint, peak_in_use integer, days_at_capacity bigint, recommendation text) |  |
| `fn_report_utilization_heatmap` | p_start date, p_end date, p_unit_id bigint | TABLE(slot_label text, senin numeric, selasa numeric, rabu numeric, kamis numeric, jumat numeric, sabtu numeric, minggu numeric) |  |
| `fn_rule` | p_key text | integer |  |
| `fn_stock_remaining` | p_stock_id bigint, p_period tstzrange | integer | SECURITY DEFINER |
| `fn_trg_approvals_after` | - | trigger |  |
| `fn_trg_approvals_before` | - | trigger |  |
| `fn_trg_audit` | - | trigger | SECURITY DEFINER |
| `fn_trg_booking_items_after` | - | trigger |  |
| `fn_trg_booking_items_before` | - | trigger |  |
| `fn_trg_bookings_after` | - | trigger | SECURITY DEFINER |
| `fn_trg_bookings_before` | - | trigger |  |
| `fn_trg_calendar_exceptions_reexpand` | - | trigger |  |
| `fn_trg_course_schedules_expand` | - | trigger |  |
| `fn_trg_handovers_after` | - | trigger |  |
| `fn_trg_handovers_before` | - | trigger |  |
| `fn_trg_maintenances_sync` | - | trigger |  |
| `fn_trg_maintenances_sync_vehicle_status` | - | trigger |  |
| `fn_trg_penalty_points_block` | - | trigger |  |
| `fn_trg_rentals_late_penalty` | - | trigger |  |
| `fn_trg_rentals_sync_vehicle_status` | - | trigger |  |
| `fn_trg_rentals_validate_partner_and_type` | - | trigger |  |
| `fn_wib_range` | p_date date, p_start time without time zone, p_end time without time zone | tstzrange |  |

## Trigger

| Tabel | Trigger | Waktu | Event |
|---|---|---|---|
| `academic_calendar_exceptions` | `trg_calendar_exceptions_reexpand` | AFTER | DELETE / INSERT / UPDATE |
| `approvals` | `trg_approvals_after` | AFTER | UPDATE |
| `approvals` | `trg_approvals_before` | BEFORE | UPDATE |
| `approvals` | `trg_audit_approvals` | AFTER | DELETE / INSERT / UPDATE |
| `booking_items` | `trg_booking_items_after` | AFTER | INSERT |
| `booking_items` | `trg_booking_items_before` | BEFORE | INSERT / UPDATE |
| `bookings` | `trg_audit_bookings` | AFTER | DELETE / INSERT / UPDATE |
| `bookings` | `trg_bookings_after` | AFTER | UPDATE |
| `bookings` | `trg_bookings_before` | BEFORE | INSERT / UPDATE |
| `course_schedules` | `trg_course_schedules_expand` | AFTER | INSERT / UPDATE |
| `handovers` | `trg_audit_handovers` | AFTER | DELETE / INSERT / UPDATE |
| `handovers` | `trg_handovers_after` | AFTER | INSERT / UPDATE |
| `handovers` | `trg_handovers_before` | BEFORE | INSERT / UPDATE |
| `maintenances` | `trg_audit_maintenances` | AFTER | DELETE / INSERT / UPDATE |
| `maintenances` | `trg_maintenances_sync` | AFTER | INSERT / UPDATE |
| `penalty_points` | `trg_audit_penalty_points` | AFTER | DELETE / INSERT / UPDATE |
| `penalty_points` | `trg_penalty_points_block` | AFTER | INSERT |
| `waitlists` | `trg_audit_waitlists` | AFTER | DELETE / INSERT / UPDATE |

## Kebijakan RLS

| Tabel | Policy | Perintah |
|---|---|---|
| `approvals` | `approvals_scope` | ALL |
| `asset_stocks` | `asset_stocks_delete` | DELETE |
| `asset_stocks` | `asset_stocks_insert` | INSERT |
| `asset_stocks` | `asset_stocks_read` | SELECT |
| `asset_stocks` | `asset_stocks_update` | UPDATE |
| `assets` | `assets_delete` | DELETE |
| `assets` | `assets_insert` | INSERT |
| `assets` | `assets_read` | SELECT |
| `assets` | `assets_update` | UPDATE |
| `booking_items` | `booking_items_scope` | ALL |
| `bookings` | `bookings_scope` | ALL |
| `handovers` | `handovers_scope` | ALL |
| `maintenances` | `maintenances_scope` | ALL |
| `rooms` | `rooms_delete` | DELETE |
| `rooms` | `rooms_insert` | INSERT |
| `rooms` | `rooms_read` | SELECT |
| `rooms` | `rooms_update` | UPDATE |
