<?php
// backend/recaptcha-config.php
header('Content-Type: application/json; charset=utf-8');

$config = require __DIR__ . '/config.php';

echo json_encode([
    'success'  => true,
    'site_key' => $config['recaptcha']['site_key'],
]);