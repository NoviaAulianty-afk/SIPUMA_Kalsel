<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/jenis_kegiatan.php';
requireLogin();

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    http_response_code(400);
    exit('ID kegiatan tidak valid.');
}

$pdo = getDB();
ensureAgendaKegiatanTable($pdo);
ensureAgendaKegiatanCategoryColumn($pdo);

$visibilityFilter = isPimpinan() ? " AND ak.status_verifikasi = 'disetujui'" : '';
$stmt = $pdo->prepare(
    "SELECT ak.nama_kegiatan, ak.tanggal_kegiatan, ak.tanggal_selesai, ak.waktu,
            ak.lokasi, ak.jenis_kegiatan, ak.peserta,
            jk.nama AS kategori_kegiatan_nama,
            COALESCE(u.nama, 'Pengguna dihapus') AS creator_nama
     FROM agenda_kegiatan ak
     LEFT JOIN jenis_kegiatan jk ON jk.id = ak.kategori_kegiatan_id
     LEFT JOIN users u ON u.id = ak.created_by
     WHERE ak.id = ? AND ak.hidden_from_laporan = 0 $visibilityFilter
     LIMIT 1"
);
$stmt->execute([$id]);
$kegiatan = $stmt->fetch();
if (!$kegiatan) {
    http_response_code(404);
    exit('Data kegiatan tidak ditemukan.');
}

