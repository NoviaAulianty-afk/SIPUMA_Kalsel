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
$logoutNotice = isset($_GET['logout']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="SIPUMA KALSEL (Sistem Informasi Publikasi dan Monitoring Media Kalimantan Selatan) adalah aplikasi pengelolaan publikasi kehumasan, monitoring media, dan pelaporan kegiatan internal Balai Karantina Hewan, Ikan, dan Tumbuhan Kalimantan Selatan.">
    <title><?= APP_NAME ?> — <?= APP_FULL_NAME ?></title>
    <?php if (!$logoutNotice): ?>
    <script>
    (function () {
        try {
            if (sessionStorage.getItem('sipuma_exit_on_back') === '1') {
                var navEntries = window.performance && window.performance.getEntriesByType ? window.performance.getEntriesByType('navigation') : [];
                var isBackNav = (navEntries.length && navEntries[0].type === 'back_forward') || (window.performance && window.performance.navigation && window.performance.navigation.type === 2);
                if (isBackNav) {
                    document.documentElement.style.display = 'none';
                    window.history.back();
                } else {
                    sessionStorage.removeItem('sipuma_exit_on_back');
                }
            }
        } catch (e) {}
    })();
    window.addEventListener('pageshow', function (event) {
        if (event.persisted) {
            try {
                if (sessionStorage.getItem('sipuma_exit_on_back') === '1') {
                    document.documentElement.style.display = 'none';
                    window.history.back();
                }
            } catch (e) {}
        }
    });
    </script>
    <?php endif; ?>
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
        html, body {
            overflow-x: clip;
            scroll-behavior: smooth;
        }
        section[id] {
            scroll-margin-top: 76px;
        }
        body {
            font-family: 'Segoe UI', system-ui, -apple-system, Arial, sans-serif;
            color: #1e293b;
            background: #f8fafc;
        }
        .landing-nav {
            background: rgba(15, 23, 42, 0.98);
            backdrop-filter: blur(8px);
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
        }
        .brand-logo {
            width: 36px;
            height: 36px;
            object-fit: cover;
            border-radius: 50%;
        }
        .hero-logo {
            width: 52px;
            height: 52px;
            object-fit: cover;
            border-radius: 50%;
            flex-shrink: 0;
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
            padding: 3.5rem 0;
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
            font-size: 0.8rem;
            font-weight: 600;
        }
        .hero-card {
            background: rgba(255, 255, 255, 0.06);
            border: 1px solid rgba(255, 255, 255, 0.12);
            border-radius: 16px;
            padding: 1.5rem;
        }
        .feature-card {
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            background: #fff;
            padding: 1.35rem;
            height: 100%;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }
        .feature-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 24px rgba(15, 23, 42, 0.08);
        }
        .feature-icon {
            width: 42px;
            height: 42px;
            border-radius: 10px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
            margin-bottom: 0.85rem;
        }
        .info-box {
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            padding: 1.5rem;
        }
        .contact-icon-btn {
            width: 46px;
            height: 46px;
            border-radius: 12px;
            border: 1px solid #cbd5e1;
            background: #f8fafc;
            color: var(--navy-800);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
            cursor: pointer;
            transition: all 0.18s ease;
        }
        .contact-icon-btn:hover,
        .contact-icon-btn.active {
            background: var(--blue-600);
            border-color: var(--blue-600);
            color: #fff;
            transform: translateY(-2px);
        }
        .contact-detail-panel {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 0.85rem 1rem;
            font-size: 0.9rem;
        }
        footer.landing-footer {
            background: var(--navy-900);
            color: rgba(255, 255, 255, 0.72);
            font-size: 0.85rem;
        }
        .landing-wrap {
            width: 100%;
            max-width: 1600px;
            margin-left: auto;
            margin-right: auto;
        }
        @media (max-width: 575.98px) {
            .hero-section { padding: 2.5rem 0; }
            .hero-card, .info-box { padding: 1.2rem; }
        }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark sticky-top landing-nav">
    <div class="container-fluid landing-wrap px-3 px-md-4 px-xl-5">
        <a class="navbar-brand d-flex align-items-center gap-2" href="<?= BASE_URL ?>/">
            <img src="<?= BASE_URL ?>/assets/img/logo-karantina.png" alt="Logo BKHIT Kalsel" class="brand-logo">
            <span class="brand-title"><span>SIPUMA</span> KALSEL</span>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#landingNavbar" aria-controls="landingNavbar" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="landingNavbar">
            <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-2 py-2 py-lg-0">
                <li class="nav-item"><a class="nav-link" href="#tentang">Tentang</a></li>
                <li class="nav-item"><a class="nav-link" href="#fitur">Fitur Utama</a></li>
                <li class="nav-item"><a class="nav-link" href="#kontak">Informasi &amp; Kontak</a></li>
            </ul>
        </div>
    </div>
