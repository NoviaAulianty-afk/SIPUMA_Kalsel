/* ============================================================
   SIPUMA KALSEL - Main App JavaScript
   ============================================================ */

$(document).ready(function () {

    // ---- Sidebar Toggle ----
    const sidebar = $('#sidebar');
    const pageContent = $('#page-content');
    // Overlay already in DOM (injected by header.php)
    const overlay = $('#sidebarOverlay');

    function isMobile() { return $(window).width() <= 991; }

    function updateToggleIcon() {
        const icon = $('#toggleIcon');
        if (isMobile()) {
            icon.attr('class', 'bi bi-list');
            icon.css('font-size', '1.2rem');
        } else {
            if (sidebar.hasClass('collapsed')) {
                icon.attr('class', 'bi bi-layout-sidebar-inset-reverse');
            } else {
                icon.attr('class', 'bi bi-layout-sidebar-inset');
            }
            icon.css('font-size', '1.1rem');
        }
    }

    $('#sidebarToggle').on('click', function () {
        if (isMobile()) {
            sidebar.toggleClass('mobile-open');
            overlay.toggleClass('active');
            const isOpen = sidebar.hasClass('mobile-open');
            $('html, body').toggleClass('sidebar-mobile-open', isOpen);
        } else {
            sidebar.toggleClass('collapsed');
            pageContent.toggleClass('expanded');
            localStorage.setItem('sidebarCollapsed', sidebar.hasClass('collapsed') ? '1' : '0');
        }
        updateToggleIcon();
    });

    overlay.on('click', function () {
        sidebar.removeClass('mobile-open');
        overlay.removeClass('active');
        $('html, body').removeClass('sidebar-mobile-open');
        updateToggleIcon();
    });

    // Prevent sidebar scroll from chaining/scrolling the main page on tablet & mobile
    overlay.on('touchmove wheel', function (e) {
        e.preventDefault();
    });
    sidebar.find('.sidebar-footer').on('touchmove wheel', function (e) {
        e.preventDefault();
    });
    sidebar.find('.sidebar-nav').on('wheel', function (e) {
        const el = this;
        const deltaY = e.originalEvent ? e.originalEvent.deltaY : 0;
        const atTop = el.scrollTop <= 0 && deltaY < 0;
        const atBottom = (el.scrollTop + el.clientHeight >= el.scrollHeight - 1) && deltaY > 0;
        if (el.scrollHeight <= el.clientHeight || atTop || atBottom) {
            e.preventDefault();
        }
    });

    // Restore sidebar state on load
    if (!isMobile() && localStorage.getItem('sidebarCollapsed') === '1') {
        sidebar.addClass('collapsed');
        pageContent.addClass('expanded');
    }

    updateToggleIcon();

    // ---- DataTables defaults ----
    if ($.fn.DataTable) {
        $.extend($.fn.dataTable.defaults, {
            language: {
                url: 'https://cdn.datatables.net/plug-ins/1.13.8/i18n/id.json'
            },
            pageLength: 25,
            responsive: true,
        });
    }

    // ---- Select2 ----
    if ($.fn.select2) {
        $('select.select2').select2({ theme: 'bootstrap-5', width: '100%' });
    }

    // ---- CSRF helpers ----
    function getCsrf() { return typeof CSRF_TOKEN !== 'undefined' ? CSRF_TOKEN : ''; }

    // ---- Generic delete confirm ----
    $(document).on('click', '.btn-delete', function (e) {
        e.preventDefault();
        const btn = $(this);
        const url = btn.attr('data-url') || btn.data('url');
        const rawLabel = btn.attr('data-label') || btn.data('label') || 'data ini';
        const label = $('<div>').text(String(rawLabel)).html();

        Swal.fire({
            title: 'Konfirmasi Hapus',
            html: `Apakah Anda yakin ingin menghapus <strong>${label}</strong>?`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc3545',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Ya, Hapus',
            cancelButtonText: 'Batal',
        }).then((result) => {
            if (result.isConfirmed) {
                if (!url) {
                    showToast('danger', 'Alamat penghapusan tidak ditemukan.');
                    return;
                }

                Swal.fire({
                    title: 'Menghapus data...',
                    text: 'Mohon tunggu, jangan tutup halaman ini.',
                    allowOutsideClick: false,
                    allowEscapeKey: false,
                    didOpen: () => Swal.showLoading()
                });

                $.ajax({
                    url: url,
                    type: 'POST',
                    dataType: 'json',
                    timeout: 60000,
                    data: { csrf_token: getCsrf(), _method: 'DELETE' }
                })
                    .done(function (res) {
                        Swal.close();
                        if (res && res.success) {
                            const row = btn.closest('tr');
                            const itemBox = btn.closest('.d-flex');
                            if (row.length && row.find('.btn-delete').length > 1 && itemBox.length) {
                                itemBox.remove();
                            } else if (row.length) {
                                const tableEl = row.closest('table');
                                if ($.fn.DataTable && $.fn.DataTable.isDataTable(tableEl)) {
                                    tableEl.DataTable().row(row).remove().draw(false);
                                } else {
                                    row.remove();
                                }
                            } else {
                                btn.closest('.card, .list-group-item').remove();
                            }
                            showToast('delete', res.message || 'Data berhasil dihapus.');
                        } else {
                            showToast('danger', (res && res.error) ? res.error : 'Gagal menghapus data.');
                        }
                    })
                    .fail(function (xhr) {
                        Swal.close();
                        const msg = xhr.responseJSON?.error
                            || (xhr.statusText === 'timeout'
                                ? 'Server terlalu lama merespons. Muat ulang halaman untuk memastikan status data sebelum mencoba lagi.'
                                : (xhr.status ? `Permintaan gagal (HTTP ${xhr.status}).` : 'Tidak dapat terhubung ke server.'));
                        showToast('danger', msg);
                    });
            }
        });
    });

    // ---- Toast Notification ----
    window.showToast = function (type, message) {
        const id = 'toast_' + Date.now();
        let resolvedType = type;
        if (resolvedType === 'success' && /diperbarui|diedit|diubah|diatur ulang/i.test(String(message))) {
            resolvedType = 'edit';
        }
        const bgClass = resolvedType === 'delete'
            ? 'text-bg-danger'
            : (resolvedType === 'edit' ? 'text-white' : `text-bg-${resolvedType}`);
        const customStyle = resolvedType === 'edit' ? ' style="background-color:#f97316;"' : '';
        const icons = {
            success: '✅',
            danger: '❌',
            delete: '<i class="bi bi-trash-fill me-1"></i>',
            edit: '<i class="bi bi-pencil-fill me-1"></i>',
            warning: '⚠️',
            info: 'ℹ️'
        };
        const html = `
        <div id="${id}" class="toast align-items-center ${bgClass} border-0 show"${customStyle} role="alert" aria-live="assertive" data-bs-autohide="true" data-bs-delay="4000">
            <div class="d-flex">
                <div class="toast-body">${icons[resolvedType] || ''} ${message}</div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
            </div>
        </div>`;
        let container = $('#toastContainer');
        if (!container.length) {
            container = $('<div class="toast-container position-fixed bottom-0 end-0 p-3" id="toastContainer"></div>').appendTo('body');
        }
        container.append(html);
        const toastEl = document.getElementById(id);
        const bsToast = new bootstrap.Toast(toastEl);
        bsToast.show();
        toastEl.addEventListener('hidden.bs.toast', () => toastEl.remove());
    };

    $(document).on('click', '.btn-download-excel', async function (event) {
        event.preventDefault();
        const button = this;
        if (button.dataset.downloading === 'true') return;

        const originalContent = button.innerHTML;
        button.dataset.downloading = 'true';
        button.setAttribute('aria-disabled', 'true');
        button.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>Menyiapkan Excel...';
        showToast('info', 'Sedang menyiapkan file Excel.');

        try {
            const response = await fetch(button.href, { credentials: 'same-origin' });
            if (!response.ok) {
                throw new Error(`Server mengembalikan status ${response.status}.`);
            }

            const contentType = response.headers.get('Content-Type') || '';
            if (!contentType.includes('spreadsheetml') && !contentType.includes('application/octet-stream')) {
                throw new Error('Server tidak mengirim file Excel. Silakan coba lagi.');
            }

            const blob = await response.blob();
            if (blob.size === 0) {
                throw new Error('File Excel kosong dan tidak dapat diunduh.');
            }

            const disposition = response.headers.get('Content-Disposition') || '';
            const filenameMatch = disposition.match(/filename="?([^";]+)"?/i);
            const filename = filenameMatch ? filenameMatch[1] : 'laporan.xlsx';
            const downloadUrl = URL.createObjectURL(blob);
            const downloadLink = document.createElement('a');
            downloadLink.href = downloadUrl;
            downloadLink.download = filename;
            document.body.appendChild(downloadLink);
            downloadLink.click();
            downloadLink.remove();
            setTimeout(() => URL.revokeObjectURL(downloadUrl), 60000);

            showToast('success', 'File Excel berhasil dibuat dan unduhan telah dimulai.');
        } catch (error) {
            console.error('Excel download failed:', error);
            showToast('danger', error.message || 'Unduhan Excel gagal. Silakan coba lagi.');
        } finally {
            button.innerHTML = originalContent;
            button.removeAttribute('aria-disabled');
            delete button.dataset.downloading;
        }
    });

    // Show pending toast after reload (e.g. after delete) so it lasts full 4000ms
    try {
        const rawPending = sessionStorage.getItem('pendingToast');
        if (rawPending) {
            sessionStorage.removeItem('pendingToast');
            const pt = JSON.parse(rawPending);
            if (pt && pt.message) {
                showToast(pt.type || 'success', pt.message);
            }
        }
    } catch (e) {}

    // Show flash message if present in URL and clean it so reloads don't replay old messages
    const params = new URLSearchParams(window.location.search);
    if (params.get('success')) showToast('success', decodeURIComponent(params.get('success')));
    if (params.get('error')) showToast('danger', decodeURIComponent(params.get('error')));
    if ((params.has('success') || params.has('error')) && window.history && window.history.replaceState) {
        const cleanUrl = new URL(window.location.href);
        cleanUrl.searchParams.delete('success');
        cleanUrl.searchParams.delete('error');
        window.history.replaceState({}, document.title, cleanUrl.toString());
    }

    // ---- Image preview ----
    $(document).on('change', 'input[type=file].img-input', function () {
        const file = this.files[0];
        if (!file) return;
        const target = $($(this).data('preview'));
        if (!target.length) return;
        const reader = new FileReader();
        reader.onload = (e) => {
            target.attr('src', e.target.result).removeClass('d-none');
            target.closest('.img-preview-wrap').removeClass('d-none');
            const removeInput = $(this).data('remove');
            if (removeInput) $(removeInput).val('0');
        };
        reader.readAsDataURL(file);
    });

    // ---- Remove image preview (X button) ----
    $(document).on('click', '.btn-remove-img', function () {
        const btn = $(this);
        const wrap = btn.closest('.img-preview-wrap');
        const existingSel = btn.data('existing');
        const fileSel = btn.data('file');
        const removeSel = btn.data('remove');

        if (existingSel) $(existingSel).val('');
        if (fileSel) $(fileSel).val('');
        if (removeSel) $(removeSel).val('1');

        wrap.find('img').attr('src', '').addClass('d-none');
        wrap.addClass('d-none');
    });

    // ---- Kategori Berita: "Lainnya" toggle ----
    $(document).on('change', '#selectKategori', function () {
        const wrap  = $('#kategoriCustomWrap');
        const input = $('#kategoriCustomInput');
        if ($(this).val() === 'lainnya') {
            wrap.removeClass('d-none');
            input.prop('required', true).focus();
        } else {
            wrap.addClass('d-none');
            input.prop('required', false).val('');
        }
    });

    // ---- Bukti type toggle (link / gambar) ----
    $(document).on('change', 'input[name="bukti_type"]', function () {
        const val = $(this).val();
        const form = $(this).closest('form, .modal-body');
        form.find('.bukti-link-group').toggleClass('d-none', val !== 'link');
        form.find('.bukti-gambar-group').toggleClass('d-none', val !== 'gambar');
    });

    // Trigger on page load
    $('input[name="bukti_type"]:checked').trigger('change');
});
