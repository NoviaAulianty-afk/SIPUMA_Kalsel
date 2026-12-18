<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/jenis_kegiatan.php';
requireAdmin();

$pageTitle = 'Verifikasi Agenda Kegiatan';
$pdo = getDB();
ensureAgendaKegiatanTable($pdo);
ensureAgendaKegiatanCategoryColumn($pdo);

$statusFilter = $_GET['status'] ?? 'all';
$where = 'WHERE ak.hidden_from_verifikasi = 0';
$params = [];
if (in_array($statusFilter, ['menunggu', 'disetujui', 'ditolak'], true)) {
    $where .= " AND ak.status_verifikasi = ?";
    $params[] = $statusFilter;
}

$stmt = $pdo->prepare(
    "SELECT ak.*, jk.nama AS kategori_kegiatan_nama,
            COALESCE(u.nama, 'Pengguna dihapus') AS creator_nama, v.nama AS verifier_nama
     FROM agenda_kegiatan ak
     LEFT JOIN users u ON u.id = ak.created_by
     LEFT JOIN users v ON v.id = ak.verified_by
     LEFT JOIN jenis_kegiatan jk ON jk.id = ak.kategori_kegiatan_id
     $where
     ORDER BY FIELD(ak.status_verifikasi, 'menunggu', 'disetujui', 'ditolak'), ak.tanggal_kegiatan DESC, ak.id DESC"
);
$stmt->execute($params);
$agendas = $stmt->fetchAll();

$cntMenunggu  = (int)$pdo->query("SELECT COUNT(*) FROM agenda_kegiatan WHERE hidden_from_verifikasi=0 AND status_verifikasi='menunggu'")->fetchColumn();
$cntDisetujui = (int)$pdo->query("SELECT COUNT(*) FROM agenda_kegiatan WHERE hidden_from_verifikasi=0 AND status_verifikasi='disetujui'")->fetchColumn();
$cntDitolak   = (int)$pdo->query("SELECT COUNT(*) FROM agenda_kegiatan WHERE hidden_from_verifikasi=0 AND status_verifikasi='ditolak'")->fetchColumn();

$showRejectionCol = $statusFilter !== 'disetujui' && $cntDitolak > 0;
include __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="page-title mb-0">Verifikasi Agenda Kegiatan</h4>
        <div class="page-subtitle">Periksa dan verifikasi kebenaran laporan kegiatan harian yang dikirim user</div>
    </div>
    <a href="<?= BASE_URL ?>/pages/laporan_kegiatan.php" class="btn btn-sm btn-outline-primary">
        <i class="bi bi-journal-check me-1"></i>Lihat Laporan Kegiatan
    </a>
</div>

<!-- Filter Status -->
<div class="d-flex gap-2 flex-wrap mb-4">
    <a href="?status=all" class="btn btn-sm <?= $statusFilter === 'all' ? 'btn-primary' : 'btn-outline-primary' ?>">
        Semua <span class="badge bg-white text-primary ms-1"><?= $cntMenunggu + $cntDisetujui + $cntDitolak ?></span>
    </a>
    <a href="?status=menunggu" class="btn btn-sm <?= $statusFilter === 'menunggu' ? 'btn-warning text-dark' : 'btn-outline-warning text-dark' ?>">
        Menunggu Verifikasi <span class="badge bg-dark text-white ms-1"><?= $cntMenunggu ?></span>
    </a>
    <a href="?status=disetujui" class="btn btn-sm <?= $statusFilter === 'disetujui' ? 'btn-success' : 'btn-outline-success' ?>">
        Terverifikasi (Ada) <span class="badge bg-white text-success ms-1"><?= $cntDisetujui ?></span>
    </a>
    <a href="?status=ditolak" class="btn btn-sm <?= $statusFilter === 'ditolak' ? 'btn-danger' : 'btn-outline-danger' ?>">
        Ditolak <span class="badge bg-white text-danger ms-1"><?= $cntDitolak ?></span>
    </a>
</div>

