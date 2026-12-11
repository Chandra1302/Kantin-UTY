<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/cart.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('index.php');
}

verify_csrf();

$action = $_POST['action'] ?? '';
$back   = preg_replace('/[^a-z0-9\-]/', '', (string) ($_POST['back'] ?? ''));
$tujuan = $back !== '' ? 'menu.php?kantin=' . $back . '#keranjang' : 'index.php';

switch ($action) {
    case 'add':
        $varianId = (int) ($_POST['varian_id'] ?? 0);
        $qty      = max(1, (int) ($_POST['qty'] ?? 1));

        if ($varianId < 1) {
            flash('error', 'Pilih menu terlebih dahulu.');
            break;
        }

        $hasil = cart_add($varianId, $qty);
        flash($hasil['ok'] ? 'success' : 'error', $hasil['message']);
        break;

    case 'update':
        $varianId = (int) ($_POST['varian_id'] ?? 0);
        $qty      = (int) ($_POST['qty'] ?? 0);
        $hasil    = cart_update($varianId, $qty);
        flash($hasil['ok'] ? 'success' : 'error', $hasil['message']);
        break;

    case 'remove':
        $varianId = (int) ($_POST['varian_id'] ?? 0);
        cart_remove($varianId);
        flash('success', 'Item dihapus dari pesanan.');
        break;

    case 'clear':
        cart_clear();
        flash('success', 'Keranjang dikosongkan.');
        break;

    default:
        flash('error', 'Aksi tidak dikenali.');
}

redirect($tujuan);
