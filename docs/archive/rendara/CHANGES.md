# Rencana Perubahan & Audit Sistem (docs/CHANGES.md)

> **Pembaruan (DEC-016):** rencana di dokumen ini memakai Leaflet + OpenStreetMap/CartoDB. Pada tahap fidelity tampilan, peta dialihkan ke **OpenLayers 10.7.0 + Thunderforest Atlas** (fallback OpenStreetMap standar) agar identik dengan proyek acuan. Tabel di bawah dipertahankan sebagai catatan historis; kondisi terkini ada di `README.md` dan `docs/DECISIONS.md` (DEC-016 s.d. DEC-025).

Dokumen ini memuat hasil audit terhadap proyek acuan peta UMKM (`code/wia-umkm`), evaluasi terhadap kondisi terkini repositori Rendara (`code/rendara`), serta cetak biru migrasi arsitektur dari sistem rental tunggal menjadi platform marketplace/agregator multi-mitra dengan integrasi peta interaktif.

---

## 1. Hasil Audit `code/wia-umkm` (Read-Only)

| Aspek | Temuan pada `code/wia-umkm` | Adaptasi untuk `Rendara` |
|---|---|---|
| **Framework & Struktur** | Next.js 15 (App Router), React 19, TypeScript, Tailwind CSS v4, Lucide React, Framer Motion, Zustand. | Blade + JavaScript modular (dibundel via Vite) + Alpine.js. Tidak membawa runtime React/Next.js ke Laravel untuk menjaga RAM runtime < 256 MiB. |
| **Pustaka Peta (Map Library)** | OpenLayers (`ol` v10.6.1) menggunakan `TileLayer`, `VectorLayer`, `Point`, `XYZ`. | Menggunakan Leaflet (`leaflet` v1.9.4) via Vite bundle / OpenLayers. Leaflet berukuran ultra-ringan (~42 kB gzipped), performa rendering cepat, mudah diintegrasikan ke Blade + Alpine.js, dan mendukung custom SVG divIcon pin tetes secara native. |
| **Sumber Tile & Kredensial** | Tile Thunderforest Atlas (`https://tile.thunderforest.com/atlas/{z}/{x}/{y}.png?apikey=...`) membutuhkan API key `NEXT_PUBLIC_THUNDERFOREST_API_KEY`. | Mendukung `THUNDERFOREST_API_KEY` dari `.env` dengan fallback otomatis ke OpenStreetMap / CartoDB Positron tanpa mewajibkan API key berbayar. Atribusi OpenStreetMap wajib ditampilkan. |
| **Bentuk & Ikon Marker (Pin)** | Pin bentuk tetes air (teardrop) SVG (`viewBox="0 0 92 116"`) dengan bayangan halus (*drop-shadow*), warna berbeda per kategori UMKM, dan ikon putih di bagian kepala pin. | Mengadopsi bentuk geometri tetes yang sama persis: <br>- **Hanya Mobil**: Pin warna Amber/Oranye (`#F59E0B`), ikon putih mobil.<br>- **Hanya Motor**: Pin warna Toska/Teal (`#0D9488`), ikon putih motor.<br>- **Mobil & Motor**: Pin warna Brand Indigo/Navy (`#4F46E5` / `#0F172A`), ikon gabungan.<br>- Mengikuti filter tipe aktif (Mobil/Motor). Ikon SVG lokal di `resources/svg/` atau inline SVG. |
| **Pencarian & Filter Chip** | `MapSearchFilter` di kiri atas layar: input pencarian dengan debounce, chip kategori rounded-full dengan warna latar kategori saat aktif, tombol reset filter `X`. | Komponen pencarian di kiri atas: input teks cari mitra/lokasi, chip filter tipe (`Semua`, `Mobil`, `Motor`), filter tanggal ketersediaan (opsional), dan tombol hapus filter. |
| **Panel Daftar (Sidebar)** | Desktop: panel melayang di kiri (`max-w-[450px]`) menampilkan jumlah data, daftar kartu mitra (thumbnail, nama, badge kategori, status Buka/Tutup, rating, harga), dan accordion detail.<br>Mobile: bottom sheet dengan *drag gesture* (tinggi collapsed, expanded, full). | Desktop: panel samping kiri melayang menampilkan total mitra ditemukan, daftar kartu mitra (foto cover, nama, badge tipe, status Buka/Tutup, tarif mulai dari), sinkronisasi klik daftar -> fokus peta & popover.<br>Mobile: bottom sheet responsif (bisa dibuka/tutup). |
| **Kartu Detail / Popover** | `UmkmPopover`: kartu popover yang menempel di koordinat marker pada layar peta, menampilkan foto, nama, alamat + link rute Google Maps, jam operasional, kontak WA/telepon, Instagram, dan link 'Lihat Detail'. | Kartu detail mitra: foto, nama, badge tipe armada, status Buka/Tutup (Asia/Jakarta), tarif terendah ('mulai dari Rp X/hari'), alamat + tautan arah Google Maps, jam buka per hari (expandable), tombol WhatsApp, dan tombol 'Lihat Armada' ke `/mitra/{slug}`. Tanpa rating/ulasan. |
| **Kontrol Peta** | Tombol di kanan bawah: `Locate` (fokus semua titik mitra), `Zoom In` (`+`), `Zoom Out` (`-`), serta tombol `Layar Penuh` (Fullscreen). | Kontrol peta: Tombol Zoom In/Out, tombol 'Mitra Terdekat dari Saya' (geolocation browser + `fn_partners_nearby`), dan tombol Layar Penuh. |
| **Skema Data Lokasi** | Koordinat `lat`, `lng` (area Surabaya, pusat `[-7.2575, 112.7521]`). Jam operasional: objek JSON per hari (`senin` s/d `minggu`) dengan waktu buka dan tutup. | Basis data PostgreSQL: kolom `latitude numeric(9,6)`, `longitude numeric(9,6)`, dan `opening_hours jsonb` pada tabel `partners`. Area seeder: Surabaya dan sekitarnya (Surabaya Timur, Rungkut, Gubeng, Wonokromo, dll.). |

