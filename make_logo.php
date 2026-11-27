<?php
// Generate placeholder logo for development
$img = imagecreatetruecolor(200, 200);
$bg = imagecolorallocate($img, 0, 94, 184);
$white = imagecolorallocate($img, 255, 255, 255);
$gold = imagecolorallocate($img, 218, 165, 32);
imagefilledrectangle($img, 0, 0, 200, 200, $bg);
imagefilledellipse($img, 100, 100, 180, 180, $white);
imagefilledellipse($img, 100, 100, 140, 140, $bg);
imagefilledellipse($img, 100, 100, 60, 60, $gold);
imagepng($img, __DIR__ . '/assets/img/logo-karantina.png');
imagedestroy($img);
echo "Logo placeholder created.\n";
echo "⚠️  Ganti dengan logo resmi Badan Karantina Indonesia.\n";
echo "   Path: assets/img/logo-karantina.png\n";
