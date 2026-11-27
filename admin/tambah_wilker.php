<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
requireAdmin();

$pageTitle = 'Tambah Wilayah Kerja';
$backUrl = getReturnUrl(BASE_URL . '/admin/wilker.php');

include __DIR__ . '/../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="page-title mb-0">Tambah Wilayah Kerja</h4>
        <div class="page-subtitle">Tambahkan wilayah kerja baru</div>
    </div>
    <a href="<?= htmlspecialchars($backUrl) ?>" class="btn btn-sm btn-secondary">
        <i class="bi bi-arrow-left me-1"></i> Kembali
    </a>
</div>
<div class="card card-accent-sky">
    <div class="card-header"><i class="bi bi-geo-alt me-2 text-primary"></i><strong>Form Tambah Wilayah Kerja</strong></div>
    <div class="card-body">
        <form method="POST" action="<?= BASE_URL ?>/api/wilker_api.php?action=create">
            <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
            <div class="row g-3">
                <div class="col-12">
                    <label class="form-label">Nama Wilker <span class="text-danger">*</span></label>
                    <input type="text" name="nama" class="form-control" required autofocus placeholder="Masukkan nama wilayah kerja...">
                </div>
                <div class="col-12 d-flex gap-2">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>Simpan</button>
                    <a href="<?= htmlspecialchars($backUrl) ?>" class="btn btn-secondary">Batal / Kembali</a>
                </div>
            </div>
        </form>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
