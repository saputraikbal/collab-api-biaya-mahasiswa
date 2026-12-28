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
$showAll = isset($_GET['show_all']) && $_GET['show_all'] === 'true';
$semesterFilter = isset($_GET['semester']) ? (int)$_GET['semester'] : null;

try {
    // Build query with optional semester filter
    $whereClause = "kb.mahasiswa_id = ?";
    $params = [$mahasiswa_id];
    
    if ($semesterFilter !== null) {
        $whereClause .= " AND kb.semester = ?";
        $params[] = $semesterFilter;
    }
    
    // Ambil semua komponen biaya mahasiswa yang belum lunas
    $stmt = $pdo->prepare("
        SELECT 
            kb.id,
            kb.mahasiswa_id,
            kb.semester,
            kb.tahun_ajaran,
            kb.kode_komponen,
            kb.nama_komponen,
            kb.nominal,
            kb.sudah_dibayar,
            kb.sisa_biaya,
            kb.status_pembayaran,
            kb.jatuh_tempo,
            kb.created_at
        FROM komponen_biaya kb
        WHERE $whereClause
        ORDER BY kb.semester DESC, kb.tahun_ajaran DESC, kb.kode_komponen ASC
    ");
    $stmt->execute($params);
    $tagihans = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Static semesters 1-8 for filter dropdown
    $availableSemesters = [1, 2, 3, 4, 5, 6, 7, 8];
    
    // Format data untuk frontend
    $formatted_tagihans = [];
    
    foreach ($tagihans as $tagihan) {
        $nama_tagihan = "{$tagihan['nama_komponen']} (Semester {$tagihan['semester']} - {$tagihan['tahun_ajaran']})";
        $sisa_biaya = (int)$tagihan['sisa_biaya'];
        $status_pembayaran = $tagihan['status_pembayaran'];
        
        // Filter: hanya tampilkan CICILAN secara default, atau semua jika show_all=true
        if ($sisa_biaya > 0 && in_array($status_pembayaran, ['CICILAN', 'BELUM_BAYAR'])) {
            if (!$showAll && $status_pembayaran !== 'CICILAN') {
                continue; // Skip BELUM_BAYAR jika show_all=false
            }
            
            // Jika status CICILAN, ambil info cicilan untuk progress bar
            if ($status_pembayaran === 'CICILAN') {
                $cicilanStmt = $pdo->prepare("
                    SELECT 
                        id,
                        nomor_cicilan,
                        nominal,
                        status_pembayaran
                    FROM cicilan
                    WHERE komponen_biaya_id = ? AND status_pengajuan = 'DISETUJUI'
                    ORDER BY nomor_cicilan ASC
                ");
                $cicilanStmt->execute([$tagihan['id']]);
                $cicilans = $cicilanStmt->fetchAll(PDO::FETCH_ASSOC);
                
                $total_cicilan = count($cicilans);
                $cicilan_lunas = 0;
                $cicilan_belum_bayar = 0;
                $cicilan_ids_belum_bayar = [];
                
                foreach ($cicilans as $cicilan) {
                    if ($cicilan['status_pembayaran'] === 'LUNAS') {
                        $cicilan_lunas++;
                    } else {
                        $cicilan_belum_bayar++;
                        $cicilan_ids_belum_bayar[] = $cicilan['id'];
                    }
                }
                
                // Tampilkan 1 baris dengan info cicilan
                $formatted_tagihans[] = [
                    'id' => $tagihan['id'],
                    'komponen_biaya_id' => null,
                    'name' => $nama_tagihan,
                    'amount' => $sisa_biaya,
                    'semester' => $tagihan['semester'],
                    'tahun_ajaran' => $tagihan['tahun_ajaran'],
                    'kode_komponen' => $tagihan['kode_komponen'],
                    'nama_komponen' => $tagihan['nama_komponen'],
                    'nominal' => (int)$tagihan['nominal'],
                    'sudah_dibayar' => (int)$tagihan['sudah_dibayar'],
                    'sisa_biaya' => $sisa_biaya,
                    'status_pembayaran' => $status_pembayaran,
                    'jatuh_tempo' => $tagihan['jatuh_tempo'],
                    'is_cicilan' => true,
                    'total_cicilan' => $total_cicilan,
                    'cicilan_lunas' => $cicilan_lunas,
                    'cicilan_belum_bayar' => $cicilan_belum_bayar,
                    'cicilan_ids_belum_bayar' => $cicilan_ids_belum_bayar
                ];
            } else {
                // Untuk BELUM_BAYAR, tampilkan sebagai biasa
                $formatted_tagihans[] = [
                    'id' => $tagihan['id'],
                    'komponen_biaya_id' => null,
                    'name' => $nama_tagihan,
                    'amount' => $sisa_biaya,
                    'semester' => $tagihan['semester'],
                    'tahun_ajaran' => $tagihan['tahun_ajaran'],
                    'kode_komponen' => $tagihan['kode_komponen'],
                    'nama_komponen' => $tagihan['nama_komponen'],
                    'nominal' => (int)$tagihan['nominal'],
                    'sudah_dibayar' => (int)$tagihan['sudah_dibayar'],
                    'sisa_biaya' => $sisa_biaya,
                    'status_pembayaran' => $status_pembayaran,
                    'jatuh_tempo' => $tagihan['jatuh_tempo'],
                    'is_cicilan' => false,
                    'total_cicilan' => 0,
                    'cicilan_lunas' => 0,
                    'cicilan_belum_bayar' => 0,
                    'cicilan_ids_belum_bayar' => []
                ];
            }
        }
    }
    
    echo json_encode([
        'success' => true, 
        'data' => $formatted_tagihans,
        'available_semesters' => $availableSemesters
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
