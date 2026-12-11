<?php
declare(strict_types=1);

require_once __DIR__ . '/functions.php';

/* =========================================================
 *  Keranjang disimpan di session.
 *  Satu keranjang hanya untuk satu kantin.
 *  Pindah kantin => keranjang otomatis direset.
 * ========================================================= */

function cart_data(): array
{
    return $_SESSION['cart'] ?? ['kantin_id' => null, 'items' => []];
}

function cart_kantin_id(): ?int
{
    $data = cart_data();
    return $data['kantin_id'] !== null ? (int) $data['kantin_id'] : null;
}

function cart_items(): array
{
    return cart_data()['items'] ?? [];
}

function cart_count(): int
{
    $total = 0;
    foreach (cart_items() as $item) {
        $total += (int) $item['qty'];
    }
    return $total;
}

function cart_total(): int
{
    $total = 0;
    foreach (cart_items() as $item) {
        $total += (int) $item['harga'] * (int) $item['qty'];
    }
    return $total;
}

function cart_clear(): void
{
    unset($_SESSION['cart']);
}

/**
 * Pastikan keranjang aktif untuk kantin yang sedang dibuka.
 * Mengembalikan true jika keranjang sebelumnya direset karena pindah kantin.
 */
function cart_ensure_kantin(int $kantinId): bool
{
    $data = cart_data();
    $sebelumnya = $data['kantin_id'] !== null ? (int) $data['kantin_id'] : null;

    if ($sebelumnya !== null && $sebelumnya !== $kantinId) {
        $adaIsi = !empty($data['items']);
        $_SESSION['cart'] = ['kantin_id' => $kantinId, 'items' => []];
        return $adaIsi;
    }

    if (!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = ['kantin_id' => $kantinId, 'items' => []];
    }

    return false;
}

/**
 * Tambah item ke keranjang.
 *
 * @return array{ok:bool,message:string}
 */
function cart_add(int $varianId, int $qty): array
{
    if ($qty < 1) {
        return ['ok' => false, 'message' => 'Jumlah minimal 1.'];
    }

    $stmt = db()->prepare(
        'SELECT v.id AS varian_id, v.nama AS varian, v.harga, v.stok, v.is_active AS varian_active,
                m.id AS menu_id, m.nama AS menu_nama, m.foto, m.kantin_id, m.is_active AS menu_active,
                m.kategori
           FROM menu_varian v
           JOIN menu m   ON m.id = v.menu_id
          WHERE v.id = ?
          LIMIT 1'
    );
    $stmt->execute([$varianId]);
    $row = $stmt->fetch();

    if (!$row) {
        return ['ok' => false, 'message' => 'Menu tidak ditemukan.'];
    }

    if ((int) $row['menu_active'] !== 1 || (int) $row['varian_active'] !== 1) {
        return ['ok' => false, 'message' => 'Menu ini sedang tidak tersedia.'];
    }

    if ((int) $row['stok'] < 1) {
        return ['ok' => false, 'message' => 'Stok menu ini sudah habis.'];
    }

    $kantinId = (int) $row['kantin_id'];
    $cart     = cart_data();

    if ($cart['kantin_id'] !== null && (int) $cart['kantin_id'] !== $kantinId) {
        cart_clear();
        $cart = cart_data();
    }

    if (!isset($cart['items'][$varianId])) {
        $cart['items'][$varianId] = [
            'varian_id' => (int) $row['varian_id'],
            'menu_id'   => (int) $row['menu_id'],
            'nama'      => $row['menu_nama'],
            'varian'    => $row['varian'],
            'kategori'  => $row['kategori'],
            'harga'     => (int) $row['harga'],
            'qty'       => 0,
            'stok'      => (int) $row['stok'],
            'foto'      => $row['foto'],
        ];
    }

    $lama    = (int) $cart['items'][$varianId]['qty'];
    $stok    = (int) $row['stok'];
    $diminta = $lama + $qty;

    if ($lama >= $stok) {
        return ['ok' => false, 'message' => 'Jumlah sudah mencapai batas stok (' . $stok . ').'];
    }

    $cart['items'][$varianId]['qty']   = min($diminta, $stok);
    $cart['items'][$varianId]['harga'] = (int) $row['harga'];
    $cart['items'][$varianId]['stok']  = $stok;
    $cart['kantin_id'] = $kantinId;

    $_SESSION['cart'] = $cart;

    $nama = $row['menu_nama'] . ' (' . $row['varian'] . ')';
    return ['ok' => true, 'message' => $nama . ' ditambahkan ke pesanan.'];
}

/**
 * Ubah jumlah item. Qty 0 atau kurang = hapus.
 */
function cart_update(int $varianId, int $qty): array
{
    $cart = cart_data();

    if (!isset($cart['items'][$varianId])) {
        return ['ok' => false, 'message' => 'Item tidak ada di keranjang.'];
    }

    if ($qty <= 0) {
        unset($cart['items'][$varianId]);
        $_SESSION['cart'] = $cart;
        return ['ok' => true, 'message' => 'Item dihapus dari pesanan.'];
    }

    $stmt = db()->prepare(
        'SELECT v.stok, v.is_active AS varian_active, m.is_active AS menu_active
           FROM menu_varian v
           JOIN menu m ON m.id = v.menu_id
          WHERE v.id = ? LIMIT 1'
    );
    $stmt->execute([$varianId]);
    $row = $stmt->fetch();

    if (!$row || (int) $row['menu_active'] !== 1 || (int) $row['varian_active'] !== 1) {
        unset($cart['items'][$varianId]);
        $_SESSION['cart'] = $cart;
        return ['ok' => false, 'message' => 'Menu sudah tidak tersedia dan dihapus dari pesanan.'];
    }

    $stok = (int) $row['stok'];
    if ($stok < 1) {
        unset($cart['items'][$varianId]);
        $_SESSION['cart'] = $cart;
        return ['ok' => false, 'message' => 'Stok habis, item dihapus dari pesanan.'];
    }

    if ($qty > $stok) {
        $qty = $stok;
        $pesan = 'Jumlah disesuaikan dengan sisa stok (' . $stok . ').';
    } else {
        $pesan = 'Jumlah pesanan diperbarui.';
    }

    $cart['items'][$varianId]['qty']  = $qty;
    $cart['items'][$varianId]['stok'] = $stok;
    $_SESSION['cart'] = $cart;

    return ['ok' => true, 'message' => $pesan];
}

function cart_remove(int $varianId): void
{
    $cart = cart_data();
    unset($cart['items'][$varianId]);
    $_SESSION['cart'] = $cart;
}

/**
 * Ambil detail kantin dari keranjang.
 */
function cart_kantin(): ?array
{
    $id = cart_kantin_id();
    return $id ? get_kantin($id) : null;
}
