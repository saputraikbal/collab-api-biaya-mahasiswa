-- Migration: Create table transaksi
-- Created: 2024-12-17
-- Description: Table untuk menyimpan record transaksi pembayaran mahasiswa

CREATE TABLE IF NOT EXISTS transaksi (
    id INT AUTO_INCREMENT PRIMARY KEY,
    mahasiswa_id INT NOT NULL,
    tagihan_id INT NOT NULL,
    order_id VARCHAR(100) NOT NULL UNIQUE COMMENT 'Order ID dari Midtrans',
    metode_pembayaran VARCHAR(100) NOT NULL COMMENT 'Metode pembayaran yang dipilih',
    jumlah DECIMAL(15,2) NOT NULL COMMENT 'Jumlah pembayaran',
    rekening_id INT NULL COMMENT 'ID rekening yang digunakan (jika ada)',
    status ENUM('pending', 'success', 'failed', 'refunded') DEFAULT 'pending' COMMENT 'Status transaksi',
    payment_url TEXT NULL COMMENT 'URL pembayaran dari Midtrans',
    payment_type VARCHAR(50) NULL COMMENT 'Tipe pembayaran dari Midtrans (VA, QRIS, dll)',
    gross_amount DECIMAL(15,2) NULL COMMENT 'Jumlah dari Midtrans response',
    transaction_time DATETIME NULL COMMENT 'Waktu transaksi dari Midtrans',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    INDEX idx_mahasiswa_id (mahasiswa_id),
    INDEX idx_tagihan_id (tagihan_id),
    INDEX idx_order_id (order_id),
    INDEX idx_status (status),
    INDEX idx_created_at (created_at),
    
    FOREIGN KEY (mahasiswa_id) REFERENCES mahasiswa(id) ON DELETE CASCADE,
    FOREIGN KEY (tagihan_id) REFERENCES biaya_mahasiswa(id) ON DELETE CASCADE,
    FOREIGN KEY (rekening_id) REFERENCES rekening_mahasiswa(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
