
<?php
require __DIR__ . '/_bootstrap.php';

apiRequireMethod('GET');
$student = apiRequireStudent();

try {
    $pdo = apiDatabase();

    $stmt = $pdo->prepare(
        'SELECT t.transaksi_id, t.jumlah, t.metode_pembayaran,
                t.status, t.mode, t.cicilan_ke, t.tanggal_waktu,
                b.semester, b.tahun_ajaran
         FROM transaksi t
         JOIN biaya_mahasiswa b ON b.id = t.tagihan_id
         WHERE t.mahasiswa_id = :mahasiswa_id
         ORDER BY t.tanggal_waktu DESC, t.id DESC'
    );

    $stmt->execute(['mahasiswa_id' => $student['id']]);

    $history = [];

    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $history[] = [
            'transaksi_id' => $row['transaksi_id'],
            'tagihan' => apiBillName($row),
            'jumlah' => (float)$row['jumlah'],
            'metode' => apiPaymentMethodName($row['metode_pembayaran']),
            'tanggal' => $row['tanggal_waktu'],
            'status' => $row['status'],
            'mode' => $row['mode'],
            'cicilan_ke' => $row['cicilan_ke'] === null
                ? null
                : (int)$row['cicilan_ke'],
            'total_cicilan' => $row['cicilan_ke'] === null ? null : 4,
        ];
    }

    apiRespond(200, [
        'success' => true,
        'data' => $history
    ]);

} catch (PDOException $e) {
    error_log('Payment history query failed: ' . $e->getMessage());

    apiRespond(500, [
        'success' => false,
        'message' => 'Riwayat pembayaran gagal diambil.'
    ]);
}
