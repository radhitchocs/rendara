# Entity-Relationship Diagram (ERD) - Sistem Rental Kendaraan Rendara

Dokumen ini memuat diagram relasi entitas basis data serta penjelasan integritas referensial dan kendala lanjutan (advanced constraints) yang diterapkan pada sistem **Rendara**.

---

## 1. Diagram ERD (Mermaid)

```mermaid
erDiagram
    USERS {
        bigint id PK
        varchar name
        varchar email UK
        varchar password
        varchar role "admin, staff (CHECK)"
        timestamptz email_verified_at
        timestamptz created_at
        timestamptz updated_at
    }

    CUSTOMERS {
        bigint id PK
        varchar name
        varchar phone
        varchar email
        char(16) nik UK
        varchar driver_license_no
        text address
        timestamptz created_at
        timestamptz updated_at
    }

    VEHICLE_CATEGORIES {
        bigint id PK
        varchar name UK
        varchar slug UK
        timestamptz created_at
        timestamptz updated_at
    }

    VEHICLES {
        bigint id PK
        bigint category_id FK
        varchar plate_number UK
        varchar brand
        varchar model
        smallint year
        varchar transmission "manual, automatic (CHECK)"
        smallint seats
        varchar fuel_type
        numeric(12_2) daily_rate
        varchar status "available, rented, maintenance (CHECK)"
        varchar photo_path
        text description
        timestamptz created_at
        timestamptz updated_at
    }

    DRIVERS {
        bigint id PK
        varchar name
        varchar phone
        numeric(12_2) daily_fee
        boolean is_active
        timestamptz created_at
        timestamptz updated_at
    }

    RENTALS {
        bigint id PK
        varchar booking_code UK
        bigint customer_id FK
        bigint vehicle_id FK
        bigint driver_id FK
        date start_date
        date end_date
        timestamptz returned_at
        varchar status "pending_payment, awaiting_verification, confirmed, active, completed, cancelled (CHECK)"
        numeric(12_2) daily_rate_snapshot
        numeric(12_2) driver_fee_snapshot
        numeric(12_2) total_amount
        integer odometer_start
        integer odometer_end
        text notes
        timestamptz expires_at
        timestamptz created_at
        timestamptz updated_at
    }

    PAYMENTS {
        bigint id PK
        bigint rental_id FK
        varchar type "dp, full, penalty (CHECK)"
        numeric(12_2) amount
        varchar method "transfer (CHECK)"
        varchar sender_name
        varchar proof_path
        varchar status "pending, verified, rejected (CHECK)"
        bigint verified_by FK
        timestamptz verified_at
        text rejection_note
        timestamptz created_at
        timestamptz updated_at
    }

    PENALTIES {
        bigint id PK
        bigint rental_id FK
        varchar type "late, damage, fuel, other (CHECK)"
        numeric(12_2) amount
        text notes
        timestamptz created_at
        timestamptz updated_at
    }

    MAINTENANCES {
        bigint id PK
        bigint vehicle_id FK
        text description
        numeric(12_2) cost
        date started_at
        date finished_at
        timestamptz created_at
        timestamptz updated_at
    }

    VEHICLE_CATEGORIES ||--o{ VEHICLES : "has many"
    CUSTOMERS ||--o{ RENTALS : "places"
    VEHICLES ||--o{ RENTALS : "is rented in"
    VEHICLES ||--o{ MAINTENANCES : "undergoes"
    DRIVERS ||--o{ RENTALS : "assigned to"
    RENTALS ||--o{ PAYMENTS : "contains"
    RENTALS ||--o{ PENALTIES : "incurs"
    USERS ||--o{ PAYMENTS : "verifies"
```

---

## 2. Views dan Agregasi PostgreSQL

Selain 9 tabel fisik di atas, skema basis data menyertakan 2 view teroptimasi:

