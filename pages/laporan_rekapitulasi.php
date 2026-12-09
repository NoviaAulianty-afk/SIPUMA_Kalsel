<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/periode_helper.php';
require_once __DIR__ . '/../includes/rekapitulasi_helper.php';
requireLogin();

$pageTitle = 'Laporan Rekapitulasi & Analisis';
$pdo = getDB();

// Filter & Periode A/B
$periodeData = getPeriodeFilter();
if ($periodeData['is_periode']) {
    $filterYear       = $periodeData['year'];
    $filterMonthStart = $periodeData['month_start'];
    $filterMonthEnd   = $periodeData['month_end'];
    $filterMonth      = $filterMonthStart;
} else {
    $filterYear       = (int)($_GET['year']  ?? date('Y'));
    $filterMonth      = (int)($_GET['month'] ?? 0);
    $filterMonthStart = $filterMonth > 0 ? $filterMonth : 1;
    $filterMonthEnd   = $filterMonth > 0 ? $filterMonth : 12;
}
$years = range(date('Y'), 2020);

$periodeLabel = ($filterMonthStart === 1 && $filterMonthEnd === 12)
    ? 'Januari - Desember ' . $filterYear
    : (($filterMonthStart === $filterMonthEnd)
        ? (MONTHS_ID[$filterMonthStart] ?? '') . ' ' . $filterYear
        : (MONTHS_ID[$filterMonthStart] ?? '') . ' - ' . (MONTHS_ID[$filterMonthEnd] ?? '') . ' ' . $filterYear);

$rekapData = getLaporanRekapitulasiData($pdo, $filterYear, $filterMonthStart, $filterMonthEnd, isPimpinan());

$printQuery = http_build_query([
    'month'     => $filterMonthStart,
    'month_end' => $filterMonthEnd,
    'year'      => $filterYear,
]);

// Data untuk Chart.js
$chartMonthLabels = array_map(fn($r) => $r['nama'], $rekapData['monthly']);
$chartMonthBerita = array_map(fn($r) => $r['berita'], $rekapData['monthly']);
$chartMonthMedsos = array_map(fn($r) => $r['ucapan'] + $r['kehumasan'], $rekapData['monthly']);
$chartMonthMonitor= array_map(fn($r) => $r['monitoring'], $rekapData['monthly']);
$chartMonthLain   = array_map(fn($r) => $r['internal'] + $r['rilis'] + $r['luar'] + $r['kegiatan'], $rekapData['monthly']);

$chartWilkerLabels = array_map(fn($r) => $r['nama'], $rekapData['matrix_rows']);
$palette = ['#0d6efd', '#198754', '#f59e0b', '#6366f1', '#ec4899', '#14b8a6'];
$chartCatDatasets = [];
foreach ($rekapData['categories'] as $idx => $cat) {
    $cid = (int)$cat['id'];
    $chartCatDatasets[] = [
        'label'           => $cat['nama'],
        'data'            => array_map(fn($r) => $r['categories'][$cid] ?? 0, $rekapData['matrix_rows']),
        'backgroundColor' => $palette[$idx % count($palette)],
        'borderRadius'    => 4,
    ];
}

include __DIR__ . '/../includes/header.php';
?>

<style>
.rekap-chart-box { position: relative; width: 100%; height: 260px; }
@media (max-width: 576px) {
    .rekap-chart-box { height: 220px; }
}
</style>

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4 report-page-header">
    <div>
        <h4 class="page-title mb-0">Laporan Rekapitulasi &amp; Analisis Publikasi</h4>
        <div class="page-subtitle">Matriks wilayah kerja &times; kategori, rekap lintas modul, serta sebaran kanal &bull; <?= htmlspecialchars($periodeLabel) ?></div>
    </div>
    <div class="d-flex gap-2 flex-wrap report-toolbar-actions">
        <a href="<?= BASE_URL ?>/export/print_laporan_rekapitulasi.php?<?= $printQuery ?>" class="btn btn-sm btn-secondary">
            <i class="bi bi-printer me-1"></i> Cetak Resmi
        </a>
    </div>
</div>

