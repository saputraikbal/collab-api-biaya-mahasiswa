USE db_biaya_mahasiswa;

-- Migrasi data dari biaya_mahasiswa + rincian_biaya_mahasiswa ke komponen_biaya
-- Migrasi data dari pengajuan_cicilan + jadwal_cicilan + cicilan ke cicilan baru

-- Step 1: Migrasi komponen biaya
INSERT INTO komponen_biaya (mahasiswa_id, semester, tahun_ajaran, kode_komponen, nama_komponen, nominal, sudah_dibayar, status_pembayaran, jatuh_tempo, created_at, updated_at)
SELECT 
    bm.mahasiswa_id,
    bm.semester,
    bm.tahun_ajaran,
    rb.kode_komponen,
    rb.nama_komponen,
    rb.nominal,
    CASE 
        WHEN bm.status_pembayaran = 'LUNAS' THEN rb.nominal
        WHEN bm.status_pembayaran = 'CICILAN' THEN (rb.nominal * (bm.sudah_dibayar / bm.total_biaya))
        ELSE 0
    END as sudah_dibayar,
    CASE 
        WHEN bm.status_pembayaran = 'LUNAS' THEN 'LUNAS'
        WHEN bm.status_pembayaran = 'CICILAN' THEN 'CICILAN'
        ELSE 'BELUM_BAYAR'
    END as status_pembayaran,
    bm.jatuh_tempo,
    bm.created_at,
    bm.updated_at
FROM biaya_mahasiswa bm
JOIN rincian_biaya_mahasiswa rb ON rb.biaya_mahasiswa_id = bm.semester
WHERE NOT EXISTS (
    SELECT 1 FROM komponen_biaya kb 
    WHERE kb.mahasiswa_id = bm.mahasiswa_id 
    AND kb.semester = bm.semester 
    AND kb.tahun_ajaran = bm.tahun_ajaran 
    AND kb.kode_komponen = rb.kode_komponen
);

-- Step 2: Migrasi cicilan dari pengajuan_cicilan + jadwal_cicilan
INSERT INTO cicilan (komponen_biaya_id, mahasiswa_id, status_pengajuan, nomor_cicilan, nominal, jatuh_tempo, status_pembayaran, alasan, alasan_penolakan, admin_username, admin_reviewed_at, created_at, updated_at)
SELECT 
    kb.id as komponen_biaya_id,
    pc.mahasiswa_id,
    pc.status as status_pengajuan,
    jc.cicilan_ke as nomor_cicilan,
    jc.nominal,
    jc.jatuh_tempo,
    CASE 
        WHEN jc.status = 'LUNAS' THEN 'LUNAS'
        ELSE 'BELUM_DIBAYAR'
    END as status_pembayaran,
    pc.alasan,
    pc.alasan_penolakan,
    pc.admin_username,
    pc.reviewed_at as admin_reviewed_at,
    pc.created_at,
    pc.created_at
FROM pengajuan_cicilan pc
JOIN jadwal_cicilan jc ON jc.pengajuan_id = pc.id
JOIN komponen_biaya kb ON kb.mahasiswa_id = pc.mahasiswa_id AND kb.id = pc.tagihan_id
WHERE NOT EXISTS (
    SELECT 1 FROM cicilan c 
    WHERE c.komponen_biaya_id = kb.id 
    AND c.nomor_cicilan = jc.cicilan_ke
);

-- Catatan: 
-- Step 3 untuk migrasi dari tabel cicilan lama dihapus karena tabel cicilan lama sudah tidak ada
-- dan sudah diganti dengan tabel cicilan baru dari 007_create_cicilan_new.sql
