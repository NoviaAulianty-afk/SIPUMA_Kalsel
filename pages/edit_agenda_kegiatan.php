<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/jenis_kegiatan.php';
requireAdmin();

$pageTitle = 'Edit Laporan Kegiatan';
$pdo = getDB();
ensureAgendaKegiatanTable($pdo);
ensureAgendaKegiatanCategoryColumn($pdo);

$id = (int)($_GET['id'] ?? 0);
if (!$id) {
    header('Location: ' . BASE_URL . '/pages/laporan_kegiatan.php');
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM agenda_kegiatan WHERE id = ? LIMIT 1");
$stmt->execute([$id]);
$row = $stmt->fetch();
if (!$row) {
    header('Location: ' . BASE_URL . '/pages/laporan_kegiatan.php');
    exit;
}
$kategoriStmt = $pdo->prepare("SELECT id, nama FROM jenis_kegiatan WHERE parent_id IS NULL AND (is_active = 1 OR id = ?) ORDER BY id");
$kategoriStmt->execute([(int)($row['kategori_kegiatan_id'] ?? 0)]);
$kategoriKegiatanOptions = $kategoriStmt->fetchAll();
$jenisStmt = $pdo->prepare(
    "SELECT id, nama, parent_id FROM jenis_kegiatan
     WHERE parent_id IS NOT NULL AND (is_active = 1 OR (nama = ? AND parent_id = ?))
     ORDER BY parent_id, nama"
);
$jenisStmt->execute([$row['jenis_kegiatan'] ?? '', (int)($row['kategori_kegiatan_id'] ?? 0)]);
$jenisKegiatanOptions = $jenisStmt->fetchAll();
requireAdminCanModifyCreator($pdo, $row['created_by'] ?? null, BASE_URL . '/pages/laporan_kegiatan.php');

$retMonth  = (int)($_GET['month'] ?? 0);
$retMonthEnd = (int)($_GET['month_end'] ?? $retMonth);
$retYear   = (int)($_GET['year']  ?? $_GET['periode_year'] ?? 0);
$retPeriodeMode = ($_GET['periode_mode'] ?? '') === 'on';
$retPeriodeA = (int)($_GET['periode_a'] ?? 1);
$retPeriodeB = (int)($_GET['periode_b'] ?? 12);
$retCategory = (string)($_GET['kategori_kegiatan_id'] ?? '');
$returnParams = [];
if ($retPeriodeMode) {
    $returnParams = [
        'periode_mode' => 'on',
        'periode_a' => max(1, min(12, $retPeriodeA)),
        'periode_b' => max(1, min(12, $retPeriodeB)),
        'periode_year' => $retYear ?: (int)date('Y'),
    ];
} elseif ($retMonth >= 1 && $retMonth <= 12 && $retYear) {
    $returnParams = [
        'month' => $retMonth,
        'month_end' => $retMonthEnd >= $retMonth && $retMonthEnd <= 12 ? $retMonthEnd : $retMonth,
        'year' => $retYear,
    ];
}
if ($retCategory === 'unclassified' || ctype_digit($retCategory)) {
    $returnParams['kategori_kegiatan_id'] = $retCategory;
}
$retFilter = $returnParams ? '?' . http_build_query($returnParams) : '';
$backUrl   = getReturnUrl(BASE_URL . '/pages/laporan_kegiatan.php' . $retFilter);

// Parse waktu "HH:MM - HH:MM WITA" atau "HH:MM WITA"
$wMulai = '';
$wSelesai = '';
if (!empty($row['waktu'])) {
    if (preg_match('/(\d{2}:\d{2})\s*-\s*(\d{2}:\d{2})/', $row['waktu'], $wm)) {
        $wMulai   = $wm[1];
        $wSelesai = $wm[2];
    } elseif (preg_match('/s\/d\s*(\d{2}:\d{2})/', $row['waktu'], $wm)) {
        $wSelesai = $wm[1];
    } elseif (preg_match('/(\d{2}:\d{2})/', $row['waktu'], $wm)) {
        $wMulai = $wm[1];
    }
}

$curJenis = $row['jenis_kegiatan'] ?? '';

// Parse peserta "Internal & Eksternal — detail"
$curPeserta = $row['peserta'] ?? '';
$hasInternal = stripos($curPeserta, 'Internal') !== false;
$hasEksternal = stripos($curPeserta, 'Eksternal') !== false;
$pesertaDetail = $curPeserta;
if (strpos($curPeserta, '—') !== false) {
    $parts = explode('—', $curPeserta, 2);
    $pesertaDetail = trim($parts[1] ?? '');
} elseif (in_array(trim($curPeserta), ['Internal', 'Eksternal', 'Internal & Eksternal'], true)) {
    $pesertaDetail = '';
}

include __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="page-title mb-0">Edit Laporan Kegiatan</h4>
        <div class="page-subtitle">Perbarui data agenda kegiatan</div>
    </div>
</div>

<?php if (!empty($_GET['error'])): ?>
<div class="alert alert-danger"><?= htmlspecialchars($_GET['error']) ?></div>
<?php endif; ?>

<div class="card">
    <div class="card-header"><i class="bi bi-calendar-check me-2 text-primary"></i><strong>Edit Agenda Kegiatan</strong></div>
    <div class="card-body">
        <form method="POST" action="<?= BASE_URL ?>/api/agenda_kegiatan.php?action=update" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
            <input type="hidden" name="id" value="<?= $row['id'] ?>">
            <input type="hidden" name="return_month" value="<?= $retMonth ?>">
            <input type="hidden" name="return_month_end" value="<?= $retMonthEnd ?>">
            <input type="hidden" name="return_year" value="<?= $retYear ?>">
            <input type="hidden" name="return_periode_mode" value="<?= $retPeriodeMode ? 'on' : '' ?>">
            <input type="hidden" name="return_periode_a" value="<?= $retPeriodeA ?>">
            <input type="hidden" name="return_periode_b" value="<?= $retPeriodeB ?>">
            <input type="hidden" name="return_category" value="<?= htmlspecialchars($retCategory, ENT_QUOTES) ?>">
            <input type="hidden" name="existing_dokumentasi" id="existing_edit_agenda" value="<?= htmlspecialchars($row['dokumentasi'] ?? '') ?>">

            <div class="row g-3">
                <div class="col-md-12">
                    <label class="form-label">Nama Kegiatan <span class="text-danger">*</span></label>
                    <input type="text" name="nama_kegiatan" class="form-control" required value="<?= htmlspecialchars($row['nama_kegiatan']) ?>">
                </div>

                <div class="col-md-3">
                    <label class="form-label">Dari Tanggal <span class="text-danger">*</span></label>
                    <input type="date" name="tanggal_kegiatan" id="tgl_mulai" class="form-control" required value="<?= htmlspecialchars($row['tanggal_kegiatan']) ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Sampai Tanggal</label>
                    <input type="date" name="tanggal_selesai" id="tgl_selesai" class="form-control" value="<?= htmlspecialchars($row['tanggal_selesai'] ?: $row['tanggal_kegiatan']) ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Dari Jam</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-alarm"></i></span>
                        <input type="time" name="waktu_mulai" class="form-control" value="<?= htmlspecialchars($wMulai) ?>">
                    </div>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Sampai Jam</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-alarm"></i></span>
                        <input type="time" name="waktu_selesai" class="form-control" value="<?= htmlspecialchars($wSelesai) ?>">
                    </div>
                </div>

                <div class="col-md-6">
                    <label class="form-label">Lokasi <span class="text-danger">*</span></label>
                    <input type="text" name="lokasi" class="form-control" required value="<?= htmlspecialchars($row['lokasi']) ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Kategori Kegiatan <span class="text-danger">*</span></label>
                    <select name="kategori_kegiatan_id" id="kategori_kegiatan_id" class="form-select" required>
                        <option value="">-- Pilih Internal atau Eksternal --</option>
                        <?php foreach ($kategoriKegiatanOptions as $kategori): ?>
                        <option value="<?= (int)$kategori['id'] ?>" <?= (int)$row['kategori_kegiatan_id'] === (int)$kategori['id'] ? 'selected' : '' ?>><?= htmlspecialchars($kategori['nama']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <div class="form-text">Internal: kegiatan pegawai/unit BKHIT. Eksternal: kegiatan bersama masyarakat, pelaku usaha, atau instansi lain.</div>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Jenis Kegiatan <span class="text-danger">*</span></label>
                    <select name="jenis_kegiatan_id" id="jenis_kegiatan_id" class="form-select" required>
                        <option value="">-- Pilih Jenis --</option>
                        <?php foreach ($jenisKegiatanOptions as $jenis): ?>
                        <option value="<?= (int)$jenis['id'] ?>" data-kategori-id="<?= (int)$jenis['parent_id'] ?>"
                            <?= (int)$jenis['parent_id'] === (int)$row['kategori_kegiatan_id'] && $curJenis === $jenis['nama'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($jenis['nama']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <div class="form-text">Pilihan jenis kegiatan mengikuti kelompok Internal atau Eksternal yang dipilih.</div>
                </div>

                <div class="col-md-6">
                    <label class="form-label">Peserta</label>
                    <div class="d-flex gap-3 mb-2">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="peserta_kategori[]" value="Internal" id="peserta_internal" <?= $hasInternal ? 'checked' : '' ?>>
                            <label class="form-check-label" for="peserta_internal">Internal</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="peserta_kategori[]" value="Eksternal" id="peserta_eksternal" <?= $hasEksternal ? 'checked' : '' ?>>
                            <label class="form-check-label" for="peserta_eksternal">Eksternal</label>
                        </div>
                    </div>
                    <input type="text" name="peserta_detail" class="form-control form-control-sm" placeholder="Detail peserta (opsional)" value="<?= htmlspecialchars($pesertaDetail) ?>">
                </div>

                <div class="col-md-6">
                    <label class="form-label">Dokumentasi (Foto)</label>
                    <div class="mb-2">
                        <div class="img-preview-wrap <?= empty($row['dokumentasi']) ? 'd-none' : '' ?>">
                            <button type="button" class="btn-remove-img" data-existing="#existing_edit_agenda" data-file="#file_edit_agenda" title="Hapus gambar" aria-label="Hapus gambar"><i class="bi bi-x-lg"></i></button>
                            <img id="prev_edit_agenda" src="<?= !empty($row['dokumentasi']) ? UPLOAD_URL . htmlspecialchars($row['dokumentasi']) : '' ?>" class="img-preview <?= empty($row['dokumentasi']) ? 'd-none' : '' ?>" alt="Dokumentasi">
                        </div>
                    </div>
                    <input type="file" name="dokumentasi" id="file_edit_agenda" class="form-control img-input" accept="image/*" data-preview="#prev_edit_agenda">
                    <div class="form-text">Kosongkan jika tidak ingin mengganti foto dokumentasi.</div>
                </div>

                <div class="col-md-12">
                    <label class="form-label">Keterangan</label>
                    <textarea name="keterangan" class="form-control" rows="2"><?= htmlspecialchars($row['keterangan'] ?? '') ?></textarea>
                </div>

                <div class="col-12 d-flex gap-2">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>Simpan Perubahan</button>
                    <a href="<?= htmlspecialchars($backUrl) ?>" class="btn btn-secondary">Kembali</a>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
var kategoriKegiatanSelect = document.getElementById('kategori_kegiatan_id');
var jenisKegiatanSelect = document.getElementById('jenis_kegiatan_id');
function filterJenisKegiatan() {
    if (!kategoriKegiatanSelect || !jenisKegiatanSelect) return;
    Array.from(jenisKegiatanSelect.options).forEach(function(option) {
        if (!option.value) return;
        var matchesCategory = option.dataset.kategoriId === kategoriKegiatanSelect.value;
        option.hidden = !matchesCategory;
        option.disabled = !matchesCategory;
    });
    if (jenisKegiatanSelect.selectedOptions.length && jenisKegiatanSelect.selectedOptions[0].disabled) {
        jenisKegiatanSelect.value = '';
    }
}
kategoriKegiatanSelect?.addEventListener('change', filterJenisKegiatan);
filterJenisKegiatan();

document.querySelectorAll('.img-input').forEach(function(input) {
    input.addEventListener('change', function() {
        var preview = document.querySelector(this.dataset.preview);
        if (!preview) return;
        if (this.files && this.files[0]) {
            var reader = new FileReader();
            reader.onload = function(e) {
                preview.src = e.target.result;
                preview.classList.remove('d-none');
            };
            reader.readAsDataURL(this.files[0]);
        }
    });
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
