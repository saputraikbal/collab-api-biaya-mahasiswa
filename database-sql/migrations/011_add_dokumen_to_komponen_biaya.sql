-- Add dokumen field to komponen_biaya table
-- This field stores the path to the uploaded document (e.g., surat pernyataan resmi)

ALTER TABLE komponen_biaya
ADD COLUMN dokumen VARCHAR(255) NULL AFTER created_at;

-- Add index for faster queries by dokumen
CREATE INDEX idx_komponen_biaya_dokumen ON komponen_biaya(dokumen);
