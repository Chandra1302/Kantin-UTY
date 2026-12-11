<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

/**
 * Koneksi PDO tunggal (singleton).
 */
function db(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
        DB_HOST,
        DB_PORT,
        DB_NAME
    );

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    } catch (PDOException $e) {
        http_response_code(500);
        $pesan = APP_DEBUG ? htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') : 'Tidak dapat terhubung ke database.';
        echo '<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8">';
        echo '<meta name="viewport" content="width=device-width, initial-scale=1.0">';
        echo '<title>Database belum siap - KANTIN UTY</title>';
        echo '<style>body{font-family:Segoe UI,system-ui,sans-serif;background:#0b1220;color:#e2e8f0;';
        echo 'display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0;padding:24px}';
        echo '.box{max-width:620px;background:rgba(255,255,255,.06);border:1px solid rgba(255,255,255,.15);';
        echo 'border-radius:18px;padding:32px;line-height:1.65}h1{margin-top:0;color:#fbbf24}';
        echo 'code{background:rgba(0,0,0,.35);padding:2px 6px;border-radius:6px}</style></head><body><div class="box">';
        echo '<h1>Database belum siap</h1>';
        echo '<p>Jalankan MySQL dari XAMPP Control Panel, lalu impor file <code>database/kantin_uty.sql</code> ';
        echo 'lewat phpMyAdmin atau jalankan:</p>';
        echo '<p><code>C:\\xampp\\mysql\\bin\\mysql.exe -u root &lt; database\\kantin_uty.sql</code></p>';
        echo '<p><strong>Detail:</strong> ' . $pesan . '</p>';
        echo '</div></body></html>';
        exit;
    }

    return $pdo;
}
