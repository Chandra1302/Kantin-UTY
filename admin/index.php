<?php
// admin/index.php - dashboard admin per kantin (CRUD menu + kelola status pesanan)
require __DIR__ . '/auth.php';
require_admin();

$kantinSaya = admin_kantin();
$err = '';
$ok = '';

// --- UPDATE STATUS PESANAN (hanya untuk pesanan kantin ini) ---
if (isset($_GET['status_pesanan'])) {
    $pid = (int)$_GET['status_pesanan'];
    $statusBaru = trim($_GET['status'] ?? '');
    $allowed = ['menunggu', 'diterima', 'diproses', 'selesai'];
    if ($pid > 0 && in_array($statusBaru, $allowed, true)) {
        $stmt = mysqli_prepare($conn, 'UPDATE pesanan SET status = ?, diupdate_pada = NOW() WHERE id = ? AND kantin = ?');
        mysqli_stmt_bind_param($stmt, 'sis', $statusBaru, $pid, $kantinSaya);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        header('Location: index.php?msg=status');
        exit;
    }
}

// --- HAPUS MENU (hanya menu kantin ini) ---
if (isset($_GET['hapus'])) {
    $id = (int)$_GET['hapus'];
    if ($id > 0) {
        $stmt = mysqli_prepare($conn, 'DELETE FROM menu WHERE id = ? AND kantin = ?');
        mysqli_stmt_bind_param($stmt, 'is', $id, $kantinSaya);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        header('Location: index.php?msg=hapus');
        exit;
    }
}

