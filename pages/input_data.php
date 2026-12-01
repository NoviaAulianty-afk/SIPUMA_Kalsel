<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
requireLogin();
requireNonPimpinan();
$pageTitle = 'Input Data Publikasi';
$pdo = getDB();
ensurePublicationImageColumns($pdo);
ensureProdukKehumasanYouTubeColumn($pdo);
ensureKomunikasiInternalTanggalColumn($pdo);
ensureInsightAkunMediaSosialTable($pdo);

$activeTab = $_GET['tab'] ?? 'berita';
$validTabs = ['berita','ucapan','kehumasan','internal','insight_medsos','monitoring','analisis','rilis','luar_ruangan'];
if (!in_array($activeTab, $validTabs)) $activeTab = 'berita';

$wilkerList   = $pdo->query("SELECT * FROM wilker WHERE is_active=1 ORDER BY id")->fetchAll();
$categoryList = $pdo->query("SELECT * FROM categories WHERE is_active=1 ORDER BY id")->fetchAll();

// Edit mode data
$editId = (int)($_GET['edit'] ?? 0);
$editData = null;
if ($editId > 0) {
    $tableMap = [
        'berita'      => 'rekap_pemberitaan',
        'ucapan'      => 'ucapan',
        'kehumasan'   => 'produk_kehumasan',
        'internal'    => 'komunikasi_internal',
        'insight_medsos' => 'insight_akun_media_sosial',
        'monitoring'  => 'media_monitoring',
        'analisis'    => 'analisis_isu',
        'rilis'       => 'jumlah_rilis',
        'luar_ruangan'=> 'luar_ruangan',
    ];
    if (isset($tableMap[$activeTab])) {
        $stmt = $pdo->prepare("SELECT * FROM {$tableMap[$activeTab]} WHERE id=? LIMIT 1");
        $stmt->execute([$editId]);
        $editData = $stmt->fetch();
    }
}

// ── Kategori data: ke mana data ini terhitung di dashboard ──
$dataKategori = [
    'berita'       => ['label' => 'Berita',          'color' => 'blue',   'icon' => 'bi-newspaper',       'desc' => 'Dihitung pada kolom Berita di Rekapitulasi Bulanan'],
    'ucapan'       => ['label' => 'Non-Berita',       'color' => 'purple', 'icon' => 'bi-emoji-smile',      'desc' => 'Dihitung pada kolom Non-Berita di Rekapitulasi Bulanan'],
    'kehumasan'    => ['label' => 'Non-Berita',       'color' => 'purple', 'icon' => 'bi-camera',           'desc' => 'Dihitung pada kolom Non-Berita di Rekapitulasi Bulanan'],
    'internal'     => ['label' => 'Non-Berita',       'color' => 'purple', 'icon' => 'bi-chat-dots',        'desc' => 'Dihitung pada kolom Non-Berita di Rekapitulasi Bulanan'],
    'insight_medsos' => ['label' => 'Non-Berita',       'color' => 'purple', 'icon' => 'bi-share',            'desc' => 'Ditampilkan pada Laporan Publikasi, tetapi tidak masuk Laporan Publikasi BKHIT'],
    'monitoring'   => ['label' => 'Media Eksternal',  'color' => 'green',  'icon' => 'bi-broadcast-pin',    'desc' => 'Dihitung pada kolom Media Eksternal di Rekapitulasi Bulanan'],
    'analisis'     => ['label' => 'Media Eksternal',  'color' => 'green',  'icon' => 'bi-search',           'desc' => 'Masuk ke Analisis Isu Eksternal (tidak dihitung di rekap bulanan)'],
    'rilis'        => ['label' => 'Berita',           'color' => 'blue',   'icon' => 'bi-file-earmark',     'desc' => 'Masuk ke Laporan BKHIT — Berita Rilis'],
    'luar_ruangan' => ['label' => 'Non-Berita',       'color' => 'purple', 'icon' => 'bi-sign-turn-right',  'desc' => 'Masuk ke Laporan BKHIT — Publikasi Luar Ruangan'],
];

$colorMap = [
    'blue'   => ['bg' => 'rgba(37,99,235,0.08)',  'border' => 'rgba(37,99,235,0.2)',  'text' => '#1d4ed8',  'badge_bg' => '#2563eb'],
    'purple' => ['bg' => 'rgba(124,58,237,0.08)', 'border' => 'rgba(124,58,237,0.2)', 'text' => '#6d28d9',  'badge_bg' => '#7c3aed'],
    'green'  => ['bg' => 'rgba(5,150,105,0.08)',  'border' => 'rgba(5,150,105,0.2)',  'text' => '#047857',  'badge_bg' => '#059669'],
];

$tabLabels = [
    'berita'       => 'Rekap Pemberitaan',
    'ucapan'       => 'Ucapan Selamat & Hari Besar',
    'kehumasan'    => 'Produk Kehumasan',
    'internal'     => 'Komunikasi Internal',
    'insight_medsos' => 'Insight Akun Media Sosial',
    'monitoring'   => 'Media Eksternal',
    'analisis'     => 'Analisis Isu Eksternal',
    'rilis'        => 'Berita Rilis',
    'luar_ruangan' => 'Publikasi Luar Ruangan',
];

$tabIcons = [
    'berita'       => 'bi-newspaper',
    'ucapan'       => 'bi-emoji-smile',
    'kehumasan'    => 'bi-camera',
    'internal'     => 'bi-chat-dots',
    'insight_medsos' => 'bi-share',
    'monitoring'   => 'bi-broadcast-pin',
    'analisis'     => 'bi-search',
    'rilis'        => 'bi-file-earmark',
    'luar_ruangan' => 'bi-sign-turn-right',
];

// Group tabs by kategori for sidebar
$tabGroups = [
    'Berita'          => ['berita', 'rilis'],
    'Non-Berita'      => ['ucapan', 'kehumasan', 'internal', 'insight_medsos', 'luar_ruangan'],
    'Media Eksternal'  => ['monitoring', 'analisis'],
];

$groupColors = [
    'Berita'           => ['dot' => '#2563eb', 'label' => 'bg-primary'],
    'Non-Berita'       => ['dot' => '#7c3aed', 'label' => 'bg-purple'],
    'Media Eksternal'  => ['dot' => '#059669', 'label' => 'bg-success'],
];

