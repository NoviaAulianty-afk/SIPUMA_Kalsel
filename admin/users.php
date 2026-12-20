<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
requireAdmin();
$pageTitle = 'Kelola Pengguna';
$pdo = getDB();
ensureUserPimpinanRole($pdo);
ensureUserJabatanColumn($pdo);
ensureUserProfileColumns($pdo);
ensureRoleSplitTablesSynced($pdo);
$users = $pdo->query("SELECT * FROM users ORDER BY (role = 'admin' AND is_super_admin = 1) DESC, FIELD(role, 'admin', 'pimpinan', 'user'), id ASC")->fetchAll();
$viewerIsSuperAdmin = isSuperAdmin();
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
include __DIR__ . '/../includes/header.php';
?>
<div class="card card-accent-sky mb-4">
    <div class="card-header d-flex justify-content-between align-items-center">
        <div class="d-flex align-items-center gap-2">
            <i class="bi bi-people icon-sky"></i>
            <div>
                <span>Kelola Pengguna</span>
                <small class="text-muted d-block fw-normal">Manajemen akun pengguna aplikasi SIPUMA KALSEL</small>
            </div>
        </div>
        <a href="<?= BASE_URL ?>/admin/tambah_user.php" class="btn btn-sm btn-outline-primary">
            <i class="bi bi-plus-circle me-1"></i>Tambah Pengguna
        </a>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0" id="tblUsers">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Nama</th>
                        <th>Username</th>
                        <th>Role</th>
                        <th>Jabatan</th>
                        <th>Status</th>
                        <th>Dibuat</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($users as $i => $u):
                    $isTargetSuperAdmin = ($u['role'] === 'admin' && !empty($u['is_super_admin']));
                    $canManageTarget    = $viewerIsSuperAdmin || !$isTargetSuperAdmin;
                ?>
                <tr>
                    <td><?= $i+1 ?></td>
                    <td><?= htmlspecialchars($u['nama']) ?></td>
                    <td><code><?= htmlspecialchars($u['username']) ?></code></td>
                    <td>
                        <?php if ($isTargetSuperAdmin): ?>
                        <span class="badge bg-danger"><i class="bi bi-shield-fill-check me-1"></i>Admin Utama</span>
                        <?php else: ?>
                        <span class="badge bg-<?= $u['role']==='admin'?'warning text-dark':($u['role']==='pimpinan'?'info text-dark':'primary') ?>"><?= ucfirst($u['role']) ?></span>
                        <?php endif; ?>
                    </td>
                    <td><?= !empty($u['jabatan']) ? htmlspecialchars($u['jabatan']) : '<span class="text-muted">-</span>' ?></td>
                    <td>
                        <?php if ($canManageTarget && $u['id'] != currentUser()['id']): ?>
                        <button type="button"
                            class="btn btn-sm py-0 px-2 btn-toggle-status <?= $u['is_active'] ? 'btn-success' : 'btn-danger' ?>"
                            data-id="<?= $u['id'] ?>"
                            data-active="<?= $u['is_active'] ? 1 : 0 ?>"
                            title="Klik untuk <?= $u['is_active'] ? 'menonaktifkan' : 'mengaktifkan' ?> akun">
                            <?= $u['is_active'] ? 'Aktif' : 'Nonaktif' ?>
                        </button>
                        <?php else: ?>
                        <span class="badge bg-<?= $u['is_active']?'success':'danger' ?>"><?= $u['is_active']?'Aktif':'Nonaktif' ?></span>
                        <?php endif; ?>
                    </td>
                    <td class="text-nowrap"><?= formatDate($u['created_at']) ?></td>
                    <td>
                        <?php if ($canManageTarget): ?>
                        <a href="<?= BASE_URL ?>/admin/detail_user.php?id=<?= $u['id'] ?>" class="btn btn-sm btn-secondary btn-action me-1" title="Lihat Detail Profil & Password">
                            <i class="bi bi-eye"></i>
                        </a>
                        <a href="<?= BASE_URL ?>/admin/edit_user.php?id=<?= $u['id'] ?>" class="btn btn-sm btn-warning btn-action me-1" title="Edit"><i class="bi bi-pencil"></i></a>
                        <a href="<?= BASE_URL ?>/admin/reset_password_user.php?id=<?= $u['id'] ?>" class="btn btn-sm btn-info btn-action me-1" title="Atur Ulang Password">
                            <i class="bi bi-key"></i>
                        </a>
                        <?php if ($u['id'] != currentUser()['id']): ?>
                        <button type="button" class="btn btn-sm btn-danger btn-action btn-delete"
                            data-url="<?= BASE_URL ?>/api/users_api.php?action=delete&id=<?= $u['id'] ?>"
                            data-label="<?= htmlspecialchars($u['nama'], ENT_QUOTES) ?>"
                            title="Hapus">
                            <i class="bi bi-trash"></i>
                        </button>
                        <?php endif; ?>
                        <?php else: ?>
                        <span class="badge bg-light text-muted border" title="Akun Admin Utama hanya dapat dikelola oleh Admin Utama">
                            <i class="bi bi-lock-fill me-1"></i>Dilindungi
                        </span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function(){
    $(document).on('click', '.btn-toggle-status', function(){
        const btn = $(this);
        const id = btn.data('id');
        $.post('<?= BASE_URL ?>/api/users_api.php?action=toggle_status', {
            csrf_token: '<?= csrfToken() ?>',
            id: id
        }).done(function(res){
            if (res.success) {
                try {
                    sessionStorage.setItem('pendingToast', JSON.stringify({
                        type: res.is_active ? 'success' : 'danger',
                        message: res.message
                    }));
                } catch (e) {}
                location.reload();
            } else {
                showToast('danger', res.error || 'Gagal mengubah status.');
            }
        }).fail(function(xhr){
            showToast('danger', xhr.responseJSON?.error || 'Terjadi kesalahan koneksi.');
        });
    });
});
</script>
<?php include __DIR__ . '/../includes/footer.php'; ?>
