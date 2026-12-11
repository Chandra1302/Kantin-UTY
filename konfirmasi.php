<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/cart.php';

$items = cart_items();
$kantin = cart_kantin();

if (!$items || !$kantin) {
    flash('info', 'Keranjang masih kosong. Pilih menu terlebih dahulu.');
    redirect('index.php#pilih-kantin');
}

$kantinId = (int) $kantin['id'];
$masalah = [];

// Validasi stok & status menu saat halaman dibuka
$stmt = db()->prepare(
    'SELECT v.id, v.nama AS varian, v.harga, v.stok, v.is_active AS varian_active,
            m.nama AS menu_nama, m.is_active AS menu_active
       FROM menu_varian v
       JOIN menu m ON m.id = v.menu_id
      WHERE v.id = ? LIMIT 1'
);

foreach ($items as $varianId => $item) {
    $stmt->execute([$varianId]);
    $row = $stmt->fetch();

    if (!$row) {
        $masalah[] = $item['nama'] . ' sudah tidak tersedia.';
        continue;
    }

    if ((int) $row['menu_active'] !== 1 || (int) $row['varian_active'] !== 1) {
        $masalah[] = $row['menu_nama'] . ' (' . $row['varian'] . ') sudah tidak tersedia.';
        continue;
    }

    if ((int) $row['stok'] < (int) $item['qty']) {
        $masalah[] = 'Stok ' . $row['menu_nama'] . ' (' . $row['varian'] . ') tersisa ' . (int) $row['stok'] . '.';
    }
}

$total = cart_total();

$pageTitle = 'Konfirmasi Pesanan';
$activeNav = 'menu';
$bodyClass = 'checkout';

require __DIR__ . '/includes/header.php';
?>

<main id="konten" class="page-shell page-narrow">
    <nav class="breadcrumb" aria-label="Breadcrumb">
        <a href="index.php">Home</a>
        <span>/</span>
        <a href="menu.php?kantin=<?= e($kantin['slug']) ?>"><?= e($kantin['nama']) ?></a>
        <span>/</span>
        <span class="current">Konfirmasi</span>
    </nav>

    <header class="page-head">
        <div>
            <span class="eyebrow">Langkah terakhir</span>
            <h1>Konfirmasi Pesanan</h1>
            <p class="muted">Lengkapi data pemesan. Pesanan akan diteruskan ke <?= e($kantin['nama']) ?>.</p>
        </div>
        <a href="menu.php?kantin=<?= e($kantin['slug']) ?>" class="btn btn-sm btn-ghost">&larr; Kembali ke Menu</a>
    </header>

    <?php if ($masalah): ?>
        <div class="flash flash-error">
            <span class="flash-icon">!</span>
            <span>
                <strong>Perlu diperbarui:</strong>
                <?= e(implode(' ', $masalah)) ?>
            </span>
        </div>
    <?php endif; ?>

    <div class="checkout-layout">
        <form method="post" action="proses_pesanan.php" class="checkout-form glass" id="formKonfirmasi">
            <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">

            <div class="form-section">
                <h2 class="form-title">Data Pemesan</h2>

                <label for="nama">Nama Lengkap <span class="req">*</span></label>
                <input type="text" id="nama" name="nama" required maxlength="100"
                       placeholder="Contoh: Budi Santoso"
                       value="<?= e($_SESSION['last_order_name'] ?? '') ?>">

                <label>Tipe Pesanan <span class="req">*</span></label>
                <div class="radio-cards" id="tipePesanan">
                    <label class="radio-card">
                        <input type="radio" name="tipe" value="dinein" checked>
                        <span class="radio-card-body">
                            <strong>Makan di Tempat</strong>
                            <small>Pesan meja, bayar di kantin</small>
                        </span>
                    </label>
                    <label class="radio-card">
                        <input type="radio" name="tipe" value="takeaway">
                        <span class="radio-card-body">
                            <strong>Bawa Pulang</strong>
                            <small>Ambil pesanan di kantin</small>
                        </span>
                    </label>
                </div>

                <div class="field" id="mejaField">
                    <label for="no_meja">Nomor Meja</label>
                    <input type="text" id="no_meja" name="no_meja" maxlength="20"
                           placeholder="Contoh: 12 / Area dekat jendela">
                </div>

                <label for="catatan">Catatan Tambahan (Opsional)</label>
                <textarea id="catatan" name="catatan" rows="3" maxlength="500"
                          placeholder="Contoh: tanpa sambal, es sedikit"></textarea>
            </div>

            <div class="form-section">
                <h2 class="form-title">Metode Pembayaran</h2>
                <div class="pay-info">
                    <span class="pay-icon">&#128179;</span>
                    <div>
                        <strong>Bayar langsung di kantin</strong>
                        <p>Tunjukkan kode pesanan saat mengambil pesanan, lalu bayar ke kasir <?= e($kantin['nama']) ?>.</p>
                    </div>
                </div>
            </div>

            <button type="submit" class="btn btn-primary btn-lg btn-block" <?= $masalah ? 'disabled' : '' ?>>
                Konfirmasi &amp; Kirim Pesanan
            </button>
            <p class="form-note">Dengan mengonfirmasi, pesanan akan tercatat dan stok menu dikurangi.</p>
        </form>

        <aside class="checkout-summary glass">
            <div class="summary-head">
                <span class="eyebrow">Ringkasan</span>
                <h2><?= e($kantin['nama']) ?></h2>
            </div>

            <div class="summary-items">
                <?php foreach ($items as $item): ?>
                    <div class="summary-item">
                        <div class="summary-item-main">
                            <span class="qty-chip"><?= (int) $item['qty'] ?>x</span>
                            <div>
                                <strong><?= e($item['nama']) ?></strong>
                                <span class="muted"><?= e($item['varian']) ?></span>
                            </div>
                        </div>
                        <span><?= rupiah((int) $item['harga'] * (int) $item['qty']) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="cart-summary">
                <div class="summary-row">
                    <span>Subtotal</span>
                    <strong><?= rupiah($total) ?></strong>
                </div>
                <div class="summary-row muted-row">
                    <span>Biaya layanan</span>
                    <span>Rp 0</span>
                </div>
                <div class="summary-row total-row">
                    <span>Total</span>
                    <strong><?= rupiah($total) ?></strong>
                </div>
            </div>

            <div class="summary-kanban">
                <span class="dot dot-green"></span>
                <span>Pesanan diproses setelah dikonfirmasi</span>
            </div>
            <?php if ($masalah): ?>
                <a href="menu.php?kantin=<?= e($kantin['slug']) ?>#keranjang" class="btn btn-outline btn-block btn-sm">
                    Sesuaikan Pesanan
                </a>
            <?php endif; ?>
        </aside>
    </div>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
