USE db_biaya_mahasiswa;

-- Tabel cicilan baru (gabungan pengajuan_cicilan + jadwal_cicilan + cicilan)
CREATE TABLE cicilan (
  id INT AUTO_INCREMENT PRIMARY KEY,
  komponen_biaya_id INT NOT NULL,
  mahasiswa_id INT NOT NULL,
  status_pengajuan ENUM('MENUNGGU', 'DISETUJUI', 'DITOLAK') NOT NULL DEFAULT 'MENUNGGU',
  nomor_cicilan TINYINT UNSIGNED NOT NULL COMMENT 'Urutan cicilan (1, 2, 3, dst)',
  nominal DECIMAL(12,2) NOT NULL,
  jatuh_tempo DATE NOT NULL,
  status_pembayaran ENUM('BELUM_DIBAYAR', 'LUNAS') NOT NULL DEFAULT 'BELUM_DIBAYAR',
  alasan VARCHAR(500) NULL,
  alasan_penolakan VARCHAR(500) NULL,
  admin_username VARCHAR(100) NULL,
  admin_reviewed_at DATETIME NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_cicilan_komponen
    FOREIGN KEY (komponen_biaya_id) REFERENCES komponen_biaya(id)
    ON DELETE CASCADE
    ON UPDATE CASCADE,
  CONSTRAINT fk_cicilan_mahasiswa
    FOREIGN KEY (mahasiswa_id) REFERENCES mahasiswa(id)
    ON DELETE CASCADE
    ON UPDATE CASCADE,
  CONSTRAINT uq_cicilan_komponen_nomor
    UNIQUE (komponen_biaya_id, nomor_cicilan),
  CONSTRAINT chk_nominal_cicilan
    CHECK (nominal >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Index untuk query yang sering digunakan
CREATE INDEX idx_cicilan_mahasiswa_id ON cicilan(mahasiswa_id);
CREATE INDEX idx_cicilan_komponen_id ON cicilan(komponen_biaya_id);
CREATE INDEX idx_cicilan_status_pengajuan ON cicilan(status_pengajuan);
CREATE INDEX idx_cicilan_status_pembayaran ON cicilan(status_pembayaran);
CREATE INDEX idx_cicilan_jatuh_tempo ON cicilan(jatuh_tempo);