</nav>

<?php if ($logoutNotice): ?>
<div class="alert alert-success alert-dismissible fade show rounded-0 mb-0 text-center py-2 small" role="alert" id="logoutNoticeBanner">
    <i class="bi bi-check-circle-fill me-1"></i>Anda berhasil keluar dari sistem.
    <button type="button" class="btn-close py-2" data-bs-dismiss="alert" aria-label="Tutup"></button>
</div>
<script>
try { sessionStorage.setItem('sipuma_exit_on_back', '1'); } catch (e) {}
if (window.history && window.history.replaceState) {
    window.history.replaceState({}, document.title, <?= json_encode(BASE_URL . '/') ?>);
}
setTimeout(function () {
    const banner = document.getElementById('logoutNoticeBanner');
    if (banner && typeof bootstrap !== 'undefined') {
        bootstrap.Alert.getOrCreateInstance(banner).close();
    } else if (banner) {
        banner.remove();
    }
}, 3000);
</script>
<?php endif; ?>

<header class="hero-section">
    <div class="container-fluid landing-wrap px-3 px-md-4 px-xl-5">
        <div class="row align-items-center g-4">
            <div class="col-12 col-lg-7">
                <div class="hero-badge mb-3">
                    <i class="bi bi-shield-check"></i>
                    <span>Sistem Informasi Internal &bull; BKHIT Kalimantan Selatan</span>
                </div>
                <h1 class="display-6 fw-bold mb-2">
                    <span style="color:var(--amber-400)">SIPUMA</span> KALSEL
                </h1>
                <p class="fs-5 text-light opacity-90 mb-3">
                    <?= APP_FULL_NAME ?>
                </p>
                <p class="text-light opacity-75 mb-4" style="max-width:600px;">
                    Aplikasi web internal untuk pencatatan publikasi kehumasan, pemantauan media eksternal,
                    dokumentasi agenda kegiatan, serta penyusunan laporan terpadu di lingkungan
                    <strong><?= APP_INSTANSI ?></strong>.
                </p>
                <div class="d-flex flex-wrap gap-2">
                    <a href="<?= BASE_URL ?>/login.php" class="btn btn-warning btn-lg fw-semibold px-4">
                        <i class="bi bi-box-arrow-in-right me-2"></i>Login
                    </a>
                    <a href="#fitur" class="btn btn-outline-light btn-lg px-4">
                        <i class="bi bi-grid me-2"></i>Lihat Fitur
                    </a>
                </div>
            </div>
            <div class="col-12 col-lg-5">
                <div class="hero-card">
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <img src="<?= BASE_URL ?>/assets/img/logo-karantina.png" alt="Logo Badan Karantina Indonesia" class="hero-logo">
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
    <div class="container-fluid landing-wrap px-3 px-md-4 px-xl-5">
        <div class="info-box">
            <div class="row align-items-center g-4">
                <div class="col-12 col-md-8">
                    <span class="badge bg-primary-subtle text-primary mb-2">Tentang Aplikasi</span>
                    <h2 class="h4 fw-bold mb-2">Digitalisasi Dokumentasi Publikasi &amp; Kehumasan</h2>
                    <p class="text-secondary mb-0">
                        <?= APP_NAME ?> dikembangkan untuk membantu petugas kehumasan, admin pengelola, dan pimpinan
                        dalam mendokumentasikan seluruh aktivitas publikasi (berita website, media sosial resmi,
                        siaran pers/rilis, publikasi luar ruangan, serta agenda kegiatan) secara terstruktur, akurat,
                        dan mudah dievaluasi per periode.
                    </p>
                </div>
                <div class="col-12 col-md-4">
                    <div class="p-3 rounded-3 bg-light border">
                        <div class="small text-muted">Status Akses</div>
                        <div class="fw-bold text-dark">Khusus Petugas / Internal</div>
                        <div class="small text-secondary mt-1">Memerlukan akun terdaftar untuk masuk ke dashboard pengelolaan data.</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<section id="fitur" class="py-5 bg-white border-top border-bottom">
    <div class="container-fluid landing-wrap px-3 px-md-4 px-xl-5">
        <div class="text-center mb-4">
            <span class="badge bg-primary-subtle text-primary mb-2">Modul Utama</span>
            <h2 class="h3 fw-bold">Fitur Utama <?= APP_NAME ?></h2>
            <p class="text-secondary mb-0">Dirancang sesuai kebutuhan pelaporan kehumasan <?= APP_SHORT ?></p>
        </div>
        <div class="row g-3 g-md-4">
            <div class="col-12 col-md-6 col-lg-4">
                <div class="feature-card">
                    <div class="feature-icon bg-primary-subtle text-primary"><i class="bi bi-newspaper"></i></div>
                    <h3 class="h6 fw-bold">Laporan Kehumasan</h3>
                    <p class="small text-secondary mb-0">Pencatatan rekap pemberitaan, ucapan hari besar, produk kehumasan, komunikasi internal, dan insight media sosial.</p>
                </div>
            </div>
            <div class="col-12 col-md-6 col-lg-4">
                <div class="feature-card">
                    <div class="feature-icon bg-success-subtle text-success"><i class="bi bi-broadcast-pin"></i></div>
                    <h3 class="h6 fw-bold">Monitoring &amp; Analisis Media</h3>
                    <p class="small text-secondary mb-0">Pemantauan pemberitaan media eksternal (nasional, lokal, internasional, radio) serta catatan analisis isu eksternal.</p>
                </div>
            </div>
            <div class="col-12 col-md-6 col-lg-4">
                <div class="feature-card">
                    <div class="feature-icon bg-warning-subtle text-warning"><i class="bi bi-file-earmark-text"></i></div>
                    <h3 class="h6 fw-bold">Laporan Publikasi BKHIT</h3>
                    <p class="small text-secondary mb-0">Penyusunan Nota Dinas laporan publikasi bulanan beserta rekap jumlah rilis dan publikasi luar ruangan.</p>
                </div>
            </div>
            <div class="col-12 col-md-6 col-lg-4">
                <div class="feature-card">
                    <div class="feature-icon bg-info-subtle text-info"><i class="bi bi-journal-check"></i></div>
                    <h3 class="h6 fw-bold">Agenda &amp; Berita Acara</h3>
                    <p class="small text-secondary mb-0">Pengajuan agenda kegiatan, verifikasi admin, dan cetak Berita Acara resmi berkop surat untuk setiap kegiatan.</p>
                </div>
            </div>
            <div class="col-12 col-md-6 col-lg-4">
                <div class="feature-card">
                    <div class="feature-icon bg-secondary-subtle text-dark"><i class="bi bi-bar-chart-line"></i></div>
                    <h3 class="h6 fw-bold">Laporan Rekapitulasi</h3>
                    <p class="small text-secondary mb-0">Matriks Wilayah Kerja &times; Kategori Berita, tren bulanan lintas modul, serta sebaran kanal publikasi siap cetak.</p>
                </div>
            </div>
            <div class="col-12 col-md-6 col-lg-4">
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
    <div class="container-fluid landing-wrap px-3 px-md-4 px-xl-5">
        <div class="row g-4 align-items-stretch">
            <div class="col-12 col-lg-7">
                <div class="info-box h-100 d-flex flex-column justify-content-between">
                    <div>
                        <h2 class="h5 fw-bold mb-1"><i class="bi bi-building me-2 text-primary"></i>Informasi Instansi</h2>
                        <p class="mb-3 text-secondary small"><?= APP_INSTANSI ?> &mdash; klik ikon untuk melihat detail kontak:</p>
                        <div class="d-flex flex-wrap gap-2 mb-3">
                            <a href="https://www.google.com/maps/search/?api=1&amp;query=Balai+Karantina+Hewan+Ikan+dan+Tumbuhan+Kalimantan+Selatan+Jl.+Mayjend+Sutoyo+S.+No.+1134+Banjarmasin"
                               target="_blank" rel="noopener noreferrer"
                               class="contact-icon-btn text-decoration-none"
                               title="Lokasi Kantor (Google Maps)" aria-label="Lokasi Kantor">
                                <i class="bi bi-geo-alt"></i>
                            </a>
                            <button type="button" class="contact-icon-btn" id="btnToggleKontakTelp"
                                    title="Telepon &amp; WhatsApp UPT" aria-label="Telepon dan WhatsApp UPT">
                                <i class="bi bi-telephone"></i>
                            </button>
                            <a href="mailto:karantinakalsel@karantinaindonesia.go.id"
                               class="contact-icon-btn text-decoration-none"
                               title="Email: karantinakalsel@karantinaindonesia.go.id" aria-label="Email Resmi">
                                <i class="bi bi-envelope"></i>
                            </a>
                            <a href="https://karantinaindonesia.go.id/kalimantan-selatan"
                               target="_blank" rel="noopener noreferrer"
                               class="contact-icon-btn text-decoration-none"
                               title="Website Resmi BKHIT Kalimantan Selatan" aria-label="Website Resmi">
                                <i class="bi bi-globe"></i>
                            </a>
                        </div>
                    </div>
                    <div id="contactDetailBox" class="contact-detail-panel d-none">
                        <div class="small text-muted fw-semibold mb-1">Kontak Telepon &amp; WhatsApp UPT</div>
                        <ul class="list-unstyled mb-0 d-grid gap-1">
                            <li>Telp Kantor: <a href="tel:05113361334" class="text-decoration-none fw-semibold">(0511) 3361334</a></li>
                            <li>Telp Alternatif: <a href="tel:051133533980" class="text-decoration-none fw-semibold">(0511) 33533980</a></li>
                            <li>WhatsApp / Kontak UPT: <a href="https://wa.me/628115100909" target="_blank" rel="noopener noreferrer" class="text-decoration-none fw-semibold">08115100909</a></li>
                        </ul>
                    </div>
                </div>
            </div>
            <div class="col-12 col-lg-5">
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
                            <i class="bi bi-box-arrow-in-right me-2"></i>Login
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<footer class="landing-footer py-4">
    <div class="container-fluid landing-wrap px-3 px-md-4 px-xl-5 d-flex flex-column flex-md-row justify-content-between align-items-center text-center text-md-start gap-2">
        <div>&copy; <?= date('Y') ?> <?= APP_NAME ?> &mdash; <?= APP_INSTANSI ?></div>
        <div>Created by Novia Aulianty | PKL Uniska 2026</div>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('a[href*="login.php"]').forEach(function (loginLink) {
        loginLink.addEventListener('click', function () {
            try { sessionStorage.removeItem('sipuma_exit_on_back'); } catch (err) {}
        });
    });

    const contactBtns = document.querySelectorAll('.contact-icon-btn');
    const btnTelp = document.getElementById('btnToggleKontakTelp');
    const box = document.getElementById('contactDetailBox');
    let flashTimer = null;

    function clearAllContactActive() {
        if (flashTimer) {
            clearTimeout(flashTimer);
            flashTimer = null;
        }
        contactBtns.forEach(function (b) { b.classList.remove('active'); });
    }

    contactBtns.forEach(function (btn) {
        btn.addEventListener('click', function () {
            clearAllContactActive();
            if (btn === btnTelp) {
                const willOpen = box.classList.contains('d-none');
                box.classList.toggle('d-none', !willOpen);
                btnTelp.classList.toggle('active', willOpen);
            } else {
                if (box) box.classList.add('d-none');
                btn.classList.add('active');
                flashTimer = setTimeout(function () {
                    btn.classList.remove('active');
                    flashTimer = null;
                }, 700);
            }
        });
    });

    window.addEventListener('blur', function () {
        clearAllContactActive();
    });

    document.addEventListener('visibilitychange', function () {
        if (document.hidden) {
            clearAllContactActive();
        }
    });

    // Smooth scroll tepat ke awal judul bagian & tutup navbar di layar kecil
    document.querySelectorAll('a[href^="#"]').forEach(function (link) {
        link.addEventListener('click', function (e) {
            const targetId = link.getAttribute('href');
            if (!targetId || targetId === '#') return;
            const targetEl = document.querySelector(targetId);
            if (!targetEl) return;

            e.preventDefault();
            const navCollapse = document.getElementById('landingNavbar');
            const isMobileOpen = navCollapse && navCollapse.classList.contains('show');
            if (isMobileOpen && typeof bootstrap !== 'undefined') {
                bootstrap.Collapse.getOrCreateInstance(navCollapse).hide();
            }

            const performScroll = function () {
                const navEl = document.querySelector('.landing-nav');
                const navH = navEl ? navEl.offsetHeight : 64;
                const top = targetEl.getBoundingClientRect().top + window.pageYOffset - navH - 8;
                window.scrollTo({ top: Math.max(0, top), behavior: 'smooth' });
            };

            if (isMobileOpen) {
                setTimeout(performScroll, 260);
            } else {
                performScroll();
            }
        });
    });
});
</script>
</body>
</html>
