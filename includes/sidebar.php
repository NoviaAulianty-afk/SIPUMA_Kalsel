<?php
// includes/sidebar.php
$currentPage = basename($_SERVER['PHP_SELF']);
$user = currentUser();
$userInitial = strtoupper(substr($user['nama'], 0, 1));

// Pages that belong to the "Laporan" group
$laporanPages = ['laporan_berita.php', 'monitoring_media.php', 'laporan_bkhit.php', 'laporan_kegiatan.php', 'laporan_rekapitulasi.php'];
$laporanActive = in_array($currentPage, $laporanPages);

$laporanItems = [
    ['href' => BASE_URL . '/pages/laporan_berita.php',       'icon' => 'bi-newspaper',         'label' => 'Laporan Kehumasan',          'page' => 'laporan_berita.php'],
    ['href' => BASE_URL . '/pages/monitoring_media.php',     'icon' => 'bi-broadcast-pin',     'label' => 'Monitoring & Analisis Media','page' => 'monitoring_media.php'],
    ['href' => BASE_URL . '/pages/laporan_bkhit.php',        'icon' => 'bi-file-earmark-text', 'label' => 'Laporan Publikasi BKHIT',    'page' => 'laporan_bkhit.php'],
    ['href' => BASE_URL . '/pages/laporan_kegiatan.php',     'icon' => 'bi-journal-check',     'label' => 'Laporan Kegiatan',           'page' => 'laporan_kegiatan.php'],
    ['href' => BASE_URL . '/pages/laporan_rekapitulasi.php', 'icon' => 'bi-bar-chart-line',    'label' => 'Laporan Rekapitulasi',       'page' => 'laporan_rekapitulasi.php'],
];

$settingPages = ['data_petugas.php', 'users.php', 'categories.php', 'wilker.php', 'media_sosial.php', 'kontak_media.php', 'jenis_kegiatan.php', 'activity_log.php'];
$settingActive = in_array($currentPage, $settingPages);
$settingItems = [
    ['href' => BASE_URL . '/pages/data_petugas.php', 'icon' => 'bi-person-lines-fill', 'label' => 'Data Petugas',      'page' => 'data_petugas.php'],
    ['href' => BASE_URL . '/admin/users.php',        'icon' => 'bi-people',            'label' => 'Kelola Pengguna',   'page' => 'users.php'],
    ['href' => BASE_URL . '/admin/categories.php',   'icon' => 'bi-tags',              'label' => 'Kategori Berita',   'page' => 'categories.php'],
    ['href' => BASE_URL . '/admin/wilker.php',       'icon' => 'bi-geo-alt',           'label' => 'Wilayah Kerja',     'page' => 'wilker.php'],
    ['href' => BASE_URL . '/admin/media_sosial.php', 'icon' => 'bi-share',             'label' => 'Akun Media Sosial', 'page' => 'media_sosial.php'],
    ['href' => BASE_URL . '/admin/kontak_media.php', 'icon' => 'bi-person-rolodex',    'label' => 'Kontak Media',      'page' => 'kontak_media.php'],
    ['href' => BASE_URL . '/admin/jenis_kegiatan.php', 'icon' => 'bi-calendar2-check', 'label' => 'Jenis Kegiatan',   'page' => 'jenis_kegiatan.php'],
    ['href' => BASE_URL . '/admin/activity_log.php', 'icon' => 'bi-clock-history',     'label' => 'Riwayat Aktivitas', 'page' => 'activity_log.php'],
];

if ($user['role'] === 'pimpinan') {
    $navItems = [
        ['href' => BASE_URL . '/pages/dashboard.php',    'icon' => 'bi-speedometer2',     'label' => 'Dashboard Pimpinan', 'page' => 'dashboard.php'],
        ['href' => BASE_URL . '/pages/data_petugas.php', 'icon' => 'bi-person-lines-fill', 'label' => 'Data Petugas',       'page' => 'data_petugas.php'],
    ];
} elseif ($user['role'] === 'admin') {
    $navItems = [
        ['href' => BASE_URL . '/pages/dashboard.php',  'icon' => 'bi-speedometer2', 'label' => 'Dashboard Umum',       'page' => 'dashboard.php'],
        ['href' => BASE_URL . '/pages/input_data.php', 'icon' => 'bi-plus-circle',  'label' => 'Input Data Publikasi', 'page' => 'input_data.php'],
    ];
} else {
    $navItems = [
        ['href' => BASE_URL . '/pages/dashboard.php',        'icon' => 'bi-speedometer2',  'label' => 'Dashboard Umum',       'page' => 'dashboard.php'],
        ['href' => BASE_URL . '/pages/input_data.php',       'icon' => 'bi-plus-circle',   'label' => 'Input Data Publikasi', 'page' => 'input_data.php'],
        ['href' => BASE_URL . '/pages/agenda_kegiatan.php',  'icon' => 'bi-calendar-check','label' => 'Agenda Kegiatan',      'page' => 'agenda_kegiatan.php'],
        ['href' => BASE_URL . '/pages/riwayat_kegiatan.php', 'icon' => 'bi-clock-history', 'label' => 'Riwayat Kegiatan',     'page' => 'riwayat_kegiatan.php'],
    ];
}

