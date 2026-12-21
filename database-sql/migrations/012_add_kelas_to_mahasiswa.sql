-- Add kelas field to mahasiswa table
-- This field stores the class (A, B, C, D, etc.) for filtering purposes

ALTER TABLE mahasiswa
ADD COLUMN kelas VARCHAR(10) NULL AFTER angkatan;

-- Add index for faster queries by kelas
CREATE INDEX idx_mahasiswa_kelas ON mahasiswa(kelas);
