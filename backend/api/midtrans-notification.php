<?php
require __DIR__ . '/_bootstrap.php';

apiRequireMethod('POST');
$config = apiConfig();
$serverKey = $config['midtrans']['server_key'];
if ($serverKey === '') {
    apiRespond(503, ['success' => false, 'message' => 'Konfigurasi Midtrans Sandbox belum tersedia.']);
}

$notification = apiReadJson();
$orderId = (string)($notification['order_id'] ?? '');
$statusCode = (string)($notification['status_code'] ?? '');
$grossAmount = (string)($notification['gross_amount'] ?? '');
$signature = (string)($notification['signature_key'] ?? '');
$gatewayStatus = (string)($notification['transaction_status'] ?? '');
$fraudStatus = (string)($notification['fraud_status'] ?? '');

if ($orderId === '' || $statusCode === '' || $grossAmount === '' || $signature === '' || $gatewayStatus === '') {
    apiRespond(400, ['success' => false, 'message' => 'Notifikasi Midtrans tidak lengkap.']);
}

$expectedSignature = hash('sha512', $orderId . $statusCode . $grossAmount . $serverKey);
if (!hash_equals(strtolower($expectedSignature), strtolower($signature))) {
    apiRespond(401, ['success' => false, 'message' => 'Signature notifikasi Midtrans tidak valid.']);
}

$pdo = null;
try {
    $pdo = apiDatabase();
    $pdo->beginTransaction();

    $stmt = $pdo->prepare(
        'SELECT id, transaksi_id, mahasiswa_id, tagihan_id, jumlah, status, mode
         FROM transaksi
         WHERE transaksi_id = :transaksi_id AND mode = \'gateway\'
         FOR UPDATE'
    );
    $stmt->execute(['transaksi_id' => $orderId]);
    $transaction = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$transaction) {
        $pdo->rollBack();
        apiRespond(404, ['success' => false, 'message' => 'Transaksi gateway tidak ditemukan.']);
    }

    $expectedCents = (int)round((float)$transaction['jumlah'] * 100);
    $receivedCents = is_numeric($grossAmount) ? (int)round((float)$grossAmount * 100) : -1;
    if ($expectedCents !== $receivedCents) {
        $pdo->rollBack();
        apiRespond(422, ['success' => false, 'message' => 'Nominal notifikasi tidak sesuai transaksi.']);
    }

    $isSuccess = $gatewayStatus === 'settlement' ||
        $gatewayStatus === 'capture' && $fraudStatus === 'accept';
    $isFailure = in_array($gatewayStatus, ['deny', 'cancel', 'expire'], true);

    if (!$isSuccess && !$isFailure && $gatewayStatus !== 'pending') {
        $pdo->commit();
        apiRespond(200, ['success' => true, 'message' => 'Status Midtrans tidak memerlukan perubahan.']);
    }

    if ($transaction['status'] === 'sukses') {
        $pdo->commit();
        apiRespond(200, ['success' => true, 'message' => 'Notifikasi sudah diproses sebelumnya.']);
    }

    if ($isSuccess) {
        $update = $pdo->prepare(
            "UPDATE transaksi SET status = 'sukses'
             WHERE id = :id AND status <> 'sukses'"
        );
        $update->execute(['id' => $transaction['id']]);
        apiApplySuccessfulPayment($pdo, $transaction);
    } elseif ($isFailure) {
        $update = $pdo->prepare(
            "UPDATE transaksi SET status = 'gagal'
             WHERE id = :id AND status <> 'sukses'"
        );
        $update->execute(['id' => $transaction['id']]);
        $billUpdate = $pdo->prepare(
            "UPDATE biaya_mahasiswa b
             SET b.status_transaksi = 'GAGAL'
             WHERE b.id = :tagihan_id
               AND b.mahasiswa_id = :mahasiswa_id
               AND NOT EXISTS (
                   SELECT 1 FROM transaksi t
                   WHERE t.tagihan_id = b.id AND t.status = 'pending'
               )"
        );
        $billUpdate->execute([
            'tagihan_id' => $transaction['tagihan_id'],
            'mahasiswa_id' => $transaction['mahasiswa_id'],
        ]);
    }

    $pdo->commit();
    apiRespond(200, ['success' => true, 'message' => 'Notifikasi Midtrans tervalidasi dan diproses.']);
} catch (PDOException $e) {
    if ($pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Midtrans notification database error: ' . $e->getMessage());
    apiRespond(500, ['success' => false, 'message' => 'Notifikasi belum dapat diproses. Midtrans dapat mencoba kembali.']);
} catch (RuntimeException $e) {
    if ($pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Midtrans notification consistency error: ' . $e->getMessage());
    apiRespond(500, ['success' => false, 'message' => 'Pembaruan pembayaran gagal. Notifikasi dapat dicoba kembali.']);
}
