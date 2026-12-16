<?php
require __DIR__ . '/_bootstrap.php';

apiRequireMethod('GET');
$student = apiRequireStudent();

try {
    $pdo = apiDatabase();
    $stmt = $pdo->prepare(
        "SELECT b.id, b.mahasiswa_id, b.semester, b.tahun_ajaran, b.total_biaya,
                b.sudah_dibayar, b.sisa_biaya, b.status_pembayaran, b.jatuh_tempo,
                EXISTS (
                    SELECT 1 FROM transaksi t
                    WHERE t.tagihan_id = b.id AND t.status = 'pending'
                ) AS transaksi_pending
         FROM biaya_mahasiswa b
         WHERE b.mahasiswa_id = :mahasiswa_id
         ORDER BY b.sisa_biaya = 0, b.jatuh_tempo IS NULL, b.jatuh_tempo, b.semester"
    );
    $stmt->execute(['mahasiswa_id' => $student['id']]);
    $bills = [];
    $today = new DateTimeImmutable('today');

    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $bill) {
        $remaining = (float)$bill['sisa_biaya'];
        $paid = $remaining <= 0;
        $installment = $bill['status_pembayaran'] === 'CICILAN'
            ? apiCurrentInstallment($bill)
            : null;
        $hasPendingTransaction = (bool)$bill['transaksi_pending'];
        $dueDate = $bill['jatuh_tempo'];
        $dueDateValue = $dueDate === null ? null : new DateTimeImmutable($dueDate);
        $overdue = !$paid && $dueDateValue !== null && $dueDateValue < $today;
        $daysLate = $overdue ? (int)$today->diff($dueDateValue)->days : 0;
        $status = $paid
            ? 'paid'
            : ($hasPendingTransaction
                ? 'pending'
                : ($overdue
                    ? 'overdue'
                    : ($installment !== null ? 'installment' : 'unpaid')));
        $bills[] = [
            'id' => (int)$bill['id'],
            'mahasiswa_id' => (int)$bill['mahasiswa_id'],
            'nama_tagihan' => apiBillName($bill),
            'jumlah' => $installment['sisa_cicilan'] ?? $remaining,
            'total' => (float)$bill['total_biaya'],
            'dibayar' => (float)$bill['sudah_dibayar'],
            'dapat_dibayar' => !$paid && !$hasPendingTransaction,
            'status' => $status,
            'cicilan_ke' => $installment['cicilan_ke'] ?? null,
            'total_cicilan' => $installment['total_cicilan'] ?? null,
            'jatuh_tempo' => $dueDate,
            'keterangan' => $hasPendingTransaction
                ? 'Menunggu konfirmasi pembayaran'
                : ($overdue
                    ? 'Terlambat ' . $daysLate . ' hari'
                    : ($installment !== null
                        ? 'Cicilan ke-' . $installment['cicilan_ke'] . ' dari 4'
                        : null)),
        ];
    }

    apiRespond(200, ['success' => true, 'data' => $bills]);
} catch (PDOException $e) {
    error_log('Payment bills query failed: ' . $e->getMessage());
    apiRespond(500, ['success' => false, 'message' => 'Data tagihan gagal diambil.']);
}
