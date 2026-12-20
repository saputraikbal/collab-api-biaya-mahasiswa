<?php
// API untuk cek status rekening untuk setiap metode pembayaran
// Method: GET

$config = require_once '../config.php';

header('Content-Type: application/json');

// Buat koneksi database
$db = $config['db'];
$dsn = sprintf(
    'mysql:host=%s;port=%s;dbname=%s;charset=%s',
    $db['host'],
    $db['port'],
    $db['name'],
    $db['charset']
);
$pdo = new PDO($dsn, $db['user'], $db['pass'], [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
]);

// Cek session
session_start();
if (!isset($_SESSION['mahasiswa']['id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$mahasiswa_id = $_SESSION['mahasiswa']['id'];

try {
    // Daftar bank yang tersedia
    $available_banks = ['BCA', 'BNI', 'MANDIRI', 'BRI', 'CIMB', 'DANAMON', 'PERMATA'];
    
    // Ambil semua rekening mahasiswa
    $stmt = $pdo->prepare("
        SELECT bank, nomor_rekening, id as account_id
        FROM rekening_mahasiswa
        WHERE mahasiswa_id = ?
    ");
    $stmt->execute([$mahasiswa_id]);
    $registered_accounts = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Buat array untuk lookup cepat
    $account_lookup = [];
    foreach ($registered_accounts as $account) {
        $account_lookup[$account['bank']] = $account;
    }
    
    // Build response untuk setiap metode pembayaran
    $payment_methods = [];
    
    foreach ($available_banks as $bank) {
        if (isset($account_lookup[$bank])) {
            // Rekening terdaftar
            $payment_methods[] = [
                'bank' => $bank,
                'is_registered' => true,
                'account_number' => $account_lookup[$bank]['nomor_rekening'],
                'account_id' => $account_lookup[$bank]['account_id']
            ];
        } else {
            // Rekening belum terdaftar
            $payment_methods[] = [
                'bank' => $bank,
                'is_registered' => false,
                'account_number' => null,
                'account_id' => null
            ];
        }
    }
    
    // Tambahkan E-Wallet (opsional, jika ada implementasi)
    $payment_methods[] = [
        'bank' => 'EWALLET',
        'is_registered' => false, // Default belum terdaftar
        'account_number' => null,
        'account_id' => null
    ];
    
    echo json_encode(['success' => true, 'data' => $payment_methods]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
