<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/periode_helper.php';
requireLogin();
$pageTitle = 'Dashboard Umum';

$pdo = getDB();
ensureRoleSplitTablesSynced($pdo);
$dashboardDateWita = (new DateTimeImmutable('now', new DateTimeZone('Asia/Makassar')))->format('d F Y');

// Filter & Periode A/B
$periodeData = getPeriodeFilter();
if ($periodeData['is_periode']) {
    $filterYear       = $periodeData['year'];
    $filterMonthStart = $periodeData['month_start'];
    $filterMonthEnd   = $periodeData['month_end'];
    $filterMonth      = $filterMonthStart;
    $periodeLabel     = ($filterMonthStart === $filterMonthEnd)
        ? MONTHS_ID[$filterMonthStart] . ' ' . $filterYear
        : MONTHS_ID[$filterMonthStart] . ' - ' . MONTHS_ID[$filterMonthEnd] . ' ' . $filterYear;
} else {
    $filterYear       = (int)($_GET['year']  ?? date('Y'));
    $filterMonth      = (int)($_GET['month'] ?? 0);
    $filterMonthStart = $filterMonth > 0 ? $filterMonth : 1;
    $filterMonthEnd   = $filterMonth > 0 ? $filterMonth : 12;
    $periodeLabel     = ($filterMonth > 0 ? MONTHS_ID[$filterMonth] . ' ' : 'Semua Bulan · ') . $filterYear;
}

// ---- Stat Cards (all-time for quick glance, filtered for tables) ----
$totalBerita   = $pdo->query("SELECT COUNT(*) FROM rekap_pemberitaan")->fetchColumn();
$totalMonitor  = $pdo->query("SELECT COUNT(*) FROM media_monitoring")->fetchColumn();
$totalKehumasan = $pdo->query("SELECT COUNT(*) FROM produk_kehumasan")->fetchColumn();
$totalUsers    = $pdo->query("SELECT COUNT(*) FROM users WHERE is_active=1")->fetchColumn();

// ---- A: Insight Akun Media Sosial ----
$medsosAccounts = $pdo->query(
    "SELECT platform, COUNT(*) as jumlah, GROUP_CONCAT(CONCAT('<a href=\"', url, '\" target=\"_blank\">', username_akun, '</a>') SEPARATOR '<br>') as links
     FROM media_sosial_accounts WHERE is_active=1 GROUP BY platform ORDER BY platform"
)->fetchAll();

// ---- B: Rekapitulasi Bulanan ----
$rekap = [];
for ($m = 1; $m <= 12; $m++) {
    $rekap[$m] = ['berita' => 0, 'non_berita' => 0, 'media_monitoring' => 0];
}

// Berita (rekap_pemberitaan)
$stmt = $pdo->prepare("SELECT MONTH(waktu_unggah) as bln, COUNT(*) as cnt FROM rekap_pemberitaan WHERE YEAR(waktu_unggah)=? GROUP BY bln");
$stmt->execute([$filterYear]);
foreach ($stmt->fetchAll() as $row) { $rekap[(int)$row['bln']]['berita'] = (int)$row['cnt']; }

// Non-Berita = ucapan + produk_kehumasan yang memiliki minimal satu link publikasi
$stmt = $pdo->prepare(
    "SELECT MONTH(waktu_unggah) AS bln, COUNT(*) AS cnt
     FROM ucapan
     WHERE YEAR(waktu_unggah) = ?
       AND (
           NULLIF(TRIM(link_ig), '') IS NOT NULL
           OR NULLIF(TRIM(link_fb), '') IS NOT NULL
           OR NULLIF(TRIM(link_tiktok), '') IS NOT NULL
       )
     GROUP BY bln"
);
$stmt->execute([$filterYear]);
foreach ($stmt->fetchAll() as $row) { $rekap[(int)$row['bln']]['non_berita'] += (int)$row['cnt']; }

