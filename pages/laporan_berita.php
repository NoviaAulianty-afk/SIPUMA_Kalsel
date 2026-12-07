<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/report_link.php';
require_once __DIR__ . '/../includes/periode_helper.php';
require_once __DIR__ . '/../includes/report_detail_modal.php';
requireLogin();
$pageTitle = 'Laporan Publikasi Berita';
$pdo = getDB();
ensureProdukKehumasanYouTubeColumn($pdo);
ensureKomunikasiInternalTanggalColumn($pdo);
ensureInsightAkunMediaSosialTable($pdo);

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

// Load reference data for modals
$wilkerList    = $pdo->query("SELECT * FROM wilker WHERE is_active=1 ORDER BY id")->fetchAll();
$categoryList  = $pdo->query("SELECT * FROM categories WHERE is_active=1 ORDER BY id")->fetchAll();

// A: Rekap Pemberitaan
$stmtA = $pdo->prepare(
    "SELECT rp.*, w.nama as wilker_nama, c.nama as category_nama, COALESCE(u.nama, 'Pengguna dihapus') as creator_nama
     FROM rekap_pemberitaan rp
     JOIN wilker w ON w.id = rp.wilker_id
     JOIN categories c ON c.id = rp.category_id
     LEFT JOIN users u ON u.id = rp.created_by
     WHERE MONTH(rp.waktu_unggah) BETWEEN ? AND ? AND YEAR(rp.waktu_unggah)=?
     ORDER BY rp.waktu_unggah ASC, rp.id ASC"
);
$stmtA->execute([$filterMonthStart, $filterMonthEnd, $filterYear]);
$dataA = $stmtA->fetchAll();

// B: Ucapan Selamat dan Hari Besar
$stmtB = $pdo->prepare(
    "SELECT u.*, COALESCE(us.nama, 'Pengguna dihapus') as creator_nama FROM ucapan u LEFT JOIN users us ON us.id=u.created_by
     WHERE MONTH(u.waktu_unggah) BETWEEN ? AND ? AND YEAR(u.waktu_unggah)=?
     ORDER BY u.waktu_unggah ASC, u.id ASC"
);
$stmtB->execute([$filterMonthStart, $filterMonthEnd, $filterYear]);
$dataB = $stmtB->fetchAll();

// C: Produk Kehumasan
$stmtC = $pdo->prepare(
    "SELECT pk.*, COALESCE(us.nama, 'Pengguna dihapus') as creator_nama FROM produk_kehumasan pk LEFT JOIN users us ON us.id=pk.created_by
     WHERE MONTH(pk.waktu) BETWEEN ? AND ? AND YEAR(pk.waktu)=?
     ORDER BY pk.waktu ASC, pk.id ASC"
);
$stmtC->execute([$filterMonthStart, $filterMonthEnd, $filterYear]);
$dataC = $stmtC->fetchAll();

// D: Produk Komunikasi Internal
$stmtD = $pdo->prepare(
    "SELECT ki.*, COALESCE(us.nama, 'Pengguna dihapus') as creator_nama FROM komunikasi_internal ki LEFT JOIN users us ON us.id=ki.created_by
     WHERE MONTH(ki.tanggal_kegiatan) BETWEEN ? AND ? AND YEAR(ki.tanggal_kegiatan)=?
     ORDER BY ki.tanggal_kegiatan ASC, ki.id ASC"
);
$stmtD->execute([$filterMonthStart, $filterMonthEnd, $filterYear]);
$dataD = $stmtD->fetchAll();

$stmtE = $pdo->prepare(
    "SELECT * FROM insight_akun_media_sosial
     WHERE MONTH(tanggal_kegiatan) BETWEEN ? AND ? AND YEAR(tanggal_kegiatan)=?
     ORDER BY tanggal_kegiatan ASC, id ASC"
);
$stmtE->execute([$filterMonthStart, $filterMonthEnd, $filterYear]);
$dataE = $stmtE->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4 report-page-header">
    <div>
        <h4 class="page-title mb-0">Laporan Publikasi Berita</h4>
        <div class="page-subtitle">Rekap seluruh data publikasi berita BKHIT Kalsel</div>
    </div>
    <div class="d-flex gap-2 flex-wrap report-toolbar-actions">
        <a href="<?= BASE_URL ?>/export/excel_monitoring.php?month=<?= $filterMonthStart ?>&month_end=<?= $filterMonthEnd ?>&year=<?= $filterYear ?>&amp;report=berita" class="btn btn-sm btn-success btn-download-excel">
            <i class="bi bi-file-earmark-excel me-1"></i> Unduh Excel
        </a>
        <a href="<?= BASE_URL ?>/export/excel_tahunan.php?year=<?= $filterYear ?>" class="btn btn-sm btn-outline-success btn-download-excel">
            <i class="bi bi-calendar-range me-1"></i> Excel Tahunan
        </a>
        <a href="<?= BASE_URL ?>/export/print_laporan_berita.php?month=<?= $filterMonthStart ?>&month_end=<?= $filterMonthEnd ?>&year=<?= $filterYear ?>" class="btn btn-sm btn-secondary">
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

