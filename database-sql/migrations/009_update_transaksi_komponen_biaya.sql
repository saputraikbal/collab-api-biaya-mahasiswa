USE db_biaya_mahasiswa;

-- Update tabel transaksi untuk menggunakan komponen_biaya_id
-- Perlu drop foreign key lama dan tambahkan kolom baru

-- Step 1: Drop foreign key lama
ALTER TABLE transaksi DROP FOREIGN KEY transaksi_ibfk_2;

-- Step 2: Rename kolom tagihan_id ke komponen_biaya_id
ALTER TABLE transaksi CHANGE COLUMN tagihan_id komponen_biaya_id INT NOT NULL;

-- Step 3: Tambah kolom cicilan_id (opsional, untuk tracking pembayaran cicilan)
ALTER TABLE transaksi ADD COLUMN cicilan_id INT NULL AFTER komponen_biaya_id;

-- Step 4: Update index
ALTER TABLE transaksi DROP INDEX idx_tagihan_id;
CREATE INDEX idx_komponen_biaya_id ON transaksi(komponen_biaya_id);
CREATE INDEX idx_cicilan_id ON transaksi(cicilan_id);

-- Step 5: Tambah foreign key baru
ALTER TABLE transaksi 
ADD CONSTRAINT fk_transaksi_komponen_biaya 
FOREIGN KEY (komponen_biaya_id) REFERENCES komponen_biaya(id) ON DELETE CASCADE,
ADD CONSTRAINT fk_transaksi_cicilan 
FOREIGN KEY (cicilan_id) REFERENCES cicilan(id) ON DELETE SET NULL;