---

## 2. Audit Kondisi Eksisting `code/rendara`

1. **Status Deployment**: Aplikasi masih berada di lingkungan pengembangan lokal (belum dideploy ke server remote). Hal ini memungkinkan pembersihan dan penataan skema migrasi agar rapi, konsisten, dan mudah dieksekusi dengan `php artisan migrate:fresh --seed`.
2. **Skema Eksisting**:
   - 9 tabel utama: `users`, `customers`, `vehicle_categories`, `vehicles`, `drivers`, `rentals`, `payments`, `penalties`, `maintenances`.
   - Menggunakan fitur lanjutan PostgreSQL: `btree_gist`, exclusion constraints `rentals_no_vehicle_overlap` & `rentals_no_driver_overlap`, functions (`fn_rental_days`, `fn_calculate_total`, `fn_available_vehicles`), triggers (`trg_rentals_sync_vehicle_status`, `trg_rentals_late_penalty`, `trg_maintenances_sync_vehicle_status`), dan views (`v_monthly_revenue`, `v_rental_balance`).
3. **Keterbatasan terhadap Kebutuhan Baru**:
   - Belum memiliki entitas `partners` (mitra rental).
   - Seluruh kendaraan dan sopir diasumsikan milik tunggal (Rendara).
   - Kategori hanya untuk mobil (`VehicleCategory` belum memiliki pembeda `type = 'car' / 'motorcycle'`).
   - Opsi sopir belum dibatasi khusus untuk mobil (motor tidak boleh ada opsi sopir).
   - Pengguna baru memiliki peran `admin` dan `staff` (belum ada peran `partner` yang terikat ke `partner_id`).
   - Rekening tujuan pembayaran masih bersifat global (mengacu ke `config('rendara.bank')`), padahal pembayaran harus langsung ke rekening mitra pemilik kendaraan.
   - Belum ada rute/halaman peta `/peta`, endpoint JSON `/peta/data`, dan profil mitra `/mitra/{slug}`.

---

## 3. Rencana Perubahan Terstruktur (Fase B s/d F)

### Fase B: Perubahan Basis Data
1. **Tabel Baru `partners`**:
   - Kolom: `id`, `name`, `slug` (unique), `description`, `address`, `latitude numeric(9,6)` (CHECK -90..90), `longitude numeric(9,6)` (CHECK -180..180), `phone`, `whatsapp`, `instagram` (nullable), `logo_path` (nullable), `cover_path` (nullable), `opening_hours jsonb`, `bank_name`, `bank_account_no`, `bank_account_holder`, `is_active bool default true`, `timestamps`.
   - Index: `(is_active)`, `(latitude, longitude)`.
2. **Modifikasi Tabel `vehicle_categories`**:
   - Tambah kolom `type varchar(20)` dengan CHECK `type IN ('car', 'motorcycle')`.
   - Constraint unik gabungan: `UNIQUE (type, slug)`.
3. **Modifikasi Tabel `vehicles`**:
   - Tambah kolom `partner_id bigint FK` (references `partners(id)` on delete restrict).
   - Index: `(partner_id, status)`.
4. **Modifikasi Tabel `drivers`**:
   - Tambah kolom `partner_id bigint FK` (references `partners(id)` on delete restrict).
5. **Modifikasi Tabel `users`**:
   - Update CHECK constraint `role IN ('admin', 'staff', 'partner')`.
   - Tambah kolom `partner_id bigint null FK` (references `partners(id)` on delete restrict).
   - CHECK constraint integritas: `(role = 'partner' AND partner_id IS NOT NULL) OR (role != 'partner' AND partner_id IS NULL)`.
