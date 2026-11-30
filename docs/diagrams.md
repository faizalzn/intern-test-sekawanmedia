# Diagram

## Physical Data Model (MySQL 8.4)

```mermaid
erDiagram
    regions ||--o{ users : "region_id"
    regions ||--o{ vehicles : "region_id"
    regions ||--o{ drivers : "region_id"
    vehicles ||--o{ bookings : "vehicle_id"
    drivers ||--o{ bookings : "driver_id"
    users ||--o{ bookings : "created_by"
    bookings ||--|{ booking_approvals : "booking_id"
    users ||--o{ booking_approvals : "approver_id"
    users ||--o{ activity_logs : "user_id"

    regions {
        BIGINT_UNSIGNED id PK
        VARCHAR_255 name
        ENUM type "pusat|cabang|tambang"
        TIMESTAMP created_at
        TIMESTAMP updated_at
    }
    users {
        BIGINT_UNSIGNED id PK
        VARCHAR_255 name
        VARCHAR_255 email UK
        ENUM role "admin|approver"
        VARCHAR_255 position "NULL"
        BIGINT_UNSIGNED region_id FK "NULL"
        VARCHAR_255 password
        VARCHAR_100 remember_token "NULL"
        TIMESTAMP created_at
        TIMESTAMP updated_at
    }
    vehicles {
        BIGINT_UNSIGNED id PK
        VARCHAR_255 plate_number UK
        VARCHAR_255 name
        ENUM type "angkutan_orang|angkutan_barang"
        ENUM ownership "milik|sewa"
        VARCHAR_255 rental_company "NULL"
        BIGINT_UNSIGNED region_id FK
        DECIMAL_5_2 fuel_ratio "km per liter"
        DATE last_service_at "NULL"
        DATE next_service_at "NULL"
        TIMESTAMP created_at
        TIMESTAMP updated_at
    }
    drivers {
        BIGINT_UNSIGNED id PK
        VARCHAR_255 name
        VARCHAR_255 phone "NULL"
        BIGINT_UNSIGNED region_id FK
        TIMESTAMP created_at
        TIMESTAMP updated_at
    }
    bookings {
        BIGINT_UNSIGNED id PK
        VARCHAR_255 code UK
        BIGINT_UNSIGNED vehicle_id FK
        BIGINT_UNSIGNED driver_id FK
        BIGINT_UNSIGNED created_by FK
        VARCHAR_255 employee_name
        VARCHAR_255 purpose
        VARCHAR_255 destination
        DATETIME start_at
        DATETIME end_at
        ENUM status "pending|approved|rejected; IDX(status,start_at)"
        INT_UNSIGNED distance_km "NULL"
        DECIMAL_8_2 fuel_liters "NULL"
        TIMESTAMP created_at
        TIMESTAMP updated_at
    }
    booking_approvals {
        BIGINT_UNSIGNED id PK
        BIGINT_UNSIGNED booking_id FK "ON DELETE CASCADE"
        BIGINT_UNSIGNED approver_id FK
        TINYINT_UNSIGNED level "UK(booking_id,level)"
        ENUM status "pending|approved|rejected"
        VARCHAR_255 note "NULL"
        TIMESTAMP acted_at "NULL"
        TIMESTAMP created_at
        TIMESTAMP updated_at
    }
    activity_logs {
        BIGINT_UNSIGNED id PK
        BIGINT_UNSIGNED user_id FK "NULL"
        VARCHAR_255 action
        TEXT description
        VARCHAR_45 ip_address "NULL"
        TIMESTAMP created_at
    }
```

## Activity Diagram — Pemesanan Kendaraan

```mermaid
flowchart TD
    S((Mulai)) --> A1

    subgraph Pegawai
        A1[Mengajukan permintaan kendaraan ke pool]
    end

    subgraph Admin_Pool[Admin Pool]
        A2[Login] --> A3[Isi form pemesanan:<br/>pegawai, tujuan, kendaraan, driver, waktu]
        A3 --> A4[Tentukan approver level 1..N, N >= 2]
        A4 --> D1{Valid & kendaraan/driver<br/>tersedia?}
        D1 -- Tidak --> A3
        D1 -- Ya --> A5[Simpan: status booking = pending,<br/>buat approval per level]
    end

    subgraph Sistem
        L1[(Catat log)]
        N1[Tampilkan di daftar Persetujuan<br/>approver level berikutnya]
        F1[Status booking = approved]
        F2[Status booking = rejected]
    end

    subgraph Approver[Approver level k]
        B1[Login & buka Persetujuan] --> B2[Tinjau detail pemesanan]
        B2 --> D2{Setujui?}
    end

    A1 --> A2
    A5 --> L1 --> N1 --> B1
    D2 -- Tolak --> F2
    D2 -- Setujui --> D3{Masih ada level<br/>berikutnya?}
    D3 -- Ya, k = k+1 --> N1
    D3 -- Tidak --> F1
    F1 --> L2[(Catat log)] --> E((Selesai))
    F2 --> L2
```
