<?php
// includes/dashboard_pimpinan.php
// Tampilan Dashboard khusus Pimpinan (Read-only Monitoring dengan Grafik & Diagram)

ensureAgendaKegiatanTable($pdo);

// Statistik periode terpilih
$stmtPBerita = $pdo->prepare("SELECT COUNT(*) FROM rekap_pemberitaan WHERE MONTH(waktu_unggah) BETWEEN ? AND ? AND YEAR(waktu_unggah)=?");
$stmtPBerita->execute([$filterMonthStart, $filterMonthEnd, $filterYear]);
$pBeritaCount = (int)$stmtPBerita->fetchColumn();

$stmtPMon = $pdo->prepare("SELECT COUNT(*) FROM media_monitoring WHERE MONTH(waktu_unggah) BETWEEN ? AND ? AND YEAR(waktu_unggah)=?");
$stmtPMon->execute([$filterMonthStart, $filterMonthEnd, $filterYear]);
$pMonCount = (int)$stmtPMon->fetchColumn();

$stmtPKehumasan = $pdo->prepare(
    "SELECT COUNT(*)
     FROM produk_kehumasan
     WHERE MONTH(waktu) BETWEEN ? AND ?
       AND YEAR(waktu) = ?
       AND (
           NULLIF(TRIM(link_ig), '') IS NOT NULL
           OR NULLIF(TRIM(link_fb), '') IS NOT NULL
           OR NULLIF(TRIM(link_tiktok), '') IS NOT NULL
           OR NULLIF(TRIM(link_youtube), '') IS NOT NULL
       )"
);
$stmtPKehumasan->execute([$filterMonthStart, $filterMonthEnd, $filterYear]);
$stmtPUcapan = $pdo->prepare(
    "SELECT COUNT(*)
     FROM ucapan
     WHERE MONTH(waktu_unggah) BETWEEN ? AND ?
       AND YEAR(waktu_unggah) = ?
       AND (
           NULLIF(TRIM(link_ig), '') IS NOT NULL
           OR NULLIF(TRIM(link_fb), '') IS NOT NULL
           OR NULLIF(TRIM(link_tiktok), '') IS NOT NULL
       )"
);
$stmtPUcapan->execute([$filterMonthStart, $filterMonthEnd, $filterYear]);
$pNonBeritaCount = (int)$stmtPKehumasan->fetchColumn() + (int)$stmtPUcapan->fetchColumn();

// Kegiatan terverifikasi Admin per bulan di tahun filter
$kegiatanPerBulan = array_fill(1, 12, 0);
$stmtKegBulan = $pdo->prepare("SELECT MONTH(tanggal_kegiatan) AS bln, COUNT(*) AS cnt FROM agenda_kegiatan WHERE hidden_from_laporan=0 AND status_verifikasi='disetujui' AND YEAR(tanggal_kegiatan)=? GROUP BY bln");
$stmtKegBulan->execute([$filterYear]);
foreach ($stmtKegBulan->fetchAll() as $kr) {
    $kegiatanPerBulan[(int)$kr['bln']] = (int)$kr['cnt'];
}

// Daftar kegiatan terverifikasi Admin sesuai periode
$stmtKegList = $pdo->prepare(
    "SELECT ak.*, COALESCE(u.nama, 'Pengguna dihapus') AS creator_nama, v.nama AS verifier_nama
     FROM agenda_kegiatan ak
     LEFT JOIN users u ON u.id = ak.created_by
     LEFT JOIN users v ON v.id = ak.verified_by
     WHERE ak.hidden_from_laporan = 0
       AND ak.status_verifikasi = 'disetujui'
       AND MONTH(ak.tanggal_kegiatan) BETWEEN ? AND ?
       AND YEAR(ak.tanggal_kegiatan) = ?
     ORDER BY ak.tanggal_kegiatan DESC, ak.id DESC"
);
$stmtKegList->execute([$filterMonthStart, $filterMonthEnd, $filterYear]);
$kegiatanTerverifikasi = $stmtKegList->fetchAll();

