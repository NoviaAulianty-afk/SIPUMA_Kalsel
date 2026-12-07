<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/report_link.php';
require_once __DIR__ . '/../includes/periode_helper.php';
require_once __DIR__ . '/../includes/report_detail_modal.php';
requireLogin();
$pageTitle = 'Monitoring dan Analisis Media';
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
    $filterMonth      = (int)($_GET['month'] ?? date('n'));
    $filterMonthStart = $filterMonth;
    $filterMonthEnd   = $filterMonth;
}
$years = range(date('Y'), 2020);

$jenisMed = ['internasional'=>'Internasional','nasional'=>'Nasional','lokal'=>'Lokal','radio'=>'Radio'];
$jenisPub = ['online'=>'Online','cetak'=>'Cetak','radio'=>'Radio','televisi'=>'TV','youtube'=>'YouTube'];

// A: Rekap Media Monitoring
$stmtA = $pdo->prepare(
    "SELECT mm.*, COALESCE(u.nama, 'Pengguna dihapus') as creator_nama FROM media_monitoring mm LEFT JOIN users u ON u.id=mm.created_by
     WHERE MONTH(mm.waktu_unggah) BETWEEN ? AND ? AND YEAR(mm.waktu_unggah)=? ORDER BY mm.waktu_unggah ASC, mm.id ASC"
);
$stmtA->execute([$filterMonthStart, $filterMonthEnd, $filterYear]);
$dataA = $stmtA->fetchAll();

// B: Analisis Isu Eksternal
$stmtB = $pdo->prepare(
    "SELECT ai.*, COALESCE(u.nama, 'Pengguna dihapus') as creator_nama FROM analisis_isu ai LEFT JOIN users u ON u.id=ai.created_by
     WHERE MONTH(ai.waktu_unggah) BETWEEN ? AND ? AND YEAR(ai.waktu_unggah)=? ORDER BY ai.waktu_unggah ASC, ai.id ASC"
);
$stmtB->execute([$filterMonthStart, $filterMonthEnd, $filterYear]);
$dataB = $stmtB->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4 report-page-header">
    <div>
        <h4 class="page-title mb-0">Monitoring dan Analisis Media</h4>
        <div class="page-subtitle">Rekap media monitoring dan analisis isu eksternal</div>
    </div>
    <div class="d-flex gap-2 flex-wrap report-toolbar-actions">
        <a href="<?= BASE_URL ?>/export/excel_monitoring.php?month=<?= $filterMonthStart ?>&month_end=<?= $filterMonthEnd ?>&year=<?= $filterYear ?>&amp;report=monitoring" class="btn btn-sm btn-success btn-download-excel">
            <i class="bi bi-file-earmark-excel me-1"></i> Unduh Excel
        </a>
        <a href="<?= BASE_URL ?>/export/excel_tahunan.php?year=<?= $filterYear ?>" class="btn btn-sm btn-outline-success btn-download-excel">
            <i class="bi bi-calendar-range me-1"></i> Excel Tahunan
        </a>
        <a href="<?= BASE_URL ?>/export/print_monitoring_media.php?month=<?= $filterMonthStart ?>&month_end=<?= $filterMonthEnd ?>&year=<?= $filterYear ?>" class="btn btn-sm btn-secondary">
            <i class="bi bi-printer me-1"></i> Cetak
        </a>
    </div>
</div>

<!-- Filter -->
<div class="filter-bar mb-4">
    <form method="GET" class="row g-2 align-items-end">
        <?php if (!$periodeData['is_periode']): ?>
        <div class="col-auto">
            <label class="form-label mb-1">Bulan</label>
            <select name="month" class="form-select form-select-sm" onchange="this.form.submit()">
                <?php foreach (MONTHS_ID as $k => $v): ?>
                <option value="<?= $k ?>" <?= $k == $filterMonth ? 'selected' : '' ?>><?= $v ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-auto">
            <label class="form-label mb-1">Tahun</label>
            <select name="year" class="form-select form-select-sm" onchange="this.form.submit()">
                <?php foreach ($years as $y): ?>
                <option value="<?= $y ?>" <?= $y == $filterYear ? 'selected' : '' ?>><?= $y ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-auto align-self-end">
            <span class="filter-period"><?= MONTHS_ID[$filterMonth] ?> <?= $filterYear ?></span>
        </div>
        <?php endif; ?>
        <?= renderPeriodeWidget() ?>
    </form>