### 2.1 View `v_monthly_revenue`
Menyajikan pendapatan bulanan yang telah diverifikasi (`payments.status = 'verified'`) untuk analitik keuangan admin dan grafik widget Filament:
```sql
CREATE OR REPLACE VIEW v_monthly_revenue AS
SELECT
    TO_CHAR(COALESCE(verified_at, created_at), 'YYYY-MM') AS month,
    COUNT(*) AS total_transactions,
    COALESCE(SUM(amount), 0)::numeric(12,2) AS total_revenue
FROM payments
WHERE status = 'verified'
GROUP BY TO_CHAR(COALESCE(verified_at, created_at), 'YYYY-MM')
ORDER BY month DESC;
```

### 2.2 View `v_rental_balance`
Menyajikan neraca keuangan per pemesanan secara real-time, mengagregasikan biaya sewa pokok, total denda yang timbul, pembayaran yang telah diverifikasi, serta sisa kewajiban pembayaran:
```sql
CREATE OR REPLACE VIEW v_rental_balance AS
SELECT
    r.id AS rental_id,
    r.booking_code,
    r.total_amount,
    COALESCE(pen.total_penalty, 0)::numeric(12,2) AS total_penalty,
    (r.total_amount + COALESCE(pen.total_penalty, 0))::numeric(12,2) AS grand_total,
    COALESCE(pay.total_paid, 0)::numeric(12,2) AS total_paid,
    ((r.total_amount + COALESCE(pen.total_penalty, 0)) - COALESCE(pay.total_paid, 0))::numeric(12,2) AS balance_due
FROM rentals r
LEFT JOIN (
    SELECT rental_id, SUM(amount) AS total_penalty
    FROM penalties
    GROUP BY rental_id
) pen ON pen.rental_id = r.id
LEFT JOIN (
    SELECT rental_id, SUM(amount) AS total_paid
    FROM payments
    WHERE status = 'verified'
    GROUP BY rental_id
) pay ON pay.rental_id = r.id;
```

---

## 3. Fitur PostgreSQL Tingkat Lanjut

### 3.1 Exclusion Constraint Menggunakan `btree_gist`
Menolak tumpang tindih jadwal rental mobil dan sopir secara concurrency-safe di level kernel basis data:
```sql
-- Anti double-booking armada kendaraan
ALTER TABLE rentals ADD CONSTRAINT rentals_no_vehicle_overlap
EXCLUDE USING gist (
    vehicle_id WITH =,
    daterange(start_date, end_date, '[]') WITH &&
)
WHERE (status IN ('pending_payment', 'awaiting_verification', 'confirmed', 'active'));

-- Anti double-booking sopir
ALTER TABLE rentals ADD CONSTRAINT rentals_no_driver_overlap
EXCLUDE USING gist (
    driver_id WITH =,
    daterange(start_date, end_date, '[]') WITH &&
)
WHERE (driver_id IS NOT NULL AND status IN ('pending_payment', 'awaiting_verification', 'confirmed', 'active'));
```

### 3.2 Stored Functions
1. `fn_rental_days(p_start date, p_end date) RETURNS integer`: Menghitung durasi inklusif hari sewa.
2. `fn_calculate_total(p_vehicle_id bigint, p_driver_id bigint, p_start date, p_end date) RETURNS numeric`: Menghitung total biaya berbasis snapshot harga kendaraan dan sopir.
3. `fn_available_vehicles(p_start date, p_end date) RETURNS SETOF vehicles`: Mengembalikan kendaraan yang tidak sedang berstatus perawatan dan tidak memiliki jadwal bentrok pada rentang tanggal yang diminta.

### 3.3 Triggers
1. `trg_rentals_sync_vehicle_status`: Sinkronisasi status kendaraan (`rented` saat rental aktif, `available` saat selesai/dibatalkan).
2. `trg_rentals_late_penalty`: Menghitung dan menambahkan denda keterlambatan otomatis (150% dari tarif harian) ketika kendaraan dikembalikan melewati tanggal akhir sewa (`returned_at::date > end_date`).
3. `trg_maintenances_sync_vehicle_status`: Sinkronisasi status kendaraan ke `maintenance` saat jadwal perawatan dimulai, dan kembali ke `available` saat perawatan rampung (`finished_at IS NOT NULL`).
