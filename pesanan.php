<?php
// pesanan.php - daftar pesanan dari database (PHP native, tanpa JavaScript)
require __DIR__ . '/api/db.php';

function e($str) { return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8'); }
function status_label($status) {
    $map = ['menunggu' => 'Menunggu', 'diterima' => 'Diterima', 'diproses' => 'Diproses', 'selesai' => 'Selesai'];
    return $map[$status] ?? 'Menunggu';
}

$baru = isset($_GET['baru']);

$pesanan = [];
$res = mysqli_query($conn, "SELECT id, nama_pemesan, kantin, total, status, tanggal FROM pesanan ORDER BY id DESC LIMIT 20");
if ($res) {
    while ($row = mysqli_fetch_assoc($res)) {
        $row['id'] = (int)$row['id'];
        $row['items'] = [];
        $pesanan[$row['id']] = $row;
    }
    mysqli_free_result($res);
}

if (count($pesanan) > 0) {
    $ids = implode(',', array_map('intval', array_keys($pesanan)));
    $res2 = mysqli_query($conn, "SELECT pesanan_id, nama_menu, qty, subtotal FROM pesanan_item WHERE pesanan_id IN ($ids) ORDER BY id ASC");
    if ($res2) {
        while ($it = mysqli_fetch_assoc($res2)) {
            $pid = (int)$it['pesanan_id'];
            if (isset($pesanan[$pid])) $pesanan[$pid]['items'][] = $it;
        }
        mysqli_free_result($res2);
    }
}
$pesanan = array_values($pesanan);
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
  <meta http-equiv="Pragma" content="no-cache">
  <meta http-equiv="Expires" content="0">
  <!-- Meta refresh HTML murni: halaman otomatis dimuat ulang tiap 10 detik untuk cek status -->
  <meta http-equiv="refresh" content="10">
  <title>Pesanan - KANTIN UTY</title>
  <link rel="stylesheet" href="CSS/style.css?v=20261216f">
</head>
<body>
  <header class="site-header">
    <div class="container header-inner">
      <a class="brand" href="index.html">KANTIN <span>UTY</span></a>
      <nav class="nav" aria-label="Navigasi utama">
        <a href="index.html">Beranda</a>
        <a href="kantin.html">Kantin</a>
        <a href="menu.php">Menu</a>
        <a href="pesanan.php" class="active">Pesanan</a>
        <a href="admin/login.php">Admin</a>
      </nav>
    </div>
  </header>

  <main>
    <div class="container">
      <h1 class="page-title">Daftar Pesanan</h1>
      <p class="lead">Pesanan yang sudah masuk. Lihat kantin tujuan di bawah tanggal dan status pemesanan di samping nama (otomatis diperbarui tiap 10 detik).</p>

      <?php if ($baru): ?>
        <p class="order-status ok" style="display:block; margin-bottom:12px;">Pesanan berhasil dikirim. Pantau status pesanan di bawah ini.</p>
      <?php endif; ?>

      <div class="actions" style="margin-bottom:16px;">
        <a class="btn btn-secondary" href="pesanan.php">Muat Ulang</a>
        <a class="btn" href="menu.php">Tambah Pesanan</a>
      </div>

      <div class="riwayat-list">
        <?php if (count($pesanan) === 0): ?>
          <p class="cart-empty">Belum ada pesanan masuk.</p>
        <?php endif; ?>
        <?php foreach ($pesanan as $p): ?>
          <div class="riwayat-card">
            <div class="riwayat-head">
              <div class="riwayat-head-left">
                <strong>#<?php echo (int)$p['id']; ?> - <?php echo e($p['nama_pemesan']); ?></strong>
                <span class="status-badge status-<?php echo e($p['status']); ?>"><?php echo e(status_label($p['status'])); ?></span>
              </div>
              <span class="riwayat-total">Rp <?php echo number_format((int)$p['total'], 0, ',', '.'); ?></span>
            </div>
            <div class="riwayat-meta">
              <?php echo e($p['tanggal']); ?>
              <div class="riwayat-kantin"><?php echo e($p['kantin']); ?></div>
            </div>
            <ul class="riwayat-items">
              <?php foreach ($p['items'] as $it): ?>
                <li><?php echo e($it['nama_menu']); ?> x<?php echo (int)$it['qty']; ?> <span class="muted">(Rp <?php echo number_format((int)$it['subtotal'], 0, ',', '.'); ?>)</span></li>
              <?php endforeach; ?>
            </ul>
          </div>
        <?php endforeach; ?>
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
