<?php
// export/print_laporan_bkhit.php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/image_helpers.php';
requireLogin();

/* â”€â”€ Parameter date range (untuk query DB) â”€â”€ */
$dateFrom     = $_GET['date_from']     ?? date('Y-m-01');
$dateTo       = $_GET['date_to']       ?? date('Y-m-t');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom)) $dateFrom = date('Y-m-01');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo))   $dateTo   = date('Y-m-t');
if ($dateTo < $dateFrom) $dateTo = $dateFrom;

$BULAN = ['','Januari','Februari','Maret','April','Mei','Juni',
          'Juli','Agustus','September','Oktober','November','Desember'];
function tglIndo(string $date, array $bln): string {
    return (int)date('j',strtotime($date)).' '.$bln[(int)date('n',strtotime($date))].' '.date('Y',strtotime($date));
}

$defaultFrom = tglIndo($dateFrom, $BULAN);
$defaultTo   = tglIndo($dateTo,   $BULAN);
$todayIso    = (new DateTimeImmutable('now', new DateTimeZone('Asia/Makassar')))->format('Y-m-d');
$defaultTgl  = tglIndo($todayIso, $BULAN);
$defaultWebsite = 'https://karantinaindonesia.go.id/kalimantan-selatan';

$fromMonth = (int)date('n', strtotime($dateFrom));
$fromYear  = (int)date('Y', strtotime($dateFrom));
$toMonth   = (int)date('n', strtotime($dateTo));
$toYear    = (int)date('Y', strtotime($dateTo));
$reportFilePeriod = $fromYear === $toYear
    ? ($fromMonth === $toMonth
        ? $BULAN[$fromMonth] . ' ' . $fromYear
        : $BULAN[$fromMonth] . ' - ' . $BULAN[$toMonth] . ' ' . $toYear)
    : $BULAN[$fromMonth] . ' ' . $fromYear . ' - ' . $BULAN[$toMonth] . ' ' . $toYear;
$nomorPeriod = (new DateTimeImmutable($dateTo))->modify('first day of next month');
$nomorMonth  = (int)$nomorPeriod->format('n');
$nomorYear   = (int)$nomorPeriod->format('Y');
$reportMonthLabel = $BULAN[$toMonth];
$defaultNomor = '3459/PR.04.03/JJ.19/' . sprintf('%02d/%d', $nomorMonth, $nomorYear);

$pdo = getDB();
ensurePublicationImageColumns($pdo);
function getBestLink(array $row): string {
    foreach (['link_ig', 'link_fb', 'link_website', 'link_tiktok', 'link_youtube'] as $field) {
        $link = trim((string)($row[$field] ?? ''));
        if ($link !== '') return $link;
    }
    return '';
}

$stA = $pdo->prepare("SELECT * FROM jumlah_rilis WHERE DATE(tanggal_rilis) BETWEEN ? AND ? ORDER BY tanggal_rilis ASC, id ASC");
$stA->execute([$dateFrom,$dateTo]); $dataA=$stA->fetchAll();

$stB = $pdo->prepare("SELECT * FROM rekap_pemberitaan WHERE DATE(waktu_unggah) BETWEEN ? AND ? ORDER BY waktu_unggah ASC, id ASC");
$stB->execute([$dateFrom,$dateTo]); $dataB=$stB->fetchAll();
foreach ($dataB as &$row) $row['jenis_publikasi_bkhit'] = 'Berita';
unset($row);

$stBUcapan = $pdo->prepare("SELECT judul_konten AS judul_berita, waktu_unggah, link_ig, link_fb, link_tiktok, bukti_gambar FROM ucapan WHERE DATE(waktu_unggah) BETWEEN ? AND ? ORDER BY waktu_unggah ASC, id ASC");
$stBUcapan->execute([$dateFrom,$dateTo]); $dataBUcapan=$stBUcapan->fetchAll();
foreach ($dataBUcapan as &$row) $row['jenis_publikasi_bkhit'] = 'Ucapan Selamat dan Hari Besar';
unset($row);

ensureProdukKehumasanYouTubeColumn($pdo);
$stBKehumasan = $pdo->prepare("SELECT judul_kegiatan AS judul_berita, waktu AS waktu_unggah, link_ig, link_fb, link_tiktok, link_youtube, hasil_kegiatan_foto AS bukti_gambar FROM produk_kehumasan WHERE DATE(waktu) BETWEEN ? AND ? ORDER BY waktu ASC, id ASC");
$stBKehumasan->execute([$dateFrom,$dateTo]); $dataBKehumasan=$stBKehumasan->fetchAll();
foreach ($dataBKehumasan as &$row) $row['jenis_publikasi_bkhit'] = 'Produk Kehumasan';
unset($row);

$dataB = array_merge($dataB, $dataBUcapan, $dataBKehumasan);
$dataB = array_values(array_filter($dataB, static fn(array $row): bool => getBestLink($row) !== ''));
usort($dataB, static function (array $a, array $b): int {
    return strcmp($a['waktu_unggah'], $b['waktu_unggah'])
        ?: strcmp($a['jenis_publikasi_bkhit'], $b['jenis_publikasi_bkhit']);
});

$stC = $pdo->prepare("SELECT * FROM media_monitoring WHERE jenis_publikasi IN ('televisi','youtube') AND DATE(waktu_unggah) BETWEEN ? AND ? ORDER BY waktu_unggah ASC, id ASC");
$stC->execute([$dateFrom,$dateTo]); $dataC=$stC->fetchAll();

ensureProdukKehumasanYouTubeColumn($pdo);
$stDK = $pdo->prepare("SELECT id, judul_kegiatan, waktu, link_youtube FROM produk_kehumasan WHERE link_youtube IS NOT NULL AND link_youtube != '' AND DATE(waktu) BETWEEN ? AND ? ORDER BY waktu ASC, id ASC");
$stDK->execute([$dateFrom,$dateTo]); $dataDKeh=$stDK->fetchAll();
foreach ($dataDKeh as &$r) { $r['_judul']=$r['judul_kegiatan']; $r['_waktu']=$r['waktu']; $r['_link']=$r['link_youtube']; $r['_gambar']=''; $r['_source']='kehumasan'; }
unset($r);
$dataD = $dataDKeh;

