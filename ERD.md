# ERD — Automatic Incident Tracking
> Scope: KEPL Assignment 8 (P11b).
> This document covers the Automatic Incident Tracking
> feature only and does not represent the complete
> product requirements or database design of EndpointWatch.

## 1. Entity Relationship

```mermaid
erDiagram
    USERS ||--o{ ENDPOINTS : owns
    ENDPOINTS ||--o{ ENDPOINT_CHECKS : has
    ENDPOINTS ||--o{ INCIDENTS : experiences

    USERS {
        bigint id PK
        string name
        string email
    }

    ENDPOINTS {
        bigint id PK
        bigint user_id FK
        string name
        string url
        integer consecutive_failures
    }

    ENDPOINT_CHECKS {
        bigint id PK
        bigint endpoint_id FK
        boolean is_success
        timestamp checked_at
    }

    INCIDENTS {
        bigint id PK
        bigint endpoint_id FK
        timestamp opened_at
        timestamp resolved_at
        timestamp created_at
        timestamp updated_at
    }
```

Diagram hanya menampilkan atribut yang relevan dengan Automatic Incident Tracking. Atribut tabel lama lainnya tetap dipertahankan.

## 2. Perubahan Tabel Endpoints

| Kolom | Tipe | Constraint | Keterangan |
|---|---|---|---|
| consecutive_failures | Integer | NOT NULL, DEFAULT 0, CHECK >= 0 | Jumlah kegagalan berturut-turut sejak pengecekan berhasil terakhir. |

## 3. Tabel Baru: Incidents

| Kolom | Tipe | Constraint | Keterangan |
|---|---|---|---|
| id | Bigint | Primary key | Identitas incident. |
| endpoint_id | Bigint | Foreign key, NOT NULL | Referensi endpoints.id. |
| opened_at | Timestamp | NOT NULL | Waktu pengecekan gagal ketiga. |
| resolved_at | Timestamp | Nullable | Waktu pengecekan berhasil yang menutup incident. |
| created_at | Timestamp | Laravel timestamps | Waktu data dibuat. |
| updated_at | Timestamp | Laravel timestamps | Waktu data diperbarui. |

## 4. Database Constraints

- Foreign key endpoint_id mengacu pada endpoints.id dengan ON DELETE CASCADE.
- Partial unique index pada endpoint_id dengan kondisi resolved_at IS NULL memastikan setiap endpoint hanya memiliki satu incident terbuka.
- CHECK constraint memastikan resolved_at tidak lebih awal daripada opened_at.
- CHECK constraint memastikan consecutive_failures tidak bernilai negatif.
- Index endpoint_id dan opened_at mendukung pencarian riwayat incident berdasarkan endpoint.

## 5. Business Rules

1. Setiap pengecekan gagal menambah consecutive_failures sebanyak satu.
2. Incident dibuat ketika consecutive_failures mencapai tiga dan tidak ada incident terbuka.
3. Kegagalan berikutnya tidak menghasilkan incident duplikat.
4. Pengecekan berhasil mereset consecutive_failures menjadi nol dan mengisi resolved_at pada incident terbuka.
5. Incident berstatus open jika resolved_at bernilai NULL dan resolved jika resolved_at memiliki nilai.
6. Pembaruan failure counter dan incident dilakukan dalam database transaction dengan row-level locking pada endpoint.
7. Kepemilikan incident mengikuti user_id pada endpoint terkait.
8. Seluruh endpoint yang sudah tersedia sebelum migration memiliki consecutive_failures bernilai nol. Riwayat pengecekan lama tidak direkonstruksi menjadi incident.

## 6. Migration Plan

- Menambahkan consecutive_failures pada tabel endpoints.
- Membuat tabel incidents beserta foreign key, index, dan database constraints.
- Menyediakan rollback untuk seluruh perubahan schema.