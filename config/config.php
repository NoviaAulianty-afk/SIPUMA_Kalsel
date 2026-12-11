<?php
// config/config.php

date_default_timezone_set('Asia/Makassar');

define('APP_NAME', 'SIPUMA KALSEL');
define('APP_FULL_NAME', 'Sistem Informasi Publikasi dan Monitoring Media Kalimantan Selatan');
define('APP_INSTANSI', 'Balai Karantina Hewan, Ikan, dan Tumbuhan Kalimantan Selatan');
define('APP_SHORT', 'BKHIT Kalsel');
define('BASE_URL', 'http://localhost/SIPUMA%20Kalsel');
define('UPLOAD_PATH', __DIR__ . '/../uploads/');
define('UPLOAD_URL', BASE_URL . '/uploads/');
define('APP_VERSION', '1.0.0');

define('SESSION_LIFETIME', 0); // Expire the cookie when the browser session ends.
define('SESSION_GC_MAXLIFETIME', 86400); // Keep session data for up to 24 hours between requests.

// Allowed image extensions
define('ALLOWED_IMG_EXT', ['jpg', 'jpeg', 'png', 'gif', 'webp']);
define('MAX_FILE_SIZE', 5 * 1024 * 1024); // 5MB

// Month names in Indonesian
define('MONTHS_ID', [
    1  => 'Januari',
    2  => 'Februari',
    3  => 'Maret',
    4  => 'April',
    5  => 'Mei',
    6  => 'Juni',
    7  => 'Juli',
    8  => 'Agustus',
    9  => 'September',
    10 => 'Oktober',
    11 => 'November',
    12 => 'Desember',
]);
