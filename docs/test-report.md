# Test Report - Collab API Biaya Mahasiswa

## Ringkasan Testing

| Metric | Value |
|--------|-------|
| Total Test Case | 15 |
| PASS | 0 |
| FAIL | 0 |
| BLOCKED | 15 |
| Execution Date | - |
| Tester | - |
| Environment | Local Development |

---

## Daftar Bug yang Ditemukan

| ID Bug | Deskripsi | Prioritas | Status |
|--------|-----------|----------|--------|
| BUG001 | Animasi counting mati di payment page | Medium | Fixed |
| BUG002 | Status pengajuan numpuk tanpa scrollbar | Medium | Fixed |
| BUG003 | Parameter name error saat update status komponen_biaya | High | Fixed |
| BUG004 | Inkonsistensi naming field antar endpoint | High | Fixed |

---

## Detail Test Case Results

### Authentication

| ID | Deskripsi | Expected | Actual | Status |
|----|-----------|----------|--------|--------|
| TC001 | Login mahasiswa sukses | Response 200, redirect ke dashboard | | BLOCKED |
| TC002 | Login dengan password salah | Response 401, pesan error | | BLOCKED |
| TC003 | Login dengan input kosong | Response 422, pesan error | | BLOCKED |

### Installment Applications (Mahasiswa)

| ID | Deskripsi | Expected | Actual | Status |
|----|-----------|----------|--------|--------|
| TC004 | Ajukan cicilan valid | Response 201, pengajuan berhasil | | BLOCKED |
| TC005 | Ajukan cicilan ganda (konflik) | Response 409, pesan konflik | | BLOCKED |
| TC008 | Batas jumlah cicilan (min) | Response 422, pesan validasi | | BLOCKED |
| TC009 | Batas jumlah cicilan (max) | Response 422, pesan validasi | | BLOCKED |
| TC010 | Format tanggal tidak valid | Response 422, pesan validasi | | BLOCKED |
| TC011 | GET daftar pengajuan cicilan | Response 200, JSON dengan data | | BLOCKED |

### Installment Applications (Admin)

| ID | Deskripsi | Expected | Actual | Status |
|----|-----------|----------|--------|--------|
| TC006 | Akses admin endpoint tanpa autentikasi | Response 401/403, pesan error | | BLOCKED |
| TC007 | Akses resource ID tidak ada | Response 404, pesan not found | | BLOCKED |
| TC012 | GET daftar semua pengajuan (admin) | Response 200, JSON dengan data | | BLOCKED |
| TC013 | PUT edit pengajuan cicilan | Response 200, update berhasil | | BLOCKED |
| TC014 | DELETE pengajuan (status MENUNGGU) | Response 200, hapus berhasil | | BLOCKED |
| TC015 | DELETE pengajuan sudah disetujui | Response 409, pesan tidak bisa dihapus | | BLOCKED |

### Tagihan & Pembayaran

| ID | Deskripsi | Expected | Actual | Status |
|----|-----------|----------|--------|--------|
| - | GET daftar tagihan | Response 200, JSON dengan data | | BLOCKED |
| - | POST buat pembayaran | Response 200/201, transaksi dibuat | | BLOCKED |
| - | GET riwayat pembayaran | Response 200, JSON dengan data | | BLOCKED |

### Statistics

| ID | Deskripsi | Expected | Actual | Status |
|----|-----------|----------|--------|--------|
| - | GET statistik keuangan | Response 200, JSON dengan data | | BLOCKED |

---

## Kesimpulan

### Status Aplikasi
**BELUM SIAP RILIS** - Testing belum dilakukan sepenuhnya.

### Catatan
- Semua test case masih dalam status BLOCKED karena belum dieksekusi
- Bug yang ditemukan selama development sudah diperbaiki
- Perlu eksekusi test case untuk memastikan semua functionality berjalan sesuai expected

### Rekomendasi
1. Jalankan semua test case menggunakan Postman Collection yang sudah disediakan
2. Isi actual result dan update status di `docs/test-cases.md`
3. Jika ada test case yang FAIL, catat sebagai bug baru dan perbaiki
4. Ulangi testing setelah perbaikan bug
5. Jika semua test case PASS, aplikasi siap untuk rilis

### Next Steps
- [ ] Import Postman Collection
- [ ] Setup Environment Variables
- [ ] Jalankan semua test case
- [ ] Catat hasil testing
- [ ] Perbaiki bug jika ada
- [ ] Re-testing setelah perbaikan
