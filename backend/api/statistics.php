<?php
// API untuk mengambil data statistik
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
    // Hitung total cicilan aktif untuk mahasiswa yang sedang login
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as cicilan_aktif
        FROM biaya_mahasiswa
        WHERE mahasiswa_id = ? AND status_pembayaran = 'CICILAN' AND sudah_dibayar > 0
    ");
    $stmt->execute([$mahasiswa_id]);
    $cicilanAktif = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Hitung total tagihan untuk mahasiswa yang sedang login
    // Total tagihan = sisa_biaya (untuk CICILAN) + total_biaya (untuk BELUM_BAYAR)
    $stmt = $pdo->prepare("
        SELECT 
            SUM(CASE 
                WHEN status_pembayaran = 'CICILAN' THEN sisa_biaya
                WHEN status_pembayaran = 'BELUM_BAYAR' THEN total_biaya
                ELSE 0
            END) as total_tagihan
        FROM biaya_mahasiswa
        WHERE mahasiswa_id = ?
    ");
    $stmt->execute([$mahasiswa_id]);
    $totalTagihan = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Hitung total sudah dibayar untuk mahasiswa yang sedang login
    $stmt = $pdo->prepare("
        SELECT SUM(sudah_dibayar) as total_dibayar
        FROM biaya_mahasiswa
        WHERE mahasiswa_id = ?
    ");
    $stmt->execute([$mahasiswa_id]);
    $totalDibayar = $stmt->fetch(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'data' => [
            'cicilan_aktif' => (int)$cicilanAktif['cicilan_aktif'],
            'total_tagihan' => (int)$totalTagihan['total_tagihan'],
            'total_dibayar' => (int)$totalDibayar['total_dibayar']
        ]
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
