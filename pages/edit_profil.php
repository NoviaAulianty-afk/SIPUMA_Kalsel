<?php
// pages/edit_profil.php - Halaman Form Edit Informasi Akun (Admin, User, Pimpinan)
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
requireLogin();

$pageTitle = 'Edit Informasi Akun';
$pdo = getDB();
ensureUserPimpinanRole($pdo);
ensureUserProfileColumns($pdo);

$sessionUser = currentUser();
$errorProf = '';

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
$wilkerNames = $pdo->query("SELECT nama FROM wilker WHERE is_active=1 ORDER BY id")->fetchAll(PDO::FETCH_COLUMN);
$instansiOptions = array_values(array_unique(array_merge([APP_INSTANSI, APP_SHORT], $wilkerNames)));

$backUrl = getReturnUrl(BASE_URL . '/pages/profil.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $nama     = trim($_POST['nama'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $jabSel   = trim($_POST['jabatan_select'] ?? '');
    $jabCust  = trim($_POST['jabatan_custom'] ?? '');
    $jabatan  = ($jabSel === '__custom__') ? ($jabCust ?: null) : ($jabSel ?: null);
    $instSel  = trim($_POST['instansi_select'] ?? '');
    $instCust = trim($_POST['instansi_custom'] ?? '');
    $instansi = ($instSel === '__custom__') ? ($instCust ?: null) : ($instSel ?: null);
    $email    = trim($_POST['email'] ?? '') ?: null;
    $noTelp   = trim($_POST['no_telp'] ?? '') ?: null;
    $alamat   = trim($_POST['alamat_rumah'] ?? '') ?: null;

    if (!$nama || !$username) {
        $errorProf = 'Nama lengkap dan username wajib diisi.';
    } elseif ($email !== null && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errorProf = 'Format email tidak valid.';
    } else {
        $chkUser = $pdo->prepare("SELECT id FROM users WHERE username = ? AND id != ?");
        $chkUser->execute([$username, $sessionUser['id']]);
        if ($chkUser->fetch()) {
            $errorProf = 'Username sudah digunakan pengguna lain.';
        } else {
            $fotoPath = null;
            $hasNewPhoto = !empty($_FILES['foto_profil']) && $_FILES['foto_profil']['error'] !== UPLOAD_ERR_NO_FILE;
            if ($hasNewPhoto) {
                $fotoPath = uploadImage('foto_profil', 'profil');
                if (!$fotoPath) {
                    $errorProf = 'Gagal mengunggah foto profil. Pastikan file berupa gambar (JPG/PNG/GIF/WEBP, maks 5MB).';
                }
            }

            $removePhoto = !empty($_POST['remove_foto_profil']) && $_POST['remove_foto_profil'] === '1';
            if ($errorProf === '') {
                if ($fotoPath !== null) {
                    $pdo->prepare("UPDATE users SET nama=?, username=?, jabatan=?, instansi=?, foto_profil=?, email=?, no_telp=?, alamat_rumah=? WHERE id=?")
                        ->execute([$nama, $username, $jabatan, $instansi, $fotoPath, $email, $noTelp, $alamat, $sessionUser['id']]);
                } elseif ($removePhoto) {
                    $pdo->prepare("UPDATE users SET nama=?, username=?, jabatan=?, instansi=?, foto_profil=NULL, email=?, no_telp=?, alamat_rumah=? WHERE id=?")
                        ->execute([$nama, $username, $jabatan, $instansi, $email, $noTelp, $alamat, $sessionUser['id']]);
                } else {
                    $pdo->prepare("UPDATE users SET nama=?, username=?, jabatan=?, instansi=?, email=?, no_telp=?, alamat_rumah=? WHERE id=?")
                        ->execute([$nama, $username, $jabatan, $instansi, $email, $noTelp, $alamat, $sessionUser['id']]);
                }
                $_SESSION['user_nama']     = $nama;
                $_SESSION['user_username'] = $username;
                logActivity('edit', 'users', $sessionUser['id'], 'Perbarui profil sendiri: nama, username, jabatan, instansi, email, telepon, alamat' . ($hasNewPhoto ? ', foto profil' : ''));
                header('Location: ' . BASE_URL . '/pages/profil.php?success=' . urlencode('Informasi profil berhasil diperbarui.'));
                exit;
            }
        }
    }
}

$stUser = $pdo->prepare("SELECT * FROM users WHERE id=? LIMIT 1");
$stUser->execute([$sessionUser['id']]);
$u = $stUser->fetch();

$curJab = $u['jabatan'] ?? '';
$isCustomJab = $curJab !== '' && !in_array($curJab, $jabatanOptions, true);

$curInst = $u['instansi'] ?? '';
$isCustomInst = $curInst !== '' && !in_array($curInst, $instansiOptions, true);

include __DIR__ . '/../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="page-title mb-0">Edit Informasi Akun</h4>
        <div class="page-subtitle">Perbarui foto profil, nama, kontak, jabatan, dan alamat Anda</div>
    </div>
</div>

