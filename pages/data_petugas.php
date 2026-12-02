<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/user_role_views.php';
require_once __DIR__ . '/../includes/auth.php';
requireLogin();
if (!isAdmin() && !isPimpinan()) {
    header('Location: ' . BASE_URL . '/pages/dashboard.php?error=unauthorized');
    exit;
}

$pageTitle = 'Data Petugas';
$pdo = getDB();
ensureUserPimpinanRole($pdo);
ensureUserProfileColumns($pdo);
ensureUserRoleViews($pdo);

$roleFilter = $_GET['role'] ?? 'all';
$roleViews = ['admin' => 'admin', 'user' => 'petugas', 'pimpinan' => 'pimpinan'];
$roleView = $roleViews[$roleFilter] ?? 'data_petugas';
$stmt = $pdo->query("SELECT * FROM `$roleView` ORDER BY FIELD(role, 'pimpinan', 'admin', 'user'), nama ASC");
$petugas = $stmt->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4 report-page-header">
    <div>
        <h4 class="page-title mb-0">Data Petugas</h4>
        <div class="page-subtitle">Daftar lengkap profil petugas dan pengelola <?= APP_SHORT ?></div>
    </div>
    <div class="d-flex gap-2 flex-wrap report-toolbar-actions">
        <a href="<?= BASE_URL ?>/export/print_data_petugas.php?role=<?= urlencode($roleFilter) ?>" target="_blank" class="btn btn-sm btn-secondary">
            <i class="bi bi-printer me-1"></i> Cetak
        </a>
        <?php if (isAdmin()): ?>
        <a href="<?= BASE_URL ?>/admin/users.php" class="btn btn-sm btn-outline-primary">
            <i class="bi bi-people me-1"></i>Kelola Pengguna
        </a>
        <?php endif; ?>
    </div>
</div>

<!-- Filter Role -->
<div class="d-flex gap-2 flex-wrap mb-4">
    <a href="?role=all" class="btn btn-sm <?= $roleFilter === 'all' ? 'btn-primary' : 'btn-outline-primary' ?>">Semua</a>
    <a href="?role=pimpinan" class="btn btn-sm <?= $roleFilter === 'pimpinan' ? 'btn-info text-dark' : 'btn-outline-info text-dark' ?>">Pimpinan</a>
    <a href="?role=admin" class="btn btn-sm <?= $roleFilter === 'admin' ? 'btn-warning text-dark' : 'btn-outline-warning text-dark' ?>">Admin</a>
    <a href="?role=user" class="btn btn-sm <?= $roleFilter === 'user' ? 'btn-secondary' : 'btn-outline-secondary' ?>">User / Petugas</a>
</div>

<div class="card card-accent-sky">
    <div class="card-header d-flex justify-content-between align-items-center">
        <div><i class="bi bi-person-lines-fill icon-sky me-2"></i><strong>Daftar Data Petugas</strong> <span class="badge bg-primary ms-1"><?= count($petugas) ?></span></div>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th style="width:40px">No</th>
                        <th style="width:64px" class="text-center">Foto</th>
                        <th>Nama Lengkap</th>
                        <th>Jabatan / Posisi</th>
                        <th>Instansi / Unit Kerja</th>
                        <th>Role</th>
                        <th>Kontak</th>
                        <th>Alamat Rumah</th>
                        <th>Bergabung</th>
                        <th class="text-center">Status</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($petugas)): ?>
                    <tr><td colspan="10" class="text-center text-muted py-4">Belum ada data petugas.</td></tr>
                <?php else: ?>
                    <?php foreach ($petugas as $i => $p):
                        $badge = $p['role'] === 'admin' ? 'warning text-dark' : ($p['role'] === 'pimpinan' ? 'info text-dark' : 'primary');
                    ?>
                    <tr>
                        <td><?= $i + 1 ?></td>
                        <td class="text-center">
                            <?php if (!empty($p['foto_profil'])): ?>
                            <a href="<?= UPLOAD_URL . htmlspecialchars($p['foto_profil']) ?>" target="_blank">
                                <img src="<?= UPLOAD_URL . htmlspecialchars($p['foto_profil']) ?>" alt="Foto" style="width:42px;height:42px;object-fit:cover;border-radius:50%;border:1px solid #cbd5e1;">
                            </a>
                            <?php else: ?>
                            <div class="d-inline-flex align-items-center justify-content-center fw-bold text-white"
                                 style="width:42px;height:42px;border-radius:50%;background:#3b82f6;font-size:0.95rem;">
                                <?= strtoupper(substr($p['nama'], 0, 1)) ?>
                            </div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="fw-semibold"><?= htmlspecialchars($p['nama']) ?></div>
                            <small class="text-muted"><code><?= htmlspecialchars($p['username']) ?></code></small>
                        </td>
                        <td><?= !empty($p['jabatan']) ? htmlspecialchars($p['jabatan']) : '-' ?></td>
                        <td><?= !empty($p['instansi']) ? htmlspecialchars($p['instansi']) : htmlspecialchars(APP_SHORT) ?></td>
                        <td><span class="badge bg-<?= $badge ?>"><?= ucfirst($p['role']) ?></span></td>
                        <td>
                            <?php if (!empty($p['email'])): ?>
                            <div class="small"><i class="bi bi-envelope me-1"></i><?= htmlspecialchars($p['email']) ?></div>
                            <?php endif; ?>
                            <?php if (!empty($p['no_telp'])): ?>
                            <div class="small"><i class="bi bi-telephone me-1"></i><?= htmlspecialchars($p['no_telp']) ?></div>
                            <?php endif; ?>
                            <?php if (empty($p['email']) && empty($p['no_telp'])): ?>-<?php endif; ?>
                        </td>
                        <td style="min-width:160px"><?= !empty($p['alamat_rumah']) ? nl2br(htmlspecialchars($p['alamat_rumah'])) : '-' ?></td>
                        <td class="text-nowrap"><?= formatDate($p['created_at']) ?></td>
                        <td class="text-center">
                            <span class="badge bg-<?= !empty($p['is_active']) ? 'success' : 'danger' ?>">
                                <?= !empty($p['is_active']) ? 'Aktif' : 'Nonaktif' ?>
                            </span>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
