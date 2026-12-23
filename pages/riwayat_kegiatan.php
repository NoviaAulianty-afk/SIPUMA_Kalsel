<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/jenis_kegiatan.php';
requireLogin();
if (isPimpinan()) {
    header('Location: ' . BASE_URL . '/pages/dashboard.php');
    exit;
}

$pageTitle = 'Riwayat Kegiatan';
$pdo = getDB();
ensureAgendaKegiatanTable($pdo);
ensureAgendaKegiatanCategoryColumn($pdo);

$user = currentUser();
$stmt = $pdo->prepare(
    "SELECT ak.*, jk.nama AS kategori_kegiatan_nama, u.nama AS creator_nama, v.nama AS verifier_nama
     FROM agenda_kegiatan ak
     JOIN users u ON u.id = ak.created_by
     LEFT JOIN users v ON v.id = ak.verified_by
     LEFT JOIN jenis_kegiatan jk ON jk.id = ak.kategori_kegiatan_id
     WHERE ak.created_by = ?
     ORDER BY ak.tanggal_kegiatan DESC, ak.id DESC
     LIMIT 200"
);
$stmt->execute([$user['id']]);
$agendas = $stmt->fetchAll();

$seenCookieKey = 'sipuma_verified_seen_' . (int)$user['id'];
$verifiedSeenAt = $_SESSION[$seenCookieKey] ?? ($_COOKIE[$seenCookieKey] ?? '');
$verifiedNotifCount = 0;
$rejectedNotifCount = 0;
foreach ($agendas as $ag) {
    if (!empty($ag['deleted_by_admin'])) continue;
    if ($ag['status_verifikasi'] === 'disetujui') {
        $vAt = $ag['verified_at'] ?? '';
        if ($vAt !== '' && ($verifiedSeenAt === '' || $vAt > $verifiedSeenAt)) {
            $verifiedNotifCount++;
        }
    } elseif ($ag['status_verifikasi'] === 'ditolak') {
        $rejectedNotifCount++;
    }
}
$nowWitaStr = date('Y-m-d H:i:s');
$_SESSION[$seenCookieKey] = $nowWitaStr;
if (!headers_sent()) {
    setcookie($seenCookieKey, $nowWitaStr, time() + 86400 * 30, '/');
}

include __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="page-title mb-0">Riwayat Kegiatan</h4>
        <div class="page-subtitle">Daftar agenda kegiatan yang pernah Anda kirim dan status verifikasinya</div>
    </div>
    <a href="<?= BASE_URL ?>/pages/agenda_kegiatan.php" class="btn btn-sm btn-primary">
        <i class="bi bi-plus-circle me-1"></i>Input Agenda Kegiatan
    </a>
</div>

<?php if ($rejectedNotifCount > 0): ?>
<div id="riwayatNotifRejected" class="alert alert-danger d-flex justify-content-between align-items-center flex-wrap gap-2">
    <div class="d-flex align-items-center gap-2">
        <i class="bi bi-exclamation-triangle-fill fs-5"></i>
        <div><strong><?= $rejectedNotifCount ?> kegiatan ditolak</strong> oleh Admin. Silakan cek keterangan penolakan lalu klik <strong>Kirim Ulang</strong> untuk memperbaiki dan mengirim kembali data Anda.</div>
    </div>
    <button type="button" class="btn btn-sm btn-outline-danger bg-white" id="btnHideRejectedNotif" title="Sembunyikan sementara">
        <i class="bi bi-eye-slash me-1"></i>Sembunyikan
    </button>
</div>
<div id="riwayatShowRejectedWrap" class="mb-3 d-none">
    <button type="button" class="btn btn-sm btn-outline-danger" id="btnShowRejectedNotif">
        <i class="bi bi-exclamation-triangle me-1"></i>Tampilkan Info Penolakan (<?= $rejectedNotifCount ?>)
    </button>
