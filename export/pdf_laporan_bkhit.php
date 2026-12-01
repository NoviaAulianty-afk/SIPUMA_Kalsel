<?php
// export/pdf_laporan_bkhit.php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
requireLogin();

$month = (int)($_GET['month'] ?? date('n'));
$year  = (int)($_GET['year']  ?? date('Y'));
if ($month < 1 || $month > 12) $month = date('n');
$monthName = MONTHS_ID[$month];

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../includes/pdf_image_helpers.php';

$pdo = getDB();
ensurePublicationImageColumns($pdo);

function getBestLink(array $row): string {
    foreach (['link_ig', 'link_fb', 'link_website', 'link_tiktok', 'link_youtube'] as $field) {
        $link = trim((string)($row[$field] ?? ''));
        if ($link !== '') return $link;
    }
    return '';
}

// --- Ambil semua data ---
$stA = $pdo->prepare("SELECT * FROM jumlah_rilis WHERE MONTH(tanggal_rilis)=? AND YEAR(tanggal_rilis)=? ORDER BY tanggal_rilis ASC, id ASC");
$stA->execute([$month,$year]); $dataA=$stA->fetchAll();

$stB = $pdo->prepare("SELECT * FROM rekap_pemberitaan WHERE MONTH(waktu_unggah)=? AND YEAR(waktu_unggah)=? ORDER BY waktu_unggah ASC, id ASC");
$stB->execute([$month,$year]); $dataB=$stB->fetchAll();
foreach ($dataB as &$row) $row['jenis_publikasi_bkhit'] = 'Berita';
unset($row);

$stBUcapan = $pdo->prepare("SELECT judul_konten AS judul_berita, waktu_unggah, link_ig, link_fb, link_tiktok, bukti_gambar FROM ucapan WHERE MONTH(waktu_unggah)=? AND YEAR(waktu_unggah)=? ORDER BY waktu_unggah ASC, id ASC");
$stBUcapan->execute([$month,$year]); $dataBUcapan=$stBUcapan->fetchAll();
foreach ($dataBUcapan as &$row) $row['jenis_publikasi_bkhit'] = 'Ucapan Selamat dan Hari Besar';
unset($row);

ensureProdukKehumasanYouTubeColumn($pdo);
$stBKehumasan = $pdo->prepare("SELECT judul_kegiatan AS judul_berita, waktu AS waktu_unggah, link_ig, link_fb, link_tiktok, link_youtube, hasil_kegiatan_foto AS bukti_gambar FROM produk_kehumasan WHERE MONTH(waktu)=? AND YEAR(waktu)=? ORDER BY waktu ASC, id ASC");
$stBKehumasan->execute([$month,$year]); $dataBKehumasan=$stBKehumasan->fetchAll();
foreach ($dataBKehumasan as &$row) $row['jenis_publikasi_bkhit'] = 'Produk Kehumasan';
unset($row);

$dataB = array_merge($dataB, $dataBUcapan, $dataBKehumasan);
$dataB = array_values(array_filter($dataB, static fn(array $row): bool => getBestLink($row) !== ''));
usort($dataB, static function (array $a, array $b): int {
    return strcmp($a['waktu_unggah'], $b['waktu_unggah'])
        ?: strcmp($a['jenis_publikasi_bkhit'], $b['jenis_publikasi_bkhit']);
});

$stC = $pdo->prepare("SELECT * FROM media_monitoring WHERE jenis_publikasi IN ('televisi','youtube') AND NOT (jenis_publikasi='youtube' AND jenis_media='nasional') AND MONTH(waktu_unggah)=? AND YEAR(waktu_unggah)=? ORDER BY waktu_unggah ASC, id ASC");
$stC->execute([$month,$year]); $dataC=$stC->fetchAll();

