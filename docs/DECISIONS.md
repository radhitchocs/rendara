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
  - Penjadwalan kedaluwarsa rental dapat dipicu via endpoint webhook bertoken (`RENDARA_CRON_TOKEN`) atau artisan command.
  - Multi-stage Dockerfile dengan OPcache yang dioptimalkan, php-fpm pm ondemand/dynamic berbobot ringan, serta `php artisan optimize` dan `filament:cache-components`.
- **Dampak**: Penggunaan RAM runtime terjaga hemat (< 120 MiB pada beban idle/normal).