</div>
<?php endif; ?>
<?php if ($verifiedNotifCount > 0): ?>
<div id="riwayatNotifVerified" class="alert alert-success alert-dismissible fade show d-flex align-items-center justify-content-between gap-2">
    <div class="d-flex align-items-center gap-2">
        <i class="bi bi-patch-check-fill fs-5"></i>
        <div><strong><?= $verifiedNotifCount ?> kegiatan Anda sudah terverifikasi</strong> oleh Admin dan tampil di Laporan Kegiatan.</div>
    </div>
    <button type="button" class="btn-close position-static" data-bs-dismiss="alert" aria-label="Tutup"></button>
</div>
<?php endif; ?>
<?php if ($rejectedNotifCount > 0 || $verifiedNotifCount > 0): ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const rejBox = document.getElementById('riwayatNotifRejected');
    const rejShowWrap = document.getElementById('riwayatShowRejectedWrap');
    const btnHideRej = document.getElementById('btnHideRejectedNotif');
    const btnShowRej = document.getElementById('btnShowRejectedNotif');

    if (btnHideRej && rejBox && rejShowWrap) {
        btnHideRej.addEventListener('click', function () {
            rejBox.classList.add('d-none');
            rejShowWrap.classList.remove('d-none');
        });
    }
    if (btnShowRej && rejBox && rejShowWrap) {
        btnShowRej.addEventListener('click', function () {
            rejShowWrap.classList.add('d-none');
            rejBox.classList.remove('d-none');
        });
    }

    const verBox = document.getElementById('riwayatNotifVerified');
    if (verBox) {
        setTimeout(function () {
            if (typeof bootstrap !== 'undefined') {
                bootstrap.Alert.getOrCreateInstance(verBox).close();
            } else {
                verBox.remove();
            }
        }, 8000);
    }
});
</script>
<?php endif; ?>

