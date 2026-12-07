USE db_biaya_mahasiswa;

INSERT INTO mahasiswa (npm, nama, program_studi, angkatan) VALUES
('11523049', 'Mochamad Ikbal Saputra', 'Sistem Informasi', 2023),
('11523059', 'Yayan Puryansyah', 'Sistem Informasi', 2023),
('11523054', 'Zainal Abidin B', 'Sistem Informasi', 2023);

INSERT INTO biaya_mahasiswa (
  mahasiswa_id,
  semester,
  tahun_ajaran,
  total_biaya,
  sudah_dibayar,
  status_pembayaran,
  jatuh_tempo
) VALUES
(1, 7, '2026/2027 Ganjil', 6500000.00, 6500000.00, 'LUNAS', '2026-09-15'),
(2, 7, '2026/2027 Ganjil', 6500000.00, 3500000.00, 'CICILAN', '2026-09-15'),
(3, 5, '2026/2027 Ganjil', 6000000.00, 0.00, 'BELUM_BAYAR', '2026-09-15');
