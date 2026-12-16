<?php
// API untuk mengambil data cicilan mahasiswa
// Method: GET

require_once '../config.php';

header('Content-Type: application/json');

// Cek session
session_start();
if (!isset($_SESSION['mahasiswa_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$mahasiswa_id = $_SESSION['mahasiswa_id'];

try {
    // Ambil semua cicilan mahasiswa
    $stmt = $pdo->prepare("
        SELECT 
            c.id,
            c.tagihan_id,
            c.mahasiswa_id,
            c.total_jumlah,
            c.jumlah_cicilan,
            c.cicilan_ke,
            c.status,
            c.created_at,
            b.nama_tagihan,
            COALESCE(SUM(t.jumlah), 0) as total_dibayar
        FROM cicilan c
        LEFT JOIN biaya_mahasiswa b ON c.tagihan_id = b.id
        LEFT JOIN transaksi t ON c.tagihan_id = t.tagihan_id AND t.status = 'success'
        WHERE c.mahasiswa_id = ?
        GROUP BY c.id
        ORDER BY c.created_at DESC
    ");
    $stmt->execute([$mahasiswa_id]);
    $installments = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Format data untuk frontend
    $formatted_installments = [];
    
    foreach ($installments as $installment) {
        $total_dibayar = (int)$installment['total_dibayar'];
        $total_jumlah = (int)$installment['total_jumlah'];
        $jumlah_cicilan = (int)$installment['jumlah_cicilan'];
        $cicilan_ke = (int)$installment['cicilan_ke'];
        
        // Hitung persentase progress
        $percentage = $total_jumlah > 0 ? round(($total_dibayar / $total_jumlah) * 100, 0) : 0;
        
        // Hitung cicilan yang sudah dibayar
        $cicilan_dibayar = $jumlah_cicilan > 0 ? round(($total_dibayar / ($total_jumlah / $jumlah_cicilan)), 0) : 0;
        $cicilan_dibayar = min($cicilan_dibayar, $jumlah_cicilan);
        
        // Hitung sisa tagihan
        $sisa_tagihan = max(0, $total_jumlah - $total_dibayar);
        
        $formatted_installments[] = [
            'id' => $installment['id'],
            'tagihan_id' => $installment['tagihan_id'],
            'nama_tagihan' => $installment['nama_tagihan'],
            'total_jumlah' => $total_jumlah,
            'jumlah_cicilan' => $jumlah_cicilan,
            'cicilan_ke' => $cicilan_ke,
            'total_dibayar' => $total_dibayar,
            'sisa_tagihan' => $sisa_tagihan,
            'cicilan_dibayar' => $cicilan_dibayar,
            'cicilan_total' => $jumlah_cicilan,
            'percentage' => $percentage,
            'status' => $installment['status'],
            'created_at' => $installment['created_at']
        ];
    }
    
    echo json_encode(['success' => true, 'data' => $formatted_installments]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
