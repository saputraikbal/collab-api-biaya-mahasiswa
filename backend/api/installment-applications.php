<?php
require __DIR__ . '/_bootstrap.php';

$method = $_SERVER['REQUEST_METHOD'] ?? '';
if (!in_array($method, ['GET', 'POST'], true)) {
    header('Allow: GET, POST');
    apiRespond(405, ['success' => false, 'message' => 'Method tidak diizinkan.']);
}

$student = apiRequireStudent();
if ($method === 'POST') {
    apiRequireCsrf();
}

try {
    $pdo = apiDatabase();

    if ($method === 'GET') {
        $stmt = $pdo->prepare(
            'SELECT a.id, a.tagihan_id, a.alasan, a.jumlah_cicilan_diminta, a.status,
                    a.jumlah_cicilan_disetujui, a.tanggal_cicilan_pertama,
                    a.alasan_penolakan, a.created_at, a.reviewed_at,
                    b.semester, b.tahun_ajaran, b.total_biaya, b.sisa_biaya
             FROM pengajuan_cicilan a
             JOIN biaya_mahasiswa b ON b.id = a.tagihan_id
             WHERE a.mahasiswa_id = :mahasiswa_id
             ORDER BY a.created_at DESC'
        );
        $stmt->execute(['mahasiswa_id' => $student['id']]);
        $applications = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $schedules = [];
        if ($applications) {
            $scheduleStmt = $pdo->prepare(
                'SELECT j.pengajuan_id, j.cicilan_ke, j.nominal, j.jatuh_tempo, j.status
                 FROM jadwal_cicilan j
                 JOIN pengajuan_cicilan a ON a.id = j.pengajuan_id
                 WHERE a.mahasiswa_id = :mahasiswa_id
                 ORDER BY j.pengajuan_id, j.cicilan_ke'
            );
            $scheduleStmt->execute(['mahasiswa_id' => $student['id']]);
            foreach ($scheduleStmt->fetchAll(PDO::FETCH_ASSOC) as $schedule) {
                $schedules[$schedule['pengajuan_id']][] = [
                    'cicilan_ke' => (int)$schedule['cicilan_ke'],
                    'nominal' => (float)$schedule['nominal'],
                    'jatuh_tempo' => $schedule['jatuh_tempo'],
                    'status' => $schedule['status'],
                ];
            }
        }

        $eligibleStmt = $pdo->prepare(
            "SELECT b.id, b.semester, b.tahun_ajaran, b.sisa_biaya
             FROM biaya_mahasiswa b
             WHERE b.mahasiswa_id = :mahasiswa_id
               AND b.sisa_biaya > 0
               AND NOT EXISTS (
                   SELECT 1 FROM pengajuan_cicilan a
                   WHERE a.tagihan_id = b.id
                     AND a.status IN ('MENUNGGU', 'DISETUJUI')
               )
             ORDER BY b.jatuh_tempo IS NULL, b.jatuh_tempo, b.semester"
        );
        $eligibleStmt->execute(['mahasiswa_id' => $student['id']]);
        $eligibleBills = array_map(static function (array $bill): array {
            return [
                'id' => (int)$bill['id'],
                'nama_tagihan' => apiBillName($bill),
                'sisa_tagihan' => (float)$bill['sisa_biaya'],
            ];
        }, $eligibleStmt->fetchAll(PDO::FETCH_ASSOC));

        foreach ($applications as &$application) {
            $application['id'] = (int)$application['id'];
            $application['tagihan_id'] = (int)$application['tagihan_id'];
            $application['nama_tagihan'] = apiBillName($application);
            $application['sisa_tagihan'] = (float)$application['sisa_biaya'];
            $application['jumlah_cicilan_diminta'] = (int)$application['jumlah_cicilan_diminta'];
            $application['jumlah_cicilan_disetujui'] = $application['jumlah_cicilan_disetujui'] === null
                ? null
                : (int)$application['jumlah_cicilan_disetujui'];
            $application['jadwal'] = $schedules[$application['id']] ?? [];
            unset($application['semester'], $application['tahun_ajaran'], $application['total_biaya'], $application['sisa_biaya']);
        }
        unset($application);

        apiRespond(200, [
            'success' => true,
            'data' => $applications,
            'eligible_bills' => $eligibleBills,
        ]);
    }

    $payload = apiReadJson();
    $billId = filter_var($payload['tagihan_id'] ?? null, FILTER_VALIDATE_INT);
    $requestedCount = filter_var($payload['jumlah_cicilan'] ?? null, FILTER_VALIDATE_INT);
    $reason = trim((string)($payload['alasan'] ?? ''));
    if (!$billId || $billId < 1 || !$requestedCount || $requestedCount < 2 || $requestedCount > 12 ||
        strlen($reason) < 10 || strlen($reason) > 500) {
        apiRespond(422, [
            'success' => false,
            'message' => 'Pilih tagihan, jumlah cicilan 2–12, dan alasan 10–500 karakter.',
        ]);
    }

    $pdo->beginTransaction();
    $billStmt = $pdo->prepare(
        'SELECT id, sisa_biaya FROM biaya_mahasiswa
         WHERE id = :tagihan_id AND mahasiswa_id = :mahasiswa_id
         FOR UPDATE'
    );
    $billStmt->execute(['tagihan_id' => $billId, 'mahasiswa_id' => $student['id']]);
    $bill = $billStmt->fetch(PDO::FETCH_ASSOC);
    if (!$bill || (float)$bill['sisa_biaya'] <= 0) {
        $pdo->rollBack();
        apiRespond(404, ['success' => false, 'message' => 'Tagihan tidak ditemukan atau sudah lunas.']);
    }

    $activeStmt = $pdo->prepare(
        "SELECT id FROM pengajuan_cicilan
         WHERE tagihan_id = :tagihan_id AND status IN ('MENUNGGU', 'DISETUJUI')
         LIMIT 1"
    );
    $activeStmt->execute(['tagihan_id' => $billId]);
    if ($activeStmt->fetchColumn()) {
        $pdo->rollBack();
        apiRespond(409, ['success' => false, 'message' => 'Tagihan ini sudah memiliki pengajuan cicilan yang aktif.']);
    }

    $insert = $pdo->prepare(
        "INSERT INTO pengajuan_cicilan
            (mahasiswa_id, tagihan_id, alasan, jumlah_cicilan_diminta)
         VALUES (:mahasiswa_id, :tagihan_id, :alasan, :jumlah_cicilan)"
    );
    $insert->execute([
        'mahasiswa_id' => $student['id'],
        'tagihan_id' => $billId,
        'alasan' => $reason,
        'jumlah_cicilan' => $requestedCount,
    ]);
    $applicationId = (int)$pdo->lastInsertId();
    $pdo->commit();

    apiRespond(201, ['success' => true, 'id' => $applicationId, 'message' => 'Pengajuan cicilan berhasil dikirim.']);
} catch (PDOException $e) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Student installment application failed: ' . $e->getMessage());
    if (isset($e->errorInfo[0]) && $e->errorInfo[0] === '42S02') {
        apiRespond(503, ['success' => false, 'message' => 'Tabel pengajuan cicilan belum tersedia. Jalankan database-sql/migrations/005_create_installment_applications.sql terlebih dahulu.']);
    }
    apiRespond(500, ['success' => false, 'message' => 'Pengajuan cicilan gagal diproses.']);
}
