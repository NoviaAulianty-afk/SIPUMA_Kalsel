<?php
// pages/edit_monitoring.php — Form edit khusus Media Monitoring
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
requireLogin();
$pageTitle = 'Edit Data Monitoring';
$pdo = getDB();

$id = (int)($_GET['id'] ?? 0);
if (!$id) { header('Location: ' . BASE_URL . '/pages/monitoring_media.php'); exit; }

$stmt = $pdo->prepare("SELECT * FROM media_monitoring WHERE id=? LIMIT 1");
$stmt->execute([$id]);
$row = $stmt->fetch();
if (!$row) { header('Location: ' . BASE_URL . '/pages/monitoring_media.php'); exit; }
requireAdminCanModifyCreator($pdo, $row['created_by'] ?? null, BASE_URL . '/pages/monitoring_media.php');

$retMonth = (int)($_GET['month'] ?? 0);
$retYear  = (int)($_GET['year']  ?? 0);
$retFilter = ($retMonth && $retYear) ? "?month=$retMonth&year=$retYear" : '';
$backUrl   = getReturnUrl(BASE_URL . '/pages/monitoring_media.php' . $retFilter, '#rekap-media-monitoring');

$jenisMedOptions = ['internasional'=>'Internasional','nasional'=>'Nasional','lokal'=>'Lokal','radio'=>'Radio'];
$jenisPubOptions = ['online'=>'Online / Media Online','cetak'=>'Cetak / Media Cetak','radio'=>'Radio','televisi'=>'TV / Siaran Televisi','youtube'=>'YouTube'];

// Parse timecode dari judul
$judulBersih = preg_replace('/\s*\(\d{1,2}:\d{2}:\d{2}\)\s*$/', '', $row['judul_berita']);
$tcH = '00'; $tcM = '00'; $tcS = '00'; $mediaTimecodeRaw = '';
if (preg_match('/\s*\(((?:\d{1,2}:)?\d{1,2}:\d{2})\)\s*$/', $row['judul_berita'], $tm)) {
    $mediaTimecodeRaw = $tm[1];
    $parts = explode(':', $mediaTimecodeRaw);
    if (count($parts) === 3) { $tcH = str_pad($parts[0],2,'0',STR_PAD_LEFT); $tcM = str_pad($parts[1],2,'0',STR_PAD_LEFT); $tcS = str_pad($parts[2],2,'0',STR_PAD_LEFT); }
    elseif (count($parts) === 2) { $tcM = str_pad($parts[0],2,'0',STR_PAD_LEFT); $tcS = str_pad($parts[1],2,'0',STR_PAD_LEFT); }
}

$isTvYt = in_array($row['jenis_publikasi'], ['televisi','youtube']);

include __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="page-title mb-0">Edit Data Monitoring</h4>
        <div class="page-subtitle">Ubah data media monitoring yang sudah diinput</div>
    </div>
    <a href="<?= htmlspecialchars($backUrl) ?>" class="btn btn-sm btn-secondary">
        <i class="bi bi-arrow-left me-1"></i> Kembali
    </a>
</div>

