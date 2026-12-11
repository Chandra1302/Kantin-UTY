<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/cart.php';

$slug = isset($_GET['kantin']) ? trim((string) $_GET['kantin']) : '';

if ($slug === '') {
    redirect('index.php#pilih-kantin');
}

$kantin = get_kantin_by_slug($slug);

if (!$kantin || (int) $kantin['is_aktif'] !== 1) {
    halaman_tidak_ditemukan('Kantin yang Anda tuju tidak ditemukan atau sedang tidak aktif.');
}

$kantinId = (int) $kantin['id'];

// Pindah kantin => keranjang lama direset
if (cart_ensure_kantin($kantinId)) {
    flash('info', 'Keranjang sebelumnya direset karena Anda berpindah kantin.');
}

// Ambil menu + varian
$stmt = db()->prepare(
    'SELECT * FROM menu
      WHERE kantin_id = ? AND is_active = 1
      ORDER BY kategori ASC, nama ASC'
);
$stmt->execute([$kantinId]);
$menuList = $stmt->fetchAll();

$stmt = db()->prepare(
    'SELECT v.*
       FROM menu_varian v
       JOIN menu m ON m.id = v.menu_id
      WHERE m.kantin_id = ? AND m.is_active = 1
      ORDER BY v.id ASC'
);
$stmt->execute([$kantinId]);
$semuaVarian = $stmt->fetchAll();

$varianByMenu = [];
foreach ($semuaVarian as $v) {
    $varianByMenu[(int) $v['menu_id']][] = $v;
}

$adaMakanan = false;
$adaMinuman = false;
foreach ($menuList as $m) {
    if ($m['kategori'] === 'makanan') {
        $adaMakanan = true;
    } else {
        $adaMinuman = true;
    }
}

$cartItems   = cart_items();
$cartTotal   = cart_total();
$cartQty     = cart_count();
$cartKantin  = cart_kantin();
$cartAktif   = $cartKantin && (int) $cartKantin['id'] === $kantinId && $cartItems;

$pageTitle = $kantin['nama'];
$activeNav = 'menu';
$bodyClass = 'menu';

require __DIR__ . '/includes/header.php';
?>

