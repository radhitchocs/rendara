# Keputusan Desain & Arsitektur (DECISIONS.md)

Dokumen ini mencatat setiap keputusan teknis dan arsitektur yang diambil selama pembangunan sistem Rendara sesuai dengan prinsip kesederhanaan dan kepatuhan penuh terhadap PRD.

---

### DEC-001: Versi Paket dan Kompatibilitas Framework
- **Konteks**: PRD mensyaratkan Laravel versi stabil terbaru (PHP 8.3+) dan Filament versi stabil terbaru yang kompatibel.
- **Keputusan**: Digunakan `laravel/framework: ^12.0` (v12.73) bersama `filament/filament: ^3.3` (v3.3.58) dan `pestphp/pest: ^4.0`. Filament v3 mendukung Symfony 7 (`symfony/console ^6.0|^7.0`) dan Laravel 12. Menjalankan Laravel 13 menarik Symfony 8 yang belum didukung oleh Filament v3.3. Kombinasi ini memenuhi kriteria PHP 8.3+ (menggunakan PHP 8.5/8.4 pada runtime environment).
- **Dampak**: Kompatibilitas 100% stabil antara Laravel, Filament Panel Builder, Livewire 3, dan Pest.

---

### DEC-002: Koneksi Database Pengujian (Test Suite)
- **Konteks**: PRD bagian 7 dan 8 mensyaratkan fitur PostgreSQL lanjutan: `btree_gist` exclusion constraints, stored functions PL/pgSQL, database triggers, dan custom views. SQLite bawaan Laravel tidak mendukung fitur-fitur ini.
- **Keputusan**: Konfigurasi pengujian di `phpunit.xml` diarahkan ke database PostgreSQL nyata `rendara_test` di `127.0.0.1:5432`.
- **Dampak**: Semua constraint anti-overlap (SQLSTATE 23P01), trigger status kendaraan, dan kalkulasi denda otomatis diuji secara autentik pada engine database PostgreSQL yang sesungguhnya.

---

### DEC-003: Konfigurasi Bisnis Terpusat
- **Konteks**: PRD melarang hardcode nilai bisnis dan menuntut seluruh pengaturan dibaca dari `.env`.
- **Keputusan**: Seluruh konfigurasi perbankan tujuan, durasi kedaluwarsa rental (24 jam), kelipatan denda keterlambatan (1.5x), token cron, kontak perusahaan, serta kredensial akun demo didefinisikan di `config/rendara.php` dengan fallback yang aman.
- **Dampak**: Parameter bisnis dapat diubah tanpa mengubah source code.

---

### DEC-004: Pola Tindakan (Single-Action Pattern)
- **Konteks**: Controller dan Filament Resource dilarang menampung logika bisnis kompleks secara langsung.
- **Keputusan**: Dibuat class Action tersendiri di namespace `app/Actions` (`CreateBooking`, `SubmitPaymentProof`, `VerifyPayment`, `RejectPayment`, `StartRental`, `ReturnRental`, `CancelRental`, `ExpirePendingRentals`). Setiap action mengelola transaksi databasenya sendiri (`DB::transaction`) dan melempar exception domain yang jelas ketika aturan dilanggar.
- **Dampak**: Controller dan Resource Filament sangat ramping, logika bisnis 100% dapat digunakan kembali (reusable) dan mudah diuji secara modular.

---

### DEC-005: Penyimpanan Bukti Pembayaran (Private Storage)
- **Konteks**: Bukti transfer pembayaran mengandung privasi pelanggan dan tidak boleh diakses publik secara bebas.
- **Keputusan**: Penyimpanan menggunakan disk `public` (local) untuk kemudahan development lokal dan disk `s3` (Supabase Storage bucket privat) untuk deployment produksi. Akses tampilan bukti transfer di admin Filament dibuat menggunakan signed URL sementara (temporary URL) dengan masa berlaku singkat.
- **Dampak**: Bukti transfer terlindungi aman dari kebocoran privasi pelanggan.

---

### DEC-006: Target Memori Rendah (< 256 MiB)
- **Konteks**: Aplikasi ditargetkan untuk berjalan pada container Suga tier gratis dengan kuota RAM 256 MiB.
- **Keputusan**: 
  - Tidak menggunakan Redis atau worker background terpisah (`QUEUE_CONNECTION=sync`).
  - Driver `session` dan `cache` menggunakan tabel database PostgreSQL (`database`).
  - Penjadwalan kedaluwarsa rental dipicu via endpoint webhook bertoken (`RENDARA_CRON_TOKEN`) atau artisan command.
  - Multi-stage Dockerfile dengan OPcache yang dioptimalkan, php-fpm dynamic berbobot ringan (`pm.max_children = 5`), serta caching konfigurasi.
- **Dampak**: Penggunaan RAM riil saat benchmarking hanya berkisar **32 - 42.5 MiB** (< 17% dari batas 256 MiB).

---

