<?php
// pages/edit_kehumasan.php — Form edit Produk Kehumasan
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
requireLogin();
$pageTitle = 'Edit Data Kehumasan';
$pdo = getDB();

$id = (int)($_GET['id'] ?? 0);
if (!$id) { header('Location: ' . BASE_URL . '/pages/laporan_berita.php#produk-kehumasan'); exit; }

$stmt = $pdo->prepare("SELECT * FROM produk_kehumasan WHERE id=? LIMIT 1");
$stmt->execute([$id]);
$row = $stmt->fetch();
if (!$row) { header('Location: ' . BASE_URL . '/pages/laporan_berita.php#produk-kehumasan'); exit; }
requireAdminCanModifyCreator($pdo, $row['created_by'] ?? null, BASE_URL . '/pages/laporan_berita.php#produk-kehumasan');

$retMonth = (int)($_GET['month'] ?? 0);
$retYear  = (int)($_GET['year']  ?? 0);
$retFilter = ($retMonth && $retYear) ? "?month=$retMonth&year=$retYear" : '';
$backUrl   = getReturnUrl(BASE_URL . '/pages/laporan_berita.php' . $retFilter, '#produk-kehumasan');

include __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="page-title mb-0">Edit Data Kehumasan</h4>
        <div class="page-subtitle">Ubah data produk kehumasan yang sudah diinput</div>
    </div>
    <a href="<?= htmlspecialchars($backUrl) ?>" class="btn btn-sm btn-secondary">
        <i class="bi bi-arrow-left me-1"></i> Kembali
    </a>
</div>

<div class="card">
    <div class="card-header"><i class="bi bi-camera me-2 text-success"></i><strong>Edit Produk Kehumasan</strong></div>
    <div class="card-body">
        <form method="POST" action="<?= BASE_URL ?>/api/produk_kehumasan.php?action=update" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
            <input type="hidden" name="id" value="<?= $row['id'] ?>">
            <input type="hidden" name="existing_foto" value="<?= htmlspecialchars($row['hasil_kegiatan_foto'] ?? '') ?>">
            <input type="hidden" name="return_month" value="<?= $retMonth ?>">
            <input type="hidden" name="return_year" value="<?= $retYear ?>">
            <div class="row g-3">
                <div class="col-12">
                    <label class="form-label">Judul Kegiatan <span class="text-danger">*</span></label>
                    <input type="text" name="judul_kegiatan" class="form-control" required value="<?= htmlspecialchars($row['judul_kegiatan']) ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Waktu <span class="text-danger">*</span></label>
                    <input type="date" name="waktu" class="form-control" required value="<?= htmlspecialchars($row['waktu']) ?>">
                </div>
                <div class="col-md-8">
                    <label class="form-label">Foto Hasil Kegiatan (Dokumentasi)</label>
                    <input type="file" name="hasil_kegiatan_foto" class="form-control img-input" data-preview="#preview_kehumasan" accept="image/*">
                    <?php if (!empty($row['hasil_kegiatan_foto'])): ?>
                    <img src="<?= UPLOAD_URL . htmlspecialchars($row['hasil_kegiatan_foto']) ?>" id="preview_kehumasan" class="img-preview mt-2" alt="Pratinjau foto kegiatan">
                    <?php else: ?>
                    <img id="preview_kehumasan" class="img-preview mt-2 d-none" src="" alt="Pratinjau foto kegiatan">
                    <?php endif; ?>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Link Instagram</label>
                    <input type="url" name="link_ig" class="form-control" placeholder="https://..." value="<?= htmlspecialchars($row['link_ig'] ?? '') ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Link Facebook</label>
                    <input type="url" name="link_fb" class="form-control" placeholder="https://..." value="<?= htmlspecialchars($row['link_fb'] ?? '') ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Link TikTok</label>
                    <input type="url" name="link_tiktok" class="form-control" placeholder="https://..." value="<?= htmlspecialchars($row['link_tiktok'] ?? '') ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Link YouTube</label>
                    <input type="url" name="link_youtube" class="form-control" placeholder="https://..." value="<?= htmlspecialchars($row['link_youtube'] ?? '') ?>">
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