<div class="card card-accent-indigo">
    <div class="card-header d-flex justify-content-between align-items-center">
        <div class="d-flex align-items-center gap-2">
            <i class="bi bi-clock-history icon-indigo"></i>
            <span>Riwayat Agenda Kegiatan Anda</span>
        </div>
        <span class="badge bg-primary"><?= count($agendas) ?></span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th style="width:40px">No</th>
                        <th>Kegiatan</th>
                        <th>Tanggal &amp; Lokasi</th>
                        <th class="text-center">Dokumentasi</th>
                        <th class="text-center">Status Verifikasi</th>
                        <?php if ($rejectedNotifCount > 0): ?>
                        <th>Keterangan Penolakan</th>
                        <?php endif; ?>
                        <th style="width:110px">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($agendas)): ?>
                    <tr><td colspan="<?= $rejectedNotifCount > 0 ? 7 : 6 ?>" class="text-center text-muted py-4">Belum ada agenda kegiatan yang diinput.</td></tr>
                <?php else: ?>
                    <?php foreach ($agendas as $i => $row): ?>
                    <tr>
                        <td><?= $i + 1 ?></td>
                        <td>
                            <div class="fw-semibold"><?= htmlspecialchars($row['nama_kegiatan']) ?></div>
                            <span class="badge <?= $row['kategori_kegiatan_nama'] ? 'bg-primary' : 'bg-secondary' ?> mt-1"><?= htmlspecialchars($row['kategori_kegiatan_nama'] ?? 'Belum diklasifikasikan') ?></span>
                            <?php if ($row['jenis_kegiatan']): ?>
                            <span class="badge bg-info text-dark mt-1"><?= htmlspecialchars($row['jenis_kegiatan']) ?></span>
                            <?php endif; ?>
                            <?php if ($row['peserta']): ?>
                            <div class="text-muted small mt-1"><i class="bi bi-people me-1"></i><?= htmlspecialchars($row['peserta']) ?></div>
                            <?php endif; ?>
                            <?php if ($row['keterangan']): ?>
                            <div class="text-muted small mt-1"><i class="bi bi-chat-left-text me-1"></i><?= htmlspecialchars($row['keterangan']) ?></div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div>
                                <?= formatDate($row['tanggal_kegiatan']) ?>
                                <?php if (!empty($row['tanggal_selesai']) && $row['tanggal_selesai'] !== $row['tanggal_kegiatan']): ?>
                                    <span class="text-muted">s/d</span> <?= formatDate($row['tanggal_selesai']) ?>
                                <?php endif; ?>
                            </div>
                            <?php if ($row['waktu']): ?>
                            <small class="text-muted d-block"><i class="bi bi-clock me-1"></i><?= htmlspecialchars($row['waktu']) ?></small>
                            <?php endif; ?>
                            <small class="text-muted d-block"><i class="bi bi-geo-alt me-1"></i><?= htmlspecialchars($row['lokasi']) ?></small>
                        </td>
                        <td class="text-center">
                            <?php if ($row['dokumentasi']): ?>
                            <a href="<?= UPLOAD_URL . htmlspecialchars($row['dokumentasi']) ?>" target="_blank">
                                <img src="<?= UPLOAD_URL . htmlspecialchars($row['dokumentasi']) ?>" class="img-preview" alt="Dokumentasi">
                            </a>
                            <?php else: ?>-<?php endif; ?>
                        </td>
                        <td class="text-center">
                            <?php if (!empty($row['deleted_by_admin'])): ?>
                                <span class="badge bg-secondary"><i class="bi bi-trash me-1"></i>Dihapus oleh Admin</span>
                                <?php if (!empty($row['deleted_at'])): ?>
                                <div class="text-muted small mt-1" style="font-size:0.7rem"><?= htmlspecialchars(formatDate($row['deleted_at'])) ?></div>
                                <?php endif; ?>
                            <?php elseif ($row['status_verifikasi'] === 'disetujui'): ?>
                                <span class="badge bg-success"><i class="bi bi-check-circle me-1"></i>Terverifikasi</span>
                                <?php if ($row['verifier_nama']): ?>
                                <div class="text-muted small mt-1" style="font-size:0.7rem">oleh <?= htmlspecialchars($row['verifier_nama']) ?></div>
                                <?php endif; ?>
                            <?php elseif ($row['status_verifikasi'] === 'ditolak'): ?>
                                <span class="badge bg-danger"><i class="bi bi-x-circle me-1"></i>Ditolak</span>
                            <?php else: ?>
                                <span class="badge bg-warning text-dark"><i class="bi bi-hourglass-split me-1"></i>Menunggu</span>
                            <?php endif; ?>
                        </td>
                        <?php if ($rejectedNotifCount > 0): ?>
                        <td>
                            <?php if ($row['status_verifikasi'] === 'ditolak' && !empty($row['catatan_admin'])): ?>
                                <span class="text-danger small"><?= htmlspecialchars($row['catatan_admin']) ?></span>
                            <?php else: ?>
                                <span class="text-muted">-</span>
                            <?php endif; ?>
                        </td>
                        <?php endif; ?>
                        <td class="text-center">
                            <?php if (empty($row['deleted_by_admin']) && in_array($row['status_verifikasi'], ['menunggu', 'ditolak'], true)): ?>
                            <a href="<?= BASE_URL ?>/pages/edit_riwayat_kegiatan.php?id=<?= (int)$row['id'] ?>"
                               class="btn btn-sm btn-warning btn-action text-nowrap"
                               title="<?= $row['status_verifikasi'] === 'ditolak' ? 'Perbaiki &amp; Kirim Ulang' : 'Edit kegiatan' ?>">
                                <i class="bi <?= $row['status_verifikasi'] === 'ditolak' ? 'bi-arrow-repeat me-1' : 'bi-pencil' ?>"></i><?= $row['status_verifikasi'] === 'ditolak' ? 'Kirim Ulang' : '' ?>
                            </a>
                            <button class="btn btn-sm btn-danger btn-action btn-delete"
                                data-url="<?= BASE_URL ?>/api/agenda_kegiatan.php?action=delete&id=<?= $row['id'] ?>"
                                data-label="<?= htmlspecialchars($row['nama_kegiatan'], ENT_QUOTES) ?>">
                                <i class="bi bi-trash"></i>
                            </button>
                            <?php else: ?>
                            <span class="text-muted">-</span>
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

<?php include __DIR__ . '/../includes/footer.php'; ?>