### DEC-007: Polyfill Internationalization (`ext-intl`) untuk Lingkungan Pengembangan
- **Konteks**: Di lingkungan pengembang lokal macOS, PHP 8.5 belum menyertakan ekstensi `ext-intl` bawaan yang dibutuhkan oleh komponen `Number::currency` bawaan Filament.
- **Keputusan**: Dibuat lightweight polyfill di `bootstrap/intl_polyfill.php` yang dimuat via `composer.json` autoload files untuk menyediakan kelas `NumberFormatter` dan mock fungsi helper `extension_loaded('intl')`. Di lingkungan produksi Docker, ekstensi asli `intl` dikompilasi secara penuh pada alpine (`apk add icu-dev && docker-php-ext-install intl`).
- **Dampak**: Aplikasi dan test suite berjalan lancar di lingkungan dev tanpa merusak kompabilitas produksi.

---

### DEC-008: Otorisasi Berbasis Peran Menggunakan Kebijakan Murni (Laravel Policy)
- **Konteks**: PRD melarang paket pihak ketiga seperti Spatie Permission untuk menyederhanakan sistem.
- **Keputusan**: Hak akses dibedakan melalui enum `Role` (`admin` dan `staff`) pada tabel `users`, dan dikontrol secara granular melalui 8 Laravel Policy (`UserPolicy`, `VehiclePolicy`, `RentalPolicy`, dll.). Staf memiliki akses penuh operasional (armada, pelanggan, rental, pembayaran, perawatan), sementara admin memiliki kewenangan mutlak mengelola akun user dan menghapus master data.
- **Dampak**: Implementasi ringkas, cepat, dan zero third-party permission overhead.

---

### DEC-009: Keamanan Publik Tanpa Login Akun Pelanggan
- **Konteks**: Pelanggan tidak memiliki akun login untuk mempercepat konversi pemesanan, namun integritas data dan keamanan dari abuse bot/spam harus terjamin.
- **Keputusan**: 
  - Pelanggan diidentifikasi unik berdasarkan NIK 16 digit (`updateOrCreate`).
  - Formulir pemesanan dilindungi honeypot anti-bot tak terlihat (`website_url_hp`).
  - Rute publik (`/booking`, `/cek-booking`, upload bukti) dibatasi oleh rate limiter (10-15 request/menit).
  - Pengecekan status sewa dilindungi verifikasi ganda: Kode Booking unik + Nomor WhatsApp/HP.
- **Dampak**: Alur pengguna cepat dan ramah, namun aman dari eksploitasi brute-force dan spam bot.

---

### DEC-010: Penegakan Anti Double-Booking di Kernel Basis Data
- **Konteks**: Dua pelanggan berpotensi memesan mobil atau sopir yang sama pada tanggal yang bertubrukan secara bersamaan (race condition).
- **Keputusan**: Penegakan ketersediaan jadwal diserahkan sepenuhnya ke level kernel PostgreSQL menggunakan ekstensi `btree_gist` dan exclusion constraint (`daterange(start_date, end_date, '[]') WITH &&`). Laravel membungkus pembuatan booking dalam `DB::transaction` dan menangkap kode kesalahan database `SQLSTATE 23P01` (`ScheduleOverlapException`) untuk diubah menjadi pesan berbahasa Indonesia yang ramah bagi pengguna.
- **Dampak**: Jaminan integritas 100% anti bentrok jadwal bahkan pada lonjakan konkurensi ekstrem, tanpa bergantung pada race-condition-prone PHP check.

---

### DEC-011: Otomasi Status Armada & Denda Keterlambatan Melalui Database Trigger
- **Konteks**: Status kendaraan (`available`, `rented`, `maintenance`) dan denda keterlambatan harus selalu sinkron tanpa risiko human-error atau bug logika aplikasi.
- **Keputusan**: Dibuat 3 database trigger:
  1. `trg_rentals_sync_vehicle_status`: Mengubah kendaraan ke `rented` saat rental aktif, dan kembali ke `available` saat selesai/dibatalkan.
  2. `trg_rentals_late_penalty`: Menghitung denda otomatis (150% dari tarif harian sewa per hari terlambat) saat `returned_at` melebihi `end_date`.
  3. `trg_maintenances_sync_vehicle_status`: Mengunci kendaraan ke `maintenance` selama proses servis belum selesai.
- **Dampak**: Konsistensi data armada dan denda selalu terjaga sempurna secara otomatis dari dalam basis data.

---

### DEC-012: Model Agregator / Marketplace Multi-Mitra (Partners)
- **Konteks**: Rendara bertransformasi dari satu unit usaha rental tunggal menjadi platform marketplace/agregator pihak ketiga yang bekerja sama dengan banyak pemilik rental independen (Mitra).
- **Keputusan**: Dibuat entitas `partners` di mana satu mitra merepresentasikan satu lokasi/outlet usaha rental. Seluruh armada (`vehicles`) dan pengemudi (`drivers`) wajib berelasi langsung ke mitra pemiliknya (`partner_id`). Pengguna sistem diperluas dengan role `partner` yang diisolasi ketat lewat Laravel Policy dan Filament query scoping sehingga staf mitra A tidak pernah dapat melihat atau memodifikasi armada, sopir, rental, pembayaran, maupun pelanggan milik mitra B.
- **Dampak**: Model bisnis terdesentralisasi, aman multi-tenant, dan siap diperluas tanpa komisi/payout di tahap awal.

---

