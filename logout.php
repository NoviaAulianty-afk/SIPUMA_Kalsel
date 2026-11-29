<?php
// logout.php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/auth.php';

if (isLoggedIn()) {
    logActivity('logout');
}

$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params['path'],
        $params['domain'],
        $params['secure'],
        $params['httponly']
    );
}
session_destroy();

if (!headers_sent()) {
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    header('Expires: Sat, 01 Jan 2000 00:00:00 GMT');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Keluar — <?= APP_NAME ?></title>
</head>
<body>
<script>
    (function () {
        var entryUrl = '';
        try {
            entryUrl = localStorage.getItem('sipuma_entry_url') || '';
            localStorage.removeItem('sipuma_entry_url');
        } catch (e) {}

        if (entryUrl) {
            window.location.replace(entryUrl);
            return;
        }

        window.open('', '_self');
        window.close();

        setTimeout(function () {
            if (!window.closed) {
                if (window.history.length > 1) {
                    window.history.go(-(window.history.length - 1));
                    setTimeout(function () {
                        window.location.replace('<?= BASE_URL ?>/login.php?success=' + encodeURIComponent('Anda berhasil keluar. Silakan login kembali untuk masuk.'));
                    }, 300);
                } else {
                    window.location.replace('<?= BASE_URL ?>/login.php?success=' + encodeURIComponent('Anda berhasil keluar. Silakan login kembali untuk masuk.'));
                }
            }
        }, 120);
    })();
</script>
</body>
</html>
