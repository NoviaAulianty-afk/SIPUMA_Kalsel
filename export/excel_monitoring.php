<?php
// export/excel_monitoring.php — v3: rata per seksi, Times New Roman
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
requireLogin();

$month    = (int)($_GET['month'] ?? date('n'));
$monthEnd = (int)($_GET['month_end'] ?? $month);
$year     = (int)($_GET['year']  ?? date('Y'));
$reportType = $_GET['report'] ?? 'berita';
$reportTitle = $reportType === 'monitoring' ? 'Laporan Monitoring' : 'Laporan Publikasi';
if ($month < 1 || $month > 12) $month = date('n');
if ($monthEnd < 1 || $monthEnd > 12) $monthEnd = $month;
if ($monthEnd < $month) { $tmp = $month; $month = $monthEnd; $monthEnd = $tmp; }
$monthName = ($month === $monthEnd) ? MONTHS_ID[$month] : (MONTHS_ID[$month] . ' - ' . MONTHS_ID[$monthEnd]);

require_once __DIR__ . '/../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Color;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;

$pdo = getDB();
ensureKomunikasiInternalTanggalColumn($pdo);
ensureInsightAkunMediaSosialTable($pdo);

// ── Fetch data ──────────────────────────────────────────────────────
$dataBerita = $pdo->prepare(
    "SELECT rp.*, w.nama as wilker_nama, c.nama as category_nama
     FROM rekap_pemberitaan rp
     JOIN wilker w ON w.id=rp.wilker_id
     JOIN categories c ON c.id=rp.category_id
     WHERE MONTH(rp.waktu_unggah) BETWEEN ? AND ? AND YEAR(rp.waktu_unggah)=?
     ORDER BY rp.waktu_unggah ASC, rp.id ASC"
);
$dataBerita->execute([$month, $monthEnd, $year]);
$dataBerita = $dataBerita->fetchAll();

$dataUcapan = $pdo->prepare(
    "SELECT * FROM ucapan WHERE MONTH(waktu_unggah) BETWEEN ? AND ? AND YEAR(waktu_unggah)=? ORDER BY waktu_unggah ASC, id ASC"
);
$dataUcapan->execute([$month, $monthEnd, $year]);
$dataUcapan = $dataUcapan->fetchAll();

$dataKehumasan = $pdo->prepare(
    "SELECT * FROM produk_kehumasan WHERE MONTH(waktu) BETWEEN ? AND ? AND YEAR(waktu)=? ORDER BY waktu ASC, id ASC"
);
$dataKehumasan->execute([$month, $monthEnd, $year]);
$dataKehumasan = $dataKehumasan->fetchAll();

$dataInternal = $pdo->prepare(
    "SELECT * FROM komunikasi_internal
     WHERE MONTH(tanggal_kegiatan) BETWEEN ? AND ? AND YEAR(tanggal_kegiatan)=?
     ORDER BY tanggal_kegiatan ASC, id ASC"
);
$dataInternal->execute([$month, $monthEnd, $year]);
$dataInternal = $dataInternal->fetchAll();
$dataInsightMedsos = $pdo->prepare(
    "SELECT * FROM insight_akun_media_sosial
     WHERE MONTH(tanggal_kegiatan) BETWEEN ? AND ? AND YEAR(tanggal_kegiatan)=?
     ORDER BY tanggal_kegiatan ASC, id ASC"
);
$dataInsightMedsos->execute([$month, $monthEnd, $year]);
$dataInsightMedsos = $dataInsightMedsos->fetchAll();

$dataMonitoring = $pdo->prepare(
    "SELECT mm.*, COALESCE(u.nama, 'Pengguna dihapus') as creator FROM media_monitoring mm
     LEFT JOIN users u ON u.id=mm.created_by
     WHERE MONTH(mm.waktu_unggah) BETWEEN ? AND ? AND YEAR(mm.waktu_unggah)=? ORDER BY mm.waktu_unggah ASC, mm.id ASC"
);
$dataMonitoring->execute([$month, $monthEnd, $year]);
$dataMonitoring = $dataMonitoring->fetchAll();

$dataAnalisis = $pdo->prepare(
    "SELECT ai.*, COALESCE(u.nama, 'Pengguna dihapus') as creator FROM analisis_isu ai
     LEFT JOIN users u ON u.id=ai.created_by
     WHERE MONTH(ai.waktu_unggah) BETWEEN ? AND ? AND YEAR(ai.waktu_unggah)=? ORDER BY ai.waktu_unggah ASC, ai.id ASC"
);
$dataAnalisis->execute([$month, $monthEnd, $year]);
$dataAnalisis = $dataAnalisis->fetchAll();

$jenisMedLabel = ['internasional'=>'Internasional','nasional'=>'Nasional','lokal'=>'Lokal','radio'=>'Radio'];
$jenisPubLabel = ['online'=>'Online / Media Online','cetak'=>'Cetak / Media Cetak','radio'=>'Radio','televisi'=>'TV / Siaran Televisi','youtube'=>'YouTube'];

// ── Style builder helpers ───────────────────────────────────────────

// Font default: Times New Roman 11
$FONT = 'Times New Roman';
$SIZE_CONTENT = 11;
$SIZE_HEADER  = 11;
$SIZE_TITLE   = 12;

/**
 * Buat style untuk baris judul seksi (bold, warna bg, teks putih)
 * Lebar = jumlah kolom seksi (bukan seluruh sheet)
 */
function styleSectionTitle(string $bgHex, string $font, int $size): array {
    return [
        'font'      => ['name' => $font, 'bold' => true, 'size' => $size, 'color' => ['rgb' => 'FFFFFF']],
        'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $bgHex]],
        'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT,
                        'vertical'   => Alignment::VERTICAL_CENTER,
                        'indent'     => 1],
        'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_MEDIUM,
                                         'color'       => ['rgb' => '7F8C99']]]
    ];
}

