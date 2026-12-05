<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/jenis_kegiatan.php';
requireAdmin();

$pageTitle = 'Edit Jenis Kegiatan';
$pdo = getDB();
ensureJenisKegiatanTable($pdo);
$kategoriKegiatan = $pdo->query("SELECT id, nama FROM jenis_kegiatan WHERE parent_id IS NULL ORDER BY id")->fetchAll();
$id = (int)($_GET['id'] ?? 0);
if (!$id) {
    header('Location: ' . BASE_URL . '/admin/jenis_kegiatan.php');
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM jenis_kegiatan WHERE id = ? AND parent_id IS NOT NULL LIMIT 1");
$stmt->execute([$id]);
$jenis = $stmt->fetch();
if (!$jenis) {
    header('Location: ' . BASE_URL . '/admin/jenis_kegiatan.php');
    exit;
}

include __DIR__ . '/../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="page-title mb-0">Edit Jenis Kegiatan</h4>
        <div class="page-subtitle">Ubah data jenis kegiatan</div>
    </div>
</div>
<?php if (!empty($_GET['error'])): ?>
<div class="alert alert-danger"><?= htmlspecialchars($_GET['error']) ?></div>
<?php endif; ?>
<div class="card">
    <div class="card-header"><i class="bi bi-calendar2-check me-2 text-primary"></i><strong>Edit Jenis Kegiatan</strong></div>
    <div class="card-body">
        <form method="POST" action="<?= BASE_URL ?>/api/jenis_kegiatan_api.php?action=update">
            <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
            <input type="hidden" name="id" value="<?= (int)$jenis['id'] ?>">
            <div class="row g-3">
                <div class="col-12">
                    <label class="form-label">Nama Jenis Kegiatan <span class="text-danger">*</span></label>
                    <input type="text" name="nama" class="form-control" maxlength="100" required value="<?= htmlspecialchars($jenis['nama']) ?>">
                </div>
                <div class="col-12">
                    <label class="form-label">Kelompok Kegiatan <span class="text-danger">*</span></label>
                    <select name="kategori_kegiatan_id" class="form-select" required>
                        <?php foreach ($kategoriKegiatan as $kategori): ?>
                        <option value="<?= (int)$kategori['id'] ?>" <?= (int)$jenis['parent_id'] === (int)$kategori['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars(preg_replace('/^Kegiatan\s+/i', '', $kategori['nama'])) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12">
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" name="is_active" id="is_active" value="1" <?= $jenis['is_active'] ? 'checked' : '' ?>>
                        <label class="form-check-label" for="is_active">Aktif</label>
                    </div>
                </div>
                <div class="col-12 d-flex gap-2">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>Simpan Perubahan</button>
                    <a href="<?= BASE_URL ?>/admin/jenis_kegiatan.php" class="btn btn-secondary">Kembali</a>
                </div>
            </div>
        </form>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
