<?php

function apiRespond(int $status, array $body): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function apiRequireMethod(string $method): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== $method) {
        header('Allow: ' . $method);
        apiRespond(405, ['success' => false, 'message' => 'Method tidak diizinkan.']);
    }
}

function apiConfig(): array
{
    static $config = null;
    if ($config === null) {
        $config = require dirname(__DIR__) . '/config.php';
    }

    return $config;
}

function apiRequireStudent(): array
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }

    $student = $_SESSION['mahasiswa'] ?? null;
    if (!is_array($student) || !isset($student['id'], $student['npm'])) {
        apiRespond(401, [
            'success' => false,
            'message' => 'Silakan login untuk mengakses data pembayaran.',
            'login_url' => '/frontend/index.html',
        ]);
    }

    return $student;
}

function apiRequireAdmin(): array
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }

    $admin = $_SESSION['admin'] ?? null;
    if (!is_array($admin) || !isset($admin['username'])) {
        apiRespond(401, [
            'success' => false,
            'message' => 'Silakan login sebagai admin untuk melanjutkan.',
            'login_url' => '/frontend/admin-installments.html',
        ]);
    }

    return $admin;
}

function apiRequireCsrf(): void
{
    $provided = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    $expected = $_SESSION['csrf_token'] ?? '';

    if (!is_string($provided) || !is_string($expected) || $expected === '' || !hash_equals($expected, $provided)) {
        apiRespond(419, ['success' => false, 'message' => 'Token keamanan tidak valid. Muat ulang halaman dan coba lagi.']);
    }
}

function apiReadJson(): array
{
    $body = json_decode(file_get_contents('php://input') ?: '', true);
    if (!is_array($body)) {
        apiRespond(400, ['success' => false, 'message' => 'Format JSON tidak valid.']);
    }

    return $body;
}

