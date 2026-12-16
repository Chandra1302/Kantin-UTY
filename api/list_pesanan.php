<?php
// api/list_pesanan.php - ambil daftar pesanan terbaru
require __DIR__ . '/db.php';

$limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;
if ($limit < 1) $limit = 10;
if ($limit > 50) $limit = 50;

$pesanan = [];
$sql = "SELECT id, nama_pemesan, total, tanggal FROM pesanan ORDER BY id DESC LIMIT $limit";
$res = mysqli_query($conn, $sql);
if ($res) {
    while ($row = mysqli_fetch_assoc($res)) {
        $row['id'] = (int)$row['id'];
        $row['total'] = (int)$row['total'];
        $row['items'] = [];
        $pesanan[$row['id']] = $row;
    }
    mysqli_free_result($res);
}

if (count($pesanan) > 0) {
    $ids = implode(',', array_map('intval', array_keys($pesanan)));
    $res2 = mysqli_query($conn, "SELECT id, pesanan_id, nama_menu, harga, qty, subtotal FROM pesanan_item WHERE pesanan_id IN ($ids) ORDER BY id ASC");
    if ($res2) {
        while ($it = mysqli_fetch_assoc($res2)) {
            $pid = (int)$it['pesanan_id'];
            if (isset($pesanan[$pid])) {
                $pesanan[$pid]['items'][] = [
                    'nama_menu' => $it['nama_menu'],
                    'harga' => (int)$it['harga'],
                    'qty' => (int)$it['qty'],
                    'subtotal' => (int)$it['subtotal']
                ];
            }
        }
        mysqli_free_result($res2);
    }
}

json_out(['ok' => true, 'pesanan' => array_values($pesanan)]);
