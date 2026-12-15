<?php
// pages/edit_analisis.php — Form edit khusus Analisis Isu Eksternal
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
requireLogin();
$pageTitle = 'Edit Analisis Isu';
$pdo = getDB();

$id = (int)($_GET['id'] ?? 0);
if (!$id) { header('Location: ' . BASE_URL . '/pages/monitoring_media.php#analisis-isu-eksternal'); exit; }
$stmt = $pdo->prepare("SELECT * FROM analisis_isu WHERE id=? LIMIT 1");
$stmt->execute([$id]);
$row = $stmt->fetch();
if (!$row) { header('Location: ' . BASE_URL . '/pages/monitoring_media.php#analisis-isu-eksternal'); exit; }
requireAdminCanModifyCreator($pdo, $row['created_by'] ?? null, BASE_URL . '/pages/monitoring_media.php#analisis-isu-eksternal');

$retMonth = (int)($_GET['month'] ?? 0);
$retYear  = (int)($_GET['year']  ?? 0);
$retFilter = ($retMonth && $retYear) ? "?month=$retMonth&year=$retYear" : '';
$backUrl   = getReturnUrl(BASE_URL . '/pages/monitoring_media.php' . $retFilter, '#analisis-isu-eksternal');

include __DIR__ . '/../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="page-title mb-0">Edit Analisis Isu Eksternal</h4>
        <div class="page-subtitle">Ubah data analisis isu yang sudah diinput</div>
    </div>
</div>

<div class="card">
    <div class="card-header"><i class="bi bi-search me-2 text-success"></i><strong>Edit Analisis Isu</strong></div>
    <div class="card-body">
        <form method="POST" action="<?= BASE_URL ?>/api/analisis_isu.php?action=update" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
            <input type="hidden" name="id" value="<?= $row['id'] ?>">
            <input type="hidden" name="return_month" value="<?= $retMonth ?>">
            <input type="hidden" name="return_year" value="<?= $retYear ?>">
            <div class="row g-3">
                <div class="col-12">
                    <label class="form-label">Topik <span class="text-danger">*</span></label>
                    <input type="text" name="topik" class="form-control" required value="<?= htmlspecialchars($row['topik']) ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Waktu Unggah <span class="text-danger">*</span></label>
                    <input type="date" name="waktu_unggah" class="form-control" required value="<?= $row['waktu_unggah'] ?>">
                </div>
                <div class="col-12">
                    <label class="form-label">Media Eksternal (Bukti)</label>
                    <div class="d-flex gap-4 mb-2">
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="bukti_type" value="link" id="at_link" <?= ($row['bukti_type'] ?? 'link') === 'link' ? 'checked' : '' ?>>
                            <label class="form-check-label" for="at_link">Tautan</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="bukti_type" value="gambar" id="at_gambar" <?= ($row['bukti_type'] ?? '') === 'gambar' ? 'checked' : '' ?>>
                            <label class="form-check-label" for="at_gambar">Gambar / Screenshot</label>
                        </div>
                    </div>
                    <div class="bukti-link-group">
                        <input type="url" name="bukti_link" class="form-control" value="<?= htmlspecialchars($row['bukti_link'] ?? '') ?>">
                    </div>
                    <div class="bukti-gambar-group d-none">
                        <input type="file" name="bukti_gambar" id="file_edit_analisis" class="form-control img-input" data-preview="#preview_analisis_edit" accept="image/*">
                        <input type="hidden" name="existing_gambar" id="existing_edit_analisis" value="<?= htmlspecialchars($row['bukti_gambar'] ?? '') ?>">
                        <div class="img-preview-wrap mt-2 <?= empty($row['bukti_gambar']) ? 'd-none' : '' ?>">
                            <button type="button" class="btn-remove-img" data-existing="#existing_edit_analisis" data-file="#file_edit_analisis" title="Hapus gambar" aria-label="Hapus gambar"><i class="bi bi-x-lg"></i></button>
                            <img src="<?= !empty($row['bukti_gambar']) ? UPLOAD_URL . htmlspecialchars($row['bukti_gambar']) : '' ?>" id="preview_analisis_edit" class="img-preview <?= empty($row['bukti_gambar']) ? 'd-none' : '' ?>">
                        </div>
                    </div>
                </div>
                <div class="col-12">
                    <label class="form-label">Keterangan</label>
                    <textarea name="keterangan" class="form-control" rows="3"><?= htmlspecialchars($row['keterangan'] ?? '') ?></textarea>
                </div>
                <div class="col-12 d-flex gap-2">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>Simpan Perubahan</button>
                    <a href="<?= htmlspecialchars($backUrl) ?>" class="btn btn-secondary">Kembali</a>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
(function(){
    document.querySelectorAll('input[name="bukti_type"]').forEach(function(r){
        r.addEventListener('change', function(){
            var isGambar = this.value === 'gambar';
            document.querySelector('.bukti-link-group').classList.toggle('d-none', isGambar);
            document.querySelector('.bukti-gambar-group').classList.toggle('d-none', !isGambar);
        });
    });
    var cur = document.querySelector('input[name="bukti_type"]:checked');
    if (cur && cur.value === 'gambar') {
        document.querySelector('.bukti-link-group').classList.add('d-none');
        document.querySelector('.bukti-gambar-group').classList.remove('d-none');
    }
})();
</script>
<?php include __DIR__ . '/../includes/footer.php'; ?>
