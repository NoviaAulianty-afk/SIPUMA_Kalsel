<?php
// pages/edit_ucapan.php — Form edit Ucapan Selamat dan Hari Besar
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
requireLogin();
$pageTitle = 'Edit Data Ucapan';
$pdo = getDB();

$id = (int)($_GET['id'] ?? 0);
if (!$id) { header('Location: ' . BASE_URL . '/pages/laporan_berita.php#ucapan-hari-besar'); exit; }

$stmt = $pdo->prepare("SELECT * FROM ucapan WHERE id=? LIMIT 1");
$stmt->execute([$id]);
$row = $stmt->fetch();
if (!$row) { header('Location: ' . BASE_URL . '/pages/laporan_berita.php#ucapan-hari-besar'); exit; }
requireAdminCanModifyCreator($pdo, $row['created_by'] ?? null, BASE_URL . '/pages/laporan_berita.php#ucapan-hari-besar');

$retMonth = (int)($_GET['month'] ?? 0);
$retYear  = (int)($_GET['year']  ?? 0);
$retFilter = ($retMonth && $retYear) ? "?month=$retMonth&year=$retYear" : '';
$backUrl   = getReturnUrl(BASE_URL . '/pages/laporan_berita.php' . $retFilter, '#ucapan-hari-besar');

include __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="page-title mb-0">Edit Data Ucapan</h4>
        <div class="page-subtitle">Ubah data ucapan selamat dan hari besar yang sudah diinput</div>
    </div>
</div>

<div class="card">
    <div class="card-header"><i class="bi bi-emoji-smile me-2" style="color:#7c3aed"></i><strong>Edit Ucapan Selamat dan Hari Besar</strong></div>
    <div class="card-body">
        <form method="POST" action="<?= BASE_URL ?>/api/ucapan.php?action=update" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
            <input type="hidden" name="id" value="<?= $row['id'] ?>">
            <input type="hidden" name="return_month" value="<?= $retMonth ?>">
            <input type="hidden" name="return_year" value="<?= $retYear ?>">
            <div class="row g-3">
                <div class="col-12">
                    <label class="form-label">Judul Konten <span class="text-danger">*</span></label>
                    <input type="text" name="judul_konten" class="form-control" required value="<?= htmlspecialchars($row['judul_konten']) ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Waktu Unggah <span class="text-danger">*</span></label>
                    <input type="date" name="waktu_unggah" class="form-control" required value="<?= htmlspecialchars($row['waktu_unggah']) ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Link Instagram</label>
                    <input type="url" name="link_ig" class="form-control" placeholder="https://..." value="<?= htmlspecialchars($row['link_ig'] ?? '') ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Link Facebook</label>
                    <input type="url" name="link_fb" class="form-control" placeholder="https://..." value="<?= htmlspecialchars($row['link_fb'] ?? '') ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Link TikTok</label>
                    <input type="url" name="link_tiktok" class="form-control" placeholder="https://..." value="<?= htmlspecialchars($row['link_tiktok'] ?? '') ?>">
                </div>
                <div class="col-12">
                    <label class="form-label">Foto / Gambar Publikasi <small class="text-muted">(opsional — hanya tampil di Laporan BKHIT)</small></label>
                    <input type="file" name="bukti_gambar" id="file_edit_ucapan" class="form-control img-input" data-preview="#preview_edit_ucapan" accept="image/*">
                    <input type="hidden" name="existing_bukti_gambar" id="existing_edit_ucapan" value="<?= htmlspecialchars($row['bukti_gambar'] ?? '') ?>">
                    <div class="img-preview-wrap mt-2 <?= empty($row['bukti_gambar']) ? 'd-none' : '' ?>">
                        <button type="button" class="btn-remove-img" data-existing="#existing_edit_ucapan" data-file="#file_edit_ucapan" title="Hapus gambar" aria-label="Hapus gambar"><i class="bi bi-x-lg"></i></button>
                        <img src="<?= !empty($row['bukti_gambar']) ? UPLOAD_URL . htmlspecialchars($row['bukti_gambar']) : '' ?>" id="preview_edit_ucapan" class="img-preview <?= empty($row['bukti_gambar']) ? 'd-none' : '' ?>" alt="Foto publikasi">
                    </div>
                    <div class="form-text"><i class="bi bi-info-circle me-1"></i>Gambar ini hanya muncul di Laporan Publikasi BKHIT.</div>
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
document.querySelectorAll('.img-input').forEach(function(input) {
    input.addEventListener('change', function() {
        var preview = document.querySelector(this.dataset.preview);
        if (!preview || !this.files || !this.files[0]) return;
        var reader = new FileReader();
        reader.onload = function(e) { preview.src = e.target.result; preview.classList.remove('d-none'); };
        reader.readAsDataURL(this.files[0]);
    });
});
</script>
<?php include __DIR__ . '/../includes/footer.php'; ?>