// --- TAMBAH / EDIT MENU (kantin dikunci ke akun yang login) ---
$edit = null;
if (isset($_GET['edit'])) {
    $id = (int)$_GET['edit'];
    $stmt = mysqli_prepare($conn, 'SELECT * FROM menu WHERE id = ? AND kantin = ? LIMIT 1');
    mysqli_stmt_bind_param($stmt, 'is', $id, $kantinSaya);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $edit = $res ? mysqli_fetch_assoc($res) : null;
    mysqli_stmt_close($stmt);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)($_POST['id'] ?? 0);
    $nama_menu = trim($_POST['nama_menu'] ?? '');
    $deskripsi = trim($_POST['deskripsi'] ?? '');
    $harga = (int)($_POST['harga'] ?? 0);
    $kategori = trim($_POST['kategori'] ?? 'Makanan');
    // Simpan NAMA FILE SAJA (tanpa URL/path folder); foto ditaruh di folder img/
    $gambarRaw = trim($_POST['gambar'] ?? '');
    $gambar = $gambarRaw !== '' ? basename($gambarRaw) : '';
    if ($kategori !== 'Minuman') $kategori = 'Makanan';

    if ($nama_menu === '' || $harga < 0) {
        $err = 'Nama menu dan harga wajib diisi.';
    } else {
        if ($id > 0) {
            $stmt = mysqli_prepare($conn, 'UPDATE menu SET nama_menu=?, deskripsi=?, harga=?, kategori=?, gambar=? WHERE id=? AND kantin=?');
            mysqli_stmt_bind_param($stmt, 'ssissis', $nama_menu, $deskripsi, $harga, $kategori, $gambar, $id, $kantinSaya);
            $okact = mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            if ($okact) { header('Location: index.php?msg=edit'); exit; }
            $err = 'Gagal mengubah menu.';
        } else {
            $stmt = mysqli_prepare($conn, 'INSERT INTO menu (kantin, nama_menu, deskripsi, harga, kategori, gambar) VALUES (?, ?, ?, ?, ?, ?)');
            mysqli_stmt_bind_param($stmt, 'sssiss', $kantinSaya, $nama_menu, $deskripsi, $harga, $kategori, $gambar);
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
    if ($_GET['msg'] === 'status') $ok = 'Status pesanan berhasil diperbarui.';
}

// --- AMBIL MENU KANTIN INI SAJA ---
$menus = [];
$stmt = mysqli_prepare($conn, 'SELECT * FROM menu WHERE kantin = ? ORDER BY id DESC');
mysqli_stmt_bind_param($stmt, 's', $kantinSaya);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
if ($res) {
    while ($row = mysqli_fetch_assoc($res)) $menus[] = $row;
    mysqli_free_result($res);
}
mysqli_stmt_close($stmt);

// --- AMBIL PESANAN KANTIN INI SAJA ---
$pesanan = [];
$stmt = mysqli_prepare($conn, 'SELECT * FROM pesanan WHERE kantin = ? ORDER BY id DESC LIMIT 30');
mysqli_stmt_bind_param($stmt, 's', $kantinSaya);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
if ($res) {
    while ($row = mysqli_fetch_assoc($res)) {
        $row['id'] = (int)$row['id'];
        $row['items'] = [];
        $pesanan[$row['id']] = $row;
    }
    mysqli_free_result($res);
}
mysqli_stmt_close($stmt);

if (count($pesanan) > 0) {
    $ids = implode(',', array_map('intval', array_keys($pesanan)));
    $res2 = mysqli_query($conn, "SELECT * FROM pesanan_item WHERE pesanan_id IN ($ids) ORDER BY id ASC");
    if ($res2) {
        while ($it = mysqli_fetch_assoc($res2)) {
            $pid = (int)$it['pesanan_id'];
            if (isset($pesanan[$pid])) $pesanan[$pid]['items'][] = $it;
        }
        mysqli_free_result($res2);
    }
}
$pesanan = array_values($pesanan);

function next_status_action($status) {
    if ($status === 'menunggu') return ['diterima', 'Terima'];
    if ($status === 'diterima') return ['diproses', 'Proses'];
    if ($status === 'diproses') return ['selesai', 'Selesaikan'];
    return null;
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
  <title>Dashboard <?php echo e($kantinSaya); ?> - KANTIN UTY</title>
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
        <a href="../pesanan.php">Pesanan</a>
        <a href="index.php" class="active">Admin</a>
      </nav>
    </div>
  </header>

  <main>
    <div class="container">
      <h1 class="page-title">Dashboard Admin</h1>
      <p class="lead">Halo, <strong><?php echo e($_SESSION['admin_nama']); ?></strong>. Anda login sebagai pengelola <strong><?php echo e($kantinSaya); ?></strong> — hanya dapat mengedit menu dan memproses pesanan <?php echo e($kantinSaya); ?>.</p>
      <div class="actions" style="margin-bottom:18px;">
        <a class="btn btn-secondary" href="../menu.php">Lihat Menu Publik</a>
        <a class="btn btn-secondary" href="../pesanan.php">Lihat Daftar Pesanan</a>
        <a class="btn btn-secondary" href="logout.php">Logout</a>
      </div>

      <?php if ($err): ?><p class="order-status err" style="display:block; margin-bottom:12px;"><?php echo e($err); ?></p><?php endif; ?>
      <?php if ($ok): ?><p class="order-status ok" style="display:block; margin-bottom:12px;"><?php echo e($ok); ?></p><?php endif; ?>

      <section class="section">
        <h2>Kelola Menu <?php echo e($kantinSaya); ?></h2>
        <div class="admin-layout">
          <div class="card admin-form-card">
            <h3 style="margin:0 0 12px; font-size:1.2rem; color:#1f3b2f;"><?php echo $edit ? 'Edit Menu' : 'Tambah Menu'; ?></h3>
            <form method="post" action="index.php<?php echo $edit ? '?edit='.(int)$edit['id'] : ''; ?>">
              <input type="hidden" name="id" value="<?php echo $edit ? (int)$edit['id'] : 0; ?>">

              <label class="form-label" for="kantin">Kantin</label>
              <input class="form-input" id="kantin" type="text" value="<?php echo e($kantinSaya); ?>" readonly style="background:#eef5f1; font-weight:600;">
              <p class="muted" style="margin:-4px 0 12px; font-size:0.85rem;">Kantin terkunci sesuai akun login Anda.</p>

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

              <label class="form-label" for="gambar">Nama File Foto</label>
              <input class="form-input" type="text" id="gambar" name="gambar" maxlength="255" placeholder="contoh: ayam-geprek.jpg" value="<?php echo e($edit['gambar'] ?? ''); ?>">
              <p class="muted" style="margin:-4px 0 12px; font-size:0.85rem;">Isi <strong>nama file foto</strong> saja (bukan link). Letakkan file foto di folder <code>img/</code>, sama seperti <code>img/UTY.jpeg</code>.</p>

              <div class="actions" style="margin-top:14px;">
                <button type="submit" class="btn"><?php echo $edit ? 'Simpan Perubahan' : 'Tambah Menu'; ?></button>
                <?php if ($edit): ?><a class="btn btn-secondary" href="index.php">Batal</a><?php endif; ?>
              </div>
            </form>
          </div>

          <div class="card admin-table-card">
            <h3 style="margin:0 0 12px; font-size:1.2rem; color:#1f3b2f;">Daftar Menu <?php echo e($kantinSaya); ?> (<?php echo count($menus); ?>)</h3>
            <div class="table-wrap">
              <table class="admin-table">
                <thead>
                  <tr>
                    <th>Menu</th>
                    <th>Kategori</th>
                    <th>Harga</th>
                    <th>Gambar</th>
                    <th>Aksi</th>
                  </tr>
                </thead>
                <tbody>
                  <?php if (count($menus) === 0): ?>
                    <tr><td colspan="5" class="muted">Belum ada menu di <?php echo e($kantinSaya); ?>.</td></tr>
                  <?php endif; ?>
                  <?php foreach ($menus as $m): ?>
                    <tr>
                      <td>
                        <strong><?php echo e($m['nama_menu']); ?></strong><br>
                        <span class="muted"><?php echo e($m['deskripsi']); ?></span>
                      </td>
                      <td><?php echo e($m['kategori']); ?></td>
                      <td>Rp <?php echo number_format((int)$m['harga'], 0, ',', '.'); ?></td>
                      <td>
                        <?php if (!empty($m['gambar'])): ?>
                          <img class="admin-thumb" src="../img/<?php echo e($m['gambar']); ?>" alt="<?php echo e($m['nama_menu']); ?>" loading="lazy">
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
      </section>

      <section class="section">
        <h2>Pesanan Masuk — <?php echo e($kantinSaya); ?></h2>
        <p class="lead">Terima, proses, dan selesaikan pesanan untuk <?php echo e($kantinSaya); ?>.</p>
        <div class="card admin-table-card" style="padding:18px;">
          <div class="table-wrap">
            <table class="admin-table">
              <thead>
                <tr>
                  <th>Tanggal</th>
                  <th>Pemesan &amp; Status</th>
                  <th>Item</th>
                  <th>Total</th>
                  <th>Aksi Status</th>
                </tr>
              </thead>
              <tbody>
                <?php if (count($pesanan) === 0): ?>
                  <tr><td colspan="5" class="muted">Belum ada pesanan masuk di <?php echo e($kantinSaya); ?>.</td></tr>
                <?php endif; ?>
                <?php foreach ($pesanan as $p): ?>
                  <?php $next = next_status_action($p['status']); ?>
                  <tr>
                    <td>
                      <?php echo e($p['tanggal']); ?>
                      <div class="riwayat-kantin"><?php echo e($p['kantin']); ?></div>
                    </td>
                    <td>
                      <strong><?php echo e($p['nama_pemesan']); ?></strong>
                      <?php echo status_badge($p['status']); ?>
                    </td>
                    <td>
                      <?php if (count($p['items']) === 0): ?>-<?php endif; ?>
                      <?php foreach ($p['items'] as $it): ?>
                        <div><?php echo e($it['nama_menu']); ?> x<?php echo (int)$it['qty']; ?></div>
                      <?php endforeach; ?>
                    </td>
                    <td><strong>Rp <?php echo number_format((int)$p['total'], 0, ',', '.'); ?></strong></td>
                    <td class="admin-actions">
                      <?php if ($next): ?>
                        <a class="btn btn-sm" href="index.php?status_pesanan=<?php echo (int)$p['id']; ?>&amp;status=<?php echo e($next[0]); ?>"><?php echo e($next[1]); ?></a>
                      <?php else: ?>
                        <span class="muted">Selesai</span>
                      <?php endif; ?>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      </section>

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
