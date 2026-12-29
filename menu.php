<?php
// menu.php - menu publik + keranjang session PHP native (tanpa JavaScript)
session_start();
require __DIR__ . '/api/db.php';

function e($str) { return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8'); }
function kantinId($name) {
    $n = preg_replace('/[^0-9]/', '', $name);
    return $n ? 'kantin-' . $n : 'kantin-' . strtolower(preg_replace('/[^a-z0-9]+/', '-', $name));
}

if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// --- AKSI KERANJANG LEWAT GET (tambah/kurang/hapus/kosongkan) ---
if (isset($_GET['c'])) {
    $c = $_GET['c'];
    $id = (int)($_GET['id'] ?? 0);
    if ($c === 'inc' && isset($_SESSION['cart'][$id])) {
        if ($_SESSION['cart'][$id]['qty'] < 99) $_SESSION['cart'][$id]['qty']++;
    } elseif ($c === 'dec' && isset($_SESSION['cart'][$id])) {
        $_SESSION['cart'][$id]['qty']--;
        if ($_SESSION['cart'][$id]['qty'] <= 0) unset($_SESSION['cart'][$id]);
    } elseif ($c === 'del' && isset($_SESSION['cart'][$id])) {
        unset($_SESSION['cart'][$id]);
    } elseif ($c === 'clear') {
        $_SESSION['cart'] = [];
    }
    header('Location: menu.php#keranjang');
    exit;
}

// --- AKSI FORM POST (tambah dari modal & kirim pesanan) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['act'] ?? '';

    if ($act === 'tambah') {
        $id = (int)($_POST['id'] ?? 0);
        $qty = (int)($_POST['qty'] ?? 1);
        if ($qty < 1) $qty = 1;
        if ($qty > 99) $qty = 99;

        // Ambil data menu asli dari DB supaya harga & kantin terverifikasi
        $stmt = mysqli_prepare($conn, 'SELECT id, kantin, nama_menu, harga FROM menu WHERE id = ? LIMIT 1');
        mysqli_stmt_bind_param($stmt, 'i', $id);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $row = $res ? mysqli_fetch_assoc($res) : null;
        mysqli_stmt_close($stmt);

        if ($row) {
            if (isset($_SESSION['cart'][$id])) {
                $_SESSION['cart'][$id]['qty'] = min(99, $_SESSION['cart'][$id]['qty'] + $qty);
            } else {
                $_SESSION['cart'][$id] = [
                    'id' => $id,
                    'kantin' => $row['kantin'],
                    'nama_menu' => $row['nama_menu'],
                    'harga' => (int)$row['harga'],
                    'qty' => $qty
                ];
            }
            $_SESSION['flash'] = ['ok', $row['nama_menu'] . ' masuk ke keranjang.'];
        } else {
            $_SESSION['flash'] = ['err', 'Menu tidak ditemukan.'];
        }
        header('Location: menu.php#keranjang');
        exit;
    }

    if ($act === 'kirim') {
        $namaPemesan = trim($_POST['nama_pemesan'] ?? '');
        $cart = $_SESSION['cart'];

        if (strlen($namaPemesan) < 2) {
            $_SESSION['flash'] = ['err', 'Nama pemesan wajib diisi (min 2 karakter).'];
            header('Location: menu.php#keranjang');
            exit;
        }
        if (count($cart) === 0) {
            $_SESSION['flash'] = ['err', 'Keranjang masih kosong.'];
            header('Location: menu.php#keranjang');
            exit;
        }

        // Kelompokkan per kantin
        $grup = [];
        foreach ($cart as $it) {
            $k = $it['kantin'];
            if (!isset($grup[$k])) $grup[$k] = ['items' => [], 'total' => 0];
            $sub = $it['harga'] * $it['qty'];
            $grup[$k]['items'][] = $it;
            $grup[$k]['total'] += $sub;
        }

        mysqli_begin_transaction($conn);
        try {
            $stmt = mysqli_prepare($conn, 'INSERT INTO pesanan (nama_pemesan, kantin, total, status, tanggal) VALUES (?, ?, ?, \'menunggu\', NOW())');
            $stmt2 = mysqli_prepare($conn, 'INSERT INTO pesanan_item (pesanan_id, nama_menu, harga, qty, subtotal) VALUES (?, ?, ?, ?, ?)');
            if (!$stmt || !$stmt2) { throw new Exception('Gagal menyiapkan query.'); }
            foreach ($grup as $k => $g) {
                $tot = $g['total'];
                mysqli_stmt_bind_param($stmt, 'ssi', $namaPemesan, $k, $tot);
                if (!mysqli_stmt_execute($stmt)) { throw new Exception('Gagal simpan pesanan.'); }
                $pid = mysqli_insert_id($conn);
                foreach ($g['items'] as $it) {
                    $nm = $it['nama_menu'];
                    $h = $it['harga'];
                    $q = $it['qty'];
                    $s = $h * $q;
                    mysqli_stmt_bind_param($stmt2, 'isiii', $pid, $nm, $h, $q, $s);
                    if (!mysqli_stmt_execute($stmt2)) { throw new Exception('Gagal simpan item pesanan.'); }
                }
            }
            mysqli_stmt_close($stmt);
            mysqli_stmt_close($stmt2);
            mysqli_commit($conn);
            $_SESSION['cart'] = [];
            header('Location: pesanan.php?baru=1');
            exit;
        } catch (Exception $ex) {
            mysqli_rollback($conn);
            $_SESSION['flash'] = ['err', 'Gagal menyimpan pesanan.'];
            header('Location: menu.php#keranjang');
            exit;
        }
    }
}

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

