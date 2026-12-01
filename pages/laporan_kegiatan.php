<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/periode_helper.php';
requireLogin();

$pageTitle = 'Laporan Kegiatan';
$pdo = getDB();
ensureAgendaKegiatanTable($pdo);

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

$extraWhere = isPimpinan() ? " AND ak.status_verifikasi = 'disetujui'" : '';
$stmt = $pdo->prepare(
    "SELECT ak.*, COALESCE(u.nama, 'Pengguna dihapus') AS creator_nama, v.nama AS verifier_nama
     FROM agenda_kegiatan ak
     LEFT JOIN users u ON u.id = ak.created_by
     LEFT JOIN users v ON v.id = ak.verified_by
     WHERE ak.hidden_from_laporan = 0 AND MONTH(ak.tanggal_kegiatan) BETWEEN ? AND ? AND YEAR(ak.tanggal_kegiatan) = ? $extraWhere
     ORDER BY ak.tanggal_kegiatan ASC, COALESCE(NULLIF(TRIM(ak.waktu), ''), 'zzz') ASC, ak.id ASC"
);
$stmt->execute([$filterMonthStart, $filterMonthEnd, $filterYear]);
$dataKegiatan = $stmt->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4 report-page-header">
    <div>
        <h4 class="page-title mb-0">Laporan Kegiatan</h4>
        <div class="page-subtitle"><?= isPimpinan() ? 'Rekap agenda kegiatan yang telah diverifikasi Admin' : 'Rekap seluruh laporan agenda kegiatan harian dan status verifikasi Admin' ?></div>
    </div>
    <div class="d-flex gap-2 flex-wrap report-toolbar-actions">
        <a href="<?= BASE_URL ?>/export/print_laporan_kegiatan.php?month=<?= $filterMonthStart ?>&month_end=<?= $filterMonthEnd ?>&year=<?= $filterYear ?>" target="_blank" class="btn btn-sm btn-secondary">
            <i class="bi bi-printer me-1"></i> Cetak
        </a>
        <?php if (isAdmin()): ?>
        <a href="<?= BASE_URL ?>/admin/verifikasi_kegiatan.php" class="btn btn-sm btn-outline-primary">
            <i class="bi bi-patch-check me-1"></i>Verifikasi Admin
        </a>
        <?php endif; ?>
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

