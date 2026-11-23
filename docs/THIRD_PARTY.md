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

---

## 2. Antarmuka Pengguna & Frontend (UI / UX)

| Nama Pustaka / Komponen | Lisensi | Pemegang Hak Cipta / Pengembang | Tautan Resmi & Repositori | Keterangan / Fungsi |
|---|---|---|---|---|
| **Tailwind CSS (v3.4.x)** | MIT License | Tailwind Labs Inc. | [tailwindcss.com](https://tailwindcss.com) / [github.com/tailwindlabs/tailwindcss](https://github.com/tailwindlabs/tailwindcss) | Utility-first CSS framework untuk styling responsif situs publik. |
| **Alpine.js (v3.x)** | MIT License | Caleb Porzio | [alpinejs.dev](https://alpinejs.dev) / [github.com/alpinejs/alpine](https://github.com/alpinejs/alpine) | Framework JavaScript reaktif ringan untuk kalkulator booking langsung dan accordion FAQ. |
| **Vite (v8.x)** | MIT License | Evan You & Vite Contributors | [vitejs.dev](https://vitejs.dev) | Frontend build tool dan asset bundler ultra-cepat. |
| **Leaflet (v1.9.4)** | BSD 2-Clause License | Volodymyr Agafonkin & Leaflet Contributors | [leafletjs.com](https://leafletjs.com) / [github.com/Leaflet/Leaflet](https://github.com/Leaflet/Leaflet) | Pustaka JavaScript interaktif untuk visualisasi peta, marker layer, dan navigasi geospasial. |
| **OpenStreetMap Tiles** | ODbL / CC BY-SA 2.0 | OpenStreetMap Foundation & Contributors | [openstreetmap.org](https://www.openstreetmap.org) | Sumber peta ubin (tile layer) publik terbuka untuk render geospasial. |
| **Heroicons** | MIT License | Tailwind Labs Inc. | [heroicons.com](https://heroicons.com) | Koleksi ikon SVG antarmuka (Outline & Solid). |
| **Plus Jakarta Sans Font** | SIL Open Font License 1.1 (OFL) | Gumpita Rahayu, Tokotype | [github.com/tokotype/PlusJakartaSans](https://github.com/tokotype/PlusJakartaSans) | Tipografi geometric sans-serif modern untuk antarmuka web. |

---

## 3. Pengujian & Kualitas Kode (Testing & QA)

| Nama Pustaka / Komponen | Lisensi | Pemegang Hak Cipta / Pengembang | Tautan Resmi & Repositori | Keterangan / Fungsi |
|---|---|---|---|---|
| **Pest PHP (v4.x)** | MIT License | Nuno Maduro | [pestphp.com](https://pestphp.com) / [github.com/pestphp/pest](https://github.com/pestphp/pest) | Testing framework berbasis BDD/TDD untuk pengujian fitur end-to-end. |
| **PHPUnit (v12.x)** | BSD 3-Clause | Sebastian Bergmann | [phpunit.de](https://phpunit.de) | Unit testing engine pondasi. |
| **Laravel Pint (v1.x)** | MIT License | Taylor Otwell & Laravel LLC | [github.com/laravel/pint](https://github.com/laravel/pint) | Linter dan code formatter berbasis standar PSR-12. |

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

adalah **KARYA ASLI (ORISINAL)** yang dirancang dan diimplementasikan secara mandiri oleh tim pengembang Rendara, bebas dari plagiasi kode proprietary pihak ketiga.
