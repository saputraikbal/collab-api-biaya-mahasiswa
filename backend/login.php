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

$verifyUrls = [
    'https://www.google.com/recaptcha/api/siteverify',
    'https://www.recaptcha.net/recaptcha/api/siteverify',
];
$postFields = http_build_query([
    'secret'   => $secretKey,
    'response' => $recaptchaToken,
    'remoteip' => $_SERVER['REMOTE_ADDR'] ?? '',
]);

$verifyResponse = false;
$curlError = '';

if (function_exists('curl_init')) {
    foreach ($verifyUrls as $verifyUrl) {
        $ch = curl_init($verifyUrl);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $postFields,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 4,
            CURLOPT_TIMEOUT        => 6,
            CURLOPT_IPRESOLVE      => CURL_IPRESOLVE_V4,
        ]);
        $verifyResponse = curl_exec($ch);
        $curlError = curl_error($ch);
        curl_close($ch);

        if (is_string($verifyResponse) && $verifyResponse !== '') {
            break;
        }
    }
} else {
    $context = stream_context_create([
        'http' => [
            'method'  => 'POST',
            'header'  => "Content-type: application/x-www-form-urlencoded\r\n",
            'content' => $postFields,
            'timeout' => 6,
        ],
    ]);
    $verifyResponse = @file_get_contents($verifyUrls[0], false, $context);
    if (!is_string($verifyResponse) || $verifyResponse === '') {
        $verifyResponse = @file_get_contents($verifyUrls[1], false, $context);
    }
}

$verifyData = is_string($verifyResponse) ? json_decode($verifyResponse, true) : null;

if (!is_array($verifyData)) {
    if ($curlError !== '') {
        error_log('reCAPTCHA siteverify error: ' . $curlError);
    }
    http_response_code(502);
    echo json_encode(['success' => false, 'message' => 'Gagal menghubungi server verifikasi reCAPTCHA. Periksa koneksi internet server.']);
    exit;
}

if (empty($verifyData['success'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Verifikasi reCAPTCHA gagal atau kedaluwarsa. Silakan centang ulang reCAPTCHA.']);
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

    $stmt = $pdo->prepare('SELECT id, npm, nama, program_studi, password_hash FROM mahasiswa WHERE npm = :npm LIMIT 1');
    $stmt->execute(['npm' => $npm]);
    $mahasiswa = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$mahasiswa || empty($mahasiswa['password_hash']) || !password_verify($password, $mahasiswa['password_hash'])) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'NPM atau kata sandi salah.']);
        exit;
    }

    session_regenerate_id(true);

    unset($_SESSION['admin'], $_SESSION['csrf_token']);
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