<!-- Filter -->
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
                <option value="0" <?= $filterMonth === 0 ? 'selected' : '' ?>>Semua Bulan (1 Tahun)</option>
                <?php foreach (MONTHS_ID as $k => $v): ?>
                <option value="<?= $k ?>" <?= $k == $filterMonth ? 'selected' : '' ?>><?= $v ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <?php endif; ?>
        <?= renderPeriodeWidget() ?>
    </form>
</div>

<!-- Grafik Ringkas -->
<div class="row g-4 mb-4">
    <div class="col-12 col-lg-7">
        <div class="card card-accent-indigo h-100">
            <div class="card-header d-flex align-items-center gap-2">
                <i class="bi bi-bar-chart-line icon-indigo"></i>
                <strong>Grafik Tren Output Lintas Modul</strong>
            </div>
            <div class="card-body">
                <div class="rekap-chart-box">
                    <canvas id="chartMonthlyTrend"></canvas>
                </div>
            </div>
        </div>
    </div>
    <div class="col-12 col-lg-5">
        <div class="card card-accent-sky h-100">
            <div class="card-header d-flex align-items-center gap-2">
                <i class="bi bi-diagram-3 icon-sky"></i>
                <strong>Grafik Matriks Wilker &times; Kategori</strong>
            </div>
            <div class="card-body">
                <div class="rekap-chart-box">
                    <canvas id="chartWilkerMatrix"></canvas>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Bagian A: Matriks Wilker x Kategori -->
<div class="card card-accent-sky mb-4">
    <div class="card-header d-flex justify-content-between align-items-center">
        <div><i class="bi bi-grid-3x3-gap icon-sky me-2"></i><strong>A. Matriks Wilayah Kerja &times; Kategori Berita</strong></div>
        <span class="badge bg-primary"><?= number_format($rekapData['matrix_grand_total']) ?> Berita</span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover table-bordered mb-0 align-middle">
                <thead class="table-light">
                    <tr>
                        <th style="width:45px" class="text-center">No</th>
                        <th>Wilayah Kerja</th>
                        <?php foreach ($rekapData['categories'] as $cat): ?>
                        <th class="text-center"><?= htmlspecialchars($cat['nama']) ?></th>
                        <?php endforeach; ?>
                        <th class="text-center">Total</th>
                        <th class="text-center">Persentase</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($rekapData['matrix_rows'])): ?>
                    <tr><td colspan="<?= 4 + count($rekapData['categories']) ?>" class="text-center text-muted py-4">Belum ada data wilayah kerja aktif.</td></tr>
                    <?php else: ?>
                    <?php foreach ($rekapData['matrix_rows'] as $idx => $wRow): ?>
                    <tr>
                        <td class="text-center"><?= $idx + 1 ?></td>
                        <td class="fw-semibold"><?= htmlspecialchars($wRow['nama']) ?></td>
                        <?php foreach ($rekapData['categories'] as $cat): $cid = (int)$cat['id']; ?>
                        <td class="text-center"><?= $wRow['categories'][$cid] ? number_format($wRow['categories'][$cid]) : '<span class="text-muted">-</span>' ?></td>
                        <?php endforeach; ?>
                        <td class="text-center fw-bold"><?= number_format($wRow['total']) ?></td>
                        <td class="text-center"><?= number_format($wRow['pct'], 1) ?>%</td>
                    </tr>
                    <?php endforeach; ?>
                    <tr class="table-light fw-bold">
                        <td colspan="2" class="text-end">Total Keseluruhan</td>
                        <?php foreach ($rekapData['categories'] as $cat): $cid = (int)$cat['id']; ?>
                        <td class="text-center"><?= number_format($rekapData['matrix_col_totals'][$cid] ?? 0) ?></td>
                        <?php endforeach; ?>
                        <td class="text-center"><?= number_format($rekapData['matrix_grand_total']) ?></td>
                        <td class="text-center"><?= $rekapData['matrix_grand_total'] > 0 ? '100.0%' : '0.0%' ?></td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Bagian B: Rekapitulasi Bulanan Lintas Semua Modul -->
