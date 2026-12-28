-- Migrasi data cicilan lama untuk komponen_biaya yang statusnya CICILAN tapi belum ada di tabel cicilan
-- Edit nilai jumlah_cicilan sesuai dengan data yang sebenarnya

USE db_biaya_mahasiswa;

-- Untuk komponen_biaya ID 24 (DPPS - Semester 6)
-- Asumsi: 2 cicilan, masing-masing 512500
-- Sudah dibayar: 523404.26 (1 cicilan sudah lunas + sisa kecil)
INSERT INTO cicilan (komponen_biaya_id, mahasiswa_id, status_pengajuan, nomor_cicilan, nominal, jatuh_tempo, status_pembayaran, admin_username, admin_reviewed_at)
VALUES 
(24, 3, 'DISETUJUI', 1, 512500.00, '2026-04-30', 'LUNAS', 'admin', NOW()),
(24, 3, 'DISETUJUI', 2, 512500.00, '2026-05-30', 'BELUM_DIBAYAR', 'admin', NOW());

-- Untuk komponen_biaya ID 25 (BTS - Semester 6)
-- Asumsi: 2 cicilan, masing-masing 2125000
-- Sudah dibayar: 2170212.77 (1 cicilan sudah lunas + sisa kecil)
INSERT INTO cicilan (komponen_biaya_id, mahasiswa_id, status_pengajuan, nomor_cicilan, nominal, jatuh_tempo, status_pembayaran, admin_username, admin_reviewed_at)
VALUES 
(25, 3, 'DISETUJUI', 1, 2125000.00, '2026-04-30', 'LUNAS', 'admin', NOW()),
(25, 3, 'DISETUJUI', 2, 2125000.00, '2026-05-30', 'BELUM_DIBAYAR', 'admin', NOW());

-- Untuk komponen_biaya ID 26 (SEMINAR - Semester 6)
-- Asumsi: 2 cicilan, masing-masing 50000
-- Sudah dibayar: 51063.83 (1 cicilan sudah lunas + sisa kecil)
INSERT INTO cicilan (komponen_biaya_id, mahasiswa_id, status_pengajuan, nomor_cicilan, nominal, jatuh_tempo, status_pembayaran, admin_username, admin_reviewed_at)
VALUES 
(26, 3, 'DISETUJUI', 1, 50000.00, '2026-04-30', 'LUNAS', 'admin', NOW()),
(26, 3, 'DISETUJUI', 2, 50000.00, '2026-05-30', 'BELUM_DIBAYAR', 'admin', NOW());

-- Untuk komponen_biaya ID 27 (CISCO - Semester 6)
-- Asumsi: 2 cicilan, masing-masing 250000
-- Sudah dibayar: 255319.15 (1 cicilan sudah lunas + sisa kecil)
INSERT INTO cicilan (komponen_biaya_id, mahasiswa_id, status_pengajuan, nomor_cicilan, nominal, jatuh_tempo, status_pembayaran, admin_username, admin_reviewed_at)
VALUES 
(27, 3, 'DISETUJUI', 1, 250000.00, '2026-04-30', 'LUNAS', 'admin', NOW()),
(27, 3, 'DISETUJUI', 2, 250000.00, '2026-05-30', 'BELUM_DIBAYAR', 'admin', NOW());

-- Perbaiki status komponen_biaya ID 31 dari BELUM_BAYAR ke CICILAN
UPDATE komponen_biaya 
SET status_pembayaran = 'CICILAN' 
WHERE id = 31;
