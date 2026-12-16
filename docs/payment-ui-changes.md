# Perubahan UI Halaman Pembayaran & Kebutuhan Backend

## Ringkasan Perubahan UI

### 1. Penambahan CSS
- **Style Modal**: Menambahkan `.modal-overlay`, `.modal`, `.modal-header`, `.modal-body`, `.modal-footer` untuk modal konfirmasi dan sukses
- **Loading Spinner**: Menambahkan `.spinner` dengan animasi untuk loading state saat proses pembayaran
- **Ikon Sukses**: Menambahkan `.success-icon` dengan SVG checkmark untuk feedback pembayaran sukses
- **Item Tagihan Dapat Diklik**: Menambahkan state hover dan selected untuk `.bill-item` untuk menunjukkan interaktivitas
- **Metode Pembayaran Dapat Dipilih**: Menambahkan state hover dan selected untuk `.payment-method` dengan indikator radio button
- **Variasi Tombol**: Menambahkan `.btn-secondary` untuk aksi sekunder dan `.btn:disabled` untuk state disabled

### 2. Penambahan HTML
- **Modal Konfirmasi**: Menambahkan modal dengan review detail pembayaran (nama tagihan, metode pembayaran, rekening, biaya admin, total)
- **Modal Hubungkan Rekening**: Menambahkan modal untuk menghubungkan rekening bank yang belum terdaftar
- **Modal Sukses**: Menambahkan modal dengan receipt transaksi (ID transaksi, nama tagihan, metode pembayaran, rekening, tanggal/waktu, jumlah)
- **Tombol Modal**: Menambahkan tombol batal/konfirmasi untuk modal konfirmasi, tombol hubungkan/batal untuk modal hubungkan rekening, dan tombol cetak/kembali untuk modal sukses
- **Status Rekening**: Menambahkan indikator status rekening pada metode pembayaran (terdaftar/belum terhubung)

### 3. Fungsionalitas JavaScript
- **Seleksi Tagihan**: Klik pada item tagihan otomatis memilih tagihan dan menandainya
- **Sinkronisasi Dropdown**: Dropdown select dan item tagihan tersinkronisasi - mengubah satu akan mengupdate yang lain
- **Seleksi Metode Pembayaran**: Klik pada kartu metode pembayaran untuk memilih dengan feedback visual
- **Cek Status Rekening**: Sistem mengecek apakah rekening untuk metode pembayaran yang dipilih sudah terdaftar
- **Flow Hubungkan Rekening**:
  - Jika metode pembayaran belum terdaftar, modal hubungkan rekening muncul saat klik "Bayar Sekarang"
  - User mengisi nama pemilik dan nomor rekening
  - Setelah disimpan, status metode pembayaran berubah menjadi terdaftar dan nomor rekening ditampilkan
  - Modal konfirmasi pembayaran otomatis muncul setelah rekening terhubung
- **Flow Konfirmasi**: 
  - Validasi seleksi tagihan dan metode pembayaran sebelum menampilkan modal
  - Jika rekening sudah terdaftar, langsung tampilkan modal konfirmasi
  - Mengisi modal dengan detail pembayaran yang dipilih termasuk rekening
  - Menampilkan loading state dengan spinner saat proses
- **Flow Sukses**:
  - Generate ID transaksi
  - Menampilkan receipt pembayaran dengan semua detail termasuk rekening yang digunakan
  - Menyediakan tombol cetak bukti (preview sebelum cetak)
  - Reset seleksi setelah menutup
- **Interaksi Modal**:
  - Tutup modal dengan klik overlay
  - Batalkan pembayaran dari modal konfirmasi
  - Batalkan hubungkan rekening dari modal hubungkan
  - Tutup modal sukses dan reset form

