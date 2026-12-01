<?php
// export/print_monitoring_media.php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
requireLogin();

$month     = (int)($_GET['month'] ?? date('n'));
$monthEnd  = (int)($_GET['month_end'] ?? $month);
$year      = (int)($_GET['year']  ?? date('Y'));
if ($month < 1 || $month > 12) $month = date('n');
if ($monthEnd < 1 || $monthEnd > 12) $monthEnd = $month;
if ($monthEnd < $month) { $tmp = $month; $month = $monthEnd; $monthEnd = $tmp; }
$monthName = ($month === $monthEnd) ? MONTHS_ID[$month] : (MONTHS_ID[$month] . ' - ' . MONTHS_ID[$monthEnd]);

$pdo = getDB();

// A: Rekap Media Monitoring
$stmtA = $pdo->prepare(
    "SELECT mm.*, COALESCE(u.nama, 'Pengguna dihapus') as creator_nama FROM media_monitoring mm
     LEFT JOIN users u ON u.id = mm.created_by
     WHERE MONTH(mm.waktu_unggah) BETWEEN ? AND ? AND YEAR(mm.waktu_unggah)=?
     ORDER BY mm.waktu_unggah ASC, mm.id ASC"
);
$stmtA->execute([$month, $monthEnd, $year]);
$dataA = $stmtA->fetchAll();

// B: Analisis Isu Eksternal
$stmtB = $pdo->prepare(
    "SELECT ai.*, COALESCE(u.nama, 'Pengguna dihapus') as creator_nama FROM analisis_isu ai
     LEFT JOIN users u ON u.id = ai.created_by
     WHERE MONTH(ai.waktu_unggah) BETWEEN ? AND ? AND YEAR(ai.waktu_unggah)=?
     ORDER BY ai.waktu_unggah ASC, ai.id ASC"
);
$stmtB->execute([$month, $monthEnd, $year]);
$dataB = $stmtB->fetchAll();

$jenisMed = [
    'internasional' => 'Internasional',
    'nasional'      => 'Nasional',
    'lokal'         => 'Lokal',
    'radio'         => 'Radio',
];
$jenisPub = [
    'online'   => 'Online',
    'cetak'    => 'Cetak',
    'radio'    => 'Radio',
    'televisi' => 'Televisi',
    'youtube'  => 'YouTube',
];

