<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
requireLogin();

$year = (int)($_GET['year'] ?? date('Y'));
if ($year < 2000 || $year > 2100) {
    $year = (int)date('Y');
}

require_once __DIR__ . '/../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

$pdo = getDB();
ensureProdukKehumasanYouTubeColumn($pdo);
ensureKomunikasiInternalTanggalColumn($pdo);
ensureInsightAkunMediaSosialTable($pdo);

$months = MONTHS_ID;
$labels = [
    'jenis_media' => ['internasional' => 'Internasional', 'nasional' => 'Nasional', 'lokal' => 'Lokal', 'radio' => 'Radio'],
    'jenis_publikasi' => ['online' => 'Online / Media Online', 'cetak' => 'Cetak / Media Cetak', 'radio' => 'Radio', 'televisi' => 'TV / Siaran Televisi', 'youtube' => 'YouTube'],
];

function annualFetchByMonth(PDO $pdo, string $sql, array $params): array {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $result = array_fill(1, 12, []);
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $record) {
        $month = (int)date('n', strtotime($record['report_date']));
        $result[$month][] = $record;
    }
    return $result;
}

$data = [];
$data['berita'] = annualFetchByMonth($pdo,
    "SELECT rp.*, w.nama AS wilker_nama, c.nama AS category_nama, rp.waktu_unggah AS report_date
     FROM rekap_pemberitaan rp
     JOIN wilker w ON w.id = rp.wilker_id
     JOIN categories c ON c.id = rp.category_id
     WHERE YEAR(rp.waktu_unggah) = ?
     ORDER BY rp.waktu_unggah ASC, rp.id ASC", [$year]);
$data['ucapan'] = annualFetchByMonth($pdo,
    "SELECT u.*, u.waktu_unggah AS report_date FROM ucapan u
     WHERE YEAR(u.waktu_unggah) = ? ORDER BY u.waktu_unggah ASC, u.id ASC", [$year]);
$data['kehumasan'] = annualFetchByMonth($pdo,
    "SELECT pk.*, pk.waktu AS report_date FROM produk_kehumasan pk
     WHERE YEAR(pk.waktu) = ? ORDER BY pk.waktu ASC, pk.id ASC", [$year]);
$data['internal'] = annualFetchByMonth($pdo,
    "SELECT ki.*, ki.tanggal_kegiatan AS report_date FROM komunikasi_internal ki
     WHERE YEAR(ki.tanggal_kegiatan) = ? ORDER BY ki.tanggal_kegiatan ASC, ki.id ASC", [$year]);
$data['insight'] = annualFetchByMonth($pdo,
    "SELECT im.*, im.tanggal_kegiatan AS report_date FROM insight_akun_media_sosial im
     WHERE YEAR(im.tanggal_kegiatan) = ? ORDER BY im.tanggal_kegiatan ASC, im.id ASC", [$year]);
$data['monitoring'] = annualFetchByMonth($pdo,
    "SELECT mm.*, mm.waktu_unggah AS report_date FROM media_monitoring mm
     WHERE YEAR(mm.waktu_unggah) = ? ORDER BY mm.waktu_unggah ASC, mm.id ASC", [$year]);
$data['analisis'] = annualFetchByMonth($pdo,
    "SELECT ai.*, ai.waktu_unggah AS report_date FROM analisis_isu ai
     WHERE YEAR(ai.waktu_unggah) = ? ORDER BY ai.waktu_unggah ASC, ai.id ASC", [$year]);

function annualStyleDataRow(bool $even): array {
    return [
        'font' => ['name' => 'Times New Roman', 'size' => 11],
        'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $even ? 'F8FAFC' : 'FFFFFF']],
        'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => '7F8C99']]],
        'alignment' => ['vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
    ];
}

function annualWrapText(string $text, int $charactersPerLine): string {
    $wrappedLines = [];
    foreach (explode("\n", $text) as $line) {
        $words = preg_split('/\s+/u', trim($line), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $currentLine = '';
        foreach ($words as $word) {
            while (mb_strlen($word, 'UTF-8') > $charactersPerLine) {
                if ($currentLine !== '') {
                    $wrappedLines[] = $currentLine;
                    $currentLine = '';
                }
                $wrappedLines[] = mb_substr($word, 0, $charactersPerLine, 'UTF-8');
                $word = mb_substr($word, $charactersPerLine, null, 'UTF-8');
            }

            $candidate = $currentLine === '' ? $word : $currentLine . ' ' . $word;
            if ($currentLine !== '' && mb_strlen($candidate, 'UTF-8') > $charactersPerLine) {
                $wrappedLines[] = $currentLine;
                $currentLine = $word;
            } else {
                $currentLine = $candidate;
            }
        }
        if ($currentLine !== '') $wrappedLines[] = $currentLine;
    }

    return implode("\n", $wrappedLines);
}

function annualSection(
    $sheet,
    int &$row,
    string $title,
    array $headers,
    array $records,
    string $color,
    array $widths,
    array $centerDataColumns = [],
    bool $recapAlignment = false
): void {
    $lastColumn = Coordinate::stringFromColumnIndex(count($headers));
    $amountColumns = [];
    foreach ($headers as $index => $header) {
        if (mb_strtolower(trim($header), 'UTF-8') === 'jumlah') {
            $amountColumns[] = $index + 1;
        }
    }

    $sheet->mergeCells("A{$row}:{$lastColumn}{$row}");
    $sheet->setCellValue("A{$row}", $title);
    $sheet->getStyle("A{$row}:{$lastColumn}{$row}")->applyFromArray([
        'font' => ['name' => 'Times New Roman', 'bold' => true, 'size' => 12, 'color' => ['rgb' => 'FFFFFF']],
        'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $color]],
        'alignment' => [
            'horizontal' => Alignment::HORIZONTAL_LEFT,
            'vertical' => Alignment::VERTICAL_CENTER,
            'indent' => 1,
        ],
        'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => '7F8C99']]],
    ]);
    $sheet->getRowDimension($row)->setRowHeight(22);
    $row++;

    foreach ($headers as $index => $header) {
        $column = Coordinate::stringFromColumnIndex($index + 1);
        $sheet->getColumnDimension($column)->setWidth($widths[$index] ?? 20);
        $sheet->setCellValue($column . $row, $header);
    }
    $sheet->getStyle("A{$row}:{$lastColumn}{$row}")->applyFromArray([
        'font' => ['name' => 'Times New Roman', 'bold' => true, 'size' => 11, 'color' => ['rgb' => 'FFFFFF']],
        'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $color]],
        'alignment' => [
            'horizontal' => Alignment::HORIZONTAL_CENTER,
            'vertical' => Alignment::VERTICAL_CENTER,
            'wrapText' => true,
        ],
        'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => '7F8C99']]],
    ]);
    $sheet->getRowDimension($row)->setRowHeight(30);
    $row++;

    if (!$records) {
        for ($columnIndex = 1; $columnIndex <= count($headers); $columnIndex++) {
            $cell = Coordinate::stringFromColumnIndex($columnIndex) . $row;
            $sheet->setCellValue($cell, '-');
            $sheet->getStyle($cell)->applyFromArray([
                'font' => ['name' => 'Times New Roman', 'size' => 11, 'italic' => true, 'color' => ['rgb' => '9CA3AF']],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => '7F8C99']]],
            ]);
        }
        $row++;
        return;
    }

    foreach ($records as $recordIndex => $record) {
        $sheet->getStyle("A{$row}:{$lastColumn}{$row}")->applyFromArray(annualStyleDataRow($recordIndex % 2 === 0));
        if (!empty($record['total'])) {
            $sheet->getStyle("A{$row}:{$lastColumn}{$row}")->getFont()->setBold(true);
        }
        $lineCount = 1;
        foreach ($record['values'] as $columnIndex => $value) {
            $cell = Coordinate::stringFromColumnIndex($columnIndex + 1) . $row;
            $columnWidth = $widths[$columnIndex] ?? 20;
            $charactersPerLine = max(10, (int)floor($columnWidth * 0.85));
            if (in_array($columnIndex, $record['noWrapColumns'] ?? [], true)) {
                $sheet->setCellValue($cell, $value);
                $sheet->getStyle($cell)->getAlignment()->setWrapText(false);
            } else {
                $displayValue = annualWrapText((string)$value, $charactersPerLine);
                $sheet->setCellValue($cell, $displayValue);
                $lineCount = max($lineCount, substr_count($displayValue, "\n") + 1);
            }

            if (isset($record['links'][$columnIndex]) && $record['links'][$columnIndex]) {
                $url = (string)$record['links'][$columnIndex];
                $sheet->getCell($cell)->getHyperlink()->setUrl($url);
                $sheet->getStyle($cell)->applyFromArray([
                    'font' => ['color' => ['rgb' => '2563EB'], 'underline' => true],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT, 'vertical' => Alignment::VERTICAL_TOP, 'wrapText' => true],
                ]);
                if (!in_array($columnIndex, $record['noWrapColumns'] ?? [], true)) {
                    $lineCount = max($lineCount, substr_count((string)$sheet->getCell($cell)->getValue(), "\n") + 1);
                }
            }
        }

        $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        if ($recapAlignment) {
            $sheet->getStyle("A{$row}:{$lastColumn}{$row}")->getAlignment()
                ->setHorizontal(Alignment::HORIZONTAL_LEFT);
        }
        foreach (array_unique(array_merge($amountColumns, $recapAlignment ? $centerDataColumns : [])) as $columnIndex) {
            $column = Coordinate::stringFromColumnIndex($recapAlignment ? $columnIndex : (int)$columnIndex);
            $sheet->getStyle($column . $row)->getAlignment()
                ->setHorizontal(Alignment::HORIZONTAL_CENTER);
        }
        foreach ($record['values'] as $columnIndex => $value) {
            if (is_string($value) && trim($value) === '-') {
                $cell = Coordinate::stringFromColumnIndex($columnIndex + 1) . $row;
                $sheet->getStyle($cell)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            }
        }
        $sheet->getRowDimension($row)->setRowHeight(max(18, $lineCount * 15));

        foreach ($record['images'] ?? [] as $columnIndex => $imagePath) {
            $root = realpath(UPLOAD_PATH);
            $path = realpath(UPLOAD_PATH . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, (string)$imagePath));
            $cell = Coordinate::stringFromColumnIndex($columnIndex + 1) . $row;
            if (!$root || !$path || !str_starts_with($path, $root . DIRECTORY_SEPARATOR)) {
                $sheet->setCellValue($cell, '[Gambar tidak ditemukan]');
                continue;
            }
            $imageInfo = @getimagesize($path);
            if (!$imageInfo || !in_array($imageInfo[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_GIF, IMAGETYPE_WEBP], true)) {
                $sheet->setCellValue($cell, '[Format gambar tidak didukung]');
                continue;
            }

            $scale = min(180 / $imageInfo[0], 125 / $imageInfo[1]);
            $imageWidth = max(1, (int)round($imageInfo[0] * $scale));
            $imageHeight = max(1, (int)round($imageInfo[1] * $scale));
            $column = Coordinate::stringFromColumnIndex($columnIndex + 1);
            $columnPixels = (int)floor(($widths[$columnIndex] ?? 20) * 7 + 5);
            $rowPixels = (int)floor(max($sheet->getRowDimension($row)->getRowHeight(), 100) * 4 / 3);
            $sheet->getRowDimension($row)->setRowHeight(max($sheet->getRowDimension($row)->getRowHeight(), 100));

            $drawing = new Drawing();
            $drawing->setName('Foto');
            $drawing->setDescription('Foto hasil kegiatan');
            $drawing->setPath($path);
            $drawing->setCoordinates($cell);
            $drawing->setWidth($imageWidth);
            $drawing->setHeight($imageHeight);
            $drawing->setOffsetX(max(0, (int)floor(($columnPixels - $imageWidth) / 2)));
            $drawing->setOffsetY(max(0, (int)floor(($rowPixels - $imageHeight) / 2)));
            $drawing->setWorksheet($sheet);
        }
        $row++;
    }
    $row++;
}

function annualTableRecord(array $values, array $links = [], array $images = [], array $noWrapColumns = []): array {
    return ['values' => $values, 'links' => $links, 'images' => $images, 'noWrapColumns' => $noWrapColumns];
}

function annualSetupSheet($sheet, string $title, int $lastColumn): void {
    $last = Coordinate::stringFromColumnIndex($lastColumn);
    $sheet->mergeCells("A1:{$last}1");
    $sheet->setCellValue('A1', strtoupper(APP_INSTANSI));
    $sheet->mergeCells("A2:{$last}2");
    $sheet->setCellValue('A2', $title);
    $sheet->getStyle("A1:{$last}2")->applyFromArray([
        'font' => ['name' => 'Times New Roman', 'bold' => true, 'size' => 13],
        'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F8FAFC']],
    ]);
    $sheet->getRowDimension(1)->setRowHeight(22);
    $sheet->getRowDimension(2)->setRowHeight(20);
    $sheet->freezePane('A4');
}

$spreadsheet = new Spreadsheet();
$spreadsheet->getProperties()->setCreator(APP_NAME)->setTitle("Laporan Tahunan {$year}")->setCompany(APP_INSTANSI);

foreach ($months as $month => $monthName) {
    $publicationSheet = $month === 1 ? $spreadsheet->getActiveSheet() : $spreadsheet->createSheet();
    $publicationSheet->setTitle("Publikasi " . substr($monthName, 0, 3) . " {$year}");
    annualSetupSheet($publicationSheet, "LAPORAN PUBLIKASI — {$monthName} {$year}", 8);
    $row = 4;

    $rows = [];
    foreach ($data['berita'][$month] as $index => $item) {
        $rows[] = annualTableRecord(
            [$index + 1, $item['judul_berita'], date('d F Y', strtotime($item['waktu_unggah'])), $item['link_ig'] ?: '-', $item['link_fb'] ?: '-',
                $item['link_website'] ?: '-', $item['wilker_nama'], $item['category_nama']],
            [3 => $item['link_ig'], 4 => $item['link_fb'], 5 => $item['link_website']],
            [],
            [2]
        );
    }
    annualSection($publicationSheet, $row, "A. Rekap Pemberitaan — {$monthName} {$year}",
        ['No', 'Judul Berita', 'Waktu Unggah', 'Link IG', 'Link FB', 'Link Website', 'Wilker', 'Kategori'], $rows, '1E3A8A',
        [5, 50, 18, 28, 35, 35, 20, 22]);

    $rows = [];
    foreach ($data['ucapan'][$month] as $index => $item) {
        $rows[] = annualTableRecord(
            [$index + 1, $item['judul_konten'], date('d F Y', strtotime($item['waktu_unggah'])), $item['link_ig'] ?: '-', $item['link_fb'] ?: '-', $item['link_tiktok'] ?: '-'],
            [3 => $item['link_ig'], 4 => $item['link_fb'], 5 => $item['link_tiktok']],
            [],
            [2]
        );
    }
    annualSection($publicationSheet, $row, "B. Ucapan Selamat dan Hari Besar — {$monthName} {$year}",
        ['No', 'Judul Konten', 'Waktu Unggah', 'Link IG', 'Link FB', 'Link TikTok'], $rows, '5B21B6', [5, 50, 18, 28, 35, 35]);

    $rows = [];
    foreach ($data['kehumasan'][$month] as $index => $item) {
        $rows[] = annualTableRecord(
            [$index + 1, $item['judul_kegiatan'], date('d F Y', strtotime($item['waktu'])), $item['hasil_kegiatan_foto'] ? '' : '-',
                $item['link_ig'] ?: '-', $item['link_fb'] ?: '-', $item['link_tiktok'] ?: '-'],
            [4 => $item['link_ig'], 5 => $item['link_fb'], 6 => $item['link_tiktok']],
            $item['hasil_kegiatan_foto'] ? [3 => $item['hasil_kegiatan_foto']] : [],
            [2]
        );
    }
    annualSection($publicationSheet, $row, "C. Produk Kehumasan — {$monthName} {$year}",
        ['No', 'Judul Kegiatan', 'Waktu', 'Hasil Kegiatan', 'Link IG', 'Link FB', 'Link TikTok'], $rows, '065F46', [5, 50, 18, 28, 35, 35, 20]);

    $rows = [];
    foreach ($data['internal'][$month] as $index => $item) {
        $rows[] = annualTableRecord(
            [$index + 1, $item['judul_kegiatan'], (int)$item['jumlah'] === 0 ? '-' : (int)$item['jumlah'], $item['link_hasil_kegiatan'] ?: '-'],
            [3 => $item['link_hasil_kegiatan']]
        );
    }
    annualSection($publicationSheet, $row, "D. Produk Komunikasi Internal — {$monthName} {$year}",
        ['No', 'Judul Kegiatan', 'Jumlah', 'Link Hasil Kegiatan'], $rows, '78350F', [5, 50, 12, 35]);

    $rows = [];
    foreach ($data['insight'][$month] as $index => $item) {
        $rows[] = annualTableRecord(
            [$index + 1, $item['platform'], (int)$item['jumlah'] === 0 ? '-' : (int)$item['jumlah'], $item['link_hasil_kegiatan'] ?: '-'],
            [3 => $item['link_hasil_kegiatan']]
        );
    }
    annualSection($publicationSheet, $row, "E. Insight Akun Media Sosial — {$monthName} {$year}",
        ['No', 'Platform', 'Jumlah', 'Hasil Kegiatan'], $rows, '0369A1', [5, 50, 12, 35]);
    $publicationSheet->getColumnDimension('C')->setWidth(18);
    $publicationSheet->getDefaultRowDimension()->setRowHeight(18);

    $monitoringSheet = $spreadsheet->createSheet();
    $monitoringSheet->setTitle("Monitoring " . substr($monthName, 0, 3) . " {$year}");
    annualSetupSheet($monitoringSheet, "MONITORING DAN ANALISIS MEDIA — {$monthName} {$year}", 6);
    $row = 4;

    $rows = [];
    foreach ($data['monitoring'][$month] as $index => $item) {
        $evidence = $item['bukti_type'] === 'link' ? ($item['bukti_link'] ?: '-') : ($item['bukti_gambar'] ? '' : '-');
        $rows[] = annualTableRecord(
            [$index + 1, $item['judul_berita'], date('d F Y', strtotime($item['waktu_unggah'])),
                $labels['jenis_media'][$item['jenis_media']] ?? $item['jenis_media'],
                $labels['jenis_publikasi'][$item['jenis_publikasi']] ?? $item['jenis_publikasi'], $evidence],
            [5 => $item['bukti_type'] === 'link' ? $item['bukti_link'] : null],
            $item['bukti_type'] === 'gambar' && $item['bukti_gambar'] ? [5 => $item['bukti_gambar']] : [],
            [2]
        );
    }
    annualSection($monitoringSheet, $row, "A. Rekap Media Eksternal — {$monthName} {$year}",
        ['No', 'Judul Berita', 'Waktu Unggah', 'Jenis Media', 'Jenis Publikasi', 'Media Eksternal (Link/Screenshot)'],
        $rows, '0F3460', [5, 45, 18, 28, 28, 30]);

    $rows = [];
    foreach ($data['analisis'][$month] as $index => $item) {
        $evidence = $item['bukti_type'] === 'link' ? ($item['bukti_link'] ?: '-') : ($item['bukti_gambar'] ? '' : '-');
        $rows[] = annualTableRecord(
            [$index + 1, $item['topik'], date('d F Y', strtotime($item['waktu_unggah'])), $evidence, $item['keterangan'] ?: '-'],
            [3 => $item['bukti_type'] === 'link' ? $item['bukti_link'] : null],
            $item['bukti_type'] === 'gambar' && $item['bukti_gambar'] ? [3 => $item['bukti_gambar']] : [],
            [2]
        );
    }
    annualSection($monitoringSheet, $row, "B. Analisis Isu Eksternal — {$monthName} {$year}",
        ['No', 'Topik', 'Waktu Unggah', 'Media Eksternal (Link/Screenshot)', 'Keterangan'],
        $rows, '3B0764', [5, 45, 18, 35, 35]);
    $monitoringSheet->getColumnDimension('C')->setWidth(18);
    $monitoringSheet->getDefaultRowDimension()->setRowHeight(18);
}

$summary = $spreadsheet->createSheet();
$summary->setTitle("Rekap {$year}");
annualSetupSheet($summary, "REKAPITULASI TAHUN {$year}", 5);
$row = 4;
$recapHeaderRows = [];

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
        FROM ucapan WHERE YEAR(waktu_unggah) = ? GROUP BY MONTH(waktu_unggah)
        UNION ALL
        SELECT MONTH(waktu), 0, COUNT(*), 0
        FROM produk_kehumasan WHERE YEAR(waktu) = ? GROUP BY MONTH(waktu)
        UNION ALL
        SELECT MONTH(created_at), 0, COUNT(*), 0
        FROM komunikasi_internal WHERE YEAR(created_at) = ? GROUP BY MONTH(created_at)
        UNION ALL
        SELECT MONTH(waktu_unggah), 0, 0, COUNT(*)
        FROM media_monitoring WHERE YEAR(waktu_unggah) = ? GROUP BY MONTH(waktu_unggah)
     ) counts
     GROUP BY bln ORDER BY bln"
);
$monthlyStmt->execute([$year, $year, $year, $year, $year]);
foreach ($monthlyStmt->fetchAll(PDO::FETCH_ASSOC) as $item) {
    $monthly[(int)$item['bln']] = $item;
}
$rows = [];
$totals = ['berita' => 0, 'non_berita' => 0, 'media_monitoring' => 0];
foreach ($months as $month => $monthName) {
    $item = $monthly[$month] ?? ['berita' => 0, 'non_berita' => 0, 'media_monitoring' => 0];
    foreach ($totals as $key => $_) $totals[$key] += (int)$item[$key];
    $rows[] = annualTableRecord([
        $month, $monthName,
        (int)$item['berita'] ?: '-',
        (int)$item['non_berita'] ?: '-',
        (int)$item['media_monitoring'] ?: '-',
    ]);
}
$recapHeaderRows[] = $row + 1;
$rows[] = array_merge(
    annualTableRecord(['', 'Total Keseluruhan Tahun', $totals['berita'], $totals['non_berita'], $totals['media_monitoring']]),
    ['total' => true]
);
annualSection($summary, $row, "Rekapitulasi Bulanan {$year}",
    ['No', 'Bulan', 'Berita', 'Non-Berita', 'Media Eksternal'], $rows, '1E3A8A', [8, 28, 18, 18, 24], [3, 4, 5], true);

