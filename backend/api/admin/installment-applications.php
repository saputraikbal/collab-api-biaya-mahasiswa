<?php
require dirname(__DIR__) . '/_bootstrap.php';

$method = $_SERVER['REQUEST_METHOD'] ?? '';
if (!in_array($method, ['GET', 'POST', 'PUT', 'DELETE'], true)) {
    header('Allow: GET, POST, PUT, DELETE');
    apiRespond(405, ['success' => false, 'message' => 'Method tidak diizinkan.']);
}

$admin = apiRequireAdmin();
if ($method === 'POST' || $method === 'DELETE' || $method === 'PUT') {
    apiRequireCsrf();
}

try {
    $pdo = apiDatabase();

    if ($method === 'GET') {
        // Query cicilan records grouped by komponen_biaya_id
        $stmt = $pdo->query(
            "SELECT c.id, c.komponen_biaya_id, c.mahasiswa_id, c.status_pengajuan,
                    c.nomor_cicilan, c.nominal, c.jatuh_tempo, c.status_pembayaran,
                    c.alasan, c.alasan_penolakan, c.created_at, c.admin_reviewed_at,
                    kb.nama_komponen, kb.semester, kb.tahun_ajaran, kb.nominal as total_nominal,
                    kb.sudah_dibayar, kb.sisa_biaya,
                    m.nama, m.npm
             FROM cicilan c
             JOIN komponen_biaya kb ON kb.id = c.komponen_biaya_id
             JOIN mahasiswa m ON m.id = c.mahasiswa_id
             WHERE c.status_pengajuan IN ('MENUNGGU', 'DISETUJUI', 'DITOLAK')
             ORDER BY c.status_pengajuan = 'MENUNGGU' DESC, c.created_at DESC"
        );
        $cicilans = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Group by komponen_biaya_id to show as one application
        $grouped = [];
        foreach ($cicilans as $c) {
            $key = $c['komponen_biaya_id'];
            if (!isset($grouped[$key])) {
                $grouped[$key] = [
                    'id' => $c['id'], // Use first cicilan id as application id
                    'komponen_biaya_id' => $c['komponen_biaya_id'],
                    'mahasiswa_id' => $c['mahasiswa_id'],
                    'status' => $c['status_pengajuan'],
                    'jumlah_cicilan_diminta' => 0,
                    'jumlah_cicilan_disetujui' => 0,
                    'tanggal_cicilan_pertama' => null,
                    'alasan' => $c['alasan'],
                    'alasan_penolakan' => $c['alasan_penolakan'],
                    'created_at' => $c['created_at'],
                    'admin_reviewed_at' => $c['admin_reviewed_at'],
                    'nama' => $c['nama'],
                    'npm' => $c['npm'],
                    'nama_komponen' => $c['nama_komponen'],
                    'semester' => $c['semester'],
                    'tahun_ajaran' => $c['tahun_ajaran'],
                    'total_tagihan' => $c['total_nominal'],
                    'sudah_dibayar' => $c['sudah_dibayar'],
                    'sisa_tagihan' => $c['sisa_biaya'],
                    'cicilans' => []
                ];
            }
            $grouped[$key]['cicilans'][] = [
                'nomor_cicilan' => (int)$c['nomor_cicilan'],
                'nominal' => (float)$c['nominal'],
                'jatuh_tempo' => $c['jatuh_tempo'],
                'status_pembayaran' => $c['status_pembayaran']
            ];
            $grouped[$key]['jumlah_cicilan_diminta'] = count($grouped[$key]['cicilans']);
            if ($c['status_pengajuan'] === 'DISETUJUI') {
                $grouped[$key]['jumlah_cicilan_disetujui'] = count($grouped[$key]['cicilans']);
            }
            if ($grouped[$key]['tanggal_cicilan_pertama'] === null || $c['jatuh_tempo'] < $grouped[$key]['tanggal_cicilan_pertama']) {
                $grouped[$key]['tanggal_cicilan_pertama'] = $c['jatuh_tempo'];
            }
        }
        
        // Format for frontend
        $applications = [];
        foreach ($grouped as $app) {
            $app['nama_tagihan'] = "{$app['nama_komponen']} (Semester {$app['semester']} - {$app['tahun_ajaran']})";
            $app['jadwal'] = array_map(function($c) {
                return [
                    'cicilan_ke' => $c['nomor_cicilan'],
                    'nominal' => $c['nominal'],
                    'jatuh_tempo' => $c['jatuh_tempo'],
                    'status' => $c['status_pembayaran']
                ];
            }, $app['cicilans']);
            unset($app['cicilans']);
            $applications[] = $app;
        }

        apiRespond(200, ['success' => true, 'data' => $applications]);
    }

    $payload = apiReadJson();
    $applicationId = filter_var($payload['pengajuan_id'] ?? null, FILTER_VALIDATE_INT);
    $decision = (string)($payload['keputusan'] ?? '');
    if (!$applicationId || $applicationId < 1 || !in_array($decision, ['setujui', 'tolak'], true)) {
        apiRespond(422, ['success' => false, 'message' => 'Data keputusan tidak valid.']);
    }

    $pdo->beginTransaction();
    
    // Get cicilan records for this application (grouped by komponen_biaya_id)
    $applicationStmt = $pdo->prepare(
        "SELECT c.komponen_biaya_id, c.mahasiswa_id, c.status_pengajuan, kb.sisa_biaya
         FROM cicilan c
         JOIN komponen_biaya kb ON kb.id = c.komponen_biaya_id
         WHERE c.id = :id
         FOR UPDATE"
    );
    $applicationStmt->execute(['id' => $applicationId]);
    $application = $applicationStmt->fetch(PDO::FETCH_ASSOC);
    if (!$application || $application['status_pengajuan'] !== 'MENUNGGU') {
        $pdo->rollBack();
        apiRespond(409, ['success' => false, 'message' => 'Pengajuan tidak ditemukan atau sudah diproses.']);
    }

    if ($decision === 'setujui') {
        // Simply approve all cicilan records for this komponen_biaya_id
        // No need to change count or dates - use what student requested
        $update = $pdo->prepare(
            "UPDATE cicilan
             SET status_pengajuan = 'DISETUJUI', admin_reviewed_at = NOW()
             WHERE komponen_biaya_id = :komponen_biaya_id AND status_pengajuan = 'MENUNGGU'"
        );
        $update->execute([
            'komponen_biaya_id' => $application['komponen_biaya_id']
        ]);
        
        // Ensure komponen_biaya status is CICILAN
        $updateStatus = $pdo->prepare(
            "UPDATE komponen_biaya
             SET status_pembayaran = 'CICILAN'
             WHERE id = :id"
        );
        $result = $updateStatus->execute([
            'id' => $application['komponen_biaya_id']
        ]);
        
        if (!$result) {
            $errorInfo = $updateStatus->errorInfo();
            error_log('Failed to update komponen_biaya status to CICILAN for ID: ' . $application['komponen_biaya_id'] . ' Error: ' . print_r($errorInfo, true));
            $pdo->rollBack();
            apiRespond(500, ['success' => false, 'message' => 'Gagal mengupdate status tagihan ke CICILAN.']);
        }
    } else {
        $reason = trim((string)($payload['alasan_penolakan'] ?? ''));
        if (strlen($reason) < 5 || strlen($reason) > 500) {
            $pdo->rollBack();
            apiRespond(422, ['success' => false, 'message' => 'Alasan penolakan wajib diisi (5–500 karakter).']);
        }
        
        // Update all cicilan records to DITOLAK
        $update = $pdo->prepare(
            "UPDATE cicilan
             SET status_pengajuan = 'DITOLAK', alasan_penolakan = :alasan, admin_reviewed_at = NOW()
             WHERE komponen_biaya_id = :komponen_biaya_id AND status_pengajuan = 'MENUNGGU'"
        );
        $update->execute([
            'alasan' => $reason,
            'komponen_biaya_id' => $application['komponen_biaya_id']
        ]);
        
        // Revert komponen_biaya status to BELUM_BAYAR
        $revertStatus = $pdo->prepare(
            "UPDATE komponen_biaya
             SET status_pembayaran = 'BELUM_BAYAR'
             WHERE id = :komponen_biaya_id AND status_pembayaran = 'CICILAN'"
        );
        $revertStatus->execute(['komponen_biaya_id' => $application['komponen_biaya_id']]);
    }

    $pdo->commit();
    apiRespond(200, [
        'success' => true,
        'message' => $decision === 'setujui'
            ? 'Pengajuan disetujui dan jadwal cicilan dibuat.'
            : 'Pengajuan ditolak.',
    ]);

    if ($method === 'DELETE') {
        $payload = apiReadJson();
        $applicationId = filter_var($payload['pengajuan_id'] ?? null, FILTER_VALIDATE_INT);
        if (!$applicationId || $applicationId < 1) {
            apiRespond(422, ['success' => false, 'message' => 'ID pengajuan tidak valid.']);
        }

        $pdo->beginTransaction();
        
        // Get komponen_biaya_id for this application
        $appStmt = $pdo->prepare(
            "SELECT komponen_biaya_id, status_pengajuan FROM cicilan WHERE id = :id"
        );
        $appStmt->execute(['id' => $applicationId]);
        $app = $appStmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$app) {
            $pdo->rollBack();
            apiRespond(404, ['success' => false, 'message' => 'Pengajuan tidak ditemukan.']);
        }
        
        if ($app['status_pengajuan'] === 'DISETUJUI') {
            $pdo->rollBack();
            apiRespond(409, ['success' => false, 'message' => 'Pengajuan yang sudah disetujui tidak dapat dihapus.']);
        }
        
        // Delete all cicilan records for this komponen_biaya_id
        $deleteCicilan = $pdo->prepare(
            "DELETE FROM cicilan WHERE komponen_biaya_id = :komponen_biaya_id"
        );
        $deleteCicilan->execute(['komponen_biaya_id' => $app['komponen_biaya_id']]);
        
        // Revert komponen_biaya status to BELUM_BAYAR
        $revertStatus = $pdo->prepare(
            "UPDATE komponen_biaya
             SET status_pembayaran = 'BELUM_BAYAR'
             WHERE id = :komponen_biaya_id AND status_pembayaran = 'CICILAN'"
        );
        $revertStatus->execute(['komponen_biaya_id' => $app['komponen_biaya_id']]);
        
        $pdo->commit();
        apiRespond(200, ['success' => true, 'message' => 'Pengajuan cicilan berhasil dihapus.']);
    }

    if ($method === 'PUT') {
        $payload = apiReadJson();
        $applicationId = filter_var($payload['pengajuan_id'] ?? null, FILTER_VALIDATE_INT);
        if (!$applicationId || $applicationId < 1) {
            apiRespond(422, ['success' => false, 'message' => 'ID pengajuan tidak valid.']);
        }

        $newCount = filter_var($payload['jumlah_cicilan'] ?? null, FILTER_VALIDATE_INT);
        $newFirstDueDate = trim((string)($payload['tanggal_cicilan_pertama'] ?? ''));
        $newStatus = trim((string)($payload['status_pengajuan'] ?? ''));

        if (!$newCount || $newCount < 2 || $newCount > 12) {
            apiRespond(422, ['success' => false, 'message' => 'Jumlah cicilan harus 2–12.']);
        }

        if ($newStatus && !in_array($newStatus, ['MENUNGGU', 'DISETUJUI', 'DITOLAK'], true)) {
            apiRespond(422, ['success' => false, 'message' => 'Status pengajuan tidak valid.']);
        }

        $pdo->beginTransaction();
        
        // Get current application data
        $appStmt = $pdo->prepare(
            "SELECT c.komponen_biaya_id, c.status_pengajuan, kb.sisa_biaya
             FROM cicilan c
             JOIN komponen_biaya kb ON kb.id = c.komponen_biaya_id
             WHERE c.id = :id"
        );
        $appStmt->execute(['id' => $applicationId]);
        $app = $appStmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$app) {
            $pdo->rollBack();
            apiRespond(404, ['success' => false, 'message' => 'Pengajuan tidak ditemukan.']);
        }

        // Update status if provided
        if ($newStatus) {
            $updateStatus = $pdo->prepare(
                "UPDATE cicilan
                 SET status_pengajuan = :status_pengajuan
                 WHERE komponen_biaya_id = :komponen_biaya_id"
            );
            $updateStatus->execute([
                'status_pengajuan' => $newStatus,
                'komponen_biaya_id' => $app['komponen_biaya_id']
            ]);
            
            // Update komponen_biaya status based on new cicilan status
            if ($newStatus === 'DISETUJUI') {
                $updateKomponen = $pdo->prepare(
                    "UPDATE komponen_biaya
                     SET status_pembayaran = 'CICILAN'
                     WHERE id = :komponen_biaya_id"
                );
                $updateKomponen->execute(['komponen_biaya_id' => $app['komponen_biaya_id']]);
            } elseif ($newStatus === 'MENUNGGU' || $newStatus === 'DITOLAK') {
                $updateKomponen = $pdo->prepare(
                    "UPDATE komponen_biaya
                     SET status_pembayaran = 'BELUM_BAYAR'
                     WHERE id = :komponen_biaya_id AND status_pembayaran = 'CICILAN'"
                );
                $updateKomponen->execute(['komponen_biaya_id' => $app['komponen_biaya_id']]);
            }
        }

        // Update installment count and due dates if provided
        if ($newFirstDueDate) {
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $newFirstDueDate)) {
                $pdo->rollBack();
                apiRespond(422, ['success' => false, 'message' => 'Format tanggal jatuh tempo tidak valid.']);
            }

            $date = DateTimeImmutable::createFromFormat('!Y-m-d', $newFirstDueDate);
            $dateErrors = DateTimeImmutable::getLastErrors();
            if (!$date || ($dateErrors !== false && ($dateErrors['warning_count'] || $dateErrors['error_count']))) {
                $pdo->rollBack();
                apiRespond(422, ['success' => false, 'message' => 'Format tanggal jatuh tempo tidak valid.']);
            }

            $remainingCents = (int)round((float)$app['sisa_biaya'] * 100);
            $baseCents = intdiv($remainingCents, $newCount);
            $extraCents = $remainingCents % $newCount;
            $firstDay = (int)$date->format('j');
            
            // Get all current cicilan records
            $cicilanStmt = $pdo->prepare(
                "SELECT id, nomor_cicilan FROM cicilan
                 WHERE komponen_biaya_id = :komponen_biaya_id
                 ORDER BY nomor_cicilan ASC"
            );
            $cicilanStmt->execute(['komponen_biaya_id' => $app['komponen_biaya_id']]);
            $cicilanRecords = $cicilanStmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Delete all existing cicilan records
            $deleteCicilan = $pdo->prepare(
                "DELETE FROM cicilan WHERE komponen_biaya_id = :komponen_biaya_id"
            );
            $deleteCicilan->execute(['komponen_biaya_id' => $app['komponen_biaya_id']]);
            
            // Insert new cicilan records
            $insertCicilan = $pdo->prepare(
                "INSERT INTO cicilan
                    (komponen_biaya_id, mahasiswa_id, status_pengajuan, nomor_cicilan, nominal, jatuh_tempo, status_pembayaran)
                 VALUES (:komponen_biaya_id, :mahasiswa_id, :status_pengajuan, :nomor_cicilan, :nominal, :jatuh_tempo, :status_pembayaran)"
            );
            
            // Get mahasiswa_id from any deleted record or from the app data
            $mahasiswaIdStmt = $pdo->prepare(
                "SELECT mahasiswa_id FROM komponen_biaya WHERE id = :komponen_biaya_id"
            );
            $mahasiswaIdStmt->execute(['komponen_biaya_id' => $app['komponen_biaya_id']]);
            $mahasiswaData = $mahasiswaIdStmt->fetch(PDO::FETCH_ASSOC);
            $mahasiswaId = $mahasiswaData['mahasiswa_id'];
            
            $currentStatus = $newStatus ?: $app['status_pengajuan'];
            
            for ($number = 1; $number <= $newCount; $number++) {
                $month = $date->modify('first day of this month')->modify('+' . ($number - 1) . ' months');
                $day = min($firstDay, (int)$month->format('t'));
                $dueDate = $month->setDate((int)$month->format('Y'), (int)$month->format('n'), $day);
                $amountCents = $baseCents + ($number <= $extraCents ? 1 : 0);
                
                $insertCicilan->execute([
                    'komponen_biaya_id' => $app['komponen_biaya_id'],
                    'mahasiswa_id' => $mahasiswaId,
                    'status_pengajuan' => $currentStatus,
                    'nomor_cicilan' => $number,
                    'nominal' => number_format($amountCents / 100, 2, '.', ''),
                    'jatuh_tempo' => $dueDate->format('Y-m-d'),
                    'status_pembayaran' => 'BELUM_DIBAYAR'
                ]);
            }
        }
        
        $pdo->commit();
        apiRespond(200, ['success' => true, 'message' => 'Pengajuan cicilan berhasil diperbarui.']);
    }

} catch (PDOException $e) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Admin installment application operation failed: ' . $e->getMessage());
    if (isset($e->errorInfo[0]) && $e->errorInfo[0] === '42S02') {
        apiRespond(503, ['success' => false, 'message' => 'Tabel pengajuan cicilan belum tersedia. Jalankan database-sql/migrations/005_create_installment_applications.sql terlebih dahulu.']);
    }
    if (isset($e->errorInfo[0]) && $e->errorInfo[0] === '42S22') {
        apiRespond(503, ['success' => false, 'message' => 'Kolom tidak ditemukan: ' . ($e->errorInfo[2] ?? 'unknown')]);
    }
    apiRespond(500, ['success' => false, 'message' => 'Pengajuan cicilan gagal diproses: ' . $e->getMessage()]);
}