<div class="card card-accent-indigo mb-4">
    <div class="card-header d-flex justify-content-between align-items-center">
        <div><i class="bi bi-calendar3-range icon-indigo me-2"></i><strong>B. Rekapitulasi Bulanan Lintas Semua Modul</strong></div>
        <span class="badge bg-indigo text-white"><?= number_format($rekapData['monthly_totals']['total']) ?> Total Output</span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover table-bordered mb-0 align-middle">
                <thead class="table-light">
                    <tr>
                        <th style="width:45px" class="text-center">No</th>
                        <th>Bulan</th>
                        <th class="text-center">Berita</th>
                        <th class="text-center">Ucapan</th>
                        <th class="text-center">Produk Kehumasan</th>
                        <th class="text-center">Kom. Internal</th>
                        <th class="text-center">Rilis</th>
                        <th class="text-center">Media Eksternal</th>
                        <th class="text-center">Luar Ruangan</th>
                        <th class="text-center">Kegiatan</th>
                        <th class="text-center">Total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rekapData['monthly'] as $i => $mRow): ?>
                    <tr>
                        <td class="text-center"><?= $i + 1 ?></td>
                        <td class="fw-semibold"><?= htmlspecialchars($mRow['nama']) ?></td>
                        <td class="text-center"><?= $mRow['berita'] ?: '<span class="text-muted">-</span>' ?></td>
                        <td class="text-center"><?= $mRow['ucapan'] ?: '<span class="text-muted">-</span>' ?></td>
                        <td class="text-center"><?= $mRow['kehumasan'] ?: '<span class="text-muted">-</span>' ?></td>
                        <td class="text-center"><?= $mRow['internal'] ?: '<span class="text-muted">-</span>' ?></td>
                        <td class="text-center"><?= $mRow['rilis'] ?: '<span class="text-muted">-</span>' ?></td>
                        <td class="text-center"><?= $mRow['monitoring'] ?: '<span class="text-muted">-</span>' ?></td>
                        <td class="text-center"><?= $mRow['luar'] ?: '<span class="text-muted">-</span>' ?></td>
                        <td class="text-center"><?= $mRow['kegiatan'] ?: '<span class="text-muted">-</span>' ?></td>
                        <td class="text-center fw-bold"><?= number_format($mRow['total']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                    <tr class="table-light fw-bold">
                        <td colspan="2" class="text-end">Total Keseluruhan</td>
                        <td class="text-center"><?= number_format($rekapData['monthly_totals']['berita']) ?></td>
                        <td class="text-center"><?= number_format($rekapData['monthly_totals']['ucapan']) ?></td>
                        <td class="text-center"><?= number_format($rekapData['monthly_totals']['kehumasan']) ?></td>
                        <td class="text-center"><?= number_format($rekapData['monthly_totals']['internal']) ?></td>
                        <td class="text-center"><?= number_format($rekapData['monthly_totals']['rilis']) ?></td>
                        <td class="text-center"><?= number_format($rekapData['monthly_totals']['monitoring']) ?></td>
                        <td class="text-center"><?= number_format($rekapData['monthly_totals']['luar']) ?></td>
                        <td class="text-center"><?= number_format($rekapData['monthly_totals']['kegiatan']) ?></td>
                        <td class="text-center"><?= number_format($rekapData['monthly_totals']['total']) ?></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Bagian C: Sebaran Kanal Publikasi & Jenis Media Eksternal -->
<div class="row g-4 mb-4">
    <div class="col-12 col-lg-6">
        <div class="card card-accent-amber h-100">
            <div class="card-header">
                <i class="bi bi-share icon-amber me-2"></i><strong>C.1. Sebaran Kanal Publikasi Internal</strong>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                <table class="table table-hover table-bordered mb-0 align-middle">
                    <thead class="table-light">
                        <tr>
                            <th style="width:45px" class="text-center">No</th>
                            <th>Platform / Kanal</th>
                            <th class="text-center">Jumlah Tayangan Link</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $noP = 1; $totalPlat = 0; foreach ($rekapData['platforms'] as $platName => $platVal): $totalPlat += $platVal; ?>
                        <tr>
                            <td class="text-center"><?= $noP++ ?></td>
                            <td class="fw-semibold"><?= htmlspecialchars($platName) ?></td>
                            <td class="text-center"><?= number_format($platVal) ?></td>
                        </tr>
                        <?php endforeach; ?>
                        <tr class="table-light fw-bold">
                            <td colspan="2" class="text-end">Total Tautan Publikasi</td>
                            <td class="text-center"><?= number_format($totalPlat) ?></td>
                        </tr>
                    </tbody>
                </table>
                </div>
            </div>
        </div>
    </div>
    <div class="col-12 col-lg-6">
        <div class="card card-accent-success h-100">
            <div class="card-header">
                <i class="bi bi-broadcast-pin icon-success me-2"></i><strong>C.2. Komposisi Media Eksternal (Monitoring)</strong>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                <table class="table table-hover table-bordered mb-0 align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>Klasifikasi Jenis Media</th>
                            <th class="text-center">Jumlah</th>
                            <th>Jenis Publikasi</th>
                            <th class="text-center">Jumlah</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $jmKeys = ['nasional' => 'Nasional', 'lokal' => 'Lokal', 'internasional' => 'Internasional', 'radio' => 'Radio'];
                        $jpKeys = ['online' => 'Online', 'cetak' => 'Cetak', 'radio' => 'Radio', 'televisi' => 'Televisi', 'youtube' => 'YouTube'];
                        $jmList = array_keys($rekapData['jenis_media']);
                        $jpList = array_keys($rekapData['jenis_publikasi']);
                        $maxRows = max(count($jmList), count($jpList));
                        for ($r = 0; $r < $maxRows; $r++):
                            $jmK = $jmList[$r] ?? null;
                            $jpK = $jpList[$r] ?? null;
                        ?>
                        <tr>
                            <td><?= $jmK ? htmlspecialchars($jmKeys[$jmK] ?? ucfirst($jmK)) : '-' ?></td>
                            <td class="text-center"><?= $jmK ? number_format($rekapData['jenis_media'][$jmK] ?? 0) : '-' ?></td>
                            <td><?= $jpK ? htmlspecialchars($jpKeys[$jpK] ?? ucfirst($jpK)) : '-' ?></td>
                            <td class="text-center"><?= $jpK ? number_format($rekapData['jenis_publikasi'][$jpK] ?? 0) : '-' ?></td>
                        </tr>
                        <?php endfor; ?>
                    </tbody>
                </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const ctxTrend = document.getElementById('chartMonthlyTrend');
    if (ctxTrend && typeof Chart !== 'undefined') {
        new Chart(ctxTrend, {
            type: 'bar',
            data: {
                labels: <?= json_encode($chartMonthLabels) ?>,
                datasets: [
                    { label: 'Berita', data: <?= json_encode($chartMonthBerita) ?>, backgroundColor: '#0d6efd', borderRadius: 4 },
                    { label: 'Ucapan & Kehumasan', data: <?= json_encode($chartMonthMedsos) ?>, backgroundColor: '#f59e0b', borderRadius: 4 },
                    { label: 'Media Eksternal', data: <?= json_encode($chartMonthMonitor) ?>, backgroundColor: '#198754', borderRadius: 4 },
                    { label: 'Internal, Rilis, Luar & Kegiatan', data: <?= json_encode($chartMonthLain) ?>, backgroundColor: '#6366f1', borderRadius: 4 }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { position: 'bottom', labels: { boxWidth: 12, font: { size: 11 } } } },
                scales: {
                    x: { stacked: true, grid: { display: false } },
                    y: { stacked: true, beginAtZero: true, ticks: { precision: 0 } }
                }
            }
        });
    }

    const ctxMatrix = document.getElementById('chartWilkerMatrix');
    if (ctxMatrix && typeof Chart !== 'undefined') {
        new Chart(ctxMatrix, {
            type: 'bar',
            data: {
                labels: <?= json_encode($chartWilkerLabels) ?>,
                datasets: <?= json_encode($chartCatDatasets) ?>
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { position: 'bottom', labels: { boxWidth: 12, font: { size: 11 } } } },
                scales: {
                    x: { stacked: true, grid: { display: false } },
                    y: { stacked: true, beginAtZero: true, ticks: { precision: 0 } }
                }
            }
        });
    }
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
