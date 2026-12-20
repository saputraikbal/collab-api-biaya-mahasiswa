USE db_biaya_mahasiswa;

CREATE TABLE pengajuan_cicilan (
  id INT AUTO_INCREMENT PRIMARY KEY,
  mahasiswa_id INT NOT NULL,
  tagihan_id INT NOT NULL,
  alasan VARCHAR(500) NOT NULL,
  jumlah_cicilan_diminta TINYINT UNSIGNED NOT NULL,
  status ENUM('MENUNGGU', 'DISETUJUI', 'DITOLAK') NOT NULL DEFAULT 'MENUNGGU',
  jumlah_cicilan_disetujui TINYINT UNSIGNED NULL,
  tanggal_cicilan_pertama DATE NULL,
  alasan_penolakan VARCHAR(500) NULL,
  admin_username VARCHAR(100) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  reviewed_at DATETIME NULL,
  CONSTRAINT fk_pengajuan_mahasiswa
    FOREIGN KEY (mahasiswa_id) REFERENCES mahasiswa(id)
    ON DELETE CASCADE
    ON UPDATE CASCADE,
  CONSTRAINT fk_pengajuan_tagihan
    FOREIGN KEY (tagihan_id) REFERENCES biaya_mahasiswa(id)
    ON DELETE CASCADE
    ON UPDATE CASCADE,
  INDEX idx_pengajuan_status_created (status, created_at),
  INDEX idx_pengajuan_mahasiswa_tagihan (mahasiswa_id, tagihan_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE jadwal_cicilan (
  id INT AUTO_INCREMENT PRIMARY KEY,
  pengajuan_id INT NOT NULL,
  cicilan_ke TINYINT UNSIGNED NOT NULL,
  nominal DECIMAL(12,2) NOT NULL,
  jatuh_tempo DATE NOT NULL,
  status ENUM('BELUM_DIBAYAR', 'MENUNGGU_PEMBAYARAN', 'LUNAS')
    NOT NULL DEFAULT 'BELUM_DIBAYAR',
  CONSTRAINT fk_jadwal_pengajuan
    FOREIGN KEY (pengajuan_id) REFERENCES pengajuan_cicilan(id)
    ON DELETE CASCADE
    ON UPDATE CASCADE,
  CONSTRAINT uq_jadwal_pengajuan_cicilan UNIQUE (pengajuan_id, cicilan_ke)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
