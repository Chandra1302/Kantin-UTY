<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

http_response_code(404);

$pesan = $pesan ?? 'Halaman atau data yang Anda cari tidak ditemukan.';
$pageTitle = 'Tidak Ditemukan';
$bodyClass = 'notfound';

require __DIR__ . '/includes/header.php';
?>

<main id="konten" class="page-shell page-narrow">
    <section class="notfound-card glass">
        <span class="notfound-code">404</span>
        <h1>Ups, tidak ditemukan.</h1>
        <p class="muted"><?= e($pesan) ?></p>
        <div class="notfound-actions">
            <a href="index.html" class="btn btn-primary">Kembali ke Beranda</a>
            <a href="#" class="btn btn-glass" data-open-kantin>Pilih Kantin</a>
        </div>
    </section>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
