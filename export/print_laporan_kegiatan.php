<?php
// export/print_laporan_kegiatan.php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/jenis_kegiatan.php';
requireLogin();

$month    = (int)($_GET['month'] ?? date('n'));
$monthEnd = (int)($_GET['month_end'] ?? $month);
$year     = (int)($_GET['year']  ?? date('Y'));
if ($month < 1 || $month > 12) $month = date('n');
if ($monthEnd < 1 || $monthEnd > 12) $monthEnd = $month;
if ($monthEnd < $month) { $tmp = $month; $month = $monthEnd; $monthEnd = $tmp; }
$monthName = ($month === $monthEnd) ? MONTHS_ID[$month] : (MONTHS_ID[$month] . ' - ' . MONTHS_ID[$monthEnd]);

$pdo = getDB();
ensureAgendaKegiatanTable($pdo);
ensureAgendaKegiatanCategoryColumn($pdo);
$kategoriOptions = $pdo->query("SELECT id, nama FROM jenis_kegiatan WHERE parent_id IS NULL ORDER BY id")->fetchAll();
$kategoriFilter = (string)($_GET['kategori_kegiatan_id'] ?? '');
$kategoriIds = array_map('strval', array_column($kategoriOptions, 'id'));
if ($kategoriFilter !== '' && $kategoriFilter !== 'unclassified'
    && (!ctype_digit($kategoriFilter) || !in_array($kategoriFilter, $kategoriIds, true))) {
    $kategoriFilter = '';
}
$kategoriWhere = '';
$kategoriParams = [];
if ($kategoriFilter === 'unclassified') {
    $kategoriWhere = ' AND ak.kategori_kegiatan_id IS NULL';
} elseif ($kategoriFilter !== '') {
    $kategoriWhere = ' AND ak.kategori_kegiatan_id = ?';
    $kategoriParams[] = (int)$kategoriFilter;
}
$kategoriLabel = 'Semua Kategori';
if ($kategoriFilter === 'unclassified') {
    $kategoriLabel = 'Belum Diklasifikasikan';
} elseif ($kategoriFilter !== '') {
    foreach ($kategoriOptions as $kategoriOption) {
        if ((string)$kategoriOption['id'] === $kategoriFilter) {
            $kategoriLabel = $kategoriOption['nama'];
            break;
        }
    }
}

$extraWhere = isPimpinan() ? " AND ak.status_verifikasi = 'disetujui'" : '';
$stmt = $pdo->prepare(
    "SELECT ak.*, jk.nama AS kategori_kegiatan_nama,
            COALESCE(u.nama, 'Pengguna dihapus') AS creator_nama, v.nama AS verifier_nama
     FROM agenda_kegiatan ak
     LEFT JOIN users u ON u.id = ak.created_by
     LEFT JOIN users v ON v.id = ak.verified_by
     LEFT JOIN jenis_kegiatan jk ON jk.id = ak.kategori_kegiatan_id
     WHERE ak.hidden_from_laporan = 0
       AND MONTH(ak.tanggal_kegiatan) BETWEEN ? AND ?
       AND YEAR(ak.tanggal_kegiatan) = ? $extraWhere $kategoriWhere
     ORDER BY ak.tanggal_kegiatan ASC, COALESCE(NULLIF(TRIM(ak.waktu), ''), 'zzz') ASC, ak.id ASC"
);
$stmt->execute(array_merge([$month, $monthEnd, $year], $kategoriParams));
$dataKegiatan = $stmt->fetchAll();

