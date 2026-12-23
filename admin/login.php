<?php
// admin/login.php - login admin per kantin
require __DIR__ . '/auth.php';

$err = '';
if (admin_logged_in()) {
    header('Location: index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $kantin = trim($_POST['kantin'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = (string)($_POST['password'] ?? '');

    if (!in_array($kantin, daftar_kantin(), true)) {
        $err = 'Pilih kantin yang valid.';
    } elseif ($username === '' || $password === '') {
        $err = 'Kantin, username, dan password wajib diisi.';
    } else {
        $stmt = mysqli_prepare($conn, 'SELECT id, nama, username, password, kantin FROM admin WHERE username = ? LIMIT 1');
        mysqli_stmt_bind_param($stmt, 's', $username);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $row = $res ? mysqli_fetch_assoc($res) : null;
        mysqli_stmt_close($stmt);

        // Akun hanya boleh login di kantin yang terdaftar pada akunnya
        if ($row && $row['kantin'] === $kantin && password_verify($password, $row['password'])) {
            $_SESSION['admin_id'] = (int)$row['id'];
            $_SESSION['admin_nama'] = $row['nama'];
            $_SESSION['admin_username'] = $row['username'];
            $_SESSION['admin_kantin'] = $row['kantin'];
            header('Location: index.php');
            exit;
        } else {
            $err = 'Kantin, username, atau password tidak cocok.';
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
  <title>Login Admin - KANTIN UTY</title>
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
          <h1 class="page-title" style="font-size:1.6rem;">Login Admin Kantin</h1>
          <p class="lead" style="margin-bottom:16px;">Pilih kantin, lalu masuk untuk mengelola menu dan pesanan kantin tersebut.</p>

          <?php if ($err): ?>
            <p class="order-status err" style="display:block; margin-bottom:12px;"><?php echo e($err); ?></p>
          <?php endif; ?>

          <form method="post" action="login.php">
            <label class="form-label" for="kantin">Kantin</label>
            <select class="form-input" id="kantin" name="kantin" required>
              <?php
                $valK = $_POST['kantin'] ?? '';
                foreach (daftar_kantin() as $o) {
                  $sel = ($valK === $o) ? 'selected' : '';
                  echo '<option value="'.e($o).'" '.$sel.'>'.e($o).'</option>';
                }
              ?>
            </select>

            <label class="form-label" for="username">Username</label>
            <input class="form-input" type="text" id="username" name="username" required maxlength="50" value="<?php echo e($_POST['username'] ?? ''); ?>">

            <label class="form-label" for="password">Password</label>
            <input class="form-input" type="password" id="password" name="password" required>

            <button type="submit" class="btn btn-block">Login</button>
          </form>

          <p style="margin:14px 0 0; font-size:0.9rem;">Akun demo: <code>kantin1</code> s/d <code>kantin6</code>, password <code>kantin123</code> (sesuai kantin yang dipilih).</p>
          <p style="margin:8px 0 0; font-size:0.92rem;">Belum punya akun? <a href="register.php">Daftar admin</a></p>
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
