-- ============================================================================
-- Skenario Demo 02: Tingkat Isolasi Transaksi & Penguncian Baris (Row Locking)
-- Sistem Rental Kendaraan Rendara
-- ============================================================================
-- Deskripsi:
-- Skrip ini mendemonstrasikan proteksi konkurensi data tingkat tinggi menggunakan
-- mekanisme SELECT ... FOR UPDATE dan isolasi transaksi READ COMMITTED.
-- Kunci baris (pessimistic locking) memastikan kendaraan yang sedang dalam
-- proses kalkulasi atau verifikasi tidak diubah oleh proses paralel lain.
-- ============================================================================

-- Langkah 1: Sesi A memulai transaksi dan mengunci baris kendaraan
BEGIN;

-- Ambil dan kunci baris kendaraan untuk operasi eksklusif
SELECT id, brand, model, plate_number, daily_rate, status
FROM vehicles
WHERE id = (SELECT id FROM vehicles WHERE status = 'available' LIMIT 1)
FOR UPDATE;

-- Simulasikan proses aplikasi sedang memvalidasi data pelanggan atau pembayaran...
-- (Pada sesi PostgreSQL lain yang membuka SELECT ... FOR UPDATE pada ID yang sama,
-- sesi tersebut akan terhenti sejenak (blocked) menunggu Sesi A selesai).

-- Periksa kunci aktif di pg_locks untuk kendaraan yang dikunci
SELECT 
    locktype, 
    relation::regclass AS table_name, 
    mode, 
    granted
FROM pg_locks
WHERE relation = 'vehicles'::regclass;

-- Sesi A menyelesaikan transaksi
COMMIT;

-- ============================================================================
-- Pengujian Tingkat Isolasi REPEATABLE READ untuk Pelaporan Neraca Rental
-- ============================================================================

-- Dalam pelaporan audit keuangan, transaksi dijalankan dengan tingkat isolasi
-- REPEATABLE READ untuk memastikan konsistensi snapshot data (menghindari non-repeatable read).
BEGIN TRANSACTION ISOLATION LEVEL REPEATABLE READ;

-- Snapshot agregat keuangan sebelum mutasi
SELECT 
    COUNT(*) AS total_rentals,
    SUM(total_amount) AS total_penjualan
FROM rentals;

-- Transaksi membaca view neraca v_rental_balance secara konsisten
SELECT * FROM v_rental_balance LIMIT 5;

COMMIT;
