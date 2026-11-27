<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
requireAdmin();

$pageTitle = 'Atur Ulang Password Pengguna';
$pdo = getDB();

$id = (int)($_GET['id'] ?? 0);
if (!$id) { header('Location: ' . BASE_URL . '/admin/users.php'); exit; }
$stmt = $pdo->prepare("SELECT id, nama, username, role, is_super_admin FROM users WHERE id = ? LIMIT 1");
$stmt->execute([$id]);
$u = $stmt->fetch();
if (!$u) { header('Location: ' . BASE_URL . '/admin/users.php'); exit; }
if ($u['role'] === 'admin' && !empty($u['is_super_admin']) && !isSuperAdmin()) {
    header('Location: ' . BASE_URL . '/admin/users.php?error=' . urlencode('Password Admin Utama tidak dapat diatur ulang oleh Admin biasa.'));
    exit;
}

$backUrl = getReturnUrl(BASE_URL . '/admin/users.php');

include __DIR__ . '/../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="page-title mb-0">Atur Ulang Password</h4>
        <div class="page-subtitle">Tetapkan password baru untuk akun <?= htmlspecialchars($u['nama']) ?></div>
    </div>
    <a href="<?= htmlspecialchars($backUrl) ?>" class="btn btn-sm btn-secondary">
        <i class="bi bi-arrow-left me-1"></i> Kembali
    </a>
</div>

<div class="card card-accent-sky">
    <div class="card-header"><i class="bi bi-key me-2 text-primary"></i><strong>Reset Password — <?= htmlspecialchars($u['nama']) ?> (<code><?= htmlspecialchars($u['username']) ?></code>)</strong></div>
    <div class="card-body">
        <?php if (!empty($_GET['error'])): ?>
        <div class="alert alert-danger py-2"><?= htmlspecialchars($_GET['error']) ?></div>
        <?php endif; ?>
        <form method="POST" action="<?= BASE_URL ?>/api/users_api.php?action=reset_password">
            <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
            <input type="hidden" name="id" value="<?= $u['id'] ?>">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Password Baru <span class="text-danger">*</span></label>
                    <input type="password" name="new_password" class="form-control" required minlength="6" autofocus placeholder="Minimal 6 karakter">
                </div>
                <div class="col-12 d-flex gap-2">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>Simpan Password</button>
                    <a href="<?= htmlspecialchars($backUrl) ?>" class="btn btn-secondary">Batal / Kembali</a>
                </div>
            </div>
        </form>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
