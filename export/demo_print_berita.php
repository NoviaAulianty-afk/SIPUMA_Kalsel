<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Contoh Cetak — Laporan Publikasi Berita [Bulan] [Tahun]</title>
<style>
    * { box-sizing: border-box; margin: 0; padding: 0; }

    body {
        font-family: 'Times New Roman', Times, serif;
        font-size: 11pt;
        color: #000;
        background: #fff;
        padding: 20px;
    }

    /* ── Toolbar (tidak dicetak) ── */
    .print-toolbar {
        position: fixed;
        top: 0; left: 0; right: 0;
        background: #1e3a5f;
        color: #fff;
        padding: 10px 20px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        z-index: 999;
        box-shadow: 0 2px 8px rgba(0,0,0,0.3);
        font-family: 'Segoe UI', sans-serif;
        font-size: 13px;
    }
    .print-toolbar .toolbar-title { font-weight: 600; }
    .toolbar-actions { display: flex; gap: 10px; }
    .btn-print {
        background: #22c55e; color: #fff; border: none;
        padding: 8px 20px; border-radius: 6px; font-size: 13px;
        font-weight: 600; cursor: pointer; display: flex; align-items: center; gap: 6px;
    }
    .btn-print:hover { background: #16a34a; }
    .btn-close-print {
        background: rgba(255,255,255,0.15); color: #fff;
        border: 1px solid rgba(255,255,255,0.3);
        padding: 8px 16px; border-radius: 6px; font-size: 13px;
        font-weight: 500; cursor: pointer; text-decoration: none;
        display: flex; align-items: center; gap: 6px;
    }
    .btn-close-print:hover { background: rgba(255,255,255,0.25); color: #fff; }

    /* ── Konten ── */
    .print-content {
        max-width: 970px;
        margin: 60px auto 30px;
    }

    /* Header laporan */
    .laporan-header {
        text-align: center;
        margin-bottom: 20px;
        border-bottom: 2px solid #000;
        padding-bottom: 12px;
    }
    .laporan-header h1 {
        font-size: 14pt;
        font-weight: bold;
        text-transform: uppercase;
        letter-spacing: 0.03em;
    }
    .laporan-header h2 {
        font-size: 12pt;
        font-weight: bold;
        margin-top: 4px;
    }
    .laporan-header p {
        font-size: 11pt;
        margin-top: 4px;
    }

    /* Section header */
    .section-title {
        font-size: 11pt;
        font-weight: bold;
        background: #1e3a5f;
        color: #fff;
        padding: 5px 10px;
        margin: 18px 0 0;
    }

    /* Tables */
    table {
        width: 100%;
        border-collapse: collapse;
        font-size: 10pt;
        margin-bottom: 4px;
    }
    thead th {
        background: #1e3a5f;
        color: #fff;
        font-weight: bold;
        text-align: center;
        padding: 6px 6px;
        border: 1px solid #334;
        font-size: 10pt;
    }
    thead th.th-sub {
        background: #2d5a9e;
        font-size: 9.5pt;
    }
    tbody td {
        padding: 5px 6px;
        border: 1px solid #aaa;
        vertical-align: middle;
        text-align: center;
        color: #888;
        font-style: italic;
    }
    .text-center { text-align: center; }

    /* Footer */
    .print-footer {
        margin-top: 24px;
        text-align: right;
        font-size: 9.5pt;
        color: #555;
        border-top: 1px solid #ccc;
        padding-top: 8px;
        font-style: italic;
    }

    /* ── @media print ── */
    @media print {
        .print-toolbar { display: none !important; }
        .print-content { margin-top: 0; }
        body { padding: 0; }
        @page { size: A4 landscape; margin: 1.5cm; }
    }
</style>
</head>
<body>

<!-- Toolbar -->
<div class="print-toolbar">
    <div class="toolbar-title">📄 Contoh Preview Cetak — Laporan Publikasi Berita [Bulan] [Tahun]</div>
    <div class="toolbar-actions">
        <button class="btn-print" onclick="window.print()">🖨️ Cetak Sekarang</button>
        <a class="btn-close-print" href="javascript:history.back()">✕ Kembali</a>
    </div>
</div>

<!-- Konten -->
<div class="print-content">

    <div class="laporan-header">
        <h1>BALAI KARANTINA HEWAN, IKAN DAN TUMBUHAN KALIMANTAN SELATAN</h1>
        <h2>LAPORAN PUBLIKASI BERITA</h2>
        <p>Periode: [Bulan] [Tahun]</p>
    </div>

    <!-- A: Rekap Pemberitaan -->
    <div class="section-title">A. REKAP PEMBERITAAN</div>
    <table>
        <thead>
            <tr>
                <th rowspan="2" style="width:35px">NO.</th>
                <th rowspan="2">JUDUL BERITA</th>
                <th rowspan="2" style="width:90px">WAKTU UNGGAH</th>
                <th colspan="3">MEDIA SOSIAL UPT</th>
                <th rowspan="2" style="width:110px">LINK WEBSITE</th>
                <th rowspan="2" style="width:75px">WILKER</th>
                <th rowspan="2" style="width:100px">KATEGORI BERITA</th>
            </tr>
            <tr>
                <th class="th-sub" style="width:80px">IG</th>
                <th class="th-sub" style="width:80px">FB</th>
                <th class="th-sub" style="width:80px">TikTok</th>
            </tr>
        </thead>
        <tbody>
            <tr><td colspan="9">— Belum ada data —</td></tr>
        </tbody>
    </table>

    <!-- B: Ucapan Selamat -->
    <div class="section-title">B. UCAPAN SELAMAT &amp; HARI BESAR</div>
    <table>
        <thead>
            <tr>
                <th rowspan="2" style="width:35px">NO.</th>
                <th rowspan="2">JUDUL KONTEN</th>
                <th rowspan="2" style="width:90px">WAKTU UNGGAH</th>
                <th colspan="3">MEDIA SOSIAL UPT</th>
            </tr>
            <tr>
                <th class="th-sub" style="width:90px">IG</th>
                <th class="th-sub" style="width:90px">FB</th>
                <th class="th-sub" style="width:90px">TikTok</th>
            </tr>
        </thead>
        <tbody>
            <tr><td colspan="6">— Belum ada data —</td></tr>
        </tbody>
    </table>

    <!-- C: Produk Kehumasan -->
    <div class="section-title">C. PRODUK KEHUMASAN</div>
    <table>
        <thead>
            <tr>
                <th rowspan="2" style="width:35px">NO.</th>
                <th rowspan="2">JUDUL KEGIATAN</th>
                <th rowspan="2" style="width:90px">WAKTU</th>
                <th rowspan="2" style="width:120px">HASIL KEGIATAN</th>
                <th colspan="3">MEDIA SOSIAL UPT</th>
            </tr>
            <tr>
                <th class="th-sub" style="width:90px">IG</th>
                <th class="th-sub" style="width:90px">FB</th>
                <th class="th-sub" style="width:90px">TikTok</th>
            </tr>
        </thead>
        <tbody>
            <tr><td colspan="7">— Belum ada data —</td></tr>
        </tbody>
    </table>

    <!-- D: Komunikasi Internal -->
    <div class="section-title">D. PRODUK KOMUNIKASI INTERNAL</div>
    <table>
        <thead>
            <tr>
                <th style="width:35px">NO.</th>
                <th>JUDUL KEGIATAN</th>
                <th style="width:70px">JUMLAH</th>
                <th style="width:200px">LINK HASIL KEGIATAN</th>
            </tr>
        </thead>
        <tbody>
            <tr><td colspan="4">— Belum ada data —</td></tr>
        </tbody>
    </table>

    <div class="print-footer">
        Dicetak oleh: [Nama Pengguna] &nbsp;|&nbsp;
        [Tanggal Cetak] WIB &nbsp;|&nbsp;
        SIPUMA — Sistem Informasi Publikasi dan Monitoring
    </div>

</div>

</body>
</html>