$stD = $pdo->prepare("SELECT * FROM media_monitoring WHERE jenis_publikasi='youtube' AND jenis_media='nasional' AND MONTH(waktu_unggah)=? AND YEAR(waktu_unggah)=? ORDER BY waktu_unggah ASC, id ASC");
$stD->execute([$month,$year]); $dataDMon=$stD->fetchAll();
foreach ($dataDMon as &$r) { $r['_judul']=$r['judul_berita']; $r['_waktu']=$r['waktu_unggah']; $r['_link']=$r['bukti_link']??''; $r['_source']='monitoring'; }
unset($r);
ensureProdukKehumasanYouTubeColumn($pdo);
$stDK = $pdo->prepare("SELECT id, judul_kegiatan, waktu, link_youtube FROM produk_kehumasan WHERE link_youtube IS NOT NULL AND link_youtube != '' AND MONTH(waktu)=? AND YEAR(waktu)=? ORDER BY waktu ASC, id ASC");
$stDK->execute([$month,$year]); $dataDKeh=$stDK->fetchAll();
foreach ($dataDKeh as &$r) { $r['_judul']=$r['judul_kegiatan']; $r['_waktu']=$r['waktu']; $r['_link']=$r['link_youtube']; $r['_source']='kehumasan'; }
unset($r);
$dataD = array_merge($dataDMon, $dataDKeh);
usort($dataD, static fn($a,$b) => strcmp($a['_waktu'],$b['_waktu']) ?: ($a['id']<=>$b['id']));

$stE = $pdo->prepare("SELECT * FROM media_monitoring WHERE jenis_publikasi='cetak' AND MONTH(waktu_unggah)=? AND YEAR(waktu_unggah)=? ORDER BY waktu_unggah ASC, id ASC");
$stE->execute([$month,$year]); $dataE=$stE->fetchAll();

$stF = $pdo->prepare("SELECT * FROM media_monitoring WHERE jenis_media='nasional' AND jenis_publikasi='online' AND MONTH(waktu_unggah)=? AND YEAR(waktu_unggah)=? ORDER BY waktu_unggah ASC, id ASC");
$stF->execute([$month,$year]); $dataF=$stF->fetchAll();

$stG = $pdo->prepare("SELECT * FROM media_monitoring WHERE jenis_media='lokal' AND jenis_publikasi='online' AND MONTH(waktu_unggah)=? AND YEAR(waktu_unggah)=? ORDER BY waktu_unggah ASC, id ASC");
$stG->execute([$month,$year]); $dataG=$stG->fetchAll();

$stH = $pdo->prepare("SELECT * FROM media_monitoring WHERE jenis_media='radio' AND MONTH(waktu_unggah)=? AND YEAR(waktu_unggah)=? ORDER BY waktu_unggah ASC, id ASC");
$stH->execute([$month,$year]); $dataH=$stH->fetchAll();

$stI = $pdo->prepare("SELECT * FROM luar_ruangan WHERE bulan=? AND tahun=? ORDER BY jenis,id");
$stI->execute([$month,$year]); $dataI=$stI->fetchAll();

$jenisLuarLabels = [
    'billboard'          => 'Billboard / Baliho / Videotron',
    'spanduk'            => 'Spanduk',
    'banner'             => 'Banner (Roll Banner/X Banner) / Banner Elektronik di TV Ruang Publik',
    'poster'             => 'Poster / Leaflet',
    'iklan_transportasi' => 'Iklan di Transportasi Umum',
];

$luarGrouped = [];
foreach ($dataI as $lr) { $luarGrouped[$lr['jenis']][] = $lr; }

// --- TCPDF ---
define('K_TCPDF_CALLS_IN_HTML', true);

$pdf = new TCPDF('L', PDF_UNIT, 'A4', true, 'UTF-8', false);
$pdf->SetCreator(APP_NAME);
$pdf->SetAuthor(APP_INSTANSI);
$pdf->SetTitle("Laporan Publikasi BKHIT Kalsel - $monthName $year");
$pdf->SetSubject('Laporan Publikasi');
$pdf->setPrintHeader(false);
$pdf->setPrintFooter(false);
$pdf->SetDefaultMonospacedFont(PDF_FONT_MONOSPACED);
$pdf->SetMargins(10, 10, 10);
$pdf->SetAutoPageBreak(true, 10);
$pdf->AddPage();
$pdf->SetFont('helvetica', '', 9);

