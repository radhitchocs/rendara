# Entity-Relationship Diagram (ERD) - Sistem Rental Kendaraan Rendara

Dokumen ini memuat diagram relasi entitas basis data serta penjelasan integritas referensial dan kendala lanjutan (*advanced constraints*) yang diterapkan pada sistem **Rendara** sebagai platform agregator / marketplace rental kendaraan multi-mitra (Mobil & Motor).

- Gambar siap tempel ke laporan:
  - **Bahasa Indonesia** (untuk pembaca umum): [`erd-id.png`](erd-id.png) / [`erd-id.svg`](erd-id.svg) — nama tabel & kolom diterjemahkan, tipe data disederhanakan, ada daftar relasi dalam kalimat.
  - **Nama asli database**: [`erd.png`](erd.png) / [`erd.svg`](erd.svg) (vektor).
  - Keduanya dibuat dengan `python3 scripts/erd/build-erd.py` (tanpa dependensi); bila skema berubah, perbarui data di script itu lalu jalankan ulang.
- Detail tiap kolom, constraint, dan index: [`kamus-data.md`](kamus-data.md).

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
        timestamp created_at
        timestamp updated_at
    }

    USERS {
        bigint id PK
        bigint partner_id FK "nullable, RESTRICT"
        varchar name
        varchar email UK
        varchar password
        varchar role "admin, staff, partner (CHECK)"
        timestamp email_verified_at
        varchar remember_token
        timestamp created_at
        timestamp updated_at
    }

    CUSTOMERS {
        bigint id PK
        varchar name
        varchar phone
        varchar email
        char(16) nik UK
        varchar driver_license_no
        text address
        timestamp created_at
        timestamp updated_at
    }

    VEHICLE_CATEGORIES {
        bigint id PK
        varchar name
        varchar slug
        varchar type "car, motorcycle (CHECK, UNIQUE type, slug)"
        timestamp created_at
        timestamp updated_at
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
        timestamp created_at
        timestamp updated_at
    }

    DRIVERS {
        bigint id PK
        bigint partner_id FK "RESTRICT"
        varchar name
        varchar phone
        numeric(12_2) daily_fee
        boolean is_active
        timestamp created_at
        timestamp updated_at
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
        timestamp created_at
        timestamp updated_at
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
        timestamp created_at
        timestamp updated_at
    }

    PENALTIES {
        bigint id PK
        bigint rental_id FK
        varchar type "late, damage, fuel, other (CHECK)"
        numeric(12_2) amount
        text notes
        timestamp created_at
        timestamp updated_at
    }

    MAINTENANCES {
        bigint id PK
        bigint vehicle_id FK
        text description
        numeric(12_2) cost
        date started_at
        date finished_at
        timestamp created_at
        timestamp updated_at
    }

    PARTNERS |o--o{ USERS : "punya akun (peran mitra)"
    PARTNERS ||--o{ VEHICLES : "memiliki"
    PARTNERS ||--o{ DRIVERS : "mempekerjakan"
    VEHICLE_CATEGORIES ||--o{ VEHICLES : "mengelompokkan"
    CUSTOMERS ||--o{ RENTALS : "memesan"
    VEHICLES ||--o{ RENTALS : "disewa dalam"
    VEHICLES ||--o{ MAINTENANCES : "menjalani perawatan"
    DRIVERS |o--o{ RENTALS : "ditugaskan di"
    RENTALS ||--o{ PAYMENTS : "dibayar lewat"
    RENTALS ||--o{ PENALTIES : "dikenai"
    USERS |o--o{ PAYMENTS : "memverifikasi"
```

---

## 2. Skema Relasi

Notasi: **garis bawah** = primary key, `#` = foreign key.

| Relasi | Atribut |
|---|---|
| PARTNERS | (<u>id</u>, name, slug, description, address, latitude, longitude, phone, whatsapp, instagram, logo_path, cover_path, opening_hours, bank_name, bank_account_no, bank_account_holder, is_active, created_at, updated_at) |
| USERS | (<u>id</u>, name, email, email_verified_at, password, role, #partner_id, remember_token, created_at, updated_at) |
| CUSTOMERS | (<u>id</u>, name, phone, email, nik, driver_license_no, address, created_at, updated_at) |
| VEHICLE_CATEGORIES | (<u>id</u>, type, name, slug, created_at, updated_at) |
| VEHICLES | (<u>id</u>, #partner_id, #category_id, plate_number, brand, model, year, transmission, seats, fuel_type, daily_rate, status, photo_path, description, created_at, updated_at) |
| DRIVERS | (<u>id</u>, #partner_id, name, phone, daily_fee, is_active, created_at, updated_at) |
| RENTALS | (<u>id</u>, booking_code, #customer_id, #vehicle_id, #driver_id, start_date, end_date, returned_at, status, daily_rate_snapshot, driver_fee_snapshot, total_amount, odometer_start, odometer_end, notes, expires_at, created_at, updated_at) |
| PAYMENTS | (<u>id</u>, #rental_id, type, amount, method, sender_name, proof_path, status, #verified_by, verified_at, rejection_note, created_at, updated_at) |
| PENALTIES | (<u>id</u>, #rental_id, type, amount, notes, created_at, updated_at) |
| MAINTENANCES | (<u>id</u>, #vehicle_id, description, cost, started_at, finished_at, created_at, updated_at) |

Kunci kandidat (UNIQUE): `partners.slug`, `users.email`, `customers.nik`, `vehicle_categories(type, slug)`, `vehicles.plate_number`, `rentals.booking_code`.

---

## 3. Views dan Agregasi PostgreSQL

Selain tabel fisik di atas, skema basis data menyertakan 3 view teroptimasi:

### 3.1 View `v_partner_map`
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

### 3.2 View `v_monthly_revenue`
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

### 3.3 View `v_rental_balance`
Menyajikan neraca keuangan per pemesanan secara real-time (tagihan pokok + denda - pembayaran terverifikasi).

---

## 4. Fitur PostgreSQL Tingkat Lanjut

### 4.1 Geospasial Haversine Murni
1. `fn_distance_km(lat1, lng1, lat2, lng2) RETURNS numeric`:
   Menghitung jarak geodesic lingkaran besar (Great-circle distance) berbasis radius bumi 6.371 km tanpa memerlukan ekstensi PostGIS berbayar/berat.
2. `fn_partners_nearby(p_lat, p_lng, p_radius_km) RETURNS TABLE (partner_id bigint, distance_km numeric)`:
   Mencari mitra aktif dalam radius `p_radius_km`, diurutkan secara efisien dari jarak terdekat.

### 4.2 Exclusion Constraint Menggunakan `btree_gist`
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

### 4.3 Validasi Integritas Multi-Mitra (Triggers)
1. `trg_rentals_validate_partner_and_type`:
   - Menolak penugasan sopir untuk kendaraan berjenis motor (`type = 'motorcycle'`).
   - Memastikan sopir yang dipilih berasal dari mitra yang sama dengan pemilik armada kendaraan (`driver.partner_id = vehicle.partner_id`).
2. `trg_rentals_sync_vehicle_status`:
   - Mengubah status kendaraan ke `rented` saat rental aktif, dan kembali ke `available` saat selesai atau dibatalkan.
3. `trg_rentals_late_penalty`:
   - Menghitung denda otomatis (150% dari tarif harian sewa per hari keterlambatan) saat tanggal pengembalian `returned_at` melebihi `end_date`.
4. `trg_maintenances_sync_vehicle_status`:
   - Mengunci status kendaraan ke `maintenance` selama proses perawatan belum selesai.
