# Testing Report - Collab API Biaya Mahasiswa

## Overview
Dokumen ini berisi step-by-step testing yang dapat dilakukan secara otomatis dan manual untuk proyek collab-api-biaya-mahasiswa.

---

## Bagian 1: Yang Bisa Dilakukan Secara Otomatis (Oleh AI)

### 1.1 Daftar Test Case
**Status:** ✅ Selesai
**File:** `docs/test-cases.md`

**Step yang dilakukan:**
1. Membuat file `docs/test-cases.md`
2. Menyusun 8+ skenario test case dengan format:
   - ID Test Case
   - Deskripsi
   - Input
   - Langkah
   - Expected Result
   - Actual Result (dikosongkan untuk diisi manual)
   - Status (BLOCKED sementara)

**Skenario yang dibuat:**
- TC001: Login mahasiswa sukses
- TC002: Login dengan password salah
- TC003: Login dengan input kosong
- TC004: Ajukan cicilan valid
- TC005: Ajukan cicilan ganda (konflik 409)
- TC006: Akses admin endpoint tanpa autentikasi (403)
- TC007: Akses resource dengan ID tidak ada (404)
- TC008: Batas jumlah cicilan (di bawah minimum)
- TC009: Batas jumlah cicilan (di atas maksimum)
- TC010: Format tanggal jatuh tempo tidak valid

---

### 1.2 Postman Collection
**Status:** ✅ Selesai
**File:** `postman/Collab-API-Biaya-Mahasiswa.postman_collection.json`

**Step yang dilakukan:**
1. Membuat file Postman Collection JSON di folder `postman/`
2. Menambahkan endpoint-endpoint berikut dengan assertion:
   - GET `/backend/api/installment-applications.php` - Assertion: status 200, JSON format
   - POST `/backend/api/installment-applications.php` - Assertion: status 201, JSON format
   - PUT `/backend/api/admin/installment-applications.php` - Assertion: status 200, JSON format
   - DELETE `/backend/api/admin/installment-applications.php` - Assertion: status 200, JSON format
   - GET `/backend/api/tagihan.php` - Assertion: status 200, JSON format
   - POST `/backend/api/payment.php` - Assertion: status 200/201, JSON format
3. Menambahkan environment variables placeholder (base_url, csrf_token, session_id)
4. Menambahkan pre-request script untuk CSRF token (placeholder)

---

### 1.3 Template Test Report
**Status:** ✅ Selesai
**File:** `docs/test-report.md`

**Step yang dilakukan:**
1. Membuat file `docs/test-report.md`
2. Menyusun template dengan section:
   - Ringkasan Testing
   - Daftar Bug yang Ditemukan
   - Detail Test Case Results
   - Kesimpulan
3. Membuat tabel bug dengan kolom: ID, Deskripsi, Prioritas, Status
4. Membuat tabel test case summary dengan kolom: Total, PASS, FAIL, BLOCKED

---

## Bagian 2: Yang Harus Dilakukan Secara Manual (Oleh User)

### 2.1 Jalankan Postman Collection
**File yang dibutuhkan:** `postman/Collab-API-Biaya-Mahasiswa.postman_collection.json`

**Step-by-step:**
1. Buka Postman
2. Klik "Import" di pojok kiri atas
3. Pilih file `postman/Collab-API-Biaya-Mahasiswa.postman_collection.json`
4. Collection akan muncul di sidebar kiri dengan nama "Collab API Biaya Mahasiswa"
5. Setup Environment:
   - Klik "Manage Environments" (ikon gear di pojok kanan atas)
   - Buat environment baru dengan nama "Dev" atau "Local"
   - Tambahkan variable:
     - `base_url`: `http://localhost` (atau URL server Anda)
     - `csrf_token`: (kosongkan dulu, akan diisi otomatis nanti)
     - `session_id`: (kosongkan dulu)
6. Jalankan test case satu per satu:
   - Buka request pertama (GET installment-applications)
   - Klik tab "Tests"
   - Review assertion yang sudah disiapkan
   - Klik "Send"
   - Periksa response dan hasil assertion
   - Catat hasil di `docs/test-cases.md` kolom "Actual Result" dan "Status"
7. Ulangi untuk semua request dalam collection

**Catatan Penting:**
- Untuk request yang butuh autentikasi (POST, PUT, DELETE), Anda perlu login terlebih dahulu melalui browser untuk mendapatkan session cookie
- Copy session cookie dari browser dan set di Postman headers: `Cookie: PHPSESSID=xyz123`
- CSRF token perlu diambil dari response sebelumnya atau dari meta tag di halaman login

---

### 2.2 Isi Actual Result di Test Cases
**File yang dibutuhkan:** `docs/test-cases.md`

