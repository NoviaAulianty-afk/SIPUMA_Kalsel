<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
requireAdmin();
$pageTitle = 'Kelola Kategori Berita';
$pdo = getDB();
$categories = $pdo->query("SELECT * FROM categories ORDER BY id")->fetchAll();
include __DIR__ . '/../includes/header.php';
?>
<div class="card card-accent-sky mb-4">
    <div class="card-header d-flex justify-content-between align-items-center">
        <div class="d-flex align-items-center gap-2">
            <i class="bi bi-tags icon-sky"></i>
            <span>Kategori Berita</span>
        </div>
        <a href="<?= BASE_URL ?>/admin/tambah_kategori.php" class="btn btn-sm btn-outline-primary">
            <i class="bi bi-plus-circle me-1"></i>Tambah Kategori
        </a>
    </div>
    <div class="card-body p-0">
        <table class="table table-hover mb-0">
            <thead><tr><th>No</th><th>Nama Kategori</th><th>Status</th><th>Aksi</th></tr></thead>
            <tbody>
            <?php foreach ($categories as $i => $c): ?>
            <tr>
                <td><?= $i+1 ?></td>
                <td><?= htmlspecialchars($c['nama']) ?></td>
                <td>
                    <button type="button"
                        class="btn btn-sm py-0 px-2 btn-toggle-status <?= $c['is_active'] ? 'btn-success' : 'btn-danger' ?>"
                        data-id="<?= $c['id'] ?>"
                        title="Klik untuk <?= $c['is_active'] ? 'menonaktifkan' : 'mengaktifkan' ?>">
                        <?= $c['is_active'] ? 'Aktif' : 'Nonaktif' ?>
                    </button>
                </td>
                <td>
                    <a href="<?= BASE_URL ?>/admin/edit_kategori.php?id=<?= $c['id'] ?>" class="btn btn-sm btn-warning btn-action me-1"><i class="bi bi-pencil"></i></a>
                    <button class="btn btn-sm btn-danger btn-action btn-delete" data-url="<?= BASE_URL ?>/api/categories_api.php?action=delete&id=<?= $c['id'] ?>" data-label="<?= htmlspecialchars($c['nama'],ENT_QUOTES) ?>"><i class="bi bi-trash"></i></button>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function(){
    $(document).on('click', '.btn-toggle-status', function(){
        const id = $(this).data('id');
        $.post('<?= BASE_URL ?>/api/categories_api.php?action=toggle_status', {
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
