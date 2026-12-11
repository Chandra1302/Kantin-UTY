<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

$admin    = require_admin();
$kantinId = (int) $admin['kantin_id'];
$id       = (int) ($_GET['id'] ?? 0);

$menu = null;
$varianDb = [];

if ($id > 0) {
    $stmt = db()->prepare('SELECT * FROM menu WHERE id = ? AND kantin_id = ? LIMIT 1');
    $stmt->execute([$id, $kantinId]);
    $menu = $stmt->fetch();

    if (!$menu) {
        flash('error', 'Menu tidak ditemukan atau bukan milik kantin Anda.');
        redirect('menu.php');
    }

    $stmt = db()->prepare('SELECT * FROM menu_varian WHERE menu_id = ? ORDER BY id ASC');
    $stmt->execute([$id]);
    foreach ($stmt->fetchAll() as $v) {
        $varianDb[$v['nama']] = $v;
    }
}

$errors = [];

$values = [
    'nama'      => $menu['nama'] ?? '',
    'kategori'  => $menu['kategori'] ?? 'makanan',
    'deskripsi' => $menu['deskripsi'] ?? '',
    'is_active' => isset($menu) ? (int) $menu['is_active'] : 1,
    'foto'      => $menu['foto'] ?? null,
];

$varianValues = [];
foreach (varian_untuk_kategori($values['kategori']) as $vn) {
    $v = $varianDb[$vn] ?? null;
    $varianValues[$vn] = [
        'harga' => $v ? (int) $v['harga'] : 0,
        'stok'  => $v ? (int) $v['stok'] : 0,
        'aktif' => $v ? (int) $v['is_active'] : 1,
    ];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $values['nama']      = trim((string) ($_POST['nama'] ?? ''));
    $values['kategori']  = (string) ($_POST['kategori'] ?? 'makanan');
    $values['deskripsi'] = trim((string) ($_POST['deskripsi'] ?? ''));
    $values['is_active'] = isset($_POST['is_active']) ? 1 : 0;

    if (mb_strlen($values['nama']) < 2 || mb_strlen($values['nama']) > 100) {
        $errors[] = 'Nama menu harus 2 - 100 karakter.';
    }

    if (!in_array($values['kategori'], ['makanan', 'minuman'], true)) {
        $errors[] = 'Kategori menu tidak valid.';
    }

    if (mb_strlen($values['deskripsi']) > 1000) {
        $errors[] = 'Deskripsi maksimal 1000 karakter.';
    }

    $inputHarga = $_POST['harga'] ?? [];
    $inputStok  = $_POST['stok'] ?? [];
    $inputAktif = $_POST['varian_aktif'] ?? [];

    $varianValues = [];
    $namaVarian = varian_untuk_kategori($values['kategori']);

    foreach ($namaVarian as $vn) {
        $h = $inputHarga[$vn] ?? null;
        $s = $inputStok[$vn] ?? null;

        if ($h === null || !is_numeric($h) || (int) $h < 0) {
            $errors[] = 'Harga varian ' . $vn . ' tidak valid.';
            $h = 0;
        }

        if ($s === null || !is_numeric($s) || (int) $s < 0) {
            $errors[] = 'Stok varian ' . $vn . ' tidak valid.';
            $s = 0;
        }

        if ((int) $h > 100000000) {
            $errors[] = 'Harga varian ' . $vn . ' terlalu besar.';
        }

        if ((int) $s > 1000000) {
            $errors[] = 'Stok varian ' . $vn . ' terlalu besar.';
        }

        $varianValues[$vn] = [
            'harga' => (int) $h,
            'stok'  => (int) $s,
            'aktif' => isset($inputAktif[$vn]) ? 1 : 0,
        ];
    }

    $fotoBaru = null;
    if (!empty($_FILES['foto']['name'])) {
        try {
            $fotoBaru = simpan_foto_menu($_FILES['foto']);
        } catch (RuntimeException $ex) {
            $errors[] = $ex->getMessage();
        }
    }

    if (!$errors) {
        $pdo = db();
        $fotoLama = $values['foto'];

        try {
            $pdo->beginTransaction();

            if ($id > 0) {
                $stmt = $pdo->prepare(
                    'UPDATE menu
                        SET nama = ?, deskripsi = ?, kategori = ?, is_active = ?
                      WHERE id = ? AND kantin_id = ?'
                );
                $stmt->execute([
                    $values['nama'],
                    $values['deskripsi'] !== '' ? $values['deskripsi'] : null,
                    $values['kategori'],
                    $values['is_active'],
                    $id,
                    $kantinId,
                ]);
            } else {
                $stmt = $pdo->prepare(
                    'INSERT INTO menu (kantin_id, nama, deskripsi, kategori, is_active)
                     VALUES (?, ?, ?, ?, ?)'
                );
                $stmt->execute([
                    $kantinId,
                    $values['nama'],
                    $values['deskripsi'] !== '' ? $values['deskripsi'] : null,
                    $values['kategori'],
                    $values['is_active'],
                ]);
                $id = (int) $pdo->lastInsertId();
            }

            if ($fotoBaru !== null) {
                $stmt = $pdo->prepare('UPDATE menu SET foto = ? WHERE id = ? AND kantin_id = ?');
                $stmt->execute([$fotoBaru, $id, $kantinId]);
                $values['foto'] = $fotoBaru;
            }

            $stmtVarian = $pdo->prepare(
                'INSERT INTO menu_varian (menu_id, nama, harga, stok, is_active)
                 VALUES (?, ?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE harga = VALUES(harga), stok = VALUES(stok), is_active = VALUES(is_active)'
            );

            foreach ($varianValues as $vn => $vv) {
                $stmtVarian->execute([$id, $vn, $vv['harga'], $vv['stok'], $vv['aktif']]);
            }

            $placeholders = implode(',', array_fill(0, count($namaVarian), '?'));
            $stmt = $pdo->prepare(
                "DELETE FROM menu_varian WHERE menu_id = ? AND nama NOT IN ($placeholders)"
            );
            $stmt->execute(array_merge([$id], $namaVarian));

            $pdo->commit();

            if ($fotoBaru !== null && $fotoLama) {
                hapus_foto_menu($fotoLama);
            }

            flash('success', 'Menu "' . $values['nama'] . '" berhasil disimpan.');
            redirect('menu.php');
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            if ($fotoBaru !== null) {
                hapus_foto_menu($fotoBaru);
            }

            $errors[] = APP_DEBUG
                ? 'Gagal menyimpan: ' . $ex->getMessage()
                : 'Gagal menyimpan menu. Silakan coba lagi.';
        }
    }
}

$pageTitle   = $id > 0 ? 'Ubah Menu' : 'Tambah Menu';
$activeAdmin = 'menu';

require __DIR__ . '/_header.php';
?>

<div class="admin-toolbar">
    <a href="menu.php" class="btn btn-sm btn-ghost">&larr; Kembali ke Daftar Menu</a>
    <span class="muted">Hanya untuk <?= e($admin['kantin_nama']) ?></span>
</div>

<?php if ($errors): ?>
    <div class="flash flash-error">
        <span class="flash-icon">!</span>
        <span><?= e(implode(' ', $errors)) ?></span>
    </div>
<?php endif; ?>

<form method="post" action="menu_form.php<?= $id > 0 ? '?id=' . $id : '' ?>"
      enctype="multipart/form-data" class="admin-form-layout">
    <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">

    <div class="admin-card glass">
        <div class="admin-card-head">
            <h2>Informasi Menu</h2>
        </div>

        <div class="field">
            <label for="nama">Nama Menu <span class="req">*</span></label>
            <input type="text" id="nama" name="nama" required maxlength="100"
                   placeholder="Contoh: Nasi Goreng Spesial" value="<?= e($values['nama']) ?>">
        </div>

        <div class="field">
            <label for="kategori">Kategori <span class="req">*</span></label>
            <select id="kategori" name="kategori" required data-kategori-select>
                <option value="makanan" <?= $values['kategori'] === 'makanan' ? 'selected' : '' ?>>Makanan</option>
                <option value="minuman" <?= $values['kategori'] === 'minuman' ? 'selected' : '' ?>>Minuman</option>
            </select>
            <p class="field-hint">Minuman otomatis memiliki varian Panas dan Dingin. Makanan memakai varian Reguler.</p>
        </div>

        <div class="field">
            <label for="deskripsi">Deskripsi</label>
            <textarea id="deskripsi" name="deskripsi" rows="3" maxlength="1000"
                      placeholder="Deskripsi singkat menu"><?= e($values['deskripsi']) ?></textarea>
        </div>

        <div class="field">
            <label>Varian, Harga &amp; Stok</label>

            <div class="variant-edit-group" data-kategori-group="makanan" <?= $values['kategori'] !== 'makanan' ? 'hidden' : '' ?>>
                <div class="variant-edit-row">
                    <span class="variant-edit-name">Reguler</span>
                    <div class="field">
                        <label for="harga_reguler">Harga (Rp)</label>
                        <input type="number" id="harga_reguler" name="harga[Reguler]" min="0" step="500"
                               value="<?= (int) ($varianValues['Reguler']['harga'] ?? 0) ?>">
                    </div>
                    <div class="field">
                        <label for="stok_reguler">Stok</label>
                        <input type="number" id="stok_reguler" name="stok[Reguler]" min="0" step="1"
                               value="<?= (int) ($varianValues['Reguler']['stok'] ?? 0) ?>">
                    </div>
                    <label class="check-inline">
                        <input type="checkbox" name="varian_aktif[Reguler]" value="1"
                               <?= (int) ($varianValues['Reguler']['aktif'] ?? 1) === 1 ? 'checked' : '' ?>>
                        Aktif
                    </label>
                </div>
            </div>

            <div class="variant-edit-group" data-kategori-group="minuman" <?= $values['kategori'] !== 'minuman' ? 'hidden' : '' ?>>
                <?php foreach (['Panas', 'Dingin'] as $vn): ?>
                    <div class="variant-edit-row">
                        <span class="variant-edit-name"><?= e($vn) ?></span>
                        <div class="field">
                            <label for="harga_<?= strtolower($vn) ?>">Harga (Rp)</label>
                            <input type="number" id="harga_<?= strtolower($vn) ?>" name="harga[<?= e($vn) ?>]" min="0" step="500"
                                   value="<?= (int) ($varianValues[$vn]['harga'] ?? 0) ?>">
                        </div>
                        <div class="field">
                            <label for="stok_<?= strtolower($vn) ?>">Stok</label>
                            <input type="number" id="stok_<?= strtolower($vn) ?>" name="stok[<?= e($vn) ?>]" min="0" step="1"
                                   value="<?= (int) ($varianValues[$vn]['stok'] ?? 0) ?>">
                        </div>
                        <label class="check-inline">
                            <input type="checkbox" name="varian_aktif[<?= e($vn) ?>]" value="1"
                                   <?= (int) ($varianValues[$vn]['aktif'] ?? 1) === 1 ? 'checked' : '' ?>>
                            Aktif
                        </label>
                    </div>
                <?php endforeach; ?>
            </div>

            <p class="field-hint">Stok 0 akan menampilkan menu sebagai "Habis" pada halaman pengunjung.</p>
        </div>
    </div>

    <aside class="admin-card glass admin-form-side">
        <div class="admin-card-head">
            <h2>Foto &amp; Status</h2>
        </div>

        <div class="photo-preview <?= $values['foto'] ? 'has-photo' : 'is-placeholder' ?>"
             data-photo-preview
             <?php if ($values['foto']): ?>style="background-image:url('../<?= e($values['foto']) ?>')"<?php endif; ?>>
            <?php if (!$values['foto']): ?>
                <span>Belum ada foto</span>
            <?php endif; ?>
        </div>

        <div class="field">
            <label for="foto">Upload Foto</label>
            <input type="file" id="foto" name="foto" accept="image/jpeg,image/png,image/webp,image/gif" data-photo-input>
            <p class="field-hint">JPG, PNG, WEBP, atau GIF. Maksimal 2 MB.</p>
        </div>

        <label class="switch-row">
            <span>
                <strong>Menu aktif</strong>
                <small class="muted">Tampilkan menu di halaman pengunjung</small>
            </span>
            <input type="checkbox" name="is_active" value="1" class="switch-input" <?= $values['is_active'] === 1 ? 'checked' : '' ?>>
        </label>

        <div class="admin-form-actions">
            <button type="submit" class="btn btn-primary btn-block">Simpan Menu</button>
            <a href="menu.php" class="btn btn-ghost btn-block btn-sm">Batal</a>
        </div>
    </aside>
</form>

<?php require __DIR__ . '/_footer.php'; ?>
