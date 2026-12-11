<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

$kode = isset($_GET['kode']) ? trim((string) $_GET['kode']) : '';

$stmt = db()->prepare(
    'SELECT p.*, k.nama AS kantin_nama, k.slug AS kantin_slug
       FROM pesanan p
       JOIN kantin k ON k.id = p.kantin_id
      WHERE p.kode = ? LIMIT 1'
);
$stmt->execute([$kode]);
$pesanan = $stmt->fetch();

if (!$pesanan) {
    halaman_tidak_ditemukan('Pesanan dengan kode tersebut tidak ditemukan.');
}

$stmt = db()->prepare('SELECT * FROM pesanan_item WHERE pesanan_id = ? ORDER BY id ASC');
$stmt->execute([(int) $pesanan['id']]);
$items = $stmt->fetchAll();

$pageTitle = 'Pesanan Berhasil';
$activeNav = 'pesanan';
$bodyClass = 'success';

require __DIR__ . '/includes/header.php';
?>

<main id="konten" class="page-shell page-narrow">
    <section class="success-hero glass">
        <div class="success-icon">&#10003;</div>
        <span class="eyebrow">Pesanan tercatat</span>
        <h1>Pesanan kamu sudah masuk!</h1>
        <p class="muted">Tunjukkan kode pesanan ke kasir <?= e($pesanan['kantin_nama']) ?> saat mengambil pesanan.</p>

        <div class="queue-box">
            <span class="queue-label">Nomor antrean</span>
            <strong class="queue-number"><?= str_pad((string) (int) $pesanan['nomor_antrean'], 3, '0', STR_PAD_LEFT) ?></strong>
            <span class="queue-code"><?= e($pesanan['kode']) ?></span>
        </div>

        <div class="success-meta">
            <div>
                <span class="muted">Kantin</span>
                <strong><?= e($pesanan['kantin_nama']) ?></strong>
            </div>
            <div>
                <span class="muted">Atas nama</span>
                <strong><?= e($pesanan['nama_pemesan']) ?></strong>
            </div>
            <div>
                <span class="muted">Tipe</span>
                <strong><?= e(label_tipe($pesanan['tipe'])) ?><?= $pesanan['no_meja'] ? ' &middot; Meja ' . e($pesanan['no_meja']) : '' ?></strong>
            </div>
            <div>
                <span class="muted">Status</span>
                <span class="<?= e(kelas_status($pesanan['status'])) ?>"><?= e(label_status($pesanan['status'])) ?></span>
            </div>
        </div>

        <div class="success-actions">
            <a href="pesanan.php?kode=<?= e(urlencode($pesanan['kode'])) ?>&nama=<?= e(urlencode($pesanan['nama_pemesan'])) ?>"
               class="btn btn-primary">Lacak Pesanan</a>
            <a href="menu.php?kantin=<?= e($pesanan['kantin_slug']) ?>" class="btn btn-glass">Pesan Lagi</a>
        </div>
    </section>

    <section class="detail-card glass">
        <div class="detail-head">
            <h2>Rincian Pesanan</h2>
            <span class="badge <?= $pesanan['status_bayar'] === 'lunas' ? 'badge-selesai' : 'badge-menunggu' ?>">
                <?= e(label_bayar($pesanan['status_bayar'])) ?>
            </span>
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
            <div class="detail-note">
                <strong>Catatan:</strong> <?= e($pesanan['catatan']) ?>
            </div>
        <?php endif; ?>

        <div class="summary-row total-row">
            <span>Total dibayar di kantin</span>
            <strong><?= rupiah((int) $pesanan['total']) ?></strong>
        </div>

        <p class="muted small">Dibuat <?= e(date('d M Y, H:i', strtotime($pesanan['created_at']))) ?> WIB.</p>
    </section>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
