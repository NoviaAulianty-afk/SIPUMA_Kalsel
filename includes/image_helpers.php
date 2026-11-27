<?php

function isUploadedImagePortrait(?string $relativePath): bool {
    if (!$relativePath) return false;

    $uploadRoot = realpath(UPLOAD_PATH);
    $imagePath = realpath(UPLOAD_PATH . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $relativePath));
    if (!$uploadRoot || !$imagePath || !str_starts_with($imagePath, $uploadRoot . DIRECTORY_SEPARATOR)) {
        return false;
    }

    $imageInfo = @getimagesize($imagePath);
    return $imageInfo !== false && $imageInfo[1] > $imageInfo[0];
}
