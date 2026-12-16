<?php
require __DIR__ . '/_bootstrap.php';

apiRequireMethod('GET');
$student = apiRequireStudent();

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$config = apiConfig();
$mode = $config['app']['payment_mode'];
$paymentEnabled = false;
if ($config['app']['environment'] === 'local') {
    $paymentEnabled = $mode === 'development' ||
        $mode === 'midtrans_sandbox' && $config['midtrans']['server_key'] !== '';
}
apiRespond(200, [
    'success' => true,
    'csrf_token' => $_SESSION['csrf_token'],
    'payment_mode' => $mode,
    'payment_enabled' => $paymentEnabled,
    'mahasiswa' => [
        'id' => (int)$student['id'],
        'npm' => (string)$student['npm'],
        'nama' => (string)($student['nama'] ?? ''),
        'program_studi' => (string)($student['program_studi'] ?? ''),
    ],
]);