$stmt = $pdo->prepare(
    "SELECT MONTH(waktu) AS bln, COUNT(*) AS cnt
     FROM produk_kehumasan
     WHERE YEAR(waktu) = ?
       AND (
           NULLIF(TRIM(link_ig), '') IS NOT NULL
           OR NULLIF(TRIM(link_fb), '') IS NOT NULL
           OR NULLIF(TRIM(link_tiktok), '') IS NOT NULL
           OR NULLIF(TRIM(link_youtube), '') IS NOT NULL
       )
     GROUP BY bln"
);
$stmt->execute([$filterYear]);
foreach ($stmt->fetchAll() as $row) { $rekap[(int)$row['bln']]['non_berita'] += (int)$row['cnt']; }

// Media Monitoring
$stmt = $pdo->prepare("SELECT MONTH(waktu_unggah) as bln, COUNT(*) as cnt FROM media_monitoring WHERE YEAR(waktu_unggah)=? GROUP BY bln");
$stmt->execute([$filterYear]);
foreach ($stmt->fetchAll() as $row) { $rekap[(int)$row['bln']]['media_monitoring'] = (int)$row['cnt']; }

$totalBeritaRekap   = 0;
$totalNonBerita     = 0;
$totalMediaMonitor  = 0;
for ($m = $filterMonthStart; $m <= $filterMonthEnd; $m++) {
    $totalBeritaRekap  += $rekap[$m]['berita'];
    $totalNonBerita    += $rekap[$m]['non_berita'];
    $totalMediaMonitor += $rekap[$m]['media_monitoring'];
}

// ---- C: Total per Wilker ----
$wilkerList = $pdo->query("SELECT * FROM wilker WHERE is_active=1 ORDER BY id")->fetchAll();
$wilkerData = [];
foreach ($wilkerList as $w) {
    $cnt = 0;
    $q = "SELECT COUNT(*) FROM rekap_pemberitaan WHERE wilker_id=?";
    $params = [$w['id']];
    if ($periodeData['is_periode']) {
        $q .= " AND MONTH(waktu_unggah) BETWEEN ? AND ? AND YEAR(waktu_unggah)=?";
        $params[] = $filterMonthStart; $params[] = $filterMonthEnd; $params[] = $filterYear;
    } elseif ($filterMonth > 0) {
        $q .= " AND MONTH(waktu_unggah)=? AND YEAR(waktu_unggah)=?";
        $params[] = $filterMonth; $params[] = $filterYear;
    } elseif ($filterYear) {
        $q .= " AND YEAR(waktu_unggah)=?";
        $params[] = $filterYear;
    }
    $stmt = $pdo->prepare($q);
    $stmt->execute($params);
    $cnt = (int)$stmt->fetchColumn();
    $wilkerData[] = ['nama' => $w['nama'], 'jumlah' => $cnt];
}

// ---- D: Total per Kategori Berita ----
$categoryList = $pdo->query("SELECT * FROM categories WHERE is_active=1 ORDER BY id")->fetchAll();
$catData = [];
foreach ($categoryList as $c) {
    $q = "SELECT COUNT(*) FROM rekap_pemberitaan WHERE category_id=?";
    $params = [$c['id']];
    if ($periodeData['is_periode']) {
        $q .= " AND MONTH(waktu_unggah) BETWEEN ? AND ? AND YEAR(waktu_unggah)=?";
        $params[] = $filterMonthStart; $params[] = $filterMonthEnd; $params[] = $filterYear;
    } elseif ($filterMonth > 0) {
        $q .= " AND MONTH(waktu_unggah)=? AND YEAR(waktu_unggah)=?";
        $params[] = $filterMonth; $params[] = $filterYear;
    } elseif ($filterYear) {
        $q .= " AND YEAR(waktu_unggah)=?";
        $params[] = $filterYear;
    }
    $stmt = $pdo->prepare($q);
    $stmt->execute($params);
    $catData[] = ['nama' => $c['nama'], 'jumlah' => (int)$stmt->fetchColumn()];
}

$years = range(date('Y'), 2020);

include __DIR__ . '/../includes/header.php';
if (isPimpinan()) {
    include __DIR__ . '/../includes/dashboard_pimpinan.php';
    include __DIR__ . '/../includes/footer.php';
    exit;
}
?>

