<?php
// includes/footer.php
?>
        </div><!-- /container-fluid -->
    </div><!-- /page-content -->
</div><!-- /wrapper -->

<!-- jQuery -->
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<!-- Bootstrap Bundle -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<!-- DataTables -->
<script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/dataTables.bootstrap5.min.js"></script>
<!-- Select2 -->
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<!-- SweetAlert2 -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<!-- App JS -->
<script src="<?= BASE_URL ?>/assets/js/app.js?v=<?= filemtime(__DIR__ . '/../assets/js/app.js') ?>"></script>
<script>
    const BASE_URL = '<?= BASE_URL ?>';
    const CSRF_TOKEN = '<?= csrfToken() ?>';

    const reportSectionId = window.location.hash.slice(1);
    const reportSection = reportSectionId ? document.getElementById(reportSectionId) : null;
    if (reportSection && reportSection.classList.contains('report-section-anchor')) {
        reportSection.classList.add('report-section-highlight');
        window.setTimeout(function () {
            reportSection.classList.remove('report-section-highlight');
        }, 3000);
    }

    const editedRowTarget = document.getElementById('edited-row-target');
    if (editedRowTarget) {
        window.setTimeout(function () {
            editedRowTarget.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }, 150);
        window.setTimeout(function () {
            editedRowTarget.classList.remove('edited-row-highlight');
            editedRowTarget.querySelectorAll('.edited-badge, .badge.bg-warning').forEach(function (el) {
                el.style.transition = 'opacity 0.4s ease';
                el.style.opacity = '0';
                window.setTimeout(function () { el.remove(); }, 400);
            });
        }, 4000);
        if (window.history && window.history.replaceState) {
            const cleanUrl = new URL(window.location.href);
            cleanUrl.searchParams.delete('edited_type');
            cleanUrl.searchParams.delete('edited_id');
            cleanUrl.searchParams.delete('highlight_mode');
            window.history.replaceState({}, document.title, cleanUrl.toString());
        }
    }

    const backButton = document.getElementById('backButton');
    if (backButton) {
        backButton.addEventListener('click', function () {
            const targetUrl = backButton.dataset.backUrl || (BASE_URL + '/pages/dashboard.php');
            if (targetUrl.indexOf('/pages/dashboard.php') !== -1) {
                sessionStorage.setItem('openDashboardMenu', '1');
                localStorage.setItem('sidebarCollapsed', '0');
            }
            window.location.assign(targetUrl);
        });
    }

    if (
        window.location.pathname.endsWith('/pages/dashboard.php') &&
        sessionStorage.getItem('openDashboardMenu') === '1'
    ) {
        sessionStorage.removeItem('openDashboardMenu');
        const sidebar = document.getElementById('sidebar');
        const pageContent = document.getElementById('page-content');
        const sidebarOverlay = document.getElementById('sidebarOverlay');

        if (window.innerWidth <= 991) {
            sidebar.classList.add('mobile-open');
            sidebarOverlay.classList.add('active');
        } else {
            sidebar.classList.remove('collapsed');
            pageContent.classList.remove('expanded');
            localStorage.setItem('sidebarCollapsed', '0');
        }
    }

    document.addEventListener('DOMContentLoaded', function () {
        const centerCols = new Set([
            'no', 'status', 'aksi', 'link', 'link hasil', 'ig', 'fb', 'tiktok',
            'youtube', 'website', 'role', 'jumlah', 'tanggal', 'waktu',
            'waktu unggah', 'foto', 'dokumentasi', 'gambar', 'tangkapan layar',
            'status verifikasi', 'verifikasi admin', 'bergabung', 'berita',
            'non-berita', 'media eksternal', 'wilker', 'kategori',
            'nomor rilis', 'jenis', 'jenis kegiatan', 'jenis media', 'jenis publikasi'
        ]);
        const actionCols = new Set(['aksi', 'verifikasi admin']);
        document.querySelectorAll('table.table').forEach(function (tbl) {
            const thead = tbl.querySelector('thead');
            const tbody = tbl.querySelector('tbody');
            if (!thead || !tbody) return;
            const headRows = thead.querySelectorAll('tr');
            if (headRows.length === 1) {
                const ths = Array.from(headRows[0].children);
                const targetIdx = [];
                const actionIdx = [];
                ths.forEach(function (th, idx) {
                    const label = th.textContent.replace(/\s+/g, ' ').trim().toLowerCase();
                    if (centerCols.has(label)) {
                        targetIdx.push(idx);
                    }
                    if (actionCols.has(label)) {
                        actionIdx.push(idx);
                    }
                });
                if (targetIdx.length > 0 || actionIdx.length > 0) {
                    tbody.querySelectorAll('tr').forEach(function (tr) {
                        const cells = tr.children;
                        if (cells.length === 1 && cells[0].hasAttribute('colspan')) return;
                        targetIdx.forEach(function (idx) {
                            if (cells[idx]) {
                                cells[idx].classList.add('text-center');
                            }
                        });
                        actionIdx.forEach(function (idx) {
                            if (cells[idx]) {
                                cells[idx].classList.add('table-action-cell');
                            }
                        });
                    });
                }
            } else if (headRows.length > 1) {
                // Tabel dengan header bertingkat (colspan/rowspan): ratakan tengah kolom No (0), Tanggal (2), dan Aksi (terakhir)
                tbody.querySelectorAll('tr').forEach(function (tr) {
                    const cells = tr.children;
                    if (cells.length === 1 && cells[0].hasAttribute('colspan')) return;
                    if (cells[0]) cells[0].classList.add('text-center');
                    if (cells[2]) cells[2].classList.add('text-center');
                    if (cells.length > 3) {
                        cells[cells.length - 1].classList.add('text-center', 'table-action-cell');
                    }
                });
            }
        });
    });

