USE db_biaya_mahasiswa;

-- Shorten component names
UPDATE komponen_biaya 
SET nama_komponen = 'DPPS' 
WHERE nama_komponen LIKE '%Dana Pengembangan Program Studi%';

UPDATE komponen_biaya 
SET nama_komponen = 'BTS' 
WHERE nama_komponen LIKE '%Biaya Tetap Semester%';
