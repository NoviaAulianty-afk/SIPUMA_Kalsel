<?php
// includes/report_detail_modal.php

function renderReportDetailButton(string $title, string $editUrl, array $fields, string $extraClass = 'me-1'): string
{
    $json = htmlspecialchars(json_encode($fields, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), ENT_QUOTES, 'UTF-8');
    $safeTitle = htmlspecialchars($title, ENT_QUOTES, 'UTF-8');
    $safeUrl   = htmlspecialchars($editUrl, ENT_QUOTES, 'UTF-8');
    $cls       = trim('btn btn-sm btn-info text-white btn-action js-report-detail-btn ' . $extraClass);

    return '<button type="button" class="' . $cls . '" title="Lihat Detail &amp; Edit"'
        . ' data-detail-title="' . $safeTitle . '"'
        . ' data-edit-url="' . $safeUrl . '"'
        . ' data-detail-fields="' . $json . '">'
        . '<i class="bi bi-eye"></i></button>';
}

function renderReportDetailModal(): void
{
    if (!isAdmin()) {
        return;
    }
    ?>
<div class="modal fade" id="reportDetailModal" tabindex="-1" aria-labelledby="reportDetailModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header bg-light">
                <h5 class="modal-title fw-bold" id="reportDetailModalLabel">
                    <i class="bi bi-eye text-info me-2"></i><span id="reportDetailTitleText">Detail Data</span>
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <div class="table-responsive">
                    <table class="table table-sm table-bordered align-middle mb-0">
                        <tbody id="reportDetailBody"></tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer d-flex justify-content-between">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Tutup</button>
                <a href="#" id="reportDetailEditBtn" class="btn btn-warning btn-sm fw-semibold">
                    <i class="bi bi-pencil me-1"></i>Edit
                </a>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const modalEl = document.getElementById('reportDetailModal');
    if (!modalEl || typeof bootstrap === 'undefined') return;

    const modalInstance = bootstrap.Modal.getOrCreateInstance(modalEl);
    const titleEl = document.getElementById('reportDetailTitleText');
    const bodyEl  = document.getElementById('reportDetailBody');
    const editBtn = document.getElementById('reportDetailEditBtn');

    document.addEventListener('click', function (e) {
        const btn = e.target.closest('.js-report-detail-btn');
        if (!btn) return;

        const title = btn.getAttribute('data-detail-title') || 'Detail Data';
        const editUrl = btn.getAttribute('data-edit-url') || '#';
        let fields = [];
        try {
            fields = JSON.parse(btn.getAttribute('data-detail-fields') || '[]');
        } catch (err) {
            fields = [];
        }

        titleEl.textContent = title;
        editBtn.setAttribute('href', editUrl);
        bodyEl.innerHTML = '';

        fields.forEach(function (item) {
            const tr = document.createElement('tr');
            const th = document.createElement('th');
            th.className = 'bg-light text-nowrap';
            th.style.width = '30%';
            th.textContent = item.label || '';

            const td = document.createElement('td');
            const val = (item.value === null || item.value === undefined) ? '' : String(item.value).trim();

            if (!val) {
                td.innerHTML = '<span class="text-muted">-</span>';
            } else if (item.type === 'link') {
                const a = document.createElement('a');
                a.href = val;
                a.target = '_blank';
                a.rel = 'noopener noreferrer';
                a.textContent = val;
                a.className = 'text-break';
                td.appendChild(a);
            } else if (item.type === 'image') {
                const a = document.createElement('a');
                a.href = val;
                a.target = '_blank';
                a.rel = 'noopener noreferrer';
                const img = document.createElement('img');
                img.src = val;
                img.alt = item.label || 'Lampiran';
                img.style.maxHeight = '140px';
                img.style.maxWidth = '100%';
                img.className = 'rounded border';
                a.appendChild(img);
                td.appendChild(a);
            } else {
                td.style.whiteSpace = 'pre-line';
                td.textContent = val;
            }

            tr.appendChild(th);
            tr.appendChild(td);
            bodyEl.appendChild(tr);
        });

        modalInstance.show();
    });
});
</script>
<?php
}