<!-- ==================== A: Rekap Pemberitaan ==================== -->
<div class="card mb-4 report-section-anchor" id="rekap-pemberitaan">
    <div class="card-header d-flex justify-content-between align-items-center">
        <div class="section-divider mb-0 pb-0 border-0 d-inline-flex align-items-center">
            <i class="bi bi-newspaper me-2 text-primary"></i>
            <strong>A. Rekap Pemberitaan</strong>
            <span class="badge bg-primary ms-2"><?= count($dataA) ?></span>
        </div>
        <a href="<?= BASE_URL ?>/pages/input_data.php?tab=berita" class="btn btn-sm btn-outline-primary">
            <i class="bi bi-plus-circle me-1"></i>Tambah
        </a>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive report-table-scroll report-table-wide">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th style="width:40px">No</th>
                        <th>Judul Berita</th>
                        <th>Waktu Unggah</th>
                        <th>IG</th>
                        <th>FB</th>
                        <th>Website</th>
                        <th>Wilker</th>
                        <th>Kategori</th>
                        <th style="width:90px">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($dataA)): ?>
                <tr><td colspan="9" class="text-center text-muted py-4">Belum ada data berita untuk periode ini.</td></tr>
                <?php else: ?>
                <?php foreach ($dataA as $i => $row): $isEdited = (($_GET['edited_type'] ?? '') === 'berita' && (int)($_GET['edited_id'] ?? 0) === (int)$row['id']); ?>
                <tr<?= $isEdited ? ' id="edited-row-target" class="edited-row-highlight"' : '' ?>>
                    <td><?= $i+1 ?></td>
                    <td><?= htmlspecialchars($row['judul_berita']) ?><?= $isEdited ? ' <span class="badge ' . ((($_GET['highlight_mode'] ?? '') === 'recent') ? 'bg-info text-dark' : 'bg-warning text-dark') . ' edited-badge ms-1"><i class="bi ' . ((($_GET['highlight_mode'] ?? '') === 'recent') ? 'bi-eye-fill' : 'bi-pencil-fill') . ' me-1"></i>' . ((($_GET['highlight_mode'] ?? '') === 'recent') ? 'Data terbaru' : 'Baru diedit') . '</span>' : '' ?></td>
                    <td><?= formatDate($row['waktu_unggah']) ?></td>
                    <td><?= $row['link_ig'] ? '<a href="'.htmlspecialchars($row['link_ig']).'" target="_blank" class="btn btn-sm btn-outline-danger py-0 px-1"><i class="bi bi-instagram"></i></a>' : '-' ?></td>
                    <td><?= $row['link_fb'] ? '<a href="'.htmlspecialchars($row['link_fb']).'" target="_blank" class="btn btn-sm btn-outline-primary py-0 px-1"><i class="bi bi-facebook"></i></a>' : '-' ?></td>
                    <td><?= $row['link_website'] ? '<a href="'.htmlspecialchars($row['link_website']).'" target="_blank" class="btn btn-sm btn-outline-secondary py-0 px-1"><i class="bi bi-globe"></i></a>' : '-' ?></td>
                    <td><span class="badge bg-secondary"><?= htmlspecialchars($row['wilker_nama']) ?></span></td>
                    <td><span class="badge bg-info text-dark"><?= htmlspecialchars($row['category_nama']) ?></span></td>
                    <td>
                        <?php if (canAdminModifyCreator($pdo, (int)($row['created_by'] ?? 0))): ?>
                        <?= renderReportDetailButton(
                            'Detail Rekap Pemberitaan',
                            BASE_URL . '/pages/edit_berita.php?id=' . $row['id'] . '&month=' . $filterMonth . '&year=' . $filterYear,
                            [
                                ['label' => 'Judul Berita', 'value' => $row['judul_berita']],
                                ['label' => 'Waktu Unggah', 'value' => formatDate($row['waktu_unggah'])],
                                ['label' => 'Wilayah Kerja', 'value' => $row['wilker_nama']],
                                ['label' => 'Kategori', 'value' => $row['category_nama']],
                                ['label' => 'Link Instagram', 'value' => $row['link_ig'] ?? '', 'type' => 'link'],
                                ['label' => 'Link Facebook', 'value' => $row['link_fb'] ?? '', 'type' => 'link'],
                                ['label' => 'Link Website', 'value' => $row['link_website'] ?? '', 'type' => 'link'],
                                ['label' => 'Bukti Gambar', 'value' => !empty($row['bukti_gambar']) ? UPLOAD_URL . $row['bukti_gambar'] : '', 'type' => 'image'],
                            ]
                        ) ?>
                        <button class="btn btn-sm btn-danger btn-action btn-delete"
                            data-url="<?= BASE_URL ?>/api/rekap_pemberitaan.php?action=delete&id=<?= $row['id'] ?>"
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