<!-- Page Header -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="page-title mb-0">Dashboard Umum</h4>
        <div class="page-subtitle">Rekapitulasi data publikasi dan monitoring media</div>
    </div>
    <div class="text-muted" style="font-size:0.8rem"><i class="bi bi-calendar3 me-1"></i><?= $dashboardDateWita ?></div>
</div>

<?php if (!isAdmin() && !isPimpinan()):
    $dashUid = (int)(currentUser()['id'] ?? 0);
    $dashRejected = 0;
    $dashVerified = 0;
    if ($dashUid > 0) {
        try {
            ensureAgendaKegiatanTable($pdo);
            $stDRej = $pdo->prepare("SELECT COUNT(*) FROM agenda_kegiatan WHERE created_by=? AND deleted_by_admin=0 AND status_verifikasi='ditolak'");
            $stDRej->execute([$dashUid]);
            $dashRejected = (int)$stDRej->fetchColumn();

            $seenCookieKey = 'sipuma_verified_seen_' . $dashUid;
            $verifiedSeenAt = $_SESSION[$seenCookieKey] ?? ($_COOKIE[$seenCookieKey] ?? '');
            if ($verifiedSeenAt !== '') {
                $stDVer = $pdo->prepare("SELECT COUNT(*) FROM agenda_kegiatan WHERE created_by=? AND deleted_by_admin=0 AND status_verifikasi='disetujui' AND verified_at > ?");
                $stDVer->execute([$dashUid, $verifiedSeenAt]);
            } else {
                $stDVer = $pdo->prepare("SELECT COUNT(*) FROM agenda_kegiatan WHERE created_by=? AND deleted_by_admin=0 AND status_verifikasi='disetujui' AND verified_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)");
                $stDVer->execute([$dashUid]);
            }
            $dashVerified = (int)$stDVer->fetchColumn();
            if ($dashVerified > 0) {
                $nowWitaStr = date('Y-m-d H:i:s');
                $_SESSION[$seenCookieKey] = $nowWitaStr;
                if (!headers_sent()) {
                    setcookie($seenCookieKey, $nowWitaStr, time() + 86400 * 30, '/');
                }
            }
        } catch (Throwable $e) {}
    }
?>
    <?php if ($dashRejected > 0): ?>
    <div id="dashNotifRejected" class="alert alert-danger alert-dismissible fade show d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3 js-dash-auto-hide">
        <div><i class="bi bi-exclamation-triangle-fill me-2"></i><strong><?= $dashRejected ?> agenda kegiatan Anda ditolak</strong> oleh Admin. Silakan cek alasan penolakan dan kirim ulang data Anda.</div>
        <div class="d-flex align-items-center gap-2">
            <a href="<?= BASE_URL ?>/pages/riwayat_kegiatan.php" class="btn btn-sm btn-danger">Lihat &amp; Kirim Ulang</a>
            <button type="button" class="btn-close position-static" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
    </div>
    <?php endif; ?>
    <?php if ($dashVerified > 0): ?>
    <div id="dashNotifVerified" class="alert alert-success alert-dismissible fade show d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3 js-dash-auto-hide">
        <div><i class="bi bi-patch-check-fill me-2"></i><strong><?= $dashVerified ?> agenda kegiatan Anda sudah terverifikasi</strong> oleh Admin.</div>
        <div class="d-flex align-items-center gap-2">
            <a href="<?= BASE_URL ?>/pages/riwayat_kegiatan.php" class="btn btn-sm btn-success">Lihat Riwayat</a>
            <button type="button" class="btn-close position-static" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
    </div>
    <?php endif; ?>
    <?php if ($dashRejected > 0 || $dashVerified > 0): ?>
    <script>
    document.addEventListener('DOMContentLoaded', function () {
        setTimeout(function () {
            document.querySelectorAll('.js-dash-auto-hide').forEach(function (el) {
                if (typeof bootstrap !== 'undefined') {
                    bootstrap.Alert.getOrCreateInstance(el).close();
                } else {
                    el.remove();
                }
            });
        }, 8000);
    });
    </script>
    <?php endif; ?>
<?php endif; ?>

