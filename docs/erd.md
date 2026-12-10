# ERD — SIPinjam FIK

Gambar siap tempel: [`erd.png`](erd.png) · vektor [`erd.svg`](erd.svg). Detail tiap kolom, constraint, index, function, trigger, dan policy RLS ada di [`kamus-data.md`](kamus-data.md).

Dihasilkan dari skema database hasil migrasi:

```bash
python3 scripts/erd/build-erd.py        # skema → docs/erd.mmd (Mermaid)
node scripts/erd/render.mjs             # docs/erd.mmd → docs/erd.svg & docs/erd.png (Chrome)
python3 scripts/erd/build-kamus-data.py # skema → docs/kamus-data.md
```

## Kelompok entitas

| Kelompok | Tabel |
|---|---|
| Lokasi & pengelola | `units`, `buildings`, `floors` (denah `plan_json`), `rooms`, `facilities`, `room_facility` |
| Aset | `assets` (nomor seri), `asset_stocks` (berjumlah) |
| Akademik | `semesters`, `academic_calendar_exceptions`, `course_schedules` |
| Peminjaman | `bookings`, `booking_items`, `approvals`, `handovers`, `waitlists`, `penalty_points` |
| Perawatan | `maintenances` |
| Pengunci jadwal | `occupancies` — satu-satunya tabel dengan `EXCLUDE USING gist (resource_key WITH =, period WITH &&)`; diisi trigger dari jadwal kuliah, item peminjaman (ruang/aset), dan perawatan |
| Pendukung | `users`, `audit_logs`, `rule_settings` |

Kardinalitas: `||--o{` = tepat satu induk, nol atau banyak anak; `|o--o{` = FK boleh NULL (nol atau satu induk).

