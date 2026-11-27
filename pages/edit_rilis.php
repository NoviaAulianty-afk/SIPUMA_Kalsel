<?php
// pages/edit_rilis.php — Form edit khusus Jumlah Rilis
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
requireLogin();
$pageTitle = 'Edit Berita Rilis';
$pdo = getDB();

$id = (int)($_GET['id'] ?? 0);
if (!$id) { header('Location: ' . BASE_URL . '/pages/laporan_bkhit.php#jumlah-rilis'); exit; }
$stmt = $pdo->prepare("SELECT * FROM jumlah_rilis WHERE id=? LIMIT 1");
$stmt->execute([$id]);
$row = $stmt->fetch();
if (!$row) { header('Location: ' . BASE_URL . '/pages/laporan_bkhit.php#jumlah-rilis'); exit; }
requireAdminCanModifyCreator($pdo, $row['created_by'] ?? null, BASE_URL . '/pages/laporan_bkhit.php#jumlah-rilis');

$retMonth = (int)($_GET['month'] ?? 0);
$retYear  = (int)($_GET['year']  ?? 0);
$retFilter = ($retMonth && $retYear) ? "?month=$retMonth&year=$retYear" : '';
$backUrl   = getReturnUrl(BASE_URL . '/pages/laporan_bkhit.php' . $retFilter, '#jumlah-rilis');

include __DIR__ . '/../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="page-title mb-0">Edit Berita Rilis</h4>
        <div class="page-subtitle">Ubah data rilis yang sudah diinput</div>
    </div>
    <a href="<?= htmlspecialchars($backUrl) ?>" class="btn btn-sm btn-secondary">
        <i class="bi bi-arrow-left me-1"></i> Kembali
    </a>
</div>

<div class="card">
    <div class="card-header"><i class="bi bi-file-earmark me-2 text-primary"></i><strong>Edit Rilis</strong></div>
    <div class="card-body">
        <form method="POST" action="<?= BASE_URL ?>/api/jumlah_rilis.php?action=update">
            <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
            <input type="hidden" name="id" value="<?= $row['id'] ?>">
            <input type="hidden" name="return_month" value="<?= $retMonth ?>">
            <input type="hidden" name="return_year" value="<?= $retYear ?>">
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label">Nomor Rilis <span class="text-danger">*</span></label>
                    <input type="text" name="nomor_rilis" class="form-control" required value="<?= htmlspecialchars($row['nomor_rilis']) ?>" placeholder="Contoh: 001/PR/2026">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Tanggal Rilis <span class="text-danger">*</span></label>
                    <input type="date" name="tanggal_rilis" class="form-control" required value="<?= $row['tanggal_rilis'] ?>">
                </div>
                <div class="col-12">
                    <label class="form-label">Judul <span class="text-danger">*</span></label>
                    <input type="text" name="judul" class="form-control" required value="<?= htmlspecialchars($row['judul']) ?>">
                </div>
                <div class="col-12 d-flex gap-2">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>Simpan Perubahan</button>
                    <a href="<?= htmlspecialchars($backUrl) ?>" class="btn btn-secondary">Kembali</a>
                </div>
            </div>
        </form>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
