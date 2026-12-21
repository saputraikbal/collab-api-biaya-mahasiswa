<?php
require dirname(__DIR__) . '/_bootstrap.php';

$method = $_SERVER['REQUEST_METHOD'] ?? '';
if ($method !== 'POST') {
    header('Allow: POST');
    apiRespond(405, ['success' => false, 'message' => 'Method tidak diizinkan.']);
}

$admin = apiRequireAdmin();
apiRequireCsrf();

try {
    $pdo = apiDatabase();
    
    // Handle file upload for dokumen
    $dokumenPath = null;
    if (isset($_FILES['dokumen']) && $_FILES['dokumen']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['dokumen'];
        $allowedTypes = ['application/pdf', 'image/jpeg', 'image/png', 'image/jpg'];
        $maxSize = 5 * 1024 * 1024; // 5MB
        
        if (!in_array($file['type'], $allowedTypes)) {
            apiRespond(422, ['success' => false, 'message' => 'Tipe file tidak diizinkan. Hanya PDF, JPG, JPEG, PNG.']);
        }
        
        if ($file['size'] > $maxSize) {
            apiRespond(422, ['success' => false, 'message' => 'Ukuran file maksimal 5MB.']);
        }
        
        // Create uploads directory if not exists
        $uploadDir = dirname(__DIR__, 2) . '/uploads/dokumen';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }
        
        // Generate unique filename
        $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
        $filename = uniqid('dokumen_') . '_' . time() . '.' . $extension;
        $dokumenPath = 'uploads/dokumen/' . $filename;
        
        if (!move_uploaded_file($file['tmp_name'], dirname(__DIR__, 2) . '/' . $dokumenPath)) {
            apiRespond(500, ['success' => false, 'message' => 'Gagal mengupload dokumen.']);
        }
    }
    
    // Get form data
    $prodi = trim((string)($_POST['prodi'] ?? ''));
    $kelas = trim((string)($_POST['kelas'] ?? ''));
    $semester = filter_var($_POST['semester'] ?? null, FILTER_VALIDATE_INT);
    $tahunAjaran = trim((string)($_POST['tahun_ajaran'] ?? ''));
    $kodeKomponen = trim((string)($_POST['kode_komponen'] ?? ''));
    $namaKomponen = trim((string)($_POST['nama_komponen'] ?? ''));
    $nominal = filter_var($_POST['nominal'] ?? null, FILTER_VALIDATE_FLOAT);
    $jatuhTempo = trim((string)($_POST['jatuh_tempo'] ?? ''));
    
    // Validation
    if (!$prodi) {
        apiRespond(422, ['success' => false, 'message' => 'Program studi wajib diisi.']);
    }
    
    if (!$semester || $semester < 1 || $semester > 8) {
        apiRespond(422, ['success' => false, 'message' => 'Semester harus 1-8.']);
    }
    
    if (!$tahunAjaran || !preg_match('/^\d{4}\/\d{4}$/', $tahunAjaran)) {
        apiRespond(422, ['success' => false, 'message' => 'Format tahun ajaran tidak valid (contoh: 2024/2025).']);
    }
    
    if (!$kodeKomponen) {
        apiRespond(422, ['success' => false, 'message' => 'Kode komponen wajib diisi.']);
    }
    
    if (!$namaKomponen) {
        apiRespond(422, ['success' => false, 'message' => 'Nama komponen wajib diisi.']);
    }
    
    if (!$nominal || $nominal <= 0) {
        apiRespond(422, ['success' => false, 'message' => 'Nominal harus lebih dari 0.']);
    }
    
    if ($jatuhTempo && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $jatuhTempo)) {
        apiRespond(422, ['success' => false, 'message' => 'Format tanggal jatuh tempo tidak valid (YYYY-MM-DD).']);
    }
    
    $pdo->beginTransaction();
    
    // Build query to find students
    $whereClause = "program_studi = :prodi AND status_aktif = 'aktif'";
    $params = ['prodi' => $prodi];
    
    if ($kelas) {
        $whereClause .= " AND kelas = :kelas";
        $params['kelas'] = $kelas;
    }
    
    // Get matching students
    $stmt = $pdo->prepare(
        "SELECT id, npm, nama FROM mahasiswa WHERE $whereClause"
    );
    $stmt->execute($params);
    $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($students)) {
        $pdo->rollBack();
        apiRespond(404, ['success' => false, 'message' => 'Tidak ada mahasiswa yang cocok dengan kriteria tersebut.']);
    }
    
    // Insert komponen_biaya for each student
    $insertStmt = $pdo->prepare(
        "INSERT INTO komponen_biaya
            (mahasiswa_id, semester, tahun_ajaran, kode_komponen, nama_komponen, nominal, sudah_dibayar, status_pembayaran, jatuh_tempo, dokumen)
         VALUES
            (:mahasiswa_id, :semester, :tahun_ajaran, :kode_komponen, :nama_komponen, :nominal, 0, 'BELUM_BAYAR', :jatuh_tempo, :dokumen)"
    );
    
    $createdCount = 0;
    $errors = [];
    
    foreach ($students as $student) {
        try {
            $insertStmt->execute([
                'mahasiswa_id' => $student['id'],
                'semester' => $semester,
                'tahun_ajaran' => $tahunAjaran,
                'kode_komponen' => $kodeKomponen,
                'nama_komponen' => $namaKomponen,
                'nominal' => number_format($nominal, 2, '.', ''),
                'jatuh_tempo' => $jatuhTempo ?: null,
                'dokumen' => $dokumenPath
            ]);
            $createdCount++;
        } catch (PDOException $e) {
            // Skip duplicate entries (same student, semester, tahun_ajaran, kode_komponen)
            if ($e->errorInfo[1] == 1062) {
                $errors[] = "Mahasiswa {$student['npm']} - {$student['nama']} sudah memiliki tagihan ini.";
            } else {
                throw $e;
            }
        }
    }
    
    $pdo->commit();
    
    $message = "Berhasil membuat $createdCount tagihan.";
    if (!empty($errors)) {
        $message .= " " . count($errors) . " tagihan dilewati karena sudah ada: " . implode('; ', array_slice($errors, 0, 3));
    }
    
    apiRespond(200, [
        'success' => true,
        'message' => $message,
        'data' => [
            'created_count' => $createdCount,
            'skipped_count' => count($errors),
            'errors' => $errors
        ]
    ]);
    
} catch (PDOException $e) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Create bill failed: ' . $e->getMessage());
    apiRespond(500, ['success' => false, 'message' => 'Gagal membuat tagihan: ' . $e->getMessage()]);
}
