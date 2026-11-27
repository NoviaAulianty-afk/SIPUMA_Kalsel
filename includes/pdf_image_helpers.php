<?php

function getPdfImageLayout(?string $relativePath, float $maxWidth, float $maxHeight): ?array {
    if (!$relativePath) return null;

    $uploadRoot = realpath(UPLOAD_PATH);
    $imagePath = realpath(UPLOAD_PATH . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $relativePath));
    if (!$uploadRoot || !$imagePath || !str_starts_with($imagePath, $uploadRoot . DIRECTORY_SEPARATOR)) {
        return null;
    }

    $imageInfo = @getimagesize($imagePath);
    if (!$imageInfo || !in_array($imageInfo[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_GIF, IMAGETYPE_WEBP], true)) {
        return null;
    }

    if ($imageInfo[1] > $imageInfo[0]) {
        $width = min(22, $maxWidth);
        $height = min(30, $maxHeight);
    } else {
        $scale = min($maxWidth / $imageInfo[0], $maxHeight / $imageInfo[1]);
        $width = $imageInfo[0] * $scale;
        $height = $imageInfo[1] * $scale;
    }

    return ['path' => $imagePath, 'width' => $width, 'height' => $height];
}

function placePdfImage(TCPDF $pdf, array $image, float $x, float $y, float $cellWidth, float $cellHeight): void {
    $imageX = $x + ($cellWidth - $image['width']) / 2;
    $imageY = $y + ($cellHeight - $image['height']) / 2;
    $pdf->Image($image['path'], $imageX, $imageY, $image['width'], $image['height']);
}
