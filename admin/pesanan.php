<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

$admin    = require_admin();
$kantinId = (int) $admin['kantin_id'];

$statusValid = ['menunggu', 'diproses', 'siap', 'selesai', 'batal'];

$transisi = [
    'menunggu' => ['diproses', 'batal'],
    'diproses' => ['siap', 'batal'],
    'siap'     => ['selesai'],
    'selesai'  => [],
    'batal'    => [],
];

/* ---------------------------------------------------------
 *  Aksi admin
 * --------------------------------------------------------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $aksi      = (string) ($_POST['aksi'] ?? '');
    $pesananId = (int) ($_POST['id'] ?? 0);

    $stmt = db()->prepare('SELECT * FROM pesanan WHERE id = ? AND kantin_id = ? LIMIT 1');
    $stmt->execute([$pesananId, $kantinId]);
    $pesanan = $stmt->fetch();

    if (!$pesanan) {
        flash('error', 'Pesanan tidak ditemukan atau bukan milik kantin Anda.');
        redirect('pesanan.php');
    }

    if ($aksi === 'status') {
        $baru = (string) ($_POST['status'] ?? '');
        $lama = $pesanan['status'];

        if (!in_array($baru, $statusValid, true) || !in_array($baru, $transisi[$lama] ?? [], true)) {
            flash('error', 'Perubahan status tidak diizinkan dari "' . label_status($lama) . '".');
            redirect('pesanan.php?id=' . $pesananId);
        }

        $pdo = db();

        try {
            $pdo->beginTransaction();

            if ($baru === 'batal') {
                // Kembalikan stok item yang masih memiliki varian
                $stmt = $pdo->prepare(
                    'SELECT varian_id, qty FROM pesanan_item
                      WHERE pesanan_id = ? AND varian_id IS NOT NULL'
                );
                $stmt->execute([$pesananId]);

                $stmtStok = $pdo->prepare('UPDATE menu_varian SET stok = stok + ? WHERE id = ?');
                foreach ($stmt->fetchAll() as $item) {
                    $stmtStok->execute([(int) $item['qty'], (int) $item['varian_id']]);
                }
            }

            $stmt = $pdo->prepare('UPDATE pesanan SET status = ? WHERE id = ? AND kantin_id = ?');
            $stmt->execute([$baru, $pesananId, $kantinId]);

            $pdo->commit();

            flash('success', 'Status pesanan ' . $pesanan['kode'] . ' diubah menjadi ' . label_status($baru) . '.');
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            flash('error', APP_DEBUG ? $ex->getMessage() : 'Gagal mengubah status pesanan.');
        }

        redirect('pesanan.php?id=' . $pesananId);
    }

    if ($aksi === 'bayar') {
        $bayar = (string) ($_POST['status_bayar'] ?? '');
        if (!in_array($bayar, ['belum', 'lunas'], true)) {
            flash('error', 'Status pembayaran tidak valid.');
            redirect('pesanan.php?id=' . $pesananId);
        }

        $stmt = db()->prepare('UPDATE pesanan SET status_bayar = ? WHERE id = ? AND kantin_id = ?');
        $stmt->execute([$bayar, $pesananId, $kantinId]);

        flash('success', 'Status pembayaran ' . $pesanan['kode'] . ' diperbarui.');
        redirect('pesanan.php?id=' . $pesananId);
    }

    flash('error', 'Aksi tidak dikenali.');
    redirect('pesanan.php?id=' . $pesananId);
}

/* ---------------------------------------------------------
 *  Filter daftar pesanan
 * --------------------------------------------------------- */
$filterStatus = (string) ($_GET['status'] ?? '');
$filterQ      = trim((string) ($_GET['q'] ?? ''));
$filterTgl    = (string) ($_GET['tanggal'] ?? '');

$where  = ['p.kantin_id = ?'];
$params = [$kantinId];

if (in_array($filterStatus, $statusValid, true)) {
    $where[]  = 'p.status = ?';
    $params[] = $filterStatus;
}

if ($filterQ !== '') {
    $where[]  = '(p.kode LIKE ? OR p.nama_pemesan LIKE ?)';
    $like     = '%' . $filterQ . '%';
    $params[] = $like;
    $params[] = $like;
}

if ($filterTgl !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $filterTgl)) {
    $where[]  = 'p.tanggal = ?';
    $params[] = $filterTgl;
}

$sql = 'SELECT p.*,
               (SELECT COUNT(*) FROM pesanan_item i WHERE i.pesanan_id = p.id) AS jumlah_item
          FROM pesanan p
         WHERE ' . implode(' AND ', $where) . '
         ORDER BY p.created_at DESC, p.id DESC
         LIMIT 100';

$stmt = db()->prepare($sql);
$stmt->execute($params);
$daftarPesanan = $stmt->fetchAll();

/* ---------------------------------------------------------
 *  Detail pesanan
 * --------------------------------------------------------- */