```mermaid
erDiagram
    UNITS {
        bigint id PK
        varchar code UK
        varchar name
        varchar type
        bigint parent_id FK
        timestamp created_at
        timestamp updated_at
    }
    USERS {
        bigint id PK
        varchar name
        varchar email UK
        timestamp email_verified_at
        varchar password
        varchar role
        varchar identity_number
        varchar phone
        timestamptz blocked_until
        varchar remember_token
        timestamp created_at
        timestamp updated_at
        bigint unit_id FK
    }
    BUILDINGS {
        bigint id PK
        varchar code UK
        varchar name
        varchar short_name
        text address
        time opens_at
        time closes_at
        boolean is_verified
        timestamp created_at
        timestamp updated_at
    }
    FLOORS {
        bigint id PK
        bigint building_id FK,UK
        smallint number UK
        varchar name
        jsonb plan_json
        timestamp created_at
        timestamp updated_at
    }
    ROOMS {
        bigint id PK
        bigint floor_id FK
        bigint unit_id FK
        varchar code UK
        varchar name
        varchar room_type
        integer capacity
        boolean is_bookable
        smallint approval_levels
        text description
        varchar photo_path
        boolean is_verified
        timestamp created_at
        timestamp updated_at
    }
    FACILITIES {
        bigint id PK
        varchar code UK
        varchar name
        varchar icon
        timestamp created_at
        timestamp updated_at
    }
    ROOM_FACILITY {
        bigint room_id PK,FK
        bigint facility_id PK,FK
        smallint quantity
    }
    ASSETS {
        bigint id PK
        bigint unit_id FK
        bigint room_id FK
        varchar code UK
        varchar name
        varchar category
        varchar brand
        varchar serial_number
        varchar status
        smallint approval_levels
        numeric estimated_value
        boolean is_bookable
        boolean is_verified
        text notes
        timestamp created_at
        timestamp updated_at
    }
    ASSET_STOCKS {
        bigint id PK
        bigint unit_id FK
        bigint room_id FK
        varchar code UK
        varchar name
        varchar category
        integer quantity
        varchar unit_label
        smallint approval_levels
        boolean is_verified
        timestamp created_at
        timestamp updated_at
    }
    SEMESTERS {
        bigint id PK
        varchar name
        date starts_on
        date ends_on
        boolean is_active
        timestamp created_at
        timestamp updated_at
    }
    ACADEMIC_CALENDAR_EXCEPTIONS {
        bigint id PK
        bigint semester_id FK
        varchar name
        varchar kind
        date starts_on
        date ends_on
        boolean blocks_courses
        timestamp created_at
        timestamp updated_at
    }
    COURSE_SCHEDULES {
        bigint id PK
        bigint semester_id FK
        bigint room_id FK
        varchar course_code
        varchar course_name
        varchar class_name
        varchar lecturer
        varchar study_program
        smallint day_of_week
        time starts_at
        time ends_at
        boolean is_verified
        timestamp created_at
        timestamp updated_at
    }
    BOOKINGS {
        bigint id PK
        varchar code UK
        bigint user_id FK
        bigint unit_id FK
        varchar purpose
        text description
        varchar organization
        integer participants
        varchar status
        smallint required_levels
        varchar letter_path
        timestamptz submitted_at
        timestamptz approved_at
        timestamptz cancelled_at
        text cancel_reason
        timestamptz expires_at
        timestamp created_at
        timestamp updated_at
        tstzrange period
    }
    BOOKING_ITEMS {
        bigint id PK
        bigint booking_id FK
        varchar item_type
        bigint room_id FK
        bigint asset_id FK
        bigint asset_stock_id FK
        integer quantity
        timestamp created_at
        timestamp updated_at
    }
    APPROVALS {
        bigint id PK
        bigint booking_id FK,UK
        smallint level UK
        varchar approver_role
        bigint approver_id FK
        varchar decision
        text note
        timestamptz decided_at
        timestamp created_at
        timestamp updated_at
    }
    HANDOVERS {
        bigint id PK
        bigint booking_id FK,UK
        timestamptz checked_out_at
        bigint checked_out_by FK
        jsonb condition_out
        text notes_out
        varchar photo_out_path
        timestamptz checked_in_at
        bigint checked_in_by FK
        jsonb condition_in
        text notes_in
        varchar photo_in_path
        boolean is_damaged
        text damage_note
        integer late_minutes
        timestamp created_at
        timestamp updated_at
    }
    WAITLISTS {
        bigint id PK
        bigint booking_id FK,UK
        varchar status
        timestamptz promoted_at
        timestamp created_at
        timestamp updated_at
    }
    PENALTY_POINTS {
        bigint id PK
        bigint user_id FK
        bigint booking_id FK
        varchar reason
        smallint points
        text note
        bigint created_by FK
        timestamptz created_at
    }
    MAINTENANCES {
        bigint id PK
        bigint unit_id FK
        bigint room_id FK
        bigint asset_id FK
        varchar title
        text description
        numeric cost
        varchar status
        bigint created_by FK
        timestamp created_at
        timestamp updated_at
        tstzrange period
    }
    OCCUPANCIES {
        bigint id PK
        varchar resource_key
        bigint room_id FK
        bigint asset_id FK
        varchar source_type
        bigint course_schedule_id FK
        bigint booking_item_id FK
        bigint booking_id FK
        bigint maintenance_id FK
        varchar state
        varchar label
        timestamptz created_at
        tstzrange period
    }
    AUDIT_LOGS {
        bigint id PK
        varchar table_name
        bigint record_id
        varchar action
        varchar old_status
        varchar new_status
        jsonb changes
        bigint actor_id
        timestamptz created_at
    }
    RULE_SETTINGS {
        varchar key PK
        integer value
        varchar description
    }
    SEMESTERS |o--o{ ACADEMIC_CALENDAR_EXCEPTIONS : "semester_id"
    USERS |o--o{ APPROVALS : "approver_id"
    BOOKINGS ||--o{ APPROVALS : "booking_id"
    ROOMS |o--o{ ASSET_STOCKS : "room_id"
    UNITS ||--o{ ASSET_STOCKS : "unit_id"
    ROOMS |o--o{ ASSETS : "room_id"
    UNITS ||--o{ ASSETS : "unit_id"
    ASSETS |o--o{ BOOKING_ITEMS : "asset_id"
    ASSET_STOCKS |o--o{ BOOKING_ITEMS : "asset_stock_id"
    BOOKINGS ||--o{ BOOKING_ITEMS : "booking_id"
    ROOMS |o--o{ BOOKING_ITEMS : "room_id"
    UNITS ||--o{ BOOKINGS : "unit_id"
    USERS ||--o{ BOOKINGS : "user_id"
    ROOMS ||--o{ COURSE_SCHEDULES : "room_id"
    SEMESTERS ||--o{ COURSE_SCHEDULES : "semester_id"
    BUILDINGS ||--o{ FLOORS : "building_id"
    BOOKINGS ||--o{ HANDOVERS : "booking_id"
    USERS |o--o{ HANDOVERS : "checked_in_by"
    USERS |o--o{ HANDOVERS : "checked_out_by"
    ASSETS |o--o{ MAINTENANCES : "asset_id"
    USERS |o--o{ MAINTENANCES : "created_by"
    ROOMS |o--o{ MAINTENANCES : "room_id"
    UNITS ||--o{ MAINTENANCES : "unit_id"
    ASSETS |o--o{ OCCUPANCIES : "asset_id"
    BOOKINGS |o--o{ OCCUPANCIES : "booking_id"
    BOOKING_ITEMS |o--o{ OCCUPANCIES : "booking_item_id"
    COURSE_SCHEDULES |o--o{ OCCUPANCIES : "course_schedule_id"
    MAINTENANCES |o--o{ OCCUPANCIES : "maintenance_id"
    ROOMS |o--o{ OCCUPANCIES : "room_id"
    BOOKINGS |o--o{ PENALTY_POINTS : "booking_id"
    USERS |o--o{ PENALTY_POINTS : "created_by"
    USERS ||--o{ PENALTY_POINTS : "user_id"
    FACILITIES ||--o{ ROOM_FACILITY : "facility_id"
    ROOMS ||--o{ ROOM_FACILITY : "room_id"
    FLOORS ||--o{ ROOMS : "floor_id"
    UNITS |o--o{ ROOMS : "unit_id"
    UNITS |o--o{ UNITS : "parent_id"
    UNITS |o--o{ USERS : "unit_id"
    BOOKINGS ||--o{ WAITLISTS : "booking_id"
```
