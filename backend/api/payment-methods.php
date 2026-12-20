
<?php
require __DIR__ . '/_bootstrap.php';

apiRequireMethod('GET');
$student = apiRequireStudent();

// Daftar metode pembayaran dari kedua branch
$supportedBanks = [
    'BCA',
    'BNI',
    'MANDIRI',
    'BRI',
    'CIMB',
    'DANAMON',
    'PERMATA',
    'EWALLET'
];

try {
    $pdo = apiDatabase();

    // Ambil seluruh rekening mahasiswa
    $stmt = $pdo->prepare(
        'SELECT id, bank, nomor_rekening
         FROM rekening_mahasiswa
         WHERE mahasiswa_id = :mahasiswa_id'
    );

    $stmt->execute([
        'mahasiswa_id' => $student['id']
    ]);

    // Buat lookup rekening berdasarkan nama bank
    $accounts = [];

    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $account) {
        $accounts[$account['bank']] = $account;
    }

    // Susun daftar metode pembayaran
    $methods = [];

    foreach ($supportedBanks as $bank) {
        $account = $accounts[$bank] ?? null;

        $methods[] = [
            'bank' => $bank,
            'is_registered' => $account !== null,
            'account_number' => $account['nomor_rekening'] ?? null,
            'account_id' => $account === null
                ? null
                : (int) $account['id'],
        ];
    }

    apiRespond(200, [
        'success' => true,
        'data' => $methods
    ]);

} catch (PDOException $e) {
    error_log(
        'Student payment methods query failed: ' . $e->getMessage()
    );

    if (
        isset($e->errorInfo[0]) &&
        $e->errorInfo[0] === '42S02'
    ) {
        apiRespond(503, [
            'success' => false,
            'message' => 'Tabel rekening belum tersedia. Terapkan migrasi rekening_mahasiswa terlebih dahulu.',
        ]);
    }

    apiRespond(500, [
        'success' => false,
        'message' => 'Status metode pembayaran gagal diambil.'
    ]);
}