/**
 * Buat style header kolom (bold, bg gelap, teks putih, tengah)
 */
function styleColHeader(string $bgHex, string $font, int $size): array {
    return [
        'font'      => ['name' => $font, 'bold' => true, 'size' => $size, 'color' => ['rgb' => 'FFFFFF']],
        'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $bgHex]],
        'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER,
                        'vertical'   => Alignment::VERTICAL_CENTER,
                        'wrapText'   => true],
        'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_MEDIUM,
                                         'color'       => ['rgb' => '7F8C99']]],
    ];
}

/**
 * Style baris data: Times New Roman, tidak bold, zebra
 */
function styleDataRow(bool $even, string $font, int $size): array {
    $bg = $even ? 'F8FAFC' : 'FFFFFF';
    return [
        'font'      => ['name' => $font, 'bold' => false, 'size' => $size],
        'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $bg]],
        'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_MEDIUM,
                                         'color'       => ['rgb' => '7F8C99']]],
        'alignment' => ['vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
    ];
}

/**
 * Tulis baris kosong: setiap kolom diisi '-' masing-masing (tidak di-merge)
 */
function writeEmpty($sheet, int $row, int $totalCols, string $font, int $size): void {
    $emptyStyle = [
        'font'      => ['name' => $font, 'bold' => false, 'size' => $size,
                        'italic' => true, 'color' => ['rgb' => '9CA3AF']],
        'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F9FAFB']],
        'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER,
                        'vertical'   => Alignment::VERTICAL_CENTER],
        'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_MEDIUM,
                                         'color'       => ['rgb' => '7F8C99']]],
    ];
    for ($c = 1; $c <= $totalCols; $c++) {
        $cell = Coordinate::stringFromColumnIndex($c) . $row;
        $sheet->setCellValue($cell, '-');
        $sheet->getStyle($cell)->applyFromArray($emptyStyle);
    }
    $sheet->getRowDimension($row)->setRowHeight(18);
}

/**
 * Set lebar kolom dari array [col_index_1based => width, ...]
 */
function setColWidths($sheet, array $widths): void {
    foreach ($widths as $i => $w) {
        $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($i))->setWidth($w);
    }
}

/**
 * Tulis hyperlink
 */
function xlLink($sheet, string $cell, ?string $url, string $font, int $size): void {
    if ($url) {
        [$column] = Coordinate::coordinateFromString($cell);
        $columnWidth = $sheet->getColumnDimension($column)->getWidth();
        $charactersPerLine = max(12, (int)floor($columnWidth * 0.9));
        $displayLines = [];
        $urlLength = mb_strlen($url, 'UTF-8');
        for ($offset = 0; $offset < $urlLength; $offset += $charactersPerLine) {
            $displayLines[] = mb_substr($url, $offset, $charactersPerLine, 'UTF-8');
        }
        $sheet->setCellValue($cell, implode("\n", $displayLines));
        $sheet->getCell($cell)->getHyperlink()->setUrl($url);
        $sheet->getStyle($cell)->applyFromArray([
            'font' => ['name' => $font, 'bold' => false, 'size' => $size,
                       'color' => ['rgb' => '2563EB'], 'underline' => true],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_LEFT,
                'vertical' => Alignment::VERTICAL_TOP,
                'wrapText' => true,
            ],
        ]);
    } else {
        $sheet->setCellValue($cell, '-');
        $sheet->getStyle($cell)->getFont()->setName($font)->setSize($size);
        $sheet->getStyle($cell)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
    }
}

function setWrappedRowHeight($sheet, int $row, array $textColumns, array $linkColumns = [], int $minimumHeight = 18): void {
    $lineCount = 1;
    foreach ($textColumns as $column) {
        $cell = $column . $row;
        $width = $sheet->getColumnDimension($column)->getWidth();
        $charactersPerLine = max(10, (int)floor($width * 0.85));
        $text = (string)$sheet->getCell($cell)->getValue();
        foreach (explode("\n", $text) as $line) {
            $lineCount += max(0, (int)ceil(mb_strlen($line, 'UTF-8') / $charactersPerLine) - 1);
        }
    }

    foreach ($linkColumns as $column) {
        $cell = $column . $row;
        if (!$sheet->getCell($cell)->getHyperlink()->getUrl()) continue;
        $text = (string)$sheet->getCell($cell)->getValue();
        $lineCount = max($lineCount, substr_count($text, "\n") + 1);
    }

    $sheet->getRowDimension($row)->setRowHeight(max($minimumHeight, $lineCount * 15));
}