$pendingAgendaCount = 0;
$userVerifiedAgendaCount = 0;
$userRejectedAgendaCount = 0;
if ($user['role'] === 'admin') {
    try {
        $pdoSidebar = getDB();
        ensureAgendaKegiatanTable($pdoSidebar);
        $pendingAgendaCount = (int)$pdoSidebar->query("SELECT COUNT(*) FROM agenda_kegiatan WHERE hidden_from_verifikasi=0 AND status_verifikasi='menunggu'")->fetchColumn();
    } catch (Throwable $e) {
        $pendingAgendaCount = 0;
    }
} elseif ($user['role'] === 'user' && !empty($user['id'])) {
    try {
        $pdoSidebar = getDB();
        ensureAgendaKegiatanTable($pdoSidebar);
        $stRej = $pdoSidebar->prepare("SELECT COUNT(*) FROM agenda_kegiatan WHERE created_by=? AND deleted_by_admin=0 AND status_verifikasi='ditolak'");
        $stRej->execute([$user['id']]);
        $userRejectedAgendaCount = (int)$stRej->fetchColumn();

        $seenCookieKey = 'sipuma_verified_seen_' . (int)$user['id'];
        $verifiedSeenAt = $_SESSION[$seenCookieKey] ?? ($_COOKIE[$seenCookieKey] ?? '');
        if ($verifiedSeenAt !== '') {
            $stVer = $pdoSidebar->prepare("SELECT COUNT(*) FROM agenda_kegiatan WHERE created_by=? AND deleted_by_admin=0 AND status_verifikasi='disetujui' AND verified_at > ?");
            $stVer->execute([$user['id'], $verifiedSeenAt]);
        } else {
            $stVer = $pdoSidebar->prepare("SELECT COUNT(*) FROM agenda_kegiatan WHERE created_by=? AND deleted_by_admin=0 AND status_verifikasi='disetujui' AND verified_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)");
            $stVer->execute([$user['id']]);
        }
        $userVerifiedAgendaCount = (int)$stVer->fetchColumn();
    } catch (Throwable $e) {
        $userRejectedAgendaCount = 0;
        $userVerifiedAgendaCount = 0;
    }
}

