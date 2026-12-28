# collab-api-biaya-mahasiswa
Integrasi REST API dan frontend pengelolaan data biaya kampus mahasiswa — Collaborative Computing.

## Studi Kasus
Sistem pengelolaan biaya kampus dengan fitur cicilan untuk mahasiswa Curug Mekar University.

## Struktur Project
```
collab-api-biaya-mahasiswa/
├── backend/              # API Backend (PHP)
│   └── api/             # Endpoint API
├── frontend/            # Frontend (HTML/JS)
├── database-sql/        # Database migrations
├── docs/                # Dokumentasi
├── postman/             # Postman Collection
├── README.md
└── .gitignore
```

## API Endpoints
Lihat dokumentasi lengkap di [docs/api-endpoints.md](docs/api-endpoints.md)

### Endpoint Utama (Cicilan Mahasiswa)
1. **GET** `/backend/api/installment-applications.php` - Daftar pengajuan cicilan (200)
2. **GET** `/backend/api/installment-applications.php?id={id}` - Detail pengajuan (200/404)
3. **POST** `/backend/api/installment-applications.php` - Buat pengajuan baru (201/422)
4. **PUT** `/backend/api/admin/installment-applications.php` - Edit pengajuan (200/422/404)
5. **DELETE** `/backend/api/admin/installment-applications.php` - Hapus pengajuan (200/404/409)

### Routing Approach
Sistem menggunakan file-based PHP routing. Method HTTP dibedakan di server side berdasarkan `$_SERVER['REQUEST_METHOD']`. ID resource dikirim melalui request body untuk PUT/DELETE, bukan sebagai path parameter.

Contoh:
- `PUT /backend/api/admin/installment-applications.php` dengan body `{"pengajuan_id": 1, ...}`
- `DELETE /backend/api/admin/installment-applications.php` dengan body `{"pengajuan_id": 1}`

### Field Naming Convention
- `komponen_biaya_id` - ID dari tabel komponen_biaya
- `jumlah_cicilan` - Jumlah cicilan
- `status_pengajuan` - Status pengajuan (MENUNGGU, DISETUJUI, DITOLAK)

## Integrasi Frontend
- **Fetch API dengan async/await**: Digunakan di seluruh frontend
- **Indikator Loading**: Button disabled saat loading
- **Error Handling**: Try-catch dengan pesan error yang jelas
- **Form Tambah/Edit**: Form pengajuan cicilan di payment-page.html
- **Admin Panel**: admin-installments.html untuk manage pengajuan

## Setup
1. Import database dari `database-sql/migrations/`
2. Configure `.env` dengan database credentials
3. Jalankan PHP server atau deploy ke web hosting

## Status Code
- `200` - Berhasil
- `201` - Berhasil dibuat
- `400/422` - Data tidak valid
- `401` - Tidak terautentikasi
- `403` - Tidak memiliki akses
- `404` - Data tidak ditemukan
- `409` - Konflik
- `500` - Error server
