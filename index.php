<?php
// index.php - Beranda Perkenalan Aplikasi SIPUMA KALSEL
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/auth.php';

if (!headers_sent()) {
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    header('Expires: Sat, 01 Jan 2000 00:00:00 GMT');
}

if (isLoggedIn()) {
    header('Location: ' . BASE_URL . '/pages/dashboard.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="SIPUMA KALSEL (Sistem Informasi Publikasi dan Monitoring Media Kalimantan Selatan) adalah aplikasi pengelolaan publikasi kehumasan, monitoring media, dan pelaporan kegiatan internal Balai Karantina Hewan, Ikan, dan Tumbuhan Kalimantan Selatan.">
    <title><?= APP_NAME ?> — <?= APP_FULL_NAME ?></title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        :root {
            --navy-950: #0b1324;
            --navy-900: #0f172a;
            --navy-800: #1e3a5f;
            --blue-600: #2563eb;
            --amber-400: #fbbf24;
        }
        body {
            font-family: 'Segoe UI', system-ui, -apple-system, Arial, sans-serif;
            color: #1e293b;
            background: #f8fafc;
        }
        .landing-nav {
            background: rgba(15, 23, 42, 0.96);
            backdrop-filter: blur(8px);
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
        }
        .brand-logo {
            width: 38px;
            height: 38px;
            object-fit: contain;
        }
        .brand-title {
            font-weight: 700;
            letter-spacing: 0.4px;
            color: #fff;
            font-size: 1rem;
        }
        .brand-title span {
            color: var(--amber-400);
        }
        .hero-section {
            background: linear-gradient(135deg, var(--navy-950) 0%, var(--navy-800) 100%);
            color: #fff;
            padding: 5.5rem 0 4.5rem;
            position: relative;
            overflow: hidden;
        }
        .hero-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: rgba(251, 191, 36, 0.14);
            color: #fde68a;
            border: 1px solid rgba(251, 191, 36, 0.35);
            padding: 6px 14px;
            border-radius: 999px;
            font-size: 0.82rem;
            font-weight: 600;
        }
        .hero-card {
            background: rgba(255, 255, 255, 0.06);
            border: 1px solid rgba(255, 255, 255, 0.12);
            border-radius: 16px;
            padding: 1.75rem;
        }
        .feature-card {
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            background: #fff;
            padding: 1.5rem;
            height: 100%;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }
        .feature-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 24px rgba(15, 23, 42, 0.08);
        }
        .feature-icon {
            width: 44px;
            height: 44px;
            border-radius: 10px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.25rem;
            margin-bottom: 1rem;
        }
        .info-box {
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            padding: 1.75rem;
        }
        footer.landing-footer {
            background: var(--navy-900);
            color: rgba(255, 255, 255, 0.72);
            font-size: 0.875rem;
        }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark fixed-top landing-nav">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center gap-2" href="<?= BASE_URL ?>/">
            <img src="<?= BASE_URL ?>/assets/img/logo-karantina.png" alt="Logo BKHIT Kalsel" class="brand-logo">
            <span class="brand-title"><span>SIPUMA</span> KALSEL</span>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#landingNavbar" aria-controls="landingNavbar" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="landingNavbar">
            <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-2 my-2 my-lg-0">
                <li class="nav-item"><a class="nav-link" href="#tentang">Tentang</a></li>
                <li class="nav-item"><a class="nav-link" href="#fitur">Fitur Utama</a></li>
                <li class="nav-item"><a class="nav-link" href="#kontak">Informasi &amp; Kontak</a></li>
                <li class="nav-item ms-lg-2 mt-2 mt-lg-0">
                    <a href="<?= BASE_URL ?>/login.php" class="btn btn-warning btn-sm fw-semibold px-3">
                        <i class="bi bi-box-arrow-in-right me-1"></i>Masuk ke Sistem
                    </a>
                </li>
            </ul>
        </div>
    </div>
</nav>

