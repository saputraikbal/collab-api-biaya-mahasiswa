<?php
require dirname(__DIR__) . '/_bootstrap.php';

$method = $_SERVER['REQUEST_METHOD'] ?? '';
if (!in_array($method, ['GET', 'POST'], true)) {
    header('Allow: GET, POST');
    apiRespond(405, ['success' => false, 'message' => 'Method tidak diizinkan.']);
}

$admin = apiRequireAdmin();
if ($method === 'POST') {
    apiRequireCsrf();
}

try {
    $pdo = apiDatabase();

    if ($method === 'GET') {
        $stmt = $pdo->query(
            "SELECT a.id, a.mahasiswa_id, a.tagihan_id, a.alasan,
                    a.jumlah_cicilan_diminta, a.status, a.jumlah_cicilan_disetujui,
                    a.tanggal_cicilan_pertama, a.alasan_penolakan, a.created_at,
                    m.nama, m.npm, b.semester, b.tahun_ajaran, b.total_biaya, b.sisa_biaya
             FROM pengajuan_cicilan a
             JOIN mahasiswa m ON m.id = a.mahasiswa_id
             JOIN biaya_mahasiswa b ON b.id = a.tagihan_id
             ORDER BY CASE a.status
                 WHEN 'MENUNGGU' THEN 1
                 WHEN 'DISETUJUI' THEN 2
                 ELSE 3
             END, a.created_at DESC"
        );
        $applications = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $scheduleStmt = $pdo->query(
            'SELECT pengajuan_id, cicilan_ke, nominal, jatuh_tempo, status
             FROM jadwal_cicilan
             ORDER BY pengajuan_id, cicilan_ke'
        );
        $schedules = [];
        foreach ($scheduleStmt->fetchAll(PDO::FETCH_ASSOC) as $schedule) {
            $schedules[$schedule['pengajuan_id']][] = [
                'cicilan_ke' => (int)$schedule['cicilan_ke'],
                'nominal' => (float)$schedule['nominal'],
                'jatuh_tempo' => $schedule['jatuh_tempo'],
                'status' => $schedule['status'],
            ];
        }
        foreach ($applications as &$application) {
            $application['id'] = (int)$application['id'];
            $application['mahasiswa_id'] = (int)$application['mahasiswa_id'];
            $application['tagihan_id'] = (int)$application['tagihan_id'];
            $application['nama_tagihan'] = apiBillName($application);
            $application['total_tagihan'] = (float)$application['total_biaya'];
            $application['sisa_tagihan'] = (float)$application['sisa_biaya'];
            $application['jumlah_cicilan_diminta'] = (int)$application['jumlah_cicilan_diminta'];
            $application['jumlah_cicilan_disetujui'] = $application['jumlah_cicilan_disetujui'] === null
                ? null
                : (int)$application['jumlah_cicilan_disetujui'];
            $application['jadwal'] = $schedules[$application['id']] ?? [];
            unset($application['semester'], $application['tahun_ajaran'], $application['total_biaya'], $application['sisa_biaya']);
        }
        unset($application);

        apiRespond(200, ['success' => true, 'data' => $applications]);
    }

    $payload = apiReadJson();
    $applicationId = filter_var($payload['pengajuan_id'] ?? null, FILTER_VALIDATE_INT);
    $decision = (string)($payload['keputusan'] ?? '');
    if (!$applicationId || $applicationId < 1 || !in_array($decision, ['setujui', 'tolak'], true)) {
        apiRespond(422, ['success' => false, 'message' => 'Data keputusan tidak valid.']);
    }

    $pdo->beginTransaction();
    $applicationStmt = $pdo->prepare(
        'SELECT a.id, a.tagihan_id, a.status, b.sisa_biaya
         FROM pengajuan_cicilan a
         JOIN biaya_mahasiswa b ON b.id = a.tagihan_id
         WHERE a.id = :id
         FOR UPDATE'
    );
    $applicationStmt->execute(['id' => $applicationId]);
    $application = $applicationStmt->fetch(PDO::FETCH_ASSOC);
    if (!$application || $application['status'] !== 'MENUNGGU') {
        $pdo->rollBack();
        apiRespond(409, ['success' => false, 'message' => 'Pengajuan tidak ditemukan atau sudah diproses.']);
    }

    if ($decision === 'setujui') {
        $count = filter_var($payload['jumlah_cicilan'] ?? null, FILTER_VALIDATE_INT);
        $firstDueDate = (string)($payload['tanggal_cicilan_pertama'] ?? '');
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $firstDueDate);
        $dateErrors = DateTimeImmutable::getLastErrors();
        if (!$count || $count < 2 || $count > 12 ||
            !$date || ($dateErrors !== false && ($dateErrors['warning_count'] || $dateErrors['error_count'])) ||
            $date->format('Y-m-d') !== $firstDueDate ||
            $firstDueDate < (new DateTimeImmutable('today'))->format('Y-m-d')) {
            $pdo->rollBack();
            apiRespond(422, ['success' => false, 'message' => 'Jumlah cicilan harus 2–12 dan tanggal pertama tidak boleh lampau.']);
        }

        $remainingCents = (int)round((float)$application['sisa_biaya'] * 100);
        if ($remainingCents <= 0 || $count > $remainingCents) {
            $pdo->rollBack();
            apiRespond(422, ['success' => false, 'message' => 'Sisa tagihan tidak cukup untuk jumlah cicilan tersebut.']);
        }

        $update = $pdo->prepare(
            "UPDATE pengajuan_cicilan
             SET status = 'DISETUJUI', jumlah_cicilan_disetujui = :jumlah_cicilan,
                 tanggal_cicilan_pertama = :tanggal, admin_username = :admin, reviewed_at = NOW()
             WHERE id = :id AND status = 'MENUNGGU'"
        );
        $update->execute([
            'jumlah_cicilan' => $count,
            'tanggal' => $firstDueDate,
            'admin' => $admin['username'],
            'id' => $applicationId,
        ]);

        $baseCents = intdiv($remainingCents, $count);
        $extraCents = $remainingCents % $count;
        $firstDay = (int)$date->format('j');
        $insertSchedule = $pdo->prepare(
            'INSERT INTO jadwal_cicilan (pengajuan_id, cicilan_ke, nominal, jatuh_tempo)
             VALUES (:pengajuan_id, :cicilan_ke, :nominal, :jatuh_tempo)'
        );
        for ($number = 1; $number <= $count; $number++) {
            $month = $date->modify('first day of this month')->modify('+' . ($number - 1) . ' months');
            $day = min($firstDay, (int)$month->format('t'));
            $dueDate = $month->setDate((int)$month->format('Y'), (int)$month->format('n'), $day);
            $amountCents = $baseCents + ($number <= $extraCents ? 1 : 0);
            $insertSchedule->execute([
                'pengajuan_id' => $applicationId,
                'cicilan_ke' => $number,
                'nominal' => number_format($amountCents / 100, 2, '.', ''),
                'jatuh_tempo' => $dueDate->format('Y-m-d'),
            ]);
        }
    } else {
        $reason = trim((string)($payload['alasan_penolakan'] ?? ''));
        if (strlen($reason) < 5 || strlen($reason) > 500) {
            $pdo->rollBack();
            apiRespond(422, ['success' => false, 'message' => 'Alasan penolakan wajib diisi (5–500 karakter).']);
        }
        $update = $pdo->prepare(
            "UPDATE pengajuan_cicilan
             SET status = 'DITOLAK', alasan_penolakan = :alasan,
                 admin_username = :admin, reviewed_at = NOW()
             WHERE id = :id AND status = 'MENUNGGU'"
        );
        $update->execute([
            'alasan' => $reason,
            'admin' => $admin['username'],
            'id' => $applicationId,
        ]);
    }

    $pdo->commit();
    apiRespond(200, [
        'success' => true,
        'message' => $decision === 'setujui'
            ? 'Pengajuan disetujui dan jadwal cicilan dibuat.'
            : 'Pengajuan ditolak.',
    ]);
} catch (PDOException $e) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Admin installment application operation failed: ' . $e->getMessage());
    if (isset($e->errorInfo[0]) && $e->errorInfo[0] === '42S02') {
        apiRespond(503, ['success' => false, 'message' => 'Tabel pengajuan cicilan belum tersedia. Jalankan database-sql/migrations/005_create_installment_applications.sql terlebih dahulu.']);
    }
    apiRespond(500, ['success' => false, 'message' => 'Pengajuan cicilan gagal diproses.']);
}
