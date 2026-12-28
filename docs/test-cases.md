# Test Cases - Collab API Biaya Mahasiswa

## Daftar Test Case

| ID | Deskripsi | Input | Langkah | Expected Result | Actual Result | Status |
|----|-----------|-------|---------|-----------------|--------------|--------|
| TC001 | Login mahasiswa sukses | npm: valid, password: valid | 1. Buka halaman login<br>2. Masukkan npm dan password valid<br>3. Klik login | Response 200, redirect ke dashboard, session terbuat | | BLOCKED |
| TC002 | Login dengan password salah | npm: valid, password: salah | 1. Buka halaman login<br>2. Masukkan npm valid dan password salah<br>3. Klik login | Response 401, pesan error "NPM atau password salah" | | BLOCKED |
| TC003 | Login dengan input kosong | npm: kosong, password: kosong | 1. Buka halaman login<br>2. Biarkan npm dan password kosong<br>3. Klik login | Response 422, pesan error "NPM dan password wajib diisi" | | BLOCKED |
| TC004 | Ajukan cicilan valid | komponen_biaya_id: valid, jumlah_cicilan: 4, tanggal: valid | 1. Login sebagai mahasiswa<br>2. Buka halaman pembayaran<br>3. Pilih tagihan yang eligible<br>4. Pilih jumlah cicilan 4<br>5. Masukkan tanggal jatuh tempo<br>6. Submit form | Response 201, pesan "Pengajuan cicilan berhasil dikirim", status pengajuan MENUNGGU | | BLOCKED |
| TC005 | Ajukan cicilan ganda (konflik 409) | komponen_biaya_id: sudah ada cicilan aktif, jumlah_cicilan: 4 | 1. Login sebagai mahasiswa<br>2. Ajukan cicilan untuk tagihan yang sudah punya cicilan aktif<br>3. Submit form | Response 409, pesan "Tagihan ini sudah memiliki pengajuan cicilan yang aktif" | | BLOCKED |
| TC006 | Akses admin endpoint tanpa autentikasi | tanpa session admin | 1. Buka Postman<br>2. GET /backend/api/admin/installment-applications.php<br>3. Tanpa header Cookie | Response 401 atau 403, pesan error autentikasi | | BLOCKED |
| TC007 | Akses resource dengan ID tidak ada (404) | pengajuan_id: 99999 | 1. Login sebagai admin<br>2. PUT /backend/api/admin/installment-applications.php<br>3. Body: {"pengajuan_id": 99999, ...} | Response 404, pesan "Pengajuan tidak ditemukan" | | BLOCKED |
| TC008 | Batas jumlah cicilan (di bawah minimum) | jumlah_cicilan: 1 | 1. Login sebagai mahasiswa<br>2. Ajukan cicilan dengan jumlah 1<br>3. Submit form | Response 422, pesan "Jumlah cicilan harus 2–12" | | BLOCKED |
| TC009 | Batas jumlah cicilan (di atas maksimum) | jumlah_cicilan: 13 | 1. Login sebagai mahasiswa<br>2. Ajukan cicilan dengan jumlah 13<br>3. Submit form | Response 422, pesan "Jumlah cicilan harus 2–12" | | BLOCKED |
| TC010 | Format tanggal jatuh tempo tidak valid | tanggal_cicilan_pertama: "28/12/2024" | 1. Login sebagai mahasiswa<br>2. Ajukan cicilan dengan format DD/MM/YYYY<br>3. Submit form | Response 422, pesan "Format tanggal jatuh tempo tidak valid" | | BLOCKED |
| TC011 | GET daftar pengajuan cicilan mahasiswa | tanpa parameter | 1. Login sebagai mahasiswa<br>2. GET /backend/api/installment-applications.php | Response 200, JSON dengan array data, eligible_bills, available_semesters | | BLOCKED |
| TC012 | GET daftar pengajuan cicilan admin | tanpa parameter | 1. Login sebagai admin<br>2. GET /backend/api/admin/installment-applications.php | Response 200, JSON dengan array semua pengajuan cicilan | | BLOCKED |
| TC013 | PUT edit pengajuan cicilan admin | pengajuan_id: valid, jumlah_cicilan: 6 | 1. Login sebagai admin<br>2. PUT /backend/api/admin/installment-applications.php<br>3. Body dengan data valid | Response 200, pesan "Pengajuan cicilan berhasil diperbarui" | | BLOCKED |
| TC014 | DELETE pengajuan cicilan admin | pengajuan_id: valid (status MENUNGGU) | 1. Login sebagai admin<br>2. DELETE /backend/api/admin/installment-applications.php<br>3. Body: {"pengajuan_id": 1} | Response 200, pesan "Pengajuan cicilan berhasil dihapus" | | BLOCKED |
| TC015 | DELETE pengajuan sudah disetujui | pengajuan_id: valid (status DISETUJUI) | 1. Login sebagai admin<br>2. DELETE /backend/api/admin/installment-applications.php<br>3. Body dengan ID yang sudah disetujui | Response 409, pesan "Pengajuan yang sudah disetujui tidak dapat dihapus" | | BLOCKED |

---

## Catatan untuk Pengisian

### Cara Mengisi Actual Result:
1. Jalankan test case sesuai langkah di kolom "Langkah"
2. Perhatikan response yang diterima (status code, body, pesan)
3. Isi kolom "Actual Result" dengan hasil yang didapat
4. Contoh: "Response 201, pesan 'Pengajuan cicilan berhasil dikirim'"

### Cara Mengisi Status:
- **PASS**: Jika Actual Result sesuai dengan Expected Result
- **FAIL**: Jika Actual Result tidak sesuai dengan Expected Result
- **BLOCKED**: Jika test case belum dijalankan atau ada kendala teknis

### Prioritas Test Case:
- **High Priority**: TC001, TC004, TC005, TC006, TC007 (autentikasi dan core functionality)
- **Medium Priority**: TC008, TC009, TC010 (validation)
- **Low Priority**: TC011, TC012, TC013, TC014, TC015 (admin operations)
