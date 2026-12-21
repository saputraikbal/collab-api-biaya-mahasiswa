<?php
// API untuk mengambil data cicilan mahasiswa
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
    // Ambil semua komponen biaya yang statusnya CICILAN
    $stmt = $pdo->prepare("
        SELECT 
            kb.id,
            kb.nama_komponen,
            kb.semester,
            kb.tahun_ajaran,
            kb.nominal as total_nominal,
            kb.sudah_dibayar,
            kb.sisa_biaya,
            kb.status_pembayaran
        FROM komponen_biaya kb
        WHERE kb.mahasiswa_id = ? AND kb.status_pembayaran = 'CICILAN'
        ORDER BY kb.semester DESC, kb.tahun_ajaran DESC, kb.nama_komponen ASC
    ");
    $stmt->execute([$mahasiswa_id]);
    $komponens = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Format data untuk frontend
    $formatted_installments = [];
    
    foreach ($komponens as $kb) {
        // Cek apakah ada cicilan yang disetujui untuk komponen ini
        $stmtCicilan = $pdo->prepare("
            SELECT COUNT(*) as total,
                   SUM(CASE WHEN status_pembayaran = 'LUNAS' THEN 1 ELSE 0 END) as dibayar
            FROM cicilan
            WHERE komponen_biaya_id = ? AND status_pengajuan = 'DISETUJUI'
        ");
        $stmtCicilan->execute([$kb['id']]);
        $cicilanStats = $stmtCicilan->fetch(PDO::FETCH_ASSOC);
        
        $total_cicilan = (int)$cicilanStats['total'];
        $cicilan_dibayar = (int)$cicilanStats['dibayar'];
        
        // Jika tidak ada cicilan di tabel cicilan, anggap 1 cicilan
        if ($total_cicilan === 0) {
            $total_cicilan = 1;
            $cicilan_dibayar = $kb['sudah_dibayar'] > 0 ? 0 : 0;
        }
        
        // Hitung persentase progress berdasarkan nominal yang sudah dibayar
        $percentage = $kb['total_nominal'] > 0 ? round(($kb['sudah_dibayar'] / $kb['total_nominal']) * 100, 0) : 0;
        
        // Nama tagihan dari komponen, semester, dan tahun ajaran
        $nama_tagihan = "{$kb['nama_komponen']} (Semester {$kb['semester']} - {$kb['tahun_ajaran']})";
        
        $formatted_installments[] = [
            'id' => $kb['id'],
            'tagihan_id' => $kb['id'],
            'nama_tagihan' => $nama_tagihan,
            'total_jumlah' => (float)$kb['total_nominal'],
            'jumlah_cicilan' => $total_cicilan,
            'cicilan_ke' => $cicilan_dibayar + 1,
            'total_dibayar' => (float)$kb['sudah_dibayar'],
            'sisa_tagihan' => (float)$kb['sisa_biaya'],
            'cicilan_dibayar' => $cicilan_dibayar,
            'cicilan_total' => $total_cicilan,
            'percentage' => $percentage,
            'status' => $kb['status_pembayaran'],
            'created_at' => null
        ];
    }
    
    echo json_encode(['success' => true, 'data' => $formatted_installments]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
