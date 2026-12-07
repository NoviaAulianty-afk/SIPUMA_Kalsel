<?php
// pages/detail_laporan.php — Halaman Form Detail Data Laporan (sebelum Edit)
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/jenis_kegiatan.php';
requireLogin();

$pdo = getDB();
$type = (string)($_GET['type'] ?? '');
$id   = (int)($_GET['id'] ?? 0);

$retMonth = (int)($_GET['month'] ?? 0);
$retYear  = (int)($_GET['year'] ?? 0);
$retFilter = ($retMonth && $retYear) ? "?month=$retMonth&year=$retYear" : '';

$defaultBackMap = [
    'berita'         => BASE_URL . '/pages/laporan_berita.php' . $retFilter . '#rekap-pemberitaan',
    'ucapan'         => BASE_URL . '/pages/laporan_berita.php' . $retFilter . '#ucapan-hari-besar',
    'kehumasan'      => BASE_URL . '/pages/laporan_berita.php' . $retFilter . '#produk-kehumasan',
    'internal'       => BASE_URL . '/pages/laporan_berita.php' . $retFilter . '#komunikasi-internal',
    'insight_medsos' => BASE_URL . '/pages/laporan_berita.php' . $retFilter . '#insight-medsos',
    'rilis'          => BASE_URL . '/pages/laporan_bkhit.php' . $retFilter . '#jumlah-rilis',
    'luar_ruangan'   => BASE_URL . '/pages/laporan_bkhit.php' . $retFilter . '#luar-ruangan',
    'agenda'         => BASE_URL . '/pages/laporan_kegiatan.php',
    'monitoring'     => BASE_URL . '/pages/monitoring_media.php' . $retFilter . '#media-monitoring',
    'analisis'       => BASE_URL . '/pages/monitoring_media.php' . $retFilter . '#analisis-isu',
];

if (!isset($defaultBackMap[$type]) || $id <= 0) {
    header('Location: ' . BASE_URL . '/pages/dashboard.php');
    exit;
}

$fallbackUrl = $defaultBackMap[$type];
$backUrl = getReturnUrl($fallbackUrl);

$pageTitle = 'Detail Data Laporan';
$subtitle  = 'Rincian data sebelum melakukan perubahan';
$cardIcon  = 'bi-eye';
$cardTitle = 'Detail Data';
$editUrl   = '';
$fields    = [];
$createdBy = null;