// --- AMBIL MENU DARI DATABASE ---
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

$cart = $_SESSION['cart'];
$cartTotal = 0;
foreach ($cart as $it) $cartTotal += $it['harga'] * $it['qty'];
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
<body id="atas">
  <header class="site-header">
    <div class="container header-inner">
      <a class="brand" href="index.html">KANTIN <span>UTY</span></a>
      <nav class="nav" aria-label="Navigasi utama">
        <a href="index.html">Beranda</a>
        <a href="kantin.html">Kantin</a>
        <a href="menu.php" class="active">Menu</a>
        <a href="pesanan.php">Pesanan</a>
        <a href="admin/login.php">Admin</a>
      </nav>
    </div>
  </header>

  <main>
    <div class="container" id="menu-awal">
      <h1 class="page-title">Menu Kantin</h1>
      <p class="lead">Pilih menu, tentukan jumlah pada popup, lalu kirim pesanan. (Murni HTML + PHP native, tanpa JavaScript.)</p>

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
                  <div class="card menu-card">
                    <?php if (!empty($m['gambar'])): ?>
                      <img class="menu-img" src="img/<?php echo e($m['gambar']); ?>" alt="<?php echo e($m['nama_menu']); ?>" loading="lazy">
                    <?php else: ?>
                      <div class="menu-img menu-img-placeholder">Tidak ada foto</div>
                    <?php endif; ?>
                    <span class="badge"><?php echo e($m['kategori']); ?></span>
                    <h3><?php echo e($m['nama_menu']); ?></h3>
                    <p><?php echo e($m['deskripsi']); ?></p>
                    <p class="price">Rp <?php echo number_format((int)$m['harga'], 0, ',', '.'); ?></p>
                    <a class="btn btn-pesan" href="#modal-<?php echo (int)$m['id']; ?>">Pesan</a>
                  </div>
                <?php endforeach; ?>
              </div>
            </section>
          <?php endforeach; ?>
        </div>

        <!-- ==================== PANEL PESANAN (SAMPING, DARI SESSION PHP) ==================== -->
        <aside class="cart-panel" id="keranjang">
          <div class="cart-box">
            <h2>Pesanan <span class="cart-count"><?php echo count($cart); ?></span></h2>

            <?php if ($flash): ?>
              <p class="order-status <?php echo e($flash[0]); ?>" style="display:block; margin-bottom:10px;"><?php echo e($flash[1]); ?></p>
            <?php endif; ?>

            <div class="cart-items">
              <?php if (count($cart) === 0): ?>
                <p class="cart-empty">Belum ada pesanan.</p>
              <?php else: ?>
                <?php foreach ($cart as $it): ?>
                  <div class="cart-item">
                    <div class="cart-item-info">
                      <div class="cart-item-name"><?php echo e($it['nama_menu']); ?></div>
                      <div class="cart-item-price"><?php echo e($it['kantin']); ?> &middot; Rp <?php echo number_format((int)$it['harga'], 0, ',', '.'); ?></div>
                    </div>
                    <div class="qty-control">
                      <a class="qty-btn" href="menu.php?c=dec&amp;id=<?php echo (int)$it['id']; ?>">-</a>
                      <span class="qty-num"><?php echo (int)$it['qty']; ?></span>
                      <a class="qty-btn" href="menu.php?c=inc&amp;id=<?php echo (int)$it['id']; ?>">+</a>
                    </div>
                  </div>
                  <p class="cart-item-sub">Subtotal: Rp <?php echo number_format($it['harga'] * $it['qty'], 0, ',', '.'); ?>
                    &middot; <a href="menu.php?c=del&amp;id=<?php echo (int)$it['id']; ?>">Hapus</a></p>
                <?php endforeach; ?>
              <?php endif; ?>
            </div>

            <div class="cart-total-row">
              <span>Total</span>
              <strong>Rp <?php echo number_format($cartTotal, 0, ',', '.'); ?></strong>
            </div>

            <form method="post" action="menu.php#keranjang" class="cart-form">
              <input type="hidden" name="act" value="kirim">
              <label class="form-label" for="nama-pemesan">Atas nama</label>
              <input class="form-input" type="text" id="nama-pemesan" name="nama_pemesan" placeholder="Nama pemesan" maxlength="100" required>
              <button type="submit" class="btn btn-block">Kirim Pesanan</button>
            </form>
            <?php if (count($cart) > 0): ?>
              <p style="margin:10px 0 0; font-size:0.85rem;"><a href="menu.php?c=clear">Kosongkan keranjang</a></p>
            <?php endif; ?>
            <p class="cart-note">Pesanan dipisah per kantin. Bayar langsung di kantin.</p>
          </div>
        </aside>
      </div>
    </div>
  </main>

  <!-- ==================== POPUP PESAN (PURE HTML :target + FORM PHP) ==================== -->
  <?php foreach ($menus as $m): ?>
    <div class="modal" id="modal-<?php echo (int)$m['id']; ?>">
      <a class="modal-backdrop" href="#menu-awal" aria-label="Tutup"></a>
      <div class="modal-dialog" role="dialog" aria-modal="true">
        <div class="modal-header">
          <h3>Tambah Pesanan</h3>
          <a class="modal-close" href="#menu-awal" aria-label="Tutup">&times;</a>
        </div>
        <form method="post" action="menu.php#keranjang">
          <input type="hidden" name="act" value="tambah">
          <input type="hidden" name="id" value="<?php echo (int)$m['id']; ?>">
          <div class="modal-body">
            <p class="modal-menu-kantin"><?php echo e($m['kantin']); ?></p>
            <p class="modal-menu-name"><?php echo e($m['nama_menu']); ?></p>
            <p class="modal-menu-price">Rp <?php echo number_format((int)$m['harga'], 0, ',', '.'); ?></p>

            <label class="form-label" for="qty-<?php echo (int)$m['id']; ?>">Jumlah</label>
            <input type="number" class="form-input" id="qty-<?php echo (int)$m['id']; ?>" name="qty" value="1" min="1" max="99" required>
          </div>
          <div class="modal-footer">
            <a class="btn btn-secondary" href="#menu-awal">Batal</a>
            <button type="submit" class="btn">Tambah ke Pesanan</button>
          </div>
        </form>
      </div>
    </div>
  <?php endforeach; ?>

  <footer class="site-footer">
    <div class="container footer-inner">
      <p>&copy; 2026 KANTIN UTY</p>
      <p>Universitas Teknologi Yogyakarta</p>
    </div>
  </footer>
</body>
</html>