<header class="hero-section">
    <div class="container pt-4">
        <div class="row align-items-center g-4">
            <div class="col-lg-7">
                <div class="hero-badge mb-3">
                    <i class="bi bi-shield-check"></i>
                    <span>Sistem Informasi Internal &bull; BKHIT Kalimantan Selatan</span>
                </div>
                <h1 class="display-5 fw-bold mb-3">
                    <span style="color:var(--amber-400)">SIPUMA</span> KALSEL
                </h1>
                <p class="lead text-light opacity-90 mb-3">
                    <?= APP_FULL_NAME ?>
                </p>
                <p class="text-light opacity-75 mb-4" style="max-width:600px;">
                    Aplikasi web internal untuk pencatatan publikasi kehumasan, pemantauan media eksternal,
                    dokumentasi agenda kegiatan, serta penyusunan laporan terpadu di lingkungan
                    <strong><?= APP_INSTANSI ?></strong>.
                </p>
                <div class="d-flex flex-wrap gap-2">
                    <a href="<?= BASE_URL ?>/login.php" class="btn btn-warning btn-lg fw-semibold px-4">
                        <i class="bi bi-box-arrow-in-right me-2"></i>Masuk ke Sistem
                    </a>
                    <a href="#fitur" class="btn btn-outline-light btn-lg px-4">
                        <i class="bi bi-grid me-2"></i>Lihat Fitur
                    </a>
                </div>
            </div>
            <div class="col-lg-5">
                <div class="hero-card">
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <img src="<?= BASE_URL ?>/assets/img/logo-karantina.png" alt="Logo Badan Karantina Indonesia" style="width:54px;height:54px;object-fit:contain;">
                        <div>
                            <div class="fw-bold text-white">Badan Karantina Indonesia</div>
                            <div class="small text-light opacity-75"><?= APP_INSTANSI ?></div>
                        </div>
                    </div>
                    <hr class="border-light opacity-25">
                    <ul class="list-unstyled mb-0 small text-light opacity-90 d-grid gap-2">
                        <li><i class="bi bi-check-circle-fill text-warning me-2"></i>Rekapitulasi pemberitaan per Wilayah Kerja &amp; Kategori</li>
                        <li><i class="bi bi-check-circle-fill text-warning me-2"></i>Monitoring media eksternal &amp; analisis isu publik</li>
                        <li><i class="bi bi-check-circle-fill text-warning me-2"></i>Pelaporan kegiatan &amp; cetak Berita Acara resmi</li>
                        <li><i class="bi bi-check-circle-fill text-warning me-2"></i>Laporan bulanan/tahunan siap cetak (PDF &amp; Excel)</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</header>

