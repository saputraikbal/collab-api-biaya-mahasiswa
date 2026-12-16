<?php
require __DIR__ . '/_bootstrap.php';

apiRequireMethod('GET');
$student = apiRequireStudent();

try {
    $pdo = apiDatabase();
    $stmt = $pdo->prepare(
        "SELECT COALESCE(SUM(total_biaya), 0) AS total_tagihan,
                COALESCE(SUM(sudah_dibayar), 0) AS total_dibayar,
                COALESCE(SUM(status_pembayaran = 'CICILAN'), 0) AS cicilan_aktif,
                MIN(CASE WHEN sisa_biaya > 0 THEN jatuh_tempo ELSE NULL END) AS jatuh_tempo
         FROM biaya_mahasiswa
         WHERE mahasiswa_id = :mahasiswa_id"
    );
    $stmt->execute(['mahasiswa_id' => $student['id']]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    apiRespond(200, [
        'success' => true,
        'data' => [
            'total_tagihan' => (float)$row['total_tagihan'],
            'total_dibayar' => (float)$row['total_dibayar'],
            'cicilan_aktif' => (int)$row['cicilan_aktif'],
            'jatuh_tempo' => $row['jatuh_tempo'],
        ],
    ]);
} catch (PDOException $e) {
    error_log('Payment summary query failed: ' . $e->getMessage());
    apiRespond(500, ['success' => false, 'message' => 'Ringkasan pembayaran gagal diambil.']);
}
