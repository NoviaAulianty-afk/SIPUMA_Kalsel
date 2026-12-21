<?php
// pages/profil.php - Informasi Akun (View + Edit Modal) & Ganti Password
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
requireLogin();

$pageTitle = 'Profil Saya';
$pdo = getDB();
ensureUserPimpinanRole($pdo);
ensureUserProfileColumns($pdo);

$sessionUser = currentUser();
$errorPwd = '';
$successPwd = '';
$errorProf = '';
$successProf = '';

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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $actionType = $_POST['action_type'] ?? 'password';

    if ($actionType === 'profile') {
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

                if ($errorProf === '') {
                    if ($fotoPath !== null) {
                        $pdo->prepare("UPDATE users SET nama=?, username=?, jabatan=?, instansi=?, foto_profil=?, email=?, no_telp=?, alamat_rumah=? WHERE id=?")
                            ->execute([$nama, $username, $jabatan, $instansi, $fotoPath, $email, $noTelp, $alamat, $sessionUser['id']]);
                    } else {
                        $pdo->prepare("UPDATE users SET nama=?, username=?, jabatan=?, instansi=?, email=?, no_telp=?, alamat_rumah=? WHERE id=?")
                            ->execute([$nama, $username, $jabatan, $instansi, $email, $noTelp, $alamat, $sessionUser['id']]);
                    }
                    $_SESSION['user_nama']     = $nama;
                    $_SESSION['user_username'] = $username;
                    logActivity('edit', 'users', $sessionUser['id'], 'Perbarui profil sendiri: nama, username, jabatan, instansi, email, telepon, alamat' . ($hasNewPhoto ? ', foto profil' : ''));
                    $successProf = 'Informasi profil berhasil diperbarui.';
                }
            }
        }
    } else {
        $oldPwd  = $_POST['old_password'] ?? '';
        $newPwd  = $_POST['new_password'] ?? '';
        $confPwd = $_POST['confirm_password'] ?? '';

        $stmt = $pdo->prepare("SELECT password FROM users WHERE id=? LIMIT 1");
        $stmt->execute([$sessionUser['id']]);
        $dbAuth = $stmt->fetch();

        if (!$dbAuth || !password_verify($oldPwd, $dbAuth['password'])) {
            $errorPwd = 'Password lama tidak benar.';
        } elseif (strlen($newPwd) < 6) {
            $errorPwd = 'Password baru minimal 6 karakter.';
        } elseif ($newPwd !== $confPwd) {
            $errorPwd = 'Konfirmasi password tidak cocok.';
        } else {
            $hash = password_hash($newPwd, PASSWORD_BCRYPT, ['cost' => 12]);
            $pwdEnc = encryptPasswordForAdmin($newPwd);
            $pdo->prepare("UPDATE users SET password=?, password_enc=? WHERE id=?")->execute([$hash, $pwdEnc, $sessionUser['id']]);
            logActivity('edit', 'users', $sessionUser['id'], 'Ganti password sendiri');
            $successPwd = 'Password berhasil diubah.';
        }
    }
}

// Ambil data lengkap akun dari DB
$stUser = $pdo->prepare("SELECT * FROM users WHERE id=? LIMIT 1");
$stUser->execute([$sessionUser['id']]);
$u = $stUser->fetch();
$roleBadge = $u['role'] === 'admin' ? 'warning text-dark' : ($u['role'] === 'pimpinan' ? 'info text-dark' : 'primary');

$curJab = $u['jabatan'] ?? '';
$isCustomJab = $curJab !== '' && !in_array($curJab, $jabatanOptions, true);

$curInst = $u['instansi'] ?? '';
$isCustomInst = $curInst !== '' && !in_array($curInst, $instansiOptions, true);

include __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="page-title mb-0">Profil Saya</h4>
        <div class="page-subtitle">Informasi akun lengkap dan pengaturan keamanan</div>
    </div>
</div>

