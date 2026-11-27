<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
requireAdmin();
$pageTitle = 'Edit Pengguna';
$pdo = getDB();
ensureUserPimpinanRole($pdo);
ensureUserJabatanColumn($pdo);
ensureUserProfileColumns($pdo);
$wilkerNames = $pdo->query("SELECT nama FROM wilker WHERE is_active=1 ORDER BY id")->fetchAll(PDO::FETCH_COLUMN);
$instansiOptions = array_values(array_unique(array_merge([APP_INSTANSI, APP_SHORT], $wilkerNames)));
$jabatanOptions = [
    'Kepala Balai',
    'Kepala Subbagian Tata Usaha',
    'Ketua Tim Kehumasan',
    'Pranata Humas',
    'Pejabat Karantina Hewan',
    'Pejabat Karantina Ikan',
    'Pejabat Karantina Tumbuhan',
    'Analis / Staf',
];

$id = (int)($_GET['id'] ?? 0);
if (!$id) { header('Location: ' . BASE_URL . '/admin/users.php'); exit; }
$stmt = $pdo->prepare("SELECT * FROM users WHERE id=? LIMIT 1");
$stmt->execute([$id]);
$row = $stmt->fetch();
if (!$row) { header('Location: ' . BASE_URL . '/admin/users.php'); exit; }
if ($row['role'] === 'admin' && !empty($row['is_super_admin']) && !isSuperAdmin()) {
    header('Location: ' . BASE_URL . '/admin/users.php?error=' . urlencode('Akun Admin Utama tidak dapat diubah oleh Admin biasa.'));
    exit;
}

include __DIR__ . '/../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="page-title mb-0">Edit Pengguna</h4>
        <div class="page-subtitle">Ubah data akun pengguna</div>
    </div>
    <a href="<?= BASE_URL ?>/admin/users.php" class="btn btn-sm btn-secondary">
        <i class="bi bi-arrow-left me-1"></i> Kembali
    </a>