### DEC-013: Klasifikasi Kendaraan (Mobil vs Motor) dan Pembatasan Layanan Sopir
- **Konteks**: Platform kini melayani sewa sepeda motor selain mobil, namun layanan sopir tidak relevan untuk unit motor.
- **Keputusan**:
  - Tabel `vehicle_categories` ditambahkan kolom `type` (`car` atau `motorcycle`) dengan constraint unik pada `(type, slug)`.
  - Pada unit motor, kapasitas kursi (`seats`) bernilai 2 dan opsi sopir dilarang keras baik di level validasi form (`StoreBookingRequest`), domain action (`CreateBooking`), maupun di level integritas database kernel melalui trigger `trg_rentals_validate_partner_and_type`.
  - Nomor SIM A hanya diwajibkan untuk pemesanan mobil lepas kunci, dan tidak diwajibkan untuk pemesanan sepeda motor.
- **Dampak**: Aturan bisnis terjaga konsisten di semua lapisan (UI, Action, DB Trigger).

---

### DEC-014: Peta Interaktif Leaflet & Formula Geospasial Haversine Murni
- **Konteks**: Diintegrasikan fitur peta interaktif dari proyek `code/wia-umkm`. PRD melarang penggunaan ekstensi PostGIS berbayar/berat agar dapat berjalan mulus pada PostgreSQL standar dan Supabase free tier.
- **Keputusan**:
  - Peta interaktif publik dibangun pada `/peta` menggunakan Leaflet v1.9.4 dengan OpenStreetMap tile fallback dan custom teardrop SVG pins (`pin-car.svg`, `pin-motorcycle.svg`, `pin-both.svg`) yang diadaptasi dari `wia-umkm`.
  - Kalkulasi jarak geospasial diimplementasikan murni menggunakan trigonometri Haversine di PostgreSQL (`fn_distance_km` dan `fn_partners_nearby`).
  - Endpoint data JSON `/peta/data` tidak menggunakan prefix `/api` guna menghindari masalah routing pada platform serverless (seperti Vercel).
- **Dampak**: Peta interaktif cepat, responsif, zero PostGIS dependency, dengan waktu eksekusi kueri radius di bawah 1 milidetik (0.43 ms).

---

### DEC-015: Pembayaran Langsung ke Rekening Mitra (Peer-to-Merchant Transfer)
- **Konteks**: Sebagai perantara / marketplace non-custodial, Rendara tidak memegang dana transaksi pelanggan guna menghindari regulasi payment facilitator / escrow yang rumit.
- **Keputusan**: Informasi perbankan (`bank_name`, `bank_account_no`, `bank_account_holder`) disimpan pada entitas masing-masing mitra (`partners`). Halaman instruksi pembayaran (`/booking/{code}/pembayaran`) menampilkan rekening resmi mitra penyedia unit tersebut, dan verifikasi bukti transfer dilakukan oleh staf mitra tersebut (atau admin Rendara).
- **Dampak**: Transaksi langsung dan transparan, bebas risiko penahanan dana pihak ketiga.

---

### DEC-016: Fidelity Tampilan dengan `wia-umkm` — OpenLayers + Thunderforest Atlas
- **Konteks**: Peta Rendara (Leaflet + OSM) tidak identik dengan proyek acuan `code/wia-umkm`. Ekstraksi kode (lihat `docs/fidelity/SPEC.md`) menunjukkan acuan memakai **OpenLayers 10.7.0** dengan tile raster **Thunderforest Atlas**, bukan Leaflet.
- **Keputusan**:
  - Leaflet dihapus; peta publik memakai `ol@10.7.0` (versi sama persis dengan acuan) di modul JS terpisah `resources/js/map/*` yang di-lazy-load.
  - Kunci Thunderforest dibaca saat runtime dari `THUNDERFOREST_API_KEY` (config `rendara.map.thunderforest_key`) dan dioper lewat atribut data Blade — tidak pernah masuk bundel Vite atau repo. Tanpa kunci, peta otomatis memakai tile OpenStreetMap standar.
  - Atribusi wajib ("Maps © Thunderforest, Data © OpenStreetMap contributors") ditampilkan melalui kontrol `Attribution` OpenLayers. Acuan tidak menampilkannya; Rendara sengaja berbeda di sini demi kepatuhan syarat provider.
  - Laravel Boost (`laravel/boost`, dev) dipasang sesuai instruksi `CLAUDE.md` proyek.
- **Dampak**: Style, warna, label, zoom, pusat, batas zoom, dan animasi kamera identik dengan acuan. Tambahan dependensi: `ol`, `@fontsource-variable/montserrat`. (Playwright/pixelmatch sempat dipakai untuk verifikasi visual lokal, lalu dihapus beserta tangkapan layarnya atas permintaan pemilik repo.)

---