### 4. Alur Pengguna (Diperbarui)
1. Pengguna melihat statistik ringkasan (total tagihan, dibayar, cicilan aktif, jatuh tempo)
2. Pengguna melihat tagihan aktif dengan indikator status
3. Pengguna melihat progress bar cicilan
4. **BARU**: Pengguna klik pada item tagihan untuk memilihnya (atau gunakan dropdown)
5. **BARU**: Tagihan yang dipilih di-highlight dengan border emas
6. **BARU**: Pengguna klik pada kartu metode pembayaran untuk memilihnya
7. **BARU**: Metode pembayaran yang dipilih di-highlight dengan border emas
8. **BARU**: Pengguna melihat status rekening pada metode pembayaran (terdaftar/belum terhubung)
9. **BARU**: Jika terdaftar, nomor rekening ditampilkan. Jika belum, muncul tulisan "Belum Terhubung"
10. **BARU**: Pengguna klik tombol "Bayar Sekarang"
11. **BARU**: Jika rekening sudah terdaftar, modal konfirmasi langsung muncul dengan detail pembayaran
12. **BARU**: Jika rekening belum terdaftar, modal hubungkan rekening muncul
13. **BARU**: Pengguna mengisi nama pemilik dan nomor rekening di modal hubungkan
14. **BARU**: Setelah klik "Hubungkan & Bayar", status rekening berubah dan modal konfirmasi muncul
15. **BARU**: Pengguna review detail dan klik "Konfirmasi" atau "Batal"
16. **BARU**: Loading state ditampilkan dengan spinner
17. **BARU**: Modal sukses muncul dengan receipt transaksi
18. **BARU**: Pengguna bisa klik "Cetak Bukti" untuk preview struk
19. **BARU**: Preview struk ditampilkan, user bisa klik "Cetak" untuk print ke printer
20. **BARU**: Form reset setelah menutup modal sukses

---

## Kebutuhan Backend

### 1. Autentikasi & Session
- **Cek Session**: Verifikasi user sudah login sebelum mengakses halaman pembayaran
- **Data Session**: Simpan mahasiswa ID, NPM, nama, program_studi di session
- **Redirect**: Redirect ke halaman login jika session tidak valid

### 2. API Pengambilan Data

#### GET `/backend/api/bills.php`
Ambil semua tagihan untuk mahasiswa yang login
- **Request**: Berbasis session (mahasiswa_id dari session)
- **Response**:
```json
{
  "success": true,
  "data": [
    {
      "id": 1,
      "mahasiswa_id": 1,
      "nama_tagihan": "SPP Semester 4 - Cicilan 1",
      "jumlah": 2250000,
      "status": "overdue",
      "jatuh_tempo": "2024-12-15",
      "keterangan": "Terlambat 7 hari"
    }
  ]
}
```

#### GET `/backend/api/accounts.php`
Ambil semua rekening tersimpan untuk mahasiswa yang login
- **Request**: Berbasis session (mahasiswa_id dari session)
- **Response**:
```json
{
  "success": true,
  "data": [
    {
      "id": 1,
      "mahasiswa_id": 1,
      "nama_pemilik": "Ahmad Mahasiswa",
      "bank": "BCA",
      "nomor_rekening": "1234567890",
      "is_default": true
    }
  ]
}
```

#### POST `/backend/api/accounts.php`
Daftarkan rekening baru untuk mahasiswa
- **Request**:
```json
{
  "nama_pemilik": "Ahmad Mahasiswa",
  "bank": "BCA",
  "nomor_rekening": "1234567890"
}
```
- **Response**:
```json
{
  "success": true,
  "data": {
    "id": 3,
    "mahasiswa_id": 1,
    "nama_pemilik": "Ahmad Mahasiswa",
    "bank": "BCA",
    "nomor_rekening": "1234567890",
    "is_default": false
  }
}
```

#### GET `/backend/api/payment-methods.php`
Ambil status rekening untuk setiap metode pembayaran yang tersedia
- **Request**: Berbasis session (mahasiswa_id dari session)
- **Response**:
```json
{
  "success": true,
  "data": [
    {
      "bank": "BCA",
      "is_registered": true,
      "account_number": "1234567890",
      "account_id": 1
    },
    {
      "bank": "BNI",
      "is_registered": false,
      "account_number": null,
      "account_id": null
    }
  ]
}
```

#### GET `/backend/api/installments.php`
Ambil rencana cicilan untuk mahasiswa yang login
- **Request**: Berbasis session
- **Response**:
```json
{
  "success": true,
  "data": [
    {
      "id": 1,
      "nama": "SPP Semester 4",
      "total": 4500000,
      "dibayar": 1125000,
      "cicilan_ke": 1,
      "total_cicilan": 4,
      "status": "aktif"
    }
  ]
}
```

#### GET `/backend/api/payment-history.php`
Ambil riwayat pembayaran untuk mahasiswa yang login
- **Request**: Berbasis session
- **Response**:
```json
{
  "success": true,
  "data": [
    {
      "id": 1,
      "tagihan": "SPP Semester 4 - DP",
      "jumlah": 1125000,
      "metode": "Transfer Bank BCA",
      "tanggal": "2024-11-10 10:30:00",
      "status": "sukses"
    }
  ]
}
```

#### GET `/backend/api/summary.php`
Ambil statistik ringkasan untuk dashboard
- **Request**: Berbasis session
- **Response**:
```json
{
  "success": true,
  "data": {
    "total_tagihan": 9250000,
    "total_dibayar": 13500000,
    "cicilan_aktif": 2,
    "jatuh_tempo": "2025-01-15"
  }
}
```

