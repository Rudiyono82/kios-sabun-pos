<?php
// =========================================================================
// FORMAT STRUK KASIR THERMAL 58MM (32 KARAKTER) - 100% IDENTIK DENGAN VB6
// =========================================================================

$lines = [];

if (!function_exists('centerLine')) {
    function centerLine($text, $width = 32) {
        $text = trim($text);
        $len = strlen($text);
        if ($len >= $width) return substr($text, 0, $width);
        $left = (int)floor(($width - $len) / 2);
        return str_repeat(' ', $left) . $text;
    }
}

// 1. Header Profil Toko (Rata Tengah Sesuai Permintaan Owner)
$namaToko = trim($profil['nama_toko'] ?? 'KSP Metland Cileungsi (Pusat)');
if (stripos($namaToko, 'kios') !== false && stripos($namaToko, 'metland') !== false) {
    $namaToko = 'KSP Metland Cileungsi (Pusat)';
}
$lines[] = centerLine($namaToko);
$lines[] = centerLine("Jl. Metland Cileungsi,");
$lines[] = centerLine("Blok BD.04, No.17");
$lines[] = centerLine("Cileungsi - Bogor");

$waRaw = !empty($profil['telepon']) ? trim($profil['telepon']) : '0857-7748-8367';
if (strpos($waRaw, '1115') !== false || strpos($waRaw, '9298') !== false) {
    $waRaw = '0857-7748-8367';
}
$waClean = preg_replace('/[^0-9\-]/', '', $waRaw);
$waLine = "WA." . ($waClean ?: '0857-7748-8367');
$lines[] = centerLine($waLine);

$lines[] = "================================";

// 2. Metadata Transaksi
$lines[] = sprintf(!empty($is_draft) ? "No. Draft : %s" : "No. Struk : %s", $penjualan['no_faktur']);
$lines[] = sprintf("Kasir     : %s", $penjualan['nama_kasir'] ?? 'WARDAH');
$lines[] = sprintf("Tanggal   : %s", date('d/m/Y H:i:s', strtotime($penjualan['tanggal'])));
if (!empty($is_draft)) {
    $lines[] = centerLine("[DRAFT PASCA CLOSING - BESOK]");
}

$lines[] = "--------------------------------";
$lines[] = "Nama Item        Qty     Harga  ";
$lines[] = "--------------------------------";

// 3. Rincian Item Barang
$totalItem = 0;
$totalQty = 0;

foreach ($items as $it) {
    $totalItem++;
    $qty = (float)$it['qty'];
    $totalQty += $qty;
    $harga = (float)$it['harga_jual'];
    $subtotal = (float)$it['subtotal'];

    // Nama barang (jika > 32 karakter, wrap ke baris berikutnya)
    $namaBrg = strtoupper(trim($it['nama_barang']));
    $wrappedName = explode("\n", wordwrap($namaBrg, 32, "\n", true));
    foreach ($wrappedName as $wn) {
        $lines[] = trim($wn);
    }

    // Baris qty, @harga, dan subtotal: format 32 karakter monospace persis VB6
    // Kolom 1 (Qty): 10 karakter (contoh: "   3 PCS  ")
    // Kolom 2 (@Harga): 11 karakter rata kanan (contoh: "    @34,000")
    // Kolom 3 (Subtotal): 11 karakter rata kanan (contoh: "    102,000")
    $satuan = !empty($it['satuan']) ? str_replace('#', '', trim($it['satuan'])) : 'PCS';
    $qtyStr = sprintf("   %s %s", $qty, $satuan);
    if (strlen($qtyStr) > 10) $qtyStr = substr($qtyStr, 0, 10);
    
    $hrgStr = "@" . number_format($harga, 0, '.', ',');
    $subStr = number_format($subtotal, 0, '.', ',');

    $line2 = sprintf("%-10s%11s%11s", $qtyStr, $hrgStr, $subStr);
    $lines[] = $line2;
}

$lines[] = "=============================(+)";

// 4. Rekap Total Transaksi (Persis VB6: Format Number dengan koma)
$lines[] = sprintf("%-16s: %14s", "TOTAL ITEM", $totalItem);
$lines[] = sprintf("%-16s: %14s", "TOTAL QTY", $totalQty);