<section id="tentang" class="py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-10">
                <div class="info-box">
                    <div class="row align-items-center g-4">
                        <div class="col-md-8">
                            <span class="badge bg-primary-subtle text-primary mb-2">Tentang Aplikasi</span>
                            <h2 class="h4 fw-bold mb-2">Digitalisasi Dokumentasi Publikasi &amp; Kehumasan</h2>
                            <p class="text-secondary mb-0">
                                <?= APP_NAME ?> dikembangkan untuk membantu petugas kehumasan, admin pengelola, dan pimpinan
                                dalam mendokumentasikan seluruh aktivitas publikasi (berita website, media sosial resmi,
                                siaran pers/rilis, publikasi luar ruangan, serta agenda kegiatan) secara terstruktur, akurat,
                                dan mudah dievaluasi per periode.
                            </p>
                        </div>
                        <div class="col-md-4 text-md-end">
                            <div class="p-3 rounded-3 bg-light border text-start">
                                <div class="small text-muted">Status Akses</div>
                                <div class="fw-bold text-dark">Khusus Petugas / Internal</div>
                                <div class="small text-secondary mt-1">Memerlukan akun terdaftar untuk masuk ke dashboard pengelolaan data.</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<section id="fitur" class="py-5 bg-white border-top border-bottom">
    <div class="container">
        <div class="text-center mb-4">
            <span class="badge bg-primary-subtle text-primary mb-2">Modul Utama</span>
            <h2 class="h3 fw-bold">Fitur Utama <?= APP_NAME ?></h2>
            <p class="text-secondary mb-0">Dirancang sesuai kebutuhan pelaporan kehumasan <?= APP_SHORT ?></p>
        </div>
        <div class="row g-4">
            <div class="col-md-6 col-lg-4">
                <div class="feature-card">
                    <div class="feature-icon bg-primary-subtle text-primary"><i class="bi bi-newspaper"></i></div>
                    <h3 class="h6 fw-bold">Laporan Kehumasan</h3>
                    <p class="small text-secondary mb-0">Pencatatan rekap pemberitaan, ucapan hari besar, produk kehumasan, komunikasi internal, dan insight media sosial.</p>
                </div>
            </div>
            <div class="col-md-6 col-lg-4">
                <div class="feature-card">
                    <div class="feature-icon bg-success-subtle text-success"><i class="bi bi-broadcast-pin"></i></div>
                    <h3 class="h6 fw-bold">Monitoring &amp; Analisis Media</h3>
                    <p class="small text-secondary mb-0">Pemantauan pemberitaan media eksternal (nasional, lokal, internasional, radio) serta catatan analisis isu eksternal.</p>
                </div>
            </div>
            <div class="col-md-6 col-lg-4">
                <div class="feature-card">
                    <div class="feature-icon bg-warning-subtle text-warning"><i class="bi bi-file-earmark-text"></i></div>
                    <h3 class="h6 fw-bold">Laporan Publikasi BKHIT</h3>
                    <p class="small text-secondary mb-0">Penyusunan Nota Dinas laporan publikasi bulanan beserta rekap jumlah rilis dan publikasi luar ruangan.</p>
                </div>
            </div>
            <div class="col-md-6 col-lg-4">
                <div class="feature-card">
                    <div class="feature-icon bg-info-subtle text-info"><i class="bi bi-journal-check"></i></div>
                    <h3 class="h6 fw-bold">Agenda &amp; Berita Acara</h3>
                    <p class="small text-secondary mb-0">Pengajuan agenda kegiatan, verifikasi admin, dan cetak Berita Acara resmi berkop surat untuk setiap kegiatan.</p>
                </div>
            </div>
            <div class="col-md-6 col-lg-4">
                <div class="feature-card">
                    <div class="feature-icon bg-secondary-subtle text-dark"><i class="bi bi-bar-chart-line"></i></div>
                    <h3 class="h6 fw-bold">Laporan Rekapitulasi</h3>
                    <p class="small text-secondary mb-0">Matriks Wilayah Kerja &times; Kategori Berita, tren bulanan lintas modul, serta sebaran kanal publikasi siap cetak.</p>
                </div>
            </div>
            <div class="col-md-6 col-lg-4">
                <div class="feature-card">
                    <div class="feature-icon bg-danger-subtle text-danger"><i class="bi bi-shield-lock"></i></div>
                    <h3 class="h6 fw-bold">Hak Akses Terpisah</h3>
                    <p class="small text-secondary mb-0">Mendukung peran Petugas (User), Admin pengelola, dan Pimpinan untuk pemantauan data yang aman dan tertib.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<section id="kontak" class="py-5">
    <div class="container">
        <div class="row g-4 align-items-stretch">
            <div class="col-lg-7">
                <div class="info-box h-100">
                    <h2 class="h5 fw-bold mb-3"><i class="bi bi-building me-2 text-primary"></i>Informasi Instansi</h2>
                    <p class="mb-2 fw-semibold"><?= APP_INSTANSI ?></p>
                    <ul class="list-unstyled small text-secondary d-grid gap-2 mb-0">
                        <li><i class="bi bi-geo-alt me-2 text-primary"></i>Jl. Mayjend Sutoyo S. No. 1134, Banjarmasin 70118, Kalimantan Selatan</li>
                        <li><i class="bi bi-telephone me-2 text-primary"></i>(0511) 3361334, 3353980</li>
                        <li><i class="bi bi-envelope me-2 text-primary"></i>karantinaselatan@karantinaindonesia.go.id</li>
                        <li><i class="bi bi-globe me-2 text-primary"></i><a href="https://karantinaselatan.karantinaindonesia.go.id" target="_blank" rel="noopener noreferrer">https://karantinaselatan.karantinaindonesia.go.id</a></li>
                    </ul>
                </div>
            </div>
            <div class="col-lg-5">
                <div class="info-box h-100 d-flex flex-column justify-content-between">
                    <div>
                        <h2 class="h5 fw-bold mb-2"><i class="bi bi-info-circle me-2 text-primary"></i>Catatan Penggunaan</h2>
                        <p class="small text-secondary mb-3">
                            Situs ini merupakan proyek sistem informasi pelaporan internal (PKL Uniska 2026) untuk mendukung
                            dokumentasi publikasi <?= APP_SHORT ?>. Sistem ini tidak meminta data finansial, kata sandi perbankan,
                            maupun pendaftaran akun publik umum.
                        </p>
                    </div>
                    <div>
                        <a href="<?= BASE_URL ?>/login.php" class="btn btn-primary w-100 fw-semibold">
                            <i class="bi bi-box-arrow-in-right me-2"></i>Lanjut ke Halaman Login
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<footer class="landing-footer py-4">
    <div class="container d-flex flex-column flex-md-row justify-content-between align-items-center gap-2">
        <div>&copy; <?= date('Y') ?> <?= APP_NAME ?> &mdash; <?= APP_INSTANSI ?></div>
        <div>Created by Novia Aulianty | PKL Uniska 2026</div>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
