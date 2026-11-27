<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
requireAdmin();

$pageTitle = 'Detail Data Pengguna';
$pdo = getDB();
ensureUserPimpinanRole($pdo);
ensureUserJabatanColumn($pdo);
ensureUserProfileColumns($pdo);

$id = (int)($_GET['id'] ?? 0);
if (!$id) { header('Location: ' . BASE_URL . '/admin/users.php'); exit; }
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ? LIMIT 1");
$stmt->execute([$id]);
$u = $stmt->fetch();
if (!$u) { header('Location: ' . BASE_URL . '/admin/users.php'); exit; }

$isTargetSuperAdmin = ($u['role'] === 'admin' && !empty($u['is_super_admin']));
if ($isTargetSuperAdmin && !isSuperAdmin()) {
    header('Location: ' . BASE_URL . '/admin/users.php?error=' . urlencode('Detail akun Admin Utama hanya dapat dilihat oleh Admin Utama.'));
    exit;
}

$pwdPlain = decryptPasswordForAdmin($u['password_enc'] ?? null);
$fotoUrl  = !empty($u['foto_profil']) ? (UPLOAD_URL . $u['foto_profil']) : '';
$initial  = strtoupper(substr($u['nama'], 0, 1));
$backUrl  = getReturnUrl(BASE_URL . '/admin/users.php');

include __DIR__ . '/../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="page-title mb-0">Detail Data Pengguna</h4>
        <div class="page-subtitle">Informasi lengkap akun dan profil pengguna</div>
    </div>
    <a href="<?= htmlspecialchars($backUrl) ?>" class="btn btn-sm btn-secondary">
        <i class="bi bi-arrow-left me-1"></i> Kembali
    </a>
</div>

<div class="card card-accent-sky">
    <div class="card-header d-flex justify-content-between align-items-center">
        <div><i class="bi bi-person-vcard me-2 text-primary"></i><strong><?= htmlspecialchars($u['nama']) ?></strong></div>
        <span class="badge bg-<?= $u['is_active'] ? 'success' : 'danger' ?>"><?= $u['is_active'] ? 'Aktif' : 'Nonaktif' ?></span>
    </div>
    <div class="card-body">
        <div class="text-center pb-3 mb-3 border-bottom">
            <?php if ($fotoUrl): ?>
            <img src="<?= htmlspecialchars($fotoUrl) ?>" alt="Foto Profil" class="mx-auto d-block mb-2"
                 style="width:92px;height:92px;object-fit:cover;border-radius:50%;border:3px solid #cbd5e1;">
            <?php else: ?>
            <div class="mx-auto mb-2 d-flex align-items-center justify-content-center"
                 style="width:92px;height:92px;border-radius:50%;background:linear-gradient(135deg,#2563eb,#0ea5e9);color:#fff;font-size:2.1rem;font-weight:700;">
                <?= htmlspecialchars($initial) ?>
            </div>
            <?php endif; ?>
            <h5 class="fw-bold mb-1"><?= htmlspecialchars($u['nama']) ?></h5>
            <?php if ($isTargetSuperAdmin): ?>
            <span class="badge bg-danger"><i class="bi bi-shield-fill-check me-1"></i>Admin Utama</span>
            <?php else: ?>
            <span class="badge bg-<?= $u['role']==='admin'?'warning text-dark':($u['role']==='pimpinan'?'info text-dark':'primary') ?>">
                <?= ucfirst($u['role']) ?>
            </span>
            <?php endif; ?>
        </div>

        <div class="row g-3 small">
            <div class="col-md-6">
                <div class="text-muted">Username</div>
                <div class="fw-semibold"><code><?= htmlspecialchars($u['username']) ?></code></div>
            </div>
            <div class="col-md-6">
                <div class="text-muted">Password Akun</div>
                <?php if ($pwdPlain !== ''): ?>
                <div class="d-flex align-items-center gap-2 mt-1">
                    <input type="password" id="det_pwd_input" class="form-control form-control-sm" value="<?= htmlspecialchars($pwdPlain) ?>" readonly style="max-width:220px">
                    <button type="button" class="btn btn-sm btn-outline-secondary" id="btnToggleDetPwd">
                        <i class="bi bi-eye"></i>
                    </button>
                </div>
                <?php else: ?>
                <div class="text-warning small mt-1">
                    Belum terekam (enkripsi lama). Gunakan tombol <strong>Atur Ulang Password</strong> untuk menyetel &amp; merekam password baru.
                </div>
                <?php endif; ?>
            </div>
            <div class="col-md-6">
                <div class="text-muted">Email</div>
                <div class="fw-semibold"><?= htmlspecialchars($u['email'] ?: '-') ?></div>
            </div>
            <div class="col-md-6">
                <div class="text-muted">No. Telp</div>
                <div class="fw-semibold"><?= htmlspecialchars($u['no_telp'] ?: '-') ?></div>
            </div>
            <div class="col-md-6">
                <div class="text-muted">Jabatan / Posisi</div>
                <div class="fw-semibold"><?= htmlspecialchars($u['jabatan'] ?: '-') ?></div>
            </div>
            <div class="col-md-6">
                <div class="text-muted">Instansi / Unit Kerja</div>
                <div class="fw-semibold"><?= htmlspecialchars($u['instansi'] ?: APP_SHORT) ?></div>
            </div>
            <div class="col-md-6">
                <div class="text-muted">Alamat Rumah</div>
                <div class="fw-semibold"><?= nl2br(htmlspecialchars($u['alamat_rumah'] ?: '-')) ?></div>
            </div>
            <div class="col-md-6">
                <div class="text-muted">Tanggal Bergabung</div>
                <div class="fw-semibold"><?= htmlspecialchars(formatDate($u['created_at'])) ?></div>
            </div>
        </div>

        <hr class="my-4">
        <div class="d-flex gap-2 flex-wrap">
            <a href="<?= BASE_URL ?>/admin/edit_user.php?id=<?= $u['id'] ?>" class="btn btn-warning">
                <i class="bi bi-pencil me-1"></i>Edit Pengguna
            </a>
            <a href="<?= BASE_URL ?>/admin/reset_password_user.php?id=<?= $u['id'] ?>" class="btn btn-info">
                <i class="bi bi-key me-1"></i>Atur Ulang Password
            </a>
            <a href="<?= htmlspecialchars($backUrl) ?>" class="btn btn-secondary">
                <i class="bi bi-arrow-left me-1"></i>Kembali
            </a>
        </div>
    </div>
</div>

<?php if ($pwdPlain !== ''): ?>
<script>
document.getElementById('btnToggleDetPwd')?.addEventListener('click', function() {
    const inp = document.getElementById('det_pwd_input');
    if (inp.type === 'password') {
        inp.type = 'text';
        this.innerHTML = '<i class="bi bi-eye-slash"></i>';
    } else {
        inp.type = 'password';
        this.innerHTML = '<i class="bi bi-eye"></i>';
    }
});
</script>
<?php endif; ?>
<?php include __DIR__ . '/../includes/footer.php'; ?>
