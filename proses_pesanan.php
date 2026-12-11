<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/cart.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('index.php');
}

verify_csrf();

$items  = cart_items();
$kantin = cart_kantin();

if (!$items || !$kantin) {
    flash('error', 'Keranjang kosong. Silakan pilih menu terlebih dahulu.');
    redirect('index.php#pilih-kantin');
}

$nama    = trim((string) ($_POST['nama'] ?? ''));
$tipe    = (string) ($_POST['tipe'] ?? 'dinein');
$noMeja  = trim((string) ($_POST['no_meja'] ?? ''));
$catatan = trim((string) ($_POST['catatan'] ?? ''));

$error = [];

if (mb_strlen($nama) < 2 || mb_strlen($nama) > 100) {
    $error[] = 'Nama pemesan harus 2 - 100 karakter.';
}

if (!in_array($tipe, ['dinein', 'takeaway'], true)) {
    $error[] = 'Tipe pesanan tidak valid.';
}

if (mb_strlen($noMeja) > 20) {
    $error[] = 'Nomor meja maksimal 20 karakter.';
}

if (mb_strlen($catatan) > 500) {
    $error[] = 'Catatan maksimal 500 karakter.';
}

if ($error) {
    flash('error', implode(' ', $error));
    redirect('konfirmasi.php');
}

$kantinId = (int) $kantin['id'];
$pdo      = db();

try {
    $pdo->beginTransaction();

    // Kunci kantin agar nomor antrean tidak bentrok saat ada pesanan bersamaan
    $stmt = $pdo->prepare('SELECT id, nama FROM kantin WHERE id = ? FOR UPDATE');
    $stmt->execute([$kantinId]);
    $kantinDb = $stmt->fetch();

    if (!$kantinDb) {
        throw new RuntimeException('Kantin tidak ditemukan.');
    }

    $varianIds = array_values(array_map(static fn ($item) => (int) $item['varian_id'], $items));
    $placeholders = implode(',', array_fill(0, count($varianIds), '?'));

    $stmt = $pdo->prepare(
        "SELECT v.id AS varian_id, v.nama AS nama_varian, v.harga, v.stok,
                v.is_active AS varian_active,
                m.id AS menu_id, m.nama AS nama_menu, m.kantin_id,
                m.is_active AS menu_active
           FROM menu_varian v
           JOIN menu m ON m.id = v.menu_id
          WHERE v.id IN ($placeholders)
          FOR UPDATE"
    );
    $stmt->execute($varianIds);
    $rows = $stmt->fetchAll();

    $varianDb = [];
    foreach ($rows as $row) {
        $varianDb[(int) $row['varian_id']] = $row;
    }

    $total = 0;
    $detail = [];

    foreach ($items as $varianId => $item) {
        $varianId = (int) $varianId;
        $qty      = (int) $item['qty'];

        if (!isset($varianDb[$varianId])) {
            throw new RuntimeException('Salah satu menu sudah tidak tersedia.');
        }

        $row = $varianDb[$varianId];

        if ((int) $row['menu_active'] !== 1 || (int) $row['varian_active'] !== 1) {
            throw new RuntimeException($row['nama_menu'] . ' sedang tidak tersedia.');
        }

        if ((int) $row['kantin_id'] !== $kantinId) {
            throw new RuntimeException('Pesanan tidak boleh berasal dari kantin berbeda.');
        }

        if ($qty < 1) {
            throw new RuntimeException('Jumlah pesanan tidak valid.');
        }

        if ((int) $row['stok'] < $qty) {
            throw new RuntimeException(
                'Stok ' . $row['nama_menu'] . ' (' . $row['nama_varian'] . ') tersisa ' . (int) $row['stok'] . '.'
            );
        }

        $harga    = (int) $row['harga'];
        $subtotal = $harga * $qty;
        $total   += $subtotal;

        $detail[] = [
            'menu_id'     => (int) $row['menu_id'],
            'varian_id'   => $varianId,
            'nama_menu'   => $row['nama_menu'],
            'nama_varian' => $row['nama_varian'],
            'harga'       => $harga,
            'qty'         => $qty,
            'subtotal'    => $subtotal,
        ];
    }

    if (!$detail) {
        throw new RuntimeException('Tidak ada item yang bisa dipesan.');
    }

    $tanggal = date('Y-m-d');

    $stmt = $pdo->prepare(
        'SELECT COALESCE(MAX(nomor_antrean), 0) + 1
           FROM pesanan
          WHERE kantin_id = ? AND tanggal = ?'
    );
    $stmt->execute([$kantinId, $tanggal]);
    $nomorAntrean = (int) $stmt->fetchColumn();

    $kode = buat_kode_pesanan($kantinId, $tanggal, $nomorAntrean);

    $stmt = $pdo->prepare(
        'INSERT INTO pesanan
            (kode, nomor_antrean, kantin_id, nama_pemesan, tipe, no_meja, catatan, total, status, status_bayar, tanggal)
         VALUES
            (?, ?, ?, ?, ?, ?, ?, ?, "menunggu", "belum", ?)'
    );
    $stmt->execute([
        $kode,
        $nomorAntrean,
        $kantinId,
        $nama,
        $tipe,
        $noMeja !== '' ? $noMeja : null,
        $catatan !== '' ? $catatan : null,
        $total,
        $tanggal,
    ]);

    $pesananId = (int) $pdo->lastInsertId();

    $stmtItem = $pdo->prepare(
        'INSERT INTO pesanan_item
            (pesanan_id, menu_id, varian_id, nama_menu, nama_varian, harga, qty, subtotal)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
    );

    $stmtStok = $pdo->prepare(
        'UPDATE menu_varian SET stok = stok - ? WHERE id = ? AND stok >= ?'
    );

    foreach ($detail as $d) {
        $stmtItem->execute([
            $pesananId,
            $d['menu_id'],
            $d['varian_id'],
            $d['nama_menu'],
            $d['nama_varian'],
            $d['harga'],
            $d['qty'],
            $d['subtotal'],
        ]);

        $stmtStok->execute([$d['qty'], $d['varian_id'], $d['qty']]);

        if ($stmtStok->rowCount() < 1) {
            throw new RuntimeException('Stok ' . $d['nama_menu'] . ' berubah. Silakan coba lagi.');
        }
    }

    $pdo->commit();

    cart_clear();
    $_SESSION['last_order_code'] = $kode;
    $_SESSION['last_order_name'] = $nama;

    $riwayat = $_SESSION['my_orders'] ?? [];
    $riwayat[] = ['kode' => $kode, 'nama' => $nama, 'kantin' => $kantinDb['nama']];
    $_SESSION['my_orders'] = array_slice($riwayat, -5);

    redirect('sukses.php?kode=' . urlencode($kode));
} catch (Throwable $ex) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    $pesan = APP_DEBUG ? $ex->getMessage() : 'Pesanan gagal diproses. Silakan coba lagi.';
    flash('error', $pesan);
    redirect('konfirmasi.php');
}
