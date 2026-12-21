-- Populate kelas field with random values (Regular A or Regular B)
-- This migration fills the kelas field for existing records

UPDATE mahasiswa
SET kelas = CASE 
    WHEN RAND() < 0.5 THEN 'Regular A'
    ELSE 'Regular B'
END
WHERE kelas IS NULL;