### DEC-017: Satu Sumber Token Desain & Komponen Peta Blade
- **Konteks**: Warna primer Rendara (amber + navy) dan font Plus Jakarta Sans berbeda dari acuan (shadcn *neutral* + Montserrat).
- **Keputusan**:
  - Semua token (warna OKLCH shadcn neutral, radius `--radius: .625rem`, warna kanvas/popover peta, warna tipe kendaraan) didefinisikan sekali di `:root` pada `resources/css/app.css` dan dipetakan ke utilitas Tailwind v4 lewat `@theme inline` (`bg-primary`, `bg-type-car`, `bg-map-popover`, dst.).
  - Montserrat variabel di-*self-host* lewat `@fontsource-variable/montserrat` (woff2) — tidak ada permintaan ke Google Fonts.
  - Ikon memakai path lucide v0.553.0 (versi yang sama dengan acuan, ISC) yang dibangkitkan ke komponen `<x-lucide>` oleh `scripts/fidelity/build-icons.mjs`. Nama `x-icon` tidak dipakai karena bentrok dengan `blade-ui-kit/blade-icons` milik Filament.
  - Pin peta dibangkitkan oleh `scripts/fidelity/build-pins.mjs` ke `resources/images/pins/*.svg` (bentuk, ukuran 92×116, bayangan, dan penempatan glyph identik dengan acuan; glyph = lucide `car` / `motorbike` / gabungan). Warna: Mobil `#FF6B35`, Motor `#0EA5E9`, Mobil & Motor `#6366F1` (diambil dari palet kategori acuan). Glyph tetap hitam seperti kode acuan (bukan putih).
  - Komponen peta dipecah mengikuti nama sumbernya: `x-map.section` (MapSection), `x-map.search-filter`, `x-map.sidebar`/`list`/`list-item`/`detail-content`/`list-header`/`empty-state`, `x-map.popover`, `x-map.controls`, `x-map.overlay`; logika di `resources/js/map/map-section.js` (Alpine) dan `map-engine.js` (OpenLayers, di-*lazy-load*).
  - Animasi framer-motion diterjemahkan ke CSS (spring → `cubic-bezier(.22,1,.36,1)` dengan durasi setara waktu *settle* spring), tanpa menambah framework JS.
- **Dampak**: Mengganti warna/font Rendara cukup di satu blok CSS. Bundel awal tetap kecil (`app.js` ±24 kB gzip); OpenLayers (±88 kB gzip) baru dimuat saat peta mendekati viewport.

---

### DEC-018: Penyesuaian Perilaku Peta terhadap Acuan
- **Konteks**: Beberapa perilaku acuan tidak cocok dengan fitur Rendara yang sudah ada atau merupakan bug.
- **Keputusan**:
  - **Terdekat sungguhan**: tombol "Tampilkan Rental Terdekat" dan kontrol *locate* tetap memakai animasi `view.fit` acuan, tetapi bila izin lokasi diberikan Rendara memanggil `/peta/data?near=lat,lng` (fungsi `fn_partners_nearby`) dan menampilkan titik lokasi pengguna. Tanpa izin, perilakunya identik dengan acuan (muat semua marker).
  - **Chip "Semua" ditambahkan** sesuai brief (acuan hanya punya tombol "Hapus Filter"); chip lain tetap multi-select dengan logika OR seperti acuan, dan tombol "Hapus Filter" bulat tetap ada.
  - **Teks overlay dipertahankan**: di acuan, mengetik di kotak overlay langsung mengosongkan kembali pencarian (bug `handleShowMap`). Rendara meneruskan teks tersebut ke pencarian peta.
  - Filter & pencarian dilakukan di klien atas data `/peta/data` (sama seperti acuan, tanpa debounce); endpoint server dan filternya tidak diubah.
  - Bottom sheet hanya bisa diseret dari *handle*/header agar daftar tetap bisa digulir.
  - State peta dipersist di `localStorage['rendara-map-storage']` (padanan zustand `persist`), kecuali `isFullscreen` agar halaman tidak terkunci layar penuh saat dimuat ulang.
- **Dampak**: Tampilan identik, fitur jarak/geolokasi Rendara tetap berfungsi.

---

### DEC-019: Struktur Landing & Halaman Turunan Mengikuti Acuan
- **Konteks**: Landing lama (hero gelap + form tanggal, banner, keunggulan, armada unggulan, cara sewa, info harga, FAQ, CTA) tidak memiliki padanan di acuan.
- **Keputusan**:
  - Landing = Hero → About (3 baris zig-zag: Mobil, Motor, ajakan gabung mitra + cara kerja ringkas 3 langkah) → Peta (`x-map.section`) → "Ada apa aja sih di sekitarku ?" (pil mitra pilihan, harga mulai menggantikan rating) → FAQ ringkas (gaya pil, diminta brief) → Footer hitam. Landing **tanpa navbar** seperti acuan; elemen lama (banner amber, kartu keunggulan, form tanggal hero, tombol WhatsApp melayang) dihapus.
  - Wordmark tetap **RENDARA** kapital (identitas Rendara) dengan ikon mark hitam baru (mobil di kotak membulat, turunan logo lama) — berfungsi seperti ikon di samping wordmark acuan. Favicon SVG memakai mark yang sama.
  - Foto acuan (UMKM) tidak disalin; hero & About memakai ilustrasi SVG peta/kendaraan buatan sendiri di `public/images/landing/`.
  - Ajakan gabung mitra mengarah ke WhatsApp admin (tidak ada pendaftaran mitra mandiri, sesuai aturan).
  - Halaman turunan (`/armada`, `/armada/{id}`, `/mitra/{slug}`, booking, pembayaran, cek booking) memakai nav putih sticky acuan halaman detail, judul `text-4xl lg:text-5xl font-bold`, kartu `rounded-3xl border-gray-100 shadow-sm`, input `rounded-xl`, tombol kapsul hitam. `/mitra/{slug}` dibangun ulang mengikuti tata letak `umkm-detail-client.tsx` (foto, badge, judul, status, jam per hari dengan hari ini `bg-gray-900`, kartu kontak sticky, rekening mitra).
  - Chip peta di < 640 px digulir horizontal dalam satu baris (acuan membungkus; Rendara punya 10 chip sehingga bungkus akan memakan 3 baris).
