<?php
// export/print_data_petugas.php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
requireLogin();
if (!isAdmin() && !isPimpinan()) {
    header('Location: ' . BASE_URL . '/pages/dashboard.php?error=unauthorized');
    exit;
}

$pdo = getDB();
ensureUserPimpinanRole($pdo);
ensureUserProfileColumns($pdo);

$roleFilter = $_GET['role'] ?? 'all';
$where = '';
$params = [];
if (in_array($roleFilter, ['admin', 'user', 'pimpinan'], true)) {
    $where = "WHERE role = ?";
    $params[] = $roleFilter;
}

$stmt = $pdo->prepare("SELECT * FROM users $where ORDER BY FIELD(role, 'pimpinan', 'admin', 'user'), nama ASC");
$stmt->execute($params);
$petugas = $stmt->fetchAll();

$printer = currentUser()['nama'];
$roleLabel = $roleFilter === 'all' ? 'Semua Role' : ucfirst($roleFilter);
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Daftar Data Petugas — <?= htmlspecialchars($roleLabel, ENT_QUOTES, 'UTF-8') ?></title>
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
        table-layout: fixed;
        margin-bottom: 18px; font-size: 9pt;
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
    .empty-value { display: block; text-align: center; }
    .avatar-img { width: 42px; height: 42px; object-fit: cover; border-radius: 50%; border: 1px solid #bbb; display: block; margin: auto; }

    .print-footer {
        margin-top: 18px; text-align: right; font-size: 9.5pt;
        color: #555; border-top: 1px solid #ccc; padding-top: 8px; font-style: italic;
    }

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
    <div class="toolbar-title">Preview Cetak — Data Petugas (<?= htmlspecialchars($roleLabel) ?>)</div>
    <div class="toolbar-actions">
        <button class="btn-print" onclick="window.print()">Cetak Sekarang</button>
        <a class="btn-close-print" href="<?= BASE_URL ?>/pages/data_petugas.php" onclick="if (window.history.length > 1) { window.history.back(); return false; }">&larr; Kembali</a>
    </div>
</div>

<div class="print-content">
    <div class="laporan-header">
        <h1>DAFTAR DATA PETUGAS &amp; PENGELOLA</h1>
        <h2><?= strtoupper(APP_INSTANSI) ?></h2>
    </div>

    <table>
        <thead>
            <tr>
                <th style="width:3.5%">No</th>
                <th style="width:6.5%">Foto</th>
                <th style="width:14%">Nama Lengkap / Username</th>
                <th style="width:12%">Jabatan / Posisi</th>
                <th style="width:13%">Instansi / Unit Kerja</th>
                <th style="width:7.5%">Role</th>
                <th style="width:14%">Email &amp; No. Telp</th>
                <th style="width:13%">Alamat Rumah</th>
                <th style="width:9.5%;white-space:nowrap">Bergabung</th>
                <th style="width:7%;white-space:nowrap">Status</th>
            </tr>
        </thead>
        <tbody>
        <?php if (empty($petugas)): ?>
            <tr><td class="text-center">-</td><td class="text-center">-</td><td class="text-center">-</td><td class="text-center">-</td><td class="text-center">-</td><td class="text-center">-</td><td class="text-center">-</td><td class="text-center">-</td><td class="text-center">-</td><td class="text-center">-</td></tr>
        <?php else: foreach ($petugas as $i => $p): ?>
            <tr>
                <td class="text-center"><?= $i + 1 ?></td>
                <td class="text-center">
                    <?php if (!empty($p['foto_profil'])): ?>
                        <img src="<?= UPLOAD_URL . htmlspecialchars($p['foto_profil']) ?>" class="avatar-img" alt="Foto">
                    <?php else: ?>
                        -
                    <?php endif; ?>
                </td>
                <td>
                    <strong><?= htmlspecialchars($p['nama']) ?></strong><br>
                    <small>(<?= htmlspecialchars($p['username']) ?>)</small>
                </td>
                <td<?= empty($p['jabatan']) ? ' class="text-center"' : '' ?>><?= !empty($p['jabatan']) ? htmlspecialchars($p['jabatan']) : '-' ?></td>
                <td<?= empty($p['instansi']) ? ' class="text-center"' : '' ?>><?= !empty($p['instansi']) ? htmlspecialchars($p['instansi']) : '-' ?></td>
                <td class="text-center"><?= ucfirst($p['role']) ?></td>
                <td>
                    <?= !empty($p['email']) ? htmlspecialchars($p['email']) : '<span class="empty-value">-</span>' ?><br>
                    <?= !empty($p['no_telp']) ? htmlspecialchars($p['no_telp']) : '<span class="empty-value">-</span>' ?>
                </td>
                <td<?= empty($p['alamat_rumah']) ? ' class="text-center"' : '' ?>><?= !empty($p['alamat_rumah']) ? nl2br(htmlspecialchars($p['alamat_rumah'])) : '-' ?></td>
                <td class="text-center"><?= date('d/m/Y', strtotime($p['created_at'])) ?></td>
                <td class="text-center"><?= !empty($p['is_active']) ? 'Aktif' : 'Nonaktif' ?></td>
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
