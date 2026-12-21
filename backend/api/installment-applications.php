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
        // Get semester filter parameter
        $semesterFilter = isset($_GET['semester']) ? (int)$_GET['semester'] : null;
        
        // Build query with optional semester filter
        $whereClause = "c.mahasiswa_id = :mahasiswa_id";
        $params = ['mahasiswa_id' => $student['id']];
        
        if ($semesterFilter !== null) {
            $whereClause .= " AND kb.semester = :semester";
            $params['semester'] = $semesterFilter;
        }
        
        // Ambil cicilan dari tabel cicilan baru
        $stmt = $pdo->prepare(
            "SELECT c.id, c.komponen_biaya_id, c.status_pengajuan, c.nomor_cicilan,
                    c.nominal, c.jatuh_tempo, c.status_pembayaran, c.alasan,
                    c.alasan_penolakan, c.created_at, c.admin_reviewed_at,
                    kb.semester, kb.tahun_ajaran, kb.nama_komponen, kb.sisa_biaya
             FROM cicilan c
             JOIN komponen_biaya kb ON kb.id = c.komponen_biaya_id
             WHERE $whereClause
             ORDER BY c.created_at DESC"
        );
        $stmt->execute($params);
        $applications = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $eligibleStmt = $pdo->prepare(
            "SELECT kb.id, kb.semester, kb.tahun_ajaran, kb.nama_komponen, kb.sisa_biaya
             FROM komponen_biaya kb
             WHERE kb.mahasiswa_id = :mahasiswa_id
               AND kb.sisa_biaya > 0
               AND kb.status_pembayaran = 'BELUM_BAYAR'
               AND NOT EXISTS (
                   SELECT 1 FROM cicilan c
                   WHERE c.komponen_biaya_id = kb.id
                     AND c.status_pengajuan IN ('MENUNGGU', 'DISETUJUI')
               )
             ORDER BY kb.jatuh_tempo IS NULL, kb.jatuh_tempo, kb.semester"
        );
        $eligibleStmt->execute(['mahasiswa_id' => $student['id']]);
        $eligibleBills = array_map(static function (array $bill): array {
            return [
                'id' => (int)$bill['id'],
                'semester' => (int)$bill['semester'],
                'nama_komponen' => $bill['nama_komponen'],
                'nama_tagihan' => $bill['nama_komponen'] . ' (Semester ' . $bill['semester'] . ' - ' . $bill['tahun_ajaran'] . ')',
                'sisa_tagihan' => (float)$bill['sisa_biaya'],
            ];
        }, $eligibleStmt->fetchAll(PDO::FETCH_ASSOC));

        // Static semesters 1-8 for filter dropdown
        $availableSemesters = [1, 2, 3, 4, 5, 6, 7, 8];

        foreach ($applications as &$application) {
            $application['id'] = (int)$application['id'];
            $application['komponen_biaya_id'] = (int)$application['komponen_biaya_id'];
            $application['nama_tagihan'] = $application['nama_komponen'] . ' (Semester ' . $application['semester'] . ' - ' . $application['tahun_ajaran'] . ')';
            $application['sisa_tagihan'] = (float)$application['sisa_biaya'];
            $application['jumlah_cicilan_diminta'] = (int)$application['nomor_cicilan'];
            $application['jumlah_cicilan_disetujui'] = $application['status_pengajuan'] === 'DISETUJUI' ? (int)$application['nomor_cicilan'] : null;
            $application['status'] = $application['status_pengajuan'];
            $application['jadwal'] = []; // Empty array for new structure
            unset($application['semester'], $application['tahun_ajaran'], $application['nama_komponen'], $application['sisa_biaya'], $application['status_pengajuan']);
        }
        unset($application);

        apiRespond(200, [
            'success' => true,
            'data' => $applications,
            'eligible_bills' => $eligibleBills,
            'available_semesters' => $availableSemesters,
        ]);
    }

    $payload = apiReadJson();
    $komponenBillId = filter_var($payload['tagihan_id'] ?? null, FILTER_VALIDATE_INT);
    $requestedCount = filter_var($payload['jumlah_cicilan'] ?? null, FILTER_VALIDATE_INT);
    $reason = trim((string)($payload['alasan'] ?? ''));
    $firstDueDate = trim((string)($payload['tanggal_cicilan_pertama'] ?? ''));
    
    if (!$komponenBillId || $komponenBillId < 1 || !$requestedCount || $requestedCount < 2 || $requestedCount > 12 || empty($firstDueDate)) {
        apiRespond(422, [
            'success' => false,
            'message' => 'Pilih tagihan, jumlah cicilan 2–12, dan tanggal jatuh tempo pertama.',
        ]);
    }
    
    // Validate date format
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $firstDueDate)) {
        apiRespond(422, [
            'success' => false,
            'message' => 'Format tanggal jatuh tempo tidak valid.',
        ]);
    }

    $pdo->beginTransaction();
    $billStmt = $pdo->prepare(
        'SELECT id, sisa_biaya FROM komponen_biaya
         WHERE id = :komponen_biaya_id AND mahasiswa_id = :mahasiswa_id
         FOR UPDATE'
    );
    $billStmt->execute(['komponen_biaya_id' => $komponenBillId, 'mahasiswa_id' => $student['id']]);
    $bill = $billStmt->fetch(PDO::FETCH_ASSOC);
    if (!$bill || (float)$bill['sisa_biaya'] <= 0) {
        $pdo->rollBack();
        apiRespond(404, ['success' => false, 'message' => 'Tagihan tidak ditemukan atau sudah lunas.']);
    }

    $activeStmt = $pdo->prepare(
        "SELECT id FROM cicilan
         WHERE komponen_biaya_id = :komponen_biaya_id AND status_pengajuan IN ('MENUNGGU', 'DISETUJUI')
         LIMIT 1"
    );
    $activeStmt->execute(['komponen_biaya_id' => $komponenBillId]);
    if ($activeStmt->fetchColumn()) {
        $pdo->rollBack();
        apiRespond(409, ['success' => false, 'message' => 'Tagihan ini sudah memiliki pengajuan cicilan yang aktif.']);
    }

    // Calculate installment amount
    $installmentAmount = (float)$bill['sisa_biaya'] / $requestedCount;

    // Insert cicilan records for each installment
    for ($i = 1; $i <= $requestedCount; $i++) {
        $dueDate = date('Y-m-d', strtotime($firstDueDate . ' +' . ($i - 1) . ' months'));
        $insert = $pdo->prepare(
            "INSERT INTO cicilan
                (komponen_biaya_id, mahasiswa_id, status_pengajuan, nomor_cicilan, nominal, jatuh_tempo, status_pembayaran)
             VALUES (:komponen_biaya_id, :mahasiswa_id, :status_pengajuan, :nomor_cicilan, :nominal, :jatuh_tempo, :status_pembayaran)"
        );
        $insert->execute([
            'komponen_biaya_id' => $komponenBillId,
            'mahasiswa_id' => $student['id'],
            'status_pengajuan' => 'MENUNGGU',
            'nomor_cicilan' => $i,
            'nominal' => $installmentAmount,
            'jatuh_tempo' => $dueDate,
            'status_pembayaran' => 'BELUM_DIBAYAR',
        ]);
    }
    
    // Update komponen_biaya status to CICILAN
    $updateStatus = $pdo->prepare(
        "UPDATE komponen_biaya
         SET status_pembayaran = 'CICILAN'
         WHERE id = :komponen_biaya_id AND mahasiswa_id = :mahasiswa_id"
    );
    $updateStatus->execute([
        'komponen_biaya_id' => $komponenBillId,
        'mahasiswa_id' => $student['id']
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
