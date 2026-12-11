<?php
declare(strict_types=1);

/**
 * Konfigurasi utama KANTIN UTY
 */

define('APP_NAME', 'KANTIN UTY');
define('APP_TAGLINE', 'Pesan makanan & minuman kantin kampus tanpa antre.');
define('APP_DEBUG', true);

define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3306');
define('DB_NAME', 'kantin_uty');
define('DB_USER', 'root');
define('DB_PASS', '');

define('UPLOAD_MENU_DIR', __DIR__ . '/../FOTO/menu/');
define('UPLOAD_MENU_URL', 'FOTO/menu/');
define('MAX_UPLOAD_BYTES', 2 * 1024 * 1024); // 2 MB

date_default_timezone_set('Asia/Jakarta');

if (APP_DEBUG) {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
} else {
    error_reporting(0);
    ini_set('display_errors', '0');
}

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_name('kantin_uty_session');
    session_start();
}
