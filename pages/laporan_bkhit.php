<?php
// pages/laporan_bkhit.php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/report_link.php';
require_once __DIR__ . '/../includes/report_detail_modal.php';
requireLogin();
$pageTitle = 'Laporan Publikasi BKHIT Kalsel';
$pdo = getDB();
ensurePublicationImageColumns($pdo);

$filterYear  = (int)($_GET['year']  ?? date('Y'));
$filterMonth = (int)($_GET['month'] ?? date('n'));
$years = range(date('Y'), 2020);

function getBestLink(array $row): string {
    foreach (['link_ig', 'link_fb', 'link_website', 'link_tiktok', 'link_youtube'] as $field) {
        $link = trim((string)($row[$field] ?? ''));
        if ($link !== '') return $link;
    }
    return '';
}

// A: Jumlah Rilis
$stA = $pdo->prepare("SELECT * FROM jumlah_rilis WHERE MONTH(tanggal_rilis)=? AND YEAR(tanggal_rilis)=? ORDER BY tanggal_rilis ASC, id ASC");
$stA->execute([$filterMonth, $filterYear]);
$dataA = $stA->fetchAll();

// B: Publikasi Media Sosial (rekap_pemberitaan)
$stB = $pdo->prepare("SELECT * FROM rekap_pemberitaan WHERE MONTH(waktu_unggah)=? AND YEAR(waktu_unggah)=? ORDER BY waktu_unggah ASC, id ASC");
$stB->execute([$filterMonth, $filterYear]);
$dataB = $stB->fetchAll();
foreach ($dataB as &$row) $row['jenis_publikasi_bkhit'] = 'Berita';
unset($row);

$stBUcapan = $pdo->prepare("SELECT judul_konten AS judul_berita, waktu_unggah, link_ig, link_fb, link_tiktok, bukti_gambar FROM ucapan WHERE MONTH(waktu_unggah)=? AND YEAR(waktu_unggah)=? ORDER BY waktu_unggah ASC, id ASC");
$stBUcapan->execute([$filterMonth, $filterYear]);
$dataBUcapan = $stBUcapan->fetchAll();
foreach ($dataBUcapan as &$row) $row['jenis_publikasi_bkhit'] = 'Ucapan Selamat dan Hari Besar';
unset($row);

ensureProdukKehumasanYouTubeColumn($pdo);
$stBKehumasan = $pdo->prepare("SELECT judul_kegiatan AS judul_berita, waktu AS waktu_unggah, link_ig, link_fb, link_tiktok, link_youtube, hasil_kegiatan_foto AS bukti_gambar FROM produk_kehumasan WHERE MONTH(waktu)=? AND YEAR(waktu)=? ORDER BY waktu ASC, id ASC");
$stBKehumasan->execute([$filterMonth, $filterYear]);
$dataBKehumasan = $stBKehumasan->fetchAll();
foreach ($dataBKehumasan as &$row) $row['jenis_publikasi_bkhit'] = 'Produk Kehumasan';
unset($row);

$dataB = array_merge($dataB, $dataBUcapan, $dataBKehumasan);
$dataB = array_values(array_filter($dataB, static fn(array $row): bool => getBestLink($row) !== ''));
usort($dataB, static function (array $a, array $b): int {
    return strcmp($a['waktu_unggah'], $b['waktu_unggah'])
        ?: strcmp($a['jenis_publikasi_bkhit'], $b['jenis_publikasi_bkhit']);
});

// C: TV dan YouTube — semua jenis media ditampilkan
$stC = $pdo->prepare(
    "SELECT * FROM media_monitoring WHERE jenis_publikasi IN ('televisi','youtube')
     AND MONTH(waktu_unggah)=? AND YEAR(waktu_unggah)=? ORDER BY waktu_unggah ASC, id ASC"
);
$stC->execute([$filterMonth, $filterYear]);
$dataC = $stC->fetchAll();