**Step-by-step:**
1. Buka file `docs/test-cases.md`
2. Untuk setiap test case (TC001 - TC010):
   - Jalankan test case sesuai deskripsi (bisa via Postman atau browser)
   - Perhatikan response yang diterima
   - Isi kolom "Actual Result" dengan hasil yang didapat
   - Ubah "Status" dari BLOCKED menjadi:
     - PASS jika sesuai dengan Expected Result
     - FAIL jika tidak sesuai
3. Simpan file

---

### 2.3 Isi Test Report Final
**File yang dibutuhkan:** `docs/test-report.md`

**Step-by-step:**
1. Buka file `docs/test-report.md`
2. Isi "Ringkasan Testing":
   - Total test case: 10
   - Jumlah PASS: (isi berdasarkan hasil test-cases.md)
   - Jumlah FAIL: (isi berdasarkan hasil test-cases.md)
   - Jumlah BLOCKED: (isi berdasarkan hasil test-cases.md)
3. Isi "Daftar Bug yang Ditemukan":
   - Jika ada test case yang FAIL, catat sebagai bug
   - Beri ID bug (BUG001, BUG002, dst)
   - Deskripsikan error yang terjadi
   - Tentukan prioritas (High/Medium/Low)
   - Set status (Open/Fixed)
4. Isi "Detail Test Case Results":
   - Copy dari `docs/test-cases.md` yang sudah diisi
5. Isi "Kesimpulan":
   - Tulis kesimpulan apakah aplikasi siap rilis atau belum
   - Berikan rekomendasi jika ada bug yang perlu diperbaiki

---

### 2.4 Unit Test Otomatis (Opsional)
**Status:** Belum dibuat (sesuai kesepakatan tim)

**Jika ingin dibuat, berikut step yang bisa dilakukan:**
1. Tentukan framework: Jest (JS) atau PyTest (Python)
2. Buat folder `tests/` di root project
3. Buat test file untuk fungsi validasi:
   - `tests/validation.test.js` atau `tests/validation_test.py`
4. Test case yang bisa diotomasi:
   - Validasi format tanggal (YYYY-MM-DD)
   - Validasi range jumlah cicilan (2-12)
   - Perhitungan nominal cicilan per bulan
   - Validasi input kosong
5. Jalankan test dengan command:
   - Jest: `npm test`
   - PyTest: `pytest tests/`

**Step-by-step jika ingin saya buat:**
1. Beritahu saya framework yang dipilih (Jest atau PyTest)
2. Saya akan membuat test file dan konfigurasi
3. Anda jalankan test dan catat hasilnya

---

## Bagian 3: Bug yang Sudah Ditemukan (Dari Development Sebelumnya)

### BUG001: Animasi Counting Mati di Payment Page
- **Deskripsi:** Animasi counting pada card statistik di payment-page.html tidak berjalan
- **Penyebab:** Fungsi `loadStatistics` langsung set `textContent` tanpa menggunakan `animateValue`
- **Status:** ✅ Fixed
- **Prioritas:** Medium

### BUG002: Status Pengajuan Numpuk
- **Deskripsi:** Daftar pengajuan cicilan menumpuk tanpa scrollbar di payment-page.html
- **Penyebab:** Tidak ada max-height pada container
- **Status:** ✅ Fixed
- **Prioritas:** Medium

### BUG003: Parameter Name Error
- **Deskripsi:** Error saat update status komponen_biaya ke CICILAN
- **Penyebab:** Nama parameter tidak sesuai di query
- **Status:** ✅ Fixed
- **Prioritas:** High

### BUG004: Inkonsistensi Naming Field
- **Deskripsi:** Field naming tidak konsisten antara endpoint (tagihan_id vs komponen_biaya_id)
- **Penyebab:** Tidak ada standar naming convention
- **Status:** ✅ Fixed
- **Prioritas:** High

---

## Bagian 4: Checklist Testing

### Otomatis (Sudah Selesai)
- [x] Buat daftar test case
- [x] Buat Postman Collection
- [x] Buat template test report

### Manual (Perlu Dilakukan User)
- [ ] Import Postman Collection
- [ ] Setup Postman Environment
- [ ] Jalankan semua request di Postman
- [ ] Catat actual result di test-cases.md
- [ ] Update status (PASS/FAIL) di test-cases.md
- [ ] Isi test report final
- [ ] (Opsional) Buat dan jalankan unit test

---

## Catatan Tambahan

### Environment yang Dibutuhkan
- PHP server (XAMPP/Laragon/PHP built-in server)
- Browser (Chrome/Firefox) untuk testing manual
- Postman Desktop atau Postman Web
- (Opsional) Node.js untuk Jest atau Python untuk PyTest

### Credentials untuk Testing
- Gunakan data mahasiswa dan admin yang sudah ada di database
- Jangan gunakan credentials asli di production untuk testing
- Password dan token tidak dicantumkan dalam dokumentasi ini

### URL Base
- Local: `http://localhost/collab-api-biaya-mahasiswa`
- Sesuaikan dengan konfigurasi server Anda