<!-- Stat Cards -->
<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="card stat-card stat-card-primary p-3">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="stat-value"><?= number_format($totalBerita) ?></div>
                    <div class="stat-label">Total Berita</div>
                </div>
                <div class="stat-icon"><i class="bi bi-newspaper"></i></div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card stat-card stat-card-success p-3">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="stat-value"><?= number_format($totalMonitor) ?></div>
                    <div class="stat-label">Media Eksternal</div>
                </div>
                <div class="stat-icon"><i class="bi bi-broadcast-pin"></i></div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card stat-card stat-card-amber p-3">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="stat-value"><?= number_format($totalKehumasan) ?></div>
                    <div class="stat-label">Produk Kehumasan</div>
                </div>
                <div class="stat-icon"><i class="bi bi-camera"></i></div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card stat-card stat-card-indigo p-3">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="stat-value"><?= number_format($totalUsers) ?></div>
                    <div class="stat-label">Pengguna Aktif</div>
                </div>
                <div class="stat-icon"><i class="bi bi-people"></i></div>
            </div>
        </div>
    </div>
</div>
<div class="text-muted mb-4" style="font-size:0.76rem;margin-top:-0.75rem;">
    <i class="bi bi-info-circle me-1"></i>Ringkasan kartu di atas menampilkan <strong>total seluruh data</strong> dari semua waktu (tidak berubah mengikuti filter periode/bulan/tahun di bawah).
</div>

<!-- Filter Row -->
<div class="filter-bar mb-4">
    <form method="GET" class="row g-2 align-items-end">
        <?php if (!$periodeData['is_periode']): ?>
        <div class="col-auto">
            <label class="form-label mb-1">Tahun</label>
            <select name="year" class="form-select form-select-sm" onchange="this.form.submit()">
                <?php foreach ($years as $y): ?>
                <option value="<?= $y ?>" <?= $y == $filterYear ? 'selected' : '' ?>><?= $y ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-auto">
            <label class="form-label mb-1">Bulan (untuk Wilker &amp; Kategori)</label>
            <select name="month" class="form-select form-select-sm" onchange="this.form.submit()">
                <option value="0" <?= $filterMonth === 0 ? 'selected' : '' ?>>Semua Bulan</option>
                <?php foreach (MONTHS_ID as $k => $v): ?>
                <option value="<?= $k ?>" <?= $k == $filterMonth ? 'selected' : '' ?>><?= $v ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <?php endif; ?>
        <?= renderPeriodeWidget() ?>
    </form>
</div>