6. **Trigger Integritas Rental Baru (`trg_rentals_validate_partner_and_type`)**:
   - BEFORE INSERT OR UPDATE pada `rentals`:
     - Memastikan jika `driver_id IS NOT NULL`, driver tersebut harus memiliki `partner_id` yang sama dengan `partner_id` dari kendaraan yang disewa.
     - Memastikan opsi sopir hanya boleh jika kategori kendaraan bertipe `'car'` (motor dilarang memilih sopir).
7. **Stored Functions Baru & Diperluas**:
   - `fn_distance_km(lat1, lng1, lat2, lng2) RETURNS numeric`: Rumus Haversine dalam SQL murni (tanpa PostGIS).
   - `fn_partners_nearby(p_lat, p_lng, p_radius_km) RETURNS TABLE (partner_id bigint, distance_km numeric)`: Menemukan mitra aktif dalam radius km tertentu, diurutkan dari yang terdekat.
   - `fn_available_vehicles(p_start date, p_end date, p_type text DEFAULT NULL, p_partner_id bigint DEFAULT NULL) RETURNS SETOF vehicles`: Diperluas dengan parameter opsional jenis kendaraan dan mitra.
   - `fn_partners_with_availability(p_start date, p_end date, p_type text DEFAULT NULL) RETURNS TABLE (partner_id bigint)`: Mengembalikan ID mitra yang memiliki minimal 1 kendaraan tersedia pada tanggal dan tipe terpilih.
8. **View Baru `v_partner_map`**:
   - Agregasi data mitra aktif untuk peta: `id`, `slug`, `name`, `latitude`, `longitude`, `cars_count`, `motorcycles_count`, `min_daily_rate_car`, `min_daily_rate_motorcycle`, `cover_path`.
9. **Seeder Surabaya (8-10 Mitra Fiktif)**:
   - Mitra di area Surabaya (Rungkut, Gubeng, Wonokromo, Sukolilo, dll.) dengan variasi unit (hanya mobil, hanya motor, dan keduanya).
   - Total 25-35 kendaraan, sopir per mitra, variasi jam buka.

### Fase C: Domain & Akses
1. Model Eloquent & Relasi: `Partner`, `VehicleCategory`, `Vehicle`, `Driver`, `User`, `Rental`.
2. Enum `Role` bertambah `Partner = 'partner'`. Enum `VehicleType` baru: `Car = 'car'`, `Motorcycle = 'motorcycle'`.
3. Kebijakan Otorisasi (Laravel Policies):
   - Admin Rendara: akses global.
   - Staff Rendara: operasional lintas mitra (tanpa kelola user/mitra).
   - Partner (Staff Mitra): terisolasi strictly hanya untuk data mitranya sendiri (`partner_id`).
4. Scope Eloquent Global/Lokal pada `Vehicle`, `Driver`, `Rental`, `Payment`, `Maintenance`, `Customer`.
5. Penyesuaian `CreateBooking`: validasi kendaraan dan mitra aktif, pencegahan sopir pada motor, penentuan rekening pembayaran mitra.

### Fase D: Dashboard Admin Filament
1. Tambah `PartnerResource` (khusus Admin Rendara).
2. Terapkan scoping pada seluruh Filament Resource via `getEloquentQuery()`:
   - Jika `auth()->user()->isPartner()`, query otomatis difilter `where('partner_id', auth()->user()->partner_id)`.
   - Sembunyikan field `partner_id` pada form/table untuk user partner dan isi otomatis.
3. Dashboard Widget menyesuaikan data mitra yang sedang login.

### Fase E: Peta & Situs Publik
1. Pasang Leaflet via npm di `code/rendara`.
2. Endpoint JSON `/peta/data` (tanpa prefix `/api`): parameter `q`, `type`, `start_date`, `end_date`, `near=lat,lng`, radius.
3. Halaman interaktif `/peta`:
   - Search bar di kiri atas.
   - Chip filter tipe (`Semua`, `Mobil`, `Motor`).
   - Panel daftar melayang kiri (desktop) / bottom sheet (mobile).
   - Sinkronisasi marker & kartu detail (popover).
   - Tombol 'Terdekat dari Saya' & 'Layar Penuh'.
   - Pin tetes SVG kustom (Mobil: oranye, Motor: toska, Keduanya: navy).
4. Profil Mitra `/mitra/{slug}`: informasi kontak, lokasi, jam buka, dan katalog unit mitra.
5. Pembaharuan Beranda (`/`), Katalog (`/armada`), Formulir Booking (`/booking`), dan Instruksi Pembayaran (`/booking/{code}/pembayaran`).

### Fase F: Pengujian & Dokumentasi
1. Automated tests: Pest feature test untuk kueri spasial `fn_distance_km` & `fn_partners_nearby`, trigger integritas mitra-sopir, isolasi akses multi-tenant mitra, endpoint `/peta/data`, dan booking motor.
2. Pemutakhiran `docs/erd.md`, `docs/demo/*.sql` (tambah demo kueri jarak & benchmark), `docs/THIRD_PARTY.md`, `docs/DEPLOY.md`, dan `README.md`.
