<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

logout_admin();
flash('info', 'Anda telah keluar dari area admin.');
redirect('login.php');
