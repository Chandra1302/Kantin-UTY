<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

$admin = require_admin();
$kantinId = (int) $admin['kantin_id'];

// Aksi hapus menu
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    verify_csrf();

    $menuId = (int) ($_POST['id'] ?? 0);

    // Scope: menu harus milik kantin admin yang login
    $stmt = db()->prepare('SELECT id, nama, foto FROM menu WHERE id = ? AND kantin_id = ? LIMIT 1');
    $stmt->execute([$menuId, $kantinId]);
    $menu = $stmt->fetch();

    if (!$menu) {
        flash('error', 'Menu tidak ditemukan atau bukan milik kantin Anda.');
        redirect('menu.php');
    }

    $stmt = db()->prepare('DELETE FROM menu WHERE id = ? AND kantin_id = ?');
    $stmt->execute([$menuId, $kantinId]);

    hapus_foto_menu($menu['foto']);
    flash('success', 'Menu "' . $menu['nama'] . '" berhasil dihapus.');
    redirect('menu.php');
}

if (isset($_GET['tambah'])) {
    redirect('menu_form.php');
}

$pageTitle   = 'Menu & Stok';
$activeAdmin = 'menu';

require __DIR__ . '/_header.php';

$stmt = db()->prepare(
    'SELECT * FROM menu
      WHERE kantin_id = ?
      ORDER BY is_active DESC, kategori ASC, nama ASC'
);
$stmt->execute([$kantinId]);
$menuList = $stmt->fetchAll();

$stmt = db()->prepare(
    'SELECT v.*
       FROM menu_varian v
       JOIN menu m ON m.id = v.menu_id
      WHERE m.kantin_id = ?
      ORDER BY v.id ASC'
);
$stmt->execute([$kantinId]);
$varianByMenu = [];
foreach ($stmt->fetchAll() as $v) {
    $varianByMenu[(int) $v['menu_id']][] = $v;
}
?>

<div class="admin-toolbar">
    <div>
        <p class="muted">Kelola menu, harga, dan stok khusus <strong><?= e($admin['kantin_nama']) ?></strong>.</p>
    </div>
    <a href="menu_form.php" class="btn btn-primary">+ Tambah Menu</a>
</div>

<?php if (!$menuList): ?>
    <div class="admin-card glass">
        <div class="empty-state empty-compact">
            <div class="empty-icon">&#127858;</div>
            <h3>Belum ada menu</h3>
            <p>Tambahkan menu pertama Anda. Menu bisa berupa makanan atau minuman dengan varian harga dan stok.</p>
            <a href="menu_form.php" class="btn btn-primary">Tambah Menu Pertama</a>
        </div>
    </div>
<?php else: ?>
    <div class="admin-card glass admin-table-wrap">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Menu</th>
                    <th>Kategori</th>
                    <th>Varian, Harga &amp; Stok</th>
                    <th>Total Stok</th>
                    <th>Status</th>
                    <th class="th-actions">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($menuList as $m): ?>
                    <?php
                    $varianList = $varianByMenu[(int) $m['id']] ?? [];
                    $totalStok  = array_sum(array_map(static fn ($v) => (int) $v['stok'], $varianList));
                    ?>
                    <tr>
                        <td>
                            <div class="table-menu">
                                <div class="table-thumb <?= $m['foto'] ? 'has-photo' : 'is-placeholder' ?>"
                                     <?php if ($m['foto']): ?>style="background-image:url('../<?= e($m['foto']) ?>')"<?php endif; ?>>
                                    <?php if (!$m['foto']): ?><?= e(mb_strtoupper(mb_substr($m['nama'], 0, 1))) ?><?php endif; ?>
                                </div>
                                <div>
                                    <strong><?= e($m['nama']) ?></strong>
                                    <span class="muted table-desc"><?= e(mb_strimwidth($m['deskripsi'] ?: '-', 0, 60, '...')) ?></span>
                                </div>
                            </div>
                        </td>
                        <td><span class="badge badge-netral"><?= e(label_kategori($m['kategori'])) ?></span></td>
                        <td>
                            <div class="varian-chips">
                                <?php if (!$varianList): ?>
                                    <span class="muted">Belum ada varian</span>
                                <?php else: ?>
                                    <?php foreach ($varianList as $v): ?>
                                        <span class="varian-chip <?= (int) $v['stok'] === 0 ? 'is-empty' : '' ?> <?= (int) $v['is_active'] !== 1 ? 'is-off' : '' ?>">
                                            <strong><?= e($v['nama']) ?></strong>
                                            <?= rupiah((int) $v['harga']) ?>
                                            <span class="varian-chip-stok">stok <?= (int) $v['stok'] ?></span>
                                        </span>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td><strong class="<?= $totalStok === 0 ? 'text-danger' : '' ?>"><?= $totalStok ?></strong></td>
                        <td>
                            <span class="badge <?= (int) $m['is_active'] === 1 ? 'badge-selesai' : 'badge-batal' ?>">
                                <?= (int) $m['is_active'] === 1 ? 'Aktif' : 'Nonaktif' ?>
                            </span>
                        </td>
                        <td class="td-actions">
                            <a href="menu_form.php?id=<?= (int) $m['id'] ?>" class="btn btn-xs btn-outline">Edit</a>
                            <form method="post" action="menu.php" class="inline-form"
                                  data-confirm="Hapus menu &quot;<?= e($m['nama']) ?>&quot;? Riwayat pesanan tetap tersimpan.">
                                <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= (int) $m['id'] ?>">
                                <button type="submit" class="btn btn-xs btn-danger">Hapus</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/_footer.php'; ?>
