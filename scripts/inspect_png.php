<?php
$im = imagecreatefrompng('d:/dev/ksr/APLIKASI POS/pos-ci-ci4/public/assets/images/logo_ksp_thermal.png');
$rgb00 = imagecolorat($im, 0, 0);
$colors = imagecolorsforindex($im, $rgb00);
echo "Pixel (0,0):\n";
print_r($colors);

// Find any black pixels
$blackCount = 0;
$whiteCount = 0;
$w = imagesx($im);
$h = imagesy($im);
for ($x = 0; $x < $w; $x++) {
    for ($y = 0; $y < $h; $y++) {
        $c = imagecolorat($im, $x, $y);
        $rgba = imagecolorsforindex($im, $c);
        if ($rgba['red'] < 50) $blackCount++;
        else $whiteCount++;
    }
}
echo "Black pixels: $blackCount, White pixels: $whiteCount\n";
