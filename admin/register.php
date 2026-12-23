<?php
// admin/register.php - registrasi admin per kantin
require __DIR__ . '/auth.php';

$err = '';
$ok = '';

if (admin_logged_in()) {
    header('Location: index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $kantin = trim($_POST['kantin'] ?? '');
    $nama = trim($_POST['nama'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = (string)($_POST['password'] ?? '');
    $password2 = (string)($_POST['password2'] ?? '');

    if (!in_array($kantin, daftar_kantin(), true)) {
        $err = 'Pilih kantin yang valid.';
    } elseif ($nama === '' || $username === '' || $password === '') {
        $err = 'Semua field wajib diisi.';
    } elseif (strlen($username) < 4) {
        $err = 'Username minimal 4 karakter.';
    } elseif (strlen($password) < 6) {
        $err = 'Password minimal 6 karakter.';
    } elseif ($password !== $password2) {
        $err = 'Konfirmasi password tidak sama.';
    } else {
        $cek = mysqli_prepare($conn, 'SELECT id FROM admin WHERE username = ? LIMIT 1');
        mysqli_stmt_bind_param($cek, 's', $username);
        mysqli_stmt_execute($cek);
        $res = mysqli_stmt_get_result($cek);
        $ada = $res ? mysqli_fetch_assoc($res) : null;
        mysqli_stmt_close($cek);

        if ($ada) {
            $err = 'Username sudah dipakai. Pilih username lain.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = mysqli_prepare($conn, 'INSERT INTO admin (nama, username, password, kantin) VALUES (?, ?, ?, ?)');
            mysqli_stmt_bind_param($stmt, 'ssss', $nama, $username, $hash, $kantin);
            if (mysqli_stmt_execute($stmt)) {
                $ok = 'Registrasi berhasil untuk ' . $kantin . '. Silakan login dengan memilih kantin tersebut.';
            } else {
                $err = 'Gagal menyimpan data admin.';
            }
            mysqli_stmt_close($stmt);
        }
    }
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
  <title>Registrasi Admin - KANTIN UTY</title>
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
        <a href="login.php" class="active">Admin</a>
      </nav>
    </div>
  </header>

  <main>
    <div class="container">
      <div class="auth-wrap">
        <div class="card auth-card">
          <h1 class="page-title" style="font-size:1.6rem;">Registrasi Admin</h1>
          <p class="lead" style="margin-bottom:16px;">Buat akun admin untuk satu kantin.</p>

          <?php if ($err): ?>
            <p class="order-status err" style="display:block; margin-bottom:12px;"><?php echo e($err); ?></p>
          <?php endif; ?>
          <?php if ($ok): ?>
            <p class="order-status ok" style="display:block; margin-bottom:12px;"><?php echo e($ok); ?> <a href="login.php">Login di sini</a>.</p>
          <?php endif; ?>

          <form method="post" action="register.php">
            <label class="form-label" for="kantin">Kantin yang dikelola</label>
            <select class="form-input" id="kantin" name="kantin" required>
              <?php
                $valK = $_POST['kantin'] ?? '';
                foreach (daftar_kantin() as $o) {
                  $sel = ($valK === $o) ? 'selected' : '';
                  echo '<option value="'.e($o).'" '.$sel.'>'.e($o).'</option>';
                }
              ?>
            </select>

            <label class="form-label" for="nama">Nama</label>
            <input class="form-input" type="text" id="nama" name="nama" required maxlength="100" value="<?php echo e($_POST['nama'] ?? ''); ?>">

            <label class="form-label" for="username">Username</label>
            <input class="form-input" type="text" id="username" name="username" required maxlength="50" value="<?php echo e($_POST['username'] ?? ''); ?>">

            <label class="form-label" for="password">Password</label>
            <input class="form-input" type="password" id="password" name="password" required minlength="6">

            <label class="form-label" for="password2">Konfirmasi Password</label>
            <input class="form-input" type="password" id="password2" name="password2" required minlength="6">

            <button type="submit" class="btn btn-block">Daftar</button>
          </form>

          <p style="margin:14px 0 0; font-size:0.92rem;">Sudah punya akun? <a href="login.php">Login</a></p>
        </div>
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
