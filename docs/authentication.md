# Autentikasi mahasiswa

Login menggunakan NPM dan password yang hash-nya disimpan di kolom
`mahasiswa.password_hash`. Password lama tidak dapat digunakan otomatis karena
data mahasiswa sebelumnya hanya memiliki NPM dan profil.

## Menyiapkan database

Jalankan `database-sql/migrations/002_add_mahasiswa_password_hash.sql` satu kali
pada database `db_biaya_mahasiswa`. Migrasi menambahkan kolom nullable agar data
mahasiswa lama tetap utuh. Akun tanpa password hash belum bisa login.

## Mengatur password akun

Dari root proyek, jalankan perintah berikut untuk setiap mahasiswa:

```powershell
php backend/set-student-password.php 11523049
```

Masukkan password minimal 8 karakter dan konfirmasi saat diminta. Password
diproses dengan `password_hash()` dan hanya hash yang disimpan ke database.
Jalankan perintah ini pada terminal lokal yang tepercaya.

Setelah itu, mahasiswa login menggunakan NPM, password yang telah ditetapkan,
dan menyelesaikan reCAPTCHA. Endpoint membuat sesi PHP untuk akun yang valid.
Halaman dashboard belum termasuk dalam perubahan ini.
