USE db_biaya_mahasiswa;

-- Tabel komponen_biaya (gabungan biaya_mahasiswa + rincian_biaya_mahasiswa)
-- Setiap komponen biaya menjadi tagihan terpisah
CREATE TABLE komponen_biaya (
  id INT AUTO_INCREMENT PRIMARY KEY,
  mahasiswa_id INT NOT NULL,
  semester TINYINT UNSIGNED NOT NULL,
  tahun_ajaran VARCHAR(20) NOT NULL,
  kode_komponen VARCHAR(50) NOT NULL COMMENT 'Kode komponen biaya (BTS, DPPS, SIDANG_PROPOSAL, dll)',
  nama_komponen VARCHAR(200) NOT NULL,
  nominal DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  sudah_dibayar DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  sisa_biaya DECIMAL(12,2) GENERATED ALWAYS AS (GREATEST(nominal - sudah_dibayar, 0)) STORED,
  status_pembayaran ENUM('BELUM_BAYAR', 'CICILAN', 'LUNAS') NOT NULL DEFAULT 'BELUM_BAYAR',
  jatuh_tempo DATE NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_komponen_mahasiswa
    FOREIGN KEY (mahasiswa_id) REFERENCES mahasiswa(id)
    ON DELETE CASCADE
    ON UPDATE CASCADE,
  CONSTRAINT uq_mhs_semester_ta_komponen
    UNIQUE (mahasiswa_id, semester, tahun_ajaran, kode_komponen),
  CONSTRAINT chk_nominal
    CHECK (nominal >= 0 AND sudah_dibayar >= 0 AND sudah_dibayar <= nominal)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Index untuk query yang sering digunakan
CREATE INDEX idx_komponen_mahasiswa_id ON komponen_biaya(mahasiswa_id);
CREATE INDEX idx_komponen_semester_ta ON komponen_biaya(semester, tahun_ajaran);
CREATE INDEX idx_komponen_status ON komponen_biaya(status_pembayaran);