</div>
<div class="card">
    <div class="card-header"><i class="bi bi-person me-2 text-primary"></i><strong>Edit Pengguna</strong></div>
    <div class="card-body">
        <form method="POST" action="<?= BASE_URL ?>/api/users_api.php?action=update" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
            <input type="hidden" name="id" value="<?= $row['id'] ?>">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
                    <input type="text" name="nama" class="form-control" required value="<?= htmlspecialchars($row['nama']) ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Role</label>
                    <select name="role" id="edit_u_role" class="form-select">
                        <option value="user" <?= $row['role'] === 'user' ? 'selected' : '' ?>>User</option>
                        <option value="admin" <?= $row['role'] === 'admin' ? 'selected' : '' ?>>Admin</option>
                        <option value="pimpinan" <?= $row['role'] === 'pimpinan' ? 'selected' : '' ?>>Pimpinan</option>
                    </select>
                </div>
                <div class="col-md-4 <?= $row['role'] === 'admin' ? '' : 'd-none' ?>" id="edit_u_admin_type_wrap">
                    <label class="form-label">Tingkatan Admin</label>
                    <select name="is_super_admin" id="edit_u_admin_type" class="form-select">
                        <option value="0" <?= empty($row['is_super_admin']) ? 'selected' : '' ?>>Admin (Biasa)</option>
                        <?php if (isSuperAdmin() || !empty($row['is_super_admin'])): ?>
                        <option value="1" <?= !empty($row['is_super_admin']) ? 'selected' : '' ?>>Admin Utama</option>
                        <?php endif; ?>
                    </select>
                </div>
                <?php
                    $curJab = $row['jabatan'] ?? '';
                    $isCustomJab = $curJab !== '' && !in_array($curJab, $jabatanOptions, true);
                ?>
                <div class="col-md-6">
                    <label class="form-label">Jabatan</label>
                    <select name="jabatan_select" id="edit_u_jabatan_select" class="form-select">
                        <option value="">-- Pilih Jabatan --</option>
                        <?php foreach ($jabatanOptions as $jab): ?>
                        <option value="<?= htmlspecialchars($jab) ?>" <?= $curJab === $jab ? 'selected' : '' ?>><?= htmlspecialchars($jab) ?></option>
                        <?php endforeach; ?>
                        <option value="__custom__" <?= $isCustomJab ? 'selected' : '' ?>>Lainnya (Isi Sendiri)...</option>
                    </select>
                    <input type="text" name="jabatan_custom" id="edit_u_jabatan_custom"
                           class="form-control mt-2 <?= $isCustomJab ? '' : 'd-none' ?>"
                           placeholder="Ketik nama jabatan..."
                           value="<?= $isCustomJab ? htmlspecialchars($curJab) : '' ?>">
                </div>
                <?php
                    $curInst = $row['instansi'] ?? '';
                    $isCustomInst = $curInst !== '' && !in_array($curInst, $instansiOptions, true);
                ?>
                <div class="col-md-6">
                    <label class="form-label">Instansi / Unit Kerja</label>
                    <select name="instansi_select" id="edit_u_instansi_select" class="form-select">
                        <option value="">-- Pilih Instansi / Unit Kerja --</option>
                        <?php foreach ($instansiOptions as $ins): ?>
                        <option value="<?= htmlspecialchars($ins) ?>" <?= $curInst === $ins ? 'selected' : '' ?>><?= htmlspecialchars($ins) ?></option>
                        <?php endforeach; ?>
                        <option value="__custom__" <?= $isCustomInst ? 'selected' : '' ?>>Lainnya (Isi Sendiri)...</option>
                    </select>
                    <input type="text" name="instansi_custom" id="edit_u_instansi_custom"
                           class="form-control mt-2 <?= $isCustomInst ? '' : 'd-none' ?>"
                           placeholder="Ketik instansi / unit kerja..."
                           value="<?= $isCustomInst ? htmlspecialchars($curInst) : '' ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Email</label>
                    <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($row['email'] ?? '') ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label">No. Telp</label>
                    <input type="text" name="no_telp" class="form-control" value="<?= htmlspecialchars($row['no_telp'] ?? '') ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Alamat Rumah</label>
                    <textarea name="alamat_rumah" class="form-control" rows="2"><?= htmlspecialchars($row['alamat_rumah'] ?? '') ?></textarea>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Foto Profil <small class="text-muted">(Opsional)</small></label>
                    <?php if (!empty($row['foto_profil'])): ?>
                    <div class="mb-2"><img src="<?= UPLOAD_URL . htmlspecialchars($row['foto_profil']) ?>" alt="Foto" style="width:52px;height:52px;object-fit:cover;border-radius:50%;border:1px solid #cbd5e1;"></div>
                    <?php endif; ?>
                    <input type="file" name="foto_profil" class="form-control" accept="image/*">
                </div>
                <div class="col-12">
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" name="is_active" id="is_active" value="1" <?= $row['is_active'] ? 'checked' : '' ?>>
                        <label class="form-check-label" for="is_active">Akun Aktif</label>
                    </div>
                </div>
                <div class="col-12 d-flex gap-2">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>Simpan Perubahan</button>
                    <a href="<?= BASE_URL ?>/admin/users.php" class="btn btn-secondary">Kembali</a>
                </div>
            </div>
        </form>
    </div>
</div>
<script>
document.getElementById('edit_u_role')?.addEventListener('change', function() {
    var wrap = document.getElementById('edit_u_admin_type_wrap');
    var sel  = document.getElementById('edit_u_admin_type');
    if (!wrap) return;
    if (this.value === 'admin') {
        wrap.classList.remove('d-none');
    } else {
        wrap.classList.add('d-none');
        if (sel) sel.value = '0';
    }
});
document.getElementById('edit_u_jabatan_select')?.addEventListener('change', function() {
    var inp = document.getElementById('edit_u_jabatan_custom');
    if (!inp) return;
    if (this.value === '__custom__') {
        inp.classList.remove('d-none');
        inp.focus();
    } else {
        inp.classList.add('d-none');
        inp.value = '';
    }
});
document.getElementById('edit_u_instansi_select')?.addEventListener('change', function() {
    var inp = document.getElementById('edit_u_instansi_custom');
    if (!inp) return;
    if (this.value === '__custom__') {
        inp.classList.remove('d-none');
        inp.focus();
    } else {
        inp.classList.add('d-none');
        inp.value = '';
    }
});
</script>
<?php include __DIR__ . '/../includes/footer.php'; ?>
