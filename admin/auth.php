<?php
// admin/auth.php - cek login admin per kantin
session_start();
require_once __DIR__ . '/../api/db.php';

function daftar_kantin() {
    return ['Kantin 1', 'Kantin 2', 'Kantin 3', 'Kantin 4', 'Kantin 5', 'Kantin 6'];
}

function admin_logged_in() {
    return isset($_SESSION['admin_id']) && $_SESSION['admin_id'] > 0 && !empty($_SESSION['admin_kantin']);
}

function admin_kantin() {
    return (string)($_SESSION['admin_kantin'] ?? '');
}

function require_admin() {
    if (!admin_logged_in()) {
        session_destroy();
        header('Location: login.php');
        exit;
    }
}

function e($str) {
    return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8');
}

function status_label($status) {
    $map = [
        'menunggu' => 'Menunggu',
        'diterima' => 'Diterima',
        'diproses' => 'Diproses',
        'selesai'  => 'Selesai',
    ];
    return $map[$status] ?? 'Menunggu';
}

function status_badge($status) {
    return '<span class="status-badge status-' . e($status) . '">' . e(status_label($status)) . '</span>';
}