$jenisMedOptions  = ['internasional'=>'Internasional','nasional'=>'Nasional','lokal'=>'Lokal','radio'=>'Radio'];
$jenisPubOptions  = ['online'=>'Online / Media Online','cetak'=>'Cetak / Media Cetak','radio'=>'Radio','televisi'=>'TV / Siaran Televisi','youtube'=>'YouTube'];
$jenisLuarOptions = [
    'billboard'          => 'Billboard / Baliho / Videotron',
    'spanduk'            => 'Spanduk',
    'banner'             => 'Banner (Roll Banner/X Banner) / Banner Elektronik di TV Ruang Publik',
    'poster'             => 'Poster / Leaflet',
    'iklan_transportasi' => 'Iklan di Transportasi Umum',
];

$backUrl = getInputReturnUrl();

// Data khusus tampilan Admin: info penginput & 5 data terbaru pada tab aktif
$adminJabatan = '';
$recentAdminRows = [];
if (isAdmin()) {
    ensureUserJabatanColumn($pdo);
    $stJab = $pdo->prepare("SELECT jabatan FROM users WHERE id = ? LIMIT 1");
    $stJab->execute([currentUser()['id']]);
    $adminJabatan = (string)($stJab->fetchColumn() ?: '');

    $recentConfig = [
        'berita'         => ['table' => 'rekap_pemberitaan',         'title' => 'judul_berita',   'date' => 'waktu_unggah',     'edit' => 'edit_berita.php',         'page' => 'laporan_berita.php',   'anchor' => '#rekap-pemberitaan',        'type' => 'berita'],
        'ucapan'         => ['table' => 'ucapan',                    'title' => 'judul_konten',   'date' => 'waktu_unggah',     'edit' => 'edit_ucapan.php',         'page' => 'laporan_berita.php',   'anchor' => '#ucapan-hari-besar',        'type' => 'ucapan'],
        'kehumasan'      => ['table' => 'produk_kehumasan',          'title' => 'judul_kegiatan', 'date' => 'waktu',            'edit' => 'edit_kehumasan.php',      'page' => 'laporan_berita.php',   'anchor' => '#produk-kehumasan',         'type' => 'kehumasan'],
        'internal'       => ['table' => 'komunikasi_internal',       'title' => 'judul_kegiatan', 'date' => 'tanggal_kegiatan', 'edit' => 'edit_internal.php',       'page' => 'laporan_berita.php',   'anchor' => '#komunikasi-internal',      'type' => 'internal'],
        'insight_medsos' => ['table' => 'insight_akun_media_sosial', 'title' => 'platform',       'date' => 'tanggal_kegiatan', 'edit' => 'edit_insight_medsos.php', 'page' => 'laporan_berita.php',   'anchor' => '#insight-akun-media-sosial','type' => 'insight_medsos'],
        'monitoring'     => ['table' => 'media_monitoring',          'title' => 'judul_berita',   'date' => 'waktu_unggah',     'edit' => 'edit_monitoring.php',     'page' => 'monitoring_media.php', 'anchor' => '#rekap-media-monitoring',   'type' => 'monitoring'],
        'analisis'       => ['table' => 'analisis_isu',              'title' => 'topik',          'date' => 'waktu_unggah',     'edit' => 'edit_analisis.php',       'page' => 'monitoring_media.php', 'anchor' => '#analisis-isu-eksternal',   'type' => 'analisis'],
        'rilis'          => ['table' => 'jumlah_rilis',              'title' => 'judul',          'date' => 'tanggal_rilis',    'edit' => 'edit_rilis.php',          'page' => 'laporan_bkhit.php',    'anchor' => '#jumlah-rilis',             'type' => 'rilis'],
        'luar_ruangan'   => ['table' => 'luar_ruangan',              'title' => 'tema',           'date' => 'created_at',       'edit' => 'edit_luar_ruangan.php',   'page' => 'laporan_bkhit.php',    'anchor' => '#publikasi-luar-ruangan',   'type' => 'luar_ruangan'],
    ];
    if (isset($recentConfig[$activeTab])) {
        $rc = $recentConfig[$activeTab];
        $extraCols = ($activeTab === 'luar_ruangan') ? ', t.bulan AS item_month, t.tahun AS item_year' : '';
        $stmtRec = $pdo->query(
            "SELECT t.id, t.`{$rc['title']}` AS item_title, t.`{$rc['date']}` AS item_date,
                    CASE
                        WHEN DATE(t.created_at) < CURRENT_DATE()
                        THEN DATE_ADD(t.created_at, INTERVAL 8 HOUR)
                        ELSE t.created_at
                    END AS input_date,
                    u.nama AS creator_nama{$extraCols}
             FROM `{$rc['table']}` t
             LEFT JOIN users u ON u.id = t.created_by
             ORDER BY t.id DESC
             LIMIT 5"
        );
        $recentAdminRows = $stmtRec->fetchAll();
    }
}

include __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="page-title mb-0">Input Data Publikasi</h4>
        <div class="page-subtitle">Pusat pengelolaan seluruh data publikasi dan monitoring media</div>
    </div>
    <a href="<?= htmlspecialchars($backUrl) ?>" class="btn btn-sm btn-secondary">
        <i class="bi bi-arrow-left me-1"></i> Kembali
    </a>
</div>

<!-- Legenda kategori -->
<div class="d-flex flex-wrap gap-2 mb-4">
    <span style="font-size:0.72rem;font-weight:600;color:#64748b;align-self:center">Data masuk ke:</span>
    <span class="badge" style="background:#2563eb;color:#fff;border-radius:100px;padding:.35em .9em;font-size:0.72rem">📰 Berita</span>
    <span class="badge" style="background:#7c3aed;color:#fff;border-radius:100px;padding:.35em .9em;font-size:0.72rem">🎯 Non-Berita</span>
    <span class="badge" style="background:#059669;color:#fff;border-radius:100px;padding:.35em .9em;font-size:0.72rem">📡 Media Eksternal</span>
</div>

