# API Endpoints Documentation

## Studi Kasus: Pengajuan Cicilan Mahasiswa

Proyek ini mengimplementasikan sistem pengelolaan biaya kampus dengan fitur cicilan untuk mahasiswa. Berikut adalah endpoint yang tersedia:

## Routing Approach

**Catatan Penting:** Sistem ini menggunakan file-based PHP routing approach. Method HTTP (GET, POST, PUT, DELETE) dibedakan di server side berdasarkan `$_SERVER['REQUEST_METHOD']`. ID resource dikirim melalui request body untuk PUT/DELETE, bukan sebagai path parameter.

Contoh:
- `PUT /backend/api/admin/installment-applications.php` dengan body `{"pengajuan_id": 1, ...}`
- `DELETE /backend/api/admin/installment-applications.php` dengan body `{"pengajuan_id": 1}`

## Field Naming Convention

Untuk konsistensi, field naming di seluruh endpoint menggunakan standar berikut:
- `komponen_biaya_id` - ID dari tabel komponen_biaya (bukan tagihan_id)
- `jumlah_cicilan` - Jumlah cicilan (bukan jumlah_cicilan_diminta)
- `status_pengajuan` - Status pengajuan (MENUNGGU, DISETUJUI, DITOLAK)

---

### 1. GET List - Daftar Pengajuan Cicilan (Mahasiswa)
**Endpoint:** `GET /backend/api/installment-applications.php`

**Status Code:**
- `200` - Berhasil mengambil data
- `401` - Tidak terautentikasi
- `500` - Error server

**Response:**
```json
{
  "success": true,
  "data": [
    {
      "id": 1,
      "komponen_biaya_id": 24,
      "mahasiswa_id": 1,
      "status_pengajuan": "MENUNGGU",
      "jumlah_cicilan": 4,
      "tanggal_cicilan_pertama": "2025-01-15",
      "alasan": "Kendala keuangan",
      "alasan_penolakan": null,
      "created_at": "2024-12-28 10:00:00",
      "admin_reviewed_at": null,
      "nama_tagihan": "DPPS (Semester 4 - 2024/2025)",
      "sisa_tagihan": 4500000,
      "jadwal": []
    }
  ],
  "eligible_bills": [
    {
      "id": 25,
      "semester": 4,
      "nama_komponen": "BTS",
      "nama_tagihan": "BTS (Semester 4 - 2024/2025)",
      "sisa_tagihan": 750000
    }
  ],
  "available_semesters": [1, 2, 3, 4, 5, 6, 7, 8]
}
```

---

### 2. GET Detail - Detail Pengajuan Cicilan (Mahasiswa)
**Endpoint:** `GET /backend/api/installment-applications.php?id={id}`

**Status Code:**
- `200` - Berhasil mengambil data
- `401` - Tidak terautentikasi
- `404` - Data tidak ditemukan
- `500` - Error server

**Response:**
```json
{
  "success": true,
  "data": {
    "id": 1,
    "komponen_biaya_id": 24,
    "mahasiswa_id": 1,
    "status_pengajuan": "MENUNGGU",
    "jumlah_cicilan": 4,
    "tanggal_cicilan_pertama": "2025-01-15",
    "alasan": "Kendala keuangan",
    "alasan_penolakan": null,
    "created_at": "2024-12-28 10:00:00",
    "admin_reviewed_at": null,
    "nama_tagihan": "DPPS (Semester 4 - 2024/2025)",
    "sisa_tagihan": 4500000,
    "jadwal": [
      {
        "cicilan_ke": 1,
        "nominal": 1125000,
        "jatuh_tempo": "2025-01-15",
        "status": "BELUM_DIBAYAR"
      }
    ]
  }
}
```

---

### 3. POST - Buat Pengajuan Cicilan Baru (Mahasiswa)
**Endpoint:** `POST /backend/api/installment-applications.php`

**Status Code:**
- `201` - Berhasil membuat pengajuan
- `400/422` - Data tidak valid
- `401` - Tidak terautentikasi
- `404` - Tagihan tidak ditemukan
- `409` - Konflik (sudah ada pengajuan aktif)
- `500` - Error server

**Request Body:**
```json
{
  "komponen_biaya_id": 24,
  "jumlah_cicilan": 4,
  "tanggal_cicilan_pertama": "2025-01-15",
  "alasan": "Kendala keuangan"
}
```

**Response:**
```json
{
  "success": true,
  "id": 1,
  "message": "Pengajuan cicilan berhasil dikirim."
}
```

---

### 4. PUT/PATCH - Edit Pengajuan Cicilan (Admin)
**Endpoint:** `PUT /backend/api/admin/installment-applications.php`

**Status Code:**
- `200` - Berhasil mengupdate
- `400/422` - Data tidak valid
- `401` - Tidak terautentikasi
- `403` - Tidak memiliki akses admin
- `404` - Pengajuan tidak ditemukan
- `500` - Error server

**Request Body:**
```json
{
  "pengajuan_id": 1,
  "jumlah_cicilan": 6,
  "tanggal_cicilan_pertama": "2025-02-01",
  "status_pengajuan": "DISETUJUI"
}
```

**Response:**
```json
{
  "success": true,
  "message": "Pengajuan cicilan berhasil diperbarui."
}
```

---

### 5. DELETE - Hapus Pengajuan Cicilan (Admin)
**Endpoint:** `DELETE /backend/api/admin/installment-applications.php`

**Status Code:**
- `200` - Berhasil menghapus
- `400/422` - Data tidak valid
- `401` - Tidak terautentikasi
- `403` - Tidak memiliki akses admin
- `404` - Pengajuan tidak ditemukan
- `409` - Pengajuan sudah disetujui (tidak bisa dihapus)
- `500` - Error server

**Request Body:**
```json
{
  "pengajuan_id": 1
}
```

**Response:**
```json
{
  "success": true,
  "message": "Pengajuan cicilan berhasil dihapus."
}
```

---

## Endpoint Lainnya

### Tagihan (Bills)
- `GET /backend/api/tagihan.php` - Daftar tagihan aktif
- `GET /backend/api/payment-history.php` - Riwayat pembayaran

### Pembayaran (Payment)
- `POST /backend/api/payment.php` - Buat transaksi pembayaran

### Statistik
- `GET /backend/api/statistics.php` - Statistik keuangan mahasiswa

### Admin
- `GET /backend/api/admin/installment-applications.php` - Daftar semua pengajuan (admin)
- `POST /backend/api/admin/installment-applications.php` - Setujui/Tolak pengajuan
- `POST /backend/api/admin/create-bill.php` - Buat tagihan baru

