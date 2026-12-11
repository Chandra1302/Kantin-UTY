<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/cart.php';

$pageTitle = 'Beranda';
$activeNav = 'home';
$bodyClass = 'home';

$daftarKantin = kantin_list();

require __DIR__ . '/includes/header.php';
?>

<main id="konten">
    <section class="hero">
        <div class="hero-copy">
            <span class="eyebrow">Kantin Kampus UTY</span>
            <h1>Makan enak,<br><span class="text-accent">tanpa antre.</span></h1>
            <p class="hero-lead">
                Pilih kantin, susun pesanan, lalu datang dan bayar langsung di kantin.
                Simpel, cepat, dan tanpa perlu daftar akun.
            </p>
            <div class="hero-actions">
                <a href="#pilih-kantin" class="btn btn-primary btn-lg">Pilih Kantin</a>
                <a href="pesanan.php" class="btn btn-glass btn-lg">Lacak Pesanan</a>
            </div>
            <div class="hero-stats">
                <div class="stat">
                    <strong><?= count($daftarKantin) ?></strong>
                    <span>Kantin aktif</span>
                </div>
                <div class="stat">
                    <strong>0</strong>
                    <span>Biaya layanan</span>
                </div>
                <div class="stat">
                    <strong>UTY</strong>
                    <span>Bayar di tempat</span>
                </div>
            </div>
        </div>

        <aside class="hero-panel glass">
            <div class="hero-panel-head">
                <span class="dot dot-green"></span>
                <span>Alur pemesanan</span>
            </div>
            <ol class="hero-steps">
                <li>
                    <span class="step-num">1</span>
                    <div><strong>Pilih kantin</strong><p>Lihat daftar kantin yang tersedia.</p></div>
                </li>
                <li>
                    <span class="step-num">2</span>
                    <div><strong>Susun pesanan</strong><p>Tentukan menu, varian, dan jumlahnya.</p></div>
                </li>
                <li>
                    <span class="step-num">3</span>
                    <div><strong>Datang &amp; bayar</strong><p>Tunjukkan kode pesanan di kantin.</p></div>
                </li>
            </ol>
            <div class="hero-panel-note">
                <span class="badge badge-menunggu">Tanpa login</span>
                <span class="muted">Langsung pesan sebagai tamu</span>
            </div>
        </aside>
    </section>

    <section class="section" id="pilih-kantin">
        <div class="section-head">
            <div>
                <span class="eyebrow">Daftar kantin</span>
                <h2>Mau makan di kantin mana?</h2>
            </div>
            <p class="section-desc">Enam kantin kampus, satu alur pemesanan yang sama.</p>
        </div>

        <?php if (!$daftarKantin): ?>
            <div class="empty-state glass">
                <div class="empty-icon">&#127869;</div>
                <h3>Belum ada kantin</h3>
                <p>Data kantin belum tersedia. Hubungi pengelola untuk menambahkannya.</p>
            </div>
        <?php else: ?>
            <div class="kantin-grid">
                <?php foreach ($daftarKantin as $k): ?>
                    <a class="kantin-card glass" href="menu.php?kantin=<?= e($k['slug']) ?>">
                        <div class="kantin-cover <?= $k['foto'] ? 'has-photo' : 'is-placeholder' ?>"
                             <?php if ($k['foto']): ?>style="background-image:url('<?= e($k['foto']) ?>')"<?php endif; ?>>
                            <?php if (!$k['foto']): ?>
                                <span class="kantin-initial">K<?= (int) $k['id'] ?></span>
                            <?php endif; ?>
                            <span class="kantin-status"><span class="dot dot-green"></span> Buka</span>
                        </div>
                        <div class="kantin-body">
                            <div class="kantin-title">
                                <h3><?= e($k['nama']) ?></h3>
                                <span class="kantin-arrow">&#8599;</span>
                            </div>
                            <p class="muted"><?= e($k['deskripsi'] ?: 'Kantin kampus UTY.') ?></p>
                            <div class="kantin-meta">
                                <span>&#128337; <?= e(format_jam($k['jam_buka'])) ?> - <?= e(format_jam($k['jam_tutup'])) ?></span>
                                <span>Bayar di kantin</span>
                            </div>
                            <span class="btn btn-sm btn-outline">Lihat Menu</span>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <section class="section section-steps">
        <div class="section-head">
            <div>
                <span class="eyebrow">Cara pesan</span>
                <h2>Tiga langkah, pesanan siap.</h2>
            </div>
        </div>
        <div class="feature-grid">
            <article class="feature-card glass">
                <span class="feature-icon">&#128269;</span>
                <h3>Pilih kantin &amp; menu</h3>
                <p>Telusuri menu makanan dan minuman dari kantin yang kamu tuju.</p>
            </article>
            <article class="feature-card glass">
                <span class="feature-icon">&#128722;</span>
                <h3>Atur jumlah pesanan</h3>
                <p>Tentukan varian panas atau dingin, lalu sesuaikan jumlahnya.</p>
            </article>
            <article class="feature-card glass">
                <span class="feature-icon">&#129534;</span>
                <h3>Konfirmasi &amp; datang</h3>
                <p>Simpan kode pesanan, datang ke kantin, lalu bayar langsung.</p>
            </article>
        </div>
    </section>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