<div class="card">
    <div class="card-header"><i class="bi bi-broadcast-pin me-2 text-success"></i><strong>Edit Media Eksternal</strong></div>
    <div class="card-body">
        <form method="POST" action="<?= BASE_URL ?>/api/media_monitoring.php?action=update" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
            <input type="hidden" name="id" value="<?= $row['id'] ?>">
            <input type="hidden" name="return_month" value="<?= $retMonth ?>">
            <input type="hidden" name="return_year" value="<?= $retYear ?>">
            <div class="row g-3">
                <div class="col-12">
                    <label class="form-label">Judul Berita <span class="text-danger">*</span></label>
                    <input type="text" name="judul_berita" class="form-control" required value="<?= htmlspecialchars($judulBersih) ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Waktu Unggah <span class="text-danger">*</span></label>
                    <input type="date" name="waktu_unggah" class="form-control" required value="<?= $row['waktu_unggah'] ?>">
                </div>

                <!-- Jenis Media: sembunyi jika TV/YouTube -->
                <div class="col-md-4" id="jenis-media-wrap" <?= $isTvYt ? 'style="display:none"' : '' ?>>
                    <label class="form-label">Jenis Media <span class="text-danger">*</span></label>
                    <select name="jenis_media" id="jenis_media" class="form-select" <?= $isTvYt ? '' : 'required' ?>>
                        <option value="">-- Pilih --</option>
                        <?php foreach ($jenisMedOptions as $k => $v): ?>
                        <option value="<?= $k ?>" <?= $row['jenis_media'] === $k ? 'selected' : '' ?>><?= $v ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-4">
                    <label class="form-label">Jenis Publikasi <span class="text-danger">*</span>
                        <small class="text-muted">(menentukan laporan)</small>
                    </label>
                    <select name="jenis_publikasi" id="jenis_publikasi" class="form-select" required>
                        <?php foreach ($jenisPubOptions as $k => $v): ?>
                        <option value="<?= $k ?>" <?= $row['jenis_publikasi'] === $k ? 'selected' : '' ?>><?= $v ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Timecode (hanya TV/YouTube) -->
                <div class="col-12 media-timecode-group <?= $isTvYt ? '' : 'd-none' ?>">
                    <label class="form-label">Waktu Tayang <small class="text-muted">(opsional)</small></label>
                    <div class="tc-wrap">
                        <div class="tc-unit">
                            <button type="button" class="tc-btn tc-up" data-target="tc_jam"><i class="bi bi-chevron-up"></i></button>
                            <input type="text" id="tc_jam" class="tc-input" value="<?= $tcH ?>" maxlength="2" inputmode="numeric" autocomplete="off">
                            <button type="button" class="tc-btn tc-down" data-target="tc_jam"><i class="bi bi-chevron-down"></i></button>
                            <span class="tc-label">JAM</span>
                        </div>
                        <span class="tc-sep">:</span>
                        <div class="tc-unit">
                            <button type="button" class="tc-btn tc-up" data-target="tc_menit"><i class="bi bi-chevron-up"></i></button>
                            <input type="text" id="tc_menit" class="tc-input" value="<?= $tcM ?>" maxlength="2" inputmode="numeric" autocomplete="off">
                            <button type="button" class="tc-btn tc-down" data-target="tc_menit"><i class="bi bi-chevron-down"></i></button>
                            <span class="tc-label">MENIT</span>
                        </div>
                        <span class="tc-sep">:</span>
                        <div class="tc-unit">
                            <button type="button" class="tc-btn tc-up" data-target="tc_detik"><i class="bi bi-chevron-up"></i></button>
                            <input type="text" id="tc_detik" class="tc-input" value="<?= $tcS ?>" maxlength="2" inputmode="numeric" autocomplete="off">
                            <button type="button" class="tc-btn tc-down" data-target="tc_detik"><i class="bi bi-chevron-down"></i></button>
                            <span class="tc-label">DETIK</span>
                        </div>
                        <div class="tc-preview-wrap">
                            <span class="tc-preview-badge" id="tc_preview"><?= $mediaTimecodeRaw ?: '00:00:00' ?></span>
                            <span class="tc-preview-hint">tampil di tabel</span>
                        </div>
                    </div>
                    <input type="hidden" name="media_timecode" id="media_timecode_value" value="<?= htmlspecialchars($mediaTimecodeRaw) ?>">
                    <div class="form-text mt-1"><i class="bi bi-info-circle me-1"></i>Isi waktu tayang secara manual.</div>
                </div>

                <!-- Bukti -->
                <div class="col-12">
                    <label class="form-label">Bukti Media Eksternal <span class="text-danger">*</span></label>
                    <div class="d-flex gap-4 mb-2">
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="bukti_type" value="link" id="bt_link" <?= ($row['bukti_type'] ?? 'link') === 'link' ? 'checked' : '' ?>>
                            <label class="form-check-label" for="bt_link">Tautan / Link</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="bukti_type" value="gambar" id="bt_gambar" <?= ($row['bukti_type'] ?? '') === 'gambar' ? 'checked' : '' ?>>
                            <label class="form-check-label" for="bt_gambar">Gambar / Screenshot</label>
                        </div>
                    </div>
                    <div class="bukti-link-group">
                        <input type="url" name="bukti_link" class="form-control" value="<?= htmlspecialchars($row['bukti_link'] ?? '') ?>" placeholder="https://...">
                    </div>
                    <div class="bukti-gambar-group d-none">
                        <input type="file" name="bukti_gambar" class="form-control img-input" data-preview="#preview_mon_edit" accept="image/*">
                        <?php if (!empty($row['bukti_gambar'])): ?>
                        <img src="<?= UPLOAD_URL . htmlspecialchars($row['bukti_gambar']) ?>" id="preview_mon_edit" class="img-preview mt-2">
                        <input type="hidden" name="existing_gambar" value="<?= htmlspecialchars($row['bukti_gambar']) ?>">
                        <?php else: ?>
                        <img id="preview_mon_edit" class="img-preview mt-2 d-none" src="">
                        <?php endif; ?>
                    </div>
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
(function(){
    var selPub     = document.getElementById('jenis_publikasi');
    var jmWrap     = document.getElementById('jenis-media-wrap');
    var jmSel      = document.getElementById('jenis_media');
    var tcGroup    = document.querySelector('.media-timecode-group');
    var tcVal      = document.getElementById('media_timecode_value');

    function pad(n){ return String(n).padStart(2,'0'); }
    function getVal(id){ return parseInt(document.getElementById(id).value)||0; }
    function setVal(id,v){ document.getElementById(id).value = pad(v); updatePreview(); }
    function clamp(v,max){ return Math.min(Math.max(v,0),max); }

    function updatePreview(){
        var h=pad(getVal('tc_jam')),m=pad(getVal('tc_menit')),s=pad(getVal('tc_detik'));
        var str=h+':'+m+':'+s;
        var prev=document.getElementById('tc_preview');
        if(prev) prev.textContent=str;
        if(tcVal) tcVal.value=str;
    }

    document.querySelectorAll('.tc-btn').forEach(function(btn){
        btn.addEventListener('click',function(){
            var tid=this.dataset.target;
            var maxV={tc_jam:23,tc_menit:59,tc_detik:59}[tid]??59;
            var cur=getVal(tid);
            setVal(tid, clamp(this.classList.contains('tc-up')?cur+1:cur-1, maxV));
        });
    });
    document.querySelectorAll('.tc-input').forEach(function(inp){
        inp.addEventListener('blur',function(){
            var maxV={tc_jam:23,tc_menit:59,tc_detik:59}[this.id]??59;
            setVal(this.id, clamp(parseInt(this.value)||0, maxV));
        });
        inp.addEventListener('input', updatePreview);
    });

    function toggleTvYt(){
        if(!selPub) return;
        var isTvYt = selPub.value==='televisi'||selPub.value==='youtube';
        // Jenis Media
        if(jmWrap){
            jmWrap.style.display = isTvYt?'none':'';
            if(jmSel){ isTvYt ? jmSel.removeAttribute('required') : jmSel.setAttribute('required','required'); if(isTvYt) jmSel.value='nasional'; }
        }
        // Timecode
        if(tcGroup){ isTvYt ? tcGroup.classList.remove('d-none') : tcGroup.classList.add('d-none'); if(!isTvYt && tcVal) tcVal.value=''; }
        updatePreview();
    }
    if(selPub){ selPub.addEventListener('change', toggleTvYt); toggleTvYt(); }

    // Bukti toggle
    document.querySelectorAll('input[name="bukti_type"]').forEach(function(r){
        r.addEventListener('change', function(){
            var isGambar = this.value==='gambar';
            document.querySelector('.bukti-link-group').classList.toggle('d-none', isGambar);
            document.querySelector('.bukti-gambar-group').classList.toggle('d-none', !isGambar);
        });
    });
    // init
    var currentType = document.querySelector('input[name="bukti_type"]:checked');
    if(currentType && currentType.value==='gambar'){
        document.querySelector('.bukti-link-group').classList.add('d-none');
        document.querySelector('.bukti-gambar-group').classList.remove('d-none');
    }

    updatePreview();
})();
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
