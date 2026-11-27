<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
requireAdmin();
$pageTitle = 'Edit Wilayah Kerja';
$pdo = getDB();

$id = (int)($_GET['id'] ?? 0);
if (!$id) { header('Location: ' . BASE_URL . '/admin/wilker.php'); exit; }
$stmt = $pdo->prepare("SELECT * FROM wilker WHERE id=? LIMIT 1");
$stmt->execute([$id]);
$row = $stmt->fetch();
if (!$row) { header('Location: ' . BASE_URL . '/admin/wilker.php'); exit; }

include __DIR__ . '/../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="page-title mb-0">Edit Wilayah Kerja</h4>
        <div class="page-subtitle">Ubah data wilayah kerja</div>
    </div>
    <a href="<?= BASE_URL ?>/admin/wilker.php" class="btn btn-sm btn-secondary">
        <i class="bi bi-arrow-left me-1"></i> Kembali
    </a>
</div>
<div class="card">
    <div class="card-header"><i class="bi bi-geo-alt me-2 text-primary"></i><strong>Edit Wilker</strong></div>
    <div class="card-body">
        <form method="POST" action="<?= BASE_URL ?>/api/wilker_api.php?action=update">
            <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
            <input type="hidden" name="id" value="<?= $row['id'] ?>">
            <div class="row g-3">
                <div class="col-12">
                    <label class="form-label">Nama Wilker <span class="text-danger">*</span></label>
                    <input type="text" name="nama" class="form-control" required value="<?= htmlspecialchars($row['nama']) ?>">
                </div>
                <div class="col-12">
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" name="is_active" id="is_active" value="1" <?= $row['is_active'] ? 'checked' : '' ?>>
                        <label class="form-check-label" for="is_active">Aktif</label>
                    </div>
                </div>
                <div class="col-12 d-flex gap-2">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>Simpan Perubahan</button>
                    <a href="<?= BASE_URL ?>/admin/wilker.php" class="btn btn-secondary">Kembali</a>
                </div>
            </div>
        </form>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
