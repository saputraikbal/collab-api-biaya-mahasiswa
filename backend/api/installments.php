<?php
require __DIR__ . '/_bootstrap.php';

apiRequireMethod('GET');
$student = apiRequireStudent();

try {
    $pdo = apiDatabase();
    $stmt = $pdo->prepare(
        "SELECT id, semester, tahun_ajaran, total_biaya, sudah_dibayar,
                sisa_biaya, status_pembayaran
         FROM biaya_mahasiswa
         WHERE mahasiswa_id = :mahasiswa_id
           AND status_pembayaran = 'CICILAN'
           AND sisa_biaya > 0
         ORDER BY semester DESC"
    );
    $stmt->execute(['mahasiswa_id' => $student['id']]);
    $installments = [];

    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $total = (float)$row['total_biaya'];
        $paid = (float)$row['sudah_dibayar'];
        $currentInstallment = apiCurrentInstallment($row);
        if ($currentInstallment === null) {
            continue;
        }

        $installments[] = [
            'id' => (int)$row['id'],
            'nama' => apiBillName($row),
            'total' => $total,
            'dibayar' => $paid,
            'cicilan_ke' => $currentInstallment['cicilan_ke'],
            'total_cicilan' => $currentInstallment['total_cicilan'],
            'jumlah_cicilan' => $currentInstallment['sisa_cicilan'],
            'progress_persen' => $total > 0 ? round(($paid / $total) * 100, 2) : 0,
            'status' => 'aktif',
            'keterangan' => 'Pembayaran berikutnya: cicilan ke-' . $currentInstallment['cicilan_ke'] . ' dari 4.',
        ];
    }

    apiRespond(200, ['success' => true, 'data' => $installments]);
} catch (PDOException $e) {
    error_log('Payment installments query failed: ' . $e->getMessage());
    apiRespond(500, ['success' => false, 'message' => 'Data cicilan gagal diambil.']);
}