### 3. API Proses Pembayaran

#### POST `/backend/api/payment.php`
Proses transaksi pembayaran
- **Request**:
```json
{
  "tagihan_id": 1,
  "metode_pembayaran": "BCA",
  "jumlah": 2250000,
  "rekening_id": 1
}
```
- **Response**:
```json
{
  "success": true,
  "data": {
    "transaksi_id": "TXN1734257600000",
    "tagihan": "SPP Semester 4 - Cicilan 1",
    "jumlah": 2250000,
    "metode": "Transfer Bank BCA",
    "rekening": "BCA - 1234567890",
    "tanggal": "2024-12-15 14:30:00",
    "status": "sukses"
  }
}
```

### 4. API Generate Receipt

#### GET `/backend/api/receipt.php?transaksi_id=TXN123`
Generate/download receipt pembayaran
- **Request**: Query parameter `transaksi_id`
- **Response**: File PDF atau tampilan HTML receipt

### 5. Update Schema Database

#### Table: `transaksi`
```sql
CREATE TABLE transaksi (
  id INT AUTO_INCREMENT PRIMARY KEY,
  transaksi_id VARCHAR(50) UNIQUE NOT NULL,
  mahasiswa_id INT NOT NULL,
  tagihan_id INT NOT NULL,
  rekening_id INT NULL,
  jumlah DECIMAL(15,2) NOT NULL,
  metode_pembayaran VARCHAR(50) NOT NULL,
  status ENUM('pending', 'sukses', 'gagal') DEFAULT 'pending',
  tanggal_waktu DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (mahasiswa_id) REFERENCES mahasiswa(id),
  FOREIGN KEY (tagihan_id) REFERENCES biaya_mahasiswa(id),
  FOREIGN KEY (rekening_id) REFERENCES rekening_mahasiswa(id)
);
```

#### Table: `rekening_mahasiswa`
```sql
CREATE TABLE rekening_mahasiswa (
  id INT AUTO_INCREMENT PRIMARY KEY,
  mahasiswa_id INT NOT NULL,
  nama_pemilik VARCHAR(100) NOT NULL,
  bank VARCHAR(50) NOT NULL,
  nomor_rekening VARCHAR(50) NOT NULL,
  is_default BOOLEAN DEFAULT FALSE,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (mahasiswa_id) REFERENCES mahasiswa(id),
  UNIQUE KEY unique_rekening (mahasiswa_id, bank, nomor_rekening)
);
```

#### Update table `biaya_mahasiswa`
- Tambah kolom `status_transaksi` untuk tracking status pembayaran per tagihan
- Tambah kolom `tanggal_bayar` untuk mencatat tanggal pembayaran

### 6. Integrasi Payment Gateway
- Integrasikan dengan payment gateway (Midtrans, Xendit, dll)
- Handle pembuatan virtual account
- Handle pembayaran QRIS
- Handle callback/webhook pembayaran
- Update status transaksi berdasarkan response gateway

### 7. Kebutuhan Validasi
- Validasi session user sebelum setiap API call
- Validasi tagihan milik mahasiswa yang login
- Validasi jumlah pembayaran sesuai jumlah tagihan
- Validasi metode pembayaran tersedia
- Cegah pembayaran duplikat untuk tagihan yang sama
- Handle error payment gateway dengan baik

### 8. Kebutuhan Keamanan
- Perlindungan CSRF untuk form pembayaran
- Rate limiting untuk percobaan pembayaran
- Log semua transaksi pembayaran
- Enkripsi data pembayaran sensitif
- Implementasi verifikasi signature webhook

---

## Titik Integrasi Frontend

### Ganti Data Demo dengan API Call

1. **Load Tagihan Saat Page Load**:
```javascript
fetch('/backend/api/bills.php')
  .then(res => res.json())
  .then(data => {
    // Render item tagihan secara dinamis
    // Update array bills di JavaScript
  });
```

2. **Load Status Metode Pembayaran Saat Page Load**:
```javascript
fetch('/backend/api/payment-methods.php')
  .then(res => res.json())
  .then(data => {
    // Update status rekening untuk setiap metode pembayaran
    // Set data-registered dan data-account pada payment-method elements
  });
```

3. **Load Rekening Tersimpan Saat Page Load**:
```javascript
fetch('/backend/api/accounts.php')
  .then(res => res.json())
  .then(data => {
    // Render daftar rekening secara dinamis (untuk fitur manajemen rekening)
    // Update array savedAccounts di JavaScript
  });
```