<?php if (isPimpinan()): ?>
    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('table').forEach(function (tbl) {
            const thead = tbl.querySelector('thead');
            if (!thead) return;
            const firstRow = thead.querySelector('tr');
            if (!firstRow) return;
            const ths = Array.from(firstRow.children);
            const aksiIdx = ths.findIndex(function (th) {
                return th.textContent.trim().toLowerCase() === 'aksi';
            });
            if (aksiIdx === -1) return;
            ths[aksiIdx].style.display = 'none';
            const tbody = tbl.querySelector('tbody');
            if (tbody) {
                tbody.querySelectorAll('tr').forEach(function (tr) {
                    const cells = tr.children;
                    if (cells.length === 1 && cells[0].hasAttribute('colspan')) {
                        const cs = parseInt(cells[0].getAttribute('colspan'), 10);
                        if (cs > 1) cells[0].setAttribute('colspan', String(cs - 1));
                    } else if (cells.length > aksiIdx) {
                        cells[aksiIdx].style.display = 'none';
                    }
                });
            }
        });
    });
<?php endif; ?>

    window.addEventListener('pageshow', function (event) {
        if (event.persisted) {
            window.location.reload();
        }
    });

    document.addEventListener('click', function (event) {
        const logoutEl = event.target.closest('.sidebar-logout, .sidebar-logout-trigger');
        if (!logoutEl) return;
        event.preventDefault();
        const logoutHref = logoutEl.getAttribute('href') || (BASE_URL + '/logout.php');
        if (window.Swal) {
            Swal.fire({
                title: 'Keluar dari Sistem?',
                text: 'Anda harus login kembali untuk mengakses aplikasi.',
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#dc2626',
                cancelButtonColor: '#64748b',
                confirmButtonText: 'Ya, Keluar',
                cancelButtonText: 'Batal'
            }).then(function (result) {
                if (result.isConfirmed) {
                    window.location.replace(logoutHref);
                }
            });
        } else if (window.confirm('Yakin ingin keluar dari sistem?')) {
            window.location.replace(logoutHref);
        }
    });
</script>
</body>
</html>
