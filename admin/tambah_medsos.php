<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
requireAdmin();

$pageTitle = 'Tambah Akun Media Sosial';
$backUrl = getReturnUrl(BASE_URL . '/admin/media_sosial.php');

include __DIR__ . '/../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="page-title mb-0">Tambah Akun Media Sosial</h4>
        <div class="page-subtitle">Tambahkan akun resmi karantina baru</div>
    </div>
    <a href="<?= htmlspecialchars($backUrl) ?>" class="btn btn-sm btn-secondary">
        <i class="bi bi-arrow-left me-1"></i> Kembali
    </a>
</div>
<div class="card card-accent-sky">
    <div class="card-header"><i class="bi bi-share me-2 text-primary"></i><strong>Form Tambah Akun Media Sosial</strong></div>
    <div class="card-body">
        <form method="POST" action="<?= BASE_URL ?>/api/medsos_api.php?action=create">
            <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label">Platform <span class="text-danger">*</span></label>
                    <select name="platform" class="form-select" required>
                        <option value="">-- Pilih Platform --</option>
                        <option value="Instagram">Instagram</option>
                        <option value="Facebook">Facebook</option>
                        <option value="TikTok">TikTok</option>
                        <option value="YouTube">YouTube</option>
                        <option value="Twitter/X">Twitter/X</option>
                        <option value="Website">Website</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Username / Nama Akun <span class="text-danger">*</span></label>
                    <input type="text" name="username_akun" class="form-control" required placeholder="@namaakun">
                </div>
                <div class="col-md-4">
                    <label class="form-label">URL Akun <span class="text-danger">*</span></label>
                    <input type="url" name="url" class="form-control" required placeholder="https://...">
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
