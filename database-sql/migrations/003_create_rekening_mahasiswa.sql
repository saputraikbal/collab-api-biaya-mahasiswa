-- Migration: Create rekening_mahasiswa table
-- Description: Table untuk menyimpan data rekening bank mahasiswa untuk pembayaran
-- Created: 2024-12-16

CREATE TABLE IF NOT EXISTS rekening_mahasiswa (
  id INT AUTO_INCREMENT PRIMARY KEY,
  mahasiswa_id INT NOT NULL,
  nama_pemilik VARCHAR(100) NOT NULL,
  bank VARCHAR(50) NOT NULL,
  nomor_rekening VARCHAR(50) NOT NULL,
  is_default BOOLEAN DEFAULT FALSE,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (mahasiswa_id) REFERENCES mahasiswa(id) ON DELETE CASCADE,
  UNIQUE KEY unique_rekening (mahasiswa_id, bank, nomor_rekening)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Add index for faster queries
CREATE INDEX idx_mahasiswa_id ON rekening_mahasiswa(mahasiswa_id);
CREATE INDEX idx_bank ON rekening_mahasiswa(bank);
