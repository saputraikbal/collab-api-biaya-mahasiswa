<?php
require __DIR__ . '/_bootstrap.php';

apiRequireMethod('POST');
$student = apiRequireStudent();
apiRequireCsrf();
$payload = apiReadJson();

$billId = filter_var($payload['tagihan_id'] ?? null, FILTER_VALIDATE_INT);
$method = apiPaymentMethodCode((string)($payload['metode_pembayaran'] ?? ''));
if (!$billId || $billId < 1 || $method === null) {
    apiRespond(422, ['success' => false, 'message' => 'Tagihan atau metode pembayaran tidak valid.']);
}

$config = apiConfig();
$mode = $config['app']['payment_mode'];
$developmentMode = $mode === 'development';
$midtransSandboxMode = $mode === 'midtrans_sandbox';
if ($config['app']['environment'] !== 'local' || !$developmentMode && !$midtransSandboxMode) {
    apiRespond(503, [
        'success' => false,
        'message' => 'Pembayaran hanya tersedia pada mode development lokal atau Midtrans Sandbox lokal.',
    ]);
}
if ($midtransSandboxMode && $config['midtrans']['server_key'] === '') {
    apiRespond(503, [
        'success' => false,
        'message' => 'MIDTRANS_SERVER_KEY belum diatur. Isi dengan Server Key Sandbox pada file .env lokal.',
    ]);
}

$pdo = null;
$transactionId = null;
$bill = null;
$amount = 0.0;
$installmentNumber = null;

