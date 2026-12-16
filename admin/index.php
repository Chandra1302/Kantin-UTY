<?php
// admin/index.php - dashboard CRUD menu (sederhana)
require __DIR__ . '/auth.php';
require_admin();

$err = '';
$ok = '';

// --- HAPUS ---
if (isset($_GET['hapus'])) {
    $id = (int)$_GET['hapus'];
    if ($id > 0) {
        $stmt = mysqli_prepare($conn, 'DELETE FROM menu WHERE id = ?');
        mysqli_stmt_bind_param($stmt, 'i', $id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        header('Location: index.php?msg=hapus');
        exit;
    }
}

// --- TAMBAH / EDIT ---
$edit = null;
if (isset($_GET['edit'])) {
    $id = (int)$_GET['edit'];
    $res = mysqli_query($conn, "SELECT * FROM menu WHERE id = $id LIMIT 1");
    $edit = $res ? mysqli_fetch_assoc($res) : null;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)($_POST['id'] ?? 0);
    $kantin = trim($_POST['kantin'] ?? '');
    $nama_menu = trim($_POST['nama_menu'] ?? '');
    $deskripsi = trim($_POST['deskripsi'] ?? '');
    $harga = (int)($_POST['harga'] ?? 0);
    $kategori = trim($_POST['kategori'] ?? 'Makanan');
    $gambar = trim($_POST['gambar'] ?? '');

    if ($kantin === '' || $nama_menu === '' || $harga < 0) {
        $err = 'Kantin, nama menu, dan harga wajib diisi.';
    } else {
        if ($id > 0) {
            $stmt = mysqli_prepare($conn, 'UPDATE menu SET kantin=?, nama_menu=?, deskripsi=?, harga=?, kategori=?, gambar=? WHERE id=?');
            mysqli_stmt_bind_param($stmt, 'sssissi', $kantin, $nama_menu, $deskripsi, $harga, $kategori, $gambar, $id);
            $okact = mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            if ($okact) { header('Location: index.php?msg=edit'); exit; }
            $err = 'Gagal mengubah menu.';
        } else {
            $stmt = mysqli_prepare($conn, 'INSERT INTO menu (kantin, nama_menu, deskripsi, harga, kategori, gambar) VALUES (?, ?, ?, ?, ?, ?)');
            mysqli_stmt_bind_param($stmt, 'sssiss', $kantin, $nama_menu, $deskripsi, $harga, $kategori, $gambar);
            $okact = mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            if ($okact) { header('Location: index.php?msg=tambah'); exit; }
            $err = 'Gagal menambah menu.';
        }
    }
}

if (isset($_GET['msg'])) {
    if ($_GET['msg'] === 'tambah') $ok = 'Menu berhasil ditambah.';
    if ($_GET['msg'] === 'edit') $ok = 'Menu berhasil diubah.';
    if ($_GET['msg'] === 'hapus') $ok = 'Menu berhasil dihapus.';
}

