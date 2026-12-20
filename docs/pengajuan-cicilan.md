# Pengajuan Cicilan

## Alur sederhana

- Mahasiswa memilih tagihan yang masih memiliki sisa, mengisi jumlah cicilan yang diminta (2–12) dan alasan (10–500 karakter), lalu mengirim pengajuan.
- Satu tagihan hanya boleh memiliki satu pengajuan berstatus `MENUNGGU` atau `DISETUJUI`.
- Admin masuk ke `frontend/admin-installments.html`, meninjau alasan, lalu menyetujui atau menolak.
- Saat menyetujui, admin menentukan jumlah cicilan dan tanggal jatuh tempo pertama. Sistem membagi sisa tagihan rata dalam jadwal bulanan; selisih pembulatan rupiah ditambahkan ke cicilan awal.
- Penolakan wajib disertai alasan. Mahasiswa dapat melihat status, alasan penolakan, dan jadwal yang disetujui pada halaman pembayaran.

## Pengaturan admin lokal

Isi nilai berikut di `.env` (jangan commit nilai password):

```dotenv
ADMIN_USERNAME=admin
ADMIN_PASSWORD=ganti-dengan-password-kuat
```

Halaman admin: `frontend/admin-installments.html`.

## Database

Jalankan `database-sql/migrations/005_create_installment_applications.sql` satu kali pada database yang dipakai aplikasi. Migrasi ini membuat tabel `pengajuan_cicilan` dan `jadwal_cicilan`. Gunakan file ini khusus untuk fitur pengajuan cicilan; `005_create_cicilan.sql` adalah migrasi berbeda dan tidak membuat kedua tabel tersebut.

## Batas cakupan

Fitur ini menyimpan pengajuan, keputusan admin, dan jadwal. Perubahan status jadwal menjadi lunas saat Midtrans menerima pembayaran cicilan memerlukan integrasi lanjutan dengan alur transaksi pembayaran.