$stE = $pdo->prepare("SELECT * FROM media_monitoring WHERE jenis_publikasi='cetak' AND DATE(waktu_unggah) BETWEEN ? AND ? ORDER BY waktu_unggah ASC, id ASC");
$stE->execute([$dateFrom,$dateTo]); $dataE=$stE->fetchAll();

$stF = $pdo->prepare("SELECT * FROM media_monitoring WHERE jenis_media='nasional' AND jenis_publikasi='online' AND DATE(waktu_unggah) BETWEEN ? AND ? ORDER BY waktu_unggah ASC, id ASC");
$stF->execute([$dateFrom,$dateTo]); $dataF=$stF->fetchAll();

$stG = $pdo->prepare("SELECT * FROM media_monitoring WHERE jenis_media='lokal' AND jenis_publikasi='online' AND DATE(waktu_unggah) BETWEEN ? AND ? ORDER BY waktu_unggah ASC, id ASC");
$stG->execute([$dateFrom,$dateTo]); $dataG=$stG->fetchAll();

$stH = $pdo->prepare("SELECT * FROM media_monitoring WHERE jenis_media='radio' AND DATE(waktu_unggah) BETWEEN ? AND ? ORDER BY waktu_unggah ASC, id ASC");
$stH->execute([$dateFrom,$dateTo]); $dataH=$stH->fetchAll();

$stI = $pdo->prepare(
    "SELECT * FROM luar_ruangan
     WHERE (tahun > ? OR (tahun = ? AND bulan >= ?))
       AND (tahun < ? OR (tahun = ? AND bulan <= ?))
     ORDER BY tahun, bulan, jenis, id"
);
$stI->execute([$fromYear,$fromYear,$fromMonth,$toYear,$toYear,$toMonth]); $dataI=$stI->fetchAll();

$jenisLuarLabels = [
    'billboard'          => 'Billboard/ Baliho/ Videotron',
    'spanduk'            => 'Spanduk',
    'banner'             => 'Banner (roll banner/ x banner)/ banner elektronik di TV ruang publik',
    'poster'             => 'Poster/ leaflet',
    'iklan_transportasi' => 'Iklan di transportasi umum',
];
$luarOrder   = ['billboard','spanduk','banner','poster','iklan_transportasi'];
$luarGrouped = [];
foreach ($dataI as $lr) { $luarGrouped[$lr['jenis']][] = $lr; }

