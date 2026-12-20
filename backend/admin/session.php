<?php
require dirname(__DIR__) . '/api/_bootstrap.php';

apiRequireMethod('GET');
$admin = apiRequireAdmin();
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

apiRespond(200, [
    'success' => true,
    'csrf_token' => $_SESSION['csrf_token'],
    'admin' => $admin,
]);
