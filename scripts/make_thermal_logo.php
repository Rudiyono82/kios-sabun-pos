<?php
$srcPath = 'C:/Users/Lenovo/.gemini/antigravity/brain/45a75d8f-df81-4110-bcb7-48a41b41d103/.user_uploaded/media_1795929434260_43e31400.png';
$srcImg = imagecreatefrompng($srcPath);
$origW = imagesx($srcImg);
$origH = imagesy($srcImg);

echo "Orig: $origW x $origH\n";

// The artifact bars:
// On left: x = 0 to 2
// On right: x = 186 to 187
// Let's crop x from 3 to 184 (width = 182), y from 0 to origH
$cropX = 3;
$cropY = 0;
$cropW = $origW - 6;
$cropH = $origH;

$targetSize = 240;
$clean = imagecreatetruecolor($targetSize, $targetSize);
$white = imagecolorallocate($clean, 255, 255, 255);
imagefill($clean, 0, 0, $white);

// Resize cropped logo into center of 240x240 with a small 10px margin
$destW = 220;
$destH = (int)round(($cropH / $cropW) * $destW);
$destX = (int)round(($targetSize - $destW) / 2);
$destY = (int)round(($targetSize - $destH) / 2);

imagecopyresampled($clean, $srcImg, $destX, $destY, $cropX, $cropY, $destW, $destH, $cropW, $cropH);

// Now apply crisp adaptive threshold
$final = imagecreatetruecolor($targetSize, $targetSize);
imagefill($final, 0, 0, $white);

for ($x = 0; $x < $targetSize; $x++) {
    for ($y = 0; $y < $targetSize; $y++) {
        $rgb = imagecolorat($clean, $x, $y);
        $r = ($rgb >> 16) & 0xFF;
        $g = ($rgb >> 8) & 0xFF;
        $b = $rgb & 0xFF;
        
        $lum = 0.299 * $r + 0.587 * $g + 0.114 * $b;
        
        // Background is white/light, logo elements are blue/dark
        if ($lum < 200) {
            $col = imagecolorallocate($final, 0, 0, 0);
        } else {
            $col = imagecolorallocate($final, 255, 255, 255);
        }
        imagesetpixel($final, $x, $y, $col);
    }
}

$outPath = 'd:/dev/ksr/APLIKASI POS/pos-ci-ci4/public/assets/images/logo_ksp_thermal.png';
imagepng($final, $outPath);
$b64 = base64_encode(file_get_contents($outPath));
file_put_contents('d:/dev/ksr/APLIKASI POS/pos-ci-ci4/public/assets/images/logo_ksp_thermal.b64', $b64);
copy($outPath, 'C:/Users/Lenovo/.gemini/antigravity/brain/45a75d8f-df81-4110-bcb7-48a41b41d103/logo_ksp_thermal.png');

echo "Done! Final size: $targetSize x $targetSize, b64 length: " . strlen($b64) . "\n";