<div class="row g-4">
    <!-- Tab Nav (vertical) -->
    <div class="col-xl-3">
        <div class="card input-data-nav-card">
            <div class="card-header" style="font-size:0.82rem;font-weight:700">
                <i class="bi bi-grid-3x2-gap icon-blue"></i> Pilih Jenis Data
            </div>
            <div class="list-group list-group-flush input-data-nav">
                <?php foreach ($tabGroups as $groupName => $keys):
                    $gColor = $groupColors[$groupName]; ?>
                <!-- Group label -->
                <div class="px-3 pt-2 pb-1" style="font-size:0.62rem;font-weight:700;text-transform:uppercase;letter-spacing:0.1em;color:#94a3b8;display:flex;align-items:center;gap:6px">
                    <span style="width:8px;height:8px;border-radius:50%;background:<?= $gColor['dot'] ?>;flex-shrink:0;display:inline-block"></span>
                    <?= $groupName ?>
                </div>
                <?php foreach ($keys as $key): ?>
                <a href="?tab=<?= $key ?>"
                   class="list-group-item list-group-item-action input-data-tab d-flex align-items-center gap-2 <?= $activeTab === $key ? 'active' : '' ?>"
                   style="font-size:0.82rem;padding:.6rem 1rem .6rem 1.5rem;border-left:3px solid <?= $activeTab === $key ? $gColor['dot'] : 'transparent' ?>">
                    <i class="bi <?= $tabIcons[$key] ?>" style="font-size:0.9rem"></i>
                    <span><?= $tabLabels[$key] ?></span>
                </a>
                <?php endforeach; ?>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- Form Area -->
    <div class="col-xl-9">
        <div class="card">
            <!-- Card header with kategori badge -->
            <?php
            $kat   = $dataKategori[$activeTab];
            $col   = $colorMap[$kat['color']];
            ?>
            <div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-2">
                <div class="d-flex align-items-center gap-2">
                    <i class="bi <?= $kat['icon'] ?>" style="background:<?= $col['bg'] ?>;color:<?= $col['text'] ?>;padding:7px;border-radius:9px;font-size:1rem"></i>
                    <strong><?= $editData ? 'Edit' : 'Tambah' ?>: <?= $tabLabels[$activeTab] ?></strong>
                </div>
                <!-- Kategori indicator -->
                <div class="d-flex align-items-center gap-2">
                    <span style="font-size:0.68rem;color:#94a3b8;font-weight:500">masuk ke dashboard sebagai</span>
                    <span style="background:<?= $col['badge_bg'] ?>;color:#fff;font-size:0.7rem;font-weight:700;padding:.3em .85em;border-radius:100px;letter-spacing:0.03em">
                        <?= $kat['label'] ?>
                    </span>
                </div>
            </div>

            <!-- Info banner -->
            <div style="background:<?= $col['bg'] ?>;border-bottom:1px solid <?= $col['border'] ?>;padding:.6rem 1.25rem;font-size:0.78rem;color:<?= $col['text'] ?>;display:flex;align-items:center;gap:8px">
                <i class="bi bi-info-circle-fill" style="font-size:0.9rem;flex-shrink:0"></i>
                <?= $kat['desc'] ?>
            </div>

            <div class="card-body">

            <?php if ($activeTab === 'berita'): ?>
            <!-- FORM: Rekap Pemberitaan -->
            <form method="POST" action="<?= BASE_URL ?>/api/rekap_pemberitaan.php?action=<?= $editData ? 'update' : 'create' ?>" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                <?php if ($editData): ?><input type="hidden" name="id" value="<?= $editData['id'] ?>"><?php endif; ?>
                <div class="row g-3">
                    <div class="col-12">
                        <label class="form-label">Judul Berita <span class="text-danger">*</span></label>
                        <input type="text" name="judul_berita" class="form-control" required value="<?= htmlspecialchars($editData['judul_berita'] ?? '') ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Waktu Unggah <span class="text-danger">*</span></label>
                        <input type="date" name="waktu_unggah" class="form-control" required value="<?= $editData['waktu_unggah'] ?? date('Y-m-d') ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Wilayah Kerja <span class="text-danger">*</span></label>
                        <select name="wilker_id" class="form-select" required>
                            <option value="">-- Pilih Wilker --</option>
                            <?php foreach ($wilkerList as $w): ?>
                            <option value="<?= $w['id'] ?>" <?= ($editData['wilker_id'] ?? '') == $w['id'] ? 'selected' : '' ?>><?= htmlspecialchars($w['nama']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Kategori Berita <span class="text-danger">*</span></label>
                        <select name="category_id" id="selectKategori" class="form-select" required>
                            <option value="">-- Pilih Kategori --</option>
                            <?php foreach ($categoryList as $c): ?>
                            <option value="<?= $c['id'] ?>" <?= ($editData['category_id'] ?? '') == $c['id'] ? 'selected' : '' ?>><?= htmlspecialchars($c['nama']) ?></option>
                            <?php endforeach; ?>
                            <option value="lainnya">✏️ Lainnya (isi sendiri)</option>
                        </select>
                        <div id="kategoriCustomWrap" class="mt-2 d-none">
                            <input type="text" name="category_custom" id="kategoriCustomInput"
                                   class="form-control"
                                   placeholder="Ketik nama kategori baru..."
                                   maxlength="100">
                            <div class="form-text text-muted" style="font-size:0.72rem">
                                <i class="bi bi-info-circle me-1"></i>Kategori baru akan otomatis tersimpan.
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4"><label class="form-label">Link Instagram</label><input type="url" name="link_ig" class="form-control" value="<?= htmlspecialchars($editData['link_ig'] ?? '') ?>" placeholder="https://www.instagram.com/p/..."></div>
                    <div class="col-md-4"><label class="form-label">Link Facebook</label><input type="url" name="link_fb" class="form-control" value="<?= htmlspecialchars($editData['link_fb'] ?? '') ?>" placeholder="https://facebook.com/..."></div>
                    <div class="col-md-4"><label class="form-label">Link Website</label><input type="url" name="link_website" class="form-control" value="<?= htmlspecialchars($editData['link_website'] ?? '') ?>" placeholder="https://..."></div>
                    <div class="col-md-8">
                        <label class="form-label">Gambar Publikasi <small class="text-muted">(ditampilkan di Laporan BKHIT)</small></label>
                        <input type="file" name="bukti_gambar" class="form-control img-input" data-preview="#preview_berita" accept="image/*">
                        <?php if (!empty($editData['bukti_gambar'])): ?>
                        <img src="<?= UPLOAD_URL . htmlspecialchars($editData['bukti_gambar']) ?>" id="preview_berita" class="img-preview mt-2">
                        <input type="hidden" name="existing_bukti_gambar" value="<?= htmlspecialchars($editData['bukti_gambar']) ?>">
                        <?php else: ?>
                        <img id="preview_berita" class="img-preview mt-2 d-none" src="" alt="Pratinjau gambar publikasi">
                        <?php endif; ?>
                    </div>
                    <div class="col-12 d-flex gap-2">
                        <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>Simpan</button>
                        <a href="<?= BASE_URL ?>/pages/laporan_berita.php#rekap-pemberitaan" class="btn btn-secondary">Lihat Data</a>
                        <?php if ($editData): ?><a href="?tab=berita" class="btn btn-outline-secondary">Tambah Baru</a><?php endif; ?>
                    </div>
                </div>
            </form>

            <?php elseif ($activeTab === 'ucapan'): ?>
            <!-- FORM: Ucapan -->
            <form method="POST" action="<?= BASE_URL ?>/api/ucapan.php?action=<?= $editData ? 'update' : 'create' ?>" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                <?php if ($editData): ?><input type="hidden" name="id" value="<?= $editData['id'] ?>"><?php endif; ?>
                <div class="row g-3">
                    <div class="col-12"><label class="form-label">Judul Konten <span class="text-danger">*</span></label><input type="text" name="judul_konten" class="form-control" required value="<?= htmlspecialchars($editData['judul_konten'] ?? '') ?>" placeholder="Contoh: Selamat Hari Kemerdekaan RI ke-80"></div>
                    <div class="col-12"><label class="form-label">Waktu Unggah <span class="text-danger">*</span></label><input type="date" name="waktu_unggah" class="form-control" required value="<?= $editData['waktu_unggah'] ?? date('Y-m-d') ?>"></div>
                    <div class="col-md-4"><label class="form-label">Link Instagram</label><input type="url" name="link_ig" class="form-control" value="<?= htmlspecialchars($editData['link_ig'] ?? '') ?>"></div>
                    <div class="col-md-4"><label class="form-label">Link Facebook</label><input type="url" name="link_fb" class="form-control" value="<?= htmlspecialchars($editData['link_fb'] ?? '') ?>"></div>
                    <div class="col-md-4"><label class="form-label">Link TikTok</label><input type="url" name="link_tiktok" class="form-control" value="<?= htmlspecialchars($editData['link_tiktok'] ?? '') ?>"></div>
                    <div class="col-md-8">
                        <label class="form-label">Gambar Publikasi <small class="text-muted">(ditampilkan di Laporan BKHIT)</small></label>
                        <input type="file" name="bukti_gambar" class="form-control img-input" data-preview="#preview_ucapan" accept="image/*">
                        <?php if (!empty($editData['bukti_gambar'])): ?>
                        <img src="<?= UPLOAD_URL . htmlspecialchars($editData['bukti_gambar']) ?>" id="preview_ucapan" class="img-preview mt-2">
                        <input type="hidden" name="existing_bukti_gambar" value="<?= htmlspecialchars($editData['bukti_gambar']) ?>">
                        <?php else: ?>
                        <img id="preview_ucapan" class="img-preview mt-2 d-none" src="" alt="Pratinjau gambar publikasi">
                        <?php endif; ?>
                    </div>
                    <div class="col-12 d-flex gap-2">
                        <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>Simpan</button>
                        <a href="<?= BASE_URL ?>/pages/laporan_berita.php#ucapan-selamat" class="btn btn-secondary">Lihat Data</a>
                        <?php if ($editData): ?><a href="?tab=ucapan" class="btn btn-outline-secondary">Tambah Baru</a><?php endif; ?>
                    </div>
                </div>
            </form>

            <?php elseif ($activeTab === 'kehumasan'): ?>
            <!-- FORM: Produk Kehumasan -->
            <form method="POST" action="<?= BASE_URL ?>/api/produk_kehumasan.php?action=<?= $editData ? 'update' : 'create' ?>" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                <?php if ($editData): ?><input type="hidden" name="id" value="<?= $editData['id'] ?>"><?php endif; ?>
                <div class="row g-3">
                    <div class="col-12"><label class="form-label">Judul Kegiatan <span class="text-danger">*</span></label><input type="text" name="judul_kegiatan" class="form-control" required value="<?= htmlspecialchars($editData['judul_kegiatan'] ?? '') ?>" placeholder="Contoh: Flyer Jalan Santai"></div>
                    <div class="col-md-4"><label class="form-label">Waktu <span class="text-danger">*</span></label><input type="date" name="waktu" class="form-control" required value="<?= $editData['waktu'] ?? date('Y-m-d') ?>"></div>
                    <div class="col-md-8">
                        <label class="form-label">Foto Hasil Kegiatan (Dokumentasi)</label>
                        <input type="file" name="hasil_kegiatan_foto" class="form-control img-input" data-preview="#preview_kehumasan" accept="image/*">
                        <?php if (!empty($editData['hasil_kegiatan_foto'])): ?>
                        <img src="<?= UPLOAD_URL . htmlspecialchars($editData['hasil_kegiatan_foto']) ?>" id="preview_kehumasan" class="img-preview mt-2">
                        <input type="hidden" name="existing_foto" value="<?= htmlspecialchars($editData['hasil_kegiatan_foto']) ?>">
                        <?php else: ?>
                        <img id="preview_kehumasan" class="img-preview mt-2 d-none" src="">
                        <?php endif; ?>
                    </div>
                    <div class="col-md-4"><label class="form-label">Link Instagram</label><input type="url" name="link_ig" class="form-control" value="<?= htmlspecialchars($editData['link_ig'] ?? '') ?>"></div>
                    <div class="col-md-4"><label class="form-label">Link Facebook</label><input type="url" name="link_fb" class="form-control" value="<?= htmlspecialchars($editData['link_fb'] ?? '') ?>"></div>
                    <div class="col-md-4"><label class="form-label">Link TikTok</label><input type="url" name="link_tiktok" class="form-control" value="<?= htmlspecialchars($editData['link_tiktok'] ?? '') ?>"></div>
                    <div class="col-md-4"><label class="form-label">Link YouTube</label><input type="url" name="link_youtube" class="form-control" value="<?= htmlspecialchars($editData['link_youtube'] ?? '') ?>"></div>
                    <div class="col-12 d-flex gap-2">
                        <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>Simpan</button>
                        <a href="<?= BASE_URL ?>/pages/laporan_berita.php#produk-kehumasan" class="btn btn-secondary">Lihat Data</a>
                        <?php if ($editData): ?><a href="?tab=kehumasan" class="btn btn-outline-secondary">Tambah Baru</a><?php endif; ?>
                    </div>
                </div>
            </form>

            <?php elseif ($activeTab === 'internal'): ?>
            <!-- FORM: Komunikasi Internal -->
            <form method="POST" action="<?= BASE_URL ?>/api/komunikasi_internal.php?action=<?= $editData ? 'update' : 'create' ?>">
                <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                <?php if ($editData): ?><input type="hidden" name="id" value="<?= $editData['id'] ?>"><?php endif; ?>
                <div class="alert alert-info d-flex gap-2 py-2" style="font-size:0.82rem">
                    <i class="bi bi-info-circle-fill"></i>
                    Contoh: Ucapan Ulang Tahun Pegawai, Ucapan Bela Sungkawa.
                </div>
                <div class="row g-3">
                    <div class="col-md-4"><label class="form-label">Tanggal Kegiatan <span class="text-danger">*</span></label><input type="date" name="tanggal_kegiatan" class="form-control" required value="<?= htmlspecialchars($editData['tanggal_kegiatan'] ?? date('Y-m-d')) ?>"></div>
                    <div class="col-12"><label class="form-label">Judul Kegiatan <span class="text-danger">*</span></label><input type="text" name="judul_kegiatan" class="form-control" required value="<?= htmlspecialchars($editData['judul_kegiatan'] ?? '') ?>" placeholder="Contoh: Ucapan Ulang Tahun Pegawai"></div>
                    <div class="col-md-3"><label class="form-label">Jumlah <span class="text-danger">*</span></label><input type="number" name="jumlah" class="form-control" required min="0" value="<?= $editData['jumlah'] ?? 1 ?>"></div>
                    <div class="col-md-9"><label class="form-label">Link Hasil Kegiatan</label><input type="url" name="link_hasil_kegiatan" class="form-control" value="<?= htmlspecialchars($editData['link_hasil_kegiatan'] ?? '') ?>" placeholder="https://drive.google.com/... atau link lainnya"></div>
                    <div class="col-12 d-flex gap-2">
                        <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>Simpan</button>
                        <a href="<?= BASE_URL ?>/pages/laporan_berita.php#komunikasi-internal" class="btn btn-secondary">Lihat Data</a>
                        <?php if ($editData): ?><a href="?tab=internal" class="btn btn-outline-secondary">Tambah Baru</a><?php endif; ?>
                    </div>
                </div>
            </form>

            <?php elseif ($activeTab === 'insight_medsos'): ?>
            <!-- FORM: Insight Akun Media Sosial -->
            <form method="POST" action="<?= BASE_URL ?>/api/insight_akun_media_sosial.php?action=<?= $editData ? 'update' : 'create' ?>">
                <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                <?php if ($editData): ?><input type="hidden" name="id" value="<?= $editData['id'] ?>"><?php endif; ?>
                <div class="row g-3">
                    <div class="col-md-4"><label class="form-label">Tanggal Kegiatan <span class="text-danger">*</span></label><input type="date" name="tanggal_kegiatan" class="form-control" required value="<?= htmlspecialchars($editData['tanggal_kegiatan'] ?? date('Y-m-d')) ?>"></div>
                    <div class="col-md-6"><label class="form-label">Platform <span class="text-danger">*</span></label><input type="text" name="platform" class="form-control" required value="<?= htmlspecialchars($editData['platform'] ?? '') ?>" placeholder="Contoh: Instagram"></div>
                    <div class="col-md-3"><label class="form-label">Jumlah <span class="text-danger">*</span></label><input type="number" name="jumlah" class="form-control" required min="0" value="<?= $editData['jumlah'] ?? 1 ?>"></div>
                    <div class="col-12"><label class="form-label">Hasil Kegiatan</label><input type="url" name="link_hasil_kegiatan" class="form-control" value="<?= htmlspecialchars($editData['link_hasil_kegiatan'] ?? '') ?>" placeholder="https://..."></div>
                    <div class="col-12 d-flex gap-2">
                        <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>Simpan</button>
                        <a href="<?= BASE_URL ?>/pages/laporan_berita.php#insight-akun-media-sosial" class="btn btn-secondary">Lihat Data</a>
                        <?php if ($editData): ?><a href="?tab=insight_medsos" class="btn btn-outline-secondary">Tambah Baru</a><?php endif; ?>
                    </div>
                </div>
            </form>

            <?php elseif ($activeTab === 'monitoring'): ?>
            <!-- FORM: Media Monitoring -->
            <form method="POST" action="<?= BASE_URL ?>/api/media_monitoring.php?action=<?= $editData ? 'update' : 'create' ?>" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                <?php if ($editData): ?><input type="hidden" name="id" value="<?= $editData['id'] ?>"><?php endif; ?>
                <div class="row g-3">
                    <div class="col-12"><label class="form-label">Judul Berita <span class="text-danger">*</span></label><input type="text" name="judul_berita" class="form-control" required value="<?= htmlspecialchars(preg_replace('/\s*\(\d{1,2}:\d{2}:\d{2}\)\s*$/', '', $editData['judul_berita'] ?? '')) ?>"></div>
                    <div class="col-md-4"><label class="form-label">Waktu Unggah <span class="text-danger">*</span></label><input type="date" name="waktu_unggah" class="form-control" required value="<?= $editData['waktu_unggah'] ?? date('Y-m-d') ?>"></div>
                    <div class="col-md-4" id="jenis-media-wrap">
                        <label class="form-label">Jenis Media <span class="text-danger">*</span></label>
                        <select name="jenis_media" id="jenis_media" class="form-select">
                            <option value="">-- Pilih --</option>
                            <?php foreach ($jenisMedOptions as $k => $v): ?>
                            <option value="<?= $k ?>" <?= ($editData['jenis_media'] ?? '') === $k ? 'selected' : '' ?>><?= $v ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Jenis Publikasi <span class="text-danger">*</span>
                            <small class="text-muted">(menentukan laporan)</small>
                        </label>
                        <select name="jenis_publikasi" class="form-select" required>
                            <?php foreach ($jenisPubOptions as $k => $v): ?>
                            <option value="<?= $k ?>" <?= ($editData['jenis_publikasi'] ?? 'online') === $k ? 'selected' : '' ?>><?= $v ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <?php
                    // Parse existing timecode from judul_berita for edit mode
                    $mediaTimecodeRaw = '';
                    $tcH = '00'; $tcM = '00'; $tcS = '00';
                    if (!empty($editData['judul_berita'])
                        && preg_match('/\s*\(((?:\d{1,2}:)?\d{1,2}:\d{2})\)\s*$/', $editData['judul_berita'], $timeMatch)) {
                        $mediaTimecodeRaw = $timeMatch[1];
                        $parts = explode(':', $mediaTimecodeRaw);
                        if (count($parts) === 3) { $tcH = str_pad($parts[0],2,'0',STR_PAD_LEFT); $tcM = str_pad($parts[1],2,'0',STR_PAD_LEFT); $tcS = str_pad($parts[2],2,'0',STR_PAD_LEFT); }
                        elseif (count($parts) === 2) { $tcM = str_pad($parts[0],2,'0',STR_PAD_LEFT); $tcS = str_pad($parts[1],2,'0',STR_PAD_LEFT); }
                    }
                    ?>
                    <div class="col-12 media-timecode-group d-none">
                        <label class="form-label">
                            <i class="bi bi-clock me-1"></i>Waktu Tayang
                            <span class="text-muted" style="font-weight:400">(opsional)</span>
                        </label>
                        <div class="tc-wrap">
                            <!-- JAM -->
                            <div class="tc-unit">
                                <button type="button" class="tc-btn tc-up" data-target="tc_jam">
                                    <i class="bi bi-chevron-up"></i>
                                </button>
                                <input type="text" id="tc_jam" class="tc-input" value="<?= $tcH ?>" maxlength="2" inputmode="numeric" autocomplete="off">
                                <button type="button" class="tc-btn tc-down" data-target="tc_jam">
                                    <i class="bi bi-chevron-down"></i>
                                </button>
                                <span class="tc-label">JAM</span>
                            </div>
                            <span class="tc-sep">:</span>
                            <!-- MENIT -->
                            <div class="tc-unit">
                                <button type="button" class="tc-btn tc-up" data-target="tc_menit">
                                    <i class="bi bi-chevron-up"></i>
                                </button>
                                <input type="text" id="tc_menit" class="tc-input" value="<?= $tcM ?>" maxlength="2" inputmode="numeric" autocomplete="off">
                                <button type="button" class="tc-btn tc-down" data-target="tc_menit">
                                    <i class="bi bi-chevron-down"></i>
                                </button>
                                <span class="tc-label">MENIT</span>
                            </div>
                            <span class="tc-sep">:</span>
                            <!-- DETIK -->
                            <div class="tc-unit">
                                <button type="button" class="tc-btn tc-up" data-target="tc_detik">
                                    <i class="bi bi-chevron-up"></i>
                                </button>
                                <input type="text" id="tc_detik" class="tc-input" value="<?= $tcS ?>" maxlength="2" inputmode="numeric" autocomplete="off">
                                <button type="button" class="tc-btn tc-down" data-target="tc_detik">
                                    <i class="bi bi-chevron-down"></i>
                                </button>
                                <span class="tc-label">DETIK</span>
                            </div>
                            <!-- Badge preview -->
                            <div class="tc-preview-wrap">
                                <span class="tc-preview-badge" id="tc_preview"><?= $mediaTimecodeRaw ?: '00:00:00' ?></span>
                                <span class="tc-preview-hint">tampil di tabel</span>
                            </div>
                        </div>
                        <input type="hidden" name="media_timecode" id="media_timecode_value" value="<?= htmlspecialchars($mediaTimecodeRaw) ?>">
                        <div class="form-text mt-1"><i class="bi bi-info-circle me-1"></i>Isi waktu tayang secara manual. Akan muncul di samping judul berita.</div>
                    </div>
                    <!-- Bukti toggle -->
                    <div class="col-12">
                        <label class="form-label">Bukti Media Eksternal <span class="text-danger">*</span></label>
                        <div class="d-flex gap-4 mb-2">
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="bukti_type" value="link" id="bt_link" <?= ($editData['bukti_type'] ?? 'link') === 'link' ? 'checked' : '' ?>>
                                <label class="form-check-label" for="bt_link">Tautan / Link</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="bukti_type" value="gambar" id="bt_gambar" <?= ($editData['bukti_type'] ?? '') === 'gambar' ? 'checked' : '' ?>>
                                <label class="form-check-label" for="bt_gambar">Gambar / Screenshot</label>
                            </div>
                        </div>
                        <div class="bukti-link-group">
                            <input type="url" name="bukti_link" class="form-control" value="<?= htmlspecialchars($editData['bukti_link'] ?? '') ?>" placeholder="https://...">
                        </div>
                        <div class="bukti-gambar-group d-none">
                            <input type="file" name="bukti_gambar" class="form-control img-input" data-preview="#preview_monitoring" accept="image/*">
                            <?php if (!empty($editData['bukti_gambar'])): ?>
                            <img src="<?= UPLOAD_URL . htmlspecialchars($editData['bukti_gambar']) ?>" id="preview_monitoring" class="img-preview mt-2">
                            <input type="hidden" name="existing_gambar" value="<?= htmlspecialchars($editData['bukti_gambar']) ?>">
                            <?php else: ?>
                            <img id="preview_monitoring" class="img-preview mt-2 d-none" src="">
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="col-12 d-flex gap-2">
                        <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>Simpan</button>
                        <a href="<?= BASE_URL ?>/pages/monitoring_media.php#rekap-media-monitoring" class="btn btn-secondary">Lihat Data</a>
                        <?php if ($editData): ?><a href="?tab=monitoring" class="btn btn-outline-secondary">Tambah Baru</a><?php endif; ?>
                    </div>
                </div>
            </form>

            <?php elseif ($activeTab === 'analisis'): ?>
            <!-- FORM: Analisis Isu -->
            <form method="POST" action="<?= BASE_URL ?>/api/analisis_isu.php?action=<?= $editData ? 'update' : 'create' ?>" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                <?php if ($editData): ?><input type="hidden" name="id" value="<?= $editData['id'] ?>"><?php endif; ?>
                <div class="row g-3">
                    <div class="col-12"><label class="form-label">Topik <span class="text-danger">*</span></label><input type="text" name="topik" class="form-control" required value="<?= htmlspecialchars($editData['topik'] ?? '') ?>"></div>
                    <div class="col-md-4"><label class="form-label">Waktu Unggah <span class="text-danger">*</span></label><input type="date" name="waktu_unggah" class="form-control" required value="<?= $editData['waktu_unggah'] ?? date('Y-m-d') ?>"></div>
                    <div class="col-12">
                        <label class="form-label">Media Eksternal (Bukti)</label>
                        <div class="d-flex gap-4 mb-2">
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="bukti_type" value="link" id="at_link" <?= ($editData['bukti_type'] ?? 'link') === 'link' ? 'checked' : '' ?>>
                                <label class="form-check-label" for="at_link">Tautan</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="bukti_type" value="gambar" id="at_gambar" <?= ($editData['bukti_type'] ?? '') === 'gambar' ? 'checked' : '' ?>>
                                <label class="form-check-label" for="at_gambar">Gambar / Screenshot</label>
                            </div>
                        </div>
                        <div class="bukti-link-group"><input type="url" name="bukti_link" class="form-control" value="<?= htmlspecialchars($editData['bukti_link'] ?? '') ?>"></div>
                        <div class="bukti-gambar-group d-none">
                            <input type="file" name="bukti_gambar" class="form-control img-input" data-preview="#preview_analisis" accept="image/*">
                            <?php if (!empty($editData['bukti_gambar'])): ?>
                            <img src="<?= UPLOAD_URL . htmlspecialchars($editData['bukti_gambar']) ?>" id="preview_analisis" class="img-preview mt-2">
                            <input type="hidden" name="existing_gambar" value="<?= htmlspecialchars($editData['bukti_gambar']) ?>">
                            <?php else: ?>
                            <img id="preview_analisis" class="img-preview mt-2 d-none" src="">
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="col-12"><label class="form-label">Keterangan</label><textarea name="keterangan" class="form-control" rows="3"><?= htmlspecialchars($editData['keterangan'] ?? '') ?></textarea></div>
                    <div class="col-12 d-flex gap-2">
                        <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>Simpan</button>
                        <a href="<?= BASE_URL ?>/pages/monitoring_media.php#analisis-isu-eksternal" class="btn btn-secondary">Lihat Data</a>
                        <?php if ($editData): ?><a href="?tab=analisis" class="btn btn-outline-secondary">Tambah Baru</a><?php endif; ?>
                    </div>
                </div>
            </form>

            <?php elseif ($activeTab === 'rilis'): ?>
            <!-- FORM: Jumlah Rilis -->
            <form method="POST" action="<?= BASE_URL ?>/api/jumlah_rilis.php?action=<?= $editData ? 'update' : 'create' ?>">
                <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                <?php if ($editData): ?><input type="hidden" name="id" value="<?= $editData['id'] ?>"><?php endif; ?>
                <div class="row g-3">
                    <div class="col-md-4"><label class="form-label">Nomor Rilis <span class="text-danger">*</span></label><input type="text" name="nomor_rilis" class="form-control" required value="<?= htmlspecialchars($editData['nomor_rilis'] ?? '') ?>" placeholder="Contoh: 001/PR/2026"></div>
                    <div class="col-md-4"><label class="form-label">Tanggal Rilis <span class="text-danger">*</span></label><input type="date" name="tanggal_rilis" class="form-control" required value="<?= $editData['tanggal_rilis'] ?? date('Y-m-d') ?>"></div>
                    <div class="col-12"><label class="form-label">Judul <span class="text-danger">*</span></label><input type="text" name="judul" class="form-control" required value="<?= htmlspecialchars($editData['judul'] ?? '') ?>"></div>
                    <div class="col-12 d-flex gap-2">
                        <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>Simpan</button>
                        <a href="<?= BASE_URL ?>/pages/laporan_bkhit.php#jumlah-rilis" class="btn btn-secondary">Lihat Laporan</a>
                        <?php if ($editData): ?><a href="?tab=rilis" class="btn btn-outline-secondary">Tambah Baru</a><?php endif; ?>
                    </div>
                </div>
            </form>

            <?php elseif ($activeTab === 'luar_ruangan'): ?>
            <!-- FORM: Luar Ruangan -->
            <form method="POST" action="<?= BASE_URL ?>/api/luar_ruangan.php?action=<?= $editData ? 'update' : 'create' ?>">
                <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                <?php if ($editData): ?><input type="hidden" name="id" value="<?= $editData['id'] ?>"><?php endif; ?>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Jenis <span class="text-danger">*</span></label>
                        <select name="jenis" class="form-select" required>
                            <option value="">-- Pilih Jenis --</option>
                            <?php foreach ($jenisLuarOptions as $k => $v): ?>
                            <option value="<?= $k ?>" <?= ($editData['jenis'] ?? '') === $k ? 'selected' : '' ?>><?= $v ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Bulan <span class="text-danger">*</span></label>
                        <select name="bulan" class="form-select" required>
                            <?php foreach (MONTHS_ID as $k => $v): ?>
                            <option value="<?= $k ?>" <?= ($editData['bulan'] ?? date('n')) == $k ? 'selected' : '' ?>><?= $v ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Tahun <span class="text-danger">*</span></label>
                        <select name="tahun" class="form-select" required>
                            <?php foreach (range(date('Y'), 2020) as $y): ?>
                            <option value="<?= $y ?>" <?= ($editData['tahun'] ?? date('Y')) == $y ? 'selected' : '' ?>><?= $y ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-12"><label class="form-label">Tema <span class="text-danger">*</span></label><input type="text" name="tema" class="form-control" required value="<?= htmlspecialchars($editData['tema'] ?? '') ?>" placeholder="Deskripsi tema atau konten"></div>
                    <div class="col-md-3"><label class="form-label">Jumlah <span class="text-danger">*</span></label><input type="number" name="jumlah" class="form-control" required min="1" value="<?= $editData['jumlah'] ?? 1 ?>"></div>
                    <div class="col-12 d-flex gap-2">
                        <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>Simpan</button>
                        <a href="<?= BASE_URL ?>/pages/laporan_bkhit.php#publikasi-luar-ruangan" class="btn btn-secondary">Lihat Laporan</a>
                        <?php if ($editData): ?><a href="?tab=luar_ruangan" class="btn btn-outline-secondary">Tambah Baru</a><?php endif; ?>
                    </div>
                </div>
            </form>
            <?php endif; ?>

            </div><!-- /card-body -->
        </div><!-- /card -->

        <?php if (isAdmin() && isset($recentConfig[$activeTab])): ?>
        <div class="card mt-4 card-accent-indigo">
            <div class="card-header d-flex justify-content-between align-items-center">
                <div class="d-flex align-items-center gap-2">
                    <i class="bi bi-clock-history icon-indigo"></i>
                    <span>Data Terbaru &mdash; <?= htmlspecialchars($tabLabels[$activeTab]) ?></span>
                </div>
                <span class="badge bg-secondary">Klik baris untuk lihat di laporan</span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th style="width:40px">No</th>
                                <th>Judul / Item</th>
                                <th>Tanggal Input</th>
                                <th>Penginput</th>
                                <th style="width:70px" class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if (empty($recentAdminRows)): ?>
                            <tr><td colspan="5" class="text-center text-muted py-3">Belum ada data pada kategori ini.</td></tr>
                        <?php else: ?>
                            <?php foreach ($recentAdminRows as $ri => $rr):
                                $rcItem = $recentConfig[$activeTab];
                                if ($activeTab === 'luar_ruangan') {
                                    $rowM = (int)($rr['item_month'] ?? date('n'));
                                    $rowY = (int)($rr['item_year'] ?? date('Y'));
                                } else {
                                    $ts = $rr['item_date'] ? strtotime($rr['item_date']) : time();
                                    $rowM = (int)date('n', $ts);
                                    $rowY = (int)date('Y', $ts);
                                }
                                $gotoUrl = BASE_URL . '/pages/' . $rcItem['page']
                                    . '?month=' . $rowM . '&year=' . $rowY
                                    . '&edited_type=' . urlencode($rcItem['type'])
                                    . '&edited_id=' . (int)$rr['id']
                                    . '&highlight_mode=recent'
                                    . $rcItem['anchor'];
                            ?>
                            <tr style="cursor:pointer;" onclick="window.location.href='<?= htmlspecialchars($gotoUrl, ENT_QUOTES) ?>'">
                                <td><?= $ri + 1 ?></td>
                                <td class="fw-semibold text-primary"><?= htmlspecialchars($rr['item_title']) ?></td>
                                <td><?= $rr['input_date'] ? formatDate($rr['input_date']) : '-' ?></td>
                                <td><?= htmlspecialchars($rr['creator_nama'] ?? '-') ?></td>
                                <td class="text-center" onclick="event.stopPropagation();">
                                    <a href="<?= BASE_URL ?>/pages/<?= $rcItem['edit'] ?>?id=<?= $rr['id'] ?>&month=<?= $rowM ?>&year=<?= $rowY ?>" class="btn btn-sm btn-warning btn-action" title="Edit"><i class="bi bi-pencil"></i></a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div><!-- /col -->
</div><!-- /row -->

<script>
(function () {
    /* ── Timecode spinner logic ── */
    var maxVals = { tc_jam: 23, tc_menit: 59, tc_detik: 59 };

    function pad(n) { return String(n).padStart(2, '0'); }

    function updatePreview() {
        var h = document.getElementById('tc_jam');
        var m = document.getElementById('tc_menit');
        var s = document.getElementById('tc_detik');
        if (!h || !m || !s) return;
        var hv = pad(parseInt(h.value) || 0);
        var mv = pad(parseInt(m.value) || 0);
        var sv = pad(parseInt(s.value) || 0);
        var full = hv + ':' + mv + ':' + sv;
        document.getElementById('tc_preview').textContent = full;
        document.getElementById('media_timecode_value').value = full;
    }

    function clampInput(input, max) {
        var v = parseInt(input.value);
        if (isNaN(v) || v < 0) v = 0;
        if (v > max) v = max;
        input.value = pad(v);
        updatePreview();
    }

    // Up/Down buttons
    document.addEventListener('click', function (e) {
        var btn = e.target.closest('.tc-up, .tc-down');
        if (!btn) return;
        var targetId = btn.dataset.target;
        var input = document.getElementById(targetId);
        if (!input) return;
        var max = maxVals[targetId] ?? 59;
        var v = parseInt(input.value) || 0;
        if (btn.classList.contains('tc-up')) {
            v = v >= max ? 0 : v + 1;
        } else {
            v = v <= 0 ? max : v - 1;
        }
        input.value = pad(v);
        updatePreview();
    });

    // Allow holding button
    var holdInterval = null;
    document.addEventListener('mousedown', function (e) {
        var btn = e.target.closest('.tc-up, .tc-down');
        if (!btn) return;
        holdInterval = setTimeout(function () {
            holdInterval = setInterval(function () { btn.click(); }, 100);
        }, 500);
    });
    document.addEventListener('mouseup', function () { clearTimeout(holdInterval); clearInterval(holdInterval); holdInterval = null; });
    document.addEventListener('mouseleave', function () { clearTimeout(holdInterval); clearInterval(holdInterval); holdInterval = null; });

    // Manual typing in input
    document.addEventListener('input', function (e) {
        if (!e.target.classList.contains('tc-input')) return;
        var id = e.target.id;
        var max = maxVals[id] ?? 59;
        // only digits
        e.target.value = e.target.value.replace(/\D/g, '').slice(0, 2);
        updatePreview();
    });
    document.addEventListener('blur', function (e) {
        if (!e.target.classList.contains('tc-input')) return;
        var id = e.target.id;
        clampInput(e.target, maxVals[id] ?? 59);
    }, true);

    /* ── Show/hide timecode group based on jenis_publikasi ── */
    var selPub = document.querySelector('select[name="jenis_publikasi"]');
    var tcGroup = document.querySelector('.media-timecode-group');
    var jenisMedWrap = document.getElementById('jenis-media-wrap');
    var jenisMedSel  = document.getElementById('jenis_media');

    function toggleTimecode() {
        if (!selPub || !tcGroup) return;
        var val = selPub.value;
        var isTvYt = (val === 'televisi' || val === 'youtube');

        // Timecode: tampil hanya untuk TV/YouTube
        if (isTvYt) {
            tcGroup.classList.remove('d-none');
        } else {
            tcGroup.classList.add('d-none');
            var hv = document.getElementById('media_timecode_value');
            if (hv) hv.value = '';
        }

        // Jenis Media: sembunyikan untuk TV/YouTube
        if (jenisMedWrap) {
            if (isTvYt) {
                jenisMedWrap.style.display = 'none';
                if (jenisMedSel) { jenisMedSel.removeAttribute('required'); jenisMedSel.value = 'nasional'; }
            } else {
                jenisMedWrap.style.display = '';
                if (jenisMedSel) jenisMedSel.setAttribute('required', 'required');
            }
        }

        updatePreview();
    }

    if (selPub) {
        selPub.addEventListener('change', toggleTimecode);
        toggleTimecode(); // run on page load
    }

    /* ── Before submit: compose timecode into hidden field ── */
    var monForm = document.querySelector('form[action*="media_monitoring"]');
    if (monForm) {
        monForm.addEventListener('submit', function () {
            var tcInput = document.getElementById('media_timecode_value');
            if (!tcInput || !tcGroup || tcGroup.classList.contains('d-none')) {
                if (tcInput) tcInput.value = '';
                return;
            }
            updatePreview(); // ensure value is fresh
        });
    }
})();
</script>
<?php include __DIR__ . '/../includes/footer.php'; ?>