// D: Publikasi UPT — hanya dari produk_kehumasan yang memiliki link_youtube
ensureProdukKehumasanYouTubeColumn($pdo);
$stDK = $pdo->prepare("SELECT id, judul_kegiatan, waktu, link_youtube FROM produk_kehumasan WHERE link_youtube IS NOT NULL AND link_youtube != '' AND MONTH(waktu)=? AND YEAR(waktu)=? ORDER BY waktu ASC, id ASC");
$stDK->execute([$filterMonth, $filterYear]);
$dataD = $stDK->fetchAll();
foreach ($dataD as &$r) {
    $r['_judul'] = $r['judul_kegiatan'];
    $r['_waktu'] = $r['waktu'];
    $r['_link']  = $r['link_youtube'];
}
unset($r);

// E: Media Cetak
$stE = $pdo->prepare("SELECT * FROM media_monitoring WHERE jenis_publikasi='cetak' AND MONTH(waktu_unggah)=? AND YEAR(waktu_unggah)=? ORDER BY waktu_unggah ASC, id ASC");
$stE->execute([$filterMonth, $filterYear]);
$dataE = $stE->fetchAll();

// F: Media Online Nasional
$stF = $pdo->prepare("SELECT * FROM media_monitoring WHERE jenis_media='nasional' AND jenis_publikasi='online' AND MONTH(waktu_unggah)=? AND YEAR(waktu_unggah)=? ORDER BY waktu_unggah ASC, id ASC");
$stF->execute([$filterMonth, $filterYear]);
$dataF = $stF->fetchAll();

// G: Media Online Lokal
$stG = $pdo->prepare("SELECT * FROM media_monitoring WHERE jenis_media='lokal' AND jenis_publikasi='online' AND MONTH(waktu_unggah)=? AND YEAR(waktu_unggah)=? ORDER BY waktu_unggah ASC, id ASC");
$stG->execute([$filterMonth, $filterYear]);
$dataG = $stG->fetchAll();

// H: Radio
$stH = $pdo->prepare("SELECT * FROM media_monitoring WHERE jenis_media='radio' AND MONTH(waktu_unggah)=? AND YEAR(waktu_unggah)=? ORDER BY waktu_unggah ASC, id ASC");
$stH->execute([$filterMonth, $filterYear]);
$dataH = $stH->fetchAll();

// I: Luar Ruangan
$stI = $pdo->prepare("SELECT * FROM luar_ruangan WHERE bulan=? AND tahun=? ORDER BY jenis, id");
$stI->execute([$filterMonth, $filterYear]);
$dataI = $stI->fetchAll();

$jenisLuarLabels = [
    'billboard'           => 'Billboard / Baliho / Videotron',
    'spanduk'             => 'Spanduk',
    'banner'              => 'Banner (Roll Banner/X Banner) / Banner Elektronik di TV Ruang Publik',
    'poster'              => 'Poster / Leaflet',
    'iklan_transportasi'  => 'Iklan di Transportasi Umum',
];
$luarGrouped = [];
foreach ($dataI as $lr) { $luarGrouped[$lr['jenis']][] = $lr; }

include __DIR__ . '/../includes/header.php';
?>
<style>
/* Khusus laporan_bkhit: judul panjang wrap jadi 2-3 baris */
.bkhit-table { table-layout: fixed; width: 100%; }
.bkhit-table td {
    white-space: normal;
    word-break: break-word;
    overflow-wrap: break-word;
}
.bkhit-table th:first-child,
.bkhit-table td:first-child {
    white-space: nowrap;
    width: 50px;
}
</style>
<div class="d-flex justify-content-between align-items-center mb-4 report-page-header">
    <div>
        <h4 class="page-title mb-0">Laporan Publikasi BKHIT Kalsel</h4>
        <div class="page-subtitle">9 bagian laporan — data otomatis dari database</div>
    </div>
    <?php
    $defaultFrom = $filterYear.'-'.str_pad($filterMonth,2,'0',STR_PAD_LEFT).'-01';
    $defaultTo   = date('Y-m-t', mktime(0,0,0,$filterMonth,1,$filterYear));
    ?>
    <a href="<?= BASE_URL ?>/export/print_laporan_bkhit.php?date_from=<?= $defaultFrom ?>&date_to=<?= $defaultTo ?>" class="btn btn-sm btn-secondary report-toolbar-actions">
        <i class="bi bi-printer me-1"></i> Cetak
    </a>
