<?php
// includes/rekapitulasi_helper.php

/**
 * Mengambil seluruh data rekapitulasi dan analisis silang lintas modul
 * untuk halaman Laporan Rekapitulasi & Cetak Resmi.
 */
function getLaporanRekapitulasiData(
    PDO $pdo,
    int $year,
    int $monthStart,
    int $monthEnd,
    bool $onlyApprovedAgenda = false
): array {
    ensureProdukKehumasanYouTubeColumn($pdo);
    ensureKomunikasiInternalTanggalColumn($pdo);
    ensureAgendaKegiatanTable($pdo);

    $categories = $pdo->query("SELECT id, nama FROM categories WHERE is_active=1 ORDER BY id ASC")->fetchAll();
    $wilkers    = $pdo->query("SELECT id, nama FROM wilker WHERE is_active=1 ORDER BY id ASC")->fetchAll();

    // 1. Matriks Wilayah Kerja x Kategori Berita
    $matrixCounts = [];
    $stMatrix = $pdo->prepare(
        "SELECT wilker_id, category_id, COUNT(*) AS total
         FROM rekap_pemberitaan
         WHERE YEAR(waktu_unggah) = ? AND MONTH(waktu_unggah) BETWEEN ? AND ?
         GROUP BY wilker_id, category_id"
    );
    $stMatrix->execute([$year, $monthStart, $monthEnd]);
    foreach ($stMatrix->fetchAll() as $row) {
        $matrixCounts[(int)$row['wilker_id']][(int)$row['category_id']] = (int)$row['total'];
    }

    $colTotals = [];
    foreach ($categories as $cat) {
        $colTotals[(int)$cat['id']] = 0;
    }

    $matrixRows = [];
    $matrixGrandTotal = 0;
    foreach ($wilkers as $w) {
        $wid = (int)$w['id'];
        $rowCats = [];
        $rowTotal = 0;
        foreach ($categories as $cat) {
            $cid = (int)$cat['id'];
            $val = $matrixCounts[$wid][$cid] ?? 0;
            $rowCats[$cid] = $val;
            $rowTotal += $val;
            $colTotals[$cid] += $val;
        }
        $matrixGrandTotal += $rowTotal;
        $matrixRows[] = [
            'id'         => $wid,
            'nama'       => $w['nama'],
            'categories' => $rowCats,
            'total'      => $rowTotal,
            'pct'        => 0.0,
        ];
    }
    if ($matrixGrandTotal > 0) {
        foreach ($matrixRows as &$mRow) {
            $mRow['pct'] = round(($mRow['total'] / $matrixGrandTotal) * 100, 1);
        }
        unset($mRow);
    }

    // 2. Rekapitulasi Bulanan Lintas Semua Modul
    $monthly = [];
    for ($m = $monthStart; $m <= $monthEnd; $m++) {
        $monthly[$m] = [
            'bulan'      => $m,
            'nama'       => MONTHS_ID[$m] ?? (string)$m,
            'berita'     => 0,
            'ucapan'     => 0,
            'kehumasan'  => 0,
            'internal'   => 0,
            'rilis'      => 0,
            'monitoring' => 0,
            'luar'       => 0,
            'kegiatan'   => 0,
            'total'      => 0,
        ];
    }

    $fillMonthly = function (string $sql, array $params, string $key) use ($pdo, &$monthly): void {
        $st = $pdo->prepare($sql);
        $st->execute($params);
        foreach ($st->fetchAll() as $row) {
            $m = (int)$row['bln'];
            if (isset($monthly[$m])) {
                $monthly[$m][$key] = (int)$row['cnt'];
            }
        }
    };

    $baseParams = [$year, $monthStart, $monthEnd];
    $fillMonthly(
        "SELECT MONTH(waktu_unggah) AS bln, COUNT(*) AS cnt FROM rekap_pemberitaan WHERE YEAR(waktu_unggah)=? AND MONTH(waktu_unggah) BETWEEN ? AND ? GROUP BY bln",
        $baseParams,
        'berita'
    );
    $fillMonthly(
        "SELECT MONTH(waktu_unggah) AS bln, COUNT(*) AS cnt FROM ucapan WHERE YEAR(waktu_unggah)=? AND MONTH(waktu_unggah) BETWEEN ? AND ? GROUP BY bln",
        $baseParams,
        'ucapan'
    );
    $fillMonthly(
        "SELECT MONTH(waktu) AS bln, COUNT(*) AS cnt FROM produk_kehumasan WHERE YEAR(waktu)=? AND MONTH(waktu) BETWEEN ? AND ? GROUP BY bln",
        $baseParams,
        'kehumasan'
    );
    $fillMonthly(
        "SELECT MONTH(tanggal_kegiatan) AS bln, COUNT(*) AS cnt FROM komunikasi_internal WHERE YEAR(tanggal_kegiatan)=? AND MONTH(tanggal_kegiatan) BETWEEN ? AND ? GROUP BY bln",
        $baseParams,
        'internal'
    );
    $fillMonthly(
        "SELECT MONTH(tanggal_rilis) AS bln, COUNT(*) AS cnt FROM jumlah_rilis WHERE YEAR(tanggal_rilis)=? AND MONTH(tanggal_rilis) BETWEEN ? AND ? GROUP BY bln",
        $baseParams,
        'rilis'
    );
    $fillMonthly(
        "SELECT MONTH(waktu_unggah) AS bln, COUNT(*) AS cnt FROM media_monitoring WHERE YEAR(waktu_unggah)=? AND MONTH(waktu_unggah) BETWEEN ? AND ? GROUP BY bln",
        $baseParams,
        'monitoring'
    );
    $fillMonthly(
        "SELECT bulan AS bln, COUNT(*) AS cnt FROM luar_ruangan WHERE tahun=? AND bulan BETWEEN ? AND ? GROUP BY bln",
        $baseParams,
        'luar'
    );

    $agendaExtra = $onlyApprovedAgenda ? " AND status_verifikasi = 'disetujui'" : '';
    $fillMonthly(
        "SELECT MONTH(tanggal_kegiatan) AS bln, COUNT(*) AS cnt FROM agenda_kegiatan WHERE hidden_from_laporan=0 AND YEAR(tanggal_kegiatan)=? AND MONTH(tanggal_kegiatan) BETWEEN ? AND ? $agendaExtra GROUP BY bln",
        $baseParams,
        'kegiatan'
    );

    $monthlyTotals = [
        'berita'     => 0,
        'ucapan'     => 0,
        'kehumasan'  => 0,
        'internal'   => 0,
        'rilis'      => 0,
        'monitoring' => 0,
        'luar'       => 0,
        'kegiatan'   => 0,
        'total'      => 0,
    ];
    foreach ($monthly as &$row) {
        $row['total'] = $row['berita'] + $row['ucapan'] + $row['kehumasan'] + $row['internal']
            + $row['rilis'] + $row['monitoring'] + $row['luar'] + $row['kegiatan'];
        foreach ($monthlyTotals as $k => &$sum) {
            $sum += $row[$k];
        }
        unset($sum);
    }
    unset($row);

    // 3. Sebaran Kanal Publikasi (Website, IG, FB, TikTok, YouTube)
    $stPlat1 = $pdo->prepare(
        "SELECT
            SUM(CASE WHEN NULLIF(TRIM(link_website), '') IS NOT NULL THEN 1 ELSE 0 END) AS web_cnt,
            SUM(CASE WHEN NULLIF(TRIM(link_ig), '') IS NOT NULL THEN 1 ELSE 0 END) AS ig_cnt,
            SUM(CASE WHEN NULLIF(TRIM(link_fb), '') IS NOT NULL THEN 1 ELSE 0 END) AS fb_cnt
         FROM rekap_pemberitaan
         WHERE YEAR(waktu_unggah)=? AND MONTH(waktu_unggah) BETWEEN ? AND ?"
    );
    $stPlat1->execute($baseParams);
    $p1 = $stPlat1->fetch() ?: [];

    $stPlat2 = $pdo->prepare(
        "SELECT
            SUM(CASE WHEN NULLIF(TRIM(link_ig), '') IS NOT NULL THEN 1 ELSE 0 END) AS ig_cnt,
            SUM(CASE WHEN NULLIF(TRIM(link_fb), '') IS NOT NULL THEN 1 ELSE 0 END) AS fb_cnt,
            SUM(CASE WHEN NULLIF(TRIM(link_tiktok), '') IS NOT NULL THEN 1 ELSE 0 END) AS tt_cnt
         FROM ucapan
         WHERE YEAR(waktu_unggah)=? AND MONTH(waktu_unggah) BETWEEN ? AND ?"
    );
    $stPlat2->execute($baseParams);
    $p2 = $stPlat2->fetch() ?: [];

    $stPlat3 = $pdo->prepare(
        "SELECT
            SUM(CASE WHEN NULLIF(TRIM(link_ig), '') IS NOT NULL THEN 1 ELSE 0 END) AS ig_cnt,
            SUM(CASE WHEN NULLIF(TRIM(link_fb), '') IS NOT NULL THEN 1 ELSE 0 END) AS fb_cnt,
            SUM(CASE WHEN NULLIF(TRIM(link_tiktok), '') IS NOT NULL THEN 1 ELSE 0 END) AS tt_cnt,
            SUM(CASE WHEN NULLIF(TRIM(link_youtube), '') IS NOT NULL THEN 1 ELSE 0 END) AS yt_cnt
         FROM produk_kehumasan
         WHERE YEAR(waktu)=? AND MONTH(waktu) BETWEEN ? AND ?"
    );
    $stPlat3->execute($baseParams);
    $p3 = $stPlat3->fetch() ?: [];

    $platforms = [
        'Website'   => (int)($p1['web_cnt'] ?? 0),
        'Instagram' => (int)($p1['ig_cnt'] ?? 0) + (int)($p2['ig_cnt'] ?? 0) + (int)($p3['ig_cnt'] ?? 0),
        'Facebook'  => (int)($p1['fb_cnt'] ?? 0) + (int)($p2['fb_cnt'] ?? 0) + (int)($p3['fb_cnt'] ?? 0),
        'TikTok'    => (int)($p2['tt_cnt'] ?? 0) + (int)($p3['tt_cnt'] ?? 0),
        'YouTube'   => (int)($p3['yt_cnt'] ?? 0),
    ];
    arsort($platforms);

    // 4. Sebaran Jenis Media & Jenis Publikasi (Media Eksternal)
    $jenisMedia = ['nasional' => 0, 'lokal' => 0, 'internasional' => 0, 'radio' => 0];
    $stJm = $pdo->prepare(
        "SELECT jenis_media, COUNT(*) AS cnt FROM media_monitoring
         WHERE YEAR(waktu_unggah)=? AND MONTH(waktu_unggah) BETWEEN ? AND ?
         GROUP BY jenis_media"
    );
    $stJm->execute($baseParams);
    foreach ($stJm->fetchAll() as $r) {
        $k = (string)$r['jenis_media'];
        $jenisMedia[$k] = (int)$r['cnt'];
    }
    arsort($jenisMedia);

    $jenisPublikasi = ['online' => 0, 'cetak' => 0, 'radio' => 0, 'televisi' => 0, 'youtube' => 0];
    $stJp = $pdo->prepare(
        "SELECT jenis_publikasi, COUNT(*) AS cnt FROM media_monitoring
         WHERE YEAR(waktu_unggah)=? AND MONTH(waktu_unggah) BETWEEN ? AND ?
         GROUP BY jenis_publikasi"
    );
    $stJp->execute($baseParams);
    foreach ($stJp->fetchAll() as $r) {
        $k = (string)$r['jenis_publikasi'];
        $jenisPublikasi[$k] = (int)$r['cnt'];
    }
    arsort($jenisPublikasi);

    return [
        'categories'        => $categories,
        'matrix_rows'       => $matrixRows,
        'matrix_col_totals' => $colTotals,
        'matrix_grand_total'=> $matrixGrandTotal,
        'monthly'           => array_values($monthly),
        'monthly_totals'    => $monthlyTotals,
        'platforms'         => $platforms,
        'jenis_media'       => $jenisMedia,
        'jenis_publikasi'   => $jenisPublikasi,
    ];
}
