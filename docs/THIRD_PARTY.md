# Pernyataan Penggunaan Perangkat Lunak Pihak Ketiga (Third-Party Software Statement)

Dokumen ini disusun sebagai kelengkapan berkas pendaftaran **Hak Kekayaan Intelektual (HKI)** atas Ciptaan Program Komputer: **Sistem Rental Kendaraan "Rendara"**.

Seluruh komponen pihak ketiga, pustaka (*libraries*), kerangka kerja (*frameworks*), dan aset grafis/tipografi yang digunakan dalam pengembangan sistem ini berstatus sumber terbuka (*open source*) dengan lisensi permisif yang mengizinkan penggunaan, modifikasi, dan integrasi komersial/akademik.

---

## 1. Kerangka Kerja & Dependensi Inti (Core Frameworks)

| Nama Pustaka / Komponen | Lisensi | Pemegang Hak Cipta / Pengembang | Tautan Resmi & Repositori | Keterangan / Fungsi |
|---|---|---|---|---|
| **Laravel Framework (v12.x)** | MIT License | Taylor Otwell & Laravel LLC | [laravel.com](https://laravel.com) / [github.com/laravel/laravel](https://github.com/laravel/laravel) | Web application framework backend (MVC, routing, ORM Eloquent, database migrations). |
| **Filament Admin Panel (v3.3.x)** | MIT License | Dan Harrin & Filament Team | [filamentphp.com](https://filamentphp.com) / [github.com/filamentphp/filament](https://github.com/filamentphp/filament) | Administrative dashboard UI framework (Resources, Relations, Form & Table builders, Widgets). |
| **Livewire (v3.x)** | MIT License | Caleb Porzio & Livewire Core | [livewire.laravel.com](https://livewire.laravel.com) | Reactive server-driven component framework untuk Filament. |
| **PHP (v8.3+)** | PHP License 3.01 | The PHP Group | [php.net](https://www.php.net) | Bahasa pemrograman server-side inti. |
| **PostgreSQL (v16.x) & btree_gist** | PostgreSQL License | The PostgreSQL Global Development Group | [postgresql.org](https://www.postgresql.org) | RDBMS relasional utama dengan modul pengindeksan GIST dan fungsi lanjutan. |
| **OpenSpout (v4.33)** | MIT License | OpenSpout Contributors (fork Box Spout) | [github.com/openspout/openspout](https://github.com/openspout/openspout) | Menulis file Excel (.xlsx) laporan baris demi baris dengan memori rendah. |

---

## 2. Antarmuka Pengguna & Frontend (UI / UX)

| Nama Pustaka / Komponen | Lisensi | Pemegang Hak Cipta / Pengembang | Tautan Resmi & Repositori | Keterangan / Fungsi |
|---|---|---|---|---|
| **Tailwind CSS (v4.x)** | MIT License | Tailwind Labs Inc. | [tailwindcss.com](https://tailwindcss.com) / [github.com/tailwindlabs/tailwindcss](https://github.com/tailwindlabs/tailwindcss) | Utility-first CSS framework untuk styling responsif situs publik (token desain via `@theme`). |
| **Alpine.js (v3.x)** | MIT License | Caleb Porzio | [alpinejs.dev](https://alpinejs.dev) / [github.com/alpinejs/alpine](https://github.com/alpinejs/alpine) | Framework JavaScript reaktif ringan: peta mitra, dropdown pencarian, form booking, unggah berkas. |
| **Vite (v8.x) & laravel-vite-plugin** | MIT License | Evan You & Vite Contributors; Laravel LLC | [vitejs.dev](https://vitejs.dev) | Frontend build tool dan asset bundler (termasuk *code splitting* modul peta). |
| **OpenLayers (v10.7.0)** | BSD 2-Clause License | OpenLayers Contributors | [openlayers.org](https://openlayers.org) / [github.com/openlayers/openlayers](https://github.com/openlayers/openlayers) | Pustaka peta interaktif: layer tile, marker vektor, animasi kamera. |
| **Lucide Icons (v0.553)** | ISC License | Lucide Contributors | [lucide.dev](https://lucide.dev) / [github.com/lucide-icons/lucide](https://github.com/lucide-icons/lucide) | Path ikon SVG antarmuka dan glyph pin peta (dibangkitkan ke komponen `<x-lucide>`). |
| **Montserrat (Variable)** | SIL Open Font License 1.1 (OFL) | Julieta Ulanovsky & The Montserrat Project Authors | [github.com/JulietaUla/Montserrat](https://github.com/JulietaUla/Montserrat) | Tipografi utama situs publik. |
| **Fontsource (`@fontsource-variable/montserrat`)** | MIT License (paket); font OFL 1.1 | Fontsource Contributors | [fontsource.org](https://fontsource.org) | Distribusi berkas font woff2 untuk *self-hosting* (tanpa permintaan ke Google Fonts). |
| **jsPDF (v4.2)** | MIT License | James Hall, yWorks GmbH & Contributors | [github.com/parallax/jsPDF](https://github.com/parallax/jsPDF) | Membuat PDF laporan di browser (pratinjau & unduhan), dimuat hanya di halaman Laporan. |
| **jsPDF-AutoTable (v5.0)** | MIT License | Simon Bengtsson & Contributors | [github.com/simonbengtsson/jsPDF-AutoTable](https://github.com/simonbengtsson/jsPDF-AutoTable) | Tabel bertingkat halaman untuk PDF laporan. |

### 2.1 Layanan & Data Peta

| Layanan / Data | Ketentuan | Pemilik | Tautan | Keterangan |
|---|---|---|---|---|
| **Thunderforest Atlas (tile raster)** | Syarat layanan Thunderforest; wajib atribusi "Maps © Thunderforest" | Gravitystorm Limited | [thunderforest.com](https://www.thunderforest.com) / [terms](https://www.thunderforest.com/terms/) | Gaya peta utama. Kunci API dibaca dari `.env` (`THUNDERFOREST_API_KEY`); paket *Hobby Project* gratis, penggunaan komersial memerlukan paket berbayar. |
| **OpenStreetMap (data & tile standar)** | ODbL 1.0 (data); tile tunduk Tile Usage Policy | OpenStreetMap Foundation & Contributors | [openstreetmap.org/copyright](https://www.openstreetmap.org/copyright) | Sumber data di balik tile Thunderforest dan tile cadangan bila kunci tidak diisi. Atribusi "© OpenStreetMap contributors" ditampilkan di peta. |

---

## 3. Pengujian & Kualitas Kode (Testing & QA)

| Nama Pustaka / Komponen | Lisensi | Pemegang Hak Cipta / Pengembang | Tautan Resmi & Repositori | Keterangan / Fungsi |
|---|---|---|---|---|
| **Pest PHP (v4.x)** | MIT License | Nuno Maduro | [pestphp.com](https://pestphp.com) / [github.com/pestphp/pest](https://github.com/pestphp/pest) | Testing framework berbasis BDD/TDD untuk pengujian fitur end-to-end. |
| **PHPUnit (v12.x)** | BSD 3-Clause | Sebastian Bergmann | [phpunit.de](https://phpunit.de) | Unit testing engine pondasi. |
| **Laravel Pint (v1.x)** | MIT License | Taylor Otwell & Laravel LLC | [github.com/laravel/pint](https://github.com/laravel/pint) | Linter dan code formatter berbasis standar PSR-12. |
| **Laravel Boost (v2.x)** *(dev)* | MIT License | Laravel LLC | [github.com/laravel/boost](https://github.com/laravel/boost) | Pedoman & alat bantu pengembangan berbantuan AI (hanya lingkungan pengembangan, tidak ikut produksi). |

---

## 4. Infrastruktur & Kontainerisasi (Deployment)

| Nama Komponen | Lisensi | Pemegang Hak Cipta / Pengembang | Tautan Resmi & Repositori | Keterangan / Fungsi |
|---|---|---|---|---|
| **Docker Engine & Compose** | Apache License 2.0 | Docker Inc. | [docker.com](https://www.docker.com) | Platform kontainerisasi aplikasi multi-stage. |
| **Nginx (v1.26.x)** | 2-clause BSD-like | Igor Sysoev / Nginx Software Inc. | [nginx.org](https://nginx.org) | Web server dan reverse proxy berkinerja tinggi. |
| **Alpine Linux** | GPL-2.0 & MIT components | Alpine Linux Development Team | [alpinelinux.org](https://alpinelinux.org) | Distribusi Linux ultra-ringan dan aman untuk base image kontainer. |
| **Supervisor** | BSD-derived (ZPL 2.1) | Agendaless Consulting | [supervisord.org](http://supervisord.org) | Process control system pengelola Nginx dan PHP-FPM dalam satu kontainer. |

---

## 5. Pernyataan Orisinalitas Kode Ciptaan (Statement of Originality)

Pihak pengembang menyatakan bahwa seluruh logika bisnis spesifik pada direktori:
- `app/Actions/` (Logika reservasi, pembayaran, denda, dan verifikasi)
- `app/Enums/` (Status domain kendaraan, rental, dan pembayaran)
- `app/Models/` (Relasi dan lingkup kueri ketersediaan)
- `app/Policies/` (Kontrol otorisasi multi-peran Admin dan Staff)
- `app/Http/Controllers/` & `app/Http/Requests/` (Alur situs publik dan validasi transaksi)
- `app/Filament/` (Konfigurasi panel admin, relation managers, dan analitik)
- `database/migrations/` (Definisi DDL, exclusion constraint `btree_gist`, stored functions, triggers otomatis, dan view pelaporan)
- `resources/views/` (Komponen antarmuka Blade kustom)
- `resources/js/` (Logika peta, dropdown pencarian, splash, animasi)
- `resources/css/app.css` (Token desain & animasi)

adalah **KARYA ASLI (ORISINAL)** yang dirancang dan diimplementasikan secara mandiri oleh tim pengembang Rendara, bebas dari plagiasi kode proprietary pihak ketiga.

### 5.1 Catatan Asal Desain Antarmuka

- Tata letak dan perilaku halaman peta serta landing diadaptasi dari proyek **`wia-umkm` milik pengembang yang sama** (bukan pihak ketiga), lalu ditulis ulang dari React/Next.js ke Blade + Alpine.js. Spesifikasi acuan tercatat di `docs/fidelity/SPEC.md`; penyesuaian dicatat di `docs/DECISIONS.md` (DEC-016 s.d. DEC-025).
- Tidak ada data, foto, nama, maupun logo UMKM dari proyek acuan yang disalin ke Rendara.
- Ilustrasi landing (`public/images/landing/*.svg`), logo/mark Rendara, placeholder, dan pin peta (`resources/images/pins/*.svg`, bentuk tetes diadaptasi dari proyek acuan dengan glyph Lucide) dibuat khusus untuk Rendara.