function apiDatabase(): PDO
{
    $db = apiConfig()['db'];
    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=%s',
        $db['host'],
        $db['port'],
        $db['name'],
        $db['charset']
    );

    return new PDO($dsn, $db['user'], $db['pass'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
}

function apiBillName(array $bill): string
{
    return sprintf('SPP Semester %s - %s', $bill['semester'], $bill['tahun_ajaran']);
}

function apiPaymentMethodCode(string $method): ?string
{
    $methods = [
        'BCA' => 'BCA',
        'TRANSFER BANK BCA (VIRTUAL ACCOUNT)' => 'BCA',
        'BNI' => 'BNI',
        'TRANSFER BANK BNI (VIRTUAL ACCOUNT)' => 'BNI',
        'MANDIRI' => 'MANDIRI',
        'MANDIRI BILL PAYMENT' => 'MANDIRI',
        'TRANSFER BANK MANDIRI (VIRTUAL ACCOUNT)' => 'MANDIRI',
        'EWALLET' => 'EWALLET',
        'E-WALLET (QRIS)' => 'EWALLET',
        'E-WALLET (GOPAY/QRIS)' => 'EWALLET',
        'E-WALLET (GOPAY/OVO) - QRIS' => 'EWALLET',
    ];

    return $methods[strtoupper(trim($method))] ?? null;
}

function apiPaymentMethodName(string $method): string
{
    $names = [
        'BCA' => 'Transfer Bank BCA (Virtual Account)',
        'BNI' => 'Transfer Bank BNI (Virtual Account)',
        'MANDIRI' => 'Mandiri Bill Payment',
        'EWALLET' => 'E-Wallet (GoPay/QRIS)',
    ];

    return $names[$method] ?? $method;
}

function apiMidtransEnabledPayments(string $method): array
{
    $methods = [
        'BCA' => ['bca_va'],
        'BNI' => ['bni_va'],
        'MANDIRI' => ['echannel'],
        'EWALLET' => ['gopay', 'qris'],
    ];

    return $methods[$method] ?? [];
}

function apiCurrentInstallment(array $bill): ?array
{
    $totalCents = (int)round((float)$bill['total_biaya'] * 100);
    $paidCents = (int)round((float)$bill['sudah_dibayar'] * 100);
    $remainingCents = (int)round((float)$bill['sisa_biaya'] * 100);

    if ($totalCents <= 0 || $remainingCents <= 0) {
        return null;
    }

    $baseCents = intdiv($totalCents, 4);
    $extraCents = $totalCents % 4;
    $paidBeforeCents = 0;

    for ($number = 1; $number <= 4; $number++) {
        $installmentCents = $baseCents + ($number <= $extraCents ? 1 : 0);
        $paidInInstallment = min($installmentCents, max(0, $paidCents - $paidBeforeCents));
        if ($paidInInstallment < $installmentCents) {
            return [
                'cicilan_ke' => $number,
                'total_cicilan' => 4,
                'nominal' => $installmentCents / 100,
                'sisa_cicilan' => min($installmentCents - $paidInInstallment, $remainingCents) / 100,
            ];
        }

        $paidBeforeCents += $installmentCents;
    }

    return null;
}

function apiApplySuccessfulPayment(PDO $pdo, array $transaction): void
{
    $stmt = $pdo->prepare(
        'SELECT id, total_biaya, sudah_dibayar, sisa_biaya
         FROM biaya_mahasiswa
         WHERE id = :tagihan_id AND mahasiswa_id = :mahasiswa_id
         FOR UPDATE'
    );
    $stmt->execute([
        'tagihan_id' => $transaction['tagihan_id'],
        'mahasiswa_id' => $transaction['mahasiswa_id'],
    ]);
    $bill = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$bill) {
        throw new RuntimeException('Tagihan transaksi tidak ditemukan.');
    }

    $amountCents = (int)round((float)$transaction['jumlah'] * 100);
    $remainingCents = (int)round((float)$bill['sisa_biaya'] * 100);
    $paidCents = (int)round((float)$bill['sudah_dibayar'] * 100);
    $totalCents = (int)round((float)$bill['total_biaya'] * 100);

    if ($amountCents <= 0 || $amountCents > $remainingCents) {
        throw new RuntimeException('Nominal transaksi melebihi sisa tagihan.');
    }

    $newPaidCents = $paidCents + $amountCents;
    $newStatus = $newPaidCents >= $totalCents
        ? 'LUNAS'
        : ($newPaidCents > 0 ? 'CICILAN' : 'BELUM_BAYAR');
    $update = $pdo->prepare(
        "UPDATE biaya_mahasiswa
         SET sudah_dibayar = :sudah_dibayar,
             status_pembayaran = :status_pembayaran,
             status_transaksi = 'SUKSES',
             tanggal_bayar = NOW()
         WHERE id = :tagihan_id AND mahasiswa_id = :mahasiswa_id"
    );
    $update->execute([
        'sudah_dibayar' => number_format($newPaidCents / 100, 2, '.', ''),
        'status_pembayaran' => $newStatus,
        'tagihan_id' => $transaction['tagihan_id'],
        'mahasiswa_id' => $transaction['mahasiswa_id'],
    ]);

    if ($update->rowCount() !== 1) {
        throw new RuntimeException('Status tagihan tidak berhasil diperbarui.');
    }
}

function apiCreateMidtransSnapTransaction(string $serverKey, array $payload): array
{
    if (!function_exists('curl_init')) {
        throw new RuntimeException('Ekstensi cURL PHP diperlukan untuk Midtrans Sandbox.');
    }

    $curl = curl_init('https://app.sandbox.midtrans.com/snap/v1/transactions');
    curl_setopt_array($curl, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_SLASHES),
        CURLOPT_HTTPHEADER => [
            'Accept: application/json',
            'Content-Type: application/json',
            'Authorization: Basic ' . base64_encode($serverKey . ':'),
        ],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT => 20,
    ]);

    $response = curl_exec($curl);
    $status = (int)curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
    $curlError = curl_error($curl);
    unset($curl);

    if (!is_string($response)) {
        error_log('Midtrans Snap request failed: ' . $curlError);
        throw new RuntimeException('Tidak dapat menghubungi Midtrans Sandbox.');
    }

    $result = json_decode($response, true);
    if ($status < 200 || $status >= 300 || !is_array($result)) {
        error_log('Midtrans Snap rejected transaction with HTTP status ' . $status . '.');
        throw new RuntimeException('Midtrans Sandbox menolak pembuatan transaksi.', $status);
    }

    if (!isset($result['token'], $result['redirect_url']) ||
        !is_string($result['token']) ||
        !is_string($result['redirect_url'])) {
        error_log('Midtrans Snap response did not contain checkout details.');
        throw new RuntimeException('Respons Midtrans Sandbox tidak lengkap.');
    }

    return $result;
}
