USE db_biaya_mahasiswa;

ALTER TABLE biaya_mahasiswa
  ADD COLUMN status_transaksi ENUM('BELUM_BAYAR', 'PENDING', 'SUKSES', 'GAGAL')
    NOT NULL DEFAULT 'BELUM_BAYAR' AFTER status_pembayaran,
  ADD COLUMN tanggal_bayar DATETIME NULL AFTER jatuh_tempo;

CREATE TABLE transaksi (
  id INT AUTO_INCREMENT PRIMARY KEY,
  transaksi_id VARCHAR(50) NOT NULL UNIQUE,
  mahasiswa_id INT NOT NULL,
  tagihan_id INT NOT NULL,
  jumlah DECIMAL(15,2) NOT NULL,
  metode_pembayaran VARCHAR(50) NOT NULL,
  status ENUM('pending', 'sukses', 'gagal') NOT NULL DEFAULT 'pending',
  mode ENUM('development_simulation', 'gateway') NOT NULL DEFAULT 'development_simulation',
  tanggal_waktu DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_transaksi_mahasiswa
    FOREIGN KEY (mahasiswa_id) REFERENCES mahasiswa(id)
    ON DELETE CASCADE
    ON UPDATE CASCADE,
  CONSTRAINT fk_transaksi_tagihan
    FOREIGN KEY (tagihan_id) REFERENCES biaya_mahasiswa(id)
    ON DELETE CASCADE
    ON UPDATE CASCADE,
  INDEX idx_transaksi_mahasiswa_tanggal (mahasiswa_id, tanggal_waktu),
  INDEX idx_transaksi_tagihan_status (tagihan_id, status)
) ENGINE=InnoDB;