</div>

<div class="filter-bar mb-4">
    <form method="GET" class="row g-2 align-items-end">
        <div class="col-auto"><label class="form-label mb-1">Bulan</label>
            <select name="month" class="form-select form-select-sm" onchange="this.form.submit()">
                <?php foreach (MONTHS_ID as $k=>$v): ?><option value="<?=$k?>" <?=$k==$filterMonth?'selected':''?>><?=$v?></option><?php endforeach; ?>
            </select></div>
        <div class="col-auto"><label class="form-label mb-1">Tahun</label>
            <select name="year" class="form-select form-select-sm" onchange="this.form.submit()">
                <?php foreach ($years as $y): ?><option value="<?=$y?>" <?=$y==$filterYear?'selected':''?>><?=$y?></option><?php endforeach; ?>
            </select></div>
        <div class="col-auto align-self-end"><span class="filter-period"><?= MONTHS_ID[$filterMonth] ?> <?=$filterYear?></span></div>
    </form>
</div>

<!-- A: Jumlah Rilis -->
<div class="card mb-4 report-section-anchor" id="jumlah-rilis">
    <div class="card-header d-flex justify-content-between align-items-center">
        <div><i class="bi bi-file-earmark me-2 text-primary"></i><strong>A. Berita Rilis</strong> <span class="badge bg-primary"><?=count($dataA)?></span></div>
        <a href="<?=BASE_URL?>/pages/input_data.php?tab=rilis" class="btn btn-sm btn-outline-primary"><i class="bi bi-plus-circle me-1"></i>Tambah</a>
    </div>
    <div class="card-body p-0"><div class="table-responsive report-table-scroll"><table class="table table-hover mb-0 bkhit-table">
        <thead><tr><th style="width:40px">No</th><th>Nomor Rilis</th><th>Judul</th><th>Tanggal</th><th style="width:90px">Aksi</th></tr></thead>
        <tbody>
        <?php if (!$dataA): ?><tr><td colspan="5" class="text-center text-muted py-3">Belum ada rilis untuk periode ini.</td></tr><?php endif; ?>
        <?php foreach ($dataA as $i=>$r): $isEdited = (($_GET['edited_type'] ?? '') === 'rilis' && (int)($_GET['edited_id'] ?? 0) === (int)$r['id']); ?>
        <tr<?= $isEdited ? ' id="edited-row-target" class="edited-row-highlight"' : '' ?>><td class="text-center"><?=$i+1?></td><td><?=htmlspecialchars($r['nomor_rilis'])?></td><td><?=htmlspecialchars($r['judul'])?><?= $isEdited ? ' <span class="badge ' . ((($_GET['highlight_mode'] ?? '') === 'recent') ? 'bg-info text-dark' : 'bg-warning text-dark') . ' edited-badge ms-1"><i class="bi ' . ((($_GET['highlight_mode'] ?? '') === 'recent') ? 'bi-eye-fill' : 'bi-pencil-fill') . ' me-1"></i>' . ((($_GET['highlight_mode'] ?? '') === 'recent') ? 'Data terbaru' : 'Baru diedit') . '</span>' : '' ?></td><td class="text-center"><?=formatDate($r['tanggal_rilis'])?></td>
        <td class="text-center">
        <?php if (canAdminModifyCreator($pdo, (int)($r['created_by'] ?? 0))): ?>
        <?= renderReportDetailButton(
            'Detail Jumlah Rilis',
            BASE_URL . '/pages/edit_rilis.php?id=' . $r['id'] . '&month=' . $filterMonth . '&year=' . $filterYear,
            [
                ['label' => 'Nomor Rilis', 'value' => $r['nomor_rilis']],
                ['label' => 'Judul Rilis', 'value' => $r['judul']],
                ['label' => 'Tanggal Rilis', 'value' => formatDate($r['tanggal_rilis'])],
            ]
        ) ?>
        <button class="btn btn-sm btn-danger btn-action btn-delete" data-url="<?=BASE_URL?>/api/jumlah_rilis.php?action=delete&id=<?=$r['id']?>" data-label="<?=htmlspecialchars($r['nomor_rilis'],ENT_QUOTES)?>"><i class="bi bi-trash"></i></button>
        <?php else: ?>
        <span class="badge bg-light text-muted border" title="Data Admin Utama hanya dapat diubah oleh Admin Utama"><i class="bi bi-lock-fill me-1"></i>Admin Utama</span>
        <?php endif; ?>
        </td></tr>
        <?php endforeach; ?>
        </tbody>
    </table></div></div>