<div class="row g-4">
    <!-- Kiri: Informasi Akun -->
    <div class="col-12 col-lg-7">
        <div class="card card-accent-sky h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <div><i class="bi bi-person-circle me-2 text-primary"></i><strong>Informasi Akun</strong></div>
                <span class="badge bg-<?= !empty($u['is_active']) ? 'success' : 'danger' ?>">
                    <?= !empty($u['is_active']) ? 'Aktif' : 'Nonaktif' ?>
                </span>
            </div>
            <div class="card-body position-relative">
                <?php if ($errorProf): ?>
                <div class="alert alert-danger d-flex gap-2 py-2"><i class="bi bi-exclamation-triangle-fill"></i><?= htmlspecialchars($errorProf) ?></div>
                <?php endif; ?>
                <?php if ($successProf): ?>
                <div class="alert alert-success d-flex gap-2 py-2"><i class="bi bi-check-circle-fill"></i><?= htmlspecialchars($successProf) ?></div>
                <?php endif; ?>

                <!-- Tombol Edit (ikon pensil) di pojok kanan atas area foto profil -->
                <div class="d-flex justify-content-end mb-1">
                    <a href="<?= BASE_URL ?>/pages/edit_profil.php" class="btn btn-sm btn-warning" style="display:inline-flex !important;" title="Edit Informasi Akun">
                        <i class="bi bi-pencil-fill"></i>
                    </a>
                </div>

                <!-- Foto Profil di Tengah -->
                <div class="text-center pb-3 mb-3 border-bottom">
                    <?php if (!empty($u['foto_profil'])): ?>
                    <img src="<?= UPLOAD_URL . htmlspecialchars($u['foto_profil']) ?>"
                         alt="Foto Profil" class="mx-auto d-block mb-2"
                         style="width:96px;height:96px;object-fit:cover;border-radius:50%;border:3px solid #cbd5e1;box-shadow:0 2px 8px rgba(0,0,0,0.08);">
                    <?php else: ?>
                    <div class="mx-auto d-flex align-items-center justify-content-center fw-bold text-white mb-2"
                         style="width:96px;height:96px;border-radius:50%;background:linear-gradient(135deg,#2563eb,#1e3a8a);font-size:2rem;box-shadow:0 2px 8px rgba(37,99,235,0.2);">
                        <?= strtoupper(substr($u['nama'], 0, 1)) ?>
                    </div>
                    <?php endif; ?>
                    <h5 class="mb-1 fw-bold"><?= htmlspecialchars($u['nama']) ?></h5>
                    <div class="d-inline-flex align-items-center gap-2">
                        <span class="badge bg-<?= $roleBadge ?>"><?= ucfirst($u['role']) ?></span>
                        <?php if (!empty($u['jabatan'])): ?>
                        <span class="text-muted small"><?= htmlspecialchars($u['jabatan']) ?></span>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Detail Informasi Akun -->
                <div class="row g-3">
                    <div class="col-sm-6">
                        <label class="form-label text-muted mb-0" style="font-size:0.75rem">Nama Lengkap</label>
                        <div class="fw-semibold"><?= htmlspecialchars($u['nama']) ?></div>
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label text-muted mb-0" style="font-size:0.75rem">Username</label>
                        <div class="fw-semibold"><code><?= htmlspecialchars($u['username']) ?></code></div>
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label text-muted mb-0" style="font-size:0.75rem">Email</label>
                        <div class="fw-semibold"><?= !empty($u['email']) ? htmlspecialchars($u['email']) : '<span class="text-muted fw-normal">-</span>' ?></div>
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label text-muted mb-0" style="font-size:0.75rem">No. Telp</label>
                        <div class="fw-semibold"><?= !empty($u['no_telp']) ? htmlspecialchars($u['no_telp']) : '<span class="text-muted fw-normal">-</span>' ?></div>
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label text-muted mb-0" style="font-size:0.75rem">Jabatan / Posisi</label>
                        <div class="fw-semibold"><?= !empty($u['jabatan']) ? htmlspecialchars($u['jabatan']) : '<span class="text-muted fw-normal">-</span>' ?></div>
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label text-muted mb-0" style="font-size:0.75rem">Instansi / Unit Kerja</label>
                        <div class="fw-semibold"><?= !empty($u['instansi']) ? htmlspecialchars($u['instansi']) : htmlspecialchars(APP_SHORT) ?></div>
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label text-muted mb-0" style="font-size:0.75rem">Role / Hak Akses</label>
                        <div><span class="badge bg-<?= $roleBadge ?>"><?= ucfirst($u['role']) ?></span></div>
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label text-muted mb-0" style="font-size:0.75rem">Tanggal Bergabung</label>
                        <div class="fw-semibold"><?= formatDate($u['created_at']) ?></div>
                    </div>
                    <div class="col-12">
                        <label class="form-label text-muted mb-0" style="font-size:0.75rem">Alamat Rumah</label>
                        <div class="fw-semibold"><?= !empty($u['alamat_rumah']) ? nl2br(htmlspecialchars($u['alamat_rumah'])) : '<span class="text-muted fw-normal">-</span>' ?></div>
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label text-muted mb-0" style="font-size:0.75rem">Status Akun</label>
                        <div>
                            <span class="badge bg-<?= !empty($u['is_active']) ? 'success' : 'danger' ?>">
                                <?= !empty($u['is_active']) ? 'Aktif' : 'Nonaktif' ?>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Kanan: Ganti Password -->
    <div class="col-12 col-lg-5">
        <div class="card card-accent-indigo h-100">
            <div class="card-header"><i class="bi bi-lock me-2 text-primary"></i><strong>Ganti Password</strong></div>
            <div class="card-body">
                <?php if ($errorPwd): ?>
                <div class="alert alert-danger d-flex gap-2 py-2"><i class="bi bi-exclamation-triangle-fill"></i><?= htmlspecialchars($errorPwd) ?></div>
                <?php endif; ?>
                <?php if ($successPwd): ?>
                <div class="alert alert-success d-flex gap-2 py-2"><i class="bi bi-check-circle-fill"></i><?= htmlspecialchars($successPwd) ?></div>
                <?php endif; ?>
                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                    <input type="hidden" name="action_type" value="password">
                    <div class="mb-3">
                        <label class="form-label">Password Lama <span class="text-danger">*</span></label>
                        <input type="password" name="old_password" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Password Baru <span class="text-danger">*</span></label>
                        <input type="password" name="new_password" class="form-control" required minlength="6">
                        <div class="form-text">Minimal 6 karakter.</div>
                    </div>
                    <div class="mb-4">
                        <label class="form-label">Konfirmasi Password Baru <span class="text-danger">*</span></label>
                        <input type="password" name="confirm_password" class="form-control" required minlength="6">
                    </div>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-lock-fill me-1"></i>Simpan Password Baru</button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