$printer = currentUser()['nama'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Cetak — Media Eksternal <?= $monthName ?> <?= $year ?></title>
<style>
    * { box-sizing: border-box; margin: 0; padding: 0; }

    body {
        font-family: 'Times New Roman', Times, serif;
        font-size: 11pt;
        color: #000;
        background: #fff;
        padding: 20px 36px;
    }

    /* ── Toolbar (tidak dicetak) ── */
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
    .toolbar-actions { display: flex; gap: 10px; }
    .btn-print {
        background: #22c55e; color: #fff; border: none;
        padding: 8px 20px; border-radius: 6px; font-size: 13px;
        font-weight: 600; cursor: pointer; display: flex; align-items: center; gap: 6px;
    }
    .btn-print:hover { background: #16a34a; }
    .btn-close-print {
        background: rgba(255,255,255,0.15); color: #fff;
        border: 1px solid rgba(255,255,255,0.3);
        padding: 8px 16px; border-radius: 6px; font-size: 13px;
        font-weight: 500; cursor: pointer; text-decoration: none;
        display: flex; align-items: center; gap: 6px;
    }
    .btn-close-print:hover { background: rgba(255,255,255,0.25); color: #fff; }

    /* ── Konten ── */
    .print-content { width: 100%; margin: 64px 0 30px; padding: 16px 24px 0; }

    .laporan-header {
        text-align: center;
        margin-bottom: 20px;
        border-bottom: 2px solid #000;
        padding-bottom: 12px;
    }
    .laporan-header h1 { font-size: 14pt; font-weight: bold; text-transform: uppercase; letter-spacing: 0.03em; }
    .laporan-header h2 { font-size: 12pt; font-weight: bold; margin-top: 4px; }
    .laporan-header p  { font-size: 11pt; margin-top: 4px; }

    .section-title {
        font-size: 11pt;
        font-weight: 700 !important;
        background: #dce5eb;
        color: #263746;
        padding: 5px 10px;
        margin: 18px 0 0;
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
        break-after: avoid;
        page-break-after: avoid;
    }

    .evidence-img {
        display: block;
        max-width: 45mm;
        max-height: 30mm;
        object-fit: contain;
        margin: auto;
    }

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
    tbody td {
        padding: 4px 6px;
        border: 1px solid #aaa;
        vertical-align: middle;
        font-family: Arial, sans-serif;
        font-size: 11pt;
        font-weight: normal;
        color: #000;
    }
    tbody tr:nth-child(even) td { background: #f5f7fa; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    table a { display: block; color: #0000ee; font-weight: normal; text-align: left; text-decoration: underline; overflow-wrap: anywhere; }
    thead { display: table-header-group; }
    tr { break-inside: avoid; page-break-inside: avoid; }
    .text-center { text-align: center; }
    .print-footer {
        margin-top: 24px; text-align: right; font-size: 9.5pt;
        color: #555; border-top: 1px solid #ccc;
        padding-top: 8px; font-style: italic;
    }

    @media print {
        .print-toolbar { display: none !important; }
        .print-content { margin: 0; padding: 1.5cm 1cm; }
        body { padding: 0; }
        @page { size: A4 landscape; margin: 1.5cm 1cm; }
    }
</style>
</head>
<body>

<!-- Toolbar -->
<div class="print-toolbar">
    <div class="toolbar-title">📄 Preview Cetak — Media Eksternal <?= $monthName ?> <?= $year ?></div>
    <div class="toolbar-actions">
        <button class="btn-print" onclick="window.print()">🖨️ Cetak Sekarang</button>
        <a class="btn-close-print" href="javascript:window.close()">✕ Tutup</a>
    </div>
</div>

<div class="print-content">

    <div class="laporan-header">
        <h1><?= strtoupper(APP_INSTANSI) ?></h1>
        <h2>LAPORAN MEDIA EKSTERNAL DAN ANALISIS ISU EKSTERNAL</h2>
        <p>Periode: <?= $monthName ?> <?= $year ?></p>
    </div>

    <!-- A: Rekap Media Eksternal -->
    <div class="section-title">A. REKAP MEDIA EKSTERNAL</div>
    <table>
        <thead>
            <tr>
                <th style="width:4%">No</th>
                <th style="width:28%">Judul Berita</th>
                <th style="width:9%">Waktu Unggah</th>
                <th style="width:10%">Jenis Media</th>
                <th style="width:10%">Jenis Publikasi</th>
                <th style="width:39%">Media Eksternal (Link / Screenshot)</th>
            </tr>
        </thead>
        <tbody>
        <?php if (empty($dataA)): ?>
            <tr><td class="text-center">-</td><td class="text-center">-</td><td class="text-center">-</td><td class="text-center">-</td><td class="text-center">-</td><td class="text-center">-</td></tr>
        <?php else: foreach ($dataA as $i => $row): ?>
            <tr>
                <td class="text-center"><?= $i + 1 ?></td>
                <td><?= htmlspecialchars($row['judul_berita']) ?></td>
                <td class="text-center"><?= date('d/m/Y', strtotime($row['waktu_unggah'])) ?></td>
                <td class="text-center">
                    <?php if (in_array($row['jenis_publikasi'], ['televisi', 'youtube'], true)): ?>
                        -
                    <?php else: ?>
                        <?= htmlspecialchars($jenisMed[$row['jenis_media']] ?? $row['jenis_media']) ?>
                    <?php endif; ?>
                </td>
                <td class="text-center"><?= htmlspecialchars($jenisPub[$row['jenis_publikasi']] ?? $row['jenis_publikasi']) ?></td>
                <td class="text-center">
                    <?php if (!empty($row['bukti_link'])): ?>
                        <a href="<?= htmlspecialchars($row['bukti_link'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($row['bukti_link'], ENT_QUOTES, 'UTF-8') ?></a>
                    <?php endif; ?>
                    <?php if (!empty($row['bukti_gambar'])): ?>
                        <img src="<?= UPLOAD_URL . htmlspecialchars($row['bukti_gambar'], ENT_QUOTES, 'UTF-8') ?>" class="evidence-img" alt="Screenshot media monitoring">
                    <?php endif; ?>
                    <?php if (empty($row['bukti_link']) && empty($row['bukti_gambar'])): ?>-<?php endif; ?>
                </td>
            </tr>
        <?php endforeach; endif; ?>
        </tbody>
    </table>

    <!-- B: Analisis Isu Eksternal -->
    <div class="section-title">B. ANALISIS ISU EKSTERNAL</div>
    <table>
        <thead>
            <tr>
                <th style="width:4%">No</th>
                <th style="width:35%">Topik / Isu</th>
                <th style="width:9%">Waktu Unggah</th>
                <th style="width:17%">Media Eksternal (Link / Screenshot)</th>
                <th style="width:35%">Keterangan</th>
            </tr>
        </thead>
        <tbody>
        <?php if (empty($dataB)): ?>
            <tr><td class="text-center">-</td><td class="text-center">-</td><td class="text-center">-</td><td class="text-center">-</td><td class="text-center">-</td></tr>
        <?php else: foreach ($dataB as $i => $row): ?>
            <tr>
                <td class="text-center"><?= $i + 1 ?></td>
                <td><?= htmlspecialchars($row['topik']) ?></td>
                <td class="text-center"><?= date('d/m/Y', strtotime($row['waktu_unggah'])) ?></td>
                <td class="text-center">
                    <?php if ($row['bukti_type'] === 'link' && $row['bukti_link']): ?>
                        <a href="<?= htmlspecialchars($row['bukti_link'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($row['bukti_link'], ENT_QUOTES, 'UTF-8') ?></a>
                    <?php elseif ($row['bukti_type'] === 'gambar' && $row['bukti_gambar']): ?>
                        [Screenshot tersedia]
                    <?php else: ?>
                        -
                    <?php endif; ?>
                </td>
                <td<?= empty($row['keterangan']) ? ' class="text-center"' : '' ?>><?= !empty($row['keterangan']) ? htmlspecialchars($row['keterangan']) : '-' ?></td>
            </tr>
        <?php endforeach; endif; ?>
        </tbody>
    </table>

    <div class="print-footer">
        Dicetak oleh: <?= htmlspecialchars($printer) ?> &nbsp;|&nbsp;
        <?= date('d F Y, H:i') ?> WIB &nbsp;|&nbsp;
        <?= APP_NAME ?>
    </div>

</div>

</body>
</html>
