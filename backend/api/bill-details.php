<?php
// API untuk mengambil rincian biaya berdasarkan biaya_mahasiswa_id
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

// Ambil semester dan tahun_ajaran dari query parameter
if (!isset($_GET['semester']) || !isset($_GET['tahun_ajaran'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'semester and tahun_ajaran are required']);
    exit;
}

$semester = $_GET['semester'];
$tahun_ajaran = $_GET['tahun_ajaran'];
$mahasiswa_id = $_SESSION['mahasiswa']['id'];

try {
    // Ambil rincian biaya dari tabel rincian_biaya_mahasiswa
    // Cocokkan berdasarkan semester dan tahun_ajaran dari biaya_mahasiswa
    $stmt = $pdo->prepare("
        SELECT 
            rb.id,
            rb.biaya_mahasiswa_id,
            rb.kode_komponen,
            rb.nama_komponen,
            rb.nominal,
            rb.created_at,
            bm.semester,
            bm.tahun_ajaran
        FROM rincian_biaya_mahasiswa rb
        JOIN biaya_mahasiswa bm ON rb.biaya_mahasiswa_id = bm.semester
        WHERE bm.mahasiswa_id = ? AND bm.semester = ? AND bm.tahun_ajaran = ?
        ORDER BY rb.id ASC
    ");
    $stmt->execute([$mahasiswa_id, $semester, $tahun_ajaran]);
    $details = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $formatted_details = [];
    foreach ($details as $d) {
        $formatted_details[] = [
            'id' => $d['id'],
            'biaya_mahasiswa_id' => $d['biaya_mahasiswa_id'],
            'kode_komponen' => $d['kode_komponen'],
            'nama_komponen' => $d['nama_komponen'],
            'nominal' => (float)$d['nominal'],
            'created_at' => $d['created_at'],
            'semester' => $d['semester'],
            'tahun_ajaran' => $d['tahun_ajaran']
        ];
    }
    
    echo json_encode([
        'success' => true,
        'data' => $formatted_details
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