4. **Load Ringkasan Saat Page Load**:
```javascript
fetch('/backend/api/summary.php')
  .then(res => res.json())
  .then(data => {
    // Update kartu statistik dengan data real
  });
```

5. **Hubungkan Rekening Baru**:
```javascript
const response = await fetch('/backend/api/accounts.php', {
  method: 'POST',
  headers: { 'Content-Type': 'application/json' },
  body: JSON.stringify({
    nama_pemilik: accountName,
    bank: selectedPaymentBank,
    nomor_rekening: accountNumber
  })
});
const result = await response.json();
// Update UI untuk menampilkan rekening sebagai terdaftar
```

6. **Proses Pembayaran**:
```javascript
// Ganti simulasi setTimeout dengan API call yang sebenarnya
const response = await fetch('/backend/api/payment.php', {
  method: 'POST',
  headers: { 'Content-Type': 'application/json' },
  body: JSON.stringify({
    tagihan_id: selectedBill.id,
    metode_pembayaran: selectedPaymentMethod,
    jumlah: selectedBill.amount,
    rekening_id: selectedAccountId
  })
});
const result = await response.json();
```

7. **Refresh Data Setelah Pembayaran**:
```javascript
// Setelah pembayaran sukses, reload data
fetch('/backend/api/bills.php').then(...);
fetch('/backend/api/summary.php').then(...);
fetch('/backend/api/payment-history.php').then(...);
fetch('/backend/api/payment-methods.php').then(...);
```

8. **Cetak Receipt**:
```javascript
// Gunakan window.print() untuk cetak struk dari preview
// Atau download PDF dari backend jika diperlukan
window.location.href = `/backend/api/receipt.php?transaksi_id=${txId}`;
```

---

## Checklist Testing

### Testing UI
- [ ] Klik item tagihan menandainya dan update dropdown
- [ ] Seleksi dropdown menandai item tagihan yang sesuai
- [ ] Seleksi metode pembayaran menampilkan feedback visual
- [ ] Status rekening ditampilkan dengan benar (terdaftar/belum terhubung)
- [ ] Nomor rekening ditampilkan jika sudah terdaftar
- [ ] Tulisan "Belum Terhubung" muncul jika belum terdaftar
- [ ] Klik "Bayar" tanpa seleksi menampilkan error validasi
- [ ] Klik "Bayar" dengan metode terdaftar langsung membuka modal konfirmasi
- [ ] Klik "Bayar" dengan metode belum terdaftar membuka modal hubungkan rekening
- [ ] Modal hubungkan rekening menampilkan nama bank yang dipilih
- [ ] Form hubungkan rekening validasi input (nama, nomor)
- [ ] Setelah hubungkan rekening, status metode berubah menjadi terdaftar
- [ ] Setelah hubungkan rekening, modal konfirmasi otomatis muncul
- [ ] Modal konfirmasi menampilkan detail yang benar termasuk rekening
- [ ] Tombol batal menutup modal konfirmasi
- [ ] Tombol batal menutup modal hubungkan rekening
- [ ] Tombol konfirmasi menampilkan loading state
- [ ] Modal sukses muncul setelah proses
- [ ] Modal sukses menampilkan detail transaksi termasuk rekening
- [ ] Tombol "Cetak Bukti" membuka preview struk
- [ ] Preview struk menampilkan semua data dengan benar
- [ ] Tombol "Cetak" membuka dialog print browser
- [ ] Tombol "Kembali" reset form dan seleksi
- [ ] Klik overlay menutup semua modal

### Testing Backend (saat diimplementasikan)
- [ ] Cek session redirect ke login jika tidak terautentikasi
- [ ] API Bills mengembalikan tagihan mahasiswa yang benar
- [ ] API Payment-Methods mengembalikan status rekening untuk setiap metode
- [ ] API Accounts mengembalikan rekening tersimpan mahasiswa
- [ ] API Accounts POST menyimpan rekening baru dengan validasi
- [ ] API Accounts DELETE menghapus rekening dengan validasi kepemilikan
- [ ] API Installments mengembalikan data cicilan yang benar
- [ ] API Payment History mengembalikan riwayat yang benar
- [ ] API Summary mengembalikan statistik yang benar
- [ ] API Payment memproses pembayaran dengan benar
- [ ] API Payment menyimpan rekening_id yang digunakan
- [ ] API Payment update status tagihan
- [ ] API Payment membuat record transaksi
- [ ] API Receipt generate receipt yang valid
- [ ] Integrasi payment gateway berfungsi
- [ ] Webhook update status transaksi
- [ ] Pembayaran duplikat dicegah
- [ ] Error validasi ditangani dengan baik

