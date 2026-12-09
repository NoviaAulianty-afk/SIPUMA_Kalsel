<?php
// export/print_laporan_rekapitulasi.php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/rekapitulasi_helper.php';
requireLogin();

$month    = (int)($_GET['month'] ?? 1);
$monthEnd = (int)($_GET['month_end'] ?? 12);
$year     = (int)($_GET['year'] ?? date('Y'));
if ($month < 1 || $month > 12) $month = 1;
if ($monthEnd < 1 || $monthEnd > 12) $monthEnd = 12;
if ($monthEnd < $month) {
    $tmp = $month;
    $month = $monthEnd;
    $monthEnd = $tmp;
}

$periodeLabel = ($month === 1 && $monthEnd === 12)
    ? 'Januari - Desember ' . $year
    : (($month === $monthEnd)
        ? (MONTHS_ID[$month] ?? '') . ' ' . $year
        : (MONTHS_ID[$month] ?? '') . ' - ' . (MONTHS_ID[$monthEnd] ?? '') . ' ' . $year);

$pdo = getDB();
$rekapData = getLaporanRekapitulasiData($pdo, $year, $month, $monthEnd, isPimpinan());
$printer = currentUser()['nama'] ?? '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Laporan Rekapitulasi &amp; Analisis Publikasi <?= htmlspecialchars($periodeLabel, ENT_QUOTES, 'UTF-8') ?></title>
<style>
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body, input, button, table, th, td {
        font-family: Arial, sans-serif;
    }
    body {
        font-size: 10pt;
        color: #111;
        background: #e5e7eb;
        padding: 58px 0 24px;
    }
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
        box-shadow: 0 2px 8px rgba(0,0,0,0.25);
        font-size: 13px;
    }
    .toolbar-title { font-weight: 600; }
    .toolbar-actions { display: flex; gap: 10px; }
    .btn-print {
        background: #22c55e; color: #fff; border: none;
        padding: 8px 18px; border-radius: 6px; font-size: 13px;
        font-weight: 600; cursor: pointer;
    }
    .btn-print:hover { background: #16a34a; }
    .btn-close-print {
        background: rgba(255,255,255,0.15); color: #fff;
        border: 1px solid rgba(255,255,255,0.3);
        padding: 8px 14px; border-radius: 6px; font-size: 13px;
        cursor: pointer; text-decoration: none;
    }
    .sheet {
        width: 210mm;
        min-height: 297mm;
        margin: 0 auto;
        background: #fff;
        padding: 14mm 16mm;
        box-shadow: 0 4px 18px rgba(0,0,0,0.12);
    }
    .kop {
        display: flex;
        align-items: center;
        gap: 10px;
        border-bottom: 3px double #111;
        padding-bottom: 6px;
        margin-bottom: 8px;
    }
    .kop-logo {
        width: 58px;
        height: 58px;
        object-fit: contain;
        flex-shrink: 0;
    }
    .kop-text {
        flex: 1;
        text-align: center;
        line-height: 1.25;
    }
    .kop-ministry { font-size: 11pt; font-weight: 700; text-transform: uppercase; }
    .kop-unit { font-size: 10.5pt; font-weight: 700; text-transform: uppercase; }
    .kop-addr { font-size: 8pt; margin-top: 1px; }
    .doc-title {
        text-align: center;
        margin-bottom: 8px;
    }
    .doc-title h1 {
        font-size: 11.5pt;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.4px;
        color: #1e3a5f;
    }
    .doc-title .doc-sub {
        font-size: 9.5pt;
        margin-top: 2px;
        color: #2563eb;
        font-weight: 600;
    }
    .sec-heading {
        font-size: 9.5pt;
        font-weight: 700;
        margin: 8px 0 4px;
        color: #1e3a5f;
        border-left: 4px solid #2563eb;
        padding-left: 7px;
    }
    table.rep-table {
        width: 100%;
        border-collapse: collapse;
        margin-bottom: 6px;
        font-size: 8.5pt;
    }
    table.rep-table th,
    table.rep-table td {
        border: 1px solid #222;
        padding: 3px 5px;
        vertical-align: middle;
    }
    table.rep-table th {
        background: #1e3a5f;
        color: #fff;
        font-weight: 700;
        text-align: center;
    }
    .text-center { text-align: center; }
    .text-end { text-align: right; }
    .fw-bold { font-weight: 700; }
    .row-total { background: #eff6ff; color: #1e3a5f; font-weight: 700; }
    .two-col {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 12px;
        margin-top: 4px;
    }
    .signature-wrap {
        width: 86mm;
        margin: 0 0 0 auto;
        padding-top: 8mm;
        text-align: center;
        font-size: 9.5pt;
        line-height: 1.4;
        break-inside: avoid;
        page-break-inside: avoid;
    }
    .sig-space { height: 22mm; }
    .sig-line { border-bottom: 1px solid #111; margin-bottom: 3px; }
    .sig-input {
        border: 0;
        border-bottom: 1px dashed #94a3b8;
        background: transparent;
        font-family: Arial, sans-serif;
        font-size: 10pt;
        color: #111;
        text-align: center;
        outline: none;
        padding: 1px 4px;
    }
    .sig-input:focus {
        background: rgba(37, 99, 235, 0.06);
        border-bottom-color: #2563eb;
    }
    .sig-date { width: 42mm; }
    .sig-role { width: 100%; }
    .sig-name { width: 100%; font-weight: 700; border-bottom: 0; }
    @media print {
        @page { size: A4 portrait; margin: 8mm 10mm; }
        body { background: #fff; padding: 0; }
        .print-toolbar { display: none !important; }
        .sheet {
            width: 100%;
            min-height: 0;
            margin: 0;
            padding: 0;
            box-shadow: none;
        }
        .sig-input { border-bottom-color: transparent; }
        .sig-input::placeholder { color: transparent; }
        .doc-title h1, .doc-title .doc-sub, .sec-heading, table.rep-table th, .row-total {
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
    }
</style>
</head>
<body>

<div class="print-toolbar">
    <div class="toolbar-title">Pratinjau Cetak &mdash; Laporan Rekapitulasi &amp; Analisis Publikasi (<?= htmlspecialchars($periodeLabel) ?>)</div>
    <div class="toolbar-actions">
        <button type="button" class="btn-print" onclick="window.print()">Cetak</button>
        <a href="<?= BASE_URL ?>/pages/laporan_rekapitulasi.php" onclick="if (window.history.length > 1) { window.history.back(); return false; }" class="btn-close-print">&larr; Kembali</a>
    </div>
</div>

<div class="sheet">
    <div class="kop">
        <img src="<?= BASE_URL ?>/assets/logo_bkhit.png" alt="Logo BKHIT Kalsel" class="kop-logo" onerror="this.style.display='none'">
        <div class="kop-text">
            <div class="kop-ministry">BADAN KARANTINA INDONESIA</div>
            <div class="kop-unit">BALAI KARANTINA HEWAN, IKAN, DAN TUMBUHAN KALIMANTAN SELATAN</div>
            <div class="kop-addr">Jl. Mayjend Sutoyo S. No. 1134 Banjarmasin 70118 &bull; Telp. (0511) 3361334, 3353980</div>
            <div class="kop-addr">Email: karantinaselatan@karantinaindonesia.go.id &bull; Website: https://karantinaselatan.karantinaindonesia.go.id</div>
        </div>
    </div>

    <div class="doc-title">
        <h1>LAPORAN REKAPITULASI &amp; ANALISIS PUBLIKASI</h1>
        <div class="doc-sub">Periode: <?= htmlspecialchars($periodeLabel) ?></div>
    </div>

    <div class="sec-heading">A. Matriks Wilayah Kerja &times; Kategori Berita</div>
    <table class="rep-table">
        <thead>
            <tr>
                <th style="width:28px">No</th>
                <th style="text-align:left">Wilayah Kerja</th>
                <?php foreach ($rekapData['categories'] as $cat): ?>
                <th><?= htmlspecialchars($cat['nama']) ?></th>
                <?php endforeach; ?>
                <th>Total</th>
                <th>Persentase</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($rekapData['matrix_rows'])): ?>
            <tr><td colspan="<?= 4 + count($rekapData['categories']) ?>" class="text-center">Belum ada data wilayah kerja aktif.</td></tr>
            <?php else: ?>
            <?php foreach ($rekapData['matrix_rows'] as $idx => $wRow): ?>
            <tr>
                <td class="text-center"><?= $idx + 1 ?></td>
                <td class="fw-bold"><?= htmlspecialchars($wRow['nama']) ?></td>
                <?php foreach ($rekapData['categories'] as $cat): $cid = (int)$cat['id']; ?>
                <td class="text-center"><?= $wRow['categories'][$cid] ? number_format($wRow['categories'][$cid]) : '-' ?></td>
                <?php endforeach; ?>
                <td class="text-center fw-bold"><?= number_format($wRow['total']) ?></td>
                <td class="text-center"><?= number_format($wRow['pct'], 1) ?>%</td>
            </tr>
            <?php endforeach; ?>
            <tr class="row-total">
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

    <div class="sec-heading">B. Rekapitulasi Bulanan Lintas Semua Modul</div>
    <table class="rep-table">
        <thead>
            <tr>
                <th style="width:28px">No</th>
                <th style="text-align:left">Bulan</th>
                <th>Berita</th>
                <th>Ucapan</th>
                <th>Produk Kehumasan</th>
                <th>Kom. Internal</th>
                <th>Rilis</th>
                <th>Media Eksternal</th>
                <th>Luar Ruangan</th>
                <th>Kegiatan</th>
                <th>Total</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($rekapData['monthly'] as $i => $mRow): ?>
            <tr>
                <td class="text-center"><?= $i + 1 ?></td>
                <td class="fw-bold"><?= htmlspecialchars($mRow['nama']) ?></td>
                <td class="text-center"><?= $mRow['berita'] ?: '-' ?></td>
                <td class="text-center"><?= $mRow['ucapan'] ?: '-' ?></td>
                <td class="text-center"><?= $mRow['kehumasan'] ?: '-' ?></td>
                <td class="text-center"><?= $mRow['internal'] ?: '-' ?></td>
                <td class="text-center"><?= $mRow['rilis'] ?: '-' ?></td>
                <td class="text-center"><?= $mRow['monitoring'] ?: '-' ?></td>
                <td class="text-center"><?= $mRow['luar'] ?: '-' ?></td>
                <td class="text-center"><?= $mRow['kegiatan'] ?: '-' ?></td>
                <td class="text-center fw-bold"><?= number_format($mRow['total']) ?></td>
            </tr>
            <?php endforeach; ?>
            <tr class="row-total">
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

    <div class="sec-heading">C. Sebaran Kanal Publikasi &amp; Komposisi Media Eksternal</div>
    <div class="two-col">
        <table class="rep-table">
            <thead>
                <tr>
                    <th style="width:28px">No</th>
                    <th style="text-align:left">Platform / Kanal Internal</th>
                    <th>Jumlah Tautan</th>
                </tr>
            </thead>
            <tbody>
                <?php $noP = 1; $totalPlat = 0; foreach ($rekapData['platforms'] as $platName => $platVal): $totalPlat += $platVal; ?>
                <tr>
                    <td class="text-center"><?= $noP++ ?></td>
                    <td><?= htmlspecialchars($platName) ?></td>
                    <td class="text-center"><?= number_format($platVal) ?></td>
                </tr>
                <?php endforeach; ?>
                <tr class="row-total">
                    <td colspan="2" class="text-end">Total Tautan</td>
                    <td class="text-center"><?= number_format($totalPlat) ?></td>
                </tr>
            </tbody>
        </table>

        <table class="rep-table">
            <thead>
                <tr>
                    <th style="text-align:left">Jenis Media</th>
                    <th>Jumlah</th>
                    <th style="text-align:left">Jenis Publikasi</th>
                    <th>Jumlah</th>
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

    <div class="signature-wrap">
        Banjarmasin, <input type="text" class="sig-input sig-date" value="<?= date('d') . ' ' . (MONTHS_ID[(int)date('n')] ?? '') . ' ' . date('Y') ?>"><br>
        <input type="text" class="sig-input sig-role" value="Petugas Pengelola Data,">
        <div class="sig-space"></div>
        <div class="sig-line"></div>
        <input type="text" class="sig-input sig-name" placeholder="(Ketik nama penandatangan)">
    </div>
</div>

</body>
</html>
