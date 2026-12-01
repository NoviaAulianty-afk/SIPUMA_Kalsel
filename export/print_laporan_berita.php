<?php
// export/print_laporan_berita.php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/image_helpers.php';
requireLogin();

$month     = (int)($_GET['month'] ?? date('n'));
$monthEnd  = (int)($_GET['month_end'] ?? $month);
$year      = (int)($_GET['year']  ?? date('Y'));
if ($month < 1 || $month > 12) $month = date('n');
if ($monthEnd < 1 || $monthEnd > 12) $monthEnd = $month;
if ($monthEnd < $month) { $tmp = $month; $month = $monthEnd; $monthEnd = $tmp; }
$monthName = ($month === $monthEnd) ? MONTHS_ID[$month] : (MONTHS_ID[$month] . ' - ' . MONTHS_ID[$monthEnd]);

$pdo = getDB();
ensureProdukKehumasanYouTubeColumn($pdo);
ensureKomunikasiInternalTanggalColumn($pdo);
ensureInsightAkunMediaSosialTable($pdo);

$stA = $pdo->prepare("SELECT rp.*, w.nama as wilker_nama, c.nama as cat_nama
    FROM rekap_pemberitaan rp
    JOIN wilker w ON w.id=rp.wilker_id
    JOIN categories c ON c.id=rp.category_id
    WHERE MONTH(rp.waktu_unggah) BETWEEN ? AND ? AND YEAR(rp.waktu_unggah)=?
    ORDER BY rp.waktu_unggah ASC, rp.id ASC");
$stA->execute([$month, $monthEnd, $year]); $dataA = $stA->fetchAll();

$stB = $pdo->prepare("SELECT * FROM ucapan WHERE MONTH(waktu_unggah) BETWEEN ? AND ? AND YEAR(waktu_unggah)=? ORDER BY waktu_unggah ASC, id ASC");
$stB->execute([$month, $monthEnd, $year]); $dataB = $stB->fetchAll();

$stC = $pdo->prepare("SELECT * FROM produk_kehumasan WHERE MONTH(waktu) BETWEEN ? AND ? AND YEAR(waktu)=? ORDER BY waktu ASC, id ASC");
$stC->execute([$month, $monthEnd, $year]); $dataC = $stC->fetchAll();

$stD = $pdo->prepare(
    "SELECT * FROM komunikasi_internal
     WHERE MONTH(tanggal_kegiatan) BETWEEN ? AND ? AND YEAR(tanggal_kegiatan)=?
     ORDER BY tanggal_kegiatan ASC, id ASC"
);
$stD->execute([$month, $monthEnd, $year]);
$dataD = $stD->fetchAll();
$stE = $pdo->prepare(
    "SELECT * FROM insight_akun_media_sosial
     WHERE MONTH(tanggal_kegiatan) BETWEEN ? AND ? AND YEAR(tanggal_kegiatan)=?
     ORDER BY tanggal_kegiatan ASC, id ASC"
);
$stE->execute([$month, $monthEnd, $year]);
$dataE = $stE->fetchAll();

$printer = currentUser()['nama'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Laporan Publikasi <?= htmlspecialchars($monthName, ENT_QUOTES, 'UTF-8') ?> <?= $year ?></title>
<style>
    @import url('https://fonts.googleapis.com/css2?family=Times+New+Roman&display=swap');

    * { box-sizing: border-box; margin: 0; padding: 0; }

    body {
        font-family: 'Times New Roman', Times, serif;
        font-size: 11pt;
        color: #000;
        background: #fff;
        padding: 20px 36px;
    }

    /* ── Print toolbar (tidak ikut dicetak) ── */
    .print-toolbar {
        position: fixed;
        top: 0; left: 0; right: 0;
        background: #1e3a5f;
        color: #fff;
        padding: 10px 20px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        z-index: 999;
        box-shadow: 0 2px 8px rgba(0,0,0,0.3);
        font-family: 'Segoe UI', sans-serif;
        font-size: 13px;
    }
    .print-toolbar .toolbar-title { font-weight: 600; }
    .print-toolbar .toolbar-actions { display: flex; gap: 10px; }
    .btn-print {
        background: #22c55e; color: #fff; border: none;
        padding: 8px 20px; border-radius: 6px; font-size: 13px;
        font-weight: 600; cursor: pointer; display: flex; align-items: center; gap: 6px;
    }
    .btn-print:hover { background: #16a34a; }
    .btn-close-print {
        background: rgba(255,255,255,0.15); color: #fff; border: 1px solid rgba(255,255,255,0.3);
        padding: 8px 16px; border-radius: 6px; font-size: 13px;
        font-weight: 500; cursor: pointer; text-decoration: none;
        display: flex; align-items: center; gap: 6px;
    }
    .btn-close-print:hover { background: rgba(255,255,255,0.25); color: #fff; }

    /* ── Print content ── */
    .print-content {
        width: 100%;
        margin: 64px 0 30px;
        padding: 16px 24px 0;
    }

    /* Header laporan */
    .laporan-header {
        text-align: center;
        margin-bottom: 20px;
        border-bottom: 2px solid #000;
        padding-bottom: 12px;
    }
    .laporan-header h1 {
        font-size: 13pt;
        font-weight: bold;
        text-transform: uppercase;
        letter-spacing: 0.03em;
    }
    .laporan-header h2 {
        font-size: 13pt;
        font-weight: bold;
        margin-top: 4px;
    }
    .laporan-header p {
        font-size: 11pt;
        margin-top: 4px;
    }

    /* Section header */
    .section-title {
        font-size: 11pt;
        font-weight: 700 !important;
        background: #dce5eb;
        color: #263746;
        padding: 5px 10px;
        margin: 18px 0 0;
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
    }

    /* Tables */
    table {
        width: 100%;
        border-collapse: collapse;
        table-layout: fixed;
        font-family: Arial, sans-serif;
        font-size: 11pt;
        font-weight: normal;
        color: #000;
        margin-bottom: 4px;
    }
    thead th {
        background: #e8edf0;
        color: #263746;
        font-weight: bold;
        text-align: center;
        padding: 5px 6px;
        border: 1px solid #334;
        font-size: 11pt;
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
    }
    tbody tr td:nth-child(2) {
        background: #f0f3f4;
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
    }
    tbody td {
        padding: 4px;
        border: 1px solid #aaa;
        vertical-align: middle;
        font-family: Arial, sans-serif;
        font-size: 11pt;
        font-weight: normal;
        color: #000;
    }
    table a { display: block; color: #0000ee; font-weight: normal; text-align: left; text-decoration: underline; overflow-wrap: anywhere; }
    .photo-cell { text-align: center; }
    .photo-cell img { display: block; width: 140px; height: 140px; object-fit: contain; margin: 0 auto; }
    .photo-cell img.portrait { width: 22mm; height: 30mm; object-fit: fill; }
    thead { display: table-header-group; }
    tr { break-inside: avoid; page-break-inside: avoid; }
    .section-title { break-after: avoid; page-break-after: avoid; }
    tbody tr:nth-child(even) td { background: #f5f7fa; }
    .text-center { text-align: center; }
    /* Footer */
    .print-footer {
        margin-top: 24px;
        text-align: right;
        font-size: 9.5pt;
        color: #555;
        border-top: 1px solid #ccc;
        padding-top: 8px;
        font-style: italic;
    }

    /* ── @media print — sembunyikan toolbar ── */
    @media print {
        .print-toolbar { display: none !important; }
        .print-content { margin: 0; padding: 1.5cm 1cm; }
        body { padding: 0; }
        @page { size: A4 landscape; margin: 1.5cm 1cm; }
    }
</style>
</head>
<body>

<!-- Toolbar (tidak dicetak) -->
<div class="print-toolbar">
    <div class="toolbar-title">
        📄 Preview Cetak — Laporan Publikasi Berita <?= $monthName ?> <?= $year ?>
    </div>
    <div class="toolbar-actions">
        <button class="btn-print" onclick="window.print()">🖨️ Cetak Sekarang</button>
        <a class="btn-close-print" href="javascript:window.close()">✕ Tutup</a>
    </div>
</div>

<!-- Konten yang dicetak -->
<div class="print-content">

    <div class="laporan-header">
        <h1>LAPORAN PUBLIKASI BERITA</h1>
        <h2><?= strtoupper(APP_INSTANSI) ?></h2>
        <p>Periode: <?= $monthName ?> <?= $year ?></p>
    </div>

    <!-- A: Rekap Pemberitaan -->
    <div class="section-title">A. REKAP PEMBERITAAN</div>
    <table class="news-report-table">
        <thead>
            <tr>
                <th style="width:5%">No</th>
                <th style="width:22%">Judul Berita</th>
                <th style="width:11%">Waktu Unggah</th>
                <th style="width:14%">Link IG</th>
                <th style="width:14%">Link FB</th>
                <th style="width:14%">Link Website</th>
                <th style="width:10%">Wilker</th>
                <th style="width:10%">Kategori</th>
            </tr>
        </thead>
        <tbody>
        <?php if (empty($dataA)): ?>
            <tr><td class="text-center">-</td><td class="text-center">-</td><td class="text-center">-</td><td class="text-center">-</td><td class="text-center">-</td><td class="text-center">-</td><td class="text-center">-</td><td class="text-center">-</td></tr>
        <?php else: ?>
            <?php foreach ($dataA as $i => $r): ?>
            <tr>
                <td class="text-center"><?= $i+1 ?></td>
                <td><?= htmlspecialchars($r['judul_berita']) ?></td>
                <td class="text-center"><?= date('d/m/Y', strtotime($r['waktu_unggah'])) ?></td>
                <td class="text-center"><?= $r['link_ig'] ? '<a href="'.htmlspecialchars($r['link_ig'], ENT_QUOTES, 'UTF-8').'">'.htmlspecialchars($r['link_ig'], ENT_QUOTES, 'UTF-8').'</a>' : '-' ?></td>
                <td class="text-center"><?= $r['link_fb'] ? '<a href="'.htmlspecialchars($r['link_fb'], ENT_QUOTES, 'UTF-8').'">'.htmlspecialchars($r['link_fb'], ENT_QUOTES, 'UTF-8').'</a>' : '-' ?></td>
                <td class="text-center"><?= $r['link_website'] ? '<a href="'.htmlspecialchars($r['link_website'], ENT_QUOTES, 'UTF-8').'">'.htmlspecialchars($r['link_website'], ENT_QUOTES, 'UTF-8').'</a>' : '-' ?></td>
                <td class="text-center"><?= htmlspecialchars($r['wilker_nama']) ?></td>
                <td class="text-center"><?= htmlspecialchars($r['cat_nama']) ?></td>
            </tr>
            <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
    </table>

    <!-- B: Ucapan -->
    <div class="section-title">B. UCAPAN SELAMAT DAN HARI BESAR</div>
    <table class="report-table-b">
        <thead>
            <tr>
                <th style="width:5%">No</th>
                <th style="width:35%">Judul Konten</th>
                <th style="width:12%">Waktu Unggah</th>
                <th style="width:16%">Link IG</th>
                <th style="width:16%">Link FB</th>
                <th style="width:16%">Link TikTok</th>
            </tr>
        </thead>
        <tbody>
        <?php if (empty($dataB)): ?>
            <tr><td class="text-center">-</td><td class="text-center">-</td><td class="text-center">-</td><td class="text-center">-</td><td class="text-center">-</td><td class="text-center">-</td></tr>
        <?php else: ?>
            <?php foreach ($dataB as $i => $r): ?>
            <tr>
                <td class="text-center"><?= $i+1 ?></td>
                <td><?= htmlspecialchars($r['judul_konten']) ?></td>
                <td class="text-center"><?= date('d/m/Y', strtotime($r['waktu_unggah'])) ?></td>
                <td class="text-center"><?= $r['link_ig']     ? '<a href="'.htmlspecialchars($r['link_ig'], ENT_QUOTES, 'UTF-8').'">'.htmlspecialchars($r['link_ig'], ENT_QUOTES, 'UTF-8').'</a>'         : '-' ?></td>
                <td class="text-center"><?= $r['link_fb']     ? '<a href="'.htmlspecialchars($r['link_fb'], ENT_QUOTES, 'UTF-8').'">'.htmlspecialchars($r['link_fb'], ENT_QUOTES, 'UTF-8').'</a>'         : '-' ?></td>
                <td class="text-center"><?= $r['link_tiktok'] ? '<a href="'.htmlspecialchars($r['link_tiktok'], ENT_QUOTES, 'UTF-8').'">'.htmlspecialchars($r['link_tiktok'], ENT_QUOTES, 'UTF-8').'</a>' : '-' ?></td>
            </tr>
            <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
    </table>

    <!-- C: Produk Kehumasan -->
    <div class="section-title">C. PRODUK KEHUMASAN</div>
    <table class="report-table-c">
        <thead>
            <tr>
                <th style="width:4%">No</th>
                <th style="width:18%">Judul Kegiatan</th>
                <th style="width:9%">Waktu</th>
                <th style="width:18%">Hasil Kegiatan</th>
                <th style="width:12.75%">Link IG</th>
                <th style="width:12.75%">Link FB</th>
                <th style="width:12.75%">Link TikTok</th>
                <th style="width:12.75%">Link YouTube</th>
            </tr>
        </thead>
        <tbody>
        <?php if (empty($dataC)): ?>
            <tr><td class="text-center">-</td><td class="text-center">-</td><td class="text-center">-</td><td class="text-center">-</td><td class="text-center">-</td><td class="text-center">-</td><td class="text-center">-</td><td class="text-center">-</td></tr>
        <?php else: ?>
            <?php foreach ($dataC as $i => $r): ?>
            <tr>
                <td class="text-center"><?= $i+1 ?></td>
                <td><?= htmlspecialchars($r['judul_kegiatan']) ?></td>
                <td class="text-center"><?= date('d/m/Y', strtotime($r['waktu'])) ?></td>
                <td class="photo-cell"><?= $r['hasil_kegiatan_foto'] ? '<a href="'.htmlspecialchars(UPLOAD_URL . $r['hasil_kegiatan_foto'], ENT_QUOTES, 'UTF-8').'" target="_blank"><img class="'.(isUploadedImagePortrait($r['hasil_kegiatan_foto']) ? 'portrait' : 'landscape').'" src="'.htmlspecialchars(UPLOAD_URL . $r['hasil_kegiatan_foto'], ENT_QUOTES, 'UTF-8').'" alt="Foto kegiatan"></a>' : '-' ?></td>
                <td class="text-center"><?= $r['link_ig']     ? '<a href="'.htmlspecialchars($r['link_ig'], ENT_QUOTES, 'UTF-8').'">'.htmlspecialchars($r['link_ig'], ENT_QUOTES, 'UTF-8').'</a>'         : '-' ?></td>
                <td class="text-center"><?= $r['link_fb']     ? '<a href="'.htmlspecialchars($r['link_fb'], ENT_QUOTES, 'UTF-8').'">'.htmlspecialchars($r['link_fb'], ENT_QUOTES, 'UTF-8').'</a>'         : '-' ?></td>
                <td class="text-center"><?= $r['link_tiktok'] ? '<a href="'.htmlspecialchars($r['link_tiktok'], ENT_QUOTES, 'UTF-8').'">'.htmlspecialchars($r['link_tiktok'], ENT_QUOTES, 'UTF-8').'</a>' : '-' ?></td>
                <td class="text-center"><?= $r['link_youtube'] ? '<a href="'.htmlspecialchars($r['link_youtube'], ENT_QUOTES, 'UTF-8').'">'.htmlspecialchars($r['link_youtube'], ENT_QUOTES, 'UTF-8').'</a>' : '-' ?></td>
            </tr>
            <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
    </table>

    <!-- D: Komunikasi Internal -->
    <div class="section-title">D. PRODUK KOMUNIKASI INTERNAL</div>
    <table class="report-table-d">
        <thead>
            <tr>
                <th style="width:5%">No</th>
                <th style="width:45%">Judul Kegiatan</th>
                <th style="width:10%">Jumlah</th>
                <th style="width:40%">Link Hasil Kegiatan</th>
            </tr>
        </thead>
        <tbody>
        <?php if (empty($dataD)): ?>
            <tr><td class="text-center">-</td><td class="text-center">-</td><td class="text-center">-</td><td class="text-center">-</td></tr>
        <?php else: ?>
            <?php foreach ($dataD as $i => $r): ?>
            <tr>
                <td class="text-center"><?= $i+1 ?></td>
                <td><?= htmlspecialchars($r['judul_kegiatan']) ?></td>
                <td class="text-center"><?= (int)$r['jumlah'] === 0 ? '-' : (int)$r['jumlah'] ?></td>
                <td class="text-center"><?= $r['link_hasil_kegiatan'] ? '<a href="'.htmlspecialchars($r['link_hasil_kegiatan'], ENT_QUOTES, 'UTF-8').'">'.htmlspecialchars($r['link_hasil_kegiatan'], ENT_QUOTES, 'UTF-8').'</a>' : '-' ?></td>
            </tr>
            <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
    </table>

    <div class="section-title">E. INSIGHT AKUN MEDIA SOSIAL</div>
    <table class="report-table-d">
        <thead>
            <tr>
                <th style="width:5%">No</th>
                <th style="width:35%">Platform</th>
                <th style="width:15%">Jumlah</th>
                <th style="width:45%">Hasil Kegiatan</th>
            </tr>
        </thead>
        <tbody>
        <?php if (empty($dataE)): ?>
            <tr><td class="text-center">-</td><td class="text-center">-</td><td class="text-center">-</td><td class="text-center">-</td></tr>
        <?php else: ?>
            <?php foreach ($dataE as $i => $r): ?>
            <tr>
                <td class="text-center"><?= $i + 1 ?></td>
                <td><?= htmlspecialchars($r['platform']) ?></td>
                <td class="text-center"><?= (int)$r['jumlah'] === 0 ? '-' : (int)$r['jumlah'] ?></td>
                <td class="text-center"><?= $r['link_hasil_kegiatan'] ? '<a href="'.htmlspecialchars($r['link_hasil_kegiatan'], ENT_QUOTES, 'UTF-8').'">'.htmlspecialchars($r['link_hasil_kegiatan'], ENT_QUOTES, 'UTF-8').'</a>' : '-' ?></td>
            </tr>
            <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
    </table>

    <div class="print-footer">
        Dicetak oleh: <?= htmlspecialchars($printer) ?> &nbsp;|&nbsp;
        <?= date('d F Y, H:i') ?> WIB &nbsp;|&nbsp;
        <?= APP_NAME ?>
    </div>

</div><!-- /print-content -->

</body>
</html>