function embedUploadedImage($sheet, string $cell, ?string $relativePath, int $rowHeight = 100): bool {
    if (!$relativePath) return false;

    $uploadRoot = realpath(UPLOAD_PATH);
    $imagePath = realpath(UPLOAD_PATH . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $relativePath));
    if (!$uploadRoot || !$imagePath || !str_starts_with($imagePath, $uploadRoot . DIRECTORY_SEPARATOR)) {
        $sheet->setCellValue($cell, '[Gambar tidak ditemukan]');
        return false;
    }

    $imageInfo = @getimagesize($imagePath);
    if (!$imageInfo || !in_array($imageInfo[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_GIF], true)) {
        $sheet->setCellValue($cell, '[Format gambar tidak didukung]');
        return false;
    }

    $isPortrait = $imageInfo[1] > $imageInfo[0];
    if ($isPortrait) {
        $imageWidth = 120;
        $imageHeight = 150;
        $rowHeight = max($rowHeight, 115);
    } else {
        $maxWidth = 180;
        $maxHeight = 125;
        $scale = min($maxWidth / $imageInfo[0], $maxHeight / $imageInfo[1]);
        $imageWidth = (int)round($imageInfo[0] * $scale);
        $imageHeight = (int)round($imageInfo[1] * $scale);
    }
    $row = (int)preg_replace('/^[A-Z]+/', '', $cell);
    $column = preg_replace('/[0-9]+$/', '', $cell);
    $sheet->getRowDimension($row)->setRowHeight(max($rowHeight, $sheet->getRowDimension($row)->getRowHeight()));
    $columnWidth = $sheet->getColumnDimension($column)->getWidth();
    $columnPixels = (int)floor($columnWidth * 7 + 5);
    $rowPixels = (int)floor($sheet->getRowDimension($row)->getRowHeight() * 4 / 3);

    $drawing = new Drawing();
    $drawing->setName('Foto');
    $drawing->setDescription('Foto hasil kegiatan');
    $drawing->setPath($imagePath);
    $drawing->setCoordinates($cell);
    if ($isPortrait) {
        $drawing->setResizeProportional(false);
    }
    $drawing->setWidth($imageWidth);
    $drawing->setHeight($imageHeight);
    $drawing->setOffsetX(max(0, (int)floor(($columnPixels - $imageWidth) / 2)));
    $drawing->setOffsetY(max(0, (int)floor(($rowPixels - $imageHeight) / 2)));
    $drawing->setWorksheet($sheet);
    $sheet->getStyle($cell)->getAlignment()
        ->setHorizontal(Alignment::HORIZONTAL_CENTER)
        ->setVertical(Alignment::VERTICAL_CENTER);
    return true;
}

// ── Buat Spreadsheet ───────────────────────────────────────────────
$spreadsheet = new Spreadsheet();
$spreadsheet->getProperties()
    ->setCreator(APP_NAME)
    ->setTitle("Publikasi $monthName $year")
    ->setCompany(APP_INSTANSI);

// ═══════════════════════════════════════════════════════════════════
// SHEET 1 — nama bulan (Pemberitaan, Ucapan, Kehumasan, Internal)
// ═══════════════════════════════════════════════════════════════════
$s1 = $spreadsheet->getActiveSheet();
$s1->setTitle(mb_substr($monthName, 0, 31));

// Judul utama sheet — 8 kolom (lebar terpanjang di sheet ini)
$SHEET1_MAX = 8; // A–H
$maxColStr1 = Coordinate::stringFromColumnIndex($SHEET1_MAX);

$s1->mergeCells("A1:{$maxColStr1}1");
$s1->setCellValue('A1', strtoupper(APP_INSTANSI));
$s1->getStyle("A1:{$maxColStr1}1")->applyFromArray([
    'font'      => ['name' => $FONT, 'bold' => true, 'size' => 13],
    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
    'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F8FAFC']],
]);
$s1->mergeCells("A2:{$maxColStr1}2");
$s1->setCellValue('A2', "LAPORAN PUBLIKASI BKHIT KALSEL — {$monthName} {$year}");
$s1->getStyle("A2:{$maxColStr1}2")->applyFromArray([
    'font'      => ['name' => $FONT, 'bold' => true, 'size' => 12],
    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
    'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F8FAFC']],
]);
$s1->getRowDimension(1)->setRowHeight(22);
$s1->getRowDimension(2)->setRowHeight(20);

$row = 4;

// ───────────────────────────────────────────────────────────────────
// A. Rekap Pemberitaan — 8 kolom (A–H)
// ───────────────────────────────────────────────────────────────────
$colsA = 8;
$lastA = Coordinate::stringFromColumnIndex($colsA); // H
$bgA   = '1E3A8A'; // dark blue

// Judul seksi — merge A..H
$s1->mergeCells("A{$row}:{$lastA}{$row}");
$s1->setCellValue("A{$row}", "  A.  Rekap Pemberitaan — {$monthName} {$year}");
$s1->getStyle("A{$row}:{$lastA}{$row}")->applyFromArray(styleSectionTitle($bgA, $FONT, $SIZE_TITLE));
$s1->getRowDimension($row)->setRowHeight(22);
$row++;

// Header kolom — sama lebarnya (A–H)
$hA = ['No', 'Judul Berita', 'Waktu Unggah', 'Link IG', 'Link FB', 'Link Website', 'Wilker', 'Kategori'];
foreach ($hA as $i => $h) {
    $s1->setCellValue(Coordinate::stringFromColumnIndex($i+1) . $row, $h);
}
$s1->getStyle("A{$row}:{$lastA}{$row}")->applyFromArray(styleColHeader($bgA, $FONT, $SIZE_HEADER));
$s1->getRowDimension($row)->setRowHeight(30);
$row++;

// Set lebar kolom A–H sesuai konten
setColWidths($s1, [1=>5, 2=>50, 3=>18, 4=>28, 5=>35, 6=>35, 7=>20, 8=>22]);

