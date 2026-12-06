# PRD — Automatic Incident Tracking
> Scope: KEPL Assignment 8 (P11b).
> This document covers the Automatic Incident Tracking
> feature only and does not represent the complete
> product requirements or database design of EndpointWatch.

## 1. Masalah

EndpointWatch mencatat setiap hasil pengecekan endpoint secara terpisah. Pengguna harus memeriksa riwayat pengecekan secara manual untuk mengetahui kapan gangguan berkelanjutan terjadi dan kapan layanan kembali normal.

Automatic Incident Tracking mengelompokkan kegagalan berturut-turut menjadi satu incident dan mencatat waktu pemulihannya secara otomatis.

## 2. Penggunanya Siapa

Pengguna EndpointWatch yang memiliki endpoint terdaftar dan membutuhkan informasi mengenai gangguan serta pemulihan layanan tanpa harus membaca seluruh riwayat pengecekan.

## 3. Out of Scope

- Notifikasi melalui email, WhatsApp, atau platform eksternal.
- Pengaturan jumlah kegagalan melalui antarmuka pengguna.
- Pembuatan dan penutupan incident secara manual.
- Rekonstruksi incident dari riwayat sebelum fitur diaktifkan.
- Analisis akar penyebab kegagalan secara otomatis.

## 4. Acceptance Criteria

| ID | Skenario | Kriteria Keberhasilan |
|---|---|---|
| AC-01 | Endpoint mengalami satu atau dua kegagalan berturut-turut. | Tidak ada incident baru yang dibuat. |
| AC-02 | Endpoint mengalami tiga kegagalan berturut-turut sejak pengecekan berhasil terakhir atau sejak fitur diaktifkan. | Tepat satu incident terbuka dibuat pada kegagalan ketiga. |
| AC-03 | Endpoint kembali gagal ketika masih memiliki incident terbuka. | Tidak ada incident baru yang dibuat. |
| AC-04 | Endpoint berhasil diperiksa setelah mengalami kegagalan. | Urutan kegagalan direset. Jika terdapat incident terbuka, incident ditutup dan waktu pemulihan dicatat. |
| AC-05 | Pengguna mengakses daftar incident melalui GET /api/incidents. | HTTP 200 dengan daftar incident milik pengguna tersebut saja, mencakup status, waktu pembukaan, dan waktu pemulihan. |
| AC-06 | Request GET /api/incidents dilakukan tanpa autentikasi. | HTTP 401 dan tidak ada data incident yang diberikan. |

Aturan bisnis utama: satu endpoint hanya boleh memiliki satu incident terbuka. Incident dibuka setelah tiga kegagalan berturut-turut dan ditutup pada pengecekan berhasil berikutnya. Pengecekan manual dan otomatis mengikuti aturan yang sama.

