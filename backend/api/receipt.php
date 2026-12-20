<?php
require __DIR__ . '/_bootstrap.php';

apiRequireMethod('GET');
$student = apiRequireStudent();
$transactionId = trim((string)($_GET['transaksi_id'] ?? ''));
if ($transactionId === '') {
    apiRespond(422, ['success' => false, 'message' => 'ID transaksi wajib diisi.']);
}

try {
    $pdo = apiDatabase();
    $stmt = $pdo->prepare(
        'SELECT t.transaksi_id, t.jumlah, t.metode_pembayaran, t.status, t.mode, t.cicilan_ke, t.tanggal_waktu,
                b.semester, b.tahun_ajaran, m.nama, m.npm
         FROM transaksi t
         JOIN biaya_mahasiswa b ON b.id = t.tagihan_id
         JOIN mahasiswa m ON m.id = t.mahasiswa_id
         WHERE t.transaksi_id = :transaksi_id AND t.mahasiswa_id = :mahasiswa_id
         LIMIT 1'
    );
    $stmt->execute(['transaksi_id' => $transactionId, 'mahasiswa_id' => $student['id']]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$row) {
        apiRespond(404, ['success' => false, 'message' => 'Transaksi tidak ditemukan.']);
    }
    if ($row['status'] !== 'sukses') {
        apiRespond(409, ['success' => false, 'message' => 'Receipt hanya tersedia untuk transaksi yang sukses.']);
    }

    $escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $amount = number_format((float)$row['jumlah'], 0, ',', '.');
    $billName = apiBillName($row);
    $modeNote = $row['mode'] === 'development_simulation'
        ? '<p><strong>SIMULASI DEVELOPMENT — BUKAN BUKTI PEMBAYARAN NYATA</strong></p>'
        : '<p><strong>MIDTRANS SANDBOX — TRANSAKSI UJI, BUKAN PEMBAYARAN NYATA</strong></p>';
    $installmentNote = $row['cicilan_ke'] === null
        ? ''
        : '<div class="row"><span>Cicilan</span><strong>' . (int)$row['cicilan_ke'] . ' dari 4</strong></div>';

    header('Content-Type: text/html; charset=utf-8');
    header('Content-Disposition: attachment; filename="receipt-' . rawurlencode($row['transaksi_id']) . '.html"');
    echo '<!doctype html><html lang="id"><meta charset="utf-8"><title>Bukti Pembayaran</title>';
    echo '<style>body{font:16px Arial,sans-serif;max-width:640px;margin:40px auto;padding:24px;color:#222}h1{color:#1c4a3c}.row{display:flex;justify-content:space-between;border-bottom:1px solid #ddd;padding:12px 0}.amount{font-size:22px;font-weight:bold}</style>';
    echo '<h1>Bukti Pembayaran</h1>' . $modeNote;
    echo '<div class="row"><span>ID Transaksi</span><strong>' . $escape($row['transaksi_id']) . '</strong></div>';
    echo '<div class="row"><span>Mahasiswa</span><strong>' . $escape($row['nama']) . ' (' . $escape($row['npm']) . ')</strong></div>';
    echo '<div class="row"><span>Tagihan</span><strong>' . $escape($billName) . '</strong></div>';
    echo $installmentNote;
    echo '<div class="row"><span>Metode</span><strong>' . $escape(apiPaymentMethodName($row['metode_pembayaran'])) . '</strong></div>';
    echo '<div class="row"><span>Tanggal</span><strong>' . $escape($row['tanggal_waktu']) . '</strong></div>';
    echo '<div class="row amount"><span>Jumlah</span><strong>Rp ' . $escape($amount) . '</strong></div>';
    echo '<p>Status: Lunas</p></html>';
} catch (PDOException $e) {
    error_log('Payment receipt query failed: ' . $e->getMessage());
    apiRespond(500, ['success' => false, 'message' => 'Receipt gagal dibuat.']);
}
