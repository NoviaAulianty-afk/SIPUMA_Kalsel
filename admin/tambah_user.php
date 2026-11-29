<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
requireAdmin();

$pageTitle = 'Tambah Pengguna';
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
$backUrl = getReturnUrl(BASE_URL . '/admin/users.php');

include __DIR__ . '/../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="page-title mb-0">Tambah Pengguna</h4>
        <div class="page-subtitle">Buat akun pengguna baru aplikasi <?= APP_NAME ?></div>
    </div>
</div>
<div class="card card-accent-sky">
    <div class="card-header"><i class="bi bi-person-plus me-2 text-primary"></i><strong>Form Tambah Pengguna</strong></div>
    <div class="card-body">
        <form method="POST" action="<?= BASE_URL ?>/api/users_api.php?action=create" enctype="multipart/form-data" autocomplete="off">
            <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
                    <input type="text" name="nama" class="form-control" required autofocus autocomplete="off">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Username <span class="text-danger">*</span></label>
                    <input type="text" name="username" class="form-control" required autocomplete="off" readonly onfocus="this.removeAttribute('readonly');">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Password <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <input type="password" name="password" id="add_u_password" class="form-control" required minlength="6" placeholder="Minimal 6 karakter" autocomplete="new-password" readonly onfocus="this.removeAttribute('readonly');">
                        <button type="button" class="btn btn-outline-secondary" id="btnToggleAddPwd" title="Lihat/Sembunyikan Password">
                            <i class="bi bi-eye-slash"></i>
                        </button>
                    </div>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Role <span class="text-danger">*</span></label>
                    <select name="role" id="add_u_role" class="form-select">
                        <option value="user">User (Petugas)</option>
                        <option value="admin">Admin</option>
                        <option value="pimpinan">Pimpinan</option>
                    </select>
                </div>
                <div class="col-md-6 d-none" id="add_u_admin_type_wrap">
                    <label class="form-label">Tingkatan Admin <span class="text-danger">*</span></label>
                    <select name="is_super_admin" id="add_u_admin_type" class="form-select">
                        <option value="0">Admin (Biasa)</option>
                        <?php if (isSuperAdmin()): ?>
                        <option value="1">Admin Utama</option>
                        <?php endif; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Jabatan</label>
                    <select name="jabatan_select" id="add_u_jabatan_select" class="form-select">
                        <option value="">-- Pilih Jabatan --</option>
                        <?php foreach ($jabatanOptions as $jab): ?>
                        <option value="<?= htmlspecialchars($jab) ?>"><?= htmlspecialchars($jab) ?></option>
                        <?php endforeach; ?>
                        <option value="__custom__">Lainnya (Isi Sendiri)...</option>
                    </select>
                    <input type="text" name="jabatan_custom" id="add_u_jabatan_custom"
                           class="form-control mt-2 d-none" placeholder="Ketik nama jabatan...">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Instansi / Unit Kerja</label>
                    <select name="instansi_select" id="add_u_instansi_select" class="form-select">
                        <option value="">-- Pilih Instansi / Unit Kerja --</option>
                        <?php foreach ($instansiOptions as $ins): ?>
                        <option value="<?= htmlspecialchars($ins) ?>"><?= htmlspecialchars($ins) ?></option>
                        <?php endforeach; ?>
                        <option value="__custom__">Lainnya (Isi Sendiri)...</option>
                    </select>
                    <input type="text" name="instansi_custom" id="add_u_instansi_custom"
                           class="form-control mt-2 d-none" placeholder="Ketik instansi / unit kerja...">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Email</label>
                    <input type="email" name="email" class="form-control" placeholder="nama@email.com">
                </div>
                <div class="col-md-6">
                    <label class="form-label">No. Telp</label>
                    <input type="text" name="no_telp" class="form-control" placeholder="0812...">
                </div>
                <div class="col-12">
                    <label class="form-label">Alamat Rumah</label>
                    <textarea name="alamat_rumah" class="form-control" rows="2" placeholder="Masukkan alamat rumah..."></textarea>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Foto Profil <span class="text-muted">(Opsional)</span></label>
                    <input type="file" name="foto_profil" class="form-control" accept="image/*">
                </div>
                <div class="col-12 d-flex gap-2">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>Simpan</button>
                    <a href="<?= htmlspecialchars($backUrl) ?>" class="btn btn-secondary">Batal / Kembali</a>
                </div>
            </div>
        </form>
    </div>
</div>
<script>
document.getElementById('btnToggleAddPwd')?.addEventListener('click', function() {
    const inp = document.getElementById('add_u_password');
    if (!inp) return;
    const isPwd = inp.type === 'password';
    inp.type = isPwd ? 'text' : 'password';
    this.innerHTML = isPwd ? '<i class="bi bi-eye"></i>' : '<i class="bi bi-eye-slash"></i>';
});
document.getElementById('add_u_role')?.addEventListener('change', function() {
    const wrap = document.getElementById('add_u_admin_type_wrap');
    const sel  = document.getElementById('add_u_admin_type');
    if (!wrap) return;
    if (this.value === 'admin') {
        wrap.classList.remove('d-none');
    } else {
        wrap.classList.add('d-none');
        if (sel) sel.value = '0';
    }
});
document.getElementById('add_u_jabatan_select')?.addEventListener('change', function() {
    const inp = document.getElementById('add_u_jabatan_custom');
    if (this.value === '__custom__') { inp.classList.remove('d-none'); inp.focus(); }
    else { inp.classList.add('d-none'); inp.value = ''; }
});
document.getElementById('add_u_instansi_select')?.addEventListener('change', function() {
    const inp = document.getElementById('add_u_instansi_custom');
    if (this.value === '__custom__') { inp.classList.remove('d-none'); inp.focus(); }
    else { inp.classList.add('d-none'); inp.value = ''; }
});
</script>
<?php include __DIR__ . '/../includes/footer.php'; ?>
