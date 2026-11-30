# Diagram

Versi gambar (PNG): [Physical Data Model](img/physical-data-model.png) · [Activity Diagram](img/activity-diagram.png).
Sumber di bawah ditulis dalam Mermaid (otomatis dirender oleh GitHub/GitLab/VS Code).

## Physical Data Model (MySQL 8.4)

![Physical Data Model](img/physical-data-model.png)

<details><summary>Sumber Mermaid</summary>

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
    vehicles ||--o{ vehicle_services : "vehicle_id"
    users ||--o{ vehicle_services : "created_by"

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
        TIMESTAMP email_verified_at "NULL"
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
    vehicle_services {
        BIGINT_UNSIGNED id PK
        BIGINT_UNSIGNED vehicle_id FK "ON DELETE CASCADE"
        DATE serviced_at "IDX(vehicle_id,serviced_at)"
        VARCHAR_255 description
        BIGINT_UNSIGNED cost "NULL, Rupiah"
        DATE next_service_at
        BIGINT_UNSIGNED created_by FK "NULL"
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

</details>

## Activity Diagram — Pemesanan Kendaraan

![Activity Diagram](img/activity-diagram.png)

<details><summary>Sumber Mermaid</summary>

```mermaid
flowchart TD
    S((Mulai)) --> A1

    subgraph Pegawai
        A1[Mengajukan permintaan kendaraan ke pool]
    end

    subgraph Admin_Pool[Admin Pool]
        A2[Login] --> A3[Isi form pemesanan:<br/>pegawai, tujuan, kendaraan, driver, waktu]
        A3 --> A4[Tentukan approver level 1..N, N >= 2]
        A4 --> D0{Data valid?}
        D0 -- Tidak --> A3
        D0 -- Ya --> DS{Kendaraan lewat<br/>jadwal service?}
        DS -- Tidak --> D1{Kendaraan & driver<br/>bebas di jadwal itu?}
        D1 -- Ya --> A5[Simpan: status booking = pending,<br/>buat approval per level]
    end

    subgraph Sistem
        LX[(Catat log penolakan:<br/>booking_service_due /<br/>booking_conflict)]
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
    DS -- Ya --> LX
    D1 -- Tidak --> LX
    LX -- perbaiki input --> A3
    A5 --> L1 --> N1 --> B1
    D2 -- Tolak --> F2
    D2 -- Setujui --> D3{Masih ada level<br/>berikutnya?}
    D3 -- Ya, k = k+1 --> N1
    D3 -- Tidak --> F1
    F1 --> L2[(Catat log)] --> E((Selesai))
    F2 --> L2
```

</details>
