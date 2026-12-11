<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

$kode = isset($_GET['kode']) ? trim((string) $_GET['kode']) : '';
$nama = isset($_GET['nama']) ? trim((string) $_GET['nama']) : '';

$pesanan = null;
$items   = [];
$pesanCari = '';

if ($kode !== '' || $nama !== '') {
    if ($kode === '' || $nama === '') {
        $pesanCari = 'Isi kode pesanan dan nama pemesan untuk melacak.';
    } else {
        $stmt = db()->prepare(
            'SELECT p.*, k.nama AS kantin_nama, k.slug AS kantin_slug
               FROM pesanan p
               JOIN kantin k ON k.id = p.kantin_id
              WHERE p.kode = ? AND p.nama_pemesan = ?
              LIMIT 1'
        );
        $stmt->execute([$kode, $nama]);
        $pesanan = $stmt->fetch();

        if ($pesanan) {
            $stmt = db()->prepare('SELECT * FROM pesanan_item WHERE pesanan_id = ? ORDER BY id ASC');
            $stmt->execute([(int) $pesanan['id']]);
            $items = $stmt->fetchAll();
        } else {
            $pesanCari = 'Pesanan tidak ditemukan. Periksa kembali kode dan nama pemesan.';
        }
    }
}

$riwayat = $_SESSION['my_orders'] ?? [];

$pageTitle = 'Pesanan';
$activeNav = 'pesanan';
$bodyClass = 'orders';

require __DIR__ . '/includes/header.php';

$langkah = ['menunggu', 'diproses', 'siap', 'selesai'];
$indexStatus = $pesanan ? array_search($pesanan['status'], $langkah, true) : false;
?>

<main id="konten" class="page-shell page-narrow">
    <header class="page-head">
        <div>
            <span class="eyebrow">Lacak pesanan</span>
            <h1>Status Pesanan</h1>
            <p class="muted">Masukkan kode pesanan dan nama pemesan yang dipakai saat memesan.</p>
        </div>
    </header>

    <form method="get" action="pesanan.php" class="search-card glass">
        <div class="search-grid">
            <div class="field">
                <label for="kode">Kode Pesanan</label>
                <input type="text" id="kode" name="kode" placeholder="Contoh: K1-20261211-001"
                       value="<?= e($kode) ?>" required>
            </div>
            <div class="field">
                <label for="namaCari">Nama Pemesan</label>
                <input type="text" id="namaCari" name="nama" placeholder="Nama saat memesan"
                       value="<?= e($nama) ?>" required>
            </div>
            <button type="submit" class="btn btn-primary">Cari Pesanan</button>
        </div>
    </form>

    <?php if ($pesanCari): ?>
        <div class="flash flash-error">
            <span class="flash-icon">!</span>
            <span><?= e($pesanCari) ?></span>
        </div>
    <?php endif; ?>

    <?php if ($pesanan): ?>
        <section class="order-result glass">
            <div class="order-result-head">
                <div>
                    <span class="eyebrow"><?= e($pesanan['kantin_nama']) ?></span>
                    <h2><?= e($pesanan['kode']) ?></h2>
                    <p class="muted">Atas nama <?= e($pesanan['nama_pemesan']) ?> &middot; <?= e(date('d M Y, H:i', strtotime($pesanan['created_at']))) ?> WIB</p>
                </div>
                <div class="order-badges">
                    <span class="<?= e(kelas_status($pesanan['status'])) ?>"><?= e(label_status($pesanan['status'])) ?></span>
                    <span class="badge <?= $pesanan['status_bayar'] === 'lunas' ? 'badge-selesai' : 'badge-menunggu' ?>">
                        <?= e(label_bayar($pesanan['status_bayar'])) ?>
                    </span>
                </div>
            </div>

            <?php if ($pesanan['status'] === 'batal'): ?>
                <div class="flash flash-error">
                    <span class="flash-icon">!</span>
                    <span>Pesanan ini telah dibatalkan oleh kantin.</span>
                </div>
            <?php else: ?>
                <ol class="timeline">
                    <?php foreach ($langkah as $i => $step): ?>
                        <?php
                        $selesai = $indexStatus !== false && $i < $indexStatus;
                        $aktif   = $indexStatus !== false && $i === $indexStatus;
                        ?>
                        <li class="timeline-step <?= $selesai ? 'is-done' : ($aktif ? 'is-active' : '') ?>">
                            <span class="timeline-dot"><?= $selesai ? '&#10003;' : $i + 1 ?></span>
                            <span class="timeline-label"><?= e(label_status($step)) ?></span>
                        </li>
                    <?php endforeach; ?>
                </ol>
            <?php endif; ?>

            <div class="order-meta-grid">
                <div><span class="muted">Nomor antrean</span><strong>#<?= str_pad((string) (int) $pesanan['nomor_antrean'], 3, '0', STR_PAD_LEFT) ?></strong></div>
                <div><span class="muted">Tipe</span><strong><?= e(label_tipe($pesanan['tipe'])) ?></strong></div>
                <div><span class="muted">Meja</span><strong><?= $pesanan['no_meja'] ? e($pesanan['no_meja']) : '-' ?></strong></div>
                <div><span class="muted">Pembayaran</span><strong>Di kantin</strong></div>
            </div>

            <div class="detail-items">
                <?php foreach ($items as $item): ?>
                    <div class="summary-item">
                        <div class="summary-item-main">
                            <span class="qty-chip"><?= (int) $item['qty'] ?>x</span>
                            <div>
                                <strong><?= e($item['nama_menu']) ?></strong>
                                <span class="muted"><?= e($item['nama_varian']) ?> &middot; <?= rupiah((int) $item['harga']) ?></span>
                            </div>
                        </div>
                        <span><?= rupiah((int) $item['subtotal']) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>

            <?php if ($pesanan['catatan']): ?>
                <div class="detail-note"><strong>Catatan:</strong> <?= e($pesanan['catatan']) ?></div>
            <?php endif; ?>

            <div class="summary-row total-row">
                <span>Total</span>
                <strong><?= rupiah((int) $pesanan['total']) ?></strong>
            </div>

            <div class="order-result-actions">
                <a href="menu.php?kantin=<?= e($pesanan['kantin_slug']) ?>" class="btn btn-glass btn-sm">Pesan Lagi</a>
                <a href="pesanan.php?kode=<?= e(urlencode($pesanan['kode'])) ?>&nama=<?= e(urlencode($pesanan['nama_pemesan'])) ?>"
                   class="btn btn-outline btn-sm">Muat Ulang Status</a>
            </div>
        </section>
    <?php endif; ?>

    <?php if ($riwayat): ?>
        <section class="history glass">
            <h2>Pesanan Terakhir di Perangkat Ini</h2>
            <div class="history-list">
                <?php foreach (array_reverse($riwayat) as $r): ?>
                    <a class="history-item" href="pesanan.php?kode=<?= e(urlencode($r['kode'])) ?>&nama=<?= e(urlencode($r['nama'])) ?>">
                        <span class="history-code"><?= e($r['kode']) ?></span>
                        <span class="muted"><?= e($r['kantin']) ?> &middot; <?= e($r['nama']) ?></span>
                        <span class="history-arrow">&rarr;</span>
                    </a>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
