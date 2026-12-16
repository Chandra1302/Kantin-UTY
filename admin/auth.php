<?php
// admin/auth.php - cek login admin
session_start();
require_once __DIR__ . '/../api/db.php';

function admin_logged_in() {
    return isset($_SESSION['admin_id']) && $_SESSION['admin_id'] > 0;
}

function require_admin() {
    if (!admin_logged_in()) {
        header('Location: login.php');
        exit;
    }
}

function e($str) {
    return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8');
}
