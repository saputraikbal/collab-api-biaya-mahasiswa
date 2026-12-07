<?php
// backend/login.php
session_start();
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method tidak diizinkan.']);
    exit;
}

$config = require __DIR__ . '/config.php';

$rawInput = file_get_contents('php://input');
$jsonData = json_decode($rawInput ?: '', true);
$payload = is_array($jsonData) ? $jsonData : $_POST;

$npm = trim((string)($payload['npm'] ?? ''));
$password = (string)($payload['password'] ?? '');
$recaptchaToken = trim((string)($payload['g-recaptcha-response'] ?? $payload['recaptcha_token'] ?? ''));

if ($recaptchaToken === '') {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Silakan selesaikan verifikasi reCAPTCHA terlebih dahulu.']);
    exit;
}

$secretKey = $config['recaptcha']['secret_key'];
if ($secretKey === '') {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'RECAPTCHA_SECRET_KEY belum diatur di server.']);
    exit;
}

$verifyUrl = 'https://www.google.com/recaptcha/api/siteverify';
$postFields = http_build_query([
    'secret'   => $secretKey,
    'response' => $recaptchaToken,
    'remoteip' => $_SERVER['REMOTE_ADDR'] ?? '',
]);

$verifyResponse = null;

if (function_exists('curl_init')) {
    $ch = curl_init($verifyUrl);
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => $postFields,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 10,
    ]);
    $verifyResponse = curl_exec($ch);
    curl_close($ch);
} else {
    $context = stream_context_create([
        'http' => [
            'method'  => 'POST',
            'header'  => "Content-type: application/x-www-form-urlencoded\r\n",
            'content' => $postFields,
            'timeout' => 10,
        ],
    ]);
    $verifyResponse = @file_get_contents($verifyUrl, false, $context);
}

$verifyData = is_string($verifyResponse) ? json_decode($verifyResponse, true) : null;

if (!is_array($verifyData) || empty($verifyData['success'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Verifikasi reCAPTCHA gagal. Silakan coba lagi.']);
    exit;
}

if ($npm === '' || $password === '') {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'NPM dan kata sandi wajib diisi.']);
    exit;
}

try {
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

    $stmt = $pdo->prepare('SELECT id, npm, nama, program_studi, angkatan FROM mahasiswa WHERE npm = :npm LIMIT 1');
    $stmt->execute(['npm' => $npm]);
    $mahasiswa = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$mahasiswa) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'NPM tidak terdaftar.']);
        exit;
    }

    // Jika nantinya kolom password ditambahkan ke tabel mahasiswa (hash dengan password_hash):
    // if (!isset($mahasiswa['password']) || !password_verify($password, $mahasiswa['password'])) { ... }

    $_SESSION['mahasiswa'] = [
        'id'            => $mahasiswa['id'],
        'npm'           => $mahasiswa['npm'],
        'nama'          => $mahasiswa['nama'],
        'program_studi' => $mahasiswa['program_studi'],
    ];

    echo json_encode([
        'success' => true,
        'message' => 'Login berhasil. Selamat datang, ' . $mahasiswa['nama'] . '.',
        'data'    => $_SESSION['mahasiswa'],
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Koneksi atau query database gagal.']);
}