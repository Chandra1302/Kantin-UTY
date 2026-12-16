<?php
// api/simpan_pesanan.php - simpan pesanan ke database
require __DIR__ . '/db.php';

$raw = file_get_contents('php://input');
$data = json_decode($raw, true);
if (!is_array($data)) {
    $data = $_POST;
}

$nama = trim((string)($data['nama_pemesan'] ?? ''));
$items = $data['items'] ?? [];

if ($nama === '' || strlen($nama) < 2) {
    json_out(['ok' => false, 'error' => 'Nama pemesan wajib diisi (min 2 karakter).'], 400);
}
if (!is_array($items) || count($items) === 0) {
    json_out(['ok' => false, 'error' => 'Pesanan masih kosong.'], 400);
}

$bersih = [];
$total = 0;
foreach ($items as $it) {
    $namaMenu = trim((string)($it['nama_menu'] ?? ''));
    $harga = (int)($it['harga'] ?? 0);
    $qty = (int)($it['qty'] ?? 0);
    if ($namaMenu === '' || $harga < 0 || $qty < 1) continue;
    if ($qty > 99) $qty = 99;
    $subtotal = $harga * $qty;
    $total += $subtotal;
    $bersih[] = ['nama_menu' => $namaMenu, 'harga' => $harga, 'qty' => $qty, 'subtotal' => $subtotal];
}

if (count($bersih) === 0) {
    json_out(['ok' => false, 'error' => 'Item pesanan tidak valid.'], 400);
}

mysqli_begin_transaction($conn);
try {
    $stmt = mysqli_prepare($conn, 'INSERT INTO pesanan (nama_pemesan, total, tanggal) VALUES (?, ?, NOW())');
    mysqli_stmt_bind_param($stmt, 'si', $nama, $total);
    if (!mysqli_stmt_execute($stmt)) { throw new Exception('Gagal simpan pesanan.'); }
    $pesananId = mysqli_insert_id($conn);
    mysqli_stmt_close($stmt);

    $stmt2 = mysqli_prepare($conn, 'INSERT INTO pesanan_item (pesanan_id, nama_menu, harga, qty, subtotal) VALUES (?, ?, ?, ?, ?)');
    foreach ($bersih as $it) {
        mysqli_stmt_bind_param($stmt2, 'isiii', $pesananId, $it['nama_menu'], $it['harga'], $it['qty'], $it['subtotal']);
        if (!mysqli_stmt_execute($stmt2)) { throw new Exception('Gagal simpan item pesanan.'); }
    }
    mysqli_stmt_close($stmt2);

    mysqli_commit($conn);
    json_out(['ok' => true, 'id' => $pesananId, 'total' => $total]);
} catch (Exception $e) {
    mysqli_rollback($conn);
    json_out(['ok' => false, 'error' => $e->getMessage()], 500);
}