</div>

<!-- B: Publikasi Media Sosial -->
<div class="card mb-4">
    <div class="card-header d-flex justify-content-between align-items-center">
        <div><i class="bi bi-share me-2 text-primary"></i><strong>B. Jumlah Publikasi di Media Sosial</strong> <span class="badge bg-primary"><?=count($dataB)?></span></div>
        <small class="text-muted">Termasuk berita, ucapan/hari besar, dan produk kehumasan</small>
    </div>
    <div class="card-body p-0"><div class="table-responsive report-table-scroll"><table class="table table-hover mb-0 bkhit-table">
        <thead><tr><th style="width:40px">No</th><th>Jenis Publikasi</th><th>Gambar</th><th>Judul</th><th>Waktu Unggah</th><th>Link Utama</th></tr></thead>
        <tbody>
        <?php if (!$dataB): ?><tr><td colspan="6" class="text-center text-muted py-3">Belum ada data publikasi media sosial untuk periode ini.</td></tr><?php endif; ?>
        <?php foreach ($dataB as $i=>$r): ?>
        <?php $link=getBestLink($r); ?>
        <tr><td class="text-center"><?=$i+1?></td><td><?=htmlspecialchars($r['jenis_publikasi_bkhit'])?></td>
        <td class="text-center align-middle"><?php if (!empty($r['bukti_gambar'])): ?><a class="d-inline-block" href="<?=UPLOAD_URL.htmlspecialchars($r['bukti_gambar'])?>" target="_blank"><img src="<?=UPLOAD_URL.htmlspecialchars($r['bukti_gambar'])?>" class="img-preview d-block mx-auto" alt="Gambar publikasi"></a><?php else: ?>-<?php endif; ?></td>
        <td><?=htmlspecialchars($r['judul_berita'])?></td><td class="text-center"><?=formatDate($r['waktu_unggah'])?></td>
        <td class="text-center"><?=renderReportLinkIcon($link ?: null)?></td></tr>
        <?php endforeach; ?>
        </tbody>
    </table></div></div>
</div>

