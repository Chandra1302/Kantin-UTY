<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

/* =========================================================
 *  Helper umum
 * ========================================================= */

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function rupiah(int|float $angka): string
{
    return 'Rp ' . number_format((float) $angka, 0, ',', '.');
}

function redirect(string $url): never
{
    header('Location: ' . $url);
    exit;
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function ambil_flash(): array
{
    $flash = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $flash;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void
{
    $token = $_POST['_token'] ?? '';
    if (!is_string($token) || !hash_equals(csrf_token(), $token)) {
        http_response_code(419);
        exit('Sesi keamanan kedaluwarsa. Muat ulang halaman lalu coba lagi.');
    }
}

/* =========================================================
 *  Auth admin
 * ========================================================= */

function is_admin_logged_in(): bool
{
    return !empty($_SESSION['admin']['id']);
}

function current_admin(): ?array
{
    return $_SESSION['admin'] ?? null;
}

function login_admin(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['admin'] = [
        'id'         => (int) $user['id'],
        'username'   => $user['username'],
        'nama'       => $user['nama'],
        'kantin_id'  => (int) $user['kantin_id'],
        'kantin_nama'=> $user['kantin_nama'] ?? null,
    ];
}

function logout_admin(): void
{
    unset($_SESSION['admin']);
    session_regenerate_id(true);
}

/**
 * Wajib login admin. Halaman admin berada di folder /admin,
 * sehingga default redirect adalah ../login.php.
 */
function require_admin(string $loginUrl = '../login.php'): array
{
    if (!is_admin_logged_in()) {
        flash('error', 'Silakan login sebagai admin terlebih dahulu.');
        redirect($loginUrl);
    }

    // Validasi ulang ke database (akun bisa saja dihapus / dipindah kantin)
    $stmt = db()->prepare(
        'SELECT u.*, k.nama AS kantin_nama
           FROM users u
           JOIN kantin k ON k.id = u.kantin_id
          WHERE u.id = ? AND u.role = "admin"
          LIMIT 1'
    );
    $stmt->execute([$_SESSION['admin']['id']]);
    $user = $stmt->fetch();

    if (!$user) {
        logout_admin();
        flash('error', 'Akun admin tidak ditemukan. Silakan login ulang.');
        redirect($loginUrl);
    }

    $_SESSION['admin'] = [
        'id'          => (int) $user['id'],
        'username'    => $user['username'],
        'nama'        => $user['nama'],
        'kantin_id'   => (int) $user['kantin_id'],
        'kantin_nama' => $user['kantin_nama'],
    ];

    return $_SESSION['admin'];
}

/* =========================================================
 *  Data kantin & menu
 * ========================================================= */

function kantin_list(bool $hanyaAktif = true): array
{
    $sql = 'SELECT * FROM kantin';
    if ($hanyaAktif) {
        $sql .= ' WHERE is_aktif = 1';
    }
    $sql .= ' ORDER BY id ASC';

    return db()->query($sql)->fetchAll();
}

function get_kantin_by_slug(string $slug): ?array
{
    $stmt = db()->prepare('SELECT * FROM kantin WHERE slug = ? LIMIT 1');
    $stmt->execute([$slug]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function get_kantin(int $id): ?array
{
    $stmt = db()->prepare('SELECT * FROM kantin WHERE id = ? LIMIT 1');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    return $row ?: null;
}

/**
 * Nama varian yang diizinkan untuk tiap kategori.
 */
function varian_untuk_kategori(string $kategori): array
{
    return $kategori === 'minuman' ? ['Panas', 'Dingin'] : ['Reguler'];
}

function format_jam(?string $time): string
{
    if (!$time) {
        return '-';
    }
    return substr($time, 0, 5);
}

/* =========================================================
 *  Label status
 * ========================================================= */

function label_status(string $status): string
{
    return [
        'menunggu' => 'Menunggu',
        'diproses' => 'Diproses',
        'siap'     => 'Siap Diambil',
        'selesai'  => 'Selesai',
        'batal'    => 'Dibatalkan',
    ][$status] ?? ucfirst($status);
}

function kelas_status(string $status): string
{
    return 'badge badge-' . $status;
}

function label_bayar(string $status): string
{
    return $status === 'lunas' ? 'Lunas' : 'Belum Bayar';
}

function label_tipe(string $tipe): string
{
    return $tipe === 'takeaway' ? 'Bawa Pulang' : 'Makan di Tempat';
}

function label_kategori(string $kategori): string
{
    return $kategori === 'minuman' ? 'Minuman' : 'Makanan';
}

/* =========================================================
 *  Upload foto menu
 * ========================================================= */

function simpan_foto_menu(array $file): ?string
{
    if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Upload foto gagal (kode ' . $file['error'] . ').');
    }

    if (($file['size'] ?? 0) > MAX_UPLOAD_BYTES) {
        throw new RuntimeException('Ukuran foto maksimal 2 MB.');
    }

    $info = @getimagesize($file['tmp_name']);
    if ($info === false) {
        throw new RuntimeException('File yang diunggah bukan gambar yang valid.');
    }

    $map = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
        'image/gif'  => 'gif',
    ];

    if (!isset($map[$info['mime']])) {
        throw new RuntimeException('Format foto harus JPG, PNG, WEBP, atau GIF.');
    }

    if (!is_dir(UPLOAD_MENU_DIR)) {
        mkdir(UPLOAD_MENU_DIR, 0777, true);
    }

    $namaFile = 'menu-' . date('YmdHis') . '-' . bin2hex(random_bytes(4)) . '.' . $map[$info['mime']];
    $tujuan   = UPLOAD_MENU_DIR . $namaFile;

    if (!move_uploaded_file($file['tmp_name'], $tujuan)) {
        throw new RuntimeException('Foto gagal disimpan ke folder FOTO/menu.');
    }

    return UPLOAD_MENU_URL . $namaFile;
}

function hapus_foto_menu(?string $path): void
{
    if (!$path) {
        return;
    }

    if (str_starts_with($path, UPLOAD_MENU_URL)) {
        $file = UPLOAD_MENU_DIR . basename($path);
        if (is_file($file)) {
            @unlink($file);
        }
    }
}

/* =========================================================
 *  Kode pesanan
 * ========================================================= */

function buat_kode_pesanan(int $kantinId, string $tanggal, int $antrean): string
{
    return sprintf(
        'K%d-%s-%03d',
        $kantinId,
        date('Ymd', strtotime($tanggal)),
        $antrean
    );
}

/**
 * Pesan kesalahan yang ramah untuk halaman 404.
 */
function halaman_tidak_ditemukan(string $pesan = 'Halaman yang Anda cari tidak ditemukan.'): never
{
    http_response_code(404);
    require __DIR__ . '/../404.php';
    exit;
}
