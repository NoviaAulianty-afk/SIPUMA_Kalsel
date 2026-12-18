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

$id = (int)($_GET['id'] ?? 0);
if (!$id) { header('Location: ' . BASE_URL . '/admin/verifikasi_kegiatan.php'); exit; }

$stmt = $pdo->prepare(
    "SELECT ak.*, jk.nama AS kategori_kegiatan_nama,
            COALESCE(u.nama, 'Pengguna dihapus') AS creator_nama
     FROM agenda_kegiatan ak
     LEFT JOIN users u ON u.id = ak.created_by
     LEFT JOIN jenis_kegiatan jk ON jk.id = ak.kategori_kegiatan_id
     WHERE ak.id = ? LIMIT 1"
);
$stmt->execute([$id]);
$row = $stmt->fetch();
if (!$row) { header('Location: ' . BASE_URL . '/admin/verifikasi_kegiatan.php'); exit; }
requireAdminCanModifyCreator($pdo, $row['created_by'] ?? null, BASE_URL . '/admin/verifikasi_kegiatan.php');

$reqStatus = $_GET['status'] ?? '';
$selectedStatus = in_array($reqStatus, ['disetujui', 'ditolak'], true)
    ? $reqStatus
    : (in_array($row['status_verifikasi'], ['disetujui', 'ditolak'], true) ? $row['status_verifikasi'] : 'disetujui');

$backUrl = getReturnUrl(BASE_URL . '/admin/verifikasi_kegiatan.php');

include __DIR__ . '/../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="page-title mb-0">Form Verifikasi Agenda Kegiatan</h4>
        <div class="page-subtitle">Periksa detail kegiatan dan tentukan status verifikasi</div>
    </div>
</div>

<div class="card card-accent-sky">
    <div class="card-header"><i class="bi bi-patch-check me-2 text-primary"></i><strong>Detail &amp; Verifikasi Kegiatan</strong></div>
    <div class="card-body">
        <div class="row g-3 mb-4 pb-3 border-bottom small">
            <div class="col-md-6">
                <div class="text-muted">Nama Kegiatan</div>
                <div class="fw-semibold fs-6"><?= htmlspecialchars($row['nama_kegiatan']) ?></div>
            </div>
            <div class="col-md-6">
                <div class="text-muted">Penginput</div>
                <div class="fw-semibold"><?= htmlspecialchars($row['creator_nama']) ?></div>
            </div>
            <div class="col-md-6">
                <div class="text-muted">Kategori Kegiatan</div>
                <div class="fw-semibold"><?= htmlspecialchars($row['kategori_kegiatan_nama'] ?? 'Belum diklasifikasikan') ?></div>
            </div>
            <div class="col-md-4">
                <div class="text-muted">Tanggal</div>
                <div class="fw-semibold">
                    <?= formatDate($row['tanggal_kegiatan']) ?>
                    <?php if (!empty($row['tanggal_selesai']) && $row['tanggal_selesai'] !== $row['tanggal_kegiatan']): ?>
                        s/d <?= formatDate($row['tanggal_selesai']) ?>
                    <?php endif; ?>
                </div>
            </div>
            <div class="col-md-4">
                <div class="text-muted">Waktu</div>
                <div class="fw-semibold"><?= htmlspecialchars($row['waktu'] ?: '-') ?></div>
            </div>
            <div class="col-md-4">
                <div class="text-muted">Lokasi</div>
                <div class="fw-semibold"><?= htmlspecialchars($row['lokasi'] ?: '-') ?></div>
            </div>
            <?php if (!empty($row['dokumentasi'])): ?>
            <div class="col-12">
                <div class="text-muted mb-1">Dokumentasi</div>
                <a href="<?= UPLOAD_URL . htmlspecialchars($row['dokumentasi']) ?>" target="_blank">
                    <img src="<?= UPLOAD_URL . htmlspecialchars($row['dokumentasi']) ?>" class="img-preview" alt="Dokumentasi">
                </a>
            </div>
            <?php endif; ?>
        </div>

        <?php if (!empty($_GET['error'])): ?>
        <div class="alert alert-danger py-2"><?= htmlspecialchars($_GET['error']) ?></div>
        <?php endif; ?>

        <form method="POST" action="<?= BASE_URL ?>/api/agenda_kegiatan.php?action=verify">
            <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
            <input type="hidden" name="id" value="<?= $row['id'] ?>">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Keputusan Verifikasi <span class="text-danger">*</span></label>
                    <select name="status_verifikasi" id="statusVerifikasiSelect" class="form-select" required>
                        <option value="disetujui" <?= $selectedStatus === 'disetujui' ? 'selected' : '' ?>>Ada (Terverifikasi / Benar Ada)</option>
                        <option value="ditolak" <?= $selectedStatus === 'ditolak' ? 'selected' : '' ?>>Tidak (Ditolak / Tidak Valid)</option>
                    </select>
                </div>
                <div class="col-12 <?= $selectedStatus === 'ditolak' ? '' : 'd-none' ?>" id="catatanAdminWrap">
                    <label class="form-label" id="catatanAdminLabel">
                        Keterangan Alasan Data Ditolak <span class="text-danger">*</span>
                    </label>
                    <textarea name="catatan_admin" id="catatanAdminInput" class="form-control" rows="3"
                        <?= $selectedStatus === 'ditolak' ? 'required' : '' ?>
                        placeholder="Tuliskan alasan penolakan agar user dapat memperbaiki dan mengirim ulang datanya..."><?= htmlspecialchars($row['catatan_admin'] ?? '') ?></textarea>
                    <div class="form-text text-danger" id="catatanAdminHint">
                        <i class="bi bi-info-circle me-1"></i>Wajib diisi jika memilih <strong>Tidak (Ditolak)</strong> agar user mengetahui alasan penolakan dan bisa mengirim ulang datanya.
                    </div>
                </div>
                <div class="col-12 d-flex gap-2">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-check-circle me-1"></i>Simpan Verifikasi</button>
                    <a href="<?= htmlspecialchars($backUrl) ?>" class="btn btn-secondary">Batal / Kembali</a>
                </div>
            </div>
        </form>
        <script>
        document.addEventListener('DOMContentLoaded', function () {
            const sel = document.getElementById('statusVerifikasiSelect');
            const wrap = document.getElementById('catatanAdminWrap');
            const input = document.getElementById('catatanAdminInput');
            if (!sel || !wrap || !input) return;

            function syncCatatanState() {
                const isRejected = sel.value === 'ditolak';
                wrap.classList.toggle('d-none', !isRejected);
                input.required = isRejected;
                if (!isRejected) {
                    input.value = '';
                }
            }
            sel.addEventListener('change', syncCatatanState);
            syncCatatanState();
        });
        </script>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