$detail = null;
$detailItems = [];
$detailId = (int) ($_GET['id'] ?? 0);

if ($detailId > 0) {
    $stmt = db()->prepare('SELECT * FROM pesanan WHERE id = ? AND kantin_id = ? LIMIT 1');
    $stmt->execute([$detailId, $kantinId]);
    $detail = $stmt->fetch();

    if ($detail) {
        $stmt = db()->prepare('SELECT * FROM pesanan_item WHERE pesanan_id = ? ORDER BY id ASC');
        $stmt->execute([$detailId]);
        $detailItems = $stmt->fetchAll();
    } else {
        flash('error', 'Pesanan tidak ditemukan atau bukan milik kantin Anda.');
        redirect('pesanan.php');
    }
}

$pageTitle   = $detail ? 'Detail Pesanan' : 'Pesanan';
$activeAdmin = 'pesanan';

require __DIR__ . '/_header.php';
?>

<?php if ($detail): ?>
    <?php
    $langkah = ['menunggu', 'diproses', 'siap', 'selesai'];
    $indexStatus = array_search($detail['status'], $langkah, true);
    ?>
    <div class="admin-toolbar">
        <a href="pesanan.php" class="btn btn-sm btn-ghost">&larr; Kembali ke Daftar Pesanan</a>
        <div class="toolbar-badges">
            <span class="<?= e(kelas_status($detail['status'])) ?>"><?= e(label_status($detail['status'])) ?></span>
            <span class="badge <?= $detail['status_bayar'] === 'lunas' ? 'badge-selesai' : 'badge-menunggu' ?>">
                <?= e(label_bayar($detail['status_bayar'])) ?>
            </span>
        </div>
    </div>

    <div class="admin-order-layout">
        <section class="admin-card glass">
            <div class="admin-card-head">
                <div>
                    <h2><?= e($detail['kode']) ?></h2>
                    <span class="muted">Dibuat <?= e(date('d M Y, H:i', strtotime($detail['created_at']))) ?> WIB</span>
                </div>
                <span class="queue-mini queue-mini-lg">#<?= str_pad((string) (int) $detail['nomor_antrean'], 3, '0', STR_PAD_LEFT) ?></span>
            </div>

            <?php if ($detail['status'] !== 'batal'): ?>
                <ol class="timeline timeline-admin">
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
                <div><span class="muted">Nama pemesan</span><strong><?= e($detail['nama_pemesan']) ?></strong></div>
                <div><span class="muted">Tipe</span><strong><?= e(label_tipe($detail['tipe'])) ?></strong></div>
                <div><span class="muted">Nomor meja</span><strong><?= $detail['no_meja'] ? e($detail['no_meja']) : '-' ?></strong></div>
                <div><span class="muted">Pembayaran</span><strong>Langsung di kantin</strong></div>
            </div>

            <div class="detail-items">
                <?php foreach ($detailItems as $item): ?>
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

            <?php if ($detail['catatan']): ?>
                <div class="detail-note"><strong>Catatan:</strong> <?= e($detail['catatan']) ?></div>
            <?php endif; ?>

            <div class="summary-row total-row">
                <span>Total</span>
                <strong><?= rupiah((int) $detail['total']) ?></strong>
            </div>
        </section>

        <aside class="admin-card glass admin-order-actions">
            <div class="admin-card-head">
                <h2>Tindakan</h2>
            </div>

            <?php if ($detail['status'] === 'batal'): ?>
                <p class="muted">Pesanan ini sudah dibatalkan. Stok sudah dikembalikan otomatis.</p>
            <?php elseif ($detail['status'] === 'selesai'): ?>
                <p class="muted">Pesanan sudah selesai. Tidak ada tindakan status lagi.</p>
            <?php else: ?>
                <div class="action-stack">
                    <?php if ($detail['status'] === 'menunggu'): ?>
                        <form method="post" action="pesanan.php">
                            <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">
                            <input type="hidden" name="aksi" value="status">
                            <input type="hidden" name="id" value="<?= (int) $detail['id'] ?>">
                            <input type="hidden" name="status" value="diproses">
                            <button type="submit" class="btn btn-primary btn-block">Proses Pesanan</button>
                        </form>
                    <?php elseif ($detail['status'] === 'diproses'): ?>
                        <form method="post" action="pesanan.php">
                            <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">
                            <input type="hidden" name="aksi" value="status">
                            <input type="hidden" name="id" value="<?= (int) $detail['id'] ?>">
                            <input type="hidden" name="status" value="siap">
                            <button type="submit" class="btn btn-primary btn-block">Tandai Siap Diambil</button>
                        </form>
                    <?php elseif ($detail['status'] === 'siap'): ?>
                        <form method="post" action="pesanan.php">
                            <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">
                            <input type="hidden" name="aksi" value="status">
                            <input type="hidden" name="id" value="<?= (int) $detail['id'] ?>">
                            <input type="hidden" name="status" value="selesai">
                            <button type="submit" class="btn btn-primary btn-block">Selesaikan Pesanan</button>
                        </form>
                    <?php endif; ?>

                    <form method="post" action="pesanan.php"
                          data-confirm="Batalkan pesanan ini? Stok akan dikembalikan otomatis.">
                        <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="aksi" value="status">
                        <input type="hidden" name="id" value="<?= (int) $detail['id'] ?>">
                        <input type="hidden" name="status" value="batal">
                        <button type="submit" class="btn btn-outline btn-block btn-sm">Batalkan Pesanan</button>
                    </form>
                </div>
            <?php endif; ?>

            <div class="admin-card-sep"></div>

            <h3 class="admin-mini-title">Pembayaran</h3>
            <form method="post" action="pesanan.php">
                <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="aksi" value="bayar">
                <input type="hidden" name="id" value="<?= (int) $detail['id'] ?>">
                <input type="hidden" name="status_bayar" value="<?= $detail['status_bayar'] === 'lunas' ? 'belum' : 'lunas' ?>">
                <button type="submit" class="btn <?= $detail['status_bayar'] === 'lunas' ? 'btn-ghost' : 'btn-primary' ?> btn-block">
                    <?= $detail['status_bayar'] === 'lunas' ? 'Tandai Belum Bayar' : 'Tandai Lunas' ?>
                </button>
            </form>
            <p class="field-hint">Tandai lunas setelah pembayaran diterima di kasir.</p>

            <div class="admin-card-sep"></div>
            <a href="pesanan.php" class="btn btn-ghost btn-block btn-sm">Kembali</a>
        </aside>
    </div>