<div class="card card-accent-sky">
    <div class="card-header d-flex align-items-center gap-2">
        <i class="bi bi-patch-check icon-sky"></i>
        <span>Daftar Agenda Kegiatan Masuk</span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th style="width:40px">No</th>
                        <th>Kegiatan &amp; Detail</th>
                        <th>Tanggal, Waktu &amp; Lokasi</th>
                        <th>Penginput</th>
                        <th class="text-center">Dokumentasi</th>
                        <th class="text-center">Status</th>
                        <?php if ($showRejectionCol): ?>
                        <th>Keterangan Penolakan</th>
                        <?php endif; ?>
                        <th class="text-center text-nowrap">Verifikasi Admin</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($agendas)): ?>
                    <tr><td colspan="<?= $showRejectionCol ? 8 : 7 ?>" class="text-center text-muted py-4">Tidak ada data agenda kegiatan untuk status ini.</td></tr>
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
                            <div class="small text-muted mt-1"><i class="bi bi-people me-1"></i><strong>Peserta:</strong> <?= htmlspecialchars($row['peserta']) ?></div>
                            <?php endif; ?>
                            <?php if ($row['keterangan']): ?>
                            <div class="small text-muted mt-1"><i class="bi bi-chat-left-text me-1"></i><strong>Ket:</strong> <?= htmlspecialchars($row['keterangan']) ?></div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="fw-semibold">
                                <?= formatDate($row['tanggal_kegiatan']) ?>
                                <?php if (!empty($row['tanggal_selesai']) && $row['tanggal_selesai'] !== $row['tanggal_kegiatan']): ?>
                                    <span class="text-muted fw-normal">s/d</span> <?= formatDate($row['tanggal_selesai']) ?>
                                <?php endif; ?>
                            </div>
                            <?php if ($row['waktu']): ?>
                            <small class="text-muted d-block"><i class="bi bi-clock me-1"></i><?= htmlspecialchars($row['waktu']) ?></small>
                            <?php endif; ?>
                            <small class="text-muted d-block"><i class="bi bi-geo-alt me-1"></i><?= htmlspecialchars($row['lokasi']) ?></small>
                        </td>
                        <td><?= htmlspecialchars($row['creator_nama']) ?></td>
                        <td class="text-center">
                            <?php if ($row['dokumentasi']): ?>
                            <a href="<?= UPLOAD_URL . htmlspecialchars($row['dokumentasi']) ?>" target="_blank">
                                <img src="<?= UPLOAD_URL . htmlspecialchars($row['dokumentasi']) ?>" class="img-preview" alt="Dokumentasi">
                            </a>
                            <?php else: ?>-<?php endif; ?>
                        </td>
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
                        </td>
                        <?php if ($showRejectionCol): ?>
                        <td>
                            <?php if ($row['status_verifikasi'] === 'ditolak' && !empty($row['catatan_admin'])): ?>
                                <span class="text-danger small"><?= htmlspecialchars($row['catatan_admin']) ?></span>
                            <?php else: ?>
                                <span class="text-muted">-</span>
                            <?php endif; ?>
                        </td>
                        <?php endif; ?>
                        <td class="text-center table-action-cell">
                            <?php if (canAdminModifyCreator($pdo, (int)($row['created_by'] ?? 0))): ?>
                            <div class="d-flex justify-content-center align-items-center gap-1 flex-nowrap">
                                <?php if ($row['status_verifikasi'] === 'menunggu'): ?>
                                <a href="<?= BASE_URL ?>/admin/verifikasi_agenda_form.php?id=<?= $row['id'] ?>&status=disetujui"
                                   class="btn btn-sm btn-success btn-action"
                                   title="Verifikasi: Kegiatan Benar Ada">
                                    <i class="bi bi-check-lg me-1"></i>Ada
                                </a>
                                <a href="<?= BASE_URL ?>/admin/verifikasi_agenda_form.php?id=<?= $row['id'] ?>&status=ditolak"
                                   class="btn btn-sm btn-danger btn-action"
                                   title="Tidak: Kegiatan Tidak Ada / Ditolak">
                                    <i class="bi bi-x-lg me-1"></i>Tidak
                                </a>
                                <?php endif; ?>
                                <button class="btn btn-sm btn-outline-danger btn-action btn-delete"
                                    data-url="<?= BASE_URL ?>/api/agenda_kegiatan.php?action=delete&id=<?= $row['id'] ?>&source=verifikasi"
                                    data-label="<?= htmlspecialchars($row['nama_kegiatan'], ENT_QUOTES) ?>"
                                    title="Hapus">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </div>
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

<?php include __DIR__ . '/../includes/footer.php'; ?>