<div class="card mb-4">
    <div class="card-header d-flex justify-content-between align-items-center">
        <div class="d-inline-flex align-items-center">
            <i class="bi bi-journal-check me-2 text-primary"></i>
            <strong>Daftar Laporan Kegiatan</strong>
            <span class="badge bg-primary ms-2"><?= count($dataKegiatan) ?></span>
        </div>
        <?php if (!isPimpinan()): ?>
        <a href="<?= BASE_URL ?>/pages/<?= isAdmin() ? 'tambah_agenda_admin.php' : 'agenda_kegiatan.php' ?>" class="btn btn-sm btn-outline-primary">
            <i class="bi bi-plus-circle me-1"></i>Tambah
        </a>
        <?php endif; ?>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive report-table-scroll">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th style="width:40px">No</th>
                        <th>Nama Kegiatan</th>
                        <th>Tanggal &amp; Waktu</th>
                        <th>Lokasi</th>
                        <th>Jenis Kegiatan</th>
                        <th>Peserta</th>
                        <th class="text-center">Dokumentasi</th>
                        <th class="text-center">Keterangan</th>
                        <th>Penginput</th>
                        <th class="text-center">Status Verifikasi</th>
                        <?php if (isAdmin()): ?>
                        <th style="width:90px">Aksi</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($dataKegiatan)): ?>
                    <tr><td colspan="<?= isAdmin() ? 11 : 10 ?>" class="text-center text-muted py-4">Belum ada laporan kegiatan untuk periode ini.</td></tr>
                <?php else: ?>
                    <?php foreach ($dataKegiatan as $i => $row): $isEdited = (($_GET['edited_type'] ?? '') === 'agenda' && (int)($_GET['edited_id'] ?? 0) === (int)$row['id']); ?>
                    <tr<?= $isEdited ? ' id="edited-row-target" class="edited-row-highlight"' : '' ?>>
                        <td><?= $i + 1 ?></td>
                        <td class="fw-semibold"><?= htmlspecialchars($row['nama_kegiatan']) ?><?= $isEdited ? ' <span class="badge bg-warning text-dark ms-1"><i class="bi bi-pencil-fill me-1"></i>Baru diedit</span>' : '' ?></td>
                        <td>
                            <div>
                                <?= formatDate($row['tanggal_kegiatan']) ?>
                                <?php if (!empty($row['tanggal_selesai']) && $row['tanggal_selesai'] !== $row['tanggal_kegiatan']): ?>
                                    <span class="text-muted">s/d</span> <?= formatDate($row['tanggal_selesai']) ?>
                                <?php endif; ?>
                            </div>
                            <?php if ($row['waktu']): ?>
                            <small class="text-muted"><?= htmlspecialchars($row['waktu']) ?></small>
                            <?php endif; ?>
                        </td>
                        <td><?= htmlspecialchars($row['lokasi']) ?></td>
                        <td><?= $row['jenis_kegiatan'] ? '<span class="badge bg-info text-dark">' . htmlspecialchars($row['jenis_kegiatan']) . '</span>' : '-' ?></td>
                        <td><?= $row['peserta'] ? htmlspecialchars($row['peserta']) : '-' ?></td>
                        <td class="text-center">
                            <?php if ($row['dokumentasi']): ?>
                            <a href="<?= UPLOAD_URL . htmlspecialchars($row['dokumentasi']) ?>" target="_blank">
                                <img src="<?= UPLOAD_URL . htmlspecialchars($row['dokumentasi']) ?>" class="img-preview" alt="Dokumentasi">
                            </a>
                            <?php else: ?>-<?php endif; ?>
                        </td>
                        <td<?= empty($row['keterangan']) ? ' class="text-center"' : '' ?>><?= !empty($row['keterangan']) ? nl2br(htmlspecialchars($row['keterangan'])) : '-' ?></td>
                        <td><?= htmlspecialchars($row['creator_nama']) ?></td>
                        <td class="text-center">
                            <?php if ($row['status_verifikasi'] === 'disetujui'): ?>
                                <span class="badge bg-success"><i class="bi bi-check-circle me-1"></i>Terverifikasi</span>
                                <?php if ($row['verifier_nama']): ?>
                                <div class="text-muted small mt-1" style="font-size:0.7rem">oleh <?= htmlspecialchars($row['verifier_nama']) ?></div>
                                <?php endif; ?>
                            <?php elseif ($row['status_verifikasi'] === 'ditolak'): ?>
                                <span class="badge bg-danger"><i class="bi bi-x-circle me-1"></i>Ditolak</span>
                            <?php else: ?>
                                <span class="badge bg-warning text-dark"><i class="bi bi-hourglass-split me-1"></i>Menunggu</span>
                            <?php endif; ?>
                            <?php if (!empty($row['catatan_admin'])): ?>
                                <div class="text-muted small mt-1" style="font-size:0.72rem"><?= htmlspecialchars($row['catatan_admin']) ?></div>
                            <?php endif; ?>
                        </td>
                        <?php if (isAdmin()): ?>
                        <td>
                            <?php if (canAdminModifyCreator($pdo, (int)($row['created_by'] ?? 0))): ?>
                            <a href="<?= BASE_URL ?>/pages/edit_agenda_kegiatan.php?id=<?= $row['id'] ?>&month=<?= $filterMonth ?>&year=<?= $filterYear ?>" class="btn btn-sm btn-warning btn-action me-1" title="Edit"><i class="bi bi-pencil"></i></a>
                            <button class="btn btn-sm btn-danger btn-action btn-delete"
                                data-url="<?= BASE_URL ?>/api/agenda_kegiatan.php?action=delete&id=<?= $row['id'] ?>"
                                data-label="<?= htmlspecialchars($row['nama_kegiatan'], ENT_QUOTES) ?>"
                                title="Hapus">
                                <i class="bi bi-trash"></i>
                            </button>
                            <?php else: ?>
                            <span class="badge bg-light text-muted border" title="Data Admin Utama hanya dapat diubah oleh Admin Utama"><i class="bi bi-lock-fill me-1"></i>Admin Utama</span>
                            <?php endif; ?>
                        </td>
                        <?php endif; ?>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