<!-- C: TV & YouTube -->
<div class="card mb-4">
    <div class="card-header d-flex justify-content-between align-items-center">
        <div><i class="bi bi-tv me-2 text-primary"></i><strong>C. Jumlah Publikasi di TV dan Kanal YouTube</strong> <span class="badge bg-primary"><?=count($dataC)?></span></div>
        <a href="<?=BASE_URL?>/pages/input_data.php?tab=monitoring" class="btn btn-sm btn-outline-primary"><i class="bi bi-plus-circle me-1"></i>Tambah via Monitoring</a>
    </div>
    <div class="card-body p-0"><div class="table-responsive report-table-scroll"><table class="table table-hover mb-0 bkhit-table">
        <thead><tr><th style="width:40px">No</th><th>Judul</th><th>Waktu</th><th>Link / Screenshot</th></tr></thead>
        <tbody>
        <?php if (!$dataC): ?><tr><td colspan="4" class="text-center text-muted py-3">Belum ada data TV/YouTube untuk periode ini.</td></tr><?php endif; ?>
        <?php foreach ($dataC as $i=>$r): ?>
        <tr><td class="text-center"><?=$i+1?></td><td><?=htmlspecialchars($r['judul_berita'])?></td><td class="text-center"><?=formatDate($r['waktu_unggah'])?></td>
        <td class="text-center">
            <?php if (!empty($r['bukti_link'])): ?>
                <?= renderReportLinkIcon($r['bukti_link']) ?>
            <?php endif; ?>
            <?php if (!empty($r['bukti_gambar'])): ?>
                <a href="<?= UPLOAD_URL . htmlspecialchars($r['bukti_gambar']) ?>" target="_blank">
                    <img src="<?= UPLOAD_URL . htmlspecialchars($r['bukti_gambar']) ?>" class="img-preview">
                </a>
            <?php endif; ?>
            <?php if (empty($r['bukti_link']) && empty($r['bukti_gambar'])): ?>-<?php endif; ?>
        </td></tr>
        <?php endforeach; ?>
        </tbody>
    </table></div></div>
</div>

<!-- D: UPT -->
<div class="card mb-4">
    <div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-2">
        <div>
            <i class="bi bi-youtube me-2 text-danger"></i>
            <strong>D. Jumlah Publikasi UPT (YouTube Karantina)</strong>
            <span class="badge bg-danger"><?=count($dataD)?></span>
        </div>
        <a href="<?=BASE_URL?>/pages/input_data.php?tab=kehumasan" class="btn btn-sm btn-outline-danger"><i class="bi bi-plus-circle me-1"></i>Via Produk Kehumasan</a>
    </div>
    <div class="card-body p-0"><div class="table-responsive report-table-scroll"><table class="table table-hover mb-0 bkhit-table">
        <thead><tr><th style="width:40px" class="text-center">No</th><th>Judul</th><th class="text-center">Waktu</th><th class="text-center">Link</th></tr></thead>
        <tbody>
        <?php if (!$dataD): ?><tr><td colspan="4" class="text-center text-muted py-3">Belum ada data UPT untuk periode ini.</td></tr><?php endif; ?>
        <?php foreach ($dataD as $i=>$r): ?>
        <tr>
            <td class="text-center"><?=$i+1?></td>
            <td><?=htmlspecialchars($r['_judul'])?></td>
            <td class="text-center"><?=formatDate($r['_waktu'])?></td>
            <td class="text-center"><?=renderReportLinkIcon($r['_link'] ?: null)?></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div></div>
</div>

<!-- E: Media Cetak -->
<div class="card mb-4">
    <div class="card-header"><i class="bi bi-newspaper me-2 text-primary"></i><strong>E. Jumlah Publikasi Media Cetak</strong> <span class="badge bg-primary"><?=count($dataE)?></span></div>
    <div class="card-body p-0"><div class="table-responsive report-table-scroll"><table class="table table-hover mb-0 bkhit-table">
        <thead><tr><th style="width:40px">No</th><th>Judul</th><th>Tanggal Terbit</th><th>Tangkap Layar</th></tr></thead>
        <tbody>
        <?php if (!$dataE): ?><tr><td colspan="4" class="text-center text-muted py-3">Belum ada data media cetak untuk periode ini.</td></tr><?php endif; ?>
        <?php foreach ($dataE as $i=>$r): ?>
        <tr><td class="text-center"><?=$i+1?></td><td><?=htmlspecialchars($r['judul_berita'])?></td><td class="text-center"><?=formatDate($r['waktu_unggah'])?></td>
        <td class="text-center"><?=$r['bukti_gambar']?'<a href="'.UPLOAD_URL.htmlspecialchars($r['bukti_gambar']).'" target="_blank"><img src="'.UPLOAD_URL.htmlspecialchars($r['bukti_gambar']).'" class="img-preview"></a>':'-'?></td></tr>
        <?php endforeach; ?>
        </tbody>
    </table></div></div>