$escape = static fn($value): string => htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
$formatTanggal = static function (?string $value): string {
    if (!$value) return '-';
    $tanggal = new DateTimeImmutable($value);
    return $tanggal->format('j') . ' ' . MONTHS_ID[(int)$tanggal->format('n')] . ' ' . $tanggal->format('Y');
};
$logoUrl = BASE_URL . '/assets/img/logo-karantina.png';
$website = 'https://karantinaindonesia.go.id/kalimantan-selatan';
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Berita Acara - <?= $escape($kegiatan['nama_kegiatan']) ?></title>
<style>
    * { box-sizing: border-box; }
    body {
        margin: 0;
        background: #e5e7eb;
        color: #111;
        font-family: Arial, sans-serif;
        font-size: 11pt;
    }
    .toolbar {
        position: sticky;
        top: 0;
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        padding: 10px 20px;
        background: #1e3a5f;
        color: #fff;
    }
    .toolbar-actions { display: flex; gap: 8px; }
    .toolbar button, .toolbar a {
        border: 0;
        border-radius: 4px;
        padding: 8px 14px;
        font: inherit;
        font-size: 10pt;
        text-decoration: none;
        cursor: pointer;
    }
    .toolbar button { background: #198754; color: #fff; }
    .toolbar a { background: #fff; color: #1e3a5f; }
    .sheet {
        width: 210mm;
        min-height: 297mm;
        margin: 16px auto;
        padding: 16mm 20mm;
        background: #fff;
        box-shadow: 0 2px 12px rgba(0, 0, 0, .18);
    }
    .letterhead {
        display: flex;
        align-items: center;
        gap: 12mm;
        padding-bottom: 5mm;
        border-bottom: 3px double #111;
        text-align: center;
    }
    .letterhead img {
        width: 25mm;
        height: 25mm;
        object-fit: contain;
        flex: 0 0 25mm;
    }
    .letterhead-text { flex: 1; line-height: 1.35; }
    .agency { font-size: 12pt; font-weight: 700; }
    .branch { font-size: 12pt; font-weight: 700; text-transform: uppercase; }
    .address { margin-top: 2mm; font-size: 8.5pt; line-height: 1.35; }
    h1 {
        margin: 9mm 0 7mm;
        font-size: 14pt;
        text-align: center;
        text-decoration: underline;
        text-transform: uppercase;
    }
    .intro { margin: 0 0 5mm; text-align: justify; line-height: 1.6; }
    .details { width: 100%; border-collapse: collapse; line-height: 1.5; }
    .details td { padding: 2mm 1mm; vertical-align: top; }
    .details td:first-child { width: 39mm; }
    .details td:nth-child(2) { width: 5mm; }
    .section { margin-top: 7mm; }
    .section-title { margin-bottom: 2mm; font-weight: 700; }
    .writing-lines { height: 25mm; }
    .writing-lines div {
        height: 8mm;
        border-bottom: 1px solid #777;
    }
    .signature {
        width: 65mm;
        margin: 10mm 0 0 auto;
        text-align: center;
        line-height: 1.5;
    }
    .signature-space { height: 25mm; }
    .signature-line { border-bottom: 1px solid #111; }
    @media print {
        @page { size: A4 portrait; margin: 0; }
        body { background: #fff; }
        .toolbar { display: none !important; }
        .sheet {
            width: 210mm;
            min-height: 0;
            margin: 0;
            padding: 16mm 20mm;
            box-shadow: none;
        }
        .signature, .letterhead, .details, .section { break-inside: avoid; page-break-inside: avoid; }
    }
</style>
</head>
<body>
<div class="toolbar">
    <strong>Pratinjau Cetak Berita Acara Kegiatan</strong>
    <div class="toolbar-actions">
        <button type="button" onclick="window.print()">Cetak / Simpan PDF</button>
        <a href="<?= BASE_URL ?>/pages/laporan_kegiatan.php">Kembali</a>
    </div>
</div>

<main class="sheet">
    <header class="letterhead">
        <img src="<?= $escape($logoUrl) ?>" alt="Logo Badan Karantina Indonesia">
        <div class="letterhead-text">
            <div class="agency">BADAN KARANTINA INDONESIA</div>
            <div class="branch">BALAI KARANTINA HEWAN, IKAN DAN TUMBUHAN<br>KALIMANTAN SELATAN</div>
            <div class="address">
                JALAN MAYJEND SUTOYO S. NO. 1134 BANJARMASIN (70118)<br>
                TELP.: (0511) 3361334, 3353980 | Email: karantinakalsel@karantinaindonesia.go.id<br>
                Website: <?= $escape($website) ?>
            </div>
        </div>
    </header>

    <h1>Berita Acara Kegiatan</h1>
    <p class="intro">
        Pada hari ini, kegiatan sebagaimana tercantum di bawah ini telah dilaksanakan oleh
        Balai Karantina Hewan, Ikan, dan Tumbuhan Kalimantan Selatan.
    </p>

    <table class="details">
        <tr><td>Nama Kegiatan</td><td>:</td><td><?= $escape($kegiatan['nama_kegiatan']) ?></td></tr>
        <tr>
            <td>Tanggal &amp; Waktu</td><td>:</td>
            <td>
                <?= $escape($formatTanggal($kegiatan['tanggal_kegiatan'])) ?>
                <?php if (!empty($kegiatan['tanggal_selesai']) && $kegiatan['tanggal_selesai'] !== $kegiatan['tanggal_kegiatan']): ?>
                    s/d <?= $escape($formatTanggal($kegiatan['tanggal_selesai'])) ?>
                <?php endif; ?>
                <?= !empty($kegiatan['waktu']) ? ', ' . $escape($kegiatan['waktu']) : '' ?>
            </td>
        </tr>
        <tr><td>Lokasi</td><td>:</td><td><?= $escape($kegiatan['lokasi']) ?></td></tr>
        <tr><td>Kategori</td><td>:</td><td><?= $escape($kegiatan['kategori_kegiatan_nama'] ?: 'Belum diklasifikasikan') ?></td></tr>
        <tr><td>Jenis Kegiatan</td><td>:</td><td><?= $escape($kegiatan['jenis_kegiatan'] ?: '-') ?></td></tr>
        <tr><td>Peserta</td><td>:</td><td><?= $escape($kegiatan['peserta'] ?: '-') ?></td></tr>
        <tr><td>Penginput</td><td>:</td><td><?= $escape($kegiatan['creator_nama']) ?></td></tr>
    </table>

    <section class="section">
        <div class="section-title">Uraian Hasil</div>
        <div class="writing-lines"><div></div><div></div><div></div></div>
    </section>
    <section class="section">
        <div class="section-title">Kendala</div>
        <div class="writing-lines"><div></div><div></div><div></div></div>
    </section>

    <div class="signature">
        Banjarmasin, ____________________<br>
        Yang membuat berita acara,
        <div class="signature-space"></div>
        <div class="signature-line">&nbsp;</div>
        Nama terang
    </div>
</main>
</body>
</html>