</div>

<!-- ==================== A: Rekap Media Monitoring ==================== -->
<div class="card mb-4 report-section-anchor" id="rekap-media-monitoring">
    <div class="card-header d-flex justify-content-between align-items-center">
        <div class="d-inline-flex align-items-center">
            <i class="bi bi-broadcast me-2 text-primary"></i>
            <strong>A. Rekap Media Eksternal</strong>
            <span class="badge bg-primary ms-2"><?= count($dataA) ?></span>
        </div>
        <a href="<?= BASE_URL ?>/pages/input_data.php?tab=monitoring" class="btn btn-sm btn-outline-primary"><i class="bi bi-plus-circle me-1"></i>Tambah</a>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive report-table-scroll">
            <table class="table table-hover mb-0 dataTable-auto">
                <thead>
                    <tr>
                        <th style="width:40px">No</th>
                        <th>Judul Berita</th>
                        <th>Waktu Unggah</th>
                        <th>Jenis Media</th>
                        <th>Jenis Publikasi</th>
                        <th>Media Eksternal</th>
                        <th style="width:90px">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($dataA)): ?>
                <tr><td colspan="7" class="text-center text-muted py-4">Belum ada data media monitoring untuk periode ini.</td></tr>
                <?php else: ?>
                <?php foreach ($dataA as $i => $row): $isEdited = (($_GET['edited_type'] ?? '') === 'monitoring' && (int)($_GET['edited_id'] ?? 0) === (int)$row['id']); ?>
                <tr<?= $isEdited ? ' id="edited-row-target" class="edited-row-highlight"' : '' ?>>
                    <td><?= $i+1 ?></td>
                    <td><?php
                        $judulRaw = $row['judul_berita'];
                        // Extract timecode from the end of judul: (HH:MM:SS) or (MM:SS)
                        if (preg_match('/^(.*?)\s*\((\d{1,2}:\d{2}:\d{2})\)\s*$/s', $judulRaw, $m)) {
                            $judulClean = htmlspecialchars($m[1]);
                            // Display full timecode (HH:MM:SS)
                            $tcDisplay = $m[2];
                            echo $judulClean . ' <span class="tc-table-badge" title="Waktu tayang: '.$m[2].'">(' . htmlspecialchars($tcDisplay) . ')</span>';
                        } else {
                            echo htmlspecialchars($judulRaw);
                        }
                        if ($isEdited) {
                            $isRecent = (($_GET['highlight_mode'] ?? '') === 'recent');
                            echo ' <span class="badge ' . ($isRecent ? 'bg-info text-dark' : 'bg-warning text-dark') . ' edited-badge ms-1"><i class="bi ' . ($isRecent ? 'bi-eye-fill' : 'bi-pencil-fill') . ' me-1"></i>' . ($isRecent ? 'Data terbaru' : 'Baru diedit') . '</span>';
                        }
                    ?></td>
                    <td><?= formatDate($row['waktu_unggah']) ?></td>
                    <td class="text-center"><?php
                        $jp = $row['jenis_publikasi'];
                        if ($jp === 'televisi' || $jp === 'youtube') {
                            echo '<span class="text-muted">—</span>';
                        } else {
                            $bc = $row['jenis_media']=='nasional'?'primary':($row['jenis_media']=='lokal'?'success':($row['jenis_media']=='radio'?'warning text-dark':'info text-dark'));
                            echo '<span class="badge bg-'.$bc.'">'.htmlspecialchars($jenisMed[$row['jenis_media']] ?? $row['jenis_media']).'</span>';
                        }
                    ?></td>
                    <td class="text-center"><span class="badge bg-secondary"><?= $jenisPub[$row['jenis_publikasi']] ?? $row['jenis_publikasi'] ?></span></td>
                    <td>
                        <div class="d-flex align-items-center justify-content-center gap-2 flex-wrap">
                            <?php if (!empty($row['bukti_link'])): ?>
                                <?= renderReportLinkIcon($row['bukti_link']) ?>
                            <?php endif; ?>
                            <?php if (!empty($row['bukti_gambar'])): ?>
                                <a href="<?= UPLOAD_URL . htmlspecialchars($row['bukti_gambar']) ?>" target="_blank">
                                    <img src="<?= UPLOAD_URL . htmlspecialchars($row['bukti_gambar']) ?>" class="img-preview">
                                </a>
                            <?php endif; ?>
                            <?php if (empty($row['bukti_link']) && empty($row['bukti_gambar'])): ?>-<?php endif; ?>
                        </div>
                    </td>
                    <td>
                        <?php if (canAdminModifyCreator($pdo, (int)($row['created_by'] ?? 0))): ?>
                        <?= renderReportDetailButton(
                            'Detail Media Monitoring',
                            BASE_URL . '/pages/edit_monitoring.php?id=' . $row['id'] . '&month=' . $filterMonth . '&year=' . $filterYear,
                            [
                                ['label' => 'Judul Berita', 'value' => $row['judul_berita']],
                                ['label' => 'Waktu Unggah', 'value' => formatDate($row['waktu_unggah'])],
                                ['label' => 'Jenis Media', 'value' => ucfirst($row['jenis_media'])],
                                ['label' => 'Jenis Publikasi', 'value' => ucfirst($row['jenis_publikasi'] ?? 'online')],
                                ['label' => 'Bukti Link', 'value' => $row['bukti_link'] ?? '', 'type' => 'link'],
                                ['label' => 'Bukti Gambar', 'value' => !empty($row['bukti_gambar']) ? UPLOAD_URL . $row['bukti_gambar'] : '', 'type' => 'image'],
                            ]
                        ) ?>
                        <button class="btn btn-sm btn-danger btn-action btn-delete"
                            data-url="<?= BASE_URL ?>/api/media_monitoring.php?action=delete&id=<?= $row['id'] ?>"
                            data-label="<?= htmlspecialchars($row['judul_berita'], ENT_QUOTES) ?>">
                            <i class="bi bi-trash"></i>
                        </button>
                        <?php else: ?>
                        <span class="badge bg-light text-muted border" title="Data Admin Utama hanya dapat diubah oleh Admin Utama"><i class="bi bi-lock-fill me-1"></i>Admin Utama</span>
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

