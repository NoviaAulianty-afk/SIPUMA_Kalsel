<?php
// export/pdf_laporan_berita.php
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
ensureKomunikasiInternalTanggalColumn($pdo);
ensureInsightAkunMediaSosialTable($pdo);

// Ambil data
$stA = $pdo->prepare("SELECT rp.*, w.nama as wilker_nama, c.nama as cat_nama FROM rekap_pemberitaan rp JOIN wilker w ON w.id=rp.wilker_id JOIN categories c ON c.id=rp.category_id WHERE MONTH(rp.waktu_unggah)=? AND YEAR(rp.waktu_unggah)=? ORDER BY rp.waktu_unggah ASC, rp.id ASC");
$stA->execute([$month,$year]); $dataA=$stA->fetchAll();

$stB = $pdo->prepare("SELECT * FROM ucapan WHERE MONTH(waktu_unggah)=? AND YEAR(waktu_unggah)=? ORDER BY waktu_unggah ASC, id ASC");
$stB->execute([$month,$year]); $dataB=$stB->fetchAll();

$stC = $pdo->prepare("SELECT * FROM produk_kehumasan WHERE MONTH(waktu)=? AND YEAR(waktu)=? ORDER BY waktu ASC, id ASC");
$stC->execute([$month,$year]); $dataC=$stC->fetchAll();

$stD = $pdo->prepare(
    "SELECT * FROM komunikasi_internal
     WHERE MONTH(tanggal_kegiatan)=? AND YEAR(tanggal_kegiatan)=?
     ORDER BY tanggal_kegiatan ASC, id ASC"
);
$stD->execute([$month, $year]);
$dataD = $stD->fetchAll();
$stE = $pdo->prepare(
    "SELECT * FROM insight_akun_media_sosial
     WHERE MONTH(tanggal_kegiatan)=? AND YEAR(tanggal_kegiatan)=?
     ORDER BY tanggal_kegiatan ASC, id ASC"
);
$stE->execute([$month, $year]);
$dataE = $stE->fetchAll();

// TCPDF
$pdf = new TCPDF('L', PDF_UNIT, 'A4', true, 'UTF-8', false);
$pdf->SetCreator(APP_NAME);
$pdf->SetAuthor(APP_INSTANSI);
$pdf->SetTitle("Laporan Publikasi Berita - $monthName $year");
$pdf->setPrintHeader(false);
$pdf->setPrintFooter(false);
$pdf->SetMargins(10, 10, 10);
$pdf->SetAutoPageBreak(true, 10);
$pdf->AddPage();
$pdf->SetFont('helvetica', '', 9);

$totalWidth = $pdf->getPageWidth() - $pdf->getMargins()['left'] - $pdf->getMargins()['right'];

function pdfHeader(TCPDF $pdf, string $title): void {
    $tw = $pdf->getPageWidth() - $pdf->getMargins()['left'] - $pdf->getMargins()['right'];
    $pdf->SetFont('helvetica','B',10);
    $pdf->SetFillColor(240,240,240);
    $pdf->Cell($tw,7,$title,'B',1,'L',false);
}
function pdfColHeader(TCPDF $pdf, array $widths, array $labels): void {
    $pdf->SetFont('helvetica','B',8);
    $pdf->SetFillColor(13,110,253);
    $pdf->SetTextColor(255,255,255);
    foreach ($labels as $i=>$l) { $pdf->Cell($widths[$i],7,$l,1,0,'C',true); }
    $pdf->Ln();
    $pdf->SetTextColor(0,0,0);
    $pdf->SetFont('helvetica','',8);
}

// --- HEADER LAPORAN ---
$pdf->SetFont('helvetica','B',13);
$pdf->Cell(0,8,strtoupper(APP_INSTANSI),0,1,'C');
$pdf->SetFont('helvetica','B',11);
$pdf->Cell(0,7,'LAPORAN PUBLIKASI BERITA',0,1,'C');
$pdf->SetFont('helvetica','',10);
$pdf->Cell(0,6,"Periode: $monthName $year",0,1,'C');
$pdf->Ln(4);
$pdf->Line($pdf->getX(),$pdf->getY(),$pdf->getPageWidth()-$pdf->getMargins()['right'],$pdf->getY());
$pdf->Ln(5);