if (!empty($penjualan['potongan_tukar_jerigen']) && (float)$penjualan['potongan_tukar_jerigen'] > 0) {
    $lines[] = sprintf("%-16s: Rp.%11s", "TUKAR JERIGEN", "-" . number_format((float)$penjualan['potongan_tukar_jerigen'], 0, '.', ','));
}
if (!empty($penjualan['potongan_voucher']) && (float)$penjualan['potongan_voucher'] > 0) {
    $lines[] = sprintf("%-16s: Rp.%11s", "POT. VOUCHER", "-" . number_format((float)$penjualan['potongan_voucher'], 0, '.', ','));
}
if (!empty($penjualan['diskon']) && (float)$penjualan['diskon'] > 0) {
    $lines[] = sprintf("%-16s: Rp.%11s", "DISKON", "-" . number_format((float)$penjualan['diskon'], 0, '.', ','));
}

$metode = strtoupper($penjualan['metode_bayar'] ?? 'CASH');
$paymentLabel = $metode . " PAYMENT";
if (strlen($paymentLabel) > 16) $paymentLabel = substr($paymentLabel, 0, 16);

$lines[] = sprintf("%-16s: Rp.%11s", $paymentLabel, number_format((float)$penjualan['bayar'], 0, '.', ','));
$lines[] = sprintf("%-16s: Rp.%11s", "TOTAL PRICE", number_format((float)$penjualan['grand_total'], 0, '.', ','));

$lines[] = "=============================(-)";

$kembalian = (float)$penjualan['kembalian'];
$lines[] = sprintf("%-16s: Rp.%11s", "CHANGE", number_format($kembalian, 0, '.', ','));

if (!empty($penjualan['kode_member'])) {
    $lines[] = "--------------------------------";
    $lines[] = sprintf("Member    : %s", $penjualan['kode_member']);
    $mb = \Config\Database::connect()->table('member')->where('kode_member', $penjualan['kode_member'])->get()->getRowArray();
    if ($mb) {
        $lines[] = sprintf("Poin      : %s Poin", number_format((float)($mb['point'] ?? 0), 0, '.', ','));
    }
}

// 5. Footer Struk
$lines[] = "";
$lines[] = "********* Terima Kasih *********";
$lines[] = "**** Selamat Datang Kembali ****";
$lines[] = "********************************";