$wilker = $pdo->prepare(
    "SELECT w.nama, COUNT(rp.id) AS jumlah
     FROM wilker w LEFT JOIN rekap_pemberitaan rp
       ON rp.wilker_id = w.id AND YEAR(rp.waktu_unggah) = ?
     WHERE w.is_active = 1 GROUP BY w.id, w.nama ORDER BY w.id"
);
$wilker->execute([$year]);
$wilkerRows = [];
$wilkerTotal = 0;
foreach ($wilker->fetchAll(PDO::FETCH_ASSOC) as $index => $item) {
    $jumlah = (int)$item['jumlah'];
    $wilkerTotal += $jumlah;
    $wilkerRows[] = annualTableRecord([$index + 1, $item['nama'], $jumlah ?: '-']);
}
$wilkerRows[] = array_merge(annualTableRecord(['', 'Total Wilayah Kerja', $wilkerTotal]), ['total' => true]);
$recapHeaderRows[] = $row + 1;
annualSection($summary, $row, 'Total per Wilayah Kerja',
    ['No', 'Wilayah Kerja', 'Jumlah'], $wilkerRows, '065F46', [8, 45, 18], [3], true);

$categories = $pdo->prepare(
    "SELECT c.nama, COUNT(rp.id) AS jumlah
     FROM categories c LEFT JOIN rekap_pemberitaan rp
       ON rp.category_id = c.id AND YEAR(rp.waktu_unggah) = ?
     WHERE c.is_active = 1 GROUP BY c.id, c.nama ORDER BY c.id"
);
$categories->execute([$year]);
$categoryRows = [];
$categoryTotal = 0;
foreach ($categories->fetchAll(PDO::FETCH_ASSOC) as $index => $item) {
    $jumlah = (int)$item['jumlah'];
    $categoryTotal += $jumlah;
    $categoryRows[] = annualTableRecord([$index + 1, $item['nama'], $jumlah ?: '-']);
}
$categoryRows[] = array_merge(annualTableRecord(['', 'Total per Kategori', $categoryTotal]), ['total' => true]);
$recapHeaderRows[] = $row + 1;
annualSection($summary, $row, 'Total per Kategori Berita',
    ['No', 'Kategori Berita', 'Jumlah'], $categoryRows, '5B21B6', [8, 45, 18], [3], true);
$recapLastColumn = Coordinate::stringFromColumnIndex(5);
foreach ($recapHeaderRows as $headerRow) {
    $summary->getStyle("A{$headerRow}:{$recapLastColumn}{$headerRow}")->getAlignment()
        ->setHorizontal(Alignment::HORIZONTAL_CENTER)
        ->setVertical(Alignment::VERTICAL_CENTER);
}
$summary->getStyle('A1:E2')->getAlignment()
    ->setHorizontal(Alignment::HORIZONTAL_CENTER)
    ->setVertical(Alignment::VERTICAL_CENTER)
    ->setIndent(0);
$summary->getDefaultRowDimension()->setRowHeight(18);

$spreadsheet->setActiveSheetIndex(0);
$filename = "Laporan_Tahunan_{$year}.xlsx";
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Cache-Control: max-age=0');
(new Xlsx($spreadsheet))->save('php://output');
exit;