if (empty($dataBerita)) {
    writeEmpty($s1, $row, $colsA, $FONT, $SIZE_CONTENT); $row++;
} else {
    foreach ($dataBerita as $i => $d) {
        // Apply row style FIRST so individual cell alignments aren't overridden
        $s1->getStyle("A{$row}:{$lastA}{$row}")->applyFromArray(styleDataRow($i%2===0, $FONT, $SIZE_CONTENT));
        $s1->setCellValue("A{$row}", $i+1);
        $s1->setCellValue("B{$row}", $d['judul_berita']);
        $s1->setCellValue("C{$row}", date('d F Y', strtotime($d['waktu_unggah'])));
        xlLink($s1, "D{$row}", $d['link_ig']      ?: null, $FONT, $SIZE_CONTENT);
        xlLink($s1, "E{$row}", $d['link_fb']      ?: null, $FONT, $SIZE_CONTENT);
        xlLink($s1, "F{$row}", $d['link_website'] ?: null, $FONT, $SIZE_CONTENT);
        $s1->setCellValue("G{$row}", $d['wilker_nama']);
        $s1->setCellValue("H{$row}", $d['category_nama']);
        $s1->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $s1->getStyle("C{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        setWrappedRowHeight($s1, $row, ['B'], ['D', 'E', 'F']);
        $row++;
    }
}
$row++;

// ───────────────────────────────────────────────────────────────────
// B. Ucapan Selamat & Hari Besar — 6 kolom (A–F)
// ───────────────────────────────────────────────────────────────────
$colsB = 6;
$lastB = Coordinate::stringFromColumnIndex($colsB); // F
$bgB   = '5B21B6'; // purple

$s1->mergeCells("A{$row}:{$lastB}{$row}");
$s1->setCellValue("A{$row}", "  B.  Ucapan Selamat dan Hari Besar — {$monthName} {$year}");
$s1->getStyle("A{$row}:{$lastB}{$row}")->applyFromArray(styleSectionTitle($bgB, $FONT, $SIZE_TITLE));
$s1->getRowDimension($row)->setRowHeight(22);
$row++;

$hB = ['No', 'Judul Konten', 'Waktu Unggah', 'Link IG', 'Link FB', 'Link TikTok'];
foreach ($hB as $i => $h) {
    $s1->setCellValue(Coordinate::stringFromColumnIndex($i+1) . $row, $h);
}
$s1->getStyle("A{$row}:{$lastB}{$row}")->applyFromArray(styleColHeader($bgB, $FONT, $SIZE_HEADER));
$s1->getRowDimension($row)->setRowHeight(30);
$row++;

if (empty($dataUcapan)) {
    writeEmpty($s1, $row, $colsB, $FONT, $SIZE_CONTENT); $row++;
} else {
    foreach ($dataUcapan as $i => $d) {
        $s1->getStyle("A{$row}:{$lastB}{$row}")->applyFromArray(styleDataRow($i%2===0, $FONT, $SIZE_CONTENT));
        $s1->setCellValue("A{$row}", $i+1);
        $s1->setCellValue("B{$row}", $d['judul_konten']);
        $s1->setCellValue("C{$row}", date('d F Y', strtotime($d['waktu_unggah'])));
        xlLink($s1, "D{$row}", $d['link_ig']     ?: null, $FONT, $SIZE_CONTENT);
        xlLink($s1, "E{$row}", $d['link_fb']     ?: null, $FONT, $SIZE_CONTENT);
        xlLink($s1, "F{$row}", $d['link_tiktok'] ?: null, $FONT, $SIZE_CONTENT);
        $s1->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $s1->getStyle("C{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        setWrappedRowHeight($s1, $row, ['B'], ['D', 'E', 'F']);
        $row++;
    }
}
$row++;

// ───────────────────────────────────────────────────────────────────
// C. Produk Kehumasan — 7 kolom (A–G)
// ───────────────────────────────────────────────────────────────────
$colsC = 7;
$lastC = Coordinate::stringFromColumnIndex($colsC); // G
$bgC   = '065F46'; // dark green

$s1->mergeCells("A{$row}:{$lastC}{$row}");
$s1->setCellValue("A{$row}", "  C.  Produk Kehumasan — {$monthName} {$year}");
$s1->getStyle("A{$row}:{$lastC}{$row}")->applyFromArray(styleSectionTitle($bgC, $FONT, $SIZE_TITLE));
$s1->getRowDimension($row)->setRowHeight(22);
$row++;

$hC = ['No', 'Judul Kegiatan', 'Waktu', 'Hasil Kegiatan', 'Link IG', 'Link FB', 'Link TikTok'];
foreach ($hC as $i => $h) {
    $s1->setCellValue(Coordinate::stringFromColumnIndex($i+1) . $row, $h);
}
$s1->getStyle("A{$row}:{$lastC}{$row}")->applyFromArray(styleColHeader($bgC, $FONT, $SIZE_HEADER));
$s1->getRowDimension($row)->setRowHeight(30);
$row++;

if (empty($dataKehumasan)) {
    writeEmpty($s1, $row, $colsC, $FONT, $SIZE_CONTENT); $row++;
} else {
    foreach ($dataKehumasan as $i => $d) {
        $s1->getStyle("A{$row}:{$lastC}{$row}")->applyFromArray(styleDataRow($i%2===0, $FONT, $SIZE_CONTENT));
        $s1->setCellValue("A{$row}", $i+1);
        $s1->setCellValue("B{$row}", $d['judul_kegiatan']);
        $s1->setCellValue("C{$row}", date('d F Y', strtotime($d['waktu'])));
        $fotoTersedia = !empty($d['hasil_kegiatan_foto']);
        if (!$fotoTersedia && empty($d['hasil_kegiatan_foto'])) {
            $s1->setCellValue("D{$row}", '-');
            $s1->getStyle("D{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        }
        xlLink($s1, "E{$row}", $d['link_ig']     ?: null, $FONT, $SIZE_CONTENT);
        xlLink($s1, "F{$row}", $d['link_fb']     ?: null, $FONT, $SIZE_CONTENT);
        xlLink($s1, "G{$row}", $d['link_tiktok'] ?: null, $FONT, $SIZE_CONTENT);
        $s1->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $s1->getStyle("C{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        setWrappedRowHeight($s1, $row, ['B'], ['E', 'F', 'G'], $fotoTersedia ? 100 : 18);
        if ($fotoTersedia) {
            embedUploadedImage($s1, "D{$row}", $d['hasil_kegiatan_foto']);
        }
        $row++;
    }
}
$row++;

// ───────────────────────────────────────────────────────────────────
// D. Komunikasi Internal — 4 kolom (A–D)
// ───────────────────────────────────────────────────────────────────
$colsD = 4;
$lastD = Coordinate::stringFromColumnIndex($colsD); // D
$bgD   = '78350F'; // amber/brown

$s1->mergeCells("A{$row}:{$lastD}{$row}");
$s1->setCellValue("A{$row}", "  D.  Produk Komunikasi Internal — {$monthName} {$year}");
$s1->getStyle("A{$row}:{$lastD}{$row}")->applyFromArray(styleSectionTitle($bgD, $FONT, $SIZE_TITLE));
$s1->getRowDimension($row)->setRowHeight(22);
$row++;

$hD = ['No', 'Judul Kegiatan', 'Jumlah', 'Link Hasil Kegiatan'];
foreach ($hD as $i => $h) {
    $s1->setCellValue(Coordinate::stringFromColumnIndex($i+1) . $row, $h);
}
$s1->getStyle("A{$row}:{$lastD}{$row}")->applyFromArray(styleColHeader($bgD, $FONT, $SIZE_HEADER));
$s1->getRowDimension($row)->setRowHeight(30);
$row++;

if (empty($dataInternal)) {
    writeEmpty($s1, $row, $colsD, $FONT, $SIZE_CONTENT); $row++;
} else {
    foreach ($dataInternal as $i => $d) {
        $s1->getStyle("A{$row}:{$lastD}{$row}")->applyFromArray(styleDataRow($i%2===0, $FONT, $SIZE_CONTENT));
        $s1->setCellValue("A{$row}", $i+1);
        $s1->setCellValue("B{$row}", $d['judul_kegiatan']);
        $s1->setCellValue("C{$row}", (int)$d['jumlah'] === 0 ? '-' : (int)$d['jumlah']);
        xlLink($s1, "D{$row}", $d['link_hasil_kegiatan'] ?: null, $FONT, $SIZE_CONTENT);
        $s1->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $s1->getStyle("C{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        setWrappedRowHeight($s1, $row, ['B'], ['D']);
        $row++;
    }
}

$row++;
$colsE = 4;
$lastE = Coordinate::stringFromColumnIndex($colsE);
$bgE = '0369A1';
$s1->mergeCells("A{$row}:{$lastE}{$row}");
$s1->setCellValue("A{$row}", "  E.  Insight Akun Media Sosial — {$monthName} {$year}");
$s1->getStyle("A{$row}:{$lastE}{$row}")->applyFromArray(styleSectionTitle($bgE, $FONT, $SIZE_TITLE));
$s1->getRowDimension($row)->setRowHeight(22);
$row++;

$hE = ['No', 'Platform', 'Jumlah', 'Hasil Kegiatan'];
foreach ($hE as $i => $h) {
    $s1->setCellValue(Coordinate::stringFromColumnIndex($i + 1) . $row, $h);
}
$s1->getStyle("A{$row}:{$lastE}{$row}")->applyFromArray(styleColHeader($bgE, $FONT, $SIZE_HEADER));
$s1->getRowDimension($row)->setRowHeight(30);
$row++;

if (empty($dataInsightMedsos)) {
    writeEmpty($s1, $row, $colsE, $FONT, $SIZE_CONTENT);
    $row++;
} else {
    foreach ($dataInsightMedsos as $i => $akun) {
        $s1->getStyle("A{$row}:{$lastE}{$row}")->applyFromArray(styleDataRow($i % 2 === 0, $FONT, $SIZE_CONTENT));
        $s1->setCellValue("A{$row}", $i + 1);
        $s1->setCellValue("B{$row}", $akun['platform']);
        $s1->setCellValue("C{$row}", (int)$akun['jumlah'] === 0 ? '-' : (int)$akun['jumlah']);
        xlLink($s1, "D{$row}", $akun['link_hasil_kegiatan'] ?: null, $FONT, $SIZE_CONTENT);
        $s1->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $s1->getStyle("C{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        setWrappedRowHeight($s1, $row, [], ['D']);
        $row++;
    }
}

$s1->getDefaultRowDimension()->setRowHeight(18);

// ═══════════════════════════════════════════════════════════════════
// SHEET 2 — Media Monitoring <Bulan>
// ═══════════════════════════════════════════════════════════════════
$spreadsheet->createSheet();
$s2 = $spreadsheet->getSheet(1);
$s2->setTitle(mb_substr("Media Eksternal {$monthName}", 0, 31));

$SHEET2_MAX = 5; // A–E (kolom terpanjang di sheet 2: Analisis Isu = 5)
$maxColStr2 = Coordinate::stringFromColumnIndex($SHEET2_MAX);

$s2->mergeCells("A1:{$maxColStr2}1");
$s2->setCellValue('A1', strtoupper(APP_INSTANSI));
$s2->getStyle("A1:{$maxColStr2}1")->applyFromArray([
    'font'      => ['name' => $FONT, 'bold' => true, 'size' => 13],
    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
    'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F8FAFC']],
]);
$s2->mergeCells("A2:{$maxColStr2}2");
$s2->setCellValue('A2', "MONITORING DAN ANALISIS MEDIA — {$monthName} {$year}");
$s2->getStyle("A2:{$maxColStr2}2")->applyFromArray([
    'font'      => ['name' => $FONT, 'bold' => true, 'size' => 12],
    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
    'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F8FAFC']],
]);
$s2->getRowDimension(1)->setRowHeight(22);
$s2->getRowDimension(2)->setRowHeight(20);

$row2 = 4;

// ───────────────────────────────────────────────────────────────────
// A. Rekap Media Monitoring — 6 kolom (A–F)
// ───────────────────────────────────────────────────────────────────
$colsE = 4;
$lastE = Coordinate::stringFromColumnIndex($colsE); // D
$bgE   = '0F3460'; // deep navy

$s2->mergeCells("A{$row2}:{$lastE}{$row2}");
$s2->setCellValue("A{$row2}", "  A.  Rekap Media Eksternal — {$monthName} {$year}");
$s2->getStyle("A{$row2}:{$lastE}{$row2}")->applyFromArray(styleSectionTitle($bgE, $FONT, $SIZE_TITLE));
$s2->getRowDimension($row2)->setRowHeight(22);
$row2++;

$hE = ['No', 'Judul Berita', 'Waktu Unggah', 'Media Eksternal (Link/Screenshot)'];
foreach ($hE as $i => $h) {
    $s2->setCellValue(Coordinate::stringFromColumnIndex($i+1) . $row2, $h);
}
$s2->getStyle("A{$row2}:{$lastE}{$row2}")->applyFromArray(styleColHeader($bgE, $FONT, $SIZE_HEADER));
$s2->getRowDimension($row2)->setRowHeight(30);
setColWidths($s2, [1=>5, 2=>60, 3=>18, 4=>35]);
$row2++;

if (empty($dataMonitoring)) {
    writeEmpty($s2, $row2, $colsE, $FONT, $SIZE_CONTENT); $row2++;
} else {
    foreach ($dataMonitoring as $i => $d) {
        $s2->getStyle("A{$row2}:{$lastE}{$row2}")->applyFromArray(styleDataRow($i%2===0, $FONT, $SIZE_CONTENT));
        $s2->setCellValue("A{$row2}", $i+1);
        $s2->setCellValue("B{$row2}", $d['judul_berita']);
        $s2->setCellValue("C{$row2}", date('d F Y', strtotime($d['waktu_unggah'])));
        if ($d['bukti_type'] === 'link' && $d['bukti_link']) {
            xlLink($s2, "D{$row2}", $d['bukti_link'], $FONT, $SIZE_CONTENT);
        } else {
            $s2->setCellValue("D{$row2}", $d['bukti_gambar'] ? '' : '-');
            $s2->getStyle("D{$row2}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        }
        $s2->getStyle("A{$row2}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $s2->getStyle("C{$row2}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $gambarTersedia = $d['bukti_type'] === 'gambar' && $d['bukti_gambar'];
        setWrappedRowHeight($s2, $row2, ['B'], ['D'], $gambarTersedia ? 75 : 18);
        if ($gambarTersedia) {
            embedUploadedImage($s2, "D{$row2}", $d['bukti_gambar']);
        }
        $row2++;
    }
}
$row2++;

// ───────────────────────────────────────────────────────────────────
// B. Analisis Isu Eksternal — 5 kolom (A–E)
// ───────────────────────────────────────────────────────────────────
$colsF = 5;
$lastF = Coordinate::stringFromColumnIndex($colsF); // E
$bgF   = '3B0764'; // deep purple

$s2->mergeCells("A{$row2}:{$lastF}{$row2}");
$s2->setCellValue("A{$row2}", "  B.  Analisis Isu Eksternal — {$monthName} {$year}");
$s2->getStyle("A{$row2}:{$lastF}{$row2}")->applyFromArray(styleSectionTitle($bgF, $FONT, $SIZE_TITLE));
$s2->getRowDimension($row2)->setRowHeight(22);
$row2++;

$hF = ['No', 'Topik', 'Waktu Unggah', 'Media Eksternal (Link/Screenshot)', 'Keterangan'];
foreach ($hF as $i => $h) {
    $s2->setCellValue(Coordinate::stringFromColumnIndex($i+1) . $row2, $h);
}
$s2->getStyle("A{$row2}:{$lastF}{$row2}")->applyFromArray(styleColHeader($bgF, $FONT, $SIZE_HEADER));
$s2->getRowDimension($row2)->setRowHeight(30);
setColWidths($s2, [1=>5, 2=>50, 3=>18, 4=>35, 5=>35]);
$row2++;

if (empty($dataAnalisis)) {
    writeEmpty($s2, $row2, $colsF, $FONT, $SIZE_CONTENT); $row2++;
} else {
    foreach ($dataAnalisis as $i => $d) {
        $s2->getStyle("A{$row2}:{$lastF}{$row2}")->applyFromArray(styleDataRow($i%2===0, $FONT, $SIZE_CONTENT));
        $s2->setCellValue("A{$row2}", $i+1);
        $s2->setCellValue("B{$row2}", $d['topik']);
        $s2->setCellValue("C{$row2}", date('d F Y', strtotime($d['waktu_unggah'])));
        if ($d['bukti_type'] === 'link' && $d['bukti_link']) {
            xlLink($s2, "D{$row2}", $d['bukti_link'], $FONT, $SIZE_CONTENT);
        } else {
            $s2->setCellValue("D{$row2}", $d['bukti_gambar'] ? '' : '-');
            $s2->getStyle("D{$row2}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        }
        $ket = $d['keterangan'] ?: '-';
        $s2->setCellValue("E{$row2}", $ket);
        if ($ket === '-') {
            $s2->getStyle("E{$row2}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        }
        $s2->getStyle("A{$row2}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $s2->getStyle("C{$row2}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $gambarTersedia = $d['bukti_type'] === 'gambar' && $d['bukti_gambar'];
        setWrappedRowHeight($s2, $row2, ['B'], ['D'], $gambarTersedia ? 100 : 18);
        if ($gambarTersedia) {
            embedUploadedImage($s2, "D{$row2}", $d['bukti_gambar']);
        }
        $row2++;
    }
}

$s2->getDefaultRowDimension()->setRowHeight(18);

// ═══════════════════════════════════════════════════════════════════
// SHEET 3 — Rekap Bulanan, Wilker & Kategori (Wilker & Kategori per bulan)
// ═══════════════════════════════════════════════════════════════════
$spreadsheet->createSheet();
$s3 = $spreadsheet->getSheet(2);
$s3->setTitle(mb_substr("Rekap {$monthName}", 0, 31));

$s3->mergeCells('A1:E1');
$s3->setCellValue('A1', strtoupper(APP_INSTANSI));
$s3->getStyle('A1:E1')->applyFromArray([
    'font'      => ['name' => $FONT, 'bold' => true, 'size' => 13],
    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
    'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F8FAFC']],
]);
$s3->getRowDimension(1)->setRowHeight(22);

$s3->mergeCells('A2:E2');
$s3->setCellValue('A2', "REKAPITULASI — {$monthName} {$year}");
$s3->getStyle('A2:E2')->applyFromArray([
    'font'      => ['name' => $FONT, 'bold' => true, 'size' => 12],
    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
    'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F8FAFC']],
]);
$s3->getRowDimension(2)->setRowHeight(20);
$s3->getRowDimension(3)->setRowHeight(10);

$styleTotalRow = [
    'font'      => ['name' => $FONT, 'bold' => true, 'size' => $SIZE_CONTENT, 'color' => ['rgb' => '1E3A8A']],
    'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'EFF6FF']],
    'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => '7F8C99']]],
    'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
];

$row3 = 4;

// --- 1. Rekapitulasi Bulanan (Semua bulan + Total Tahunan) ---
$s3->mergeCells("A{$row3}:E{$row3}");
$s3->setCellValue("A{$row3}", "  Rekapitulasi Bulanan {$year}");
$s3->getStyle("A{$row3}:E{$row3}")->applyFromArray(styleSectionTitle('1E3A8A', $FONT, $SIZE_TITLE));
$s3->getRowDimension($row3)->setRowHeight(22);
$row3++;

$hR1 = ['No', 'Bulan', 'Berita', 'Non-Berita', 'Media Eksternal'];
foreach ($hR1 as $i => $h) {
    $s3->setCellValue(Coordinate::stringFromColumnIndex($i + 1) . $row3, $h);
}
$s3->getStyle("A{$row3}:E{$row3}")->applyFromArray(styleColHeader('1E3A8A', $FONT, $SIZE_HEADER));
$s3->getRowDimension($row3)->setRowHeight(24);
$row3++;

$monthly = [];
$monthlyStmt = $pdo->prepare(
    "SELECT bln,
            SUM(berita) AS berita,
            SUM(non_berita) AS non_berita,
            SUM(media_monitoring) AS media_monitoring
     FROM (
        SELECT MONTH(waktu_unggah) AS bln, COUNT(*) AS berita, 0 AS non_berita, 0 AS media_monitoring
        FROM rekap_pemberitaan WHERE YEAR(waktu_unggah) = ? GROUP BY MONTH(waktu_unggah)
        UNION ALL
        SELECT MONTH(waktu_unggah), 0, COUNT(*), 0
        FROM ucapan
        WHERE YEAR(waktu_unggah) = ?
          AND (
              NULLIF(TRIM(link_ig), '') IS NOT NULL
              OR NULLIF(TRIM(link_fb), '') IS NOT NULL
              OR NULLIF(TRIM(link_tiktok), '') IS NOT NULL
          )
        GROUP BY MONTH(waktu_unggah)
        UNION ALL
        SELECT MONTH(waktu), 0, COUNT(*), 0
        FROM produk_kehumasan
        WHERE YEAR(waktu) = ?
          AND (
              NULLIF(TRIM(link_ig), '') IS NOT NULL
              OR NULLIF(TRIM(link_fb), '') IS NOT NULL
              OR NULLIF(TRIM(link_tiktok), '') IS NOT NULL
              OR NULLIF(TRIM(link_youtube), '') IS NOT NULL
          )
        GROUP BY MONTH(waktu)
        UNION ALL
        SELECT MONTH(waktu_unggah), 0, 0, COUNT(*)
        FROM media_monitoring WHERE YEAR(waktu_unggah) = ? GROUP BY MONTH(waktu_unggah)
     ) counts
     GROUP BY bln ORDER BY bln"
);
$monthlyStmt->execute([$year, $year, $year, $year]);
foreach ($monthlyStmt->fetchAll(PDO::FETCH_ASSOC) as $item) {
    $monthly[(int)$item['bln']] = $item;
}

$totalsR = ['berita' => 0, 'non_berita' => 0, 'media_monitoring' => 0];
foreach (MONTHS_ID as $mIdx => $mLabel) {
    $item = $monthly[$mIdx] ?? ['berita' => 0, 'non_berita' => 0, 'media_monitoring' => 0];
    foreach ($totalsR as $key => $_) {
        $totalsR[$key] += (int)$item[$key];
    }
    $s3->getStyle("A{$row3}:E{$row3}")->applyFromArray(styleDataRow($mIdx % 2 === 1, $FONT, $SIZE_CONTENT));
    $s3->setCellValue("A{$row3}", $mIdx);
    $s3->setCellValue("B{$row3}", $mLabel);
    $s3->setCellValue("C{$row3}", (int)$item['berita'] ?: '-');
    $s3->setCellValue("D{$row3}", (int)$item['non_berita'] ?: '-');
    $s3->setCellValue("E{$row3}", (int)$item['media_monitoring'] ?: '-');
    $s3->getStyle("A{$row3}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
    $s3->getStyle("C{$row3}:E{$row3}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
    $s3->getRowDimension($row3)->setRowHeight(18);
    $row3++;
}
$s3->getStyle("A{$row3}:E{$row3}")->applyFromArray($styleTotalRow);
$s3->setCellValue("A{$row3}", '');
$s3->setCellValue("B{$row3}", 'Total Keseluruhan Tahun');
$s3->setCellValue("C{$row3}", $totalsR['berita']);
$s3->setCellValue("D{$row3}", $totalsR['non_berita']);
$s3->setCellValue("E{$row3}", $totalsR['media_monitoring']);
$s3->getStyle("C{$row3}:E{$row3}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
$s3->getRowDimension($row3)->setRowHeight(20);
$row3 += 2;

// --- 2. Total per Wilayah Kerja (sesuai bulan terpilih) ---
$s3->mergeCells("A{$row3}:C{$row3}");
$s3->setCellValue("A{$row3}", "  Total per Wilayah Kerja — {$monthName} {$year}");
$s3->getStyle("A{$row3}:C{$row3}")->applyFromArray(styleSectionTitle('065F46', $FONT, $SIZE_TITLE));
$s3->getRowDimension($row3)->setRowHeight(22);
$row3++;

foreach (['No', 'Wilayah Kerja', 'Jumlah'] as $i => $h) {
    $s3->setCellValue(Coordinate::stringFromColumnIndex($i + 1) . $row3, $h);
}
$s3->getStyle("A{$row3}:C{$row3}")->applyFromArray(styleColHeader('065F46', $FONT, $SIZE_HEADER));
$s3->getRowDimension($row3)->setRowHeight(24);
$row3++;

$wilkerStmt = $pdo->prepare(
    "SELECT w.nama, COUNT(rp.id) AS jumlah
     FROM wilker w LEFT JOIN rekap_pemberitaan rp
       ON rp.wilker_id = w.id AND MONTH(rp.waktu_unggah) BETWEEN ? AND ? AND YEAR(rp.waktu_unggah) = ?
     WHERE w.is_active = 1 GROUP BY w.id, w.nama ORDER BY w.id"
);
$wilkerStmt->execute([$month, $monthEnd, $year]);
$wilkerTotal = 0;
foreach ($wilkerStmt->fetchAll(PDO::FETCH_ASSOC) as $idx => $item) {
    $jml = (int)$item['jumlah'];
    $wilkerTotal += $jml;
    $s3->getStyle("A{$row3}:C{$row3}")->applyFromArray(styleDataRow($idx % 2 === 0, $FONT, $SIZE_CONTENT));
    $s3->setCellValue("A{$row3}", $idx + 1);
    $s3->setCellValue("B{$row3}", $item['nama']);
    $s3->setCellValue("C{$row3}", $jml ?: '-');
    $s3->getStyle("A{$row3}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
    $s3->getStyle("C{$row3}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
    $s3->getRowDimension($row3)->setRowHeight(18);
    $row3++;
}
$s3->getStyle("A{$row3}:C{$row3}")->applyFromArray($styleTotalRow);
$s3->setCellValue("A{$row3}", '');
$s3->setCellValue("B{$row3}", 'Total Wilayah Kerja');
$s3->setCellValue("C{$row3}", $wilkerTotal);
$s3->getStyle("C{$row3}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
$s3->getRowDimension($row3)->setRowHeight(20);
$row3 += 2;

// --- 3. Total per Kategori Berita (sesuai bulan terpilih) ---
$s3->mergeCells("A{$row3}:C{$row3}");
$s3->setCellValue("A{$row3}", "  Total per Kategori Berita — {$monthName} {$year}");
$s3->getStyle("A{$row3}:C{$row3}")->applyFromArray(styleSectionTitle('5B21B6', $FONT, $SIZE_TITLE));
$s3->getRowDimension($row3)->setRowHeight(22);
$row3++;

foreach (['No', 'Kategori Berita', 'Jumlah'] as $i => $h) {
    $s3->setCellValue(Coordinate::stringFromColumnIndex($i + 1) . $row3, $h);
}
$s3->getStyle("A{$row3}:C{$row3}")->applyFromArray(styleColHeader('5B21B6', $FONT, $SIZE_HEADER));
$s3->getRowDimension($row3)->setRowHeight(24);
$row3++;

$catStmt = $pdo->prepare(
    "SELECT c.nama, COUNT(rp.id) AS jumlah
     FROM categories c LEFT JOIN rekap_pemberitaan rp
       ON rp.category_id = c.id AND MONTH(rp.waktu_unggah) BETWEEN ? AND ? AND YEAR(rp.waktu_unggah) = ?
     WHERE c.is_active = 1 GROUP BY c.id, c.nama ORDER BY c.id"
);
$catStmt->execute([$month, $monthEnd, $year]);
$catTotal = 0;
foreach ($catStmt->fetchAll(PDO::FETCH_ASSOC) as $idx => $item) {
    $jml = (int)$item['jumlah'];
    $catTotal += $jml;
    $s3->getStyle("A{$row3}:C{$row3}")->applyFromArray(styleDataRow($idx % 2 === 0, $FONT, $SIZE_CONTENT));
    $s3->setCellValue("A{$row3}", $idx + 1);
    $s3->setCellValue("B{$row3}", $item['nama']);
    $s3->setCellValue("C{$row3}", $jml ?: '-');
    $s3->getStyle("A{$row3}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
    $s3->getStyle("C{$row3}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
    $s3->getRowDimension($row3)->setRowHeight(18);
    $row3++;
}
$s3->getStyle("A{$row3}:C{$row3}")->applyFromArray($styleTotalRow);
$s3->setCellValue("A{$row3}", '');
$s3->setCellValue("B{$row3}", 'Total per Kategori');
$s3->setCellValue("C{$row3}", $catTotal);
$s3->getStyle("C{$row3}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
$s3->getRowDimension($row3)->setRowHeight(20);

setColWidths($s3, [1 => 8, 2 => 42, 3 => 18, 4 => 18, 5 => 24]);
$s3->getDefaultRowDimension()->setRowHeight(18);

// Aktifkan sheet 1
$spreadsheet->setActiveSheetIndex(0);

// ── Output ──────────────────────────────────────────────────────────
$filename = "{$reportTitle} {$monthName} {$year}.xlsx";
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Cache-Control: max-age=0');
header('Pragma: public');

(new Xlsx($spreadsheet))->save('php://output');
exit;