// Hitung tinggi kertas pas dalam millimeter agar tidak menyisakan kertas kosong berlebih di bawah
$lineCount = count($lines);
$logoHeightMm = 18;
$pageHeightMm = max(55, ceil($lineCount * 3.55 + $logoHeightMm + 2));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Struk <?= esc($penjualan['no_faktur']) ?></title>
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }
        @page {
            margin: 0;
            size: 58mm <?= $pageHeightMm ?>mm;
        }
        html, body {
            width: 100%;
            height: auto;
            min-height: 100%;
            margin: 0;
            padding: 0;
            background: #f8fafc;
            color: #000;
            overflow-y: auto; /* Memungkinkan kasir scroll ke bawah dengan leluasa saat preview */
            overflow-x: hidden;
        }
        .action-bar {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            width: 100%;
            z-index: 99999;
            padding: 8px 12px;
            background: #f1f5f9;
            border-bottom: 2px solid #cbd5e1;
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1);
        }
        .action-bar-tip {
            width: 100%;
            font-size: 11px;
            line-height: 1.35;
            color: #1e293b;
            background: #e2e8f0;
            padding: 4px 8px;
            border-radius: 4px;
            text-align: center;
        }
        .btn-act {
            flex: 1;
            padding: 8px 12px;
            font-size: 13px;
            font-weight: bold;
            font-family: sans-serif;
            border-radius: 4px;
            cursor: pointer;
            border: 1px solid #000;
            background: #fff;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
        }
        .btn-act-print {
            background: #0f172a;
            color: #fff;
        }
        .btn-act-print:hover {
            background: #1e293b;
        }
        .btn-act:hover {
            background: #e2e8f0;
        }
        .btn-act-wa {
            background: #15803d;
            border-color: #166534;
            color: #fff;
        }
        .btn-act-wa:hover {
            background: #166534;
        }
        .receipt-logo {
            text-align: center;
            margin: 0 auto 3px auto;
            width: 100%;
            display: flex;
            justify-content: center;
            align-items: center;
        }
        .receipt-logo-img {
            width: 18mm;
            max-width: 72px;
            height: auto;
            display: block;
            margin: 0 auto;
        }
        .receipt-wrapper {
            width: 58mm;
            max-width: 58mm;
            margin: 112px auto 24px auto; /* Memberikan ruang di atas agar logo & struk tidak tertutup toolbar */
            background: #fff;
            padding: 8px 0 24px 0;
            box-shadow: 0 0 10px rgba(0,0,0,0.08);
        }
        .receipt-pre {
            font-family: 'Consolas', 'Courier New', 'Lucida Console', Monaco, monospace;
            font-size: 11px;
            font-weight: bold;
            line-height: 1.22;
            color: #000;
            white-space: pre;
            margin: 0 auto;
            padding: 0;
            width: 58mm;
            max-width: 58mm;
            letter-spacing: -0.15px;
            overflow: visible;
        }
        @media print {
            .no-print {
                display: none !important;
            }
            @page {
                margin: 0;
                size: 58mm <?= $pageHeightMm ?>mm;
            }
            html, body {
                width: 58mm !important;
                max-width: 58mm !important;
                height: auto !important;
                min-height: 0 !important;
                max-height: none !important;
                margin: 0 !important;
                padding: 0 !important;
                background: #fff !important;
                overflow: visible !important;
            }
            .receipt-logo {
                text-align: center;
                margin: 0 auto !important;
                padding-top: 0 !important;
                width: 100% !important;
                display: block !important;
            }
            .receipt-logo-img {
                width: 18mm !important;
                height: 18mm !important;
                max-width: 72px !important;
                display: block !important;
                margin: 0 auto !important;
                image-rendering: -webkit-optimize-contrast !important;
                image-rendering: pixelated !important;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }
            .receipt-wrapper {
                width: 58mm !important;
                max-width: 58mm !important;
                margin: 0 !important;
                padding: 0 !important;
                box-shadow: none !important;
            }
            .receipt-pre {
                width: 58mm !important;
                max-width: 58mm !important;
                margin: 0 !important;
                padding: 0 !important;
            }
        }
    </style>
