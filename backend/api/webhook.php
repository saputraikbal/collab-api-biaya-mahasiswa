<?php
// Webhook endpoint untuk Midtrans notification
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

// Load Midtrans SDK
require_once __DIR__ . '/../../vendor/autoload.php';

// Set Midtrans configuration
\Midtrans\Config::$serverKey = $config['midtrans']['server_key'];
\Midtrans\Config::$isProduction = $config['midtrans']['is_production'];

try {
    // Get raw POST data
    $input = file_get_contents('php://input');
    $notification = json_decode($input, true);
    
    if (!$notification) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid notification data']);
        exit;
    }
    
    // Verify signature (optional but recommended)
    $signature_key = $notification['signature_key'] ?? '';
    $order_id = $notification['order_id'] ?? '';
    $status_code = $notification['status_code'] ?? '';
    $gross_amount = $notification['gross_amount'] ?? '';
    
    $expected_signature = hash('sha512', $order_id . $status_code . $gross_amount . $config['midtrans']['server_key']);
    
    if ($signature_key !== $expected_signature) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Invalid signature']);
        exit;
    }
    
    // Map Midtrans status to our status
    $status_map = [
        'pending' => 'pending',
        'settlement' => 'success',
        'capture' => 'success',
        'deny' => 'failed',
        'cancel' => 'failed',
        'expire' => 'failed',
        'refund' => 'refunded',
        'partial_refund' => 'refunded'
    ];
    
    $new_status = $status_map[$notification['transaction_status']] ?? 'pending';
    
    // Update transaksi di database
    $stmt = $pdo->prepare("
        UPDATE transaksi 
        SET status = ?, 
            payment_type = ?,
            gross_amount = ?,
            transaction_time = ?,
            updated_at = NOW()
        WHERE order_id = ?
    ");
    $stmt->execute([
        $new_status,
        $notification['payment_type'] ?? null,
        $notification['gross_amount'] ?? null,
        $notification['transaction_time'] ?? null,
        $order_id
    ]);
    
    // Jika pembayaran sukses, update tagihan dan cicilan
    if ($new_status === 'success') {
        // Ambil data transaksi
        $stmt = $pdo->prepare("SELECT tagihan_id, mahasiswa_id, jumlah FROM transaksi WHERE order_id = ?");
        $stmt->execute([$order_id]);
        $transaksi = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($transaksi) {
            // Update status tagihan dan tambahkan ke sudah_dibayar
            $stmt = $pdo->prepare("
                UPDATE biaya_mahasiswa 
                SET status_pembayaran = 'LUNAS',
                    sudah_dibayar = sudah_dibayar + ?,
                    updated_at = NOW()
                WHERE id = ? AND mahasiswa_id = ?
            ");
            $stmt->execute([$transaksi['jumlah'], $transaksi['tagihan_id'], $transaksi['mahasiswa_id']]);
            
            // Update cicilan jika ada
            $stmt = $pdo->prepare("
                UPDATE cicilan 
                SET status = 'lunas', updated_at = NOW()
                WHERE tagihan_id = ? AND mahasiswa_id = ?
            ");
            $stmt->execute([$transaksi['tagihan_id'], $transaksi['mahasiswa_id']]);
        }
    }
    
    // Return 200 OK to acknowledge receipt
    http_response_code(200);
    echo json_encode(['success' => true, 'message' => 'Notification received']);
    
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