<div class="row g-4">

    <!-- A: Akun Resmi Karantina -->
    <div class="col-12 col-lg-6">
        <div class="card card-accent-sky h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <div class="d-flex align-items-center gap-2">
                    <i class="bi bi-share icon-sky"></i>
                    <span>A. Akun Resmi Karantina</span>
                </div>
                <?php if(isAdmin()): ?>
                <a href="<?= BASE_URL ?>/admin/media_sosial.php" class="btn btn-sm btn-outline-primary"><i class="bi bi-gear"></i></a>
                <?php endif; ?>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead><tr><th style="width:40px">No</th><th>Platform</th><th class="text-center">Jumlah</th><th>Akun Resmi</th></tr></thead>
                        <tbody>
                        <?php if (empty($medsosAccounts)): ?>
                        <tr><td colspan="4" class="text-center text-muted py-4">Belum ada akun media sosial.</td></tr>
                        <?php else: ?>
                        <?php foreach ($medsosAccounts as $i => $a): ?>
                        <tr>
                            <td><?= $i+1 ?></td>
                            <td><span class="fw-semibold"><?= htmlspecialchars($a['platform']) ?></span></td>
                            <td class="text-center"><span class="badge bg-primary"><?= $a['jumlah'] ?></span></td>
                            <td style="font-size:0.78rem"><?= $a['links'] ?></td>
                        </tr>
                        <?php endforeach; ?>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- B: Rekapitulasi Bulanan -->
    <div class="col-12 col-lg-6">
        <div class="card card-accent-indigo h-100">
            <div class="card-header">
                <i class="bi bi-calendar-range icon-indigo"></i>
                <span>B. Rekapitulasi Bulanan (<?= $filterYear ?>)</span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th style="width:35px">No</th>
                                <th>Bulan</th>
                                <th class="text-center">Berita</th>
                                <th class="text-center">Non-Berita</th>
                                <th class="text-center">Media Eksternal</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php $noB = 1; foreach (MONTHS_ID as $m => $nama): ?>
                        <?php if ($periodeData['is_periode'] && ($m < $filterMonthStart || $m > $filterMonthEnd)) continue; ?>
                        <tr>
                            <td><?= $noB++ ?></td>
                            <td><?= $nama ?></td>
                            <td class="text-center"><?= $rekap[$m]['berita'] ?: '-' ?></td>
                            <td class="text-center"><?= $rekap[$m]['non_berita'] ?: '-' ?></td>
                            <td class="text-center"><?= $rekap[$m]['media_monitoring'] ?: '-' ?></td>
                        </tr>
                        <?php endforeach; ?>
                        </tbody>
                        <tfoot>
                            <tr class="table-primary fw-bold">
                                <td colspan="2">Total Keseluruhan Tahun</td>
                                <td class="text-center"><?= $totalBeritaRekap ?></td>
                                <td class="text-center"><?= $totalNonBerita ?></td>
                                <td class="text-center"><?= $totalMediaMonitor ?></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- C: Total per Wilker -->
    <div class="col-12 col-md-6">
        <div class="card card-accent-green">
            <div class="card-header">
                <i class="bi bi-geo-alt icon-green"></i>
                <span>C. Total per Wilayah Kerja</span>
                <small class="text-muted ms-auto fw-normal" style="font-size:0.72rem"><?= $periodeLabel ?></small>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead><tr><th style="width:40px">No</th><th>Wilayah Kerja</th><th class="text-center">Jumlah</th></tr></thead>
                        <tbody>
                        <?php $totalWilker = 0; ?>
                        <?php foreach ($wilkerData as $i => $w): ?>
                        <?php $totalWilker += $w['jumlah']; ?>
                        <tr>
                            <td><?= $i+1 ?></td>
                            <td><?= htmlspecialchars($w['nama']) ?></td>
                            <td class="text-center">
                                <?php if ($w['jumlah'] > 0): ?>
                                <span class="badge bg-success"><?= $w['jumlah'] ?></span>
                                <?php else: ?><span class="text-muted">—</span><?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        </tbody>
                        <tfoot>
                            <tr style="background:rgba(5,150,105,0.06);font-weight:700;border-top:2px solid rgba(5,150,105,0.2)">
                                <td colspan="2" style="color:#059669">Total</td>
                                <td class="text-center" style="color:#059669"><?= $totalWilker ?></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- D: Total per Kategori Berita -->
    <div class="col-12 col-md-6">
        <div class="card card-accent-amber">
            <div class="card-header">
                <i class="bi bi-tags icon-amber"></i>
                <span>D. Total per Kategori Berita</span>
                <small class="text-muted ms-auto fw-normal" style="font-size:0.72rem"><?= $periodeLabel ?></small>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead><tr><th style="width:40px">No</th><th>Kategori Berita</th><th class="text-center">Jumlah</th></tr></thead>
                        <tbody>
                        <?php $totalKat = 0; ?>
                        <?php foreach ($catData as $i => $c): ?>
                        <?php $totalKat += $c['jumlah']; ?>
                        <tr>
                            <td><?= $i+1 ?></td>
                            <td><?= htmlspecialchars($c['nama']) ?></td>
                            <td class="text-center">
                                <?php if ($c['jumlah'] > 0): ?>
                                <span class="badge bg-warning"><?= $c['jumlah'] ?></span>
                                <?php else: ?><span class="text-muted">—</span><?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        </tbody>
                        <tfoot>
                            <tr style="background:rgba(217,119,6,0.06);font-weight:700;border-top:2px solid rgba(217,119,6,0.2)">
                                <td colspan="2" style="color:#d97706">Total</td>
                                <td class="text-center" style="color:#d97706"><?= $totalKat ?></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
    </div>

</div><!-- /row -->

<?php include __DIR__ . '/../includes/footer.php'; ?>