switch ($type) {
    case 'berita':
        $st = $pdo->prepare(
            "SELECT rp.*, w.nama AS wilker_nama, c.nama AS category_nama
             FROM rekap_pemberitaan rp
             LEFT JOIN wilker w ON w.id = rp.wilker_id
             LEFT JOIN categories c ON c.id = rp.category_id
             WHERE rp.id = ? LIMIT 1"
        );
        $st->execute([$id]);
        $row = $st->fetch();
        if (!$row) { header('Location: ' . $fallbackUrl); exit; }
        $createdBy = $row['created_by'] ?? null;
        $pageTitle = 'Detail Rekap Pemberitaan';
        $cardIcon  = 'bi-newspaper';
        $cardTitle = 'Form Detail Berita';
        $editUrl   = BASE_URL . '/pages/edit_berita.php?id=' . $id . ($retMonth && $retYear ? "&month=$retMonth&year=$retYear" : '');
        $fields = [
            ['label' => 'Judul Berita', 'value' => $row['judul_berita'], 'col' => 'col-12'],
            ['label' => 'Waktu Unggah', 'value' => formatDate($row['waktu_unggah']), 'col' => 'col-md-4'],
            ['label' => 'Wilayah Kerja', 'value' => $row['wilker_nama'] ?? '-', 'col' => 'col-md-4'],
            ['label' => 'Kategori', 'value' => $row['category_nama'] ?? '-', 'col' => 'col-md-4'],
            ['label' => 'Link Instagram', 'value' => $row['link_ig'] ?? '', 'type' => 'link', 'col' => 'col-md-4'],
            ['label' => 'Link Facebook', 'value' => $row['link_fb'] ?? '', 'type' => 'link', 'col' => 'col-md-4'],
            ['label' => 'Link Website', 'value' => $row['link_website'] ?? '', 'type' => 'link', 'col' => 'col-md-4'],
            ['label' => 'Bukti Gambar', 'value' => !empty($row['bukti_gambar']) ? UPLOAD_URL . $row['bukti_gambar'] : '', 'type' => 'image', 'col' => 'col-12'],
        ];
        break;

    case 'ucapan':
        $st = $pdo->prepare("SELECT * FROM ucapan WHERE id = ? LIMIT 1");
        $st->execute([$id]);
        $row = $st->fetch();
        if (!$row) { header('Location: ' . $fallbackUrl); exit; }
        $createdBy = $row['created_by'] ?? null;
        $pageTitle = 'Detail Ucapan Selamat & Hari Besar';
        $cardIcon  = 'bi-card-image';
        $cardTitle = 'Form Detail Ucapan';
        $editUrl   = BASE_URL . '/pages/edit_ucapan.php?id=' . $id . ($retMonth && $retYear ? "&month=$retMonth&year=$retYear" : '');
        $fields = [
            ['label' => 'Judul Konten', 'value' => $row['judul_konten'], 'col' => 'col-md-8'],
            ['label' => 'Waktu Unggah', 'value' => formatDate($row['waktu_unggah']), 'col' => 'col-md-4'],
            ['label' => 'Link Instagram', 'value' => $row['link_ig'] ?? '', 'type' => 'link', 'col' => 'col-md-4'],
            ['label' => 'Link Facebook', 'value' => $row['link_fb'] ?? '', 'type' => 'link', 'col' => 'col-md-4'],
            ['label' => 'Link TikTok', 'value' => $row['link_tiktok'] ?? '', 'type' => 'link', 'col' => 'col-md-4'],
            ['label' => 'Bukti Gambar', 'value' => !empty($row['bukti_gambar']) ? UPLOAD_URL . $row['bukti_gambar'] : '', 'type' => 'image', 'col' => 'col-12'],
        ];
        break;

    case 'kehumasan':
        ensureProdukKehumasanYouTubeColumn($pdo);
        $st = $pdo->prepare("SELECT * FROM produk_kehumasan WHERE id = ? LIMIT 1");
        $st->execute([$id]);
        $row = $st->fetch();
        if (!$row) { header('Location: ' . $fallbackUrl); exit; }
        $createdBy = $row['created_by'] ?? null;
        $pageTitle = 'Detail Produk Kehumasan';
        $cardIcon  = 'bi-camera';
        $cardTitle = 'Form Detail Produk Kehumasan';
        $editUrl   = BASE_URL . '/pages/edit_kehumasan.php?id=' . $id . ($retMonth && $retYear ? "&month=$retMonth&year=$retYear" : '');
        $fields = [
            ['label' => 'Judul Kegiatan', 'value' => $row['judul_kegiatan'], 'col' => 'col-md-8'],
            ['label' => 'Waktu', 'value' => formatDate($row['waktu']), 'col' => 'col-md-4'],
            ['label' => 'Link Instagram', 'value' => $row['link_ig'] ?? '', 'type' => 'link', 'col' => 'col-md-6'],
            ['label' => 'Link Facebook', 'value' => $row['link_fb'] ?? '', 'type' => 'link', 'col' => 'col-md-6'],
            ['label' => 'Link TikTok', 'value' => $row['link_tiktok'] ?? '', 'type' => 'link', 'col' => 'col-md-6'],
            ['label' => 'Link YouTube', 'value' => $row['link_youtube'] ?? '', 'type' => 'link', 'col' => 'col-md-6'],
            ['label' => 'Foto Hasil Kegiatan', 'value' => !empty($row['hasil_kegiatan_foto']) ? UPLOAD_URL . $row['hasil_kegiatan_foto'] : '', 'type' => 'image', 'col' => 'col-12'],
        ];
        break;

    case 'internal':
        ensureKomunikasiInternalTanggalColumn($pdo);
        $st = $pdo->prepare("SELECT * FROM komunikasi_internal WHERE id = ? LIMIT 1");
        $st->execute([$id]);
        $row = $st->fetch();
        if (!$row) { header('Location: ' . $fallbackUrl); exit; }
        $createdBy = $row['created_by'] ?? null;
        $pageTitle = 'Detail Komunikasi Internal';
        $cardIcon  = 'bi-chat-dots';
        $cardTitle = 'Form Detail Komunikasi Internal';
        $editUrl   = BASE_URL . '/pages/edit_internal.php?id=' . $id . ($retMonth && $retYear ? "&month=$retMonth&year=$retYear" : '');
        $fields = [
            ['label' => 'Judul Kegiatan', 'value' => $row['judul_kegiatan'], 'col' => 'col-12'],
            ['label' => 'Tanggal Kegiatan', 'value' => !empty($row['tanggal_kegiatan']) ? formatDate($row['tanggal_kegiatan']) : '-', 'col' => 'col-md-6'],
            ['label' => 'Jumlah', 'value' => (int)$row['jumlah'] === 0 ? '-' : (string)(int)$row['jumlah'], 'col' => 'col-md-6'],
            ['label' => 'Link Hasil Kegiatan', 'value' => $row['link_hasil_kegiatan'] ?? '', 'type' => 'link', 'col' => 'col-12'],
        ];
        break;

    case 'insight_medsos':
        ensureInsightAkunMediaSosialTable($pdo);
        $st = $pdo->prepare("SELECT * FROM insight_akun_media_sosial WHERE id = ? LIMIT 1");
        $st->execute([$id]);
        $row = $st->fetch();
        if (!$row) { header('Location: ' . $fallbackUrl); exit; }
        $createdBy = $row['created_by'] ?? null;
        $pageTitle = 'Detail Insight Akun Media Sosial';
        $cardIcon  = 'bi-graph-up';
        $cardTitle = 'Form Detail Insight Media Sosial';
        $editUrl   = BASE_URL . '/pages/edit_insight_medsos.php?id=' . $id . ($retMonth && $retYear ? "&month=$retMonth&year=$retYear" : '');
        $fields = [
            ['label' => 'Platform', 'value' => $row['platform'], 'col' => 'col-md-4'],
            ['label' => 'Tanggal Kegiatan', 'value' => !empty($row['tanggal_kegiatan']) ? formatDate($row['tanggal_kegiatan']) : '-', 'col' => 'col-md-4'],
            ['label' => 'Jumlah', 'value' => (int)$row['jumlah'] === 0 ? '-' : (string)(int)$row['jumlah'], 'col' => 'col-md-4'],
            ['label' => 'Link Hasil Kegiatan', 'value' => $row['link_hasil_kegiatan'] ?? '', 'type' => 'link', 'col' => 'col-12'],
        ];
        break;

    case 'rilis':
        $st = $pdo->prepare("SELECT * FROM jumlah_rilis WHERE id = ? LIMIT 1");
        $st->execute([$id]);
        $row = $st->fetch();
        if (!$row) { header('Location: ' . $fallbackUrl); exit; }
        $createdBy = $row['created_by'] ?? null;
        $pageTitle = 'Detail Berita Rilis';
        $cardIcon  = 'bi-file-earmark-text';
        $cardTitle = 'Form Detail Rilis';
        $editUrl   = BASE_URL . '/pages/edit_rilis.php?id=' . $id . ($retMonth && $retYear ? "&month=$retMonth&year=$retYear" : '');
        $fields = [
            ['label' => 'Nomor Rilis', 'value' => $row['nomor_rilis'], 'col' => 'col-md-6'],
            ['label' => 'Tanggal Rilis', 'value' => formatDate($row['tanggal_rilis']), 'col' => 'col-md-6'],
            ['label' => 'Judul Rilis', 'value' => $row['judul'], 'col' => 'col-12'],
        ];
        break;

    case 'luar_ruangan':
        $st = $pdo->prepare("SELECT * FROM luar_ruangan WHERE id = ? LIMIT 1");
        $st->execute([$id]);
        $row = $st->fetch();
        if (!$row) { header('Location: ' . $fallbackUrl); exit; }
        $createdBy = $row['created_by'] ?? null;
        $pageTitle = 'Detail Publikasi Luar Ruangan';
        $cardIcon  = 'bi-signpost';
        $cardTitle = 'Form Detail Luar Ruangan';
        $editUrl   = BASE_URL . '/pages/edit_luar_ruangan.php?id=' . $id . ($retMonth && $retYear ? "&month=$retMonth&year=$retYear" : '');
        $fields = [
            ['label' => 'Jenis Media', 'value' => ucwords(str_replace('_', ' ', $row['jenis'])), 'col' => 'col-md-4'],
            ['label' => 'Jumlah', 'value' => (string)(int)$row['jumlah'], 'col' => 'col-md-4'],
            ['label' => 'Bulan / Tahun', 'value' => (MONTHS_ID[(int)$row['bulan']] ?? $row['bulan']) . ' ' . $row['tahun'], 'col' => 'col-md-4'],
            ['label' => 'Tema', 'value' => $row['tema'], 'col' => 'col-12'],
        ];
        break;

    case 'agenda':
        ensureAgendaKegiatanTable($pdo);
        ensureAgendaKegiatanCategoryColumn($pdo);
        $st = $pdo->prepare(
            "SELECT ak.*, jk.nama AS kategori_kegiatan_nama, COALESCE(u.nama, 'Pengguna dihapus') AS creator_nama
             FROM agenda_kegiatan ak
             LEFT JOIN jenis_kegiatan jk ON jk.id = ak.kategori_kegiatan_id
             LEFT JOIN users u ON u.id = ak.created_by
             WHERE ak.id = ? LIMIT 1"
        );
        $st->execute([$id]);
        $row = $st->fetch();
        if (!$row) { header('Location: ' . $fallbackUrl); exit; }
        $createdBy = $row['created_by'] ?? null;
        $pageTitle = 'Detail Laporan Kegiatan';
        $cardIcon  = 'bi-journal-check';
        $cardTitle = 'Form Detail Kegiatan';
        $passParams = array_filter([
            'id'                   => $id,
            'month'                => $_GET['month'] ?? null,
            'month_end'            => $_GET['month_end'] ?? null,
            'year'                 => $_GET['year'] ?? null,
            'periode_mode'         => $_GET['periode_mode'] ?? null,
            'periode_a'            => $_GET['periode_a'] ?? null,
            'periode_b'            => $_GET['periode_b'] ?? null,
            'periode_year'         => $_GET['periode_year'] ?? null,
            'kategori_kegiatan_id' => $_GET['kategori_kegiatan_id'] ?? null,
        ], fn($v) => $v !== null && $v !== '');
        $editUrl = BASE_URL . '/pages/edit_agenda_kegiatan.php?' . http_build_query($passParams);
        $tglLabel = formatDate($row['tanggal_kegiatan'])
            . (!empty($row['tanggal_selesai']) && $row['tanggal_selesai'] !== $row['tanggal_kegiatan'] ? ' s/d ' . formatDate($row['tanggal_selesai']) : '')
            . (!empty($row['waktu']) ? ' (' . $row['waktu'] . ')' : '');
        $fields = [
            ['label' => 'Nama Kegiatan', 'value' => $row['nama_kegiatan'], 'col' => 'col-md-8'],
            ['label' => 'Tanggal & Waktu', 'value' => $tglLabel, 'col' => 'col-md-4'],
            ['label' => 'Lokasi', 'value' => $row['lokasi'], 'col' => 'col-md-4'],
            ['label' => 'Kategori Kegiatan', 'value' => $row['kategori_kegiatan_nama'] ?? 'Belum diklasifikasikan', 'col' => 'col-md-4'],
            ['label' => 'Jenis Kegiatan', 'value' => $row['jenis_kegiatan'] ?? '-', 'col' => 'col-md-4'],
            ['label' => 'Peserta', 'value' => $row['peserta'] ?? '-', 'col' => 'col-md-6'],
            ['label' => 'Penginput', 'value' => $row['creator_nama'], 'col' => 'col-md-3'],
            ['label' => 'Status Verifikasi', 'value' => ucfirst($row['status_verifikasi'] ?? 'menunggu'), 'col' => 'col-md-3'],
            ['label' => 'Keterangan', 'value' => $row['keterangan'] ?? '', 'type' => 'textarea', 'col' => 'col-12'],
            ['label' => 'Dokumentasi', 'value' => !empty($row['dokumentasi']) ? UPLOAD_URL . $row['dokumentasi'] : '', 'type' => 'image', 'col' => 'col-12'],
        ];
        break;

    case 'monitoring':
        $st = $pdo->prepare("SELECT * FROM media_monitoring WHERE id = ? LIMIT 1");
        $st->execute([$id]);
        $row = $st->fetch();
        if (!$row) { header('Location: ' . $fallbackUrl); exit; }
        $createdBy = $row['created_by'] ?? null;
        $pageTitle = 'Detail Media Monitoring';
        $cardIcon  = 'bi-broadcast-pin';
        $cardTitle = 'Form Detail Media Monitoring';
        $editUrl   = BASE_URL . '/pages/edit_monitoring.php?id=' . $id . ($retMonth && $retYear ? "&month=$retMonth&year=$retYear" : '');
        $fields = [
            ['label' => 'Judul Berita', 'value' => $row['judul_berita'], 'col' => 'col-12'],
            ['label' => 'Waktu Unggah', 'value' => formatDate($row['waktu_unggah']), 'col' => 'col-md-4'],
            ['label' => 'Jenis Media', 'value' => ucfirst($row['jenis_media']), 'col' => 'col-md-4'],
            ['label' => 'Jenis Publikasi', 'value' => ucfirst($row['jenis_publikasi'] ?? 'online'), 'col' => 'col-md-4'],
            ['label' => 'Bukti Link', 'value' => $row['bukti_link'] ?? '', 'type' => 'link', 'col' => 'col-12'],
            ['label' => 'Bukti Gambar', 'value' => !empty($row['bukti_gambar']) ? UPLOAD_URL . $row['bukti_gambar'] : '', 'type' => 'image', 'col' => 'col-12'],
        ];
        break;

    case 'analisis':
        $st = $pdo->prepare("SELECT * FROM analisis_isu WHERE id = ? LIMIT 1");
        $st->execute([$id]);
        $row = $st->fetch();
        if (!$row) { header('Location: ' . $fallbackUrl); exit; }
        $createdBy = $row['created_by'] ?? null;
        $pageTitle = 'Detail Analisis Isu Eksternal';
        $cardIcon  = 'bi-search';
        $cardTitle = 'Form Detail Analisis Isu';
        $editUrl   = BASE_URL . '/pages/edit_analisis.php?id=' . $id . ($retMonth && $retYear ? "&month=$retMonth&year=$retYear" : '');
        $fields = [
            ['label' => 'Topik', 'value' => $row['topik'], 'col' => 'col-md-8'],
            ['label' => 'Waktu Unggah', 'value' => formatDate($row['waktu_unggah']), 'col' => 'col-md-4'],
            ['label' => 'Bukti Link', 'value' => ($row['bukti_type'] === 'link' ? ($row['bukti_link'] ?? '') : ''), 'type' => 'link', 'col' => 'col-12'],
            ['label' => 'Bukti Gambar', 'value' => ($row['bukti_type'] === 'gambar' && !empty($row['bukti_gambar'])) ? UPLOAD_URL . $row['bukti_gambar'] : '', 'type' => 'image', 'col' => 'col-12'],
            ['label' => 'Keterangan', 'value' => $row['keterangan'] ?? '', 'type' => 'textarea', 'col' => 'col-12'],
        ];
        break;
}

