CREATE TABLE IF NOT EXISTS cicilan (
    id INT AUTO_INCREMENT PRIMARY KEY,
    mahasiswa_id INT NOT NULL,
    tagihan_id INT NOT NULL,
    nomor_cicilan INT NOT NULL COMMENT 'Urutan cicilan (1, 2, 3, dst)',
    jumlah DECIMAL(12,2) NOT NULL,
    jatuh_tempo DATE NULL,
    status ENUM('belum_bayar', 'lunas') DEFAULT 'belum_bayar' COMMENT 'Status cicilan',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (mahasiswa_id) REFERENCES mahasiswa(id) ON DELETE CASCADE,
    FOREIGN KEY (tagihan_id) REFERENCES biaya_mahasiswa(id) ON DELETE CASCADE,
    INDEX idx_mahasiswa_id (mahasiswa_id),
    INDEX idx_tagihan_id (tagihan_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
