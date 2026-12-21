<?php
require __DIR__ . '/_bootstrap.php';

apiRequireMethod('POST');
$student = apiRequireStudent();
apiRequireCsrf();

$payload = apiReadJson();
$currentPassword = (string)($payload['current_password'] ?? '');
$newPassword = (string)($payload['new_password'] ?? '');
$confirmPassword = (string)($payload['confirm_password'] ?? '');

if ($currentPassword === '' || $newPassword === '' || $confirmPassword === '') {
    apiRespond(422, ['success' => false, 'message' => 'Semua kolom kata sandi wajib diisi.']);
}

if (strlen($newPassword) < 8) {
    apiRespond(422, ['success' => false, 'message' => 'Kata sandi baru minimal 8 karakter.']);
}

if (!hash_equals($newPassword, $confirmPassword)) {
    apiRespond(422, ['success' => false, 'message' => 'Konfirmasi kata sandi baru tidak cocok.']);
}

if (hash_equals($currentPassword, $newPassword)) {
    apiRespond(422, ['success' => false, 'message' => 'Kata sandi baru harus berbeda dari kata sandi saat ini.']);
}

try {
    $pdo = apiDatabase();

    $stmt = $pdo->prepare('SELECT id, password_hash FROM mahasiswa WHERE id = :id LIMIT 1');
    $stmt->execute(['id' => $student['id']]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$row || empty($row['password_hash'])) {
        apiRespond(404, ['success' => false, 'message' => 'Data akun mahasiswa tidak ditemukan.']);
    }

    if (!password_verify($currentPassword, $row['password_hash'])) {
        apiRespond(400, ['success' => false, 'message' => 'Kata sandi saat ini salah.']);
    }

    $update = $pdo->prepare('UPDATE mahasiswa SET password_hash = :password_hash WHERE id = :id');
    $update->execute([
        'password_hash' => password_hash($newPassword, PASSWORD_DEFAULT),
        'id' => $student['id'],
    ]);

    apiRespond(200, [
        'success' => true,
        'message' => 'Kata sandi berhasil diperbarui. Silakan gunakan kata sandi baru saat login berikutnya.',
    ]);
} catch (PDOException $e) {
    apiRespond(500, ['success' => false, 'message' => 'Gagal memperbarui kata sandi di database.']);
}