<?php else: ?>
    <form method="get" action="pesanan.php" class="admin-filter glass">
        <div class="field">
            <label for="q">Cari</label>
            <input type="text" id="q" name="q" placeholder="Kode pesanan atau nama" value="<?= e($filterQ) ?>">
        </div>
        <div class="field">
            <label for="status">Status</label>
            <select id="status" name="status">
                <option value="">Semua status</option>
                <?php foreach ($statusValid as $s): ?>
                    <option value="<?= e($s) ?>" <?= $filterStatus === $s ? 'selected' : '' ?>><?= e(label_status($s)) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="field">
            <label for="tanggal">Tanggal</label>
            <input type="date" id="tanggal" name="tanggal" value="<?= e($filterTgl) ?>">
        </div>
        <div class="admin-filter-actions">
            <button type="submit" class="btn btn-primary">Terapkan</button>
            <a href="pesanan.php" class="btn btn-ghost btn-sm">Reset</a>
        </div>
    </form>

    <div class="admin-list-head">
        <p class="muted"><?= count($daftarPesanan) ?> pesanan ditampilkan (maksimal 100 terbaru).</p>
    </div>

    <?php if (!$daftarPesanan): ?>
        <div class="admin-card glass">
            <div class="empty-state empty-compact">
                <div class="empty-icon">&#9993;</div>
                <h3>Belum ada pesanan</h3>
                <p>Pesanan yang masuk ke <?= e($admin['kantin_nama']) ?> akan tampil di sini.</p>
            </div>
        </div>
    <?php else: ?>
        <div class="admin-card glass admin-table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Antrean</th>
                        <th>Kode / Pemesan</th>
                        <th>Tipe</th>
                        <th>Item</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th>Bayar</th>
                        <th>Waktu</th>
                        <th class="th-actions">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($daftarPesanan as $p): ?>
                        <tr>
                            <td><span class="queue-mini">#<?= str_pad((string) (int) $p['nomor_antrean'], 3, '0', STR_PAD_LEFT) ?></span></td>
                            <td>
                                <strong><?= e($p['kode']) ?></strong>
                                <span class="muted table-desc"><?= e($p['nama_pemesan']) ?></span>
                            </td>
                            <td>
                                <span class="muted"><?= e(label_tipe($p['tipe'])) ?></span>
                                <?php if ($p['no_meja']): ?><span class="table-desc">Meja <?= e($p['no_meja']) ?></span><?php endif; ?>
                            </td>
                            <td><?= (int) $p['jumlah_item'] ?> item</td>
                            <td><strong><?= rupiah((int) $p['total']) ?></strong></td>
                            <td><span class="<?= e(kelas_status($p['status'])) ?>"><?= e(label_status($p['status'])) ?></span></td>
                            <td>
                                <span class="badge <?= $p['status_bayar'] === 'lunas' ? 'badge-selesai' : 'badge-menunggu' ?>">
                                    <?= e(label_bayar($p['status_bayar'])) ?>
                                </span>
                            </td>
                            <td><span class="muted"><?= e(date('d/m H:i', strtotime($p['created_at']))) ?></span></td>
                            <td class="td-actions">
                                <a href="pesanan.php?id=<?= (int) $p['id'] ?>" class="btn btn-xs btn-outline">Detail</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
<?php endif; ?>

<?php require __DIR__ . '/_footer.php'; ?>
