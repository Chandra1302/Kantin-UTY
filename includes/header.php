<?php
declare(strict_types=1);

require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/cart.php';

$pageTitle  = $pageTitle  ?? 'Beranda';
$activeNav  = $activeNav  ?? '';
$bodyClass  = $bodyClass  ?? '';
$kantinMenu = kantin_list();

$admin = current_admin();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="KANTIN UTY - Pesan makanan dan minuman dari kantin kampus tanpa antre. Bayar langsung di kantin.">
    <title><?= e($pageTitle) ?> - <?= e(APP_NAME) ?></title>
    <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'%3E%3Crect width='64' height='64' rx='14' fill='%23fbbf24'/%3E%3Ctext x='32' y='45' font-size='34' text-anchor='middle' font-family='Arial' font-weight='bold' fill='%231f1300'%3EK%3C/text%3E%3C/svg%3E">
    <link rel="stylesheet" href="CSS/Style.css">
    <script src="JS/app.js" defer></script>
</head>
<body class="page-<?= e($bodyClass) ?>">
<a class="skip-link" href="#konten">Lewati ke konten</a>

<header class="site-header">
    <nav class="navbar glass" aria-label="Navigasi utama">
        <a class="brand" href="index.html">
            <span class="brand-mark">K</span>
            <span class="brand-text">KANTIN <strong>UTY</strong></span>
        </a>

        <button class="nav-toggle" type="button" aria-label="Buka menu navigasi" aria-expanded="false" aria-controls="navMenu">
            <span></span><span></span><span></span>
        </button>

        <div class="nav-menu" id="navMenu">
            <a href="index.html" class="nav-link <?= $activeNav === 'home' ? 'is-active' : '' ?>">Home</a>

            <div class="nav-dropdown">
                <button type="button" class="nav-link nav-dropbtn" aria-expanded="false" aria-haspopup="true">
                    Kantin <span class="chev">&#9662;</span>
                </button>
                <div class="nav-dropdown-menu glass-strong">
                    <?php foreach ($kantinMenu as $k): ?>
                        <a href="menu.html?kantin=<?= e($k['slug']) ?>">
                            <span class="mini-avatar">K<?= (int) $k['id'] ?></span>
                            <span><?= e($k['nama']) ?></span>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>

            <a href="pesanan.html" class="nav-link <?= $activeNav === 'pesanan' ? 'is-active' : '' ?>">Pesanan</a>

            <?php if ($admin): ?>
                <a href="admin/index.php" class="btn btn-sm btn-primary nav-cta">Dashboard Admin</a>
            <?php else: ?>
                <a href="login.html" class="btn btn-sm btn-ghost nav-cta">Login Admin</a>
            <?php endif; ?>
        </div>
    </nav>
</header>

<?php $flashList = ambil_flash(); ?>
<?php if ($flashList): ?>
    <div class="flash-stack" role="status" aria-live="polite">
        <?php foreach ($flashList as $f): ?>
            <div class="flash flash-<?= e($f['type']) ?>">
                <span class="flash-icon"><?= $f['type'] === 'success' ? '&#10003;' : ($f['type'] === 'error' ? '!' : 'i') ?></span>
                <span><?= e($f['message']) ?></span>
                <button type="button" class="flash-close" aria-label="Tutup">&times;</button>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
