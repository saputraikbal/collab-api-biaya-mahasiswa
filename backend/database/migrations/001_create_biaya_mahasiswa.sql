CREATE DATABASE IF NOT EXISTS db_biaya_mahasiswa
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE db_biaya_mahasiswa;

DROP TABLE IF EXISTS biaya_mahasiswa;
DROP TABLE IF EXISTS mahasiswa;

CREATE TABLE mahasiswa (
  id INT AUTO_INCREMENT PRIMARY KEY,
  npm VARCHAR(20) NOT NULL UNIQUE,
  nama VARCHAR(120) NOT NULL,
  program_studi VARCHAR(100) NOT NULL,
  angkatan YEAR NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE biaya_mahasiswa (
  id INT AUTO_INCREMENT PRIMARY KEY,
  mahasiswa_id INT NOT NULL,
  semester TINYINT UNSIGNED NOT NULL,
  tahun_ajaran VARCHAR(20) NOT NULL,
  total_biaya DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  sudah_dibayar DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  sisa_biaya DECIMAL(12,2) GENERATED ALWAYS AS (GREATEST(total_biaya - sudah_dibayar, 0)) STORED,
  status_pembayaran ENUM('BELUM_BAYAR', 'CICILAN', 'LUNAS') NOT NULL DEFAULT 'BELUM_BAYAR',
  jatuh_tempo DATE NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_biaya_mahasiswa
    FOREIGN KEY (mahasiswa_id) REFERENCES mahasiswa(id)
    ON DELETE CASCADE
    ON UPDATE CASCADE,
  CONSTRAINT uq_mhs_semester_ta
    UNIQUE (mahasiswa_id, semester, tahun_ajaran),
  CONSTRAINT chk_nominal_biaya
    CHECK (total_biaya >= 0 AND sudah_dibayar >= 0 AND sudah_dibayar <= total_biaya)
) ENGINE=InnoDB;