- **Dampak**: Seluruh situs publik memakai satu sistem visual; Filament admin tidak diubah.

---

### DEC-020: Penyesuaian Pasca-Perbandingan Visual
- **Konteks**: Perbandingan berdampingan dengan acuan menemukan beberapa detail perilaku dan satu fitur Rendara yang hilang di port awal.
- **Keputusan**:
  - **Lebar daftar**: viewport `ScrollArea` radix di acuan memakai `display: table`, sehingga daftar melebar mengikuti konten terlebar (chevron dan `pr-10` detail bisa terpotong). Rendara meniru mekanismenya (`table min-w-full` + `overflow-x-hidden`), bukan hasil piksel tertentu.
  - **Chip "Tanggal"** ditambahkan di depan chip lain (gaya chip acuan) agar filter ketersediaan tanggal peta lama (`fn_partners_with_availability`) tetap tersedia; panel kecil berisi tanggal mulai/selesai.
  - **Bottom sheet "full"** dibatasi 92% tinggi kotak peta. Di acuan, 92% tinggi viewport melebihi kotak 90vh sehingga handle dan tombol tutup terpotong dan sheet tidak bisa diturunkan.
  - Acuan di 390 px memiliki overflow horizontal (foto hero & sheet); Rendara sengaja tidak meniru ini (`overflow-x-clip` pada section About untuk elemen *reveal*).
  - Peringatan `heading-order` Lighthouse diperbaiki (wordmark footer bukan heading).
- **Dampak**: Tampilan tetap mengikuti acuan; fitur filter tanggal dan kegunaan bottom sheet terjaga.

---

### DEC-021: Perbaikan Layar Penuh, Hero, dan Pengalaman Peta Mobile
- **Konteks**: Tombol "Layar Penuh" di landing tampak "pindah ke section bawah" dan tidak bisa diklik; hero terlalu banyak ruang kosong di atas dan terpotong di layar laptop; peta acuan belum dirancang untuk mobile.
- **Keputusan**:
  - **Layar penuh**: `z-0` pada section dihapus (membuat stacking context sehingga kotak `fixed` terkurung di bawah section berikutnya). Kotak dibungkus placeholder setinggi semula agar halaman tidak meloncat, dianimasikan dua tahap (fixed di posisi asal → 100vw×100dvh) dengan kurva acuan, `Esc` dan tombol Kembali perangkat keluar dari layar penuh, `overscroll-behavior` dikunci selama layar penuh.
  - **Hero**: konten dipusatkan vertikal dalam `min-h-svh`; ilustrasi dibatasi `calc(100svh - 14rem)`; wordmark rata atas ilustrasi dan tagline rata bawah; ukuran wordmark responsif (md 5xl → xl 8xl).
  - **Peta mobile (< 768 px)**:
    - Landing: menekan "Tampilkan Rental Terdekat" langsung membuka layar penuh; setelah keluar, peta inline dikunci dengan lapisan "Ketuk untuk menjelajah peta" sehingga gesture peta tidak menjebak scroll halaman. `/peta` mengisi layar di bawah nav.
    - Bottom sheet dihitung terhadap tinggi kotak: peek 184 px, setengah 55%, penuh = kotak − area pencarian (search & chip tetap terlihat). Bisa diseret dari mana saja (tinggi mengikuti jari 1:1, snap via kecepatan/jarak), ketuk handle/header untuk peek ⇄ setengah; daftar digulir biasa saat penuh. Backdrop gelap dihapus agar peta tetap bisa digeser; ketuk area kosong peta → sheet kembali peek.
    - Kontrol peta mengikuti tepi atas sheet; zoom +/- disembunyikan (pinch), tombol layar penuh pindah ke tumpukan kontrol.
    - Popover di atas pin disembunyikan; detail tampil di sheet. Area aman kamera memperhitungkan tinggi sheet sehingga pin terpilih selalu terlihat di atas sheet. Kanvas peta setinggi kotak (bukan 100vh) di < 1024 px agar perhitungan area aman tepat.
- **Dampak**: Desktop tetap identik dengan acuan; mobile menjadi pengalaman peta penuh yang mulus.

---

### DEC-022: Daftar di Bottom Sheet Tidak Lagi Melebar
- **Konteks**: Di mobile, sisi kanan bottom sheet tampak terpotong (badge Buka/Tutup, chevron, sisi kanan detail).
- **Keputusan**: Mekanisme lebar ala ScrollArea radix (`display: table`), posisi badge status `absolute left-66/86`, dan `pr-10` detail hanya berlaku di panel desktop (`lg:`). Di sheet (< 1024 px) baris daftar memakai flex biasa dengan `min-w-0`, harga menjadi satu teks yang bisa terpotong rapi, padding `px-4` di layar kecil, dan tooltip hover disembunyikan di layar sentuh. Tooltip alamat dipindah ke atas karena tooltip samping terpotong oleh panel.
- **Dampak**: Tidak ada elemen yang keluar dari sheet pada 360/390/820 px; tampilan panel desktop tetap sama dengan acuan.

