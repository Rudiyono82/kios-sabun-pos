<?php

namespace App\Libraries;

class StrukImageRenderer
{
    /**
     * Render teks struk thermal monospace 32-karakter menjadi gambar PNG kertas penuh berlogo
     * agar saat dikirim otomatis ke WhatsApp member tidak terpotong atau berantakan barisnya.
     */
    public static function renderThermalReceiptPng(string $plainText, string $noFaktur): ?string
    {
        if (!extension_loaded('gd')) {
            return null;
        }

        $safeNo = preg_replace('/[^A-Za-z0-9_\-]/', '', $noFaktur) ?: ('STRUK_' . time());
        $outDir = rtrim(WRITEPATH, '/\\') . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'struk_wa';
        if (!is_dir($outDir)) {
            @mkdir($outDir, 0777, true);
        }

        // Housekeeping ringan: hapus file struk sementara > 2 hari
        try {
            $cutoff = time() - 172800;
            foreach (glob($outDir . DIRECTORY_SEPARATOR . '*.png') ?: [] as $oldFile) {
                if (@filemtime($oldFile) < $cutoff) {
                    @unlink($oldFile);
                }
            }
        } catch (\Throwable $e) {}

        $rawText = str_replace(["\r\n", "\r"], "\n", $plainText);
        $lines = explode("\n", $rawText);

        $fontFile = self::resolveMonospaceFont();
        $fontSize = 15;
        $lineHeight = 25;
        $padX = 28;
        $padY = 26;

        // Hitung lebar maksimum teks
        $maxTextWidth = 384; // min width ~32 karakter
        if ($fontFile && function_exists('imagettfbbox')) {
            foreach ($lines as $ln) {
                $bbox = @imagettfbbox($fontSize, 0, $fontFile, $ln === '' ? ' ' : $ln);
                if (is_array($bbox)) {
                    $w = abs($bbox[2] - $bbox[0]);
                    if ($w > $maxTextWidth) {
                        $maxTextWidth = $w;
                    }
                }
            }
        } else {
            foreach ($lines as $ln) {
                $w = strlen($ln) * imagefontwidth(5);
                if ($w > $maxTextWidth) {
                    $maxTextWidth = $w;
                }
            }
            $lineHeight = imagefontheight(5) + 8;
        }

        // Muat logo thermal resmi toko
        $logoImg = null;
        $logoPath = rtrim(FCPATH, '/\\') . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'images' . DIRECTORY_SEPARATOR . 'logo_ksp_thermal.png';
        if (is_file($logoPath)) {
            $logoImg = @imagecreatefrompng($logoPath);
        }

        $logoTargetSize = $logoImg ? 132 : 0;
        $logoGap = $logoImg ? 16 : 0;

        $imgWidth = (int) max(480, ceil($maxTextWidth + $padX * 2));
        $imgHeight = (int) ceil($padY * 2 + $logoTargetSize + $logoGap + count($lines) * $lineHeight);

        $canvas = @imagecreatetruecolor($imgWidth, $imgHeight);
        if (!$canvas) {
            if ($logoImg) @imagedestroy($logoImg);
            return null;
        }

        $white = imagecolorallocate($canvas, 255, 255, 255);
        $black = imagecolorallocate($canvas, 0, 0, 0);
        $border = imagecolorallocate($canvas, 203, 213, 225);

        imagefilledrectangle($canvas, 0, 0, $imgWidth, $imgHeight, $white);
        imagerectangle($canvas, 0, 0, $imgWidth - 1, $imgHeight - 1, $border);

        $y = $padY;
        if ($logoImg) {
            $lw = imagesx($logoImg);
            $lh = imagesy($logoImg);
            $destX = (int) floor(($imgWidth - $logoTargetSize) / 2);
            imagealphablending($canvas, true);
            imagecopyresampled($canvas, $logoImg, $destX, $y, 0, 0, $logoTargetSize, $logoTargetSize, $lw, $lh);
            @imagedestroy($logoImg);
            $y += $logoTargetSize + $logoGap;
        }

        // Gambar setiap baris struk dengan rapi
        foreach ($lines as $ln) {
            if ($fontFile && function_exists('imagettftext')) {
                @imagettftext($canvas, $fontSize, 0, $padX, $y + $fontSize + 2, $black, $fontFile, $ln);
            } else {
                imagestring($canvas, 5, $padX, $y, $ln, $black);
            }
            $y += $lineHeight;
        }

        $outPath = $outDir . DIRECTORY_SEPARATOR . 'struk_' . $safeNo . '.png';
        $saved = @imagepng($canvas, $outPath, 6);
        @imagedestroy($canvas);

        return ($saved && is_file($outPath)) ? $outPath : null;
    }

    private static function resolveMonospaceFont(): ?string
    {
        $candidates = [
            '/usr/share/fonts/truetype/dejavu/DejaVuSansMono-Bold.ttf',
            '/usr/share/fonts/truetype/dejavu/DejaVuSansMono.ttf',
            '/usr/share/fonts/truetype/liberation/LiberationMono-Bold.ttf',
            'C:/Windows/Fonts/consolab.ttf',
            'C:/Windows/Fonts/courbd.ttf',
            'C:/Windows/Fonts/consola.ttf',
        ];
        foreach ($candidates as $path) {
            if (is_file($path)) {
                return $path;
            }
        }
        return null;
    }
}