requireAdminCanModifyCreator($pdo, $createdBy, $fallbackUrl);

include __DIR__ . '/../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="page-title mb-0"><?= htmlspecialchars($pageTitle) ?></h4>
        <div class="page-subtitle"><?= htmlspecialchars($subtitle) ?></div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <i class="bi <?= htmlspecialchars($cardIcon) ?> me-2 text-info"></i>
        <strong><?= htmlspecialchars($cardTitle) ?></strong>
    </div>
    <div class="card-body">
        <div class="row g-3">
            <?php foreach ($fields as $f):
                $col   = $f['col'] ?? 'col-md-6';
                $ftype = $f['type'] ?? 'text';
                $val   = trim((string)($f['value'] ?? ''));
            ?>
            <div class="<?= htmlspecialchars($col) ?>">
                <label class="form-label fw-semibold"><?= htmlspecialchars($f['label']) ?></label>
                <?php if ($ftype === 'link'): ?>
                    <div class="form-control bg-light text-break" style="min-height:38px;">
                        <?php if ($val !== ''): ?>
                        <a href="<?= htmlspecialchars($val) ?>" target="_blank" rel="noopener noreferrer"><?= htmlspecialchars($val) ?></a>
                        <?php else: ?>
                        <span class="text-muted">-</span>
                        <?php endif; ?>
                    </div>
                <?php elseif ($ftype === 'image'): ?>
                    <div class="p-2 border rounded bg-light">
                        <?php if ($val !== ''): ?>
                        <a href="<?= htmlspecialchars($val) ?>" target="_blank" rel="noopener noreferrer">
                            <img src="<?= htmlspecialchars($val) ?>" alt="<?= htmlspecialchars($f['label']) ?>" class="rounded border" style="max-height:180px;max-width:100%;">
                        </a>
                        <?php else: ?>
                        <span class="text-muted">-</span>
                        <?php endif; ?>
                    </div>
                <?php elseif ($ftype === 'textarea'): ?>
                    <textarea class="form-control bg-light" rows="3" readonly><?= htmlspecialchars($val !== '' ? $val : '-') ?></textarea>
                <?php else: ?>
                    <input type="text" class="form-control bg-light" readonly value="<?= htmlspecialchars($val !== '' ? $val : '-') ?>">
                <?php endif; ?>
            </div>
            <?php endforeach; ?>

            <div class="col-12 d-flex justify-content-between align-items-center pt-2 border-top mt-4">
                <a href="<?= htmlspecialchars($backUrl) ?>" class="btn btn-secondary">
                    <i class="bi bi-arrow-left me-1"></i>Kembali
                </a>
                <a href="<?= htmlspecialchars($editUrl) ?>" class="btn btn-warning fw-semibold">
                    <i class="bi bi-pencil me-1"></i>Edit
                </a>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
