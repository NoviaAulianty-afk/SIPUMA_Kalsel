<?php
// login.php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

if (!headers_sent()) {
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    header('Expires: Sat, 01 Jan 2000 00:00:00 GMT');
}

if (isset($_GET['success']) && isLoggedIn()) {
    $_SESSION = [];
    session_unset();
    session_destroy();
} elseif (isLoggedIn()) {
    header('Location: ' . BASE_URL . '/pages/dashboard.php');
    exit;
}

$error = '';
$logoutSuccess = trim($_GET['success'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($username) || empty($password)) {
        $error = 'Username dan password harus diisi.';
    } else {
        try {
            $pdo = getDB();
            $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? AND is_active = 1 LIMIT 1");
            $stmt->execute([$username]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password'])) {
                session_regenerate_id(true);
                $_SESSION['user_id']             = $user['id'];
                $_SESSION['user_username']       = $user['username'];
                $_SESSION['user_nama']           = $user['nama'];
                $_SESSION['user_role']           = $user['role'];
                $_SESSION['user_is_super_admin'] = !empty($user['is_super_admin']) ? 1 : 0;
                $_SESSION['tab_auth_token']      = bin2hex(random_bytes(16));
                $_SESSION['tab_auth_window']     = time() + 15;
                csrfToken();
                logActivity('login');
                header('Location: ' . BASE_URL . '/pages/dashboard.php');
                exit;
            } else {
                $error = 'Username atau password salah, atau akun tidak aktif.';
            }
        } catch (PDOException $e) {
            $error = 'Terjadi kesalahan pada server. Silakan coba lagi.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Login — <?= APP_NAME ?></title>
    <script>
    try {
        sessionStorage.removeItem('sipuma_tab_auth');
        var loginParams = new URLSearchParams(window.location.search);
        if (sessionStorage.getItem('sipuma_exit_on_back') === '1' && !loginParams.has('success')) {
            document.documentElement.style.display = 'none';
            window.history.back();
        }
    } catch (e) {}
    </script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css?v=<?= filemtime(__DIR__ . '/assets/css/style.css') ?>">
</head>
<body>

<div class="login-wrapper">

    <!-- ============ LEFT PANEL: Badan Karantina ============ -->
    <div class="login-left">
        <div class="login-left-bg-slider" aria-hidden="true">
            <div class="login-left-bg-track" id="loginBgTrack">
                <div class="login-left-bg-slide" style="background-image:url('<?= BASE_URL ?>/assets/img/login-slide-1.jpg')"></div>
                <div class="login-left-bg-slide" style="background-image:url('<?= BASE_URL ?>/assets/img/login-slide-2.jpg')"></div>
                <div class="login-left-bg-slide" style="background-image:url('<?= BASE_URL ?>/assets/img/login-slide-3.jpg')"></div>
                <div class="login-left-bg-slide" style="background-image:url('<?= BASE_URL ?>/assets/img/login-slide-1.jpg')"></div>
            </div>
            <div class="login-left-bg-overlay"></div>
        </div>
        <img src="<?= BASE_URL ?>/assets/img/logo-karantina.png"
             alt="Logo Badan Karantina Indonesia"
             class="login-left-logo">
        <div class="login-left-title">Badan Karantina Indonesia</div>
        <div class="login-left-sub">
            Balai Karantina Hewan, Ikan, dan Tumbuhan<br>Kalimantan Selatan
        </div>

        <!-- Decorative dots synced with slideshow -->
        <div class="d-flex gap-2 mt-4" id="loginSlideDots">
            <span class="login-slide-dot active"></span>
            <span class="login-slide-dot"></span>
            <span class="login-slide-dot"></span>
        </div>
    </div>

    <!-- ============ RIGHT PANEL: SIPUMA Login Form ============ -->
    <div class="login-right">

        <!-- SIPUMA Brand -->
        <div class="mb-4">
            <img src="<?= BASE_URL ?>/assets/img/logo-karantina.png"
                 alt="Logo Badan Karantina Indonesia"
                 class="login-sipuma-logo">
            <div class="login-app-title">
                <span class="login-gold-accent">SIPUMA</span> KALSEL
            </div>
            <div class="login-app-subtitle">
                <?= APP_FULL_NAME ?><br>
                Sistem Pelaporan Internal (PKL Uniska 2026) &bull; Khusus petugas terdaftar BKHIT Kalsel
            </div>
        </div>

        <!-- Divider -->
        <div class="login-divider">
            <div class="login-divider-line"></div>
            <span style="font-size:0.65rem;color:rgba(255,255,255,0.25);font-weight:600;letter-spacing:0.08em">SIGN IN</span>
            <div class="login-divider-line"></div>
        </div>

        <!-- Success Alert (misal setelah Logout) -->
        <?php if ($logoutSuccess): ?>
        <div class="alert d-flex align-items-center gap-2 mb-3 py-2"
             style="background:rgba(34,197,94,0.15);border:1px solid rgba(34,197,94,0.35);border-radius:8px;color:#86efac;font-size:0.82rem">
            <i class="bi bi-check-circle-fill" style="color:#22c55e"></i>
            <?= htmlspecialchars($logoutSuccess) ?>
        </div>
        <?php endif; ?>

        <!-- Error Alert -->
        <?php if ($error): ?>
        <div class="alert d-flex align-items-center gap-2 mb-3 py-2"
             style="background:rgba(239,68,68,0.15);border:1px solid rgba(239,68,68,0.3);border-radius:8px;color:#fca5a5;font-size:0.82rem">
            <i class="bi bi-exclamation-triangle-fill" style="color:#ef4444"></i>
            <?= htmlspecialchars($error) ?>
        </div>
        <?php endif; ?>

        <!-- Login Form -->
        <form method="POST" action="<?= BASE_URL ?>/login.php" autocomplete="off">
            <div class="mb-3">
                <label class="login-form-label">Username</label>
                <div class="input-group">
                    <span class="input-group-text login-input-icon">
                        <i class="bi bi-person-fill" style="font-size:0.9rem"></i>
                    </span>
                    <input type="text" name="username"
                           class="form-control login-form-control"
                           placeholder="Masukkan username"
                           value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
                           required autofocus>
                </div>
            </div>

            <div class="mb-4">
                <label class="login-form-label">Password</label>
                <div class="input-group">
                    <span class="input-group-text login-input-icon">
                        <i class="bi bi-lock-fill" style="font-size:0.9rem"></i>
                    </span>
                    <input type="password" id="password" name="password"
                           class="form-control login-form-control"
                           placeholder="Masukkan password"
                           required>
                    <button type="button" class="input-group-text login-toggle-btn" id="togglePwd">
                        <i class="bi bi-eye" style="font-size:0.9rem"></i>
                    </button>
                </div>
            </div>

            <button type="submit" id="btnSubmitLogin" class="btn btn-login">
                <i class="bi bi-box-arrow-in-right me-2"></i>Masuk ke Sistem
            </button>
        </form>

        <div class="login-version">
            <?= APP_NAME ?> v<?= APP_VERSION ?> &copy; <?= date('Y') ?> BKHIT Kalsel
            <div class="mt-2">
                <a href="<?= BASE_URL ?>/"
                   onclick="try{sessionStorage.removeItem('sipuma_exit_on_back');}catch(e){} window.location.replace(this.href); return false;"
                   class="text-decoration-none small" style="color:rgba(255,255,255,0.65);">
                    <i class="bi bi-arrow-left me-1"></i>Kembali ke Beranda
                </a>
            </div>
        </div>
    </div>

</div><!-- /login-wrapper -->

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.getElementById('togglePwd').addEventListener('click', function () {
    const pwd = document.getElementById('password');
    const icon = this.querySelector('i');
    if (pwd.type === 'password') {
        pwd.type = 'text';
        icon.className = 'bi bi-eye-slash';
    } else {
        pwd.type = 'password';
        icon.className = 'bi bi-eye';
    }
});
</script>
<script>
(function () {
    const params = new URLSearchParams(window.location.search);
    if (params.has('success')) {
        try { sessionStorage.setItem('sipuma_exit_on_back', '1'); } catch (e) {}
    }

    window.addEventListener('pageshow', function (event) {
        if (event.persisted) {
            try {
                if (sessionStorage.getItem('sipuma_exit_on_back') === '1' && !params.has('success')) {
                    document.documentElement.style.display = 'none';
                    window.history.back();
                }
            } catch (e) {}
        }
    });

    const loginForm = document.querySelector('form[action*="login.php"]') || document.querySelector('form');
    const loginBtn = document.getElementById('btnSubmitLogin');
    let loginBtnClicked = false;
    if (loginBtn) {
        loginBtn.addEventListener('click', function () {
            loginBtnClicked = true;
        });
    }
    if (loginForm) {
        loginForm.addEventListener('submit', function (e) {
            if (!loginBtnClicked) {
                e.preventDefault();
                return false;
            }
            loginBtnClicked = false;
            try { sessionStorage.removeItem('sipuma_exit_on_back'); } catch (err) {}
        });
    }

    const bgTrack = document.getElementById('loginBgTrack');
    const slideDots = document.querySelectorAll('#loginSlideDots .login-slide-dot');
    if (bgTrack && slideDots.length === 3) {
        let slideIdx = 0;

        function resetToFirstSlide() {
            bgTrack.style.transition = 'none';
            slideIdx = 0;
            bgTrack.style.transform = 'translateX(0%)';
            void bgTrack.offsetWidth;
            bgTrack.style.transition = 'transform 0.9s ease-in-out';
            slideDots.forEach(function (dot, i) {
                dot.classList.toggle('active', i === 0);
            });
        }

        bgTrack.addEventListener('transitionend', function () {
            if (slideIdx >= 3) {
                resetToFirstSlide();
            }
        });

        window.addEventListener('resize', function () {
            if (bgTrack.offsetParent !== null && slideIdx >= 3) {
                resetToFirstSlide();
            }
        });

        setInterval(function () {
            if (bgTrack.offsetParent === null || document.hidden) {
                return;
            }
            if (slideIdx >= 3) {
                resetToFirstSlide();
            }
            slideIdx += 1;
            bgTrack.style.transform = 'translateX(-' + (slideIdx * 25) + '%)';
            const activeDot = slideIdx % 3;
            slideDots.forEach(function (dot, i) {
                dot.classList.toggle('active', i === activeDot);
            });
        }, 4500);
    }
})();
</script>
</body>
</html>