// ========= A: Rekap Pemberitaan =========
pdfHeader($pdf,'A. REKAP PEMBERITAAN');
$w=[8,80,25,25,25,30,25,30];
pdfColHeader($pdf,$w,['No','Judul Berita','Waktu Unggah','Link IG','Link FB','Link Website','Wilker','Kategori']);
if (!$dataA) {
    $pdf->Cell($totalWidth,6,'Belum ada data.',1,1,'C');
} else {
    foreach ($dataA as $i=>$r) {
        $fill=$i%2===0;
        $pdf->SetFillColor($fill?248:255,$fill?249:255,$fill?250:255);
        $pdf->Cell($w[0],6,$i+1,1,0,'C',$fill);
        $pdf->MultiCell($w[1],6,$r['judul_berita'],1,'L',$fill,0);
        $pdf->Cell($w[2],6,date('d/m/Y',strtotime($r['waktu_unggah'])),1,0,'C',$fill);
        $pdf->Cell($w[3],6,$r['link_ig']?'[link]':'-',1,0,'C',$fill);
        $pdf->Cell($w[4],6,$r['link_fb']?'[link]':'-',1,0,'C',$fill);
        $pdf->Cell($w[5],6,$r['link_website']?'[link]':'-',1,0,'C',$fill);
        $pdf->Cell($w[6],6,$r['wilker_nama'],1,0,'C',$fill);
        $pdf->Cell($w[7],6,$r['cat_nama'],1,1,'C',$fill);
    }
}
$pdf->Ln(4);

// ========= B: Ucapan Selamat =========
pdfHeader($pdf,'B. UCAPAN SELAMAT DAN HARI BESAR');
$wb=[8,120,28,28,28,28];
// Merged header for Media Sosial UPT
$pdf->SetFont('helvetica','B',8);
$pdf->SetFillColor(13,110,253);
$pdf->SetTextColor(255,255,255);
$pdf->Cell($wb[0],7,'No',1,0,'C',true);
$pdf->Cell($wb[1],7,'Judul Konten',1,0,'C',true);
$pdf->Cell($wb[2],7,'Waktu Unggah',1,0,'C',true);
$pdf->Cell($wb[3]+$wb[4]+$wb[5],4,'Media Sosial UPT',1,1,'C',true);
// Sub-header row
$pdf->Cell($wb[0]+$wb[1]+$wb[2],3,'',0,0,'C',true);
$pdf->Cell($wb[3],3,'IG',1,0,'C',true);
$pdf->Cell($wb[4],3,'FB',1,0,'C',true);
$pdf->Cell($wb[5],3,'TikTok',1,1,'C',true);
$pdf->SetTextColor(0,0,0);
$pdf->SetFont('helvetica','',8);
if (!$dataB) {
    $pdf->Cell($totalWidth,6,'Belum ada data.',1,1,'C');
} else {
    foreach ($dataB as $i=>$r) {
        $fill=$i%2===0;
        $pdf->SetFillColor($fill?248:255,$fill?249:255,$fill?250:255);
        $pdf->Cell($wb[0],6,$i+1,1,0,'C',$fill);
        $pdf->MultiCell($wb[1],6,$r['judul_konten'],1,'L',$fill,0);
        $pdf->Cell($wb[2],6,date('d/m/Y',strtotime($r['waktu_unggah'])),1,0,'C',$fill);
        $pdf->Cell($wb[3],6,$r['link_ig']?'[link]':'-',1,0,'C',$fill);
        $pdf->Cell($wb[4],6,$r['link_fb']?'[link]':'-',1,0,'C',$fill);
        $pdf->Cell($wb[5],6,$r['link_tiktok']?'[link]':'-',1,1,'C',$fill);
    }
}
$pdf->Ln(4);