<!-- ==================== B: Ucapan Selamat ==================== -->
<div class="card mb-4 report-section-anchor" id="ucapan-selamat">
    <div class="card-header d-flex justify-content-between align-items-center">
        <div class="d-inline-flex align-items-center">
            <i class="bi bi-emoji-smile me-2 text-warning"></i>
            <strong>B. Ucapan Selamat dan Hari Besar</strong>
            <span class="badge bg-warning text-dark ms-2"><?= count($dataB) ?></span>
        </div>
        <a href="<?= BASE_URL ?>/pages/input_data.php?tab=ucapan" class="btn btn-sm btn-outline-primary"><i class="bi bi-plus-circle me-1"></i>Tambah</a>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive report-table-scroll report-table-wide">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th rowspan="2" style="width:40px">No</th>
                        <th rowspan="2">Judul Konten</th>
                        <th rowspan="2">Waktu Unggah</th>
                        <th colspan="3" class="text-center bg-light">Media Sosial UPT</th>
                        <th rowspan="2" style="width:90px">Aksi</th>
                    </tr>
                    <tr>
                        <th class="text-center">IG</th>
                        <th class="text-center">FB</th>
                        <th class="text-center">TikTok</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($dataB)): ?>
                <tr><td colspan="7" class="text-center text-muted py-4">Belum ada data ucapan untuk periode ini.</td></tr>
                <?php else: ?>
                <?php foreach ($dataB as $i => $row): $isEdited = (($_GET['edited_type'] ?? '') === 'ucapan' && (int)($_GET['edited_id'] ?? 0) === (int)$row['id']); ?>
                <tr<?= $isEdited ? ' id="edited-row-target" class="edited-row-highlight"' : '' ?>>
                    <td><?= $i+1 ?></td>
                    <td><?= htmlspecialchars($row['judul_konten']) ?><?= $isEdited ? ' <span class="badge ' . ((($_GET['highlight_mode'] ?? '') === 'recent') ? 'bg-info text-dark' : 'bg-warning text-dark') . ' edited-badge ms-1"><i class="bi ' . ((($_GET['highlight_mode'] ?? '') === 'recent') ? 'bi-eye-fill' : 'bi-pencil-fill') . ' me-1"></i>' . ((($_GET['highlight_mode'] ?? '') === 'recent') ? 'Data terbaru' : 'Baru diedit') . '</span>' : '' ?></td>
                    <td><?= formatDate($row['waktu_unggah']) ?></td>
                    <td class="text-center"><?= $row['link_ig'] ? '<a href="'.htmlspecialchars($row['link_ig']).'" target="_blank"><i class="bi bi-instagram text-danger"></i></a>' : '-' ?></td>
                    <td class="text-center"><?= $row['link_fb'] ? '<a href="'.htmlspecialchars($row['link_fb']).'" target="_blank"><i class="bi bi-facebook text-primary"></i></a>' : '-' ?></td>
                    <td class="text-center"><?= $row['link_tiktok'] ? '<a href="'.htmlspecialchars($row['link_tiktok']).'" target="_blank"><i class="bi bi-tiktok"></i></a>' : '-' ?></td>
                    <td>
                        <?php if (canAdminModifyCreator($pdo, (int)($row['created_by'] ?? 0))): ?>
                        <?= renderReportDetailButton(
                            'Detail Ucapan Selamat & Hari Besar',
                            BASE_URL . '/pages/edit_ucapan.php?id=' . $row['id'] . '&month=' . $filterMonth . '&year=' . $filterYear,
                            [
                                ['label' => 'Judul Konten', 'value' => $row['judul_konten']],
                                ['label' => 'Waktu Unggah', 'value' => formatDate($row['waktu_unggah'])],
                                ['label' => 'Link Instagram', 'value' => $row['link_ig'] ?? '', 'type' => 'link'],
                                ['label' => 'Link Facebook', 'value' => $row['link_fb'] ?? '', 'type' => 'link'],
                                ['label' => 'Link TikTok', 'value' => $row['link_tiktok'] ?? '', 'type' => 'link'],
                                ['label' => 'Bukti Gambar', 'value' => !empty($row['bukti_gambar']) ? UPLOAD_URL . $row['bukti_gambar'] : '', 'type' => 'image'],
                            ]
                        ) ?>
                        <button class="btn btn-sm btn-danger btn-action btn-delete"
                            data-url="<?= BASE_URL ?>/api/ucapan.php?action=delete&id=<?= $row['id'] ?>"
                            data-label="<?= htmlspecialchars($row['judul_konten'], ENT_QUOTES) ?>">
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