---

### DEC-023: Audit Responsif Seluruh Halaman Publik
- **Konteks**: Beberapa elemen terpotong di perangkat kecil.
- **Keputusan** (diaudit pada 320, 360, 390, 414, 768, 820, 1024, 1280, 1440 px dan landscape 844×390):
  - Hero mobile tidak lagi meluberkan ilustrasi ke kanan (gaya acuan `-mr-40 w-[150%]`); kata "cari. jelajahi. temukan." dan ilustrasi berdampingan utuh dalam dua kolom, ukuran teks memakai `clamp()`.
  - Pagination `/armada` memakai view sendiri (`resources/views/vendor/pagination/tailwind.blade.php`) bergaya token dan dapat membungkus di 320 px; teks terjemahan Indonesia ditambahkan (`lang/id/pagination.php`) — sebelumnya tombol menampilkan kunci mentah `pagination.next`.
  - Nomor rekening di halaman pembayaran dapat membungkus bersama tombol Salin.
  - Tabel riwayat pembayaran & denda di cek booking berubah menjadi kartu bertumpuk (< 640 px) lewat kelas `.rd-table` + `data-label`.
  - Target sentuh minimal ±32 px (tautan Kembali, breadcrumb, tautan mitra, chip filter di mobile, tombol Salin); teks 10 px dinaikkan ke 12 px.
- **Dampak**: Tidak ada scroll horizontal maupun elemen terpotong di semua halaman publik pada lebar yang diuji; tampilan desktop tidak berubah.

---

### DEC-024: Komponen UI Interaktif — Dropdown, Dropdown Pencarian, Unggah, Tombol Submit
- **Konteks**: `<select>` bawaan peramban tidak bisa dicari, tidak bisa menampilkan grup/badge/harga, dan tampil berbeda di tiap perangkat; daftar 32 kendaraan di form booking sulit dipilih.
- **Keputusan**:
  - **`<x-ui.select>`** (`resources/views/components/ui/select.blade.php` + `resources/js/ui/select.js`): satu komponen untuk dropdown biasa dan dropdown pencarian (`searchable`). Fitur: grup ber-header lengket, badge tipe, harga/keterangan di kanan, sorot teks yang cocok (abaikan huruf besar & diakritik), tombol hapus (`clearable`), buka ke atas bila ruang bawah sempit, bottom sheet di < 640 px dengan latar & kunci scroll. Keyboard penuh (↑ ↓ Home End Enter Esc Tab, ketik huruf untuk melompat; di mode pencarian ketikan langsung masuk ke kotak cari) dan ARIA combobox/listbox (`aria-expanded`, `aria-controls`, `aria-activedescendant`, `aria-selected`). Bekerja di form biasa (hidden input) dan di dalam komponen Alpine (`x-modelable` + `x-model`). Tanpa library tambahan.
  - Dipakai di filter `/armada` (tipe, mitra—bisa dicari, kategori—dikelompokkan Mobil/Motor, urutan; filter langsung diterapkan saat dipilih) dan form booking (kendaraan—dicari & dikelompokkan per mitra dengan badge dan harga; sopir—hanya milik mitra kendaraan terpilih, otomatis kosong bila memilih motor).
  - **Preset durasi** (1 hari, 2 hari, 3 hari, 1 minggu) di form booking.
  - **`<x-ui.file-drop>`**: unggah bukti transfer dengan seret & lepas, pratinjau, ganti/hapus, validasi tipe & ukuran 2 MB di klien (validasi server tetap).
  - **`<x-ui.submit>`**: status memuat + nonaktif saat submit (cegah booking/unggah ganda) di form booking, pembayaran, dan cek booking.
  - Atribut input yang tepat (`autocomplete`, `inputmode`, `pattern` NIK 16 digit) agar keyboard HP dan isian otomatis sesuai.
- **Dampak**: Nama field form tidak berubah sehingga validasi & test server tetap berlaku.

---

### DEC-025: Splash Pembuka dengan Serah-Terima ke Hero
- **Konteks**: Diminta splash screen bergerak yang menarik namun tidak menghambat.
- **Keputusan**:
  - **Kapan**: hanya kunjungan pertama per sesi tab (`sessionStorage['rd-splash']`) dan hanya di halaman pintu masuk `/` dan `/peta` (`@section('splash')`). Link langsung (booking, pembayaran, cek booking) tidak pernah terhalang. Dilewati total bila pengguna memilih *prefers-reduced-motion*.
  - **Tanpa kedip**: skrip mini di `<head>` menambahkan `html.rd-splash-on` sebelum render pertama; tanpa JS splash tidak tampil; failsafe 6 detik.
  - **Intro (CSS murni, ±1,45 dtk dari first paint)**: kotak logo *pop* → mobil melaju masuk ke kotak → huruf RENDARA naik bertahap → garis rute tergambar (mask + `stroke-dashoffset`) lalu pin jatuh memantul → tagline "cari. jelajahi. temukan.".
  - **Keluar (`resources/js/splash.js`, Web Animations API, tanpa library)**: menunggu font & gambar hero siap (maks 2,6 dtk). Di landing, wordmark dan logo splash dianimasikan (FLIP per elemen) tepat ke posisi wordmark & logo hero yang sedang terlihat (versi mobile atau desktop) sementara latar memudar; animasi masuk hero lain ditahan selama splash lalu diputar setelahnya. Di `/peta` tirai naik. Klik/ketuk/tombol apa pun melewati splash (±1 dtk).
  - Event `rendara:splash-landed` dan `rendara:splash-done` disediakan sebagai titik kait.
