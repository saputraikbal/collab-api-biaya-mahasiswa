USE db_biaya_mahasiswa;

ALTER TABLE transaksi
  ADD COLUMN cicilan_ke TINYINT UNSIGNED NULL AFTER tagihan_id,
  ADD COLUMN gateway_token VARCHAR(100) NULL AFTER mode,
  ADD COLUMN gateway_redirect_url VARCHAR(1000) NULL AFTER gateway_token,
  ADD INDEX idx_transaksi_gateway_status (mode, status);