$menus = [];
$res = mysqli_query($conn, 'SELECT * FROM menu ORDER BY kantin ASC, id DESC');
if ($res) {
    while ($row = mysqli_fetch_assoc($res)) $menus[] = $row;
    mysqli_free_result($res);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
  <meta http-equiv="Pragma" content="no-cache">
  <meta http-equiv="Expires" content="0">
  <title>Dashboard Admin - KANTIN UTY</title>
  <link rel="stylesheet" href="../CSS/style.css?v=20261216f">
</head>
<body>
  <header class="site-header">
    <div class="container header-inner">
      <a class="brand" href="../index.html">KANTIN <span>UTY</span></a>
      <nav class="nav" aria-label="Navigasi utama">
        <a href="../index.html">Beranda</a>
        <a href="../kantin.html">Kantin</a>
        <a href="../menu.php">Menu</a>
        <a href="../pesanan.html">Pesanan</a>
        <a href="index.php" class="active">Admin</a>
      </nav>
    </div>
  </header>

  <main>
    <div class="container">
      <h1 class="page-title">Dashboard Admin</h1>
      <p class="lead">Halo, <strong><?php echo e($_SESSION['admin_nama']); ?></strong>. Kelola menu kantin di sini.</p>
      <div class="actions" style="margin-bottom:18px;">
        <a class="btn btn-secondary" href="../menu.php">Lihat Menu Publik</a>
        <a class="btn btn-secondary" href="logout.php">Logout</a>
      </div>

      <?php if ($err): ?><p class="order-status err" style="display:block; margin-bottom:12px;"><?php echo e($err); ?></p><?php endif; ?>
      <?php if ($ok): ?><p class="order-status ok" style="display:block; margin-bottom:12px;"><?php echo e($ok); ?></p><?php endif; ?>

      <div class="admin-layout">
        <div class="card admin-form-card">
          <h2 style="margin:0 0 12px; font-size:1.2rem; color:#1f3b2f;"><?php echo $edit ? 'Edit Menu' : 'Tambah Menu'; ?></h2>
          <form method="post" action="index.php<?php echo $edit ? '?edit='.(int)$edit['id'] : ''; ?>">
            <input type="hidden" name="id" value="<?php echo $edit ? (int)$edit['id'] : 0; ?>">

            <label class="form-label" for="kantin">Kantin</label>
            <select class="form-input" id="kantin" name="kantin" required>
              <?php
                $opsi = ['Kantin 1','Kantin 2','Kantin 3','Kantin 4','Kantin 5','Kantin 6'];
                $valK = $edit['kantin'] ?? 'Kantin 1';
                foreach ($opsi as $o) {
                  $sel = ($valK === $o) ? 'selected' : '';
                  echo '<option value="'.e($o).'" '.$sel.'>'.e($o).'</option>';
                }
              ?>
            </select>

            <label class="form-label" for="nama_menu">Nama Menu</label>
            <input class="form-input" type="text" id="nama_menu" name="nama_menu" required maxlength="100" value="<?php echo e($edit['nama_menu'] ?? ''); ?>">

            <label class="form-label" for="deskripsi">Deskripsi</label>
            <input class="form-input" type="text" id="deskripsi" name="deskripsi" maxlength="255" value="<?php echo e($edit['deskripsi'] ?? ''); ?>">

            <label class="form-label" for="harga">Harga (angka saja)</label>
            <input class="form-input" type="number" id="harga" name="harga" required min="0" value="<?php echo e($edit['harga'] ?? ''); ?>">

            <label class="form-label" for="kategori">Kategori</label>
            <select class="form-input" id="kategori" name="kategori">
              <?php $kat = $edit['kategori'] ?? 'Makanan'; ?>
              <option value="Makanan" <?php echo $kat==='Makanan'?'selected':''; ?>>Makanan</option>
              <option value="Minuman" <?php echo $kat==='Minuman'?'selected':''; ?>>Minuman</option>
            </select>

            <label class="form-label" for="gambar">Link Gambar (URL) / path lokal</label>
            <input class="form-input" type="text" id="gambar" name="gambar" maxlength="255" placeholder="https://... atau img/nama.jpg" value="<?php echo e($edit['gambar'] ?? ''); ?>">
            <p class="muted" style="margin:-4px 0 12px; font-size:0.85rem;">Contoh: <code>https://images.unsplash.com/...</code> atau simpan foto ke folder <code>img/</code> lalu isi <code>img/nama.jpg</code>.</p>

            <div class="actions">
              <button type="submit" class="btn"><?php echo $edit ? 'Simpan Perubahan' : 'Tambah Menu'; ?></button>
              <?php if ($edit): ?><a class="btn btn-secondary" href="index.php">Batal</a><?php endif; ?>
            </div>
          </form>
        </div>

        <div class="card admin-table-card">
          <h2 style="margin:0 0 12px; font-size:1.2rem; color:#1f3b2f;">Daftar Menu</h2>
          <div class="table-wrap">
            <table class="admin-table">
              <thead>
                <tr>
                  <th>Kantin</th>
                  <th>Menu</th>
                  <th>Kategori</th>
                  <th>Harga</th>
                  <th>Gambar</th>
                  <th>Aksi</th>
                </tr>
              </thead>
              <tbody>
                <?php if (count($menus) === 0): ?>
                  <tr><td colspan="6" class="muted">Belum ada menu.</td></tr>
                <?php endif; ?>
                <?php foreach ($menus as $m): ?>
                  <tr>
                    <td><?php echo e($m['kantin']); ?></td>
                    <td>
                      <strong><?php echo e($m['nama_menu']); ?></strong><br>
                      <span class="muted"><?php echo e($m['deskripsi']); ?></span>
                    </td>
                    <td><?php echo e($m['kategori']); ?></td>
                    <td>Rp <?php echo number_format((int)$m['harga'], 0, ',', '.'); ?></td>
                    <td>
                      <?php if (!empty($m['gambar'])): ?>
                        <img class="admin-thumb" src="<?php echo e($m['gambar']); ?>" alt="<?php echo e($m['nama_menu']); ?>">
                      <?php else: ?>
                        <span class="muted">-</span>
                      <?php endif; ?>
                    </td>
                    <td class="admin-actions">
                      <a class="btn btn-secondary btn-sm" href="index.php?edit=<?php echo (int)$m['id']; ?>">Edit</a>
                      <a class="btn btn-danger btn-sm" href="index.php?hapus=<?php echo (int)$m['id']; ?>" onclick="return confirm('Hapus menu ini?');">Hapus</a>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <div class="card" style="margin-top:20px;">
        <h2 style="margin:0 0 8px; font-size:1.1rem; color:#1f3b2f;">Catatan transparansi</h2>
        <p style="margin:0; color:#444;">Estimasi penggunaan bantuan AI pada proyek ini: <strong>&lt; 35%</strong> (struktur kode, alur PHP-MySQL, dan logika JS dibuat sederhana agar mudah dipahami dan dikembangkan kembali secara manual).</p>
      </div>
    </div>
  </main>

  <footer class="site-footer">
    <div class="container footer-inner">
      <p>&copy; 2026 KANTIN UTY</p>
      <p>Universitas Teknologi Yogyakarta</p>
    </div>
  </footer>
</body>
</html>
