<?php
// logout.php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/auth.php';

if (isLoggedIn()) {
    logActivity('logout');
}

session_destroy();
header('Location: ' . BASE_URL . '/login.php?success=Anda+berhasil+keluar');
exit;
