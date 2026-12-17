<?php
require dirname(__DIR__) . '/api/_bootstrap.php';

apiRequireMethod('POST');
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$config = apiConfig()['admin'];
if ($config['username'] === '' || $config['password'] === '') {
    apiRespond(503, [
        'success' => false,
        'message' => 'ADMIN_USERNAME dan ADMIN_PASSWORD harus diatur di file .env.',
    ]);
}

$payload = apiReadJson();
$username = (string)($payload['username'] ?? '');
$password = (string)($payload['password'] ?? '');
if (!hash_equals($config['username'], $username) || !hash_equals($config['password'], $password)) {
    apiRespond(401, ['success' => false, 'message' => 'Username atau password admin salah.']);
}

session_regenerate_id(true);
unset($_SESSION['mahasiswa']);
$_SESSION['admin'] = ['username' => $config['username']];
$_SESSION['csrf_token'] = bin2hex(random_bytes(32));

apiRespond(200, [
    'success' => true,
    'csrf_token' => $_SESSION['csrf_token'],
    'admin' => $_SESSION['admin'],
]);