<!-- ==================== C: Produk Kehumasan ==================== -->
<div class="card mb-4 report-section-anchor" id="produk-kehumasan">
    <div class="card-header d-flex justify-content-between align-items-center">
        <div class="d-inline-flex align-items-center">
            <i class="bi bi-camera me-2 text-success"></i>
            <strong>C. Produk Kehumasan</strong>
            <span class="badge bg-success ms-2"><?= count($dataC) ?></span>
        </div>
        <a href="<?= BASE_URL ?>/pages/input_data.php?tab=kehumasan" class="btn btn-sm btn-outline-primary"><i class="bi bi-plus-circle me-1"></i>Tambah</a>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive report-table-scroll report-table-wide">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th rowspan="2" style="width:40px">No</th>
                        <th rowspan="2">Judul Kegiatan</th>
                        <th rowspan="2">Waktu</th>
                        <th rowspan="2">Hasil Kegiatan</th>
                        <th colspan="4" class="text-center bg-light">Media Sosial UPT</th>
                        <th rowspan="2" style="width:90px">Aksi</th>
                    </tr>
                    <tr>
                        <th class="text-center">IG</th>
                        <th class="text-center">FB</th>
                        <th class="text-center">TikTok</th>
                        <th class="text-center">YouTube</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($dataC)): ?>
                <tr><td colspan="9" class="text-center text-muted py-4">Belum ada data produk kehumasan untuk periode ini.</td></tr>
                <?php else: ?>
                <?php foreach ($dataC as $i => $row): $isEdited = (($_GET['edited_type'] ?? '') === 'kehumasan' && (int)($_GET['edited_id'] ?? 0) === (int)$row['id']); ?>
                <tr<?= $isEdited ? ' id="edited-row-target" class="edited-row-highlight"' : '' ?>>
                    <td><?= $i+1 ?></td>
                    <td><?= htmlspecialchars($row['judul_kegiatan']) ?><?= $isEdited ? ' <span class="badge ' . ((($_GET['highlight_mode'] ?? '') === 'recent') ? 'bg-info text-dark' : 'bg-warning text-dark') . ' edited-badge ms-1"><i class="bi ' . ((($_GET['highlight_mode'] ?? '') === 'recent') ? 'bi-eye-fill' : 'bi-pencil-fill') . ' me-1"></i>' . ((($_GET['highlight_mode'] ?? '') === 'recent') ? 'Data terbaru' : 'Baru diedit') . '</span>' : '' ?></td>
                    <td><?= formatDate($row['waktu']) ?></td>
                    <td>
                        <?php if ($row['hasil_kegiatan_foto']): ?>
                        <a href="<?= UPLOAD_URL . htmlspecialchars($row['hasil_kegiatan_foto']) ?>" target="_blank">
                            <img src="<?= UPLOAD_URL . htmlspecialchars($row['hasil_kegiatan_foto']) ?>" class="img-preview">
                        </a>
                        <?php else: ?> - <?php endif; ?>
                    </td>
                    <td class="text-center"><?= $row['link_ig'] ? '<a href="'.htmlspecialchars($row['link_ig']).'" target="_blank"><i class="bi bi-instagram text-danger"></i></a>' : '-' ?></td>
                    <td class="text-center"><?= $row['link_fb'] ? '<a href="'.htmlspecialchars($row['link_fb']).'" target="_blank"><i class="bi bi-facebook text-primary"></i></a>' : '-' ?></td>
                    <td class="text-center"><?= $row['link_tiktok'] ? '<a href="'.htmlspecialchars($row['link_tiktok']).'" target="_blank"><i class="bi bi-tiktok"></i></a>' : '-' ?></td>
                    <td class="text-center"><?= $row['link_youtube'] ? '<a href="'.htmlspecialchars($row['link_youtube']).'" target="_blank"><i class="bi bi-youtube text-danger"></i></a>' : '-' ?></td>
                    <td>
                        <?php if (canAdminModifyCreator($pdo, (int)($row['created_by'] ?? 0))): ?>
                        <?= renderReportDetailButton(
                            'Detail Produk Kehumasan',
                            BASE_URL . '/pages/edit_kehumasan.php?id=' . $row['id'] . '&month=' . $filterMonth . '&year=' . $filterYear,
                            [
                                ['label' => 'Judul Kegiatan', 'value' => $row['judul_kegiatan']],
                                ['label' => 'Waktu', 'value' => formatDate($row['waktu'])],
                                ['label' => 'Foto Hasil Kegiatan', 'value' => !empty($row['hasil_kegiatan_foto']) ? UPLOAD_URL . $row['hasil_kegiatan_foto'] : '', 'type' => 'image'],
                                ['label' => 'Link Instagram', 'value' => $row['link_ig'] ?? '', 'type' => 'link'],
                                ['label' => 'Link Facebook', 'value' => $row['link_fb'] ?? '', 'type' => 'link'],
                                ['label' => 'Link TikTok', 'value' => $row['link_tiktok'] ?? '', 'type' => 'link'],
                                ['label' => 'Link YouTube', 'value' => $row['link_youtube'] ?? '', 'type' => 'link'],
                            ]
                        ) ?>
                        <button class="btn btn-sm btn-danger btn-action btn-delete"
                            data-url="<?= BASE_URL ?>/api/produk_kehumasan.php?action=delete&id=<?= $row['id'] ?>"
                            data-label="<?= htmlspecialchars($row['judul_kegiatan'], ENT_QUOTES) ?>">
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

