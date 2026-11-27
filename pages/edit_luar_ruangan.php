<?php
// pages/edit_luar_ruangan.php — Form edit khusus Luar Ruangan
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
requireLogin();
$pageTitle = 'Edit Publikasi Luar Ruangan';
$pdo = getDB();

$id = (int)($_GET['id'] ?? 0);
if (!$id) { header('Location: ' . BASE_URL . '/pages/laporan_bkhit.php#publikasi-luar-ruangan'); exit; }
$stmt = $pdo->prepare("SELECT * FROM luar_ruangan WHERE id=? LIMIT 1");
$stmt->execute([$id]);
$row = $stmt->fetch();
if (!$row) { header('Location: ' . BASE_URL . '/pages/laporan_bkhit.php#publikasi-luar-ruangan'); exit; }
requireAdminCanModifyCreator($pdo, $row['created_by'] ?? null, BASE_URL . '/pages/laporan_bkhit.php#publikasi-luar-ruangan');

$retMonth = (int)($_GET['month'] ?? 0);
$retYear  = (int)($_GET['year']  ?? 0);
$retFilter = ($retMonth && $retYear) ? "?month=$retMonth&year=$retYear" : '';
$backUrl   = getReturnUrl(BASE_URL . '/pages/laporan_bkhit.php' . $retFilter, '#publikasi-luar-ruangan');

$jenisLuarOptions = [
    'billboard'          => 'Billboard / Baliho / Videotron',
    'spanduk'            => 'Spanduk',
    'banner'             => 'Banner (Roll Banner/X Banner) / Banner Elektronik di TV Ruang Publik',
    'poster'             => 'Poster / Leaflet',
    'iklan_transportasi' => 'Iklan di Transportasi Umum',
];

include __DIR__ . '/../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="page-title mb-0">Edit Publikasi Luar Ruangan</h4>
        <div class="page-subtitle">Ubah data luar ruangan yang sudah diinput</div>
    </div>
    <a href="<?= htmlspecialchars($backUrl) ?>" class="btn btn-sm btn-secondary">
        <i class="bi bi-arrow-left me-1"></i> Kembali
    </a>
</div>

<div class="card">
    <div class="card-header"><i class="bi bi-signpost me-2 text-primary"></i><strong>Edit Luar Ruangan</strong></div>
    <div class="card-body">
        <form method="POST" action="<?= BASE_URL ?>/api/luar_ruangan.php?action=update">
            <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
            <input type="hidden" name="id" value="<?= $row['id'] ?>">
            <input type="hidden" name="return_month" value="<?= $retMonth ?>">
            <input type="hidden" name="return_year" value="<?= $retYear ?>">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Jenis <span class="text-danger">*</span></label>
                    <select name="jenis" class="form-select" required>
                        <option value="">-- Pilih Jenis --</option>
                        <?php foreach ($jenisLuarOptions as $k => $v): ?>
                        <option value="<?= $k ?>" <?= $row['jenis'] === $k ? 'selected' : '' ?>><?= $v ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Bulan <span class="text-danger">*</span></label>
                    <select name="bulan" class="form-select" required>
                        <?php foreach (MONTHS_ID as $k => $v): ?>
                        <option value="<?= $k ?>" <?= $row['bulan'] == $k ? 'selected' : '' ?>><?= $v ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Tahun <span class="text-danger">*</span></label>
                    <select name="tahun" class="form-select" required>
                        <?php foreach (range(date('Y'), 2020) as $y): ?>
                        <option value="<?= $y ?>" <?= $row['tahun'] == $y ? 'selected' : '' ?>><?= $y ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label">Tema <span class="text-danger">*</span></label>
                    <input type="text" name="tema" class="form-control" required value="<?= htmlspecialchars($row['tema']) ?>" placeholder="Deskripsi tema atau konten">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Jumlah <span class="text-danger">*</span></label>
                    <input type="number" name="jumlah" class="form-control" required min="1" value="<?= $row['jumlah'] ?>">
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
