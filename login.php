<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

if (is_admin_logged_in()) {
    redirect('admin/index.php');
}

$error = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    // Batasi percobaan login
    $attempts    = (int) ($_SESSION['login_attempts'] ?? 0);
    $lockedUntil = (int) ($_SESSION['login_locked_until'] ?? 0);

    if ($lockedUntil > time()) {
        $sisa = (int) ceil(($lockedUntil - time()) / 60);
        $error = 'Terlalu banyak percobaan. Coba lagi dalam ' . max(1, $sisa) . ' menit.';
    } elseif ($username === '' || $password === '') {
        $error = 'Username dan password wajib diisi.';
    } else {
        $stmt = db()->prepare(
            'SELECT u.*, k.nama AS kantin_nama
               FROM users u
               JOIN kantin k ON k.id = u.kantin_id
              WHERE u.username = ? AND u.role = "admin"
              LIMIT 1'
        );
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {
            unset($_SESSION['login_attempts'], $_SESSION['login_locked_until']);
            login_admin($user);
            flash('success', 'Selamat datang, ' . $user['nama'] . '.');
            redirect('admin/index.php');
        }

        $attempts++;
        $_SESSION['login_attempts'] = $attempts;

        if ($attempts >= 5) {
            $_SESSION['login_locked_until'] = time() + 300;
            $_SESSION['login_attempts'] = 0;
            $error = 'Terlalu banyak percobaan. Login dikunci 5 menit.';
        } else {
            $error = 'Username atau password salah. Sisa percobaan: ' . (5 - $attempts) . '.';
        }
    }
}

$pageTitle = 'Login Admin';
$activeNav = '';
$bodyClass = 'login';

require __DIR__ . '/includes/header.php';
?>

<main id="konten" class="login-wrap">
    <section class="login-card glass">
        <div class="login-brand">
            <span class="brand-mark brand-mark-lg">K</span>
            <span class="eyebrow">Area Pengelola</span>
            <h1>Login Admin</h1>
            <p class="muted">Khusus pengelola kantin. Setiap akun hanya dapat mengelola kantinnya sendiri.</p>
        </div>

        <?php if ($error): ?>
            <div class="flash flash-error">
                <span class="flash-icon">!</span>
                <span><?= e($error) ?></span>
            </div>
        <?php endif; ?>

        <form method="post" action="login.php" class="login-form">
            <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">

            <label for="username">Username</label>
            <input type="text" id="username" name="username" required autofocus
                   autocomplete="username" placeholder="Masukkan username"
                   value="<?= e($username) ?>">

            <label for="password">Password</label>
            <div class="password-wrap">
                <input type="password" id="password" name="password" required
                       autocomplete="current-password" placeholder="Masukkan password">
                <button type="button" class="toggle-password" data-toggle-password="password" aria-label="Tampilkan password">Lihat</button>
            </div>

            <button type="submit" class="btn btn-primary btn-block btn-lg">Masuk</button>
        </form>

        <details class="demo-account">
            <summary>Akun demo untuk pengujian</summary>
            <div class="demo-body">
                <p><strong>Username:</strong> admin1 s.d. admin6</p>
                <p><strong>Password:</strong> Kantin123!</p>
                <p class="muted">admin1 = Kantin 1, admin2 = Kantin 2, dst. Ganti password setelah login.</p>
            </div>
        </details>

        <a href="index.php" class="back-link">&larr; Kembali ke Beranda</a>
    </section>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