<!-- ==================== D: Komunikasi Internal ==================== -->
<div class="card mb-4 report-section-anchor" id="komunikasi-internal">
    <div class="card-header d-flex justify-content-between align-items-center">
        <div class="d-inline-flex align-items-center">
            <i class="bi bi-chat-dots me-2 text-info"></i>
            <strong>D. Produk Komunikasi Internal</strong>
            <span class="badge bg-info text-dark ms-2"><?= count($dataD) ?></span>
        </div>
        <a href="<?= BASE_URL ?>/pages/input_data.php?tab=internal" class="btn btn-sm btn-outline-primary"><i class="bi bi-plus-circle me-1"></i>Tambah</a>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive report-table-scroll">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th style="width:40px">No</th>
                        <th>Judul Kegiatan</th>
                        <th class="text-center">Jumlah</th>
                        <th>Link Hasil Kegiatan</th>
                        <th style="width:90px">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($dataD)): ?>
                <tr><td colspan="5" class="text-center text-muted py-4">Belum ada data komunikasi internal.</td></tr>
                <?php else: ?>
                <?php foreach ($dataD as $i => $row): $isEdited = (($_GET['edited_type'] ?? '') === 'internal' && (int)($_GET['edited_id'] ?? 0) === (int)$row['id']); ?>
                <tr<?= $isEdited ? ' id="edited-row-target" class="edited-row-highlight"' : '' ?>>
                    <td><?= $i+1 ?></td>
                    <td><?= htmlspecialchars($row['judul_kegiatan']) ?><?= $isEdited ? ' <span class="badge ' . ((($_GET['highlight_mode'] ?? '') === 'recent') ? 'bg-info text-dark' : 'bg-warning text-dark') . ' edited-badge ms-1"><i class="bi ' . ((($_GET['highlight_mode'] ?? '') === 'recent') ? 'bi-eye-fill' : 'bi-pencil-fill') . ' me-1"></i>' . ((($_GET['highlight_mode'] ?? '') === 'recent') ? 'Data terbaru' : 'Baru diedit') . '</span>' : '' ?></td>
                    <td class="text-center"><span class="badge bg-primary"><?= (int)$row['jumlah'] === 0 ? '-' : (int)$row['jumlah'] ?></span></td>
                    <td class="text-center">
                        <?= renderReportLinkIcon($row['link_hasil_kegiatan'] ?? null) ?>
                    </td>
                    <td>
                        <?php if (canAdminModifyCreator($pdo, (int)($row['created_by'] ?? 0))): ?>
                        <?= renderReportDetailButton(
                            'Detail Komunikasi Internal',
                            BASE_URL . '/pages/edit_internal.php?id=' . $row['id'] . '&month=' . $filterMonth . '&year=' . $filterYear,
                            [
                                ['label' => 'Judul Kegiatan', 'value' => $row['judul_kegiatan']],
                                ['label' => 'Tanggal Kegiatan', 'value' => !empty($row['tanggal_kegiatan']) ? formatDate($row['tanggal_kegiatan']) : '-'],
                                ['label' => 'Jumlah', 'value' => (int)$row['jumlah'] === 0 ? '-' : (string)(int)$row['jumlah']],
                                ['label' => 'Link Hasil Kegiatan', 'value' => $row['link_hasil_kegiatan'] ?? '', 'type' => 'link'],
                            ]
                        ) ?>
                        <button class="btn btn-sm btn-danger btn-action btn-delete"
                            data-url="<?= BASE_URL ?>/api/komunikasi_internal.php?action=delete&id=<?= $row['id'] ?>"
                            data-label="<?= htmlspecialchars($row['judul_kegiatan'], ENT_QUOTES) ?>">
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

