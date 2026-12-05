<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/jenis_kegiatan.php';
requireAdmin();

$pageTitle = 'Tambah Laporan Kegiatan (Admin)';
$pdo = getDB();
ensureAgendaKegiatanTable($pdo);
ensureAgendaKegiatanCategoryColumn($pdo);
$kategoriKegiatanOptions = $pdo->query("SELECT id, nama FROM jenis_kegiatan WHERE parent_id IS NULL AND is_active = 1 ORDER BY id")->fetchAll();
$jenisKegiatanOptions = $pdo->query("SELECT id, nama, parent_id FROM jenis_kegiatan WHERE parent_id IS NOT NULL AND is_active = 1 ORDER BY parent_id, nama")->fetchAll();

$backUrl = getReturnUrl(BASE_URL . '/pages/laporan_kegiatan.php');

include __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="page-title mb-0">Tambah Laporan Kegiatan</h4>
        <div class="page-subtitle">Input langsung oleh Admin (otomatis berstatus Terverifikasi)</div>
    </div>
</div>

<?php if (!empty($_GET['error'])): ?>
<div class="alert alert-danger"><?= htmlspecialchars($_GET['error']) ?></div>
<?php endif; ?>

<div class="card card-accent-sky">
    <div class="card-header d-flex align-items-center gap-2">
        <i class="bi bi-calendar-plus icon-sky"></i>
        <strong>Form Tambah Laporan Kegiatan (Admin)</strong>
    </div>
    <div class="card-body">
        <form method="POST" action="<?= BASE_URL ?>/api/agenda_kegiatan.php?action=create" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
            <input type="hidden" name="from_admin" value="1">

            <div class="row g-3">
                <div class="col-md-12">
                    <label class="form-label">Nama Kegiatan <span class="text-danger">*</span></label>
                    <input type="text" name="nama_kegiatan" class="form-control" placeholder="Contoh: Rapat Koordinasi Pengawasan Karantina" required>
                </div>

                <div class="col-md-3">
                    <label class="form-label">Dari Tanggal <span class="text-danger">*</span></label>
                    <input type="date" name="tanggal_kegiatan" id="tgl_mulai" class="form-control" value="<?= date('Y-m-d') ?>" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Sampai Tanggal</label>
                    <input type="date" name="tanggal_selesai" id="tgl_selesai" class="form-control" value="<?= date('Y-m-d') ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Dari Jam</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-alarm"></i></span>
                        <input type="time" name="waktu_mulai" class="form-control">
                    </div>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Sampai Jam</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-alarm"></i></span>
                        <input type="time" name="waktu_selesai" class="form-control">
                    </div>
                </div>

                <div class="col-md-6">
                    <label class="form-label">Lokasi <span class="text-danger">*</span></label>
                    <input type="text" name="lokasi" class="form-control" placeholder="Contoh: Aula BKHIT Kalsel" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Kategori Kegiatan <span class="text-danger">*</span></label>
                    <select name="kategori_kegiatan_id" id="kategori_kegiatan_id" class="form-select" required>
                        <option value="">-- Pilih Internal atau Eksternal --</option>
                        <?php foreach ($kategoriKegiatanOptions as $kategori): ?>
                        <option value="<?= (int)$kategori['id'] ?>"><?= htmlspecialchars($kategori['nama']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <div class="form-text">Internal: kegiatan pegawai/unit BKHIT. Eksternal: kegiatan bersama masyarakat, pelaku usaha, atau instansi lain.</div>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Jenis Kegiatan <span class="text-danger">*</span></label>
                    <select name="jenis_kegiatan_id" id="jenis_kegiatan_id" class="form-select" required>
                        <option value="">-- Pilih Jenis --</option>
                        <?php foreach ($jenisKegiatanOptions as $jenis): ?>
                        <option value="<?= (int)$jenis['id'] ?>" data-kategori-id="<?= (int)$jenis['parent_id'] ?>"><?= htmlspecialchars($jenis['nama']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <div class="form-text">Pilihan jenis kegiatan mengikuti kelompok Internal atau Eksternal yang dipilih.</div>
                </div>

                <div class="col-md-6">
                    <label class="form-label">Peserta</label>
                    <div class="d-flex gap-3 mb-2">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="peserta_kategori[]" value="Internal" id="peserta_internal">
                            <label class="form-check-label" for="peserta_internal">Internal</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="peserta_kategori[]" value="Eksternal" id="peserta_eksternal">
                            <label class="form-check-label" for="peserta_eksternal">Eksternal</label>
                        </div>
                    </div>
                    <input type="text" name="peserta_detail" class="form-control form-control-sm" placeholder="Detail peserta (opsional, misal: Tim Humas, Instansi Terkait)">
                </div>

                <div class="col-md-6">
                    <label class="form-label">Dokumentasi (Foto) <span class="text-danger">*</span></label>
                    <input type="file" name="dokumentasi" class="form-control img-input" accept="image/*" data-preview="#prev_agenda_admin" required>
                    <div class="form-text">Wajib unggah foto dokumentasi kegiatan (otomatis dikompres).</div>
                    <img id="prev_agenda_admin" src="" class="img-preview mt-2 d-none" alt="Preview Dokumentasi">
                </div>

                <div class="col-md-12">
                    <label class="form-label">Keterangan</label>
                    <textarea name="keterangan" class="form-control" rows="2" placeholder="Catatan tambahan (opsional)"></textarea>
                </div>

                <div class="col-12 d-flex gap-2">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>Simpan Laporan Kegiatan</button>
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