try {
    $pdo = apiDatabase();
    $pdo->beginTransaction();

    $billStmt = $pdo->prepare(
        'SELECT id, semester, tahun_ajaran, total_biaya, sudah_dibayar, sisa_biaya, status_pembayaran
         FROM biaya_mahasiswa
         WHERE id = :id AND mahasiswa_id = :mahasiswa_id
         FOR UPDATE'
    );
    $billStmt->execute(['id' => $billId, 'mahasiswa_id' => $student['id']]);
    $bill = $billStmt->fetch(PDO::FETCH_ASSOC);

    if (!$bill) {
        $pdo->rollBack();
        apiRespond(404, ['success' => false, 'message' => 'Tagihan tidak ditemukan.']);
    }

    $remainingCents = (int)round((float)$bill['sisa_biaya'] * 100);
    if ($remainingCents <= 0) {
        $pdo->rollBack();
        apiRespond(409, ['success' => false, 'message' => 'Tagihan ini sudah lunas atau tidak dapat dibayar.']);
    }

    $installment = $bill['status_pembayaran'] === 'CICILAN'
        ? apiCurrentInstallment($bill)
        : null;
    $amount = $installment['sisa_cicilan'] ?? ($remainingCents / 100);
    $installmentNumber = $installment['cicilan_ke'] ?? null;
    if ($amount <= 0 || $amount > $remainingCents / 100) {
        $pdo->rollBack();
        apiRespond(409, ['success' => false, 'message' => 'Nominal cicilan berikutnya tidak valid.']);
    }

    $pending = $pdo->prepare(
        "SELECT 1 FROM transaksi WHERE tagihan_id = :tagihan_id AND status = 'pending' LIMIT 1"
    );
    $pending->execute(['tagihan_id' => $billId]);
    if ($pending->fetchColumn()) {
        $pdo->rollBack();
        apiRespond(409, ['success' => false, 'message' => 'Tagihan ini sudah memiliki transaksi yang sedang diproses.']);
    }

    $rateLimit = $pdo->prepare(
        'SELECT COUNT(*) FROM transaksi
         WHERE mahasiswa_id = :mahasiswa_id
           AND tanggal_waktu >= DATE_SUB(NOW(), INTERVAL 10 MINUTE)'
    );
    $rateLimit->execute(['mahasiswa_id' => $student['id']]);
    if ((int)$rateLimit->fetchColumn() >= 5) {
        $pdo->rollBack();
        apiRespond(429, ['success' => false, 'message' => 'Terlalu banyak percobaan pembayaran. Coba lagi beberapa menit.']);
    }

    $transactionId = 'CBM' . date('YmdHis') . strtoupper(bin2hex(random_bytes(5)));
    $transactionStatus = $developmentMode ? 'sukses' : 'pending';
    $transactionMode = $developmentMode ? 'development_simulation' : 'gateway';
    $transactionStmt = $pdo->prepare(
        'INSERT INTO transaksi
            (transaksi_id, mahasiswa_id, tagihan_id, cicilan_ke, jumlah, metode_pembayaran, status, mode, tanggal_waktu)
         VALUES
            (:transaksi_id, :mahasiswa_id, :tagihan_id, :cicilan_ke, :jumlah, :metode, :status, :mode, NOW())'
    );
    $transactionStmt->execute([
        'transaksi_id' => $transactionId,
        'mahasiswa_id' => $student['id'],
        'tagihan_id' => $billId,
        'cicilan_ke' => $installmentNumber,
        'jumlah' => number_format($amount, 2, '.', ''),
        'metode' => $method,
        'status' => $transactionStatus,
        'mode' => $transactionMode,
    ]);

    $transaction = [
        'tagihan_id' => $billId,
        'mahasiswa_id' => $student['id'],
        'jumlah' => $amount,
    ];

    if ($developmentMode) {
        apiApplySuccessfulPayment($pdo, $transaction);
    } else {
        $billStatus = $pdo->prepare(
            "UPDATE biaya_mahasiswa
             SET status_transaksi = 'PENDING'
             WHERE id = :id AND mahasiswa_id = :mahasiswa_id"
        );
        $billStatus->execute(['id' => $billId, 'mahasiswa_id' => $student['id']]);
    }

    $pdo->commit();
} catch (PDOException $e) {
    if ($pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Payment transaction creation failed: ' . $e->getMessage());
    apiRespond(500, ['success' => false, 'message' => 'Transaksi gagal dibuat. Tidak ada perubahan pembayaran yang disimpan.']);
} catch (RuntimeException $e) {
    if ($pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Payment transaction consistency error: ' . $e->getMessage());
    apiRespond(500, ['success' => false, 'message' => 'Pembayaran gagal diproses. Tagihan tidak diubah.']);
}

if ($developmentMode) {
    apiRespond(201, [
        'success' => true,
        'mode' => 'development_simulation',
        'message' => 'Simulasi berhasil. Tidak ada pembayaran uang nyata yang diproses.',
        'data' => [
            'transaksi_id' => $transactionId,
            'tagihan' => apiBillName($bill),
            'jumlah' => $amount,
            'metode' => apiPaymentMethodName($method),
            'tanggal' => date('Y-m-d H:i:s'),
            'status' => 'sukses',
            'mode' => 'development_simulation',
            'cicilan_ke' => $installmentNumber,
            'total_cicilan' => $installmentNumber === null ? null : 4,
        ],
    ]);
}

$callbackUrl = $config['app']['url'] . '/frontend/payment-page.html?payment_return=1&transaksi_id=' . rawurlencode($transactionId);
$gatewayPayload = [
    'transaction_details' => [
        'order_id' => $transactionId,
        'gross_amount' => round($amount, 2),
    ],
    'item_details' => [[
        'id' => 'tagihan-' . $billId . ($installmentNumber === null ? '' : '-cicilan-' . $installmentNumber),
        'price' => round($amount, 2),
        'quantity' => 1,
        'name' => apiBillName($bill) . ($installmentNumber === null ? '' : ' - Cicilan ' . $installmentNumber . '/4'),
    ]],
    'enabled_payments' => apiMidtransEnabledPayments($method),
    'callbacks' => [
        'finish' => $callbackUrl,
    ],
];

try {
    $gatewayResponse = apiCreateMidtransSnapTransaction($config['midtrans']['server_key'], $gatewayPayload);
    $saveGateway = $pdo->prepare(
        'UPDATE transaksi
         SET gateway_token = :token, gateway_redirect_url = :redirect_url
         WHERE transaksi_id = :transaksi_id AND mahasiswa_id = :mahasiswa_id'
    );
    $saveGateway->execute([
        'token' => $gatewayResponse['token'],
        'redirect_url' => $gatewayResponse['redirect_url'],
        'transaksi_id' => $transactionId,
        'mahasiswa_id' => $student['id'],
    ]);
} catch (RuntimeException $e) {
    error_log('Midtrans Sandbox checkout creation failed: ' . $e->getMessage());
    $definitiveRejection = $e->getCode() >= 400 && $e->getCode() < 500;
    if ($definitiveRejection) {
        try {
            $failTransaction = $pdo->prepare(
                "UPDATE transaksi SET status = 'gagal'
                 WHERE transaksi_id = :transaksi_id AND status = 'pending'"
            );
            $failTransaction->execute(['transaksi_id' => $transactionId]);
            if ($failTransaction->rowCount() === 1) {
                $failBill = $pdo->prepare(
                    "UPDATE biaya_mahasiswa SET status_transaksi = 'GAGAL'
                     WHERE id = :tagihan_id AND mahasiswa_id = :mahasiswa_id"
                );
                $failBill->execute(['tagihan_id' => $billId, 'mahasiswa_id' => $student['id']]);
            }
        } catch (PDOException $e) {
            error_log('Failed to mark rejected Midtrans transaction: ' . $e->getMessage());
        }
    }
    apiRespond(502, [
        'success' => false,
        'message' => $definitiveRejection
            ? 'Midtrans Sandbox menolak checkout. Tagihan belum dibayar; silakan coba lagi.'
            : 'Status pembuatan checkout belum dapat dipastikan. Jangan mencoba ulang sampai status transaksi diperiksa.',
    ]);
} catch (PDOException $e) {
    error_log('Failed to save Midtrans checkout details: ' . $e->getMessage());
    apiRespond(500, [
        'success' => false,
        'message' => 'Checkout dibuat tetapi detailnya gagal disimpan. Hubungi administrator sebelum mencoba ulang.',
    ]);
}

apiRespond(201, [
    'success' => true,
    'mode' => 'midtrans_sandbox',
    'message' => 'Checkout Sandbox siap. Pembayaran baru dianggap berhasil setelah notifikasi Midtrans tervalidasi.',
    'data' => [
        'transaksi_id' => $transactionId,
        'tagihan' => apiBillName($bill),
        'jumlah' => $amount,
        'metode' => apiPaymentMethodName($method),
        'tanggal' => date('Y-m-d H:i:s'),
        'status' => 'pending',
        'mode' => 'midtrans_sandbox',
        'redirect_url' => $gatewayResponse['redirect_url'],
        'cicilan_ke' => $installmentNumber,
        'total_cicilan' => $installmentNumber === null ? null : 4,
    ],
]);
