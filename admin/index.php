<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

$pageTitle   = 'Dashboard';
$activeAdmin = 'dashboard';

require __DIR__ . '/_header.php';

$kantinId = (int) $admin['kantin_id'];

$stmt = db()->prepare('SELECT COUNT(*) FROM menu WHERE kantin_id = ? AND is_active = 1');
$stmt->execute([$kantinId]);
$totalMenu = (int) $stmt->fetchColumn();

$stmt = db()->prepare(
    'SELECT COUNT(*)
       FROM menu_varian v
       JOIN menu m ON m.id = v.menu_id
      WHERE m.kantin_id = ? AND m.is_active = 1 AND v.is_active = 1 AND v.stok = 0'
);
$stmt->execute([$kantinId]);
$stokHabis = (int) $stmt->fetchColumn();

$stmt = db()->prepare(
    "SELECT COUNT(*) FROM pesanan
      WHERE kantin_id = ? AND tanggal = CURDATE() AND status <> 'batal'"
);
$stmt->execute([$kantinId]);
$pesananHariIni = (int) $stmt->fetchColumn();

$stmt = db()->prepare(
    "SELECT COUNT(*) FROM pesanan
      WHERE kantin_id = ? AND status IN ('menunggu', 'diproses')"
);
$stmt->execute([$kantinId]);
$perluDiproses = (int) $stmt->fetchColumn();

$stmt = db()->prepare(
    "SELECT COALESCE(SUM(total), 0) FROM pesanan
      WHERE kantin_id = ? AND tanggal = CURDATE() AND status <> 'batal' AND status_bayar = 'lunas'"
);
$stmt->execute([$kantinId]);
$pendapatanHariIni = (int) $stmt->fetchColumn();

$stmt = db()->prepare(
    'SELECT p.*, (SELECT COUNT(*) FROM pesanan_item i WHERE i.pesanan_id = p.id) AS jumlah_item
       FROM pesanan p
      WHERE p.kantin_id = ?
      ORDER BY p.created_at DESC, p.id DESC
      LIMIT 6'
);
$stmt->execute([$kantinId]);
$pesananTerbaru = $stmt->fetchAll();

$stmt = db()->prepare(
    'SELECT v.nama AS varian, v.stok, m.nama AS menu_nama, m.id AS menu_id
       FROM menu_varian v
       JOIN menu m ON m.id = v.menu_id
      WHERE m.kantin_id = ? AND m.is_active = 1 AND v.is_active = 1 AND v.stok <= 5
      ORDER BY v.stok ASC, m.nama ASC
      LIMIT 6'
);
$stmt->execute([$kantinId]);
$stokMenipis = $stmt->fetchAll();
?>

<section class="admin-stats">
    <article class="admin-stat glass">
        <span class="admin-stat-icon">&#9776;</span>
        <div>
            <span class="muted">Menu aktif</span>
            <strong><?= $totalMenu ?></strong>
        </div>
    </article>
    <article class="admin-stat glass">
        <span class="admin-stat-icon warn">!</span>
        <div>
            <span class="muted">Varian stok habis</span>
            <strong><?= $stokHabis ?></strong>
        </div>
    </article>
    <article class="admin-stat glass">
        <span class="admin-stat-icon">&#9993;</span>
        <div>
            <span class="muted">Pesanan hari ini</span>
            <strong><?= $pesananHariIni ?></strong>
        </div>
    </article>
    <article class="admin-stat glass">
        <span class="admin-stat-icon info">&#8635;</span>
        <div>
            <span class="muted">Perlu diproses</span>
            <strong><?= $perluDiproses ?></strong>
        </div>
    </article>
</section>

<section class="admin-highlight glass">
    <div>
        <span class="eyebrow">Pendapatan lunas hari ini</span>
        <strong class="admin-highlight-value"><?= rupiah($pendapatanHariIni) ?></strong>
        <p class="muted">Hanya pesanan dengan status pembayaran lunas yang dihitung.</p>
    </div>
    <div class="admin-highlight-actions">
        <a href="menu.php?tambah=1" class="btn btn-primary">+ Tambah Menu</a>
        <a href="pesanan.php" class="btn btn-glass">Lihat Pesanan</a>
    </div>
</section>

<div class="admin-grid-2">
    <section class="admin-card glass">
        <div class="admin-card-head">
            <h2>Pesanan Terbaru</h2>
            <a href="pesanan.php" class="link-more">Semua pesanan &rarr;</a>
        </div>

        <?php if (!$pesananTerbaru): ?>
            <div class="empty-state empty-compact">
                <div class="empty-icon">&#9993;</div>
                <h3>Belum ada pesanan</h3>
                <p>Pesanan dari pengunjung akan muncul di sini.</p>
            </div>
        <?php else: ?>
            <div class="admin-list">
                <?php foreach ($pesananTerbaru as $p): ?>
                    <a class="admin-list-row" href="pesanan.php?id=<?= (int) $p['id'] ?>">
                        <span class="queue-mini">#<?= str_pad((string) (int) $p['nomor_antrean'], 3, '0', STR_PAD_LEFT) ?></span>
                        <div class="admin-list-main">
                            <strong><?= e($p['nama_pemesan']) ?></strong>
                            <span class="muted"><?= (int) $p['jumlah_item'] ?> item &middot; #<?= str_pad((string) (int) $p['nomor_antrean'], 3, '0', STR_PAD_LEFT) ?></span>
                        </div>
                        <div class="admin-list-right">
                            <strong><?= rupiah((int) $p['total']) ?></strong>
                            <span class="<?= e(kelas_status($p['status'])) ?>"><?= e(label_status($p['status'])) ?></span>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <section class="admin-card glass">
        <div class="admin-card-head">
            <h2>Stok Menipis</h2>
            <a href="menu.php" class="link-more">Kelola menu &rarr;</a>
        </div>

        <?php if (!$stokMenipis): ?>
            <div class="empty-state empty-compact">
                <div class="empty-icon">&#10003;</div>
                <h3>Stok aman</h3>
                <p>Tidak ada varian dengan stok 5 atau kurang.</p>
            </div>
        <?php else: ?>
            <div class="admin-list">
                <?php foreach ($stokMenipis as $s): ?>
                    <a class="admin-list-row" href="menu_form.php?id=<?= (int) $s['menu_id'] ?>">
                        <span class="stock-pill <?= (int) $s['stok'] === 0 ? 'is-empty' : '' ?>"><?= (int) $s['stok'] ?></span>
                        <div class="admin-list-main">
                            <strong><?= e($s['menu_nama']) ?></strong>
                            <span class="muted">Varian <?= e($s['varian']) ?></span>
                        </div>
                        <div class="admin-list-right">
                            <span class="muted">Sisa stok</span>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</div>

<?php require __DIR__ . '/_footer.php'; ?>