<!-- ==================== B: Analisis Isu Eksternal ==================== -->
<div class="card mb-4 report-section-anchor" id="analisis-isu-eksternal">
    <div class="card-header d-flex justify-content-between align-items-center">
        <div class="d-inline-flex align-items-center">
            <i class="bi bi-search me-2 text-warning"></i>
            <strong>B. Analisis Isu Eksternal</strong>
            <span class="badge bg-warning text-dark ms-2"><?= count($dataB) ?></span>
        </div>
        <a href="<?= BASE_URL ?>/pages/input_data.php?tab=analisis" class="btn btn-sm btn-outline-primary"><i class="bi bi-plus-circle me-1"></i>Tambah</a>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive report-table-scroll">
            <table class="table table-hover mb-0 dataTable-auto">
                <thead>
                    <tr>
                        <th style="width:40px">No</th>
                        <th>Topik</th>
                        <th>Waktu Unggah</th>
                        <th>Media Eksternal</th>
                        <th>Keterangan</th>
                        <th style="width:90px">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($dataB)): ?>
                <tr><td colspan="6" class="text-center text-muted py-4">Belum ada data analisis isu untuk periode ini.</td></tr>
                <?php else: ?>
                <?php foreach ($dataB as $i => $row): $isEdited = (($_GET['edited_type'] ?? '') === 'analisis' && (int)($_GET['edited_id'] ?? 0) === (int)$row['id']); ?>
                <tr<?= $isEdited ? ' id="edited-row-target" class="edited-row-highlight"' : '' ?>>
                    <td><?= $i+1 ?></td>
                    <td><?= htmlspecialchars($row['topik']) ?><?= $isEdited ? ' <span class="badge ' . ((($_GET['highlight_mode'] ?? '') === 'recent') ? 'bg-info text-dark' : 'bg-warning text-dark') . ' edited-badge ms-1"><i class="bi ' . ((($_GET['highlight_mode'] ?? '') === 'recent') ? 'bi-eye-fill' : 'bi-pencil-fill') . ' me-1"></i>' . ((($_GET['highlight_mode'] ?? '') === 'recent') ? 'Data terbaru' : 'Baru diedit') . '</span>' : '' ?></td>
                    <td><?= formatDate($row['waktu_unggah']) ?></td>
                    <td>
                        <?php if ($row['bukti_type'] === 'link' && $row['bukti_link']): ?>
                            <?= renderReportLinkIcon($row['bukti_link']) ?>
                        <?php elseif ($row['bukti_type'] === 'gambar' && $row['bukti_gambar']): ?>
                            <a href="<?= UPLOAD_URL . htmlspecialchars($row['bukti_gambar']) ?>" target="_blank">
                                <img src="<?= UPLOAD_URL . htmlspecialchars($row['bukti_gambar']) ?>" class="img-preview">
                            </a>
                        <?php else: ?> - <?php endif; ?>
                    </td>
                    <td<?= empty($row['keterangan']) ? ' class="text-center"' : '' ?>><?= !empty($row['keterangan']) ? htmlspecialchars($row['keterangan']) : '-' ?></td>
                    <td>
                        <?php if (canAdminModifyCreator($pdo, (int)($row['created_by'] ?? 0))): ?>
                        <?= renderReportDetailButton(
                            'Detail Analisis Isu Eksternal',
                            BASE_URL . '/pages/edit_analisis.php?id=' . $row['id'] . '&month=' . $filterMonth . '&year=' . $filterYear,
                            [
                                ['label' => 'Topik', 'value' => $row['topik']],
                                ['label' => 'Waktu Unggah', 'value' => formatDate($row['waktu_unggah'])],
                                ['label' => 'Bukti Link', 'value' => ($row['bukti_type'] === 'link' ? ($row['bukti_link'] ?? '') : ''), 'type' => 'link'],
                                ['label' => 'Bukti Gambar', 'value' => ($row['bukti_type'] === 'gambar' && !empty($row['bukti_gambar'])) ? UPLOAD_URL . $row['bukti_gambar'] : '', 'type' => 'image'],
                                ['label' => 'Keterangan', 'value' => $row['keterangan'] ?? ''],
                            ]
                        ) ?>
                        <button class="btn btn-sm btn-danger btn-action btn-delete"
                            data-url="<?= BASE_URL ?>/api/analisis_isu.php?action=delete&id=<?= $row['id'] ?>"
                            data-label="<?= htmlspecialchars($row['topik'], ENT_QUOTES) ?>">
                            <i class="bi bi-trash"></i>
                        </button>
                        <?php else: ?>
                        <span class="badge bg-light text-muted border" title="Data Admin Utama hanya dapat diubah oleh Admin Utama"><i class="bi bi-lock-fill me-1"></i>Admin Utama</span>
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

<script>
$(document).ready(function(){
    $('.dataTable-auto').DataTable({ pageLength: 10 });
});
</script>

<?php renderReportDetailModal(); ?>
<?php include __DIR__ . '/../includes/footer.php'; ?>