</div>

<!-- F: Media Online Nasional -->
<div class="card mb-4">
    <div class="card-header"><i class="bi bi-globe me-2 text-primary"></i><strong>F. Publikasi Media Online Nasional</strong> <span class="badge bg-primary"><?=count($dataF)?></span></div>
    <div class="card-body p-0"><div class="table-responsive report-table-scroll"><table class="table table-hover mb-0 bkhit-table">
        <thead><tr><th style="width:40px">No</th><th>Judul</th><th>Link</th></tr></thead>
        <tbody>
        <?php if (!$dataF): ?><tr><td colspan="3" class="text-center text-muted py-3">Belum ada data media online nasional.</td></tr><?php endif; ?>
        <?php foreach ($dataF as $i=>$r): ?>
        <tr><td class="text-center"><?=$i+1?></td><td><?=htmlspecialchars($r['judul_berita'])?></td>
        <td class="text-center"><?=renderReportLinkIcon($r['bukti_link']??null)?></td></tr>
        <?php endforeach; ?>
        </tbody>
    </table></div></div>
</div>

<!-- G: Media Online Lokal -->
<div class="card mb-4">
    <div class="card-header"><i class="bi bi-globe2 me-2 text-success"></i><strong>G. Publikasi Media Online Lokal</strong> <span class="badge bg-success"><?=count($dataG)?></span></div>
    <div class="card-body p-0"><div class="table-responsive report-table-scroll"><table class="table table-hover mb-0 bkhit-table">
        <thead><tr><th style="width:40px">No</th><th>Judul</th><th>Link</th></tr></thead>
        <tbody>
        <?php if (!$dataG): ?><tr><td colspan="3" class="text-center text-muted py-3">Belum ada data media online lokal.</td></tr><?php endif; ?>
        <?php foreach ($dataG as $i=>$r): ?>
        <tr><td class="text-center"><?=$i+1?></td><td><?=htmlspecialchars($r['judul_berita'])?></td>
        <td class="text-center"><?=renderReportLinkIcon($r['bukti_link']??null)?></td></tr>
        <?php endforeach; ?>
        </tbody>
    </table></div></div>
</div>

<!-- H: Radio -->
<div class="card mb-4">
    <div class="card-header"><i class="bi bi-broadcast me-2 text-warning"></i><strong>H. Jumlah Publikasi di Radio</strong> <span class="badge bg-warning text-dark"><?=count($dataH)?></span></div>
    <div class="card-body p-0"><div class="table-responsive report-table-scroll"><table class="table table-hover mb-0 bkhit-table">
        <thead><tr><th style="width:40px">No</th><th>Judul</th><th>Link</th></tr></thead>
        <tbody>
        <?php if (!$dataH): ?><tr><td colspan="3" class="text-center text-muted py-3">Belum ada data publikasi radio.</td></tr><?php endif; ?>
        <?php foreach ($dataH as $i=>$r): ?>
        <tr><td class="text-center"><?=$i+1?></td><td><?=htmlspecialchars($r['judul_berita'])?></td>
        <td class="text-center"><?=renderReportLinkIcon($r['bukti_link']??null)?></td></tr>
        <?php endforeach; ?>
        </tbody>
    </table></div></div>
</div>