// ========= C: Produk Kehumasan =========
pdfHeader($pdf,'C. PRODUK KEHUMASAN');
$wc=[8,100,25,30,25,25,25];
$pdf->SetFont('helvetica','B',8);
$pdf->SetFillColor(13,110,253);
$pdf->SetTextColor(255,255,255);
$pdf->Cell($wc[0],7,'No',1,0,'C',true);
$pdf->Cell($wc[1],7,'Judul Kegiatan',1,0,'C',true);
$pdf->Cell($wc[2],7,'Waktu',1,0,'C',true);
$pdf->Cell($wc[3],7,'Hasil Kegiatan',1,0,'C',true);
$pdf->Cell($wc[4]+$wc[5]+$wc[6],4,'Media Sosial UPT',1,1,'C',true);
$pdf->Cell($wc[0]+$wc[1]+$wc[2]+$wc[3],3,'',0,0,'C',true);
$pdf->Cell($wc[4],3,'IG',1,0,'C',true);
$pdf->Cell($wc[5],3,'FB',1,0,'C',true);
$pdf->Cell($wc[6],3,'TikTok',1,1,'C',true);
$pdf->SetTextColor(0,0,0);
$pdf->SetFont('helvetica','',8);
if (!$dataC) {
    $pdf->Cell($totalWidth,6,'Belum ada data.',1,1,'C');
} else {
    foreach ($dataC as $i=>$r) {
        $fill=$i%2===0;
        $pdf->SetFillColor($fill?248:255,$fill?249:255,$fill?250:255);
        $image = getPdfImageLayout($r['hasil_kegiatan_foto'], $wc[3] - 4, 32);
        $values = [
            $i + 1,
            $r['judul_kegiatan'],
            date('d/m/Y', strtotime($r['waktu'])),
            $image ? '' : ($r['hasil_kegiatan_foto'] ? '[Foto tidak tersedia]' : '-'),
            $r['link_ig'] ? '[link]' : '-',
            $r['link_fb'] ? '[link]' : '-',
            $r['link_tiktok'] ? '[link]' : '-',
        ];
        $rowHeight = max(6, $pdf->getStringHeight($wc[1], $r['judul_kegiatan']));
        if ($image) $rowHeight = max($rowHeight, $image['height'] + 2);

        $rowY = $pdf->GetY();
        $leftMargin = $pdf->getMargins()['left'];
        if ($rowY + $rowHeight > $pdf->getPageHeight() - $pdf->getMargins()['bottom']) {
            $pdf->AddPage();
            $rowY = $pdf->GetY();
        }
        $cellX = $leftMargin;
        foreach ($values as $column => $value) {
            $align = in_array($column, [0, 2, 3, 4, 5, 6], true) ? 'C' : 'L';
            $pdf->MultiCell($wc[$column], $rowHeight, (string)$value, 1, $align, $fill, 0,
                $cellX, $rowY, true, 0, false, true, $rowHeight, 'M', true);
            $cellX += $wc[$column];
        }
        if ($image) placePdfImage($pdf, $image, $leftMargin + $wc[0] + $wc[1] + $wc[2], $rowY, $wc[3], $rowHeight);
        $pdf->SetXY($leftMargin, $rowY + $rowHeight);
    }
}
$pdf->Ln(4);

// ========= D: Komunikasi Internal =========
pdfHeader($pdf,'D. PRODUK KOMUNIKASI INTERNAL');
$wd=[8,180,20,60];
pdfColHeader($pdf,$wd,['No','Judul Kegiatan','Jumlah','Link Hasil Kegiatan']);
if (!$dataD) {
    $pdf->Cell($totalWidth,6,'Belum ada data.',1,1,'C');
} else {
    foreach ($dataD as $i=>$r) {
        $fill=$i%2===0;
        $pdf->SetFillColor($fill?248:255,$fill?249:255,$fill?250:255);
        $pdf->Cell($wd[0],6,$i+1,1,0,'C',$fill);
        $pdf->MultiCell($wd[1],6,$r['judul_kegiatan'],1,'L',$fill,0);
        $pdf->Cell($wd[2],6,(int)$r['jumlah'] === 0 ? '-' : (int)$r['jumlah'],1,0,'C',$fill);
        $pdf->Cell($wd[3],6,$r['link_hasil_kegiatan']?'[link tersedia]':'-',1,1,'C',$fill);
    }
}

$pdf->Ln(4);
pdfHeader($pdf,'E. INSIGHT AKUN MEDIA SOSIAL');
$we=[8,90,25,145];
pdfColHeader($pdf,$we,['No','Platform','Jumlah','Hasil Kegiatan']);
if (!$dataE) {
    $pdf->Cell($totalWidth,6,'Belum ada data.',1,1,'C');
} else {
    foreach ($dataE as $i=>$r) {
        $fill=$i%2===0;
        $pdf->SetFillColor($fill?248:255,$fill?249:255,$fill?250:255);
        $pdf->Cell($we[0],6,$i+1,1,0,'C',$fill);
        $pdf->Cell($we[1],6,$r['platform'],1,0,'L',$fill);
        $pdf->Cell($we[2],6,(int)$r['jumlah'] === 0 ? '-' : (int)$r['jumlah'],1,0,'C',$fill);
        $pdf->Cell($we[3],6,$r['link_hasil_kegiatan'] ? '[link tersedia]' : '-',1,1,'C',$fill);
    }
}

$pdf->Ln(8);
$pdf->SetFont('helvetica','I',8);
$pdf->Cell(0,5,'Dicetak oleh: '.currentUser()['nama'].' | '.date('d F Y, H:i').' WIB | '.APP_NAME,0,1,'C');

$filename = "Laporan_Publikasi_Berita_{$monthName}_{$year}.pdf";
$pdf->Output($filename,'D');
exit;