- **Dampak**: Sekali per sesi, ±2,3 dtk termasuk transisi; tidak ada scroll horizontal; tanpa dependensi baru.

---

### DEC-026: Deploy Gratis di Vercel (vercel-php) + Supabase
- **Konteks**: Dibutuhkan hosting gratis tanpa kartu kredit; Render/Koyeb meminta kartu. Vercel menyediakan dua jalur PHP: Container Runtime (resmi, masih Beta; biaya penyimpanan image belum jelas untuk Hobby) dan runtime komunitas `vercel-php`.
- **Keputusan**:
  - Memakai `vercel-php@0.8.0` (PHP 8.4, sama dengan pengembangan) di region `sin1`, satu function `api/index.php`, `public/` sebagai output statis, rewrite selain berkas statis ke function.
  - `api/index.php` mengisi default serverless (storage, view terkompilasi, dan cache bootstrap di `/tmp`; log ke stderr; session/cache di database; pooler-friendly `DB_EMULATE_PREPARES`) yang tetap bisa ditimpa dashboard, serta melayani `public/build` dengan `Cache-Control` agar disimpan CDN. Front controller `public/index.php` dan `.htaccess` dikecualikan dari unggahan agar tidak tersaji sebagai berkas statis.
  - Aset Vite dibangun di dalam builder lewat script composer `vercel` (`npm ci` → `npm run build` → hapus `node_modules`) sehingga manifest ikut di function.
  - Disk **media** baru (bucket publik Supabase) untuk foto kendaraan/mitra; URL dibuat lewat accessor model (`photo_url`, `logo_url`, `cover_url`) dan unggahan Filament memakai disk yang sama. Bukti transfer tetap di bucket privat (signed URL).
  - `TRUSTED_PROXIES` dan `URL::forceScheme('https')` (produksi ber-HTTPS) agar URL benar di belakang proxy.
  - Endpoint `/cron/expire-pending` menerima `Authorization: Bearer` (format Vercel Cron, `CRON_SECRET`); nilai default token yang tertulis di repo dihapus sehingga endpoint menolak bila token tidak diatur.
  - Migrasi dijalankan dari laptop lewat session pooler, bukan saat deploy.
- **Dampak**: Deploy cukup push ke GitHub. Batasan: cold start, filesystem tidak permanen, cron Hobby 1×/hari (ditambah cron-job.org), unggahan sementara Livewire bergantung pada instance yang sama.

---

### DEC-027: `DB_DISABLE_PREPARES` Menggantikan Emulasi Prepared Statement
- **Konteks**: Di Vercel, beranda gagal dengan `SQLSTATE[42883]: operator does not exist: boolean = integer` (`where "is_active" = 1`). Laravel mengubah boolean menjadi integer sebelum diikat; dengan `PDO::ATTR_EMULATE_PREPARES` nilai itu ditempel langsung ke SQL sehingga PostgreSQL menolak. Bug dapat direproduksi lokal (hampir seluruh test gagal dengan emulasi aktif).
- **Keputusan**: Untuk pooler mode transaksi (Supabase port 6543) dipakai `Pdo\Pgsql::ATTR_DISABLE_PREPARES` lewat `DB_DISABLE_PREPARES=true` (default di `api/index.php`). Query tetap berparameter dan tipenya ditentukan server, tetapi tanpa *named prepared statement* yang tidak didukung pooler. `DB_EMULATE_PREPARES` tidak lagi dipakai. Ditambah test regresi koneksi bermode pooler. Amandemen atas DEC-026 dan PRD bagian 11.
- **Dampak**: Seluruh test lulus dengan opsi ini; kueri boolean berjalan di pooler transaksi.

---

### DEC-028: Jam Operasional Terstruktur (`App\Casts\OpeningHours`)
- **Konteks**: Di production, mitra yang jam operasionalnya diisi lewat form admin (KeyValue teks bebas) selalu tampil **Tutup**. Pembaca lama hanya mengerti kunci hari huruf kecil (`senin`) dan format `HH:MM - HH:MM`, sehingga `Senin`, `24 jam`, `8:00 - 20:00`, atau `08.00 - 20.00` (di peta) dianggap tutup. Selain itu, data seeder `{open, close}` tidak bisa diedit dengan benar oleh KeyValue, jam lewat tengah malam tidak didukung, dan status di peta memakai jam perangkat pengunjung, bukan WIB.
- **Keputusan**:
  - Satu cast `App\Casts\OpeningHours` (direktori standar `make:cast`) menjadi satu-satunya pembaca/penulis kolom `partners.opening_hours`. Bentuk tersimpan selalu tujuh hari `{open, close, closed, all_day}`; masukan lama tetap dibaca (huruf kapital/singkatan hari, "24 jam", "Tutup", pemisah titik/en dash/"s/d", jam satu digit, detik).
  - Status buka dihitung dalam WIB, jam tutup eksklusif, dan jam tutup < jam buka berarti buka melewati tengah malam. Logika yang sama dipakai di JS peta (`map-utils.js`, `Intl` zona `Asia/Jakarta`).
  - Form admin diganti per hari: mode (Jam tertentu / Buka 24 jam / Tutup) + pemilih jam, validasi jam buka ≠ jam tutup, dan aksi "Samakan semua hari".
  - Migrasi `normalize_partner_opening_hours` merapikan data yang sudah tersimpan.
