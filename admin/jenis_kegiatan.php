<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/jenis_kegiatan.php';
requireAdmin();

$pageTitle = 'Kelola Jenis Kegiatan';
$pdo = getDB();
ensureJenisKegiatanTable($pdo);
$jenisKegiatan = $pdo->query("SELECT * FROM jenis_kegiatan ORDER BY id")->fetchAll();
include __DIR__ . '/../includes/header.php';
?>
<div class="card card-accent-sky mb-4">
    <div class="card-header d-flex justify-content-between align-items-center">
        <div class="d-flex align-items-center gap-2">
            <i class="bi bi-calendar2-check icon-sky"></i>
            <span>Jenis Kegiatan</span>
        </div>
        <a href="<?= BASE_URL ?>/admin/tambah_jenis_kegiatan.php" class="btn btn-sm btn-outline-primary">
            <i class="bi bi-plus-circle me-1"></i>Tambah Jenis Kegiatan
        </a>
    </div>
    <div class="card-body p-0">
        <table class="table table-hover mb-0">
            <thead><tr><th>No</th><th>Nama Jenis Kegiatan</th><th>Status</th><th>Aksi</th></tr></thead>
            <tbody>
            <?php foreach ($jenisKegiatan as $i => $jenis): ?>
            <tr>
                <td><?= $i + 1 ?></td>
                <td><?= htmlspecialchars($jenis['nama']) ?></td>
                <td>
                    <button type="button"
                        class="btn btn-sm py-0 px-2 btn-toggle-status <?= $jenis['is_active'] ? 'btn-success' : 'btn-danger' ?>"
                        data-id="<?= (int)$jenis['id'] ?>"
                        title="Klik untuk <?= $jenis['is_active'] ? 'menonaktifkan' : 'mengaktifkan' ?>">
                        <?= $jenis['is_active'] ? 'Aktif' : 'Nonaktif' ?>
                    </button>
                </td>
                <td>
                    <a href="<?= BASE_URL ?>/admin/edit_jenis_kegiatan.php?id=<?= (int)$jenis['id'] ?>" class="btn btn-sm btn-warning btn-action me-1" title="Edit">
                        <i class="bi bi-pencil"></i>
                    </a>
                    <button type="button" class="btn btn-sm btn-danger btn-action btn-delete"
                        data-url="<?= BASE_URL ?>/api/jenis_kegiatan_api.php?action=delete&id=<?= (int)$jenis['id'] ?>"
                        data-label="<?= htmlspecialchars($jenis['nama'], ENT_QUOTES) ?>" title="Hapus">
                        <i class="bi bi-trash"></i>
                    </button>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php if (!$jenisKegiatan): ?>
            <tr><td colspan="4" class="text-center text-muted py-4">Belum ada jenis kegiatan.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    $(document).on('click', '.btn-toggle-status', function () {
        const id = $(this).data('id');
        $.post('<?= BASE_URL ?>/api/jenis_kegiatan_api.php?action=toggle_status', {
            csrf_token: '<?= csrfToken() ?>',
            id: id
        }).done(function (res) {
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
        }).fail(function (xhr) {
            showToast('danger', xhr.responseJSON?.error || 'Terjadi kesalahan koneksi.');
        });
    });
});
</script>
<?php include __DIR__ . '/../includes/footer.php'; ?>