<!-- ==================== E: Insight Akun Media Sosial ==================== -->
<div class="card mb-4 report-section-anchor" id="insight-akun-media-sosial">
    <div class="card-header d-flex justify-content-between align-items-center">
        <div class="d-inline-flex align-items-center">
            <i class="bi bi-share me-2 text-primary"></i>
            <strong>E. Insight Akun Media Sosial</strong>
            <span class="badge bg-primary ms-2"><?= count($dataE) ?></span>
        </div>
        <a href="<?= BASE_URL ?>/pages/input_data.php?tab=insight_medsos" class="btn btn-sm btn-outline-primary"><i class="bi bi-plus-circle me-1"></i>Tambah</a>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive report-table-scroll">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th style="width:40px">No</th>
                        <th>Platform</th>
                        <th class="text-center">Jumlah</th>
                        <th>Hasil Kegiatan</th>
                        <th style="width:90px">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($dataE)): ?>
                <tr><td colspan="5" class="text-center text-muted py-4">Belum ada data insight akun media sosial.</td></tr>
                <?php else: ?>
                <?php foreach ($dataE as $i => $row): $isEdited = (($_GET['edited_type'] ?? '') === 'insight_medsos' && (int)($_GET['edited_id'] ?? 0) === (int)$row['id']); ?>
                <tr<?= $isEdited ? ' id="edited-row-target" class="edited-row-highlight"' : '' ?>>
                    <td><?= $i + 1 ?></td>
                    <td><?= htmlspecialchars($row['platform']) ?><?= $isEdited ? ' <span class="badge ' . ((($_GET['highlight_mode'] ?? '') === 'recent') ? 'bg-info text-dark' : 'bg-warning text-dark') . ' edited-badge ms-1"><i class="bi ' . ((($_GET['highlight_mode'] ?? '') === 'recent') ? 'bi-eye-fill' : 'bi-pencil-fill') . ' me-1"></i>' . ((($_GET['highlight_mode'] ?? '') === 'recent') ? 'Data terbaru' : 'Baru diedit') . '</span>' : '' ?></td>
                    <td class="text-center"><span class="badge bg-primary"><?= (int)$row['jumlah'] === 0 ? '-' : (int)$row['jumlah'] ?></span></td>
                    <td class="text-center">
                        <?= renderReportLinkIcon($row['link_hasil_kegiatan'] ?? null) ?>
                    </td>
                    <td>
                        <?php if (canAdminModifyCreator($pdo, (int)($row['created_by'] ?? 0))): ?>
                        <?= renderReportDetailButton(
                            'Detail Insight Akun Media Sosial',
                            BASE_URL . '/pages/edit_insight_medsos.php?id=' . $row['id'] . '&month=' . $filterMonth . '&year=' . $filterYear,
                            [
                                ['label' => 'Platform', 'value' => $row['platform']],
                                ['label' => 'Tanggal Kegiatan', 'value' => !empty($row['tanggal_kegiatan']) ? formatDate($row['tanggal_kegiatan']) : '-'],
                                ['label' => 'Jumlah', 'value' => (int)$row['jumlah'] === 0 ? '-' : (string)(int)$row['jumlah']],
                                ['label' => 'Link Hasil Kegiatan', 'value' => $row['link_hasil_kegiatan'] ?? '', 'type' => 'link'],
                            ]
                        ) ?>
                        <button class="btn btn-sm btn-danger btn-action btn-delete"
                            data-url="<?= BASE_URL ?>/api/insight_akun_media_sosial.php?action=delete&id=<?= $row['id'] ?>"
                            data-label="<?= htmlspecialchars($row['platform'], ENT_QUOTES, 'UTF-8') ?>">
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

<!-- Modal Edit Insight Akun Media Sosial -->
<div class="modal fade" id="modalEditInsightMedsos" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header"><h5 class="modal-title">Edit Insight Akun Media Sosial</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <form method="POST" action="<?= BASE_URL ?>/api/insight_akun_media_sosial.php?action=update">
                <div class="modal-body">
                    <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                    <input type="hidden" name="id" id="edit_im_id">
                    <div class="mb-3"><label class="form-label">Platform <span class="text-danger">*</span></label><input type="text" name="platform" id="edit_im_platform" class="form-control" required></div>
                    <div class="mb-3"><label class="form-label">Jumlah <span class="text-danger">*</span></label><input type="number" name="jumlah" id="edit_im_jumlah" class="form-control" min="0" required></div>
                    <div class="mb-3"><label class="form-label">Hasil Kegiatan</label><input type="url" name="link_hasil_kegiatan" id="edit_im_link" class="form-control"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Edit Produk Kehumasan -->
<div class="modal fade" id="modalEditKehumasan" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header"><h5 class="modal-title">Edit Produk Kehumasan</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <form method="POST" action="<?= BASE_URL ?>/api/produk_kehumasan.php?action=update" enctype="multipart/form-data">
                <div class="modal-body">
                    <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                    <input type="hidden" name="id" id="edit_k_id">
                    <input type="hidden" name="existing_foto" id="edit_k_existing_foto">
                    <div class="row g-3">
                        <div class="col-12"><label class="form-label">Judul Kegiatan <span class="text-danger">*</span></label><input type="text" name="judul_kegiatan" id="edit_k_judul" class="form-control" required></div>
                        <div class="col-md-4"><label class="form-label">Waktu <span class="text-danger">*</span></label><input type="date" name="waktu" id="edit_k_waktu" class="form-control" required></div>
                        <div class="col-md-8">
                            <label class="form-label">Foto Hasil Kegiatan (Dokumentasi)</label>
                            <input type="file" name="hasil_kegiatan_foto" id="edit_k_foto" class="form-control img-input" data-preview="#edit_k_preview" accept="image/*">
                            <img id="edit_k_preview" class="img-preview mt-2 d-none" src="" alt="Pratinjau foto kegiatan">
                        </div>
                        <div class="col-md-3"><label class="form-label">Link Instagram</label><input type="url" name="link_ig" id="edit_k_ig" class="form-control"></div>
                        <div class="col-md-3"><label class="form-label">Link Facebook</label><input type="url" name="link_fb" id="edit_k_fb" class="form-control"></div>
                        <div class="col-md-3"><label class="form-label">Link TikTok</label><input type="url" name="link_tiktok" id="edit_k_tiktok" class="form-control"></div>
                        <div class="col-md-3"><label class="form-label">Link YouTube</label><input type="url" name="link_youtube" id="edit_k_youtube" class="form-control"></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Edit Berita -->