// ---- Helper: render simple table ----
function renderTable(TCPDF $pdf, array $headers, array $rows, string $title, string $letter, string $emptyMsg = 'Belum ada data.', array $imagePathsByRow = [], int $imageColumnIndex = -1): void {
    $colWidths = [];
    $totalWidth = $pdf->getPageWidth() - $pdf->getMargins()['left'] - $pdf->getMargins()['right'];
    $n = count($headers);
    // Try to distribute widths
    $noWidth = max(8, $totalWidth * 0.04);
    $rest = ($totalWidth - $noWidth) / ($n - 1);
    $colWidths = array_fill(0, $n, $rest);
    $colWidths[0] = $noWidth;

    // Section header
    $pdf->SetFont('helvetica', 'B', 10);
    $pdf->SetFillColor(240, 240, 240);
    $pdf->Cell($totalWidth, 7, "$letter. $title", 'B', 1, 'L', false);
    $pdf->SetFont('helvetica', 'B', 8);

    // Column headers
    $pdf->SetFillColor(13, 110, 253);
    $pdf->SetTextColor(255, 255, 255);
    foreach ($headers as $i => $h) {
        $pdf->Cell($colWidths[$i], 7, $h, 1, 0, 'C', true);
    }
    $pdf->Ln();
    $pdf->SetTextColor(0, 0, 0);
    $pdf->SetFont('helvetica', '', 8);

    if (empty($rows)) {
        $pdf->Cell($totalWidth, 6, $emptyMsg, 1, 1, 'C');
        $pdf->Ln(3);
        return;
    }

    $fill = false;
    foreach ($rows as $i => $row) {
        $pdf->SetFillColor($fill ? 248 : 255, $fill ? 249 : 255, $fill ? 250 : 255);
        $image = $imageColumnIndex >= 0
            ? getPdfImageLayout($imagePathsByRow[$i] ?? null, $colWidths[$imageColumnIndex] - 4, 30)
            : null;
        if ($imagePathsByRow && $imageColumnIndex >= 0) {
            if (isset($imagePathsByRow[$i]) && !$image && trim((string)$row[$imageColumnIndex]) === '') {
                $row[$imageColumnIndex] = '[Gambar tidak tersedia]';
            }
            $rowHeight = 6;
            foreach ($row as $j => $value) {
                $rowHeight = max($rowHeight, $pdf->getStringHeight($colWidths[$j], (string)$value));
            }
            if ($image) $rowHeight = max($rowHeight, $image['height'] + 2);

            $rowY = $pdf->GetY();
            $leftMargin = $pdf->getMargins()['left'];
            if ($rowY + $rowHeight > $pdf->getPageHeight() - $pdf->getMargins()['bottom']) {
                $pdf->AddPage();
                $rowY = $pdf->GetY();
            }
            $cellX = $leftMargin;
            foreach ($row as $j => $value) {
                $pdf->MultiCell($colWidths[$j], $rowHeight, (string)$value, 1, $j === 0 ? 'C' : 'L', $fill, 0,
                    $cellX, $rowY, true, 0, false, true, $rowHeight, 'M', true);
                $cellX += $colWidths[$j];
            }
            if ($image) {
                placePdfImage($pdf, $image, $leftMargin + array_sum(array_slice($colWidths, 0, $imageColumnIndex)), $rowY,
                    $colWidths[$imageColumnIndex], $rowHeight);
            }
            $pdf->SetXY($leftMargin, $rowY + $rowHeight);
            $fill = !$fill;
            continue;
        }
        foreach ($row as $j => $val) {
            $pdf->MultiCell($colWidths[$j], 6, $val, 1, $j === 0 ? 'C' : 'L', $fill, 0);
        }
        $pdf->Ln();
        $fill = !$fill;
    }
    $pdf->Ln(4);
}

// ---- Header Laporan ----
$pdf->SetFont('helvetica', 'B', 13);
$pdf->Cell(0, 8, strtoupper(APP_INSTANSI), 0, 1, 'C');
$pdf->SetFont('helvetica', 'B', 11);
$pdf->Cell(0, 7, "LAPORAN PUBLIKASI BKHIT KALSEL", 0, 1, 'C');
$pdf->SetFont('helvetica', '', 10);
$pdf->Cell(0, 6, "Periode: $monthName $year", 0, 1, 'C');
$pdf->Ln(5);
$pdf->SetLineWidth(0.5);
$pdf->Line($pdf->getX(), $pdf->getY(), $pdf->getPageWidth() - $pdf->getMargins()['right'], $pdf->getY());
$pdf->Ln(5);

// A
$rowsA = array_map(fn($i,$r) => [$i+1, $r['nomor_rilis'], $r['judul']], array_keys($dataA), $dataA);
renderTable($pdf, ['No','Nomor Rilis','Judul'], $rowsA, 'Berita Rilis', 'A');

