<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
requireAdmin();
$pageTitle = 'Riwayat Aktivitas';
$pdo = getDB();
ensureActivityLogRoleColumn($pdo);
$logs = $pdo->query(
    "SELECT al.*, DATE_ADD(al.created_at, INTERVAL 8 HOUR) AS created_at_wita,
             COALESCE(u.nama, al.username) AS nama,
             COALESCE(al.role_snapshot, u.role, 'unknown') AS actor_role
     FROM activity_log al LEFT JOIN users u ON u.id=al.user_id
     ORDER BY al.created_at DESC LIMIT 500"
)->fetchAll();
include __DIR__ . '/../includes/header.php';
$actionBadge = ['tambah'=>'success','edit'=>'warning text-dark','hapus'=>'danger','login'=>'info text-dark','logout'=>'secondary'];
$roleLabels = ['admin' => 'Admin', 'user' => 'User', 'pimpinan' => 'Pimpinan', 'unknown' => 'Tidak diketahui'];
$roleBadge = ['admin' => 'danger', 'user' => 'primary', 'pimpinan' => 'info text-dark', 'unknown' => 'secondary'];
?>
<div class="card card-accent-sky mb-4">
    <div class="card-header d-flex align-items-center gap-2">
        <i class="bi bi-clock-history icon-sky"></i>
        <div>
            <span>Riwayat Aktivitas</span>
            <small class="text-muted d-block fw-normal">500 aktivitas terbaru pengguna aplikasi</small>
        </div>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0" id="tblLog">
                <thead><tr><th>No</th><th>Pengguna</th><th>Role</th><th>Aktivitas</th><th>Data</th><th>ID Record</th><th>Keterangan Aksi</th><th>Waktu</th></tr></thead>
                <tbody>
                <?php foreach ($logs as $i => $l): ?>
                <tr>
                    <td><?= $i+1 ?></td>
                    <td><?= htmlspecialchars($l['nama']) ?> <small class="text-muted">(<?= $l['username'] ?>)</small></td>
                    <td><span class="badge bg-<?= $roleBadge[$l['actor_role']] ?? 'secondary' ?>"><?= htmlspecialchars($roleLabels[$l['actor_role']] ?? ucfirst($l['actor_role'])) ?></span></td>
                    <td><span class="badge bg-<?= $actionBadge[$l['action']] ?? 'secondary' ?>"><?= ucfirst($l['action']) ?></span></td>
                    <td><?= htmlspecialchars($l['tabel'] ?? '-') ?></td>
                    <td><?= $l['record_id'] ?? '-' ?></td>
                    <td><?= htmlspecialchars($l['keterangan'] ?: 'Tidak ada detail yang tercatat.') ?></td>
                    <td><?= date('d/m/Y H:i', strtotime($l['created_at_wita'])) ?></td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<script>$(document).ready(function(){ $('#tblLog').DataTable({ order: [[7,'desc']], pageLength: 25 }); });</script>
<?php include __DIR__ . '/../includes/footer.php'; ?>
