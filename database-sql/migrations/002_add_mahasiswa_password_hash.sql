USE db_biaya_mahasiswa;

ALTER TABLE mahasiswa
  ADD COLUMN password_hash VARCHAR(255) NULL AFTER npm;