// Data chart bulanan
$chartLabels = [];
$chartBerita = [];
$chartNonBerita = [];
$chartMediaEksternal = [];
$chartKegiatan = [];
for ($m = $filterMonthStart; $m <= $filterMonthEnd; $m++) {
    $chartLabels[] = MONTHS_ID[$m];
    $chartBerita[] = $rekap[$m]['berita'];
    $chartNonBerita[] = $rekap[$m]['non_berita'];
    $chartMediaEksternal[] = $rekap[$m]['media_monitoring'];
    $chartKegiatan[] = $kegiatanPerBulan[$m];
}

$wilkerLabels = array_column($wilkerData, 'nama');
$wilkerCounts = array_column($wilkerData, 'jumlah');
$catLabels    = array_column($catData, 'nama');
$catCounts    = array_column($catData, 'jumlah');
?>

<!-- Page Header -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="page-title mb-0">Dashboard Monitoring Pimpinan</h4>
        <div class="page-subtitle">Ringkasan visual keseluruhan data publikasi, media eksternal, dan kegiatan terverifikasi</div>
    </div>
    <div class="text-muted" style="font-size:0.8rem"><i class="bi bi-calendar3 me-1"></i><?= $dashboardDateWita ?></div>
</div>

<!-- Stat Cards (Sesuai Periode Terpilih) -->
<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="card stat-card stat-card-primary p-3">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="stat-value"><?= number_format($pBeritaCount) ?></div>
                    <div class="stat-label">Berita (<?= $periodeLabel ?>)</div>
                </div>
                <div class="stat-icon"><i class="bi bi-newspaper"></i></div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card stat-card stat-card-amber p-3">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="stat-value"><?= number_format($pNonBeritaCount) ?></div>
                    <div class="stat-label">Non-Berita</div>
                </div>
                <div class="stat-icon"><i class="bi bi-camera"></i></div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card stat-card stat-card-success p-3">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="stat-value"><?= number_format($pMonCount) ?></div>
                    <div class="stat-label">Media Eksternal</div>
                </div>
                <div class="stat-icon"><i class="bi bi-broadcast-pin"></i></div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card stat-card stat-card-indigo p-3">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="stat-value"><?= number_format(count($kegiatanTerverifikasi)) ?></div>
                    <div class="stat-label">Kegiatan Terverifikasi</div>
                </div>
                <div class="stat-icon"><i class="bi bi-patch-check"></i></div>
            </div>
        </div>
    </div>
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
            <label class="form-label mb-1">Bulan</label>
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

