<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

$admin = require_admin();

$stmt = db()->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
$stmt->execute([(int) $admin['id']]);
$user = $stmt->fetch();

if (!$user) {
    logout_admin();
    redirect('../login.html');
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $lama     = (string) ($_POST['password_lama'] ?? '');
    $baru     = (string) ($_POST['password_baru'] ?? '');
    $konfirmasi = (string) ($_POST['password_konfirmasi'] ?? '');

    if (!password_verify($lama, $user['password_hash'])) {
        $errors[] = 'Password lama tidak sesuai.';
    }

    if (mb_strlen($baru) < 8) {
        $errors[] = 'Password baru minimal 8 karakter.';
    }

    if ($baru !== $konfirmasi) {
        $errors[] = 'Konfirmasi password baru tidak sama.';
    }

    if ($baru !== '' && password_verify($baru, $user['password_hash'])) {
        $errors[] = 'Password baru harus berbeda dari password lama.';
    }

    if (!$errors) {
        $hash = password_hash($baru, PASSWORD_DEFAULT);
        $stmt = db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
        $stmt->execute([$hash, (int) $user['id']]);

        flash('success', 'Password berhasil diperbarui.');
        redirect('profil.php');
    }
}

$masihPasswordDemo = password_verify('Kantin123!', $user['password_hash']);

$pageTitle   = 'Akun & Password';
$activeAdmin = 'profil';

require __DIR__ . '/_header.php';
?>

<div class="admin-grid-2 admin-grid-profile">
    <section class="admin-card glass">
        <div class="admin-card-head">
            <h2>Informasi Akun</h2>
        </div>

        <div class="profile-rows">
            <div class="profile-row">
                <span class="muted">Nama admin</span>
                <strong><?= e($user['nama']) ?></strong>
            </div>
            <div class="profile-row">
                <span class="muted">Username</span>
                <strong>@<?= e($user['username']) ?></strong>
            </div>
            <div class="profile-row">
                <span class="muted">Kantin</span>
                <strong><?= e($admin['kantin_nama']) ?></strong>
            </div>
            <div class="profile-row">
                <span class="muted">Hak akses</span>
                <strong>Admin kantin (hanya kantin sendiri)</strong>
            </div>
        </div>

        <?php if ($masihPasswordDemo): ?>
            <div class="flash flash-info">
                <span class="flash-icon">i</span>
                <span>Akun ini masih memakai password demo. Segera ganti password untuk keamanan.</span>
            </div>
        <?php endif; ?>
    </section>

    <section class="admin-card glass">
        <div class="admin-card-head">
            <h2>Ubah Password</h2>
        </div>

        <?php if ($errors): ?>
            <div class="flash flash-error">
                <span class="flash-icon">!</span>
                <span><?= e(implode(' ', $errors)) ?></span>
            </div>
        <?php endif; ?>

        <form method="post" action="profil.php">
            <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">

            <div class="field">
                <label for="password_lama">Password Lama</label>
                <input type="password" id="password_lama" name="password_lama" required
                       autocomplete="current-password" placeholder="Masukkan password saat ini">
            </div>

            <div class="field">
                <label for="password_baru">Password Baru</label>
                <input type="password" id="password_baru" name="password_baru" required minlength="8"
                       autocomplete="new-password" placeholder="Minimal 8 karakter">
            </div>

            <div class="field">
                <label for="password_konfirmasi">Konfirmasi Password Baru</label>
                <input type="password" id="password_konfirmasi" name="password_konfirmasi" required minlength="8"
                       autocomplete="new-password" placeholder="Ulangi password baru">
            </div>

            <button type="submit" class="btn btn-primary btn-block">Simpan Password</button>
        </form>
    </section>
</div>

<?php require __DIR__ . '/_footer.php'; ?>