<main id="konten" class="page-shell">
    <nav class="breadcrumb" aria-label="Breadcrumb">
        <a href="index.php">Home</a>
        <span>/</span>
        <a href="index.php#pilih-kantin">Kantin</a>
        <span>/</span>
        <span class="current"><?= e($kantin['nama']) ?></span>
    </nav>

    <header class="page-head">
        <div>
            <span class="eyebrow">Menu kantin</span>
            <h1><?= e($kantin['nama']) ?></h1>
            <p class="muted"><?= e($kantin['deskripsi'] ?: 'Kantin kampus UTY.') ?></p>
        </div>
        <div class="page-head-meta">
            <span class="chip">&#128337; <?= e(format_jam($kantin['jam_buka'])) ?> - <?= e(format_jam($kantin['jam_tutup'])) ?></span>
            <span class="chip">&#128179; Bayar di kantin</span>
        </div>
    </header>

    <input type="radio" name="kategori" id="filter-semua" class="filter-input" checked>
    <input type="radio" name="kategori" id="filter-makanan" class="filter-input">
    <input type="radio" name="kategori" id="filter-minuman" class="filter-input">

    <div class="menu-toolbar">
        <div class="filter-buttons" role="group" aria-label="Filter kategori menu">
            <label for="filter-semua" class="btn-filter">Semua <span><?= count($menuList) ?></span></label>
            <label for="filter-makanan" class="btn-filter <?= !$adaMakanan ? 'is-disabled' : '' ?>">Makanan</label>
            <label for="filter-minuman" class="btn-filter <?= !$adaMinuman ? 'is-disabled' : '' ?>">Minuman</label>
        </div>
        <a href="index.php#pilih-kantin" class="btn btn-sm btn-ghost">&larr; Ganti Kantin</a>
    </div>

    <div class="menu-layout">
        <section class="menu-main-col" aria-label="Daftar menu">
            <?php if (!$menuList): ?>
                <div class="empty-state glass">
                    <div class="empty-icon">&#127858;</div>
                    <h3>Belum ada menu di <?= e($kantin['nama']) ?></h3>
                    <p>Menu masih kosong. Admin kantin dapat menambahkan menu melalui halaman login admin.</p>
                    <a href="login.php" class="btn btn-sm btn-outline">Login Admin</a>
                </div>
            <?php else: ?>
                <div class="menu-grid">
                    <?php foreach ($menuList as $m): ?>
                        <?php
                        $varianList  = $varianByMenu[(int) $m['id']] ?? [];
                        $varianAktif = array_values(array_filter($varianList, static fn ($v) => (int) $v['is_active'] === 1));
                        $totalStok   = array_sum(array_map(static fn ($v) => (int) $v['stok'], $varianAktif));
                        $hargaAcuan  = $varianAktif ?: $varianList;
                        $hargaMulai  = $hargaAcuan ? min(array_map(static fn ($v) => (int) $v['harga'], $hargaAcuan)) : 0;
                        $pilihanPertama = null;
                        $stokPilihanPertama = 0;
                        foreach ($varianAktif as $v) {
                            if ((int) $v['stok'] > 0) {
                                $pilihanPertama = (int) $v['id'];
                                $stokPilihanPertama = (int) $v['stok'];
                                break;
                            }
                        }
                        ?>
                        <form method="post" action="keranjang.php"
                              class="menu-card glass item-<?= e($m['kategori']) ?><?= $totalStok < 1 ? ' is-soldout' : '' ?>"
                              data-menu-form>
                            <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">
                            <input type="hidden" name="action" value="add">
                            <input type="hidden" name="back" value="<?= e($kantin['slug']) ?>">
                            <input type="hidden" name="menu_id" value="<?= (int) $m['id'] ?>">

                            <div class="menu-image <?= $m['foto'] ? 'has-photo' : 'is-placeholder' ?>"
                                 <?php if ($m['foto']): ?>style="background-image:url('<?= e($m['foto']) ?>')"<?php endif; ?>>
                                <?php if (!$m['foto']): ?>
                                    <span class="menu-initial"><?= e(mb_strtoupper(mb_substr($m['nama'], 0, 1))) ?></span>
                                <?php endif; ?>
                                <span class="menu-kategori"><?= e(label_kategori($m['kategori'])) ?></span>
                                <?php if ($totalStok < 1): ?>
                                    <span class="soldout-tag">Habis</span>
                                <?php endif; ?>
                            </div>

                            <div class="menu-info">
                                <div class="menu-title-row">
                                    <h3><?= e($m['nama']) ?></h3>
                                    <span class="price js-price" data-harga="<?= $hargaMulai ?>"><?= rupiah($hargaMulai) ?></span>
                                </div>
                                <p class="menu-desc"><?= e($m['deskripsi'] ?: 'Menu pilihan kantin.') ?></p>

                                <?php if ($varianList): ?>
                                    <?php if (count($varianList) > 1): ?>
                                        <div class="variant-group" role="radiogroup" aria-label="Pilih varian <?= e($m['nama']) ?>">
                                            <?php foreach ($varianList as $v): ?>
                                                <?php
                                                $stokV = (int) $v['stok'];
                                                $nonaktif = (int) $v['is_active'] !== 1 || $stokV < 1;
                                                ?>
                                                <label class="variant-option <?= $nonaktif ? 'is-disabled' : '' ?>">
                                                    <input type="radio" name="varian_id"
                                                           value="<?= (int) $v['id'] ?>"
                                                           data-harga="<?= (int) $v['harga'] ?>"
                                                           data-stok="<?= $stokV ?>"
                                                           <?= $pilihanPertama === (int) $v['id'] ? 'checked' : '' ?>
                                                           <?= $nonaktif ? 'disabled' : '' ?>>
                                                    <span class="variant-name"><?= e($v['nama']) ?></span>
                                                    <span class="variant-price"><?= rupiah((int) $v['harga']) ?></span>
                                                    <span class="variant-stock">Stok <?= $stokV ?></span>
                                                </label>
                                            <?php endforeach; ?>
                                        </div>
                                        <p class="stock-line">Sisa stok: <strong class="js-stock"><?= $stokPilihanPertama ?></strong></p>
                                    <?php else: ?>
                                        <?php $v = $varianList[0]; $vAktif = (int) $v['is_active'] === 1; ?>
                                        <input type="hidden" name="varian_id" value="<?= (int) $v['id'] ?>">
                                        <div class="variant-single">
                                            <span class="badge badge-netral"><?= e($v['nama']) ?><?= $vAktif ? '' : ' (nonaktif)' ?></span>
                                            <span class="stock-line">
                                                <?php if ($vAktif): ?>
                                                    Sisa stok: <strong><?= (int) $v['stok'] ?></strong>
                                                <?php else: ?>
                                                    Tidak tersedia
                                                <?php endif; ?>
                                            </span>
                                        </div>
                                    <?php endif; ?>
                                <?php endif; ?>

                                <div class="menu-actions">
                                    <div class="qty-stepper">
                                        <button type="button" class="qty-btn" data-step="-1" aria-label="Kurangi jumlah">&minus;</button>
                                        <input type="number" name="qty" value="1" min="1"
                                               max="<?= max(1, $totalStok) ?>" data-qty
                                               aria-label="Jumlah <?= e($m['nama']) ?>" <?= $totalStok < 1 ? 'disabled' : '' ?>>
                                        <button type="button" class="qty-btn" data-step="1" aria-label="Tambah jumlah">+</button>
                                    </div>
                                    <button type="submit" class="btn btn-primary btn-add" <?= $totalStok < 1 ? 'disabled' : '' ?>>
                                        <?= $totalStok < 1 ? 'Habis' : 'Tambah' ?>
                                    </button>
                                </div>
                            </div>
                        </form>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

        <aside class="cart-panel glass" id="keranjang" aria-label="Ringkasan pesanan">
            <div class="cart-head">
                <div>
                    <span class="eyebrow">Pesanan saya</span>
                    <h2>Keranjang</h2>
                </div>
                <span class="cart-count"><?= $cartQty ?> item</span>
            </div>

            <?php if (!$cartAktif): ?>
                <div class="cart-empty">
                    <span class="cart-empty-icon">&#128722;</span>
                    <p>Belum ada pesanan.</p>
                    <span class="muted">Tambahkan menu dari daftar di samping.</span>
                </div>
            <?php else: ?>
                <div class="cart-items">
                    <?php foreach ($cartItems as $item): ?>
                        <div class="cart-item">
                            <div class="cart-thumb <?= $item['foto'] ? 'has-photo' : 'is-placeholder' ?>"
                                 <?php if ($item['foto']): ?>style="background-image:url('<?= e($item['foto']) ?>')"<?php endif; ?>>
                                <?php if (!$item['foto']): ?>
                                    <?= e(mb_strtoupper(mb_substr($item['nama'], 0, 1))) ?>
                                <?php endif; ?>
                            </div>
                            <div class="cart-item-body">
                                <div class="cart-item-top">
                                    <strong><?= e($item['nama']) ?></strong>
                                    <form method="post" action="keranjang.php" class="inline-form">
                                        <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">
                                        <input type="hidden" name="action" value="remove">
                                        <input type="hidden" name="varian_id" value="<?= (int) $item['varian_id'] ?>">
                                        <input type="hidden" name="back" value="<?= e($kantin['slug']) ?>">
                                        <button type="submit" class="icon-btn" aria-label="Hapus <?= e($item['nama']) ?>" title="Hapus">&times;</button>
                                    </form>
                                </div>
                                <span class="cart-variant"><?= e($item['varian']) ?> &middot; <?= rupiah((int) $item['harga']) ?></span>

                                <div class="cart-item-bottom">
                                    <div class="qty-stepper qty-sm">
                                        <form method="post" action="keranjang.php" class="inline-form">
                                            <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">
                                            <input type="hidden" name="action" value="update">
                                            <input type="hidden" name="varian_id" value="<?= (int) $item['varian_id'] ?>">
                                            <input type="hidden" name="qty" value="<?= max(0, (int) $item['qty'] - 1) ?>">
                                            <input type="hidden" name="back" value="<?= e($kantin['slug']) ?>">
                                            <button type="submit" class="qty-btn" aria-label="Kurangi">&minus;</button>
                                        </form>
                                        <span class="qty-value"><?= (int) $item['qty'] ?></span>
                                        <form method="post" action="keranjang.php" class="inline-form">
                                            <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">
                                            <input type="hidden" name="action" value="update">
                                            <input type="hidden" name="varian_id" value="<?= (int) $item['varian_id'] ?>">
                                            <input type="hidden" name="qty" value="<?= (int) $item['qty'] + 1 ?>">
                                            <input type="hidden" name="back" value="<?= e($kantin['slug']) ?>">
                                            <button type="submit" class="qty-btn" aria-label="Tambah" <?= (int) $item['qty'] >= (int) $item['stok'] ? 'disabled' : '' ?>>+</button>
                                        </form>
                                    </div>
                                    <strong class="cart-subtotal"><?= rupiah((int) $item['harga'] * (int) $item['qty']) ?></strong>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="cart-summary">
                    <div class="summary-row">
                        <span>Subtotal</span>
                        <strong><?= rupiah($cartTotal) ?></strong>
                    </div>
                    <div class="summary-row muted-row">
                        <span>Biaya layanan</span>
                        <span>Rp 0</span>
                    </div>
                    <div class="summary-row total-row">
                        <span>Total</span>
                        <strong><?= rupiah($cartTotal) ?></strong>
                    </div>
                </div>

                <div class="cart-actions">
                    <a href="konfirmasi.php" class="btn btn-primary btn-block">Pesan</a>
                    <form method="post" action="keranjang.php">
                        <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="action" value="clear">
                        <input type="hidden" name="back" value="<?= e($kantin['slug']) ?>">
                        <button type="submit" class="btn btn-ghost btn-block btn-sm">Kosongkan Keranjang</button>
                    </form>
                    <p class="cart-note">Pembayaran dilakukan langsung di <?= e($kantin['nama']) ?>.</p>
                </div>
            <?php endif; ?>
        </aside>
    </div>
</main>

<?php if ($cartAktif): ?>
    <div class="mobile-cart-bar">
        <div>
            <span class="muted"><?= $cartQty ?> item</span>
            <strong><?= rupiah($cartTotal) ?></strong>
        </div>
        <a href="konfirmasi.php" class="btn btn-primary btn-sm">Pesan</a>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