// B
$imagesB = [];
$rowsB = array_map(function ($i, $r) use (&$imagesB) {
    $hasImage = !empty($r['bukti_gambar']);
    if ($hasImage) $imagesB[$i] = $r['bukti_gambar'];
    return [$i + 1, $hasImage ? '' : '-', $r['judul_berita'],
        date('d/m/Y', strtotime($r['waktu_unggah'])), getBestLink($r) ?: '(tidak ada link)'];
}, array_keys($dataB), $dataB);
renderTable($pdf, ['No','Gambar','Judul','Waktu','Link Utama'], $rowsB, 'Jumlah Publikasi di Media Sosial', 'B', 'Belum ada data.', $imagesB, 1);

// C
$imagesC = [];
$rowsC = array_map(function ($i, $r) use (&$imagesC) {
    $hasImage = ($r['bukti_type'] ?? '') === 'gambar' && !empty($r['bukti_gambar']);
    if ($hasImage) $imagesC[$i] = $r['bukti_gambar'];
    return [$i + 1, $r['judul_berita'], date('d/m/Y', strtotime($r['waktu_unggah'])), ucfirst($r['jenis_publikasi']),
        ($r['bukti_link'] ?? '') ?: ($hasImage ? '' : '-')];
}, array_keys($dataC), $dataC);
renderTable($pdf, ['No','Judul','Waktu','Jenis','Link/Screenshot'], $rowsC, 'Jumlah Publikasi di TV dan Kanal YouTube', 'C', 'Belum ada data.', $imagesC, 4);

// D
$imagesD = [];
$rowsD = array_map(function ($i, $r) use (&$imagesD) {
    $hasImage = ($r['bukti_type'] ?? '') === 'gambar' && !empty($r['bukti_gambar']);
    if ($hasImage) $imagesD[$i] = $r['bukti_gambar'];
    $sumber = $r['_source'] === 'kehumasan' ? '(Prod.Kehumasan)' : '(Monitoring)';
    return [$i + 1, $r['_judul'] . ' ' . $sumber, date('d/m/Y', strtotime($r['_waktu'])),
        ($r['_link'] ?: ($hasImage ? '' : '(tidak ada link)'))];
}, array_keys($dataD), $dataD);
renderTable($pdf, ['No','Judul','Waktu','Link'], $rowsD, 'Jumlah Publikasi UPT (YouTube Karantina)', 'D', 'Belum ada data.', $imagesD, 3);

// E
$imagesE = [];
$rowsE = array_map(function ($i, $r) use (&$imagesE) {
    $hasImage = ($r['bukti_type'] ?? '') === 'gambar' && !empty($r['bukti_gambar']);
    if ($hasImage) $imagesE[$i] = $r['bukti_gambar'];
    return [$i + 1, $r['judul_berita'], date('d/m/Y', strtotime($r['waktu_unggah'])), $hasImage ? '' : '-'];
}, array_keys($dataE), $dataE);
renderTable($pdf, ['No','Judul','Tanggal Terbit','Tangkap Layar'], $rowsE, 'Jumlah Publikasi Media Cetak', 'E', 'Belum ada data.', $imagesE, 3);

// F
$imagesF = [];
$rowsF = array_map(function ($i, $r) use (&$imagesF) {
    $hasImage = ($r['bukti_type'] ?? '') === 'gambar' && !empty($r['bukti_gambar']);
    if ($hasImage) $imagesF[$i] = $r['bukti_gambar'];
    return [$i + 1, $r['judul_berita'], ($r['bukti_link'] ?? '') ?: ($hasImage ? '' : '(tidak ada link)')];
}, array_keys($dataF), $dataF);
renderTable($pdf, ['No','Judul Berita','Link'], $rowsF, 'Publikasi Media Online Nasional', 'F', 'Belum ada data.', $imagesF, 2);

// G
$imagesG = [];
$rowsG = array_map(function ($i, $r) use (&$imagesG) {
    $hasImage = ($r['bukti_type'] ?? '') === 'gambar' && !empty($r['bukti_gambar']);
    if ($hasImage) $imagesG[$i] = $r['bukti_gambar'];
    return [$i + 1, $r['judul_berita'], ($r['bukti_link'] ?? '') ?: ($hasImage ? '' : '(tidak ada link)')];
}, array_keys($dataG), $dataG);
renderTable($pdf, ['No','Judul Berita','Link'], $rowsG, 'Publikasi Media Online Lokal', 'G', 'Belum ada data.', $imagesG, 2);

