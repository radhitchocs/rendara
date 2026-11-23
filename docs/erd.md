# Entity-Relationship Diagram (ERD) - Sistem Rental Kendaraan Rendara

Dokumen ini memuat diagram relasi entitas basis data serta penjelasan integritas referensial dan kendala lanjutan (*advanced constraints*) yang diterapkan pada sistem **Rendara** sebagai platform agregator / marketplace rental kendaraan multi-mitra (Mobil & Motor).

---

## 1. Diagram ERD (Mermaid)

```mermaid
erDiagram
    PARTNERS {
        bigint id PK
        varchar name
        varchar slug UK
        text description
        text address
        numeric(9_6) latitude "CHECK -90..90"
        numeric(9_6) longitude "CHECK -180..180"
        varchar phone
        varchar whatsapp
        varchar instagram
        varchar logo_path
        varchar cover_path
        jsonb opening_hours
        varchar bank_name
        varchar bank_account_no
        varchar bank_account_holder
        boolean is_active
        timestamptz created_at
        timestamptz updated_at
    }

    USERS {
        bigint id PK
        bigint partner_id FK "nullable, RESTRICT"
        varchar name
        varchar email UK
        varchar password
        varchar role "admin, staff, partner (CHECK)"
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
        varchar name
        varchar slug
        varchar type "car, motorcycle (CHECK, UNIQUE type, slug)"
        timestamptz created_at
        timestamptz updated_at
    }

    VEHICLES {
        bigint id PK
        bigint partner_id FK "RESTRICT"
        bigint category_id FK
        varchar plate_number UK
        varchar brand
        varchar model
        smallint year
        varchar transmission "manual, automatic (CHECK)"
        smallint seats "2 untuk motor"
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
        bigint partner_id FK "RESTRICT"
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
        bigint driver_id FK "nullable"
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

    PARTNERS ||--o{ USERS : "employs (role=partner)"
    PARTNERS ||--o{ VEHICLES : "owns"
    PARTNERS ||--o{ DRIVERS : "employs"
    VEHICLE_CATEGORIES ||--o{ VEHICLES : "categorizes"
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

Selain tabel fisik di atas, skema basis data menyertakan 3 view teroptimasi:

### 2.1 View `v_partner_map`
Mengagregasikan profil mitra, koordinat geospasial, jumlah mobil dan motor aktif (tidak dalam masa perawatan), serta batas tarif mulai harian:
```sql
CREATE OR REPLACE VIEW v_partner_map AS
SELECT
    p.id,
    p.slug,
    p.name,
    p.address,
    p.phone,
    p.whatsapp,
    p.instagram,
    p.opening_hours,
    p.latitude,
    p.longitude,
    p.logo_path,
    p.cover_path,
    COALESCE(c.cars_count, 0)::integer AS cars_count,
    COALESCE(m.motorcycles_count, 0)::integer AS motorcycles_count,
    c.min_daily_rate_car,
    m.min_daily_rate_motorcycle,
    LEAST(c.min_daily_rate_car, m.min_daily_rate_motorcycle) AS starting_price
FROM partners p
LEFT JOIN (...) c ON c.partner_id = p.id
LEFT JOIN (...) m ON m.partner_id = p.id
WHERE p.is_active = true;
```

### 2.2 View `v_monthly_revenue`
Menyajikan pendapatan bulanan yang telah diverifikasi (`payments.status = 'verified'`):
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

### 2.3 View `v_rental_balance`
Menyajikan neraca keuangan per pemesanan secara real-time (tagihan pokok + denda - pembayaran terverifikasi).

---

## 3. Fitur PostgreSQL Tingkat Lanjut

### 3.1 Geospasial Haversine Murni
1. `fn_distance_km(lat1, lng1, lat2, lng2) RETURNS numeric`:
   Menghitung jarak geodesic lingkaran besar (Great-circle distance) berbasis radius bumi 6.371 km tanpa memerlukan ekstensi PostGIS berbayar/berat.
2. `fn_partners_nearby(p_lat, p_lng, p_radius_km) RETURNS TABLE (partner_id bigint, distance_km numeric)`:
   Mencari mitra aktif dalam radius `p_radius_km`, diurutkan secara efisien dari jarak terdekat.

### 3.2 Exclusion Constraint Menggunakan `btree_gist`
Menolak tumpang tindih jadwal rental mobil, motor, dan sopir secara concurrency-safe di level kernel basis data:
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

### 3.3 Validasi Integritas Multi-Mitra (Triggers)
1. `trg_rentals_validate_partner_and_type`:
   - Menolak penugasan sopir untuk kendaraan berjenis motor (`type = 'motorcycle'`).
   - Memastikan sopir yang dipilih berasal dari mitra yang sama dengan pemilik armada kendaraan (`driver.partner_id = vehicle.partner_id`).
2. `trg_rentals_sync_vehicle_status`:
   - Mengubah status kendaraan ke `rented` saat rental aktif, dan kembali ke `available` saat selesai atau dibatalkan.
3. `trg_rentals_late_penalty`:
   - Menghitung denda otomatis (150% dari tarif harian sewa per hari keterlambatan) saat tanggal pengembalian `returned_at` melebihi `end_date`.
4. `trg_maintenances_sync_vehicle_status`:
   - Mengunci status kendaraan ke `maintenance` selama proses perawatan belum selesai.
