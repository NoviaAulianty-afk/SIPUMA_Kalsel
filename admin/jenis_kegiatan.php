<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/jenis_kegiatan.php';
requireAdmin();

$pageTitle = 'Kelola Jenis Kegiatan';
$pdo = getDB();
ensureJenisKegiatanTable($pdo);
$kategoriKegiatan = $pdo->query(
    "SELECT * FROM jenis_kegiatan
     WHERE parent_id IS NULL
     ORDER BY CASE nama
         WHEN 'Kegiatan Internal' THEN 0
         WHEN 'Kegiatan Eksternal' THEN 1
         ELSE 2
     END, nama"
)->fetchAll();
$jenisByKategori = [];
$jenisKegiatan = $pdo->query("SELECT * FROM jenis_kegiatan WHERE parent_id IS NOT NULL ORDER BY nama")->fetchAll();
foreach ($jenisKegiatan as $jenis) {
    $jenisByKategori[(int)$jenis['parent_id']][] = $jenis;
}
$maxJenisRows = 0;
foreach ($kategoriKegiatan as $kategori) {
    $maxJenisRows = max($maxJenisRows, count($jenisByKategori[(int)$kategori['id']] ?? []));
}
$showCreateForm = ($_GET['action'] ?? '') === 'create';
$selectedKategoriId = isset($_GET['kategori_id']) ? (int)$_GET['kategori_id'] : 0;
include __DIR__ . '/../includes/header.php';
?>
<?php if ($showCreateForm): ?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="page-title mb-0">Tambah Jenis Kegiatan</h4>
        <div class="page-subtitle">Tambahkan jenis kegiatan baru</div>
    </div>
</div>
<div class="card card-accent-sky">
    <div class="card-header"><i class="bi bi-calendar2-check me-2 text-primary"></i><strong>Form Tambah Jenis Kegiatan</strong></div>
    <div class="card-body">
        <form method="POST" action="<?= BASE_URL ?>/api/jenis_kegiatan_api.php?action=create">
            <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
            <div class="row g-3">
                <div class="col-12">
                    <label class="form-label">Nama Jenis Kegiatan <span class="text-danger">*</span></label>
                    <input type="text" name="nama" class="form-control" maxlength="100" required autofocus placeholder="Masukkan nama jenis kegiatan...">
                </div>
                <div class="col-12">
                    <label class="form-label">Kelompok Kegiatan <span class="text-danger">*</span></label>
                    <select name="kategori_kegiatan_id" class="form-select" required>
                        <option value="">-- Pilih Internal atau Eksternal --</option>
                        <?php foreach ($kategoriKegiatan as $kategori): ?>
                        <option value="<?= (int)$kategori['id'] ?>" <?= $selectedKategoriId === (int)$kategori['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars(preg_replace('/^Kegiatan\s+/i', '', $kategori['nama'])) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12">
                    <div class="form-text">Pilih kelompoknya agar jenis kegiatan muncul pada kelompok yang sesuai di Agenda user.</div>
                </div>
                <div class="col-12 d-flex gap-2">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>Simpan</button>
                    <a href="<?= BASE_URL ?>/admin/jenis_kegiatan.php" class="btn btn-secondary">Batal / Kembali</a>
                </div>
            </div>
        </form>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; exit; endif; ?>
<div class="card card-accent-sky mb-4">
    <div class="card-header d-flex justify-content-between align-items-center">
        <div class="d-flex align-items-center gap-2">
            <i class="bi bi-calendar2-check icon-sky"></i>
            <div>
                <span class="fw-semibold">Jenis Kegiatan per Kelompok</span>
                <small class="d-block text-muted">Daftar ini menjadi pilihan jenis kegiatan pada Agenda user.</small>
            </div>
        </div>
    </div>
    <div class="card-body">
        <div class="table-responsive">
        <table class="table table-bordered align-middle mb-0">
            <thead>
                <tr>
                    <?php foreach ($kategoriKegiatan as $kategori): ?>
                    <?php
                    $isInternal = $kategori['nama'] === 'Kegiatan Internal';
                    $groupLabel = $isInternal ? 'INTERNAL' : 'EKSTERNAL';
                    $groupTitle = $isInternal ? 'KEGIATAN INTERNAL' : 'KEGIATAN EKSTERNAL';
                    $groupColor = $isInternal ? '#eaf2ff' : '#fff3e6';
                    $groupTextColor = $isInternal ? '#174a7e' : '#814300';
                    ?>
                    <th scope="col" style="width:50%; background-color:<?= $groupColor ?> !important; color:<?= $groupTextColor ?> !important">
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="fw-bold" style="color:<?= $groupTextColor ?> !important"><?= htmlspecialchars($groupTitle) ?></span>
                            <a href="<?= BASE_URL ?>/admin/jenis_kegiatan.php?action=create&amp;kategori_id=<?= (int)$kategori['id'] ?>" class="btn btn-sm btn-outline-primary">
                                <i class="bi bi-plus-circle me-1"></i>Tambah Jenis <?= htmlspecialchars($groupLabel) ?>
                            </a>
                        </div>
                    </th>
                    <?php endforeach; ?>
                </tr>
            </thead>
            <tbody>
            <?php for ($i = 0; $i < $maxJenisRows; $i++): ?>
            <tr>
                <?php foreach ($kategoriKegiatan as $kategori): $jenis = $jenisByKategori[(int)$kategori['id']][$i] ?? null; ?>
                <td>
                    <?php if ($jenis): ?>
                    <div class="d-flex justify-content-between align-items-center gap-2">
                        <div>
                            <div class="fw-semibold"><?= htmlspecialchars($jenis['nama']) ?></div>
                            <span class="badge <?= $jenis['is_active'] ? 'bg-success' : 'bg-secondary' ?>"><?= $jenis['is_active'] ? 'Aktif' : 'Nonaktif' ?></span>
                        </div>
                        <div class="d-flex gap-1 flex-shrink-0">
                            <button type="button"
                                class="btn btn-sm py-1 px-2 btn-toggle-status <?= $jenis['is_active'] ? 'btn-outline-success' : 'btn-outline-secondary' ?>"
                                data-id="<?= (int)$jenis['id'] ?>"
                                title="Klik untuk <?= $jenis['is_active'] ? 'menonaktifkan' : 'mengaktifkan' ?>">
                                <?= $jenis['is_active'] ? 'Nonaktifkan' : 'Aktifkan' ?>
                            </button>
                            <a href="<?= BASE_URL ?>/admin/edit_jenis_kegiatan.php?id=<?= (int)$jenis['id'] ?>" class="btn btn-sm btn-warning btn-action" title="Edit">
                                <i class="bi bi-pencil"></i>
                            </a>
                            <button type="button" class="btn btn-sm btn-danger btn-action btn-delete"
                                data-url="<?= BASE_URL ?>/api/jenis_kegiatan_api.php?action=delete&id=<?= (int)$jenis['id'] ?>"
                                data-label="<?= htmlspecialchars($jenis['nama'], ENT_QUOTES) ?>" title="Hapus">
                                <i class="bi bi-trash"></i>
                            </button>
                        </div>
                    </div>
                    <?php else: ?>
                    <span class="text-muted">Belum ada jenis kegiatan.</span>
                    <?php endif; ?>
                </td>
                <?php endforeach; ?>
            </tr>
            <?php endfor; ?>
            <?php if (!$maxJenisRows): ?>
            <tr><?php foreach ($kategoriKegiatan as $kategori): ?><td class="text-center text-muted py-4">Belum ada jenis kegiatan.</td><?php endforeach; ?></tr>
            <?php endif; ?>
            </tbody>
        </table>
        </div>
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