// H
$imagesH = [];
$rowsH = array_map(function ($i, $r) use (&$imagesH) {
    $hasImage = ($r['bukti_type'] ?? '') === 'gambar' && !empty($r['bukti_gambar']);
    if ($hasImage) $imagesH[$i] = $r['bukti_gambar'];
    return [$i + 1, $r['judul_berita'], ($r['bukti_link'] ?? '') ?: ($hasImage ? '' : '(tidak ada link)')];
}, array_keys($dataH), $dataH);
renderTable($pdf, ['No','Judul Berita','Link'], $rowsH, 'Jumlah Publikasi di Radio', 'H', 'Belum ada data.', $imagesH, 2);

// I: Luar Ruangan
$totalWidth = $pdf->getPageWidth() - $pdf->getMargins()['left'] - $pdf->getMargins()['right'];
$pdf->SetFont('helvetica','B',10);
$pdf->SetFillColor(240,240,240);
$pdf->Cell($totalWidth,7,'I. Jumlah Publikasi / Promosi Luar Ruangan','B',1,'L',false);
$pdf->SetFont('helvetica','B',8);
$pdf->SetFillColor(13,110,253);
$pdf->SetTextColor(255,255,255);
$wNo=8; $wJenis=90; $wTema=130; $wJumlah=22;
$pdf->Cell($wNo,7,'No',1,0,'C',true);
$pdf->Cell($wJenis,7,'Jenis',1,0,'C',true);
$pdf->Cell($wTema,7,'Tema',1,0,'C',true);
$pdf->Cell($wJumlah,7,'Jumlah',1,1,'C',true);
$pdf->SetTextColor(0,0,0);
$pdf->SetFont('helvetica','',8);

if (empty($dataI)) {
    $pdf->Cell($totalWidth,6,'Belum ada data luar ruangan.',1,1,'C');
} else {
    $no=0; $grandTotal=0;
    foreach ($luarGrouped as $jenis=>$items) {
        $subTotal=array_sum(array_column($items,'jumlah'));
        $isFirst=true;
        foreach ($items as $lr) {
            $no++;
            $fill=$no%2===0;
            $pdf->SetFillColor($fill?248:255,$fill?249:255,$fill?250:255);
            $pdf->Cell($wNo,6,$no,1,0,'C',$fill);
            $pdf->Cell($wJenis,6,$isFirst?($jenisLuarLabels[$jenis]??$jenis):'',1,0,'L',$fill);
            $pdf->Cell($wTema,6,$lr['tema'],1,0,'L',$fill);
            $pdf->Cell($wJumlah,6,$lr['jumlah'],1,1,'C',$fill);
            $isFirst=false;
            $grandTotal+=$lr['jumlah'];
        }
        $pdf->SetFillColor(240,240,240);
        $pdf->SetFont('helvetica','B',8);
        $pdf->Cell($wNo+$wJenis+$wTema,5,'Subtotal: '.($jenisLuarLabels[$jenis]??$jenis),1,0,'R',true);
        $pdf->Cell($wJumlah,5,$subTotal,1,1,'C',true);
        $pdf->SetFont('helvetica','',8);
    }
    $pdf->SetFillColor(13,110,253);
    $pdf->SetFont('helvetica','B',8);
    $pdf->SetTextColor(255,255,255);
    $pdf->Cell($wNo+$wJenis+$wTema,6,'TOTAL KESELURUHAN',1,0,'R',true);
    $pdf->Cell($wJumlah,6,$grandTotal,1,1,'C',true);
    $pdf->SetTextColor(0,0,0);
}

// Footer
$pdf->Ln(8);
$pdf->SetFont('helvetica','I',8);
$pdf->Cell(0,5,'Dicetak oleh: '.currentUser()['nama'].' | '.date('d F Y, H:i').' WIB | '.APP_NAME,0,1,'C');

// Output
$filename = "Laporan Publikasi BKHIT Kalsel {$monthName} {$year}.pdf";
$pdf->Output($filename, 'D');
exit;
