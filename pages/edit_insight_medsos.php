<?php
// pages/edit_insight_medsos.php — Form edit Insight Akun Media Sosial
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
requireLogin();
$pageTitle = 'Edit Data Insight Media Sosial';
$pdo = getDB();

$id = (int)($_GET['id'] ?? 0);
if (!$id) { header('Location: ' . BASE_URL . '/pages/laporan_berita.php#insight-akun-media-sosial'); exit; }

$stmt = $pdo->prepare("SELECT * FROM insight_akun_media_sosial WHERE id=? LIMIT 1");
$stmt->execute([$id]);
$row = $stmt->fetch();
if (!$row) { header('Location: ' . BASE_URL . '/pages/laporan_berita.php#insight-akun-media-sosial'); exit; }
requireAdminCanModifyCreator($pdo, $row['created_by'] ?? null, BASE_URL . '/pages/laporan_berita.php#insight-akun-media-sosial');

$retMonth = (int)($_GET['month'] ?? 0);
$retYear  = (int)($_GET['year']  ?? 0);
$retFilter = ($retMonth && $retYear) ? "?month=$retMonth&year=$retYear" : '';
$backUrl   = getReturnUrl(BASE_URL . '/pages/laporan_berita.php' . $retFilter, '#insight-akun-media-sosial');

include __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="page-title mb-0">Edit Data Insight Media Sosial</h4>
        <div class="page-subtitle">Ubah data insight akun media sosial yang sudah diinput</div>
    </div>
    <a href="<?= htmlspecialchars($backUrl) ?>" class="btn btn-sm btn-secondary">
        <i class="bi bi-arrow-left me-1"></i> Kembali
    </a>
</div>

<div class="card">
    <div class="card-header"><i class="bi bi-share me-2 text-primary"></i><strong>Edit Insight Akun Media Sosial</strong></div>
    <div class="card-body">
        <form method="POST" action="<?= BASE_URL ?>/api/insight_akun_media_sosial.php?action=update">
            <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
            <input type="hidden" name="id" value="<?= $row['id'] ?>">
            <input type="hidden" name="return_month" value="<?= $retMonth ?>">
            <input type="hidden" name="return_year" value="<?= $retYear ?>">
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label">Tanggal Kegiatan <span class="text-danger">*</span></label>
                    <input type="date" name="tanggal_kegiatan" class="form-control" required value="<?= htmlspecialchars($row['tanggal_kegiatan']) ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Platform <span class="text-danger">*</span></label>
                    <input type="text" name="platform" class="form-control" required value="<?= htmlspecialchars($row['platform']) ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Jumlah</label>
                    <input type="number" name="jumlah" class="form-control" min="0" value="<?= (int)($row['jumlah'] ?? 0) ?>">
                </div>
                <div class="col-12">
                    <label class="form-label">Link Hasil Kegiatan</label>
                    <input type="url" name="link_hasil_kegiatan" class="form-control" placeholder="https://..." value="<?= htmlspecialchars($row['link_hasil_kegiatan'] ?? '') ?>">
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