<div class="modal fade" id="modalEditBerita" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header"><h5 class="modal-title">Edit Rekap Pemberitaan</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <form id="formEditBerita" method="POST" action="<?= BASE_URL ?>/api/rekap_pemberitaan.php?action=update">
                <div class="modal-body">
                    <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                    <input type="hidden" name="id" id="edit_b_id">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label">Judul Berita <span class="text-danger">*</span></label>
                            <input type="text" name="judul_berita" id="edit_b_judul" class="form-control" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Waktu Unggah <span class="text-danger">*</span></label>
                            <input type="date" name="waktu_unggah" id="edit_b_waktu" class="form-control" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Wilker <span class="text-danger">*</span></label>
                            <select name="wilker_id" id="edit_b_wilker" class="form-select" required>
                                <?php foreach ($wilkerList as $w): ?>
                                <option value="<?= $w['id'] ?>"><?= htmlspecialchars($w['nama']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Kategori Berita <span class="text-danger">*</span></label>
                            <select name="category_id" id="edit_b_category" class="form-select" required>
                                <?php foreach ($categoryList as $c): ?>
                                <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['nama']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4"><label class="form-label">Link Instagram</label><input type="url" name="link_ig" id="edit_b_ig" class="form-control" placeholder="https://..."></div>
                        <div class="col-md-4"><label class="form-label">Link Facebook</label><input type="url" name="link_fb" id="edit_b_fb" class="form-control" placeholder="https://..."></div>
                        <div class="col-md-4"><label class="form-label">Link Website</label><input type="url" name="link_website" id="edit_b_website" class="form-control" placeholder="https://..."></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Edit Ucapan -->
<div class="modal fade" id="modalEditUcapan" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header"><h5 class="modal-title">Edit Ucapan Selamat</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <form method="POST" action="<?= BASE_URL ?>/api/ucapan.php?action=update">
                <div class="modal-body">
                    <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                    <input type="hidden" name="id" id="edit_u_id">
                    <div class="mb-3"><label class="form-label">Judul Konten <span class="text-danger">*</span></label><input type="text" name="judul_konten" id="edit_u_judul" class="form-control" required></div>
                    <div class="mb-3"><label class="form-label">Waktu Unggah <span class="text-danger">*</span></label><input type="date" name="waktu_unggah" id="edit_u_waktu" class="form-control" required></div>
                    <div class="mb-3"><label class="form-label">Link Instagram</label><input type="url" name="link_ig" id="edit_u_ig" class="form-control"></div>
                    <div class="mb-3"><label class="form-label">Link Facebook</label><input type="url" name="link_fb" id="edit_u_fb" class="form-control"></div>
                    <div class="mb-3"><label class="form-label">Link TikTok</label><input type="url" name="link_tiktok" id="edit_u_tiktok" class="form-control"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Edit Internal -->
<div class="modal fade" id="modalEditInternal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header"><h5 class="modal-title">Edit Komunikasi Internal</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <form method="POST" action="<?= BASE_URL ?>/api/komunikasi_internal.php?action=update">
                <div class="modal-body">
                    <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                    <input type="hidden" name="id" id="edit_i_id">
                    <div class="mb-3"><label class="form-label">Tanggal Kegiatan <span class="text-danger">*</span></label><input type="date" name="tanggal_kegiatan" id="edit_i_tanggal" class="form-control" required></div>
                    <div class="mb-3"><label class="form-label">Judul Kegiatan <span class="text-danger">*</span></label><input type="text" name="judul_kegiatan" id="edit_i_judul" class="form-control" required></div>
                    <div class="mb-3"><label class="form-label">Jumlah <span class="text-danger">*</span></label><input type="number" name="jumlah" id="edit_i_jumlah" class="form-control" min="0" required></div>
                    <div class="mb-3"><label class="form-label">Link Hasil Kegiatan</label><input type="url" name="link_hasil_kegiatan" id="edit_i_link" class="form-control"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
window.addEventListener('load', function(){
    // Load the clicked row's values before showing the edit modal.
    $(document).on('click', '.btn-edit-kehumasan', function(){
        const button = this;
        const data = button.dataset;
        $('#edit_k_id').val(data.id);
        $('#edit_k_judul').val(data.judul);
        $('#edit_k_waktu').val(data.waktu);
        $('#edit_k_existing_foto').val(data.foto);
        $('#edit_k_foto').val('');
        $('#edit_k_ig').val(data.ig);
        $('#edit_k_fb').val(data.fb);
        $('#edit_k_tiktok').val(data.tiktok);
        $('#edit_k_youtube').val(data.youtube);

        const preview = $('#edit_k_preview');
        if (data.fotoUrl) {
            preview.attr('src', data.fotoUrl).removeClass('d-none');
        } else {
            preview.attr('src', '').addClass('d-none');
        }
        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalEditKehumasan')).show();
    });

    $(document).on('click', '.btn-edit-berita', function(){
        const button = this;
        $('#edit_b_id').val(button.dataset.id);
        $('#edit_b_judul').val(button.dataset.judul);
        $('#edit_b_waktu').val(button.dataset.waktu);
        $('#edit_b_ig').val(button.dataset.ig);
        $('#edit_b_fb').val(button.dataset.fb);
        $('#edit_b_website').val(button.dataset.website);
        $('#edit_b_wilker').val(button.dataset.wilker);
        $('#edit_b_category').val(button.dataset.category);
        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalEditBerita')).show();
    });

    // Edit Ucapan
    $(document).on('click', '.btn-edit-ucapan', function(){
        const d = $(this).data();
        $('#edit_u_id').val(d.id);
        $('#edit_u_judul').val(d.judul);
        $('#edit_u_waktu').val(d.waktu);
        $('#edit_u_ig').val(d.ig);
        $('#edit_u_fb').val(d.fb);
        $('#edit_u_tiktok').val(d.tiktok);
        new bootstrap.Modal('#modalEditUcapan').show();
    });

    // Edit Internal
    $(document).on('click', '.btn-edit-internal', function(){
        const d = $(this).data();
        $('#edit_i_id').val(d.id);
        $('#edit_i_tanggal').val(d.tanggal);
        $('#edit_i_judul').val(d.judul);
        $('#edit_i_jumlah').val(d.jumlah);
        $('#edit_i_link').val(d.link);
        new bootstrap.Modal('#modalEditInternal').show();
    });

    // Handle form submit via ajax and redirect
    $('#formEditBerita').on('submit', function(e){
        e.preventDefault();
        $.post($(this).attr('action'), $(this).serialize())
         .done(function(res){
             if(res.success){ showToast('success', res.message); setTimeout(()=>location.reload(), 1200); }
             else { showToast('danger', res.error || 'Gagal menyimpan data.'); }
         })
         .fail(function(){ showToast('danger', 'Terjadi kesalahan koneksi.'); });
    });

    // Edit Ucapan via AJAX
    $('#modalEditUcapan form').on('submit', function(e){
        e.preventDefault();
        $.post('<?= BASE_URL ?>/api/ucapan.php?action=update', $(this).serialize())
         .done(function(res){
             if(res.success){ showToast('success', res.message); setTimeout(()=>location.reload(), 1200); }
             else { showToast('danger', res.error || 'Gagal'); }
         })
         .fail(function(){ showToast('danger', 'Terjadi kesalahan koneksi.'); });
    });

    // Edit Komunikasi Internal via AJAX
    $('#modalEditInternal form').on('submit', function(e){
        e.preventDefault();
        $.post('<?= BASE_URL ?>/api/komunikasi_internal.php?action=update', $(this).serialize())
         .done(function(res){
             if(res.success){ showToast('success', res.message); setTimeout(()=>location.reload(), 1200); }
             else { showToast('danger', res.error || 'Gagal'); }
         })
         .fail(function(){ showToast('danger', 'Terjadi kesalahan koneksi.'); });
    });

    $(document).on('click', '.btn-edit-insight-medsos', function(){
        const data = this.dataset;
        $('#edit_im_id').val(data.id);
        $('#edit_im_platform').val(data.platform);
        $('#edit_im_jumlah').val(data.jumlah);
        $('#edit_im_link').val(data.link);
        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalEditInsightMedsos')).show();
    });

    $('#modalEditInsightMedsos form').on('submit', function(e){
        e.preventDefault();
        $.post($(this).attr('action'), $(this).serialize())
         .done(function(res){
             if(res.success){ showToast('success', res.message); setTimeout(()=>location.reload(), 1200); }
             else { showToast('danger', res.error || 'Gagal menyimpan data.'); }
         })
         .fail(function(xhr){
             showToast('danger', xhr.responseJSON?.error || 'Terjadi kesalahan koneksi.');
         });
    });
});
</script>

<?php renderReportDetailModal(); ?>
<?php include __DIR__ . '/../includes/footer.php'; ?>
