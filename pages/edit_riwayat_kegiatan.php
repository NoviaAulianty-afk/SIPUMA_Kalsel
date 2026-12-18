<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/jenis_kegiatan.php';
requireLogin();
if (isAdmin() || isPimpinan()) {
    header('Location: ' . BASE_URL . '/pages/dashboard.php');
    exit;
}

$pageTitle = 'Edit Riwayat Kegiatan';
$pdo = getDB();
ensureAgendaKegiatanTable($pdo);
ensureAgendaKegiatanCategoryColumn($pdo);

$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare(
    "SELECT * FROM agenda_kegiatan
     WHERE id = ? AND created_by = ? AND status_verifikasi IN ('menunggu', 'ditolak')
       AND deleted_by_admin = 0 AND hidden_from_verifikasi = 0
     LIMIT 1"
);
$stmt->execute([$id, currentUser()['id']]);
$row = $stmt->fetch();
if (!$row) {
    header('Location: ' . BASE_URL . '/pages/riwayat_kegiatan.php?error=' . urlencode('Agenda tidak ditemukan atau sudah tidak dapat diedit.'));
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

$wMulai = '';
$wSelesai = '';
if (!empty($row['waktu'])) {
    if (preg_match('/(\d{2}:\d{2})\s*-\s*(\d{2}:\d{2})/', $row['waktu'], $waktuMatch)) {
        $wMulai = $waktuMatch[1];
        $wSelesai = $waktuMatch[2];
    } elseif (preg_match('/s\/d\s*(\d{2}:\d{2})/', $row['waktu'], $waktuMatch)) {
        $wSelesai = $waktuMatch[1];
    } elseif (preg_match('/(\d{2}:\d{2})/', $row['waktu'], $waktuMatch)) {
        $wMulai = $waktuMatch[1];
    }
}

$curJenis = $row['jenis_kegiatan'] ?? '';

$curPeserta = $row['peserta'] ?? '';
$hasInternal = stripos($curPeserta, 'Internal') !== false;
$hasEksternal = stripos($curPeserta, 'Eksternal') !== false;
$pesertaDetail = $curPeserta;
if (strpos($curPeserta, '—') !== false) {
    $pesertaParts = explode('—', $curPeserta, 2);
    $pesertaDetail = trim($pesertaParts[1] ?? '');
} elseif (in_array(trim($curPeserta), ['Internal', 'Eksternal', 'Internal & Eksternal'], true)) {
    $pesertaDetail = '';
}

$backUrl = BASE_URL . '/pages/riwayat_kegiatan.php';
include __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="page-title mb-0">Edit Riwayat Kegiatan</h4>
        <div class="page-subtitle">Perbarui agenda sebelum diverifikasi oleh Admin</div>
    </div>
</div>

<?php if (!empty($_GET['error'])): ?>
<div class="alert alert-danger"><?= htmlspecialchars($_GET['error']) ?></div>
<?php endif; ?>

<?php if ($row['status_verifikasi'] === 'ditolak'): ?>
<div class="alert alert-danger">
    <div class="fw-bold mb-1"><i class="bi bi-x-circle-fill me-1"></i>Agenda Ini Ditolak oleh Admin</div>
    <div class="small"><strong>Alasan Penolakan:</strong> <?= htmlspecialchars($row['catatan_admin'] ?: 'Tidak ada catatan.') ?></div>
    <div class="small mt-1">Silakan perbaiki data di bawah ini lalu klik <strong>Simpan &amp; Kirim Ulang</strong> untuk diverifikasi kembali.</div>
</div>
<?php endif; ?>

<div class="card card-accent-sky">
    <div class="card-header"><i class="bi bi-calendar-check me-2 text-primary"></i><strong>Form Edit Agenda Kegiatan</strong></div>
    <div class="card-body">
        <form method="POST" action="<?= BASE_URL ?>/api/agenda_kegiatan.php?action=update_owner" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
            <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
            <input type="hidden" name="existing_dokumentasi" id="existing_edit_riwayat" value="<?= htmlspecialchars($row['dokumentasi'] ?? '') ?>">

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
                            <button type="button" class="btn-remove-img" data-existing="#existing_edit_riwayat" data-file="#file_edit_riwayat" title="Hapus gambar" aria-label="Hapus gambar"><i class="bi bi-x-lg"></i></button>
                            <img id="prev_edit_agenda" src="<?= !empty($row['dokumentasi']) ? UPLOAD_URL . htmlspecialchars($row['dokumentasi']) : '' ?>" class="img-preview <?= empty($row['dokumentasi']) ? 'd-none' : '' ?>" alt="Dokumentasi">
                        </div>
                    </div>
                    <input type="file" name="dokumentasi" id="file_edit_riwayat" class="form-control img-input" accept="image/*" data-preview="#prev_edit_agenda">
                    <div class="form-text">Kosongkan jika tidak ingin mengganti foto dokumentasi.</div>
                </div>

                <div class="col-md-12">
                    <label class="form-label">Keterangan</label>
                    <textarea name="keterangan" class="form-control" rows="2"><?= htmlspecialchars($row['keterangan'] ?? '') ?></textarea>
                </div>

                <div class="col-12 d-flex gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi <?= $row['status_verifikasi'] === 'ditolak' ? 'bi-send' : 'bi-save' ?> me-1"></i>
                        <?= $row['status_verifikasi'] === 'ditolak' ? 'Simpan &amp; Kirim Ulang' : 'Simpan Perubahan' ?>
                    </button>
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

document.getElementById('tgl_mulai')?.addEventListener('change', function() {
    var tglSelesai = document.getElementById('tgl_selesai');
    if (tglSelesai && (!tglSelesai.value || tglSelesai.value < this.value)) {
        tglSelesai.value = this.value;
    }
});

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
