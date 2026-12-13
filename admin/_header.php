<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

$admin       = $admin ?? require_admin();
$pageTitle   = $pageTitle   ?? 'Dashboard';
$activeAdmin = $activeAdmin ?? '';
$kantinAdmin = get_kantin((int) $admin['kantin_id']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title><?= e($pageTitle) ?> - Admin <?= e(APP_NAME) ?></title>
    <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'%3E%3Crect width='64' height='64' rx='14' fill='%23fbbf24'/%3E%3Ctext x='32' y='45' font-size='34' text-anchor='middle' font-family='Arial' font-weight='bold' fill='%231f1300'%3EK%3C/text%3E%3C/svg%3E">
    <link rel="stylesheet" href="../CSS/Style.css">
    <link rel="stylesheet" href="../CSS/Tema.css">
    <script src="../JS/app.js" defer></script>
</head>
<body class="page-admin">
<a class="skip-link" href="#admin-konten">Lewati ke konten</a>

<div class="admin-shell">
    <aside class="admin-sidebar glass-strong" id="adminSidebar" aria-label="Navigasi admin">
        <div class="admin-sidebar-head">
            <a class="brand" href="index.php">
                <span class="brand-mark">K</span>
                <span class="brand-text">KANTIN <strong>UTY</strong></span>
            </a>
            <span class="admin-label">Panel Admin</span>
        </div>

        <div class="admin-kantin-card">
            <span class="admin-kantin-avatar">K<?= (int) ($kantinAdmin['id'] ?? 0) ?></span>
            <div>
                <strong><?= e($kantinAdmin['nama'] ?? 'Kantin') ?></strong>
                <span class="muted"><?= e(format_jam($kantinAdmin['jam_buka'] ?? null)) ?> - <?= e(format_jam($kantinAdmin['jam_tutup'] ?? null)) ?></span>
            </div>
        </div>

        <nav class="admin-nav">
            <a href="index.php" class="admin-nav-link <?= $activeAdmin === 'dashboard' ? 'is-active' : '' ?>">
                <span class="admin-nav-icon">&#9632;</span> Dashboard
            </a>
            <a href="menu.php" class="admin-nav-link <?= $activeAdmin === 'menu' ? 'is-active' : '' ?>">
                <span class="admin-nav-icon">&#9776;</span> Menu &amp; Stok
            </a>
            <a href="pesanan.php" class="admin-nav-link <?= $activeAdmin === 'pesanan' ? 'is-active' : '' ?>">
                <span class="admin-nav-icon">&#9993;</span> Pesanan
            </a>
            <a href="profil.php" class="admin-nav-link <?= $activeAdmin === 'profil' ? 'is-active' : '' ?>">
                <span class="admin-nav-icon">&#9679;</span> Akun
            </a>

            <div class="admin-nav-sep"></div>

            <a href="../index.html" class="admin-nav-link">
                <span class="admin-nav-icon">&#8599;</span> Lihat Situs
            </a>
            <a href="../logout.html" class="admin-nav-link admin-nav-logout">
                <span class="admin-nav-icon">&#10005;</span> Keluar
            </a>
        </nav>

        <div class="admin-sidebar-foot">
            <span class="admin-avatar"><?= e(mb_strtoupper(mb_substr($admin['nama'], 0, 1))) ?></span>
            <div>
                <strong><?= e($admin['nama']) ?></strong>
                <span class="muted">@<?= e($admin['username']) ?></span>
            </div>
        </div>
    </aside>

    <div class="admin-main">
        <header class="admin-head">
            <div class="admin-head-left">
                <button type="button" class="admin-menu-toggle" aria-label="Buka navigasi admin" aria-expanded="false" aria-controls="adminSidebar">
                    <span></span><span></span><span></span>
                </button>
                <div>
                    <span class="eyebrow"><?= e($kantinAdmin['nama'] ?? 'Admin') ?></span>
                    <h1><?= e($pageTitle) ?></h1>
                </div>
            </div>
            <div class="admin-head-actions">
                <a href="../index.html" class="btn btn-sm btn-ghost">Lihat Situs</a>
                <a href="../logout.html" class="btn btn-sm btn-outline">Keluar</a>
            </div>
        </header>

        <main id="admin-konten" class="admin-content">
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
