<?php
// API untuk mengambil riwayat pembayaran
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
    // Ambil riwayat pembayaran dari komponen_biaya
    // Hanya data yang sudah_dibayar > 0
    $stmt = $pdo->prepare("
        SELECT 
            kb.id,
            kb.semester,
            kb.tahun_ajaran,
            kb.nama_komponen,
            kb.sudah_dibayar,
            kb.status_pembayaran,
            kb.created_at
        FROM komponen_biaya kb
        WHERE kb.mahasiswa_id = ? AND kb.sudah_dibayar > 0
        ORDER BY kb.created_at DESC
        LIMIT 5
    ");
    $stmt->execute([$mahasiswa_id]);
    $payments = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $formatted_history = [];
    foreach ($payments as $p) {
        $formatted_history[] = [
            'id' => $p['id'],
            'nama_tagihan' => $p['nama_komponen'] . ' (Semester ' . $p['semester'] . ' - ' . $p['tahun_ajaran'] . ')',
            'semester' => $p['semester'],
            'tahun_ajaran' => $p['tahun_ajaran'],
            'sudah_dibayar' => (int)$p['sudah_dibayar'],
            'status_pembayaran' => $p['status_pembayaran'],
            'created_at' => $p['created_at']
        ];
    }
    
    echo json_encode([
        'success' => true,
        'data' => $formatted_history
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