$printer = currentUser()['nama'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Laporan Kegiatan <?= htmlspecialchars($kategoriLabel, ENT_QUOTES, 'UTF-8') ?> <?= htmlspecialchars($monthName, ENT_QUOTES, 'UTF-8') ?> <?= $year ?></title>
<style>
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body {
        font-family: Arial, sans-serif;
        font-size: 10.5pt;
        color: #000;
        background: #fff;
        padding: 20px 36px;
    }

    .print-toolbar {
        position: fixed; top: 0; left: 0; right: 0;
        background: #1e3a5f; color: #fff;
        padding: 10px 20px;
        display: flex; align-items: center; justify-content: space-between;
        z-index: 999; box-shadow: 0 2px 8px rgba(0,0,0,0.3);
        font-family: Arial, sans-serif; font-size: 13px;
    }
    .toolbar-title { font-weight: 600; }
    .toolbar-actions { display: flex; gap: 10px; }
    .btn-print {
        background: #22c55e; color: #fff; border: none;
        padding: 8px 20px; border-radius: 6px; font-size: 13px;
        font-weight: 600; cursor: pointer;
    }
    .btn-print:hover { background: #16a34a; }
    .btn-close-print {
        background: rgba(255,255,255,0.15); color: #fff;
        border: 1px solid rgba(255,255,255,0.3);
        padding: 8px 16px; border-radius: 6px; font-size: 13px;
        cursor: pointer; text-decoration: none;
    }

    .print-content { margin-top: 64px; padding: 16px 24px 0; }
    .laporan-header {
        text-align: center;
        border-bottom: 3px double #000;
        padding-bottom: 10px;
        margin-bottom: 18px;
    }
    .laporan-header h1 { font-size: 13pt; font-weight: bold; text-transform: uppercase; letter-spacing: 0.5px; }
    .laporan-header h2 { font-size: 13pt; font-weight: bold; margin-top: 3px; }
    .laporan-header p  { font-size: 10.5pt; margin-top: 4px; color: #222; }

    table {
        width: 100%; border-collapse: collapse;
        margin-bottom: 18px; font-size: 9.5pt;
        page-break-inside: auto;
    }
    thead { display: table-header-group; }
    tr { page-break-inside: avoid; break-inside: avoid; }
    thead th {
        background: #1e3a5f; color: #fff;
        font-weight: bold; text-align: center;
        padding: 6px 5px; border: 1px solid #333;
    }
    tbody td {
        padding: 5px 6px; border: 1px solid #999;
        vertical-align: middle; word-break: break-word;
    }
    tbody tr:nth-child(even) td { background: #f8fafc; }
    .text-center { text-align: center; }
    .doc-img { max-width: 75px; max-height: 75px; object-fit: cover; border: 1px solid #ccc; display: block; margin: auto; }

    .print-footer {
        margin-top: 18px; text-align: right; font-size: 9.5pt;
        color: #555; border-top: 1px solid #ccc; padding-top: 8px; font-style: italic;
    }
    .verification-detail { display: block; margin-top: 2px; font-size: 8pt; color: #555; }

    @media print {
        .print-toolbar { display: none !important; }
        .print-content { margin: 0; padding: 1.5cm 1cm; }
        body { padding: 0; }
        thead th {
            background: #e2e8f0 !important;
            color: #000 !important;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        @page { size: A4 landscape; margin: 1.5cm 1cm; }
    }
</style>
</head>
<body>

<div class="print-toolbar">
    <div class="toolbar-title">Preview Cetak — Laporan Kegiatan <?= htmlspecialchars($kategoriLabel) ?> <?= $monthName ?> <?= $year ?></div>
    <div class="toolbar-actions">
        <button class="btn-print" onclick="window.print()">Cetak Sekarang</button>
        <a class="btn-close-print" href="<?= BASE_URL ?>/pages/laporan_kegiatan.php" onclick="if (window.history.length > 1) { window.history.back(); return false; }">&larr; Kembali</a>
    </div>
</div>

<div class="print-content">
    <div class="laporan-header">
        <h1>LAPORAN AGENDA KEGIATAN <?= htmlspecialchars(strtoupper($kategoriLabel)) ?></h1>
        <h2><?= strtoupper(APP_INSTANSI) ?></h2>
        <p>Periode: <?= $monthName ?> <?= $year ?><?= isPimpinan() ? ' (Terverifikasi Admin)' : '' ?></p>
    </div>

    <table>
        <thead>
            <tr>
                <th style="width:3%">No</th>
                <th style="width:14%">Nama Kegiatan</th>
                <th style="width:11%">Tanggal &amp; Waktu</th>
                <th style="width:9%">Lokasi</th>
                <th style="width:10%">Kategori Kegiatan</th>
                <th style="width:8%">Jenis</th>
                <th style="width:9%">Peserta</th>
                <th style="width:10%">Dokumentasi</th>
                <th style="width:8%">Keterangan</th>
                <th style="width:9%">Penginput</th>
                <th style="width:9%">Status</th>
            </tr>
        </thead>
        <tbody>
        <?php if (empty($dataKegiatan)): ?>
            <tr><td class="text-center">-</td><td class="text-center">-</td><td class="text-center">-</td><td class="text-center">-</td><td class="text-center">-</td><td class="text-center">-</td><td class="text-center">-</td><td class="text-center">-</td><td class="text-center">-</td><td class="text-center">-</td><td class="text-center">-</td></tr>
        <?php else: foreach ($dataKegiatan as $i => $row): ?>
            <tr>
                <td class="text-center"><?= $i + 1 ?></td>
                <td<?= empty($row['nama_kegiatan']) ? ' class="text-center"' : '' ?>><?= !empty($row['nama_kegiatan']) ? '<strong>'.htmlspecialchars($row['nama_kegiatan']).'</strong>' : '-' ?></td>
                <td class="text-center">
                    <?= date('d/m/Y', strtotime($row['tanggal_kegiatan'])) ?>
                    <?php if (!empty($row['tanggal_selesai']) && $row['tanggal_selesai'] !== $row['tanggal_kegiatan']): ?>
                        <br>s/d <?= date('d/m/Y', strtotime($row['tanggal_selesai'])) ?>
                    <?php endif; ?>
                    <?php if (!empty($row['waktu'])): ?>
                        <br><small><?= htmlspecialchars($row['waktu']) ?></small>
                    <?php endif; ?>
                </td>
                <td<?= empty($row['lokasi']) ? ' class="text-center"' : '' ?>><?= !empty($row['lokasi']) ? htmlspecialchars($row['lokasi']) : '-' ?></td>
                <td class="text-center"><?= htmlspecialchars($row['kategori_kegiatan_nama'] ?? 'Belum diklasifikasikan') ?></td>
                <td class="text-center"><?= $row['jenis_kegiatan'] ? htmlspecialchars($row['jenis_kegiatan']) : '-' ?></td>
                <td<?= empty($row['peserta']) ? ' class="text-center"' : '' ?>><?= !empty($row['peserta']) ? htmlspecialchars($row['peserta']) : '-' ?></td>
                <td class="text-center">
                    <?php if (!empty($row['dokumentasi'])): ?>
                        <img src="<?= UPLOAD_URL . htmlspecialchars($row['dokumentasi']) ?>" class="doc-img" alt="Dokumentasi">
                    <?php else: ?>-<?php endif; ?>
                </td>
                <td<?= empty($row['keterangan']) ? ' class="text-center"' : '' ?>><?= !empty($row['keterangan']) ? nl2br(htmlspecialchars($row['keterangan'])) : '-' ?></td>
                <td<?= empty($row['creator_nama']) ? ' class="text-center"' : '' ?>><?= !empty($row['creator_nama']) ? htmlspecialchars($row['creator_nama']) : '-' ?></td>
                <td class="text-center">
                    <?php
                        if ($row['status_verifikasi'] === 'disetujui') {
                            echo 'Terverifikasi';
                            if (!empty($row['verifier_nama'])) {
                                echo '<span class="verification-detail">oleh ' . htmlspecialchars($row['verifier_nama']) . '</span>';
                            }
                        } elseif ($row['status_verifikasi'] === 'ditolak') {
                            echo 'Ditolak';
                        } else {
                            echo 'Menunggu';
                        }
                        if (!empty($row['catatan_admin'])) {
                            echo '<span class="verification-detail">' . htmlspecialchars($row['catatan_admin']) . '</span>';
                        }
                    ?>
                </td>
            </tr>
        <?php endforeach; endif; ?>
        </tbody>
    </table>

    <div class="print-footer">
        Dicetak oleh: <?= htmlspecialchars($printer) ?> &nbsp;|&nbsp;
        <?= date('d F Y, H:i') ?> WITA &nbsp;|&nbsp;
        <?= APP_NAME ?>
    </div>
</div>

</body>
</html>