$printer  = currentUser()['nama'];
$logoUrl  = BASE_URL . '/assets/img/logo-karantina.png';
$instansi = APP_INSTANSI;
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Laporan Publikasi BKHIT Kalsel <?= htmlspecialchars($reportFilePeriod, ENT_QUOTES, 'UTF-8') ?></title>
<style>
/* â•â•â•â•â•â•â•â•â•â•â•â•â•â•â• RESET â•â•â•â•â•â•â•â•â•â•â•â•â•â•â• */
* { box-sizing: border-box; margin:0; padding:0; }
body { font-family:Arial,sans-serif; font-size:12pt; color:#000; background:#cdd1d8; display:flex; }
a { color:#0d6efd; text-decoration:underline; }

/* â•â•â•â•â•â•â•â•â•â•â•â•â•â•â• PANEL FORM (kiri) â•â•â•â•â•â•â•â•â•â•â•â•â•â•â• */
.form-panel {
    width: 310px; min-width:310px; height:100vh;
    overflow-y:auto; position:sticky; top:0;
    background:#1e3a5f; color:#fff;
    padding: 16px 14px;
    display:flex; flex-direction:column; gap:10px;
    font-family:'Segoe UI',sans-serif; font-size:12px;
    box-shadow: 3px 0 16px rgba(0,0,0,.35);
    flex-shrink:0;
}
.form-panel h2 {
    font-size:13px; font-weight:700; letter-spacing:.04em;
    border-bottom:1px solid rgba(255,255,255,.2); padding-bottom:8px; margin-bottom:4px;
    text-align:center; color:#93c5fd;
}
.fp-sec { font-size:10px; font-weight:700; color:rgba(255,255,255,.5); text-transform:uppercase; letter-spacing:.06em; margin-top:4px; }
.fp-label { font-size:11px; color:rgba(255,255,255,.75); margin:6px 0 2px; display:block; }
.fp-label span { color:#fca5a5; }

.form-panel input[type=text],
.form-panel input[type=email],
.form-panel input[type=url],
.form-panel input[type=date],
.form-panel textarea {
    width:100%; background:rgba(255,255,255,.1);
    border:1px solid rgba(255,255,255,.25); border-radius:5px;
    color:#fff; padding:6px 8px; font-size:11.5px;
    font-family:'Segoe UI',sans-serif; outline:none;
    transition: border .15s, background .15s;
}
.form-panel input:focus, .form-panel textarea:focus {
    border-color:#93c5fd; background:rgba(255,255,255,.18);
}
.form-panel textarea { resize:vertical; min-height:46px; }
.form-panel input::placeholder, .form-panel textarea::placeholder { color:rgba(255,255,255,.35); }

.fp-row { display:flex; gap:8px; }
.fp-row > div { flex:1; }

.btn-print-main {
    background: linear-gradient(135deg,#22c55e,#16a34a);
    color:#fff; border:none; padding:10px; border-radius:7px;
    font-size:13px; font-weight:700; cursor:pointer; width:100%;
    margin-top:6px; letter-spacing:.02em;
    box-shadow:0 4px 12px rgba(34,197,94,.4);
    transition: transform .1s, box-shadow .1s;
}
.btn-print-main:hover { transform:translateY(-1px); box-shadow:0 6px 16px rgba(34,197,94,.5); }
.btn-print-main:active { transform:translateY(0); }

.btn-reload {
    background:rgba(255,255,255,.1); color:#fff;
    border:1px solid rgba(255,255,255,.3);
    padding:7px; border-radius:6px; font-size:11px;
    font-weight:600; cursor:pointer; width:100%; margin-top:2px;
    font-family:'Segoe UI',sans-serif;
}
.btn-reload:hover { background:rgba(255,255,255,.2); }

.back-icon {
    position:relative; align-self:flex-start;
    display:grid; place-items:center;
    width:34px; height:34px; border-radius:50%;
    color:#bfdbfe; background:rgba(255,255,255,.06);
    border:1px solid rgba(147,197,253,.3);
    text-decoration:none;
    transition:background .15s, border-color .15s, color .15s;
}
.back-icon:hover, .back-icon:focus-visible {
    color:#fff; background:rgba(147,197,253,.18);
    border-color:rgba(147,197,253,.65);
}
.back-icon svg { width:17px; height:17px; }
.back-icon::after {
    content:attr(data-tooltip);
    position:absolute; left:calc(100% + 8px); top:50%;
    transform:translateY(-45%); z-index:10;
    padding:6px 9px; border-radius:5px;
    color:#fff; background:#0f172a;
    font:600 11px 'Segoe UI',sans-serif; white-space:nowrap;
    opacity:0; pointer-events:none;
    transition:opacity .15s, transform .15s;
}
.back-icon:hover::after, .back-icon:focus-visible::after {
    opacity:1; transform:translateY(-50%);
}

/* â•â•â•â•â•â•â•â•â•â•â•â•â•â•â• PREVIEW AREA (kanan) â•â•â•â•â•â•â•â•â•â•â•â•â•â•â• */
.preview-area {
    flex:1; padding:24px; overflow:auto;
    display:flex; flex-direction:column; align-items:center; gap:16px;
}

.zoom-controls { display:flex; align-items:center; gap:6px; }
.zoom-controls button {
    background:rgba(255,255,255,.1); color:#fff;
    border:1px solid rgba(255,255,255,.3); border-radius:5px;
    min-width:34px; padding:5px 8px; cursor:pointer;
    font:600 12px 'Segoe UI',sans-serif;
}
.zoom-controls button:hover { background:rgba(255,255,255,.2); }
.zoom-controls #zoom-level { min-width:46px; text-align:center; font-weight:700; }

/* â•â•â•â•â•â•â•â•â•â•â•â•â•â•â• KERTAS A4 â•â•â•â•â•â•â•â•â•â•â•â•â•â•â• */
.a4 {
    width: 21cm; min-height: 29.7cm; background:#fff;
    padding: 1.5cm 2.54cm 2.54cm;
    font-family:Arial,sans-serif;
    font-size:12pt;
    box-shadow: 0 4px 24px rgba(0,0,0,.18);
    page-break-after: always; position:relative;
}
.a4:last-child { page-break-after:avoid; }

/* â•â•â•â•â•â•â•â•â•â•â•â•â•â•â• KOP â•â•â•â•â•â•â•â•â•â•â•â•â•â•â• */
.kop { position:relative; display:flex; align-items:center; gap:0; padding-bottom:9px; border-bottom:3px solid #000; margin:0 -1.04cm 18px; }
.kop::after { content:""; position:absolute; left:0; right:0; bottom:-5px; height:1px; background:#777; }
.kop img { width:3cm; height:3cm; object-fit:contain; flex-shrink:0; }
.kop-teks { flex:1; text-align:center; line-height:1.3; }
.kop-teks .k1 { font-size:15pt; font-weight:bold; text-transform:uppercase; letter-spacing:.02em; }
.kop-teks .k2 { font-size:13pt; font-weight:bold; text-transform:uppercase; margin:2px 0 0; }
.kop-teks .k3 { font-size:12pt; font-weight:bold; text-transform:uppercase; }
.kop-teks .k4 { font-size:7pt; color:#222; line-height:1.25; margin-top:4px; }

/* â•â•â•â•â•â•â•â•â•â•â•â•â•â•â• NOTA DINAS â•â•â•â•â•â•â•â•â•â•â•â•â•â•â• */
.nota-title { text-align:center; font-size:14pt; font-weight:bold; text-transform:uppercase; letter-spacing:.06em; margin:8px 0 2px; }
.nota-nomor { text-align:center; font-size:12pt; font-weight:bold; margin-bottom:18px; }

.nota-tbl { width:100%; border-collapse:collapse; margin-bottom:18px; }
.nota-tbl td { padding:1px 5px; border:none; font-size:12pt; vertical-align:top; }
.nota-tbl .nl { width:78px; font-weight:normal; white-space:nowrap; }
.nota-tbl .ns { width:18px; text-align:center; font-weight:normal; }
.nota-tbl tr:last-child td { padding-bottom:4px; border-bottom:3px solid #000; }

/* Paragraf isi surat */
.p-isi {
    font-size:12pt; line-height:2; text-align:justify; margin-bottom:16px;
}
.p-isi-first { margin-top:4em; }

/* â•â•â•â•â•â•â•â•â•â•â•â•â•â•â• TTD â€” 2 kolom â•â•â•â•â•â•â•â•â•â•â•â•â•â•â• */
.ttd-wrap {
    display: flex;
    gap: 0;
    margin-top: calc(2.5cm + 2em);
    align-items: flex-start;
}
.ttd-left {
    flex: 1;
    min-height: 110px;
    /* Area kosong untuk TTD & stempel */
}
.ttd-right {
    flex: 1;
    text-align: center;
}
.ttd-right p  { font-size:12pt; }
.ttd-ruang    { height: 100px; }
.ttd-nama     { font-size:12pt; font-weight:bold; }

/* â•â•â•â•â•â•â•â•â•â•â•â•â•â•â• LAMPIRAN HEADER â•â•â•â•â•â•â•â•â•â•â•â•â•â•â• */
.lamp-wrap { display:flex; justify-content:flex-end; margin-bottom:26px; }
.lamp-box  { border:1.5px solid #000; padding:7px 12px; min-width:240px; max-width:300px; font-size:10.5pt; }
.lamp-head { font-weight:bold; text-align:center; border-bottom:1px solid #000; padding-bottom:5px; margin-bottom:6px; line-height:1.4; }
.lamp-row  { display:flex; gap:4px; align-items:baseline; margin-top:3px; }
.lamp-k    { font-weight:bold; white-space:nowrap; min-width:68px; }

/* â•â•â•â•â•â•â•â•â•â•â•â•â•â•â• SECTION & TABLE â•â•â•â•â•â•â•â•â•â•â•â•â•â•â• */
.sek { font-size:12pt; font-weight:bold; margin:18px 0 6px; }
table.dt { width:100%; border-collapse:collapse; font-size:11pt; margin-bottom:10px; }
table.dt thead th { background:#1e3a5f; color:#fff; font-weight:bold; text-align:center; padding:6px 7px; border:1.5px solid #000; font-size:11pt; }
table.dt tbody td { padding:5px 7px; border:1px solid #000; vertical-align:middle; }
table.dt tbody tr:nth-child(even) td { background:#f4f6fa; }
table.dt td.link-cell,
table.dt td.link-cell a { font-family:Arial,sans-serif; font-size:11pt; word-break:break-all; }
table.dt td.link-cell.link-empty { text-align:center; }
.tc { text-align:center; }
.ss-img { width:25mm; height:25mm; object-fit:cover; display:block; margin:auto; border:1px solid #bbb; }
.ss-img.portrait { width:25mm; height:25mm; object-fit:cover; }
.ss-nil { text-align:center; color:#aaa; font-size:9.5pt; font-style:italic; }

/* footer */
.foot { margin-top:18px; padding-top:6px; border-top:1px solid #bbb; font-size:9pt; color:#555; font-style:italic; text-align:right; }

/* â•â•â•â•â•â•â•â•â•â•â•â•â•â•â• @media print â•â•â•â•â•â•â•â•â•â•â•â•â•â•â• */
@media print {
    body { display:block; background:#fff; }
    .form-panel { display:none !important; }
    .preview-area { padding:0; overflow:visible; display:block; }
    .a4 { width:21cm; min-height:auto; margin:0; box-shadow:none; padding:1.5cm 2.54cm 2cm; page-break-after:always; zoom:1 !important; }
    .a4:last-child { page-break-after:avoid; }
    .preview-area > .a4:nth-of-type(2) {
        -webkit-box-decoration-break:clone;
        box-decoration-break:clone;
        padding-bottom:2.5cm;
    }
    @page { size:A4 portrait; margin:0; }
    .kop { margin:0 -1.04cm 18px !important; }
    .a4:first-child { padding-top:0.5cm; }
    .a4:first-child .kop img { width:2.5cm; height:2.5cm; }
    .p-isi-first { margin-top:3em; }
    .ttd-wrap { margin-top:2.2cm; }
    .a4:first-child .nota-tbl tr:last-child td { padding-bottom:12px; }
    .a4:first-child .p-isi { line-height:1.5; margin-bottom:8px; }
    .a4:first-child .p-isi-first { margin-top:3em; }
    .a4:first-child .p-isi-first + .p-isi { margin-top:1.5em; }
    .a4:first-child .nota-nomor,
    .a4:first-child .nota-tbl td { font-family:Arial,sans-serif; font-size:12pt; }
    .a4:first-child .p-isi,
    .a4:first-child .ttd-right p,
    .a4:first-child .ttd-nama { font-family:Arial,sans-serif; font-size:12pt; }
    .a4:first-child .ttd-wrap { margin-top:7cm; }
    .a4:first-child .ttd-ruang { height:115px; }
    .sek { break-after:avoid; page-break-after:avoid; }
    .ttd-wrap { break-inside:avoid; page-break-inside:avoid; }
    table.dt { page-break-inside:auto; }
    table.dt thead { display:table-header-group; }
    table.dt thead th {
        background:#e2e8f0 !important;
        color:#000 !important;
        font-weight:bold !important;
        -webkit-print-color-adjust:exact;
        print-color-adjust:exact;
    }
    table.dt tr { break-inside:avoid; page-break-inside:avoid; }
    a { color:#0000EE !important; text-decoration:underline !important; }
}
</style>
</head>
<body>

<!-- â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•
     PANEL FORM (tidak dicetak)
â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â• -->
<div class="form-panel" id="formPanel">
    <a class="back-icon" href="<?= BASE_URL ?>/pages/laporan_bkhit.php"
       aria-label="Kembali ke Laporan BKHIT" data-tooltip="Kembali ke Laporan BKHIT">
        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
            <path d="M19 12H5M12 19l-7-7 7-7" stroke="currentColor" stroke-width="2"
                  stroke-linecap="round" stroke-linejoin="round"/>
        </svg>
    </a>
    <h2>Isi Data Surat</h2>

    <div class="fp-sec">Zoom Kertas</div>
    <div class="zoom-controls">
        <button type="button" aria-label="Perkecil pratinjau" onclick="changePreviewZoom(-0.1)">-</button>
        <span id="zoom-level">100%</span>
        <button type="button" aria-label="Perbesar pratinjau" onclick="changePreviewZoom(0.1)">+</button>
        <button type="button" onclick="resetPreviewZoom()">Reset</button>
    </div>

    <div class="fp-sec">Identitas Surat</div>

    <div>
        <label class="fp-label" for="f-email">Email</label>
        <input type="email" id="f-email" value="karantinakalsel@karantinaindonesia.go.id"
               oninput="syncField('f-email','p-email')">
    </div>

    <div>
        <label class="fp-label" for="f-website">Website</label>
        <input type="url" id="f-website" value="<?= htmlspecialchars($defaultWebsite, ENT_QUOTES, 'UTF-8') ?>"
               oninput="syncWebsite()">
    </div>

    <div>
        <label class="fp-label" for="f-nomor">Nomor urut</label>
        <input type="text" id="f-nomor" value="3459" inputmode="numeric" aria-label="Nomor urut surat"
               oninput="syncNomorSurat()">
        <label class="fp-label" for="f-nomor-kode" style="margin-top:5px">Kode surat</label>
        <input type="text" id="f-nomor-kode" value="PR.04.03/JJ.19" readonly aria-label="Kode surat">
        <label class="fp-label" for="f-nomor-periode" style="margin-top:5px">Bulan/Tahun (otomatis)</label>
        <input type="text" id="f-nomor-periode" value="<?= sprintf('%02d/%d', $nomorMonth, $nomorYear) ?>" readonly
               aria-label="Bulan dan tahun periode laporan">
        <small style="display:block;color:rgba(255,255,255,.55);margin-top:4px">
            Bulan/tahun mengikuti satu bulan setelah akhir periode laporan.
        </small>
    </div>

    <div>
        <label class="fp-label">Tanggal Surat <span>*</span></label>
        <input type="date" id="f-tanggal" value="<?= $todayIso ?>" oninput="syncTanggal()">
    </div>

    <div>
        <label class="fp-label">Yth.</label>
        <input type="text" id="f-yth" value="Kepala Biro Hukum dan Hubungan Masyarakat"
               oninput="syncField('f-yth','p-yth')">
    </div>

    <div>
        <label class="fp-label">Dari</label>
        <input type="text" id="f-dari" value="Kepala <?= htmlspecialchars($instansi) ?>"
               oninput="syncField('f-dari','p-dari')">
    </div>

    <div>
        <label class="fp-label">Hal</label>
        <textarea id="f-hal" rows="2" oninput="syncHal()">Laporan Publikasi <?= htmlspecialchars($instansi) ?></textarea>
        <small style="display:block;color:rgba(255,255,255,.55);margin-top:4px">
            Pada Hal ditambahkan: Bulan <span id="f-hal-month"><?= htmlspecialchars($reportMonthLabel) ?></span> (otomatis)
        </small>
    </div>

    <div class="fp-sec" style="margin-top:8px">Periode Publikasi</div>

    <div class="fp-row">
        <div>
            <label class="fp-label">Dari Tanggal <span>*</span></label>
            <input type="date" id="f-dari-tgl" value="<?= $dateFrom ?>" oninput="syncPeriode()">
        </div>
        <div>
            <label class="fp-label">Sampai Tanggal <span>*</span></label>
            <input type="date" id="f-sampai-tgl" value="<?= $dateTo ?>" oninput="syncPeriode()">
        </div>
    </div>

    <div class="fp-sec" style="margin-top:8px">Kontak</div>

    <div>
        <label class="fp-label">Nama yang Dapat Dihubungi (sdr.)</label>
        <input type="text" id="f-sdr" placeholder="cth: Widya Harapramana"
               oninput="syncKontak()">
    </div>

    <div>
        <label class="fp-label">HP</label>
        <input type="text" id="f-hp" placeholder="cth: 087832763495"
               oninput="syncKontak()">
    </div>

    <div class="fp-sec" style="margin-top:8px">Tanda Tangan</div>

    <div>
        <label class="fp-label">Nama Kepala Balai</label>
        <input type="text" id="f-kepala" placeholder="cth: Erwin A. M. Dabukke"
               oninput="syncField('f-kepala','p-kepala')">
    </div>

    <div style="margin-top:10px">
        <button class="btn-print-main" onclick="window.print()">Cetak / Simpan PDF</button>
        <button class="btn-reload" onclick="reloadData()">Muat Ulang Data</button>
    </div>

    <div style="font-size:9.5px; color:rgba(255,255,255,.4); text-align:center; margin-top:4px;">
        Preview otomatis diperbarui saat mengetik
    </div>
</div>

<!-- â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•
     PREVIEW AREA
â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â• -->
<div class="preview-area">

    <!-- â”€â”€â”€â”€â”€ HALAMAN 1 â€” NOTA DINAS â”€â”€â”€â”€â”€ -->
    <div class="a4">

        <div class="kop">
            <img src="<?= $logoUrl ?>" alt="Logo Badan Karantina Indonesia">
            <div class="kop-teks">
                <div class="k1">BADAN KARANTINA INDONESIA</div>
                <div class="k2">BALAI KARANTINA HEWAN, IKAN DAN TUMBUHAN</div>
                <div class="k3">KALIMANTAN SELATAN</div>
                <div class="k4">
                    JALAN MAYJEND SUTOYO S. NO. 1134 BANJARMASIN (70118)<br>
                    TELP.: (0511) 3361334, 3353980 Email: <span id="p-email">karantinakalsel@karantinaindonesia.go.id</span><br>
                    Website: <span id="p-website"><?= htmlspecialchars($defaultWebsite, ENT_QUOTES, 'UTF-8') ?></span>
                </div>
            </div>
        </div>

        <div class="nota-title">NOTA DINAS</div>
        <div class="nota-nomor">NOMOR: <span id="p-nomor"><?= htmlspecialchars($defaultNomor) ?></span></div>

        <table class="nota-tbl">
            <tr>
                <td class="nl">Yth.</td>
                <td class="ns">:</td>
                <td id="p-yth">Kepala Biro Hukum dan Hubungan Masyarakat</td>
            </tr>
            <tr>
                <td class="nl">Dari</td>
                <td class="ns">:</td>
                <td id="p-dari">Kepala <?= htmlspecialchars($instansi) ?></td>
            </tr>
            <tr>
                <td class="nl">Hal</td>
                <td class="ns">:</td>
                <td id="p-hal">Laporan Publikasi <?= htmlspecialchars($instansi) ?> Bulan <?= htmlspecialchars($reportMonthLabel) ?></td>
            </tr>
            <tr>
                <td class="nl">Tanggal</td>
                <td class="ns">:</td>
                <td id="p-tanggal"><?= $defaultTgl ?></td>
            </tr>
        </table>

        <p class="p-isi p-isi-first">
            Dalam rangka evaluasi dan pelaporan hasil publikasi
            perkarantinaan di <?= htmlspecialchars($instansi) ?>, maka berikut kami
            melaporkan hasil publikasi periode <strong><span id="p-dari-periode"><?= $defaultFrom ?></span></strong>
            sampai <strong><span id="p-sampai-periode"><?= $defaultTo ?></span></strong>.
        </p>

        <p class="p-isi">
            Untuk informasi lebih lanjut, dapat menghubungi
            sdr. <span id="p-sdr">______________________</span>&nbsp;(HP:&nbsp;<span id="p-hp">__________________</span>).
            Demikian disampaikan, atas perhatian dan kerja samanya diucapkan terima kasih.
        </p>

        <div class="ttd-wrap">
            <div class="ttd-left"></div>
            <div class="ttd-right">
                <p>Kepala <?= htmlspecialchars($instansi) ?>,</p>
                <div class="ttd-ruang"></div>
                <div class="ttd-nama" id="p-kepala">________________________</div>
            </div>
        </div>

    </div><!-- /a4 nota dinas -->


    <!-- â”€â”€â”€â”€â”€ HALAMAN 2+ â€” LAMPIRAN â”€â”€â”€â”€â”€ -->
    <div class="a4">

        <div class="lamp-wrap">
            <div class="lamp-box">
                <div class="lamp-head">Lampiran Laporan Publikasi<br><?= htmlspecialchars($instansi) ?></div>
                <div class="lamp-row"><span class="lamp-k">Nomor</span><span>:</span><span id="lamp-nomor"><?= htmlspecialchars($defaultNomor) ?></span></div>
                <div class="lamp-row"><span class="lamp-k">Tanggal</span><span>:</span><span id="lamp-tgl"><?= $defaultTgl ?></span></div>
            </div>
        </div>

        <!-- 1 -->
        <div class="sek">1.&nbsp; Berita Rilis</div>
        <table class="dt">
            <thead><tr><th style="width:38px">No</th><th style="width:130px">Nomor Rilis</th><th>Judul</th></tr></thead>
            <tbody>
            <?php if (empty($dataA)): ?>
                <tr><td class="tc">-</td><td class="tc">-</td><td class="tc">-</td></tr>
            <?php else: foreach ($dataA as $i=>$r): ?>
                <tr>
                    <td class="tc"><?= $i+1 ?></td>
                    <td class="tc"><?= htmlspecialchars($r['nomor_rilis']) ?></td>
                    <td><?= htmlspecialchars($r['judul']) ?></td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>

        <!-- 2 -->
        <div class="sek">2.&nbsp; Jumlah Publikasi di Media Sosial</div>
        <table class="dt">
            <thead><tr><th style="width:38px">No</th><th style="width:110px">Gambar</th><th>Judul</th><th style="width:175px">Link</th></tr></thead>
            <tbody>
            <?php if (empty($dataB)): ?>
                <tr><td class="tc">-</td><td class="tc">-</td><td class="tc">-</td><td class="tc">-</td></tr>
            <?php else: foreach ($dataB as $i=>$r): $link=getBestLink($r); ?>
                <tr>
                    <td class="tc"><?= $i+1 ?></td>
                    <td class="tc"><?php if (!empty($r['bukti_gambar'])): ?><img src="<?=UPLOAD_URL.htmlspecialchars($r['bukti_gambar'])?>" class="ss-img<?=isUploadedImagePortrait($r['bukti_gambar']) ? ' portrait' : ''?>"><?php else: ?><span class="ss-nil">-</span><?php endif; ?></td>
                    <td><?= htmlspecialchars($r['judul_berita']) ?></td>
                    <td class="link-cell<?= $link ? '' : ' link-empty' ?>"><?= $link ? '<a href="'.htmlspecialchars($link).'">'.htmlspecialchars($link).'</a>' : '-' ?></td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>

        <!-- 3 -->
        <div class="sek">3.&nbsp; Jumlah Publikasi TV dan YouTube dari Monitoring</div>
        <table class="dt">
            <thead><tr><th style="width:38px">No</th><th style="width:110px">Gambar</th><th>Judul</th><th style="width:175px">Link</th></tr></thead>
            <tbody>
            <?php if (empty($dataC)): ?>
                <tr><td class="tc">-</td><td class="tc">-</td><td class="tc">-</td><td class="tc">-</td></tr>
            <?php else: foreach ($dataC as $i=>$r): ?>
                <tr>
                    <td class="tc"><?= $i+1 ?></td>
                    <td class="tc"><?php if (!empty($r['bukti_gambar'])): ?><img src="<?=UPLOAD_URL.htmlspecialchars($r['bukti_gambar'], ENT_QUOTES, 'UTF-8')?>" class="ss-img<?=isUploadedImagePortrait($r['bukti_gambar']) ? ' portrait' : ''?>"><?php else: ?><span class="ss-nil">-</span><?php endif; ?></td>
                    <td><?= htmlspecialchars($r['judul_berita']) ?></td>
                    <td class="link-cell<?= empty($r['bukti_link']) ? ' link-empty' : '' ?>"><?php if (!empty($r['bukti_link'])): ?><a href="<?=htmlspecialchars($r['bukti_link'], ENT_QUOTES, 'UTF-8')?>"><?=htmlspecialchars($r['bukti_link'], ENT_QUOTES, 'UTF-8')?></a><?php else: ?>-<?php endif; ?></td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>

        <!-- 4 -->
        <div class="sek">4.&nbsp; Kanal YouTube UPT dari Produk Kehumasan</div>
        <table class="dt">
            <thead><tr><th style="width:38px">No</th><th>Judul</th><th style="width:110px">Waktu</th><th style="width:175px">Link YouTube</th></tr></thead>
            <tbody>
            <?php if (empty($dataD)): ?>
                <tr><td class="tc">-</td><td class="tc">-</td><td class="tc">-</td><td class="tc">-</td></tr>
            <?php else: foreach ($dataD as $i=>$r): ?>
                <tr>
                    <td class="tc"><?= $i+1 ?></td>
                    <td><?= htmlspecialchars($r['_judul']) ?>
                        <?php if ($r['_source']==='kehumasan'): ?>
                        <span style="font-size:7.5pt;color:#666;display:block">(Produk Kehumasan)</span>
                        <?php endif; ?>
                    </td>
                    <td class="tc"><?= !empty($r['_waktu']) ? date('d/m/Y', strtotime($r['_waktu'])) : '-' ?></td>
                    <td class="link-cell<?= empty($r['_link']) ? ' link-empty' : '' ?>"><?php if (!empty($r['_link'])): ?><a href="<?=htmlspecialchars($r['_link'], ENT_QUOTES, 'UTF-8')?>"><?=htmlspecialchars($r['_link'], ENT_QUOTES, 'UTF-8')?></a><?php else: ?>-<?php endif; ?></td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>

        <!-- 5 -->
        <div class="sek">5.&nbsp; Jumlah Publikasi di Media Cetak</div>
        <table class="dt">
            <thead><tr><th style="width:38px">No</th><th style="width:110px">Tangkap Layar</th><th>Judul</th><th style="width:110px">Tgl Terbit</th></tr></thead>
            <tbody>
            <?php if (empty($dataE)): ?>
                <tr><td class="tc">-</td><td class="tc">-</td><td class="tc">-</td><td class="tc">-</td></tr>
            <?php else: foreach ($dataE as $i=>$r): ?>
                <tr>
                    <td class="tc"><?= $i+1 ?></td>
                    <td class="tc"><?php if($r['bukti_gambar']): ?><img src="<?=UPLOAD_URL.htmlspecialchars($r['bukti_gambar'])?>" class="ss-img<?=isUploadedImagePortrait($r['bukti_gambar']) ? ' portrait' : ''?>"><?php else: ?><span class="ss-nil">-</span><?php endif; ?></td>
                    <td><?= htmlspecialchars($r['judul_berita']) ?></td>
                    <td class="tc"><?= date('d/m/Y',strtotime($r['waktu_unggah'])) ?></td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>

        <!-- 6 -->
        <div class="sek">6.&nbsp; Jumlah Publikasi di Media Online Nasional</div>
        <table class="dt">
            <thead><tr><th style="width:38px">No</th><th>Judul</th><th style="width:215px">Link</th></tr></thead>
            <tbody>
            <?php if (empty($dataF)): ?>
                <tr><td class="tc">-</td><td class="tc">-</td><td class="tc">-</td></tr>
            <?php else: foreach ($dataF as $i=>$r): ?>
                <tr>
                    <td class="tc"><?= $i+1 ?></td>
                    <td><?= htmlspecialchars($r['judul_berita']) ?></td>
                    <td class="link-cell<?= empty($r['bukti_link']) ? ' link-empty' : '' ?>"><?= !empty($r['bukti_link']) ? '<a href="'.htmlspecialchars($r['bukti_link']).'">'.htmlspecialchars($r['bukti_link']).'</a>' : '-' ?></td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>

        <!-- 7 -->
        <div class="sek">7.&nbsp; Jumlah Publikasi di Media Online Lokal</div>
        <table class="dt">
            <thead><tr><th style="width:38px">No</th><th>Judul</th><th style="width:215px">Link</th></tr></thead>
            <tbody>
            <?php if (empty($dataG)): ?>
                <tr><td class="tc">-</td><td class="tc">-</td><td class="tc">-</td></tr>
            <?php else: foreach ($dataG as $i=>$r): ?>
                <tr>
                    <td class="tc"><?= $i+1 ?></td>
                    <td><?= htmlspecialchars($r['judul_berita']) ?></td>
                    <td class="link-cell<?= empty($r['bukti_link']) ? ' link-empty' : '' ?>"><?= !empty($r['bukti_link']) ? '<a href="'.htmlspecialchars($r['bukti_link']).'">'.htmlspecialchars($r['bukti_link']).'</a>' : '-' ?></td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>

        <!-- 8 -->
        <div class="sek">8.&nbsp; Jumlah Publikasi di Radio</div>
        <table class="dt">
            <thead><tr><th style="width:38px">No</th><th>Judul</th><th style="width:215px">Link</th></tr></thead>
            <tbody>
            <?php if (empty($dataH)): ?>
                <tr><td class="tc">-</td><td class="tc">-</td><td class="tc">-</td></tr>
            <?php else: foreach ($dataH as $i=>$r): ?>
                <tr>
                    <td class="tc"><?= $i+1 ?></td>
                    <td><?= htmlspecialchars($r['judul_berita']) ?></td>
                    <td class="link-cell<?= empty($r['bukti_link']) ? ' link-empty' : '' ?>"><?= !empty($r['bukti_link']) ? '<a href="'.htmlspecialchars($r['bukti_link']).'">'.htmlspecialchars($r['bukti_link']).'</a>' : '-' ?></td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>

        <!-- 9 -->
        <div class="sek">9.&nbsp; Jumlah Publikasi/ Promosi Luar Ruangan</div>
        <table class="dt">
            <thead><tr><th style="width:38px">No</th><th style="width:200px">Jenis</th><th>Tema</th><th style="width:68px">Jumlah</th></tr></thead>
            <tbody>
            <?php
            $no=0;
            $grandTotal=0;
            foreach ($luarOrder as $jenis):
                $items=$luarGrouped[$jenis]??[];
                if (empty($items)):
            ?>
                <tr>
                    <td class="tc"><?= ++$no ?></td>
                    <td><?= htmlspecialchars($jenisLuarLabels[$jenis]) ?></td>
                    <td class="tc">-</td>
                    <td class="tc">0</td>
                </tr>
            <?php else:
                $itemTotal=array_sum(array_column($items,'jumlah'));
                $grandTotal+=$itemTotal;
                ?>
                <tr>
                    <td class="tc"><?= ++$no ?></td>
                    <td><?= htmlspecialchars($jenisLuarLabels[$jenis]) ?></td>
                    <td><?php foreach ($items as $itemIndex=>$lr): ?><?= $itemIndex > 0 ? '<br>' : '' ?>- <?= htmlspecialchars($lr['tema']) ?><?php endforeach; ?></td>
                    <td class="tc"><?= $itemTotal ?></td>
                </tr>
            <?php
            endif;
            endforeach; ?>
            <tr>
                <td colspan="3" style="text-align:right;font-weight:bold;">TOTAL KESELURUHAN:</td>
                <td class="tc" style="font-weight:bold;"><?= $grandTotal ?></td>
            </tr>
            </tbody>
        </table>

        <!-- TTD Lampiran -->
        <div class="ttd-wrap">
            <div class="ttd-left"></div>
            <div class="ttd-right">
                <p>Kepala <?= htmlspecialchars($instansi) ?>,</p>
                <div class="ttd-ruang"></div>
                <div class="ttd-nama" id="lamp-kepala">________________________</div>
            </div>
        </div>

        <div class="foot">
            Dicetak oleh: <?= htmlspecialchars($printer) ?> &nbsp;|&nbsp;
            <?= date('d F Y, H:i') ?> WIB &nbsp;|&nbsp; <?= APP_NAME ?>
        </div>

    </div><!-- /a4 lampiran -->

</div><!-- /preview-area -->

<script>
let previewZoom = 1;
function setPreviewZoom(value) {
    previewZoom = Math.min(1.5, Math.max(0.5, Math.round(value * 100) / 100));
    document.querySelectorAll('.preview-area .a4').forEach(page => {
        page.style.zoom = String(previewZoom);
    });
    document.getElementById('zoom-level').textContent = Math.round(previewZoom * 100) + '%';
}

function changePreviewZoom(amount) {
    setPreviewZoom(previewZoom + amount);
}

function resetPreviewZoom() {
    setPreviewZoom(1);
}

/* â”€â”€ Daftar bulan Indonesia â”€â”€ */
const BLN = ['','Januari','Februari','Maret','April','Mei','Juni',
             'Juli','Agustus','September','Oktober','November','Desember'];

function tglIndo(str) {
    if (!str) return '';
    const match = /^(\d{4})-(\d{2})-(\d{2})$/.exec(str);
    if (!match) return '';
    const year = Number(match[1]);
    const month = Number(match[2]);
    const day = Number(match[3]);
    if (!BLN[month] || day < 1 || day > 31) return '';
    return day + ' ' + BLN[month] + ' ' + year;
}

function tanggalHariIniIso() {
    const now = new Date();
    const month = String(now.getMonth() + 1).padStart(2, '0');
    const day = String(now.getDate()).padStart(2, '0');
    return `${now.getFullYear()}-${month}-${day}`;
}

function syncHal() {
    const hal = document.getElementById('f-hal').value.trim();
    const t = document.getElementById('f-sampai-tgl').value;
    const month = t ? BLN[Number(t.split('-')[1])] : '';
    document.getElementById('f-hal-month').textContent = month;
    document.getElementById('p-hal').textContent = [hal, month ? `Bulan ${month}` : ''].filter(Boolean).join(' ');
}

/* Sync field input â†’ elemen preview (teks biasa) */
function syncField(inputId, previewId) {
    const val = document.getElementById(inputId).value.trim();
    const el  = document.getElementById(previewId);
    if (!el) return;
    el.textContent = val || '';
}

function syncWebsite() {
    const website = document.getElementById('f-website').value.trim();
    document.getElementById('p-website').textContent = website;
    localStorage.setItem('sipuma_bkhit_print_website', website);
}

/* Sync tanggal surat */
function syncTanggal() {
    const val  = document.getElementById('f-tanggal').value;
    const lbl  = val ? tglIndo(val) : '______________________';
    document.getElementById('p-tanggal').textContent  = lbl;
    document.getElementById('lamp-tgl').textContent   = lbl;
}

/* Compose the editable serial with the locked code and report period. */
function syncNomorSurat() {
    const serial = document.getElementById('f-nomor').value.trim();
    const code = document.getElementById('f-nomor-kode').value;
    const period = document.getElementById('f-nomor-periode').value;
    const nomor = serial ? `${serial}/${code}/${period}` : '______________________';
    document.getElementById('p-nomor').textContent = nomor;
    document.getElementById('lamp-nomor').textContent = serial ? nomor : '-';
}

/* Sync periode */
function syncPeriode() {
    const f = document.getElementById('f-dari-tgl').value;
    const t = document.getElementById('f-sampai-tgl').value;
    document.getElementById('p-dari-periode').textContent   = f ? tglIndo(f) : '______________________';
    document.getElementById('p-sampai-periode').textContent = t ? tglIndo(t) : '______________________';
    syncHal();
    if (t) {
        const [year, month] = t.split('-').map(Number);
        const nextMonth = month === 12 ? 1 : month + 1;
        const nextYear = month === 12 ? year + 1 : year;
        document.getElementById('f-nomor-periode').value =
            String(nextMonth).padStart(2, '0') + '/' + nextYear;
    }
    syncNomorSurat();
}

/* Sync kontak (sdr. & HP) */
function syncKontak() {
    const sdrInput = document.getElementById('f-sdr');
    const hpInput = document.getElementById('f-hp');
    const sdr = sdrInput.value.trim();
    const hp  = hpInput.value.trim();
    document.getElementById('p-sdr').textContent = sdr || '______________________';
    document.getElementById('p-hp').textContent  = hp  || '__________________';
    localStorage.setItem('sipuma_bkhit_print_sdr', sdrInput.value);
    localStorage.setItem('sipuma_bkhit_print_hp', hpInput.value);
}

/* Sync nama kepala (dua tempat: nota dinas & lampiran) */
function syncKepala() {
    const input = document.getElementById('f-kepala');
    const v = input.value.trim() || '________________________';
    document.getElementById('p-kepala').textContent   = v;
    document.getElementById('lamp-kepala').textContent = v;
    localStorage.setItem('sipuma_bkhit_print_kepala', input.value);
}
document.getElementById('f-kepala').addEventListener('input', syncKepala);

/* Sync yth, dari, hal */
document.getElementById('f-yth').addEventListener('input',  () => syncField('f-yth','p-yth'));
document.getElementById('f-dari').addEventListener('input', () => syncField('f-dari','p-dari'));

/* Muat ulang data (ganti date range di URL) */
function reloadData() {
    const f = document.getElementById('f-dari-tgl').value;
    const t = document.getElementById('f-sampai-tgl').value;
    if (!f || !t) { alert('Isi tanggal periode terlebih dahulu.'); return; }
    if (t < f)   { alert('Tanggal akhir tidak boleh sebelum tanggal awal.'); return; }
    const url = new URL(window.location.href);
    url.searchParams.set('date_from', f);
    url.searchParams.set('date_to',   t);
    window.location.href = url.toString();
}

document.getElementById('f-tanggal').value = tanggalHariIniIso();
syncTanggal();
syncHal();
syncNomorSurat();
const savedWebsite = localStorage.getItem('sipuma_bkhit_print_website');
if (savedWebsite !== null) {
    document.getElementById('f-website').value = savedWebsite;
}
const savedSdr = localStorage.getItem('sipuma_bkhit_print_sdr');
const savedHp = localStorage.getItem('sipuma_bkhit_print_hp');
const savedKepala = localStorage.getItem('sipuma_bkhit_print_kepala');
if (savedSdr !== null) document.getElementById('f-sdr').value = savedSdr;
if (savedHp !== null) document.getElementById('f-hp').value = savedHp;
if (savedKepala !== null) document.getElementById('f-kepala').value = savedKepala;
syncKontak();
syncKepala();
syncWebsite();
</script>
</body>
</html>

