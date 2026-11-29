<?php
// =========================================================================
// FORMAT STRUK KASIR THERMAL 58MM (32 KARAKTER) - 100% IDENTIK DENGAN VB6
// =========================================================================

$lines = [];

function centerLine($text, $width = 32) {
    $text = trim($text);
    $len = strlen($text);
    if ($len >= $width) return substr($text, 0, $width);
    $left = (int)floor(($width - $len) / 2);
    return str_repeat(' ', $left) . $text;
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
$lines[] = sprintf("No. Struk : %s", $penjualan['no_faktur']);
$lines[] = sprintf("Kasir     : %s", $penjualan['nama_kasir'] ?? 'WARDAH');
$lines[] = sprintf("Tanggal   : %s", date('d/m/Y H:i:s', strtotime($penjualan['tanggal'])));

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

// Hitung tinggi kertas pas dalam millimeter untuk printer thermal (ditambah tinggi logo 22mm & buffer sobek kertas 8mm)
$lineCount = count($lines);
$logoHeightMm = 22;
$pageHeightMm = max(70, ceil($lineCount * 3.8 + 8 + $logoHeightMm));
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
            gap: 8px;
            box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1);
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
        .receipt-logo {
            text-align: center;
            margin: 0 auto 3px auto;
            width: 100%;
            display: flex;
            justify-content: center;
            align-items: center;
        }
        .receipt-logo-img {
            width: 21mm;
            max-width: 80px;
            height: auto;
            display: block;
            margin: 0 auto;
        }
        .receipt-wrapper {
            width: 58mm;
            max-width: 58mm;
            margin: 54px auto 24px auto; /* Memberikan ruang di atas agar tidak tertutup tombol fixed */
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
                min-height: <?= $pageHeightMm ?>mm !important;
                margin: 0 !important;
                padding: 0 !important;
                background: #fff !important;
                overflow: visible !important;
            }
            .receipt-logo {
                text-align: center;
                margin: 0 auto 2px auto !important;
                width: 100% !important;
                display: flex !important;
                justify-content: center !important;
                align-items: center !important;
            }
            .receipt-logo-img {
                width: 21mm !important;
                max-width: 80px !important;
                height: auto !important;
                display: block !important;
                margin: 0 auto !important;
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
        <button type="button" class="btn-act btn-act-print" onclick="window.print()">
            &#128438; CETAK STRUK
        </button>
        <button type="button" class="btn-act" onclick="window.close()">
            &#10005; TUTUP
        </button>
    </div>
    <div class="receipt-wrapper">
        <div class="receipt-logo">
            <svg class="receipt-logo-img" viewBox="0 0 240 240" width="240" height="240" xmlns="http://www.w3.org/2000/svg">
              <!-- Outer Ring & Wave Swoosh -->
              <circle cx="120" cy="120" r="114" fill="none" stroke="#000" stroke-width="5" />
              
              <!-- Sweeping Detergent / Water Crest on Left & Bottom -->
              <path d="M 50 35 C 36 48 24 65 19 84 C 13 108 16 138 28 162 C 42 190 68 215 100 228 C 130 239 166 238 196 224 C 178 232 153 235 128 234 C 93 233 61 216 40 190 C 24 170 19 142 20 116 C 21 90 32 62 50 35 Z" fill="#000" />
              <path d="M 78 24 C 61 37 46 55 38 75 C 28 100 30 129 41 153 C 54 180 79 202 108 213 C 134 222 166 220 191 207 C 171 214 146 215 122 212 C 92 207 64 189 48 164 C 35 143 34 117 38 93 C 43 69 57 45 78 24 Z" fill="#000" />

              <!-- Left Sparkle -->
              <path d="M 54 104 Q 54 111 47 111 Q 54 111 54 118 Q 54 111 61 111 Q 54 111 54 104 Z" fill="#000" />
              <!-- Right Sparkle -->
              <path d="M 194 84 Q 194 92 185 92 Q 194 92 194 100 Q 194 92 203 92 Q 194 92 194 84 Z" fill="#000" />

              <!-- Soap Bubbles -->
              <circle cx="107" cy="44" r="5.5" fill="#000" />
              <circle cx="118" cy="58" r="7" fill="#000" />
              <circle cx="104" cy="62" r="4" fill="#000" />

              <!-- Shopping Cart -->
              <path d="M 64 64 L 73 64 L 86 100 L 130 100 L 140 71 L 79 71" fill="none" stroke="#000" stroke-width="4" stroke-linecap="round" stroke-linejoin="round" />
              <line x1="91" y1="71" x2="95" y2="100" stroke="#000" stroke-width="2.2" />
              <line x1="103" y1="71" x2="106" y2="100" stroke="#000" stroke-width="2.2" />
              <line x1="115" y1="71" x2="117" y2="100" stroke="#000" stroke-width="2.2" />
              <line x1="126" y1="71" x2="127" y2="100" stroke="#000" stroke-width="2.2" />
              <line x1="82" y1="81" x2="136" y2="81" stroke="#000" stroke-width="2.2" />
              <line x1="85" y1="90" x2="133" y2="90" stroke="#000" stroke-width="2.2" />
              <circle cx="92" cy="109" r="4.5" fill="#000" />
              <circle cx="124" cy="109" r="4.5" fill="#000" />

              <!-- Spray Bottle -->
              <path d="M 141 47 C 137 45 133 48 133 52 C 133 55 137 57 141 56 L 139 63 C 136 63 133 61 132 59 L 131 64 C 134 67 137 68 141 67 L 142 70 L 148 70 L 148 59 L 155 59 C 159 59 162 55 160 51 C 158 47 153 46 149 46 L 141 47 Z" fill="#000" />
              <path d="M 144 70 C 141 74 137 80 136 87 L 136 109 C 136 113 139 115 142 115 L 164 115 C 168 115 171 113 171 109 L 171 87 C 170 80 166 74 163 70 Z" fill="#000" />
              <!-- White highlight crescent on bottle -->
              <path d="M 141 96 C 141 87 145 82 150 78 C 150 88 146 97 141 108 Z" fill="#fff" />

              <!-- KSP Text -->
              <text x="120" y="148" text-anchor="middle" font-family="'Arial Black', 'Impact', 'Trebuchet MS', sans-serif" font-weight="900" font-size="40" letter-spacing="1" fill="#000">KSP</text>

              <!-- METLAND Text -->
              <text x="120" y="172" text-anchor="middle" font-family="'Arial Black', 'Trebuchet MS', 'Segoe UI', sans-serif" font-weight="900" font-size="20" letter-spacing="1.8" fill="#000">METLAND</text>

              <!-- CILEUNGSI Pill Badge -->
              <rect x="68" y="179" width="104" height="23" rx="11.5" fill="#000" />
              <text x="120" y="195" text-anchor="middle" font-family="'Arial Black', 'Trebuchet MS', 'Segoe UI', sans-serif" font-weight="900" font-size="12" letter-spacing="2.2" fill="#fff">CILEUNGSI</text>
            </svg>
        </div>
        <pre class="receipt-pre"><?= esc(implode("\n", $lines)) ?></pre>
    </div>
</body>
</html>
