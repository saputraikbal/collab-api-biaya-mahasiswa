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
    // Ambil semua biaya_mahasiswa mahasiswa
    $stmt = $pdo->prepare("
        SELECT 
            b.id as tagihan_id,
            b.mahasiswa_id,
            b.semester,
            b.tahun_ajaran,
            b.total_biaya,
            b.sudah_dibayar,
            b.sisa_biaya,
            b.status_pembayaran,
            b.created_at,
            COALESCE(SUM(t.jumlah), 0) as total_dibayar_transaksi
        FROM biaya_mahasiswa b
        LEFT JOIN transaksi t ON b.id = t.tagihan_id AND t.status = 'success'
        WHERE b.mahasiswa_id = ?
        GROUP BY b.id
        ORDER BY 
            CASE b.status_pembayaran
                WHEN 'BELUM_BAYAR' THEN 1
                WHEN 'CICILAN' THEN 2
                WHEN 'LUNAS' THEN 3
                ELSE 4
            END,
            b.created_at DESC
    ");
    $stmt->execute([$mahasiswa_id]);
    $biayas = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Format data untuk frontend
    $formatted_installments = [];
    
    foreach ($biayas as $biaya) {
        $total_dibayar = (int)$biaya['sudah_dibayar'];
        $total_jumlah = (int)$biaya['total_biaya'];
        
        // Hitung persentase progress
        $percentage = $total_jumlah > 0 ? round(($total_dibayar / $total_jumlah) * 100, 0) : 0;
        
        // Hitung sisa tagihan
        $sisa_tagihan = (int)$biaya['sisa_biaya'];
        
        // Nama tagihan dari semester dan tahun ajaran
        $nama_tagihan = "Semester {$biaya['semester']} - {$biaya['tahun_ajaran']}";
        
        $formatted_installments[] = [
            'id' => $biaya['tagihan_id'],
            'tagihan_id' => $biaya['tagihan_id'],
            'nama_tagihan' => $nama_tagihan,
            'total_jumlah' => $total_jumlah,
            'jumlah_cicilan' => 1, // Default 1 for now
            'cicilan_ke' => 1,
            'total_dibayar' => $total_dibayar,
            'sisa_tagihan' => $sisa_tagihan,
            'cicilan_dibayar' => $percentage >= 100 ? 1 : 0,
            'cicilan_total' => 1,
            'percentage' => $percentage,
            'status' => $biaya['status_pembayaran'],
            'created_at' => $biaya['created_at']
        ];
    }
    
    echo json_encode(['success' => true, 'data' => $formatted_installments]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
