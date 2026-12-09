<?php
// includes/report_detail_modal.php

function renderReportDetailLink(string $detailUrl, string $editUrl = '', string $extraClass = 'me-1'): string
{
    if (!isAdmin() && $editUrl !== '') {
        $safeEditUrl = htmlspecialchars($editUrl, ENT_QUOTES, 'UTF-8');
        $cls         = trim('btn btn-sm btn-warning btn-action ' . $extraClass);

        return '<a href="' . $safeEditUrl . '" class="' . $cls . '" title="Edit"><i class="bi bi-pencil"></i></a>';
    }

    $safeUrl = htmlspecialchars($detailUrl, ENT_QUOTES, 'UTF-8');
    $cls     = trim('btn btn-sm btn-info text-white btn-action ' . $extraClass);

    return '<a href="' . $safeUrl . '" class="' . $cls . '" title="Lihat Detail &amp; Edit"><i class="bi bi-eye"></i></a>';
}

function renderReportDetailModal(): void
{
    // Detail ditampilkan melalui halaman form khusus pages/detail_laporan.php
}