<div class="card card-accent-sky">
    <div class="card-header"><i class="bi bi-pencil-square me-2 text-primary"></i><strong>Form Edit Informasi Akun</strong></div>
    <div class="card-body">
        <?php if ($errorProf): ?>
        <div class="alert alert-danger d-flex gap-2 py-2"><i class="bi bi-exclamation-triangle-fill"></i><?= htmlspecialchars($errorProf) ?></div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
            <div class="row g-3">
                <div class="col-12 text-center pb-3 border-bottom">
                    <input type="hidden" name="remove_foto_profil" id="remove_foto_profil_edit" value="0">
                    <div class="mb-2">
                        <div class="img-preview-wrap <?= empty($u['foto_profil']) ? 'd-none' : '' ?>">
                            <button type="button" class="btn-remove-img" data-remove="#remove_foto_profil_edit" data-file="#file_foto_profil_edit" title="Hapus foto profil" aria-label="Hapus foto profil"><i class="bi bi-x-lg"></i></button>
                            <img id="prev_foto_profil" src="<?= !empty($u['foto_profil']) ? UPLOAD_URL . htmlspecialchars($u['foto_profil']) : '' ?>" alt="Foto Profil"
                                 class="mx-auto d-block <?= empty($u['foto_profil']) ? 'd-none' : '' ?>" style="width:90px;height:90px;object-fit:cover;border-radius:50%;border:2px solid #cbd5e1;">
                        </div>
                    </div>
                    <div class="mx-auto" style="max-width:340px;">
                        <label class="form-label small mb-1">Foto Profil <span class="text-muted">(Opsional)</span></label>
                        <input type="file" name="foto_profil" id="file_foto_profil_edit" class="form-control form-control-sm img-input" accept="image/*" data-preview="#prev_foto_profil" data-remove="#remove_foto_profil_edit">
                    </div>
                </div>

                <div class="col-md-6">
                    <label class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
                    <input type="text" name="nama" class="form-control" required value="<?= htmlspecialchars($u['nama']) ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Username <span class="text-danger">*</span></label>
                    <input type="text" name="username" class="form-control" required value="<?= htmlspecialchars($u['username']) ?>">
                </div>

                <div class="col-md-6">
                    <label class="form-label">Email</label>
                    <input type="email" name="email" class="form-control" placeholder="nama@email.com" value="<?= htmlspecialchars($u['email'] ?? '') ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label">No. Telp</label>
                    <input type="text" name="no_telp" class="form-control" placeholder="0812..." value="<?= htmlspecialchars($u['no_telp'] ?? '') ?>">
                </div>

                <div class="col-md-6">
                    <label class="form-label">Jabatan / Posisi</label>
                    <select name="jabatan_select" id="prof_jabatan_select" class="form-select">
                        <option value="">-- Pilih Jabatan --</option>
                        <?php foreach ($jabatanOptions as $jab): ?>
                        <option value="<?= htmlspecialchars($jab) ?>" <?= $curJab === $jab ? 'selected' : '' ?>><?= htmlspecialchars($jab) ?></option>
                        <?php endforeach; ?>
                        <option value="__custom__" <?= $isCustomJab ? 'selected' : '' ?>>Lainnya (Isi Sendiri)...</option>
                    </select>
                    <input type="text" name="jabatan_custom" id="prof_jabatan_custom"
                           class="form-control mt-2 <?= $isCustomJab ? '' : 'd-none' ?>"
                           placeholder="Ketik nama jabatan..."
                           value="<?= $isCustomJab ? htmlspecialchars($curJab) : '' ?>">
                </div>

                <div class="col-md-6">
                    <label class="form-label">Instansi / Unit Kerja</label>
                    <select name="instansi_select" id="prof_instansi_select" class="form-select">
                        <option value="">-- Pilih Instansi / Unit Kerja --</option>
                        <?php foreach ($instansiOptions as $ins): ?>
                        <option value="<?= htmlspecialchars($ins) ?>" <?= $curInst === $ins ? 'selected' : '' ?>><?= htmlspecialchars($ins) ?></option>
                        <?php endforeach; ?>
                        <option value="__custom__" <?= $isCustomInst ? 'selected' : '' ?>>Lainnya (Isi Sendiri)...</option>
                    </select>
                    <input type="text" name="instansi_custom" id="prof_instansi_custom"
                           class="form-control mt-2 <?= $isCustomInst ? '' : 'd-none' ?>"
                           placeholder="Ketik instansi / unit kerja..."
                           value="<?= $isCustomInst ? htmlspecialchars($curInst) : '' ?>">
                </div>

                <div class="col-12">
                    <label class="form-label">Alamat Rumah</label>
                    <textarea name="alamat_rumah" class="form-control" rows="2" placeholder="Masukkan alamat rumah lengkap..."><?= htmlspecialchars($u['alamat_rumah'] ?? '') ?></textarea>
                </div>

                <div class="col-12 d-flex gap-2">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>Simpan Perubahan</button>
                    <a href="<?= htmlspecialchars($backUrl) ?>" class="btn btn-secondary">Batal / Kembali</a>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
document.getElementById('prof_jabatan_select')?.addEventListener('change', function() {
    var inp = document.getElementById('prof_jabatan_custom');
    if (!inp) return;
    if (this.value === '__custom__') { inp.classList.remove('d-none'); inp.focus(); }
    else { inp.classList.add('d-none'); inp.value = ''; }
});
document.getElementById('prof_instansi_select')?.addEventListener('change', function() {
    var inp = document.getElementById('prof_instansi_custom');
    if (!inp) return;
    if (this.value === '__custom__') { inp.classList.remove('d-none'); inp.focus(); }
    else { inp.classList.add('d-none'); inp.value = ''; }
});
document.querySelectorAll('.img-input').forEach(function(input) {
    input.addEventListener('change', function() {
        var preview = document.querySelector(this.dataset.preview);
        if (!preview) return;
        if (this.files && this.files[0]) {
            var reader = new FileReader();
            reader.onload = function(e) {
                preview.src = e.target.result;
                preview.classList.remove('d-none');
                preview.classList.add('d-block');
            };
            reader.readAsDataURL(this.files[0]);
        }
    });
});
</script>
<?php include __DIR__ . '/../includes/footer.php'; ?>
