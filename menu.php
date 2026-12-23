<?php
// menu.php - menu publik (ambil dari database)
require __DIR__ . '/api/db.php';

$menus = [];
$res = mysqli_query($conn, "SELECT * FROM menu ORDER BY kantin ASC, kategori ASC, id ASC");
if ($res) {
    while ($row = mysqli_fetch_assoc($res)) $menus[] = $row;
    mysqli_free_result($res);
}

// kelompokkan per kantin
$byKantin = [];
foreach ($menus as $m) {
    $k = $m['kantin'];
    if (!isset($byKantin[$k])) $byKantin[$k] = [];
    $byKantin[$k][] = $m;
}

function e($str) { return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8'); }
function kantinId($name) {
    $n = preg_replace('/[^0-9]/', '', $name);
    return $n ? 'kantin-' . $n : 'kantin-' . strtolower(preg_replace('/[^a-z0-9]+/', '-', $name));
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
  <title>Menu - KANTIN UTY</title>
  <link rel="stylesheet" href="CSS/style.css?v=20261216f">
</head>
<body>
  <header class="site-header">
    <div class="container header-inner">
      <a class="brand" href="index.html">KANTIN <span>UTY</span></a>
      <nav class="nav" aria-label="Navigasi utama">
        <a href="index.html">Beranda</a>
        <a href="kantin.html">Kantin</a>
        <a href="menu.php" class="active">Menu</a>
        <a href="pesanan.html">Pesanan</a>
        <a href="admin/login.php">Admin</a>
      </nav>
    </div>
  </header>

  <main>
    <div class="container">
      <h1 class="page-title">Menu Kantin</h1>
      <p class="lead">Pilih menu, tentukan jumlah, lalu kirim pesanan.</p>

      <div class="menu-layout">
        <!-- ==================== DAFTAR MENU ==================== -->
        <div class="menu-main">
          <?php if (count($byKantin) === 0): ?>
            <div class="card"><p class="muted" style="margin:0;">Belum ada menu. Admin bisa menambah menu dari halaman Admin.</p></div>
          <?php endif; ?>

          <?php foreach ($byKantin as $kantin => $items): ?>
            <section class="section" id="<?php echo e(kantinId($kantin)); ?>">
              <h2><?php echo e($kantin); ?></h2>
              <div class="menu-grid">
                <?php foreach ($items as $m): ?>
                  <div class="card menu-card" data-kantin="<?php echo e($kantin); ?>" data-nama="<?php echo e($m['nama_menu']); ?>" data-harga="<?php echo (int)$m['harga']; ?>">
                    <?php if (!empty($m['gambar'])): ?>
                      <img class="menu-img" src="<?php echo e($m['gambar']); ?>" alt="<?php echo e($m['nama_menu']); ?>" loading="lazy">
                    <?php else: ?>
                      <div class="menu-img menu-img-placeholder">Tidak ada foto</div>
                    <?php endif; ?>
                    <span class="badge"><?php echo e($m['kategori']); ?></span>
                    <h3><?php echo e($m['nama_menu']); ?></h3>
                    <p><?php echo e($m['deskripsi']); ?></p>
                    <p class="price">Rp <?php echo number_format((int)$m['harga'], 0, ',', '.'); ?></p>
                    <button type="button" class="btn btn-pesan">Pesan</button>
                  </div>
                <?php endforeach; ?>
              </div>
            </section>
          <?php endforeach; ?>

          <!--
            Cara menambah menu:
            - Login ke halaman Admin (admin/login.php), lalu tambah menu lewat form (CRUD).
            - Field "Gambar" bisa diisi URL gambar (contoh Unsplash) atau path lokal seperti img/nama.jpg.
          -->
        </div>

        <!-- ==================== PANEL PESANAN (SAMPING) ==================== -->
        <aside class="cart-panel">
          <div class="cart-box">
            <h2>Pesanan <span class="cart-count" id="cart-count">0</span></h2>
            <div id="cart-items" class="cart-items">
              <p class="cart-empty">Belum ada pesanan.</p>
            </div>
            <div class="cart-total-row">
              <span>Total</span>
              <strong id="cart-total">Rp 0</strong>
            </div>

            <div class="cart-form">
              <label class="form-label" for="nama-pemesan">Atas nama</label>
              <input class="form-input" type="text" id="nama-pemesan" placeholder="Nama pemesan" maxlength="100">
              <button type="button" class="btn btn-block" id="btn-kirim">Kirim Pesanan</button>
              <p id="order-status" class="order-status" aria-live="polite"></p>
            </div>

            <p class="cart-note">Pesanan dipisah per kantin. Bayar langsung di kantin.</p>
          </div>
        </aside>
      </div>
    </div>
  </main>

  <!-- ==================== POPUP PESAN ==================== -->
  <div class="modal" id="order-modal" aria-hidden="true">
    <div class="modal-backdrop"></div>
    <div class="modal-dialog" role="dialog" aria-modal="true" aria-labelledby="modal-title">
      <div class="modal-header">
        <h3 id="modal-title">Tambah Pesanan</h3>
        <button type="button" class="modal-close" id="modal-close" aria-label="Tutup">&times;</button>
      </div>
      <div class="modal-body">
        <p class="modal-menu-kantin" id="modal-kantin">Kantin</p>
        <p class="modal-menu-name" id="modal-nama">Nama Menu</p>
        <p class="modal-menu-price" id="modal-harga">Rp 0</p>

        <label class="form-label">Jumlah</label>
        <div class="qty-control qty-control-lg">
          <button type="button" class="qty-btn" id="modal-qty-minus">-</button>
          <input type="number" class="qty-input" id="modal-qty" value="1" min="1" max="99">
          <button type="button" class="qty-btn" id="modal-qty-plus">+</button>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" id="modal-cancel">Batal</button>
        <button type="button" class="btn" id="modal-add">Tambah ke Pesanan</button>
      </div>
    </div>
  </div>

  <footer class="site-footer">
    <div class="container footer-inner">
      <p>&copy; 2026 KANTIN UTY</p>
      <p>Universitas Teknologi Yogyakarta</p>
    </div>
  </footer>

  <script src="JS/app.js"></script>
</body>
</html>