- **Dampak**: Admin tidak bisa lagi salah format; data lama langsung terbaca benar meski migrasi belum dijalankan. Test unit untuk semua format dan kasus tengah malam, plus test form admin, data peta, dan migrasi.

---

### DEC-029: Normalisasi Input Bebas di Semua Form
- **Konteks**: Setelah DEC-028, form lain diaudit untuk pola yang sama: isian bebas yang dibaca kode dengan format kaku sehingga salah **tanpa pesan error**.
  - Nominal Rupiah (`numeric()` = `<input type="number">`): "350.000" terbaca 350, sehingga tarif/biaya/denda tersimpan seribu kali lebih kecil. Odometer "12.345" juga gagal disimpan ke kolom integer.
  - Nominal bukti transfer di form publik mengalami masalah yang sama.
  - WhatsApp mitra "0812-…" menghasilkan tautan wa.me rusak (butuh 62…); Instagram berupa URL menghasilkan tautan ganda.
  - Plat "b1234abc" lolos aturan UNIQUE walau sama dengan "B 1234 ABC"; slug berspasi/kapital lolos; NIK berhuruf lolos.
- **Keputusan**:
  - Komponen `ThousandsInput` (Filament) untuk semua nominal Rupiah & odometer: tampil bertitik ribuan saat mengetik, titik dibuang sebelum validasi & simpan.
  - Form bukti transfer publik memakai input teks bertitik ribuan; server menormalkan nominal (pecahan 1–2 digit = sen, titik 3 digit = ribuan).
  - Cast `WhatsappNumber` (→ 62…), `InstagramHandle` (→ username tanpa @), `PlateNumber` (→ "B 1234 ABC") di model, dipakai juga untuk validasi form sebelum cek UNIQUE. Nomor WA dari `.env` ikut dinormalkan.
  - Slug mitra/kategori dirapikan otomatis (`Str::slug`) dan slug kategori dicek unik per tipe; NIK wajib 16 digit angka (spasi dibuang); nomor HP publik divalidasi.
  - Migrasi `normalize_partner_contacts_and_plate_numbers` merapikan data lama (plat yang bentrok setelah dirapikan dibiarkan).
- **Dampak**: Isian gaya Indonesia diterima apa adanya dan tersimpan benar; isian yang tidak bisa dipakai ditolak dengan pesan jelas. Test unit + feature untuk tiap kasus.

---

### DEC-030: Menu Laporan — Function PostgreSQL, PDF di Browser, Excel via OpenSpout
- **Konteks**: Dosen meminta fitur Laporan. Acuan UX dari proyek lain (wanschool) memakai panel filter + pratinjau PDF di iframe, dengan PDF dibuat backend lewat antrean job. Rendara berjalan di Vercel tanpa worker antrean, batas 30 detik dan respons 4,5 MB; pembuat PDF berbasis Chrome tidak bisa jalan di runtime PHP Vercel, dan dompdf berat untuk tabel panjang.
- **Keputusan**:
  - Enam laporan (Pendapatan, Transaksi Sewa, Piutang, Utilisasi Armada, Denda & Perawatan, Kinerja Mitra), masing-masing satu function `fn_report_*(p_start, p_end, p_partner_id)` di PostgreSQL (CTE, `FILTER`, window function, irisan `daterange`, `LATERAL`, `GROUPING SETS`). Index FK pendukung ditambahkan.
  - Satu `Report::build()` di PHP adalah sumber tunggal: JSON pratinjau, PDF, pratinjau Excel (`sheet`), dan file .xlsx menulis data yang sama; lebar kolom juga dihitung sekali (`widths`). Test membaca ulang file .xlsx dan membandingkannya dengan JSON.
  - Filter mitra ditegakkan di query: `ReportFilters` selalu mengisi `p_partner_id` dengan mitra milik akun mitra, mengabaikan `partner_id` dari request.
  - PDF dibuat di browser (jsPDF + autotable, dimuat dinamis hanya saat dibutuhkan) sehingga server hanya menjalankan query; Excel ditulis server dengan OpenSpout (streaming). Pratinjau Excel berupa lembar bergaya spreadsheet dari `sheet` (maks. 500 baris data; file berisi semua baris). Di HP, PDF dibuka di tab baru.
  - Halaman Filament kustom memuat komponen Alpine lewat `x-load-src` (Vite entry dengan `preserveEntrySignatures: 'exports-only'`) dan CSS sendiri yang memakai variabel tema Filament (mode gelap ikut).
  - Dependensi baru (disetujui): `openspout/openspout`, `jspdf`, `jspdf-autotable` (semua MIT).
- **Dampak**: Tanpa antrean/worker; laporan tersaji dalam satu permintaan. Periode dibatasi 366 hari. Skrip demo `docs/demo/07_reports.sql`.
