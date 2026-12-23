<?php
// api/simpan_pesanan.php - simpan pesanan ke database (dipisah per kantin)
require __DIR__ . '/db.php';

$kantinValid = ['Kantin 1', 'Kantin 2', 'Kantin 3', 'Kantin 4', 'Kantin 5', 'Kantin 6'];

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

// Kelompokkan item berdasarkan kantin supaya tiap admin kantin menerima pesanannya sendiri
$grup = [];
$grandTotal = 0;
foreach ($items as $it) {
    $kantin = trim((string)($it['kantin'] ?? ''));
    $namaMenu = trim((string)($it['nama_menu'] ?? ''));
    $harga = (int)($it['harga'] ?? 0);
    $qty = (int)($it['qty'] ?? 0);
    if (!in_array($kantin, $kantinValid, true) || $namaMenu === '' || $harga < 0 || $qty < 1) continue;
    if ($qty > 99) $qty = 99;
    $subtotal = $harga * $qty;
    $grandTotal += $subtotal;
    if (!isset($grup[$kantin])) $grup[$kantin] = ['items' => [], 'total' => 0];
    $grup[$kantin]['items'][] = ['nama_menu' => $namaMenu, 'harga' => $harga, 'qty' => $qty, 'subtotal' => $subtotal];
    $grup[$kantin]['total'] += $subtotal;
}

if (count($grup) === 0) {
    json_out(['ok' => false, 'error' => 'Item pesanan tidak valid.'], 400);
}

mysqli_begin_transaction($conn);
try {
    $hasil = [];
    $stmt = mysqli_prepare($conn, 'INSERT INTO pesanan (nama_pemesan, kantin, total, status, tanggal) VALUES (?, ?, ?, \'menunggu\', NOW())');
    $stmt2 = mysqli_prepare($conn, 'INSERT INTO pesanan_item (pesanan_id, nama_menu, harga, qty, subtotal) VALUES (?, ?, ?, ?, ?)');

    foreach ($grup as $kantin => $g) {
        mysqli_stmt_bind_param($stmt, 'ssi', $nama, $kantin, $g['total']);
        if (!mysqli_stmt_execute($stmt)) { throw new Exception('Gagal simpan pesanan.'); }
        $pesananId = mysqli_insert_id($conn);

        foreach ($g['items'] as $it) {
            mysqli_stmt_bind_param($stmt2, 'isiii', $pesananId, $it['nama_menu'], $it['harga'], $it['qty'], $it['subtotal']);
            if (!mysqli_stmt_execute($stmt2)) { throw new Exception('Gagal simpan item pesanan.'); }
        }
        $hasil[] = ['id' => $pesananId, 'kantin' => $kantin, 'total' => $g['total']];
    }

    mysqli_stmt_close($stmt);
    mysqli_stmt_close($stmt2);
    mysqli_commit($conn);
    json_out(['ok' => true, 'ids' => array_column($hasil, 'id'), 'pesanan' => $hasil, 'total' => $grandTotal]);
} catch (Exception $e) {
    mysqli_rollback($conn);
    json_out(['ok' => false, 'error' => $e->getMessage()], 500);
}
