<?php
// API untuk manajemen rekening mahasiswa
// Method: GET (ambil rekening), POST (tambah rekening), DELETE (hapus rekening)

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

try {
    // GET - Ambil semua rekening mahasiswa
    if ($method === 'GET') {
        $stmt = $pdo->prepare("
            SELECT id, mahasiswa_id, nama_pemilik, bank, nomor_rekening, is_default, created_at
            FROM rekening_mahasiswa
            WHERE mahasiswa_id = ?
            ORDER BY is_default DESC, created_at DESC
        ");
        $stmt->execute([$mahasiswa_id]);
        $accounts = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode(['success' => true, 'data' => $accounts]);
    }
    // POST - Tambah rekening baru
    elseif ($method === 'POST') {
        $input = json_decode(file_get_contents('php://input'), true);
        
        $nama_pemilik = trim($input['nama_pemilik'] ?? '');
        $bank = trim($input['bank'] ?? '');
        $nomor_rekening = trim($input['nomor_rekening'] ?? '');
        
        // Validasi
        if (empty($nama_pemilik) || empty($bank) || empty($nomor_rekening)) {
            echo json_encode(['success' => false, 'message' => 'Semua field harus diisi']);
            exit;
        }
        
        // Cek apakah rekening sudah terdaftar
        $stmt = $pdo->prepare("
            SELECT id FROM rekening_mahasiswa
            WHERE mahasiswa_id = ? AND bank = ? AND nomor_rekening = ?
        ");
        $stmt->execute([$mahasiswa_id, $bank, $nomor_rekening]);
        
        if ($stmt->fetch()) {
            echo json_encode(['success' => false, 'message' => 'Rekening ini sudah terdaftar']);
            exit;
        }
        
        // Jika ini rekening pertama, set sebagai default
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM rekening_mahasiswa WHERE mahasiswa_id = ?");
        $stmt->execute([$mahasiswa_id]);
        $is_default = $stmt->fetchColumn() == 0;
        
        // Insert rekening baru
        $stmt = $pdo->prepare("
            INSERT INTO rekening_mahasiswa (mahasiswa_id, nama_pemilik, bank, nomor_rekening, is_default)
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmt->execute([$mahasiswa_id, $nama_pemilik, $bank, $nomor_rekening, $is_default]);
        
        $new_id = $pdo->lastInsertId();
        
        // Ambil data yang baru diinsert
        $stmt = $pdo->prepare("
            SELECT id, mahasiswa_id, nama_pemilik, bank, nomor_rekening, is_default, created_at
            FROM rekening_mahasiswa
            WHERE id = ?
        ");
        $stmt->execute([$new_id]);
        $new_account = $stmt->fetch(PDO::FETCH_ASSOC);
        
        echo json_encode(['success' => true, 'data' => $new_account]);
    }
    // DELETE - Hapus rekening
    elseif ($method === 'DELETE') {
        $account_id = $_GET['id'] ?? null;
        
        if (!$account_id) {
            echo json_encode(['success' => false, 'message' => 'ID rekening diperlukan']);
            exit;
        }
        
        // Cek apakah rekening milik mahasiswa ini
        $stmt = $pdo->prepare("
            SELECT id FROM rekening_mahasiswa
            WHERE id = ? AND mahasiswa_id = ?
        ");
        $stmt->execute([$account_id, $mahasiswa_id]);
        
        if (!$stmt->fetch()) {
            echo json_encode(['success' => false, 'message' => 'Rekening tidak ditemukan atau bukan milik Anda']);
            exit;
        }
        
        // Hapus rekening
        $stmt = $pdo->prepare("DELETE FROM rekening_mahasiswa WHERE id = ?");
        $stmt->execute([$account_id]);
        
        echo json_encode(['success' => true, 'message' => 'Rekening berhasil dihapus']);
    }
    else {
        http_response_code(405);
        echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    }
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