<!-- I: Luar Ruangan -->
<div class="card mb-4 report-section-anchor" id="publikasi-luar-ruangan">
    <div class="card-header d-flex justify-content-between align-items-center">
        <div><i class="bi bi-signpost me-2 text-primary"></i><strong>I. Jumlah Publikasi / Promosi Luar Ruangan</strong></div>
        <a href="<?=BASE_URL?>/pages/input_data.php?tab=luar_ruangan" class="btn btn-sm btn-outline-primary"><i class="bi bi-plus-circle me-1"></i>Tambah</a>
    </div>
    <div class="card-body p-0"><div class="table-responsive report-table-scroll"><table class="table table-hover mb-0 bkhit-table">
        <thead><tr><th style="width:40px">No</th><th>Jenis</th><th>Tema</th><th class="text-center" style="width:80px">Jumlah</th><th style="width:90px">Aksi</th></tr></thead>
        <tbody>
        <?php if (!$dataI): ?><tr><td colspan="5" class="text-center text-muted py-3">Belum ada data luar ruangan.</td></tr><?php endif; ?>
        <?php $noLuar=0; ?>
        <?php foreach ($luarGrouped as $jenis=>$items): ?>
            <?php
            $noLuar++;
            $itemTotal=array_sum(array_column($items,'jumlah'));
            $editedId=(int)($_GET['edited_id'] ?? 0);
            $isEditedType=(($_GET['edited_type'] ?? '') === 'luar_ruangan');
            $groupHasEditedItem=false;
            foreach ($items as $lr) {
                if ($isEditedType && (int)$lr['id'] === $editedId) {
                    $groupHasEditedItem=true;
                    break;
                }
            }
            ?>
            <tr<?= $groupHasEditedItem ? ' id="edited-row-target" class="edited-row-highlight"' : '' ?>>
                <td class="text-center"><?=$noLuar?></td>
                <td><strong><?=htmlspecialchars($jenisLuarLabels[$jenis]??$jenis)?></strong></td>
                <td>
                    <?php foreach ($items as $j=>$lr): $isEdited = $isEditedType && (int)$lr['id'] === $editedId; ?>
                    <?php if ($j > 0): ?><br><?php endif; ?>
                    - <?=htmlspecialchars($lr['tema'])?><?= $isEdited ? ' <span class="badge ' . ((($_GET['highlight_mode'] ?? '') === 'recent') ? 'bg-info text-dark' : 'bg-warning text-dark') . ' edited-badge ms-1"><i class="bi ' . ((($_GET['highlight_mode'] ?? '') === 'recent') ? 'bi-eye-fill' : 'bi-pencil-fill') . ' me-1"></i>' . ((($_GET['highlight_mode'] ?? '') === 'recent') ? 'Data terbaru' : 'Baru diedit') . '</span>' : '' ?>
                    <?php endforeach; ?>
                </td>
                <td class="text-center"><?=$itemTotal?></td>
                <td class="text-center">
                    <?php foreach ($items as $lr): ?>
                    <div class="d-flex justify-content-center align-items-center gap-1 mb-1">
                        <?php if (canAdminModifyCreator($pdo, (int)($lr['created_by'] ?? 0))): ?>
                        <?= renderReportDetailButton(
                            'Detail Publikasi Luar Ruangan',
                            BASE_URL . '/pages/edit_luar_ruangan.php?id=' . $lr['id'] . '&month=' . $filterMonth . '&year=' . $filterYear,
                            [
                                ['label' => 'Jenis Media', 'value' => ucwords(str_replace('_', ' ', $lr['jenis']))],
                                ['label' => 'Tema', 'value' => $lr['tema']],
                                ['label' => 'Jumlah', 'value' => (string)(int)$lr['jumlah']],
                                ['label' => 'Bulan / Tahun', 'value' => (MONTHS_ID[(int)$lr['bulan']] ?? $lr['bulan']) . ' ' . $lr['tahun']],
                            ],
                            ''
                        ) ?>
                        <button class="btn btn-sm btn-danger btn-action btn-delete" data-url="<?=BASE_URL?>/api/luar_ruangan.php?action=delete&id=<?=$lr['id']?>" data-label="<?=htmlspecialchars($lr['tema'],ENT_QUOTES)?>"><i class="bi bi-trash"></i></button>
                        <?php else: ?>
                        <span class="badge bg-light text-muted border" title="Data Admin Utama hanya dapat diubah oleh Admin Utama"><i class="bi bi-lock-fill me-1"></i>Admin Utama</span>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div></div>
</div>

<?php renderReportDetailModal(); ?>
<?php include __DIR__ . '/../includes/footer.php'; ?>
