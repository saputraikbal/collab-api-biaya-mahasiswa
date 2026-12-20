
<?php
require __DIR__ . '/_bootstrap.php';

$method = $_SERVER['REQUEST_METHOD'] ?? '';

if (!in_array($method, ['GET', 'POST', 'DELETE'], true)) {
    header('Allow: GET, POST, DELETE');
    apiRespond(405, [
        'success' => false,
        'message' => 'Method tidak diizinkan.'
    ]);
}

$student = apiRequireStudent();

if ($method !== 'GET') {
    apiRequireCsrf();
}

$supportedBanks = [
    'BCA',
    'BNI',
    'MANDIRI',
    'BRI',
    'CIMB',
    'DANAMON',
    'PERMATA',
    'EWALLET',
];

try {
    $pdo = apiDatabase();

    if ($method === 'GET') {
        $stmt = $pdo->prepare(
            'SELECT id, mahasiswa_id, nama_pemilik, bank,
                    nomor_rekening, is_default, created_at
             FROM rekening_mahasiswa
             WHERE mahasiswa_id = :mahasiswa_id
             ORDER BY is_default DESC, created_at DESC'
        );

        $stmt->execute(['mahasiswa_id' => $student['id']]);

        apiRespond(200, [
            'success' => true,
            'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)
        ]);
    }

    if ($method === 'POST') {
        $payload = apiReadJson();

        $owner = trim((string)($payload['nama_pemilik'] ?? ''));
        $bank = strtoupper(trim((string)($payload['bank'] ?? '')));
        $number = trim((string)($payload['nomor_rekening'] ?? ''));

        if (
            $owner === '' ||
            strlen($owner) > 100 ||
            !in_array($bank, $supportedBanks, true) ||
            !preg_match('/^[0-9]{6,20}$/', $number) ||
            ($bank === 'EWALLET' && !preg_match('/^[0-9]{8,15}$/', $number))
        ) {
            apiRespond(422, [
                'success' => false,
                'message' => 'Data rekening tidak valid.'
            ]);
        }

        $existing = $pdo->prepare(
            'SELECT id FROM rekening_mahasiswa
             WHERE mahasiswa_id = :mahasiswa_id AND bank = :bank
             LIMIT 1'
        );

        $existing->execute([
            'mahasiswa_id' => $student['id'],
            'bank' => $bank
        ]);

        if ($existing->fetchColumn()) {
            apiRespond(409, [
                'success' => false,
                'message' => 'Rekening untuk metode ini sudah terhubung.'
            ]);
        }

        $pdo->beginTransaction();

        $count = $pdo->prepare(
            'SELECT COUNT(*) FROM rekening_mahasiswa
             WHERE mahasiswa_id = :mahasiswa_id'
        );

        $count->execute(['mahasiswa_id' => $student['id']]);

        $isDefault = (int)$count->fetchColumn() === 0;
        $maskedNumber = '****' . substr($number, -4);

        $insert = $pdo->prepare(
            'INSERT INTO rekening_mahasiswa
                (mahasiswa_id, nama_pemilik, bank, nomor_rekening, is_default)
             VALUES
                (:mahasiswa_id, :nama_pemilik, :bank, :nomor_rekening, :is_default)'
        );

        $insert->execute([
            'mahasiswa_id' => $student['id'],
            'nama_pemilik' => $owner,
            'bank' => $bank,
            'nomor_rekening' => $maskedNumber,
            'is_default' => $isDefault ? 1 : 0
        ]);

        $accountId = (int)$pdo->lastInsertId();

        $pdo->commit();

        apiRespond(201, [
            'success' => true,
            'data' => [
                'id' => $accountId,
                'bank' => $bank,
                'nomor_rekening' => $maskedNumber,
                'is_default' => $isDefault
            ]
        ]);
    }

    $accountId = filter_var(
        $_GET['id'] ?? null,
        FILTER_VALIDATE_INT
    );

    if (!$accountId || $accountId < 1) {
        apiRespond(422, [
            'success' => false,
            'message' => 'ID rekening tidak valid.'
        ]);
    }

    $delete = $pdo->prepare(
        'DELETE FROM rekening_mahasiswa
         WHERE id = :id AND mahasiswa_id = :mahasiswa_id'
    );

    $delete->execute([
        'id' => $accountId,
        'mahasiswa_id' => $student['id']
    ]);

    if ($delete->rowCount() !== 1) {
        apiRespond(404, [
            'success' => false,
            'message' => 'Rekening tidak ditemukan.'
        ]);
    }

    apiRespond(200, [
        'success' => true,
        'message' => 'Rekening berhasil dihapus.'
    ]);

} catch (PDOException $e) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log('Student account API database error: ' . $e->getMessage());

    if (isset($e->errorInfo[0]) && $e->errorInfo[0] === '42S02') {
        apiRespond(503, [
            'success' => false,
            'message' => 'Tabel rekening belum tersedia. Terapkan migrasi rekening_mahasiswa terlebih dahulu.'
        ]);
    }

    if (isset($e->errorInfo[0]) && $e->errorInfo[0] === '23000') {
        apiRespond(409, [
            'success' => false,
            'message' => 'Rekening untuk metode ini sudah terhubung.'
        ]);
    }

    apiRespond(500, [
        'success' => false,
        'message' => 'Data rekening gagal diproses.'
    ]);
}
