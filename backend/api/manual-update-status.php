<?php
// Manual update transaction status for testing purposes
// Method: POST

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

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    $order_id = $input['order_id'] ?? null;
    $status = $input['status'] ?? null; // 'success', 'failed', 'pending'
    
    if (!$order_id || !$status) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Order ID dan status diperlukan']);
        exit;
    }
    
    if (!in_array($status, ['success', 'failed', 'pending', 'refunded'])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Status tidak valid']);
        exit;
    }
    
    try {
        // Ambil data transaksi
        $stmt = $pdo->prepare("SELECT mahasiswa_id, tagihan_id FROM transaksi WHERE order_id = ?");
        $stmt->execute([$order_id]);
        $transaksi = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$transaksi) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Transaksi tidak ditemukan']);
            exit;
        }
        
        $mahasiswa_id = $transaksi['mahasiswa_id'];
        
        // Update status transaksi
        $stmt = $pdo->prepare("
            UPDATE transaksi 
            SET status = ?, updated_at = NOW()
            WHERE order_id = ?
        ");
        $stmt->execute([$status, $order_id]);
        
        // Jika pembayaran sukses, update tagihan dan cicilan
        if ($status === 'success') {
            // Ambil jumlah pembayaran dari transaksi
            $stmt = $pdo->prepare("SELECT jumlah FROM transaksi WHERE order_id = ?");
            $stmt->execute([$order_id]);
            $transaksi_jumlah = $stmt->fetchColumn();
            
            // Update status tagihan dan tambahkan ke sudah_dibayar
            $stmt = $pdo->prepare("
                UPDATE biaya_mahasiswa 
                SET status_pembayaran = 'LUNAS',
                    sudah_dibayar = sudah_dibayar + ?,
                    updated_at = NOW()
                WHERE id = ? AND mahasiswa_id = ?
            ");
            $stmt->execute([$transaksi_jumlah, $transaksi['tagihan_id'], $mahasiswa_id]);
            
            // Update cicilan jika ada
            $stmt = $pdo->prepare("
                UPDATE cicilan 
                SET status = 'lunas', updated_at = NOW()
                WHERE tagihan_id = ? AND mahasiswa_id = ?
            ");
            $stmt->execute([$transaksi['tagihan_id'], $mahasiswa_id]);
        }
        
        echo json_encode([
            'success' => true,
            'message' => 'Status transaksi berhasil diupdate',
            'data' => [
                'order_id' => $order_id,
                'status' => $status
            ]
        ]);
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
} else {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
}
