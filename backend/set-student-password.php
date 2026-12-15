<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

if ($argc !== 2) {
    fwrite(STDERR, "Usage: php backend/set-student-password.php <npm>\n");
    exit(1);
}

$npm = trim($argv[1]);
if ($npm === '') {
    fwrite(STDERR, "NPM tidak boleh kosong.\n");
    exit(1);
}

fwrite(STDOUT, 'Password baru (minimal 8 karakter): ');
$password = rtrim((string)fgets(STDIN), "\r\n");
fwrite(STDOUT, 'Ulangi password: ');
$confirmation = rtrim((string)fgets(STDIN), "\r\n");

if (strlen($password) < 8) {
    fwrite(STDERR, "Password harus memiliki minimal 8 karakter.\n");
    exit(1);
}

if (!hash_equals($password, $confirmation)) {
    fwrite(STDERR, "Password tidak sama.\n");
    exit(1);
}

$config = require __DIR__ . '/config.php';
$db = $config['db'];

try {
    $pdo = new PDO(
        sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=%s',
            $db['host'],
            $db['port'],
            $db['name'],
            $db['charset']
        ),
        $db['user'],
        $db['pass'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );

    $stmt = $pdo->prepare('UPDATE mahasiswa SET password_hash = :password_hash WHERE npm = :npm');
    $stmt->execute([
        'password_hash' => password_hash($password, PASSWORD_DEFAULT),
        'npm' => $npm,
    ]);

    if ($stmt->rowCount() === 0) {
        $exists = $pdo->prepare('SELECT 1 FROM mahasiswa WHERE npm = :npm LIMIT 1');
        $exists->execute(['npm' => $npm]);

        if (!$exists->fetchColumn()) {
            fwrite(STDERR, "NPM tidak ditemukan di tabel mahasiswa.\n");
            exit(1);
        }
    }

    fwrite(STDOUT, "Password berhasil diperbarui.\n");
} catch (PDOException $e) {
    fwrite(STDERR, "Gagal memperbarui password. Pastikan migrasi password_hash sudah dijalankan dan koneksi database benar.\n");
    exit(1);
}
