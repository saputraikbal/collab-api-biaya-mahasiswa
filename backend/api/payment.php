<?php
// API untuk pembayaran dengan integrasi Midtrans
// Method: POST (create transaction), GET (check status)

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
$method = $_SERVER['REQUEST_METHOD'];

// Load Midtrans SDK
require_once __DIR__ . '/../../vendor/autoload.php';

// Set Midtrans configuration
\Midtrans\Config::$serverKey = $config['midtrans']['server_key'];
\Midtrans\Config::$clientKey = $config['midtrans']['client_key'];
\Midtrans\Config::$isProduction = $config['midtrans']['is_production'];
\Midtrans\Config::$isSanitized = true;
\Midtrans\Config::$is3ds = true;

try {
    // POST - Create transaction
    if ($method === 'POST') {
        $input = json_decode(file_get_contents('php://input'), true);
        
        $komponen_biaya_id = $input['tagihan_id'] ?? null;
        $metode_pembayaran = $input['metode_pembayaran'] ?? null;
        $jumlah = $input['jumlah'] ?? null;
        $rekening_id = $input['rekening_id'] ?? null;
        $cicilan_id = $input['cicilan_id'] ?? null;
        
        // Validasi
        if (!$komponen_biaya_id || !$metode_pembayaran || !$jumlah) {
            echo json_encode(['success' => false, 'message' => 'Data pembayaran tidak lengkap']);
            exit;
        }
        
        // Ambil data mahasiswa untuk Midtrans
        $stmt = $pdo->prepare("SELECT nama, npm FROM mahasiswa WHERE id = ?");
        $stmt->execute([$mahasiswa_id]);
        $mahasiswa = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$mahasiswa) {
            echo json_encode(['success' => false, 'message' => 'Data mahasiswa tidak ditemukan']);
            exit;
        }
        
        // Generate order ID unik
        $order_id = 'INV-' . date('Ymd') . '-' . $mahasiswa_id . '-' . time();
        
        // Midtrans transaction data
        $transaction_details = [
            'order_id' => $order_id,
            'gross_amount' => (int)$jumlah
        ];
        
        $customer_details = [
            'first_name' => $mahasiswa['nama'],
            'last_name' => '',
            'email' => 'mahasiswa' . $mahasiswa_id . '@university.ac.id',
            'phone' => '08123456789'
        ];
        
        $item_details = [
            [
                'id' => $komponen_biaya_id,
                'price' => (int)$jumlah,
                'quantity' => 1,
                'name' => $metode_pembayaran
            ]
        ];
        
        // Create Snap transaction
        $snap_transaction = \Midtrans\Snap::createTransaction([
            'transaction_details' => $transaction_details,
            'customer_details' => $customer_details,
            'item_details' => $item_details,
            'enabled_payments' => ['bank_transfer', 'echannel', 'bca_klikpay', 'bri_epay', 'cimb_clicks', 'danamon_online', 'permata_va', 'qris', 'gopay', 'shopeepay'],
            'finish_redirect_url' => 'http://127.0.0.1:8000/frontend/payment-callback.html?order_id=' . $order_id
        ]);
        
        $snap_url = $snap_transaction->redirect_url;
        
        // Simpan transaksi ke database
        $stmt = $pdo->prepare("
            INSERT INTO transaksi 
            (mahasiswa_id, komponen_biaya_id, cicilan_id, order_id, metode_pembayaran, jumlah, rekening_id, status, payment_url, created_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, 'pending', ?, NOW())
        ");
        $stmt->execute([
            $mahasiswa_id,
            $komponen_biaya_id,
            $cicilan_id,
            $order_id,
            $metode_pembayaran,
            $jumlah,
            $rekening_id,
            $snap_url
        ]);
        
        echo json_encode([
            'success' => true,
            'data' => [
                'order_id' => $order_id,
                'redirect_url' => $snap_url
            ]
        ]);
    }
    // GET - Check transaction status (no session required)
    elseif ($method === 'GET') {
        $order_id = $_GET['order_id'] ?? null;
        
        if (!$order_id) {
            echo json_encode(['success' => false, 'message' => 'Order ID diperlukan']);
            exit;
        }
        
        try {
            // Get transaction status from Midtrans
            $status = \Midtrans\Transaction::status($order_id);
            
            // Update status di database
            $status_map = [
                'pending' => 'pending',
                'settlement' => 'success',
                'capture' => 'success',
                'deny' => 'failed',
                'cancel' => 'failed',
                'expire' => 'failed',
                'refund' => 'refunded'
            ];
            
            $new_status = $status_map[$status->transaction_status] ?? 'pending';
            
            // Ambil mahasiswa_id dan komponen_biaya_id dari transaksi untuk update
            $stmt = $pdo->prepare("SELECT mahasiswa_id, komponen_biaya_id, cicilan_id FROM transaksi WHERE order_id = ?");
            $stmt->execute([$order_id]);
            $transaksi = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($transaksi) {
                $mahasiswa_id = $transaksi['mahasiswa_id'];
                $komponen_biaya_id = $transaksi['komponen_biaya_id'];
                $cicilan_id = $transaksi['cicilan_id'];
                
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
                    $status->payment_type ?? null,
                    $status->gross_amount ?? null,
                    $status->transaction_time ?? null,
                    $order_id
                ]);
                
                // Jika pembayaran sukses, update komponen_biaya dan cicilan
                if ($new_status === 'success') {
                    // Ambil jumlah pembayaran dari transaksi
                    $stmt = $pdo->prepare("SELECT jumlah FROM transaksi WHERE order_id = ?");
                    $stmt->execute([$order_id]);
                    $transaksi_jumlah = $stmt->fetchColumn();
                    
                    // Update status komponen_biaya dan tambahkan ke sudah_dibayar
                    $stmt = $pdo->prepare("
                        UPDATE komponen_biaya 
                        SET sudah_dibayar = sudah_dibayar + ?,
                            status_pembayaran = CASE 
                                WHEN sudah_dibayar + ? >= nominal THEN 'LUNAS'
                                ELSE 'CICILAN'
                            END,
                            updated_at = NOW()
                        WHERE id = ? AND mahasiswa_id = ?
                    ");
                    $stmt->execute([$transaksi_jumlah, $transaksi_jumlah, $komponen_biaya_id, $mahasiswa_id]);
                    
                    // Update cicilan jika pembayaran untuk cicilan
                    if ($cicilan_id) {
                        $stmt = $pdo->prepare("
                            UPDATE cicilan 
                            SET status_pembayaran = 'LUNAS', updated_at = NOW()
                            WHERE id = ? AND mahasiswa_id = ?
                        ");
                        $stmt->execute([$cicilan_id, $mahasiswa_id]);
                    }
                }
            }
            
            echo json_encode([
                'success' => true,
                'data' => [
                    'status' => $new_status,
                    'transaction_status' => $status->transaction_status,
                    'payment_type' => $status->payment_type ?? null,
                    'gross_amount' => $status->gross_amount ?? null
                ]
            ]);
        } catch (\Midtrans\ApiException $e) {
            echo json_encode([
                'success' => false,
                'message' => 'Midtrans API Error: ' . $e->getMessage()
            ]);
        }
    }
    else {
        http_response_code(405);
        echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    }
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
