<?php
require __DIR__ . '/_bootstrap.php';

$method = $_SERVER['REQUEST_METHOD'] ?? '';
if (!in_array($method, ['GET', 'POST'], true)) {
    header('Allow: GET, POST');
    apiRespond(405, ['success' => false, 'message' => 'Method tidak diizinkan.']);
}

$student = apiRequireStudent();
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

try {
    $pdo = apiDatabase();

    if ($method === 'GET') {
        $stmt = $pdo->prepare('SELECT * FROM mahasiswa WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $student['id']]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            apiRespond(404, ['success' => false, 'message' => 'Data mahasiswa tidak ditemukan.']);
        }

        unset($row['password_hash']);

        apiRespond(200, [
            'success' => true,
            'csrf_token' => $_SESSION['csrf_token'],
            'mahasiswa' => $row,
        ]);
    }

    apiRequireCsrf();
    $payload = apiReadJson();

    $nama = trim((string)($payload['nama'] ?? ''));
    $programStudi = trim((string)($payload['program_studi'] ?? ''));
    $angkatanRaw = trim((string)($payload['angkatan'] ?? ''));
    $kelas = trim((string)($payload['kelas'] ?? ''));

    if ($nama === '' || mb_strlen($nama) > 120) {
        apiRespond(422, ['success' => false, 'message' => 'Nama lengkap wajib diisi (maksimal 120 karakter).']);
    }

    if ($programStudi === '' || mb_strlen($programStudi) > 100) {
        apiRespond(422, ['success' => false, 'message' => 'Program studi wajib diisi (maksimal 100 karakter).']);
    }

    $angkatan = null;
    if ($angkatanRaw !== '') {
        if (!preg_match('/^\d{4}$/', $angkatanRaw)) {
            apiRespond(422, ['success' => false, 'message' => 'Angkatan harus berupa 4 digit tahun (contoh: 2023).']);
        }
        $angkatanInt = (int)$angkatanRaw;
        if ($angkatanInt < 1990 || $angkatanInt > 2100) {
            apiRespond(422, ['success' => false, 'message' => 'Tahun angkatan tidak valid.']);
        }
        $angkatan = $angkatanInt;
    }

    if (mb_strlen($kelas) > 20) {
        apiRespond(422, ['success' => false, 'message' => 'Kelas maksimal 20 karakter.']);
    }

    $existingCols = [];
    foreach ($pdo->query('SHOW COLUMNS FROM mahasiswa') as $col) {
        $existingCols[$col['Field']] = true;
    }

    $updates = [];
    $params = ['id' => $student['id']];

    if (isset($existingCols['nama'])) {
        $updates[] = 'nama = :nama';
        $params['nama'] = $nama;
    }
    if (isset($existingCols['program_studi'])) {
        $updates[] = 'program_studi = :program_studi';
        $params['program_studi'] = $programStudi;
    }
    if (isset($existingCols['angkatan'])) {
        $updates[] = 'angkatan = :angkatan';
        $params['angkatan'] = $angkatan;
    }
    if (isset($existingCols['kelas'])) {
        $updates[] = 'kelas = :kelas';
        $params['kelas'] = $kelas !== '' ? $kelas : null;
    }

    if ($updates) {
        $sql = 'UPDATE mahasiswa SET ' . implode(', ', $updates) . ' WHERE id = :id';
        $updateStmt = $pdo->prepare($sql);
        $updateStmt->execute($params);
    }

    $_SESSION['mahasiswa']['nama'] = $nama;
    $_SESSION['mahasiswa']['program_studi'] = $programStudi;

    $stmt = $pdo->prepare('SELECT * FROM mahasiswa WHERE id = :id LIMIT 1');
    $stmt->execute(['id' => $student['id']]);
    $updated = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
    unset($updated['password_hash']);

    apiRespond(200, [
        'success' => true,
        'message' => 'Data profil mahasiswa berhasil diperbarui.',
        'mahasiswa' => $updated,
    ]);
} catch (PDOException $e) {
    apiRespond(500, ['success' => false, 'message' => 'Gagal memproses data profil mahasiswa.']);
}