</head>
<body>
    <div class="action-bar no-print">
        <button type="button" id="btn-raw-print" class="btn-act btn-act-print" onclick="kspCetakStruk()">
            &#128438; CETAK STRUK
        </button>
        <button type="button" id="btn-capture-wa" class="btn-act btn-act-wa" style="flex:0 0 auto;" onclick="captureStrukPosToWa(false)" title="Capture seluruh kertas struk & salin ke clipboard untuk Ctrl+V di WhatsApp">
            &#128247; CAPTURE WA
        </button>
        <button type="button" id="btn-download-wa" class="btn-act" style="flex:0 0 auto;" onclick="captureStrukPosToWa(true)" title="Download gambar full struk (.PNG)">
            &#11015; PNG
        </button>
        <button type="button" id="btn-browser-print" class="btn-act" style="display:none; flex:0 0 auto;" onclick="window.print()" title="Buka dialog cetak browser Chrome">
            Dialog Browser
        </button>
        <button type="button" class="btn-act" style="flex:0 0 auto;" onclick="window.close()">
            &#10005; TUTUP
        </button>
        <div class="action-bar-tip" id="raw-bridge-tip">
            <span id="raw-bridge-status" style="display:inline-block;padding:1px 6px;border-radius:3px;border:1px solid #cbd5e1;font-weight:bold;margin-right:4px;">Mengecek Bridge...</span>
            Agar kertas berhenti pas di gerigi seperti VB6: <a href="<?= base_url('downloads/KSP-Raw-Print-Bridge.zip') ?>" style="font-weight:bold;color:#0f172a;">Download KSP Raw Print Bridge</a>
        </div>
    </div>
    <div class="receipt-wrapper">
        <div class="receipt-logo">
            <?php
            $logoThermalFile = FCPATH . 'assets/images/logo_ksp_thermal.png';
            $logoThermalB64 = file_exists($logoThermalFile) 
                ? base64_encode(file_get_contents($logoThermalFile)) 
                : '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';
            ?>
            <img src="data:image/png;base64,<?= $logoThermalB64 ?>" class="receipt-logo-img" alt="Logo KSP" width="80" height="80">
        </div>
        <pre class="receipt-pre"><?= esc(implode("\n", $lines)) ?></pre>
    </div>
    <script src="<?= base_url('assets/js/ksp-raw-print.js') ?>?v=1"></script>
    <script>
        window.captureStrukPosToWa = async function (forceDownloadOnly) {
            var btnCopy = document.getElementById('btn-capture-wa');
            var btnDl = document.getElementById('btn-download-wa');
            var pre = document.querySelector('.receipt-pre');
            var logoEl = document.querySelector('.receipt-logo-img');
            if (!pre) return;

            var origCopyHtml = btnCopy ? btnCopy.innerHTML : '';
            if (btnCopy) btnCopy.disabled = true;
            if (btnDl) btnDl.disabled = true;

            try {
                var rawText = (pre.textContent || pre.innerText || '').replace(/\u00a0/g, ' ').replace(/\r\n/g, '\n');
                var textLines = rawText.split('\n');

                var logoImg = await new Promise(function (resolve) {
                    if (!logoEl || !logoEl.src) return resolve(null);
                    var img = new Image();
                    img.onload = function () { resolve(img); };
                    img.onerror = function () { resolve(null); };
                    img.src = logoEl.src;
                });

                var fontStr = 'bold 20px Consolas, "Courier New", Monaco, monospace';
                var lineHeight = 27;
                var padX = 28;
                var padY = 26;

                var tmpCanvas = document.createElement('canvas');
                var tmpCtx = tmpCanvas.getContext('2d');
                tmpCtx.font = fontStr;
                var maxLineW = tmpCtx.measureText('================================').width;
                for (var i = 0; i < textLines.length; i++) {
                    var lw = tmpCtx.measureText(textLines[i]).width;
                    if (lw > maxLineW) maxLineW = lw;
                }

                var logoSize = logoImg ? 132 : 0;
                var logoGap = logoImg ? 14 : 0;
                var canvasW = Math.ceil(maxLineW + padX * 2);
                var canvasH = Math.ceil(padY * 2 + logoSize + logoGap + textLines.length * lineHeight);

                var canvas = document.createElement('canvas');
                canvas.width = canvasW;
                canvas.height = canvasH;

                var ctx = canvas.getContext('2d');
                ctx.fillStyle = '#ffffff';
                ctx.fillRect(0, 0, canvasW, canvasH);
                ctx.strokeStyle = '#cbd5e1';
                ctx.lineWidth = 2;
                ctx.strokeRect(1, 1, canvasW - 2, canvasH - 2);

                var y = padY;
                if (logoImg) {
                    ctx.drawImage(logoImg, (canvasW - logoSize) / 2, y, logoSize, logoSize);
                    y += logoSize + logoGap;
                }

                ctx.fillStyle = '#000000';
                ctx.font = fontStr;
                ctx.textBaseline = 'top';
                for (var j = 0; j < textLines.length; j++) {
                    ctx.fillText(textLines[j], padX, y);
                    y += lineHeight;
                }

                var blob = await new Promise(function (resolve) {
                    canvas.toBlob(resolve, 'image/png');
                });

                var downloadPng = function () {
                    var a = document.createElement('a');
                    a.download = 'Struk-<?= esc($penjualan['no_faktur']) ?>.png';
                    a.href = URL.createObjectURL(blob);
                    a.click();
                    setTimeout(function () { URL.revokeObjectURL(a.href); }, 2000);
                };

                if (forceDownloadOnly) {
                    downloadPng();
                } else if (navigator.clipboard && typeof ClipboardItem !== 'undefined') {
                    try {
                        await navigator.clipboard.write([new ClipboardItem({ 'image/png': blob })]);
                        if (btnCopy) {
                            btnCopy.innerHTML = '&#10004; TERSALIN (Ctrl+V di WA)';
                            setTimeout(function () { btnCopy.innerHTML = origCopyHtml; }, 2800);
                        }
                    } catch (clipErr) {
                        downloadPng();
                        alert('Browser memblokir copy clipboard langsung, gambar struk sudah di-download sebagai PNG.');
                    }
                } else {
                    downloadPng();
                }
            } finally {
                if (btnCopy) btnCopy.disabled = false;
                if (btnDl) btnDl.disabled = false;
            }
        };
    </script>
</body>
</html>