$adminItems = [
    ['href' => BASE_URL . '/admin/verifikasi_kegiatan.php', 'icon' => 'bi-patch-check',       'label' => 'Verifikasi Kegiatan', 'page' => 'verifikasi_kegiatan.php', 'badge' => $pendingAgendaCount],
];
?>
<nav id="sidebar">

    <!-- ── Main Navigation ── -->
    <div class="sidebar-nav">
        <div class="sidebar-label">Menu Utama</div>

        <?php if ($user['role'] === 'admin'): ?>
        <a href="<?= BASE_URL ?>/pages/dashboard.php"
           class="sidebar-link <?= $currentPage === 'dashboard.php' ? 'active' : '' ?>">
            <i class="bi bi-speedometer2"></i>
            <span>Dashboard Umum</span>
        </a>

        <div class="sidebar-group <?= $settingActive ? 'open' : '' ?>">
            <button type="button" class="sidebar-link sidebar-group-toggle w-100"
                    aria-expanded="<?= $settingActive ? 'true' : 'false' ?>"
                    aria-controls="settingGroupBody"
                    onclick="const group = this.closest('.sidebar-group'); group.classList.toggle('open'); this.setAttribute('aria-expanded', group.classList.contains('open'));">
                <i class="bi bi-gear"></i>
                <span>Setting</span>
                <i class="bi bi-chevron-down sidebar-chevron ms-auto"></i>
            </button>
            <div class="sidebar-group-body" id="settingGroupBody">
                <?php foreach ($settingItems as $item): ?>
                <a href="<?= $item['href'] ?>"
                   class="sidebar-link sidebar-child <?= $currentPage === $item['page'] ? 'active' : '' ?>">
                    <i class="bi <?= $item['icon'] ?>"></i>
                    <span><?= $item['label'] ?></span>
                </a>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="sidebar-label">Administrasi</div>
        <a href="<?= BASE_URL ?>/pages/input_data.php"
           class="sidebar-link <?= $currentPage === 'input_data.php' ? 'active' : '' ?>">
            <i class="bi bi-plus-circle"></i>
            <span>Input Data Publikasi</span>
        </a>
        <?php foreach ($adminItems as $item): ?>
        <a href="<?= $item['href'] ?>"
           class="sidebar-link <?= $currentPage === $item['page'] ? 'active' : '' ?>">
            <i class="bi <?= $item['icon'] ?>"></i>
            <span><?= $item['label'] ?></span>
            <?php if (!empty($item['badge'])): ?>
            <span class="badge bg-warning text-dark ms-auto rounded-pill" style="font-size:0.65rem;"><?= (int)$item['badge'] ?></span>
            <?php endif; ?>
        </a>
        <?php endforeach; ?>
        <a href="<?= BASE_URL ?>/admin/monitoring.php"
           class="sidebar-link <?= $currentPage === 'monitoring.php' ? 'active' : '' ?>">
            <i class="bi bi-graph-up-arrow"></i>
            <span>Monitoring Pengguna</span>
        </a>
        <?php else: ?>
        <?php foreach ($navItems as $item): ?>
        <a href="<?= $item['href'] ?>"
           class="sidebar-link <?= $currentPage === $item['page'] ? 'active' : '' ?>">
            <i class="bi <?= $item['icon'] ?>"></i>
            <span><?= $item['label'] ?></span>
            <?php if ($item['page'] === 'riwayat_kegiatan.php'): ?>
                <?php if ($userRejectedAgendaCount > 0): ?>
                <span class="badge bg-danger ms-auto rounded-pill" style="font-size:0.65rem;" title="Ditolak (perlu kirim ulang)"><?= $userRejectedAgendaCount ?></span>
                <?php elseif ($userVerifiedAgendaCount > 0): ?>
                <span class="badge bg-success ms-auto rounded-pill" style="font-size:0.65rem;" title="Sudah terverifikasi"><?= $userVerifiedAgendaCount ?></span>
                <?php endif; ?>
            <?php endif; ?>
        </a>
        <?php endforeach; ?>
        <?php endif; ?>

        <!-- ── Laporan (accordion) ── -->
        <div class="sidebar-label">Laporan &amp; Publikasi</div>
        <div class="sidebar-group <?= $laporanActive ? 'open' : '' ?>">
            <button type="button" class="sidebar-link sidebar-group-toggle w-100"
                    onclick="this.closest('.sidebar-group').classList.toggle('open')">
                <i class="bi bi-clipboard-data"></i>
                <span>Laporan</span>
                <i class="bi bi-chevron-down sidebar-chevron ms-auto"></i>
            </button>
            <div class="sidebar-group-body">
                <?php foreach ($laporanItems as $item): ?>
                <a href="<?= $item['href'] ?>"
                   class="sidebar-link sidebar-child <?= $currentPage === $item['page'] ? 'active' : '' ?>">
                    <i class="bi <?= $item['icon'] ?>"></i>
                    <span><?= $item['label'] ?></span>
                </a>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- ── Footer: User Info ── -->
    <div class="sidebar-footer">
        <div class="sidebar-user-card">
            <div class="sidebar-avatar"><?= $userInitial ?></div>
            <div class="overflow-hidden">
                <div class="sidebar-user-name"><?= htmlspecialchars($user['nama']) ?></div>
                <div class="sidebar-user-role">
                    <?= ucfirst($user['role']) ?> &bull;
                    <a href="<?= BASE_URL ?>/pages/profil.php">Profil</a>
                </div>
            </div>
        </div>
        <a href="<?= BASE_URL ?>/logout.php" class="sidebar-logout d-none d-lg-flex">
            <i class="bi bi-box-arrow-right"></i>
            <span>Logout</span>
        </a>
        <div class="sidebar-credit">Created by Novia aulianty | PKL Uniska 2026</div>
    </div>

</nav>
