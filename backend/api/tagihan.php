<?php
// API untuk mengambil data tagihan mahasiswa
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
    // Ambil semua tagihan mahasiswa yang belum lunas
    $stmt = $pdo->prepare("
        SELECT 
            b.id,
            b.mahasiswa_id,
            b.semester,
            b.tahun_ajaran,
            b.total_biaya,
            b.sudah_dibayar,
            b.sisa_biaya,
            b.status_pembayaran,
            b.jatuh_tempo,
            b.created_at
        FROM biaya_mahasiswa b
        WHERE b.mahasiswa_id = ?
        ORDER BY b.created_at DESC
    ");
    $stmt->execute([$mahasiswa_id]);
    $tagihans = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Format data untuk frontend
    $formatted_tagihans = [];
    
    foreach ($tagihans as $tagihan) {
        $nama_tagihan = "Semester {$tagihan['semester']} - {$tagihan['tahun_ajaran']}";
        $sisa_biaya = (int)$tagihan['sisa_biaya'];
        $status_pembayaran = $tagihan['status_pembayaran'];
        
        // Hanya tampilkan tagihan yang belum lunas (sisa_biaya > 0)
        // dan status CICILAN atau BELUM_BAYAR
        if ($sisa_biaya > 0 && in_array($status_pembayaran, ['CICILAN', 'BELUM_BAYAR'])) {
            $formatted_tagihans[] = [
                'id' => $tagihan['id'],
                'name' => $nama_tagihan,
                'amount' => $sisa_biaya,
                'semester' => $tagihan['semester'],
                'tahun_ajaran' => $tagihan['tahun_ajaran'],
                'total_biaya' => (int)$tagihan['total_biaya'],
                'sudah_dibayar' => (int)$tagihan['sudah_dibayar'],
                'sisa_biaya' => $sisa_biaya,
                'status_pembayaran' => $status_pembayaran,
                'jatuh_tempo' => $tagihan['jatuh_tempo']
            ];
        }
    }
    
    echo json_encode(['success' => true, 'data' => $formatted_tagihans]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
