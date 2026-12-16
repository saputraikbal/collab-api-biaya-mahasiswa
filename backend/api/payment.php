<?php
// API untuk pembayaran dengan integrasi Midtrans
// Method: POST (create transaction), GET (check status)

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
$method = $_SERVER['REQUEST_METHOD'];

// Midtrans Configuration (Sandbox Mode)
$midtrans_server_key = 'SB-Mid-server-xxx'; // Ganti dengan server key sandbox Anda
$midtrans_client_key = 'SB-Mid-client-xxx'; // Ganti dengan client key sandbox Anda
$is_production = false; // Set true untuk production

try {
    // POST - Create transaction
    if ($method === 'POST') {
        $input = json_decode(file_get_contents('php://input'), true);
        
        $tagihan_id = $input['tagihan_id'] ?? null;
        $metode_pembayaran = $input['metode_pembayaran'] ?? null;
        $jumlah = $input['jumlah'] ?? null;
        $rekening_id = $input['rekening_id'] ?? null;
        
        // Validasi
        if (!$tagihan_id || !$metode_pembayaran || !$jumlah) {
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
        $transaction_data = [
            'transaction_details' => [
                'order_id' => $order_id,
                'gross_amount' => (int)$jumlah
            ],
            'customer_details' => [
                'first_name' => $mahasiswa['nama'],
                'last_name' => '',
                'email' => 'mahasiswa' . $mahasiswa_id . '@university.ac.id',
                'phone' => '08123456789'
            ],
            'item_details' => [
                [
                    'id' => $tagihan_id,
                    'price' => (int)$jumlah,
                    'quantity' => 1,
                    'name' => $metode_pembayaran
                ]
            ],
            'enabled_payments' => ['bank_transfer', 'echannel', 'bca_klikpay', 'bri_epay', 'cimb_clicks', 'danamon_online', 'permata_va', 'qris', 'gopay', 'shopeepay']
        ];
        
        // Call Midtrans API
        $ch = curl_init();
        $url = $is_production 
            ? 'https://app.midtrans.com/snap/v1/transactions' 
            : 'https://app.sandbox.midtrans.com/snap/v1/transactions';
        
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($transaction_data));
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'Accept: application/json',
            'Authorization: Basic ' . base64_encode($midtrans_server_key . ':')
        ]);
        
        $response = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($http_code === 201 || $http_code === 200) {
            $midtrans_response = json_decode($response, true);
            
            // Simpan transaksi ke database
            $stmt = $pdo->prepare("
                INSERT INTO transaksi 
                (mahasiswa_id, tagihan_id, order_id, metode_pembayaran, jumlah, rekening_id, status, payment_url, created_at)
                VALUES (?, ?, ?, ?, ?, ?, 'pending', ?, NOW())
            ");
            $stmt->execute([
                $mahasiswa_id,
                $tagihan_id,
                $order_id,
                $metode_pembayaran,
                $jumlah,
                $rekening_id,
                $midtrans_response['redirect_url'] ?? null
            ]);
            
            echo json_encode([
                'success' => true,
                'data' => [
                    'order_id' => $order_id,
                    'redirect_url' => $midtrans_response['redirect_url'],
                    'token' => $midtrans_response['token'] ?? null
                ]
            ]);
        } else {
            echo json_encode([
                'success' => false,
                'message' => 'Gagal membuat transaksi Midtrans',
                'midtrans_response' => $response
            ]);
        }
    }
    // GET - Check transaction status
    elseif ($method === 'GET') {
        $order_id = $_GET['order_id'] ?? null;
        
        if (!$order_id) {
            echo json_encode(['success' => false, 'message' => 'Order ID diperlukan']);
            exit;
        }
        
        // Call Midtrans API untuk cek status
        $ch = curl_init();
        $url = $is_production 
            ? "https://api.midtrans.com/v2/$order_id/status" 
            : "https://api.sandbox.midtrans.com/v2/$order_id/status";
        
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Accept: application/json',
            'Authorization: Basic ' . base64_encode($midtrans_server_key . ':')
        ]);
        
        $response = curl_exec($ch);
        curl_close($ch);
        
        $midtrans_response = json_decode($response, true);
        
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
        
        $new_status = $status_map[$midtrans_response['transaction_status']] ?? 'pending';
        
        $stmt = $pdo->prepare("
            UPDATE transaksi 
            SET status = ?, updated_at = NOW()
            WHERE order_id = ?
        ");
        $stmt->execute([$new_status, $order_id]);
        
        // Jika pembayaran sukses, update tagihan dan cicilan
        if ($new_status === 'success') {
            // Ambil data transaksi
            $stmt = $pdo->prepare("SELECT tagihan_id, jumlah FROM transaksi WHERE order_id = ?");
            $stmt->execute([$order_id]);
            $transaksi = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($transaksi) {
                // Update status tagihan
                $stmt = $pdo->prepare("
                    UPDATE biaya_mahasiswa 
                    SET status = 'lunas', updated_at = NOW()
                    WHERE id = ? AND mahasiswa_id = ?
                ");
                $stmt->execute([$transaksi['tagihan_id'], $mahasiswa_id]);
                
                // Update cicilan jika ada
                $stmt = $pdo->prepare("
                    UPDATE cicilan 
                    SET status = 'lunas', updated_at = NOW()
                    WHERE tagihan_id = ? AND mahasiswa_id = ?
                ");
                $stmt->execute([$transaksi['tagihan_id'], $mahasiswa_id]);
            }
        }
        
        echo json_encode([
            'success' => true,
            'data' => [
                'status' => $new_status,
                'transaction_status' => $midtrans_response['transaction_status'],
                'payment_type' => $midtrans_response['payment_type'] ?? null,
                'gross_amount' => $midtrans_response['gross_amount'] ?? null
            ]
        ]);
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
