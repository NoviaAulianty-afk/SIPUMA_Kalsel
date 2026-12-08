<?php
// includes/header.php
$user = currentUser();
$csrfToken = csrfToken();
$userInitial = strtoupper(substr($user['nama'], 0, 1));
$currentScript = basename($_SERVER['PHP_SELF']);
$showBackButton = $currentScript !== 'dashboard.php';
$navbarBackUrl = BASE_URL . '/pages/dashboard.php';
$navbarBackTitle = 'Kembali ke Dashboard Umum';
if (
    $currentScript === 'input_data.php'
    || strpos($currentScript, 'edit_') === 0
    || strpos($currentScript, 'tambah_') === 0
    || strpos($currentScript, 'detail_') === 0
    || strpos($currentScript, 'reset_') === 0
    || strpos($currentScript, 'verifikasi_agenda') === 0
) {
    if (!empty($backUrl)) {
        $navbarBackUrl = $backUrl;
    } else {
        $navbarBackUrl = getReturnUrl(BASE_URL . '/pages/dashboard.php');
    }
    $navbarBackTitle = 'Kembali ke halaman sebelumnya';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle ?? APP_NAME) ?> — <?= APP_NAME ?></title>
    <?php if (isLoggedIn()): ?>
    <script>
    (function () {
        try {
            var expectedToken = <?= json_encode($_SESSION['tab_auth_token'] ?? '') ?>;
            <?php if (!empty($_SESSION['tab_auth_window']) && time() <= (int)$_SESSION['tab_auth_window']): ?>
                if (expectedToken) {
                    sessionStorage.setItem('sipuma_tab_auth', expectedToken);
                }
            <?php else: ?>
                if (!expectedToken || sessionStorage.getItem('sipuma_tab_auth') !== expectedToken) {
                    window.location.replace(<?= json_encode(BASE_URL . '/logout.php?silent=1') ?>);
                }
            <?php endif; ?>
        } catch (e) {}
    })();
    </script>
    <?php endif; ?>
    <!-- Bootstrap 5 -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <!-- DataTables -->
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap5.min.css">
    <!-- Select2 -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css?v=<?= filemtime(__DIR__ . '/../assets/css/style.css') ?>">
</head>
<body<?= isPimpinan() ? ' class="role-pimpinan"' : '' ?>>

<!-- ======================================================
     TOPBAR
     ====================================================== -->
<nav class="navbar navbar-expand-lg fixed-top topbar" id="topbar">
    <div class="container-fluid px-3">

        <!-- Left: Toggle + Brand -->
        <div class="d-flex align-items-center gap-3">
            <?php if ($showBackButton): ?>
            <button class="btn-sidebar-toggle" id="backButton" type="button"
                    data-back-url="<?= htmlspecialchars($navbarBackUrl) ?>"
                    title="<?= htmlspecialchars($navbarBackTitle) ?>" aria-label="<?= htmlspecialchars($navbarBackTitle) ?>">
                <i class="bi bi-arrow-left" style="font-size:1.1rem"></i>
            </button>
            <?php endif; ?>

            <!-- Sidebar Toggle — always visible -->
            <button class="btn-sidebar-toggle" id="sidebarToggle" type="button" title="Buka/Tutup Sidebar">
                <i class="bi bi-layout-sidebar-inset" id="toggleIcon" style="font-size:1.1rem"></i>
            </button>

            <!-- Brand: SIPUMA logo + name -->
            <a class="d-flex align-items-center gap-2 text-decoration-none"
               href="<?= BASE_URL ?>/pages/dashboard.php">
                <img src="<?= BASE_URL ?>/assets/img/logo-karantina.png"
                     alt="Badan Karantina Indonesia"
                     style="height:36px;width:36px;object-fit:cover;border-radius:50%;">
                <div class="d-none d-sm-block">
                    <div class="topbar-brand-name"><?= APP_NAME ?></div>
                    <div class="topbar-brand-sub"><?= APP_SHORT ?></div>
                </div>
            </a>
        </div>

        <!-- Right: user info (desktop link / mobile dropdown) -->
        <div class="d-flex align-items-center gap-2 ms-auto">

            <!-- Desktop: User Pill langsung ke Profil (Logout ada di bawah sidebar) -->
            <a href="<?= BASE_URL ?>/pages/profil.php" class="topbar-user-pill text-decoration-none d-none d-lg-flex">
                <div class="topbar-avatar"><?= $userInitial ?></div>
                <span><?= htmlspecialchars($user['nama']) ?></span>
                <span class="badge ms-1"
                      style="background:<?= $user['role']==='admin' ? 'rgba(251,191,36,0.2);color:#fbbf24' : ($user['role']==='pimpinan' ? 'rgba(56,189,248,0.2);color:#38bdf8' : 'rgba(255,255,255,0.1);color:rgba(255,255,255,0.6)') ?>;font-size:0.6rem;border-radius:4px">
                    <?= ucfirst($user['role']) ?>
                </span>
            </a>

            <!-- Mobile / Tablet: User Dropdown dengan Profil & Logout -->
            <div class="dropdown d-lg-none">
                <button type="button"
                        class="topbar-user-pill border-0 dropdown-toggle"
                        id="topbarUserMenu"
                        data-bs-toggle="dropdown"
                        aria-expanded="false">
                    <div class="topbar-avatar"><?= $userInitial ?></div>
                    <span class="d-none d-sm-inline"><?= htmlspecialchars($user['nama']) ?></span>
                </button>
                <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0 mt-2" aria-labelledby="topbarUserMenu" style="min-width:190px;border-radius:12px;">
                    <li class="px-3 py-2 border-bottom">
                        <div class="fw-semibold small"><?= htmlspecialchars($user['nama']) ?></div>
                        <div class="text-muted" style="font-size:0.72rem"><?= ucfirst($user['role']) ?></div>
                    </li>
                    <li>
                        <a class="dropdown-item d-flex align-items-center gap-2 py-2" href="<?= BASE_URL ?>/pages/profil.php">
                            <i class="bi bi-person-circle text-primary"></i>
                            <span>Profil Saya</span>
                        </a>
                    </li>
                    <li><hr class="dropdown-divider my-1"></li>
                    <li>
                        <a class="dropdown-item d-flex align-items-center gap-2 py-2 text-danger sidebar-logout-trigger" href="<?= BASE_URL ?>/logout.php">
                            <i class="bi bi-box-arrow-right"></i>
                            <span>Keluar (Logout)</span>
                        </a>
                    </li>
                </ul>
            </div>

        </div>

    </div>
</nav>

<!-- Sidebar Overlay (mobile) -->
<div class="sidebar-overlay" id="sidebarOverlay"></div>

<div class="d-flex" id="wrapper">

    <!-- Sidebar -->
    <?php include __DIR__ . '/sidebar.php'; ?>

    <!-- Page Content -->
    <div id="page-content">
        <div class="container-fluid py-4 px-4">
