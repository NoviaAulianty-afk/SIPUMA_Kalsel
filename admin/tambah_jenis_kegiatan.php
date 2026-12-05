<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/jenis_kegiatan.php';
requireAdmin();

$pdo = getDB();
ensureJenisKegiatanTable($pdo);
$kategoriKegiatan = $pdo->query("SELECT id, nama FROM jenis_kegiatan WHERE parent_id IS NULL ORDER BY id")->fetchAll();
$pageTitle = 'Tambah Jenis Kegiatan';
$backUrl = getReturnUrl(BASE_URL . '/admin/jenis_kegiatan.php');
include __DIR__ . '/../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="page-title mb-0">Tambah Jenis Kegiatan</h4>
        <div class="page-subtitle">Tambahkan jenis kegiatan baru</div>
    </div>
</div>
<?php if (!empty($_GET['error'])): ?>
<div class="alert alert-danger"><?= htmlspecialchars($_GET['error']) ?></div>
<?php endif; ?>
<div class="card card-accent-sky">
    <div class="card-header"><i class="bi bi-calendar2-check me-2 text-primary"></i><strong>Form Tambah Jenis Kegiatan</strong></div>
    <div class="card-body">
        <form method="POST" action="<?= BASE_URL ?>/api/jenis_kegiatan_api.php?action=create">
            <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
            <div class="row g-3">
                <div class="col-12">
                    <label class="form-label">Nama Jenis Kegiatan <span class="text-danger">*</span></label>
                    <input type="text" name="nama" class="form-control" maxlength="100" required autofocus placeholder="Masukkan nama jenis kegiatan...">
                </div>
                <div class="col-12">
                    <label class="form-label">Kelompok Kegiatan <span class="text-danger">*</span></label>
                    <select name="kategori_kegiatan_id" class="form-select" required>
                        <option value="">-- Pilih Internal atau Eksternal --</option>
                        <?php foreach ($kategoriKegiatan as $kategori): ?>
                        <option value="<?= (int)$kategori['id'] ?>" <?= (int)($_GET['kategori_id'] ?? 0) === (int)$kategori['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars(preg_replace('/^Kegiatan\s+/i', '', $kategori['nama'])) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12">
                    <div class="form-text">Pilih kelompoknya agar jenis kegiatan muncul pada kelompok yang sesuai di Agenda user.</div>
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
