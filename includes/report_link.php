<?php

function renderReportLinkIcon(?string $url): string
{
    $url = trim((string)$url);
    if ($url === '') {
        return '-';
    }

    $parts = parse_url($url);
    if (!is_array($parts)) {
        return '-';
    }

    $scheme = strtolower($parts['scheme'] ?? '');
    $host = strtolower($parts['host'] ?? '');
    if (!in_array($scheme, ['http', 'https'], true) || $host === '') {
        return '-';
    }

    $icon = 'bi-link-45deg';
    $color = 'secondary';
    $label = 'Buka tautan';
    $platforms = [
        'drive.google.com' => ['bi-google', 'success', 'Google Drive'],
        'docs.google.com' => ['bi-google', 'primary', 'Google'],
        'instagram.com' => ['bi-instagram', 'danger', 'Instagram'],
        'facebook.com' => ['bi-facebook', 'primary', 'Facebook'],
        'tiktok.com' => ['bi-tiktok', 'dark', 'TikTok'],
        'youtube.com' => ['bi-youtube', 'danger', 'YouTube'],
        'youtu.be' => ['bi-youtube', 'danger', 'YouTube'],
    ];

    foreach ($platforms as $domain => [$platformIcon, $platformColor, $platformLabel]) {
        if ($host === $domain || substr($host, -strlen('.' . $domain)) === '.' . $domain) {
            $icon = $platformIcon;
            $color = $platformColor;
            $label = $platformLabel;
            break;
        }
    }

    $escapedUrl = htmlspecialchars($url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $escapedLabel = htmlspecialchars($label, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

    return '<a href="' . $escapedUrl . '" target="_blank" rel="noopener noreferrer"'
        . ' class="btn btn-sm btn-outline-' . $color . ' py-0 px-1"'
        . ' title="' . $escapedLabel . '" aria-label="' . $escapedLabel . '">'
        . '<i class="bi ' . $icon . '" aria-hidden="true"></i></a>';
}