<!-- Grafik Utama -->
<div class="row g-4 mb-4">
    <div class="col-12 col-lg-8">
        <div class="card card-accent-indigo h-100">
            <div class="card-header d-flex align-items-center justify-content-between">
                <div><i class="bi bi-bar-chart-line icon-indigo me-2"></i><span>Grafik Publikasi &amp; Kegiatan Terverifikasi (<?= $filterYear ?>)</span></div>
                <small class="text-muted"><?= $periodeLabel ?></small>
            </div>
            <div class="card-body">
                <div style="height:310px;"><canvas id="chartBulananPimpinan"></canvas></div>
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-4">
        <div class="card card-accent-green h-100">
            <div class="card-header d-flex align-items-center justify-content-between">
                <div><i class="bi bi-pie-chart icon-green me-2"></i><span>Berita per Wilayah Kerja</span></div>
                <small class="text-muted"><?= $periodeLabel ?></small>
            </div>
            <div class="card-body d-flex align-items-center justify-content-center">
                <div style="height:290px;width:100%;"><canvas id="chartWilkerPimpinan"></canvas></div>
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-5">
        <div class="card card-accent-amber h-100">
            <div class="card-header d-flex align-items-center justify-content-between">
                <div><i class="bi bi-tags icon-amber me-2"></i><span>Berita per Kategori</span></div>
                <small class="text-muted"><?= $periodeLabel ?></small>
            </div>
            <div class="card-body">
                <div style="height:280px;"><canvas id="chartKategoriPimpinan"></canvas></div>
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-7">
        <div class="card card-accent-sky h-100">
            <div class="card-header d-flex align-items-center justify-content-between">
                <div><i class="bi bi-patch-check icon-sky me-2"></i><span>Kegiatan Terverifikasi Admin (<?= $periodeLabel ?>)</span></div>
                <a href="<?= BASE_URL ?>/pages/laporan_kegiatan.php" class="btn btn-sm btn-outline-primary">Lihat Semua</a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive" style="max-height:300px;overflow:auto;">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Tanggal</th>
                                <th>Nama Kegiatan</th>
                                <th>Lokasi</th>
                                <th>Peserta</th>
                                <th>Verifikator</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if (empty($kegiatanTerverifikasi)): ?>
                            <tr><td colspan="5" class="text-center text-muted py-4">Belum ada kegiatan terverifikasi untuk periode ini.</td></tr>
                        <?php else: ?>
                            <?php foreach ($kegiatanTerverifikasi as $keg): ?>
                            <tr>
                                <td class="text-nowrap">
                                    <?= formatDate($keg['tanggal_kegiatan']) ?>
                                    <?php if (!empty($keg['tanggal_selesai']) && $keg['tanggal_selesai'] !== $keg['tanggal_kegiatan']): ?>
                                        <small class="text-muted d-block">s/d <?= formatDate($keg['tanggal_selesai']) ?></small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="fw-semibold"><?= htmlspecialchars($keg['nama_kegiatan']) ?></div>
                                    <?php if ($keg['jenis_kegiatan']): ?>
                                    <span class="badge bg-info text-dark"><?= htmlspecialchars($keg['jenis_kegiatan']) ?></span>
                                    <?php endif; ?>
                                </td>
                                <td><?= htmlspecialchars($keg['lokasi']) ?></td>
                                <td><?= $keg['peserta'] ? htmlspecialchars($keg['peserta']) : '-' ?></td>
                                <td>
                                    <span class="badge bg-success"><i class="bi bi-check-circle me-1"></i>Terverifikasi</span>
                                    <?php if ($keg['verifier_nama']): ?>
                                    <small class="text-muted d-block"><?= htmlspecialchars($keg['verifier_nama']) ?></small>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
(function(){
    const palette = ['#2563eb', '#7c3aed', '#059669', '#d97706', '#0284c7', '#dc2626', '#4f46e5', '#0d9488'];

    const ctxBulanan = document.getElementById('chartBulananPimpinan');
    if (ctxBulanan) {
        new Chart(ctxBulanan, {
            type: 'bar',
            data: {
                labels: <?= json_encode($chartLabels) ?>,
                datasets: [
                    { label: 'Berita', data: <?= json_encode($chartBerita) ?>, backgroundColor: '#2563eb', borderRadius: 4 },
                    { label: 'Non-Berita', data: <?= json_encode($chartNonBerita) ?>, backgroundColor: '#7c3aed', borderRadius: 4 },
                    { label: 'Media Eksternal', data: <?= json_encode($chartMediaEksternal) ?>, backgroundColor: '#059669', borderRadius: 4 },
                    { label: 'Kegiatan Terverifikasi', data: <?= json_encode($chartKegiatan) ?>, backgroundColor: '#d97706', borderRadius: 4 }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { position: 'top' } },
                scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
            }
        });
    }

    const ctxWilker = document.getElementById('chartWilkerPimpinan');
    if (ctxWilker) {
        new Chart(ctxWilker, {
            type: 'doughnut',
            data: {
                labels: <?= json_encode($wilkerLabels) ?>,
                datasets: [{ data: <?= json_encode($wilkerCounts) ?>, backgroundColor: palette, borderWidth: 1 }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { position: 'bottom', labels: { boxWidth: 12, font: { size: 11 } } } }
            }
        });
    }

    const ctxKat = document.getElementById('chartKategoriPimpinan');
    if (ctxKat) {
        new Chart(ctxKat, {
            type: 'bar',
            data: {
                labels: <?= json_encode($catLabels) ?>,
                datasets: [{ label: 'Jumlah Berita', data: <?= json_encode($catCounts) ?>, backgroundColor: palette, borderRadius: 4 }]
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: { x: { beginAtZero: true, ticks: { precision: 0 } } }
            }
        });
    }
})();
</script>
