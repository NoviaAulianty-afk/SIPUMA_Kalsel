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
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Keluar — <?= APP_NAME ?></title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        body {
            min-height: 100dvh;
            margin: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1.5rem;
            background: linear-gradient(135deg, #0b162c 0%, #102446 60%, #0f172a 100%);
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            color: #e2e8f0;
        }
        .exit-card {
            width: 100%;
            max-width: 420px;
            background: rgba(255, 255, 255, 0.06);
            border: 1px solid rgba(255, 255, 255, 0.12);
            border-radius: 18px;
            padding: 2.25rem 2rem;
            text-align: center;
            box-shadow: 0 24px 60px rgba(0, 0, 0, 0.45);
            backdrop-filter: blur(12px);
        }
        .exit-icon {
            width: 68px;
            height: 68px;
            margin: 0 auto 1rem;
            border-radius: 50%;
            background: rgba(34, 197, 94, 0.18);
            border: 1px solid rgba(34, 197, 94, 0.4);
            color: #4ade80;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2rem;
        }
        .exit-note {
            font-size: 0.84rem;
            color: #94a3b8;
            line-height: 1.55;
        }
    </style>
</head>
<body>
    <div class="exit-card">
        <div class="exit-icon">
            <i class="bi bi-check-circle-fill"></i>
        </div>
        <h4 class="fw-bold text-white mb-2">Anda Berhasil Keluar</h4>
        <p class="exit-note mb-4">
            Sesi Anda di <strong><?= APP_NAME ?></strong> telah diakhiri dengan aman.
            Anda akan dialihkan keluar dari website dalam beberapa detik...
        </p>

        <div class="d-grid gap-2">
            <a href="https://www.google.com" class="btn btn-outline-light py-2">
                <i class="bi bi-box-arrow-up-right me-2"></i>Keluar Sekarang
            </a>
            <a href="<?= BASE_URL ?>/login.php" class="btn btn-primary fw-semibold py-2">
                <i class="bi bi-box-arrow-in-right me-2"></i>Login Kembali
            </a>
        </div>
    </div>

    <script>
        setTimeout(function () {
            window.location.replace('https://www.google.com');
        }, 1800);
    </script>
</body>
</html>
