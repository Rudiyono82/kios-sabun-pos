<?php
// =========================================================================
// STRUK LAPORAN HARIAN KASIR THERMAL 58MM (32 KARAKTER MONOSPACE)
// IDENTIK DENGAN VB6 ASLI & MENCEGAH KERTAS KELUAR PANJANG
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
$lines[] = centerLine("LAPORAN REKAP HARIAN KASIR");
$lines[] = "================================";

// 2. Metadata Laporan
$lines[] = sprintf("%-10s: %s", "No.Laporan", $no_laporan);
$lines[] = sprintf("%-10s: %s", "Tanggal", date('d/m/Y', strtotime($tanggal)));
$lines[] = sprintf("%-10s: %s", "Waktu", $waktu_cetak);
$lines[] = sprintf("%-10s: %s", "Kasir", substr($kasir, 0, 20));

$lines[] = "--------------------------------";

// 3. Modal Kas Awal Laci
$lines[] = "MODAL KAS AWAL LACI";
$lines[] = sprintf("%-16s: Rp.%11s", "Kas Awal", number_format($kas_awal, 0, '.', ','));
if (!empty($tgl_kas_awal)) {
    $lines[] = sprintf("  (Diinput: %s)", date('d/m/Y H:i', strtotime($tgl_kas_awal)));
}

$lines[] = "--------------------------------";

// 4. Rekap Penjualan Toko
$lines[] = "PENJUALAN TOKO :";
$lines[] = sprintf("%-16s: %8s Struk", "Jml Transaksi", number_format($total_transaksi, 0, '.', ','));
$lines[] = sprintf("%-16s: %10s Pcs", "Total Qty", number_format($total_qty, 0, '.', ','));
$lines[] = sprintf("%-16s: Rp.%11s", "- Tunai (Cash)", number_format($total_tunai, 0, '.', ','));
$lines[] = sprintf("%-16s: Rp.%11s", "- QRIS", number_format($total_qris, 0, '.', ','));
$lines[] = sprintf("%-16s: Rp.%11s", "- Transfer Bank", number_format($total_transfer, 0, '.', ','));

if ($total_tukar_jerigen > 0) {
    $lines[] = sprintf("%-16s: Rp.%11s", "- Tukar Jerigen", "-" . number_format($total_tukar_jerigen, 0, '.', ','));
}
if ($total_voucher > 0) {
    $lines[] = sprintf("%-16s: Rp.%11s", "- Pot. Voucher", "-" . number_format($total_voucher, 0, '.', ','));
}
if ($total_diskon > 0) {
    $lines[] = sprintf("%-16s: Rp.%11s", "- Diskon Tambahan", "-" . number_format($total_diskon, 0, '.', ','));
}

$lines[] = sprintf("%-16s: Rp.%11s", "TOTAL OMZET", number_format($total_omzet, 0, '.', ','));

$lines[] = "--------------------------------";

// 5. Pengeluaran Kas Toko
$lines[] = "PENGELUARAN KAS TOKO :";
if (!empty($list_pengeluaran)) {
    foreach ($list_pengeluaran as $idx => $peng) {
        $namaP = ($idx + 1) . ". " . $peng['nama'];
        if (strlen($namaP) > 32) $namaP = substr($namaP, 0, 32);
        $lines[] = $namaP;
        $lines[] = sprintf("   Jam %-7s     Rp.%10s", $peng['jam'] ?? '', number_format($peng['total'], 0, '.', ','));
    }
    $lines[] = sprintf("%-16s: Rp.%11s", "TOT. PENGELUARAN", number_format($total_pengeluaran, 0, '.', ','));
} else {
    $lines[] = "  (Tidak ada pengeluaran kas)";
}

// 6. Pemasukan Lain (Jika Ada)
$cleanPemasukanLain = [];
$totalCleanPemasukanLain = 0;
if (!empty($list_pemasukan_lain)) {
    foreach ($list_pemasukan_lain as $p) {
        $n = strtolower($p['nama'] ?? '');
        if (strpos($n, 'profit') !== false || strpos($n, 'laba') !== false || strpos($n, 'omzet') !== false) {
            continue;
        }
        $cleanPemasukanLain[] = $p;
        $totalCleanPemasukanLain += (float)($p['total'] ?? 0);
    }
}
if (!empty($cleanPemasukanLain)) {
    $lines[] = "--------------------------------";
    $lines[] = "PEMASUKAN KAS LAIN :";
    foreach ($cleanPemasukanLain as $idx => $pem) {
        $lines[] = ($idx + 1) . ". " . substr($pem['nama'], 0, 28);
        $lines[] = sprintf("                Rp.%11s", number_format($pem['total'], 0, '.', ','));
    }
    $lines[] = sprintf("%-16s: Rp.%11s", "TOT. PEMASUKAN", number_format($totalCleanPemasukanLain, 0, '.', ','));
}

$lines[] = "================================";
$lines[] = centerLine("REKAP FISIK KAS LACI");
$lines[] = "================================";

// 7. Rekap Fisik Kas Laci (Audit Owner)
$kasBersihHariIni = $total_tunai + $totalCleanPemasukanLain - $total_pengeluaran;

$lines[] = sprintf("%-16s: Rp.%11s", "Penjualan Tunai", number_format($total_tunai, 0, '.', ','));
if ($totalCleanPemasukanLain > 0) {
    $lines[] = sprintf("%-16s: Rp.%11s", "Pemasukan Lain", "+" . number_format($totalCleanPemasukanLain, 0, '.', ','));
}
$lines[] = sprintf("%-16s: Rp.%11s", "Pengeluaran Kas", "-" . number_format($total_pengeluaran, 0, '.', ','));
$lines[] = "--------------------------------";
$lines[] = sprintf("%-16s: Rp.%11s", "Sisa Kas Hr Ini", number_format($kasBersihHariIni, 0, '.', ','));
$lines[] = sprintf("%-16s: Rp.%11s", "Modal Kas Awal", "+" . number_format($kas_awal, 0, '.', ','));
$lines[] = "================================";
$lines[] = sprintf("%-16s: Rp.%11s", "TOTAL UANG LACI", number_format($fisik_kas_laci, 0, '.', ','));
$lines[] = "================================";

$lines[] = "* QRIS & Trf: Rp. " . number_format($total_qris + $total_transfer, 0, '.', ',');
$lines[] = "  (Tersimpan di Rekening Toko)";

// 8. Khusus Admin / Owner (Sesuai Aturan Financial Privacy)
if (!empty($role) && strtolower($role) === 'admin') {
    $lines[] = "--------------------------------";
    $lines[] = "[ KHUSUS OWNER / ADMIN ]";
    $lines[] = sprintf("%-16s: Rp.%11s", "Est. Profit Kotor", number_format($profit_asli, 0, '.', ','));
    $lines[] = sprintf("(Hex Profit : %s)", $no_laporan);
}

// 9. Tanda Tangan
$lines[] = "";
$lines[] = "Dibuat Oleh:        Mengetahui:";
$lines[] = "";
$lines[] = "";
$kasirShort = substr($kasir, 0, 10);
$lines[] = sprintf("( %-10s )  ( %-10s )", $kasirShort, "Owner/SPV");

// 10. Footer
$lines[] = "--------------------------------";
$lines[] = centerLine("Terima Kasih Kerjasamanya");
$lines[] = centerLine("Tetap Semangat & Jaga Toko");
$lines[] = "********************************";

// Hitung tinggi kertas pas dalam millimeter (ditambah tinggi logo 34mm & buffer sobek kertas 10mm)
$lineCount = count($lines);
$logoHeightMm = 34;
$pageHeightMm = max(80, ceil($lineCount * 3.8 + 10 + $logoHeightMm));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Struk Laporan Harian - <?= date('d/m/Y', strtotime($tanggal)) ?></title>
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
            margin: 0 auto 6px auto;
            width: 100%;
            display: flex;
            justify-content: center;
            align-items: center;
        }
        .receipt-logo-img {
            width: 32mm;
            max-width: 125px;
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
                margin: 0 auto 4px auto !important;
                width: 100% !important;
                display: flex !important;
                justify-content: center !important;
                align-items: center !important;
            }
            .receipt-logo-img {
                width: 32mm !important;
                max-width: 125px !important;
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
            <svg class="receipt-logo-img" viewBox="0 0 160 160" width="160" height="160" xmlns="http://www.w3.org/2000/svg">
              <!-- Outer double ring -->
              <circle cx="80" cy="80" r="76" fill="none" stroke="#000" stroke-width="3"/>
              <circle cx="80" cy="80" r="70" fill="none" stroke="#000" stroke-width="1.2" stroke-dasharray="4,2"/>

              <!-- Top curved text path -->
              <path id="curveTop" d="M 22,80 A 58,58 0 0,1 138,80" fill="none"/>
              <text font-family="'Arial Black', sans-serif" font-weight="bold" font-size="10.5" fill="#000" letter-spacing="2.5">
                <textPath href="#curveTop" startOffset="50%" text-anchor="middle">
                  KIOS SABUN &amp; PARFUM
                </textPath>
              </text>

              <!-- Center Icon: Perfume spray + Bubbles -->
              <g transform="translate(56, 44)">
                <!-- Bubbles -->
                <circle cx="6" cy="10" r="5" fill="none" stroke="#000" stroke-width="1.8"/>
                <circle cx="5" cy="9" r="1.5" fill="#000"/>
                <circle cx="42" cy="8" r="4" fill="none" stroke="#000" stroke-width="1.5"/>
                <circle cx="41" cy="7" r="1" fill="#000"/>

                <!-- Spray Mist -->
                <path d="M 8 18 Q 4 14 0 12" stroke="#000" stroke-width="1.5" fill="none" stroke-linecap="round"/>
                <path d="M 8 20 Q 3 20 0 21" stroke="#000" stroke-width="1.5" fill="none" stroke-linecap="round"/>
                <path d="M 8 22 Q 4 25 1 27" stroke="#000" stroke-width="1.5" fill="none" stroke-linecap="round"/>

                <!-- Atomizer Nozzle -->
                <polygon points="12,20 20,18 20,22" fill="#000"/>
                <rect x="20" y="17" width="8" height="6" rx="1" fill="#000"/>
                <rect x="22" y="23" width="4" height="4" fill="#000"/>

                <!-- Perfume Bottle -->
                <path d="M 14 27 L 34 27 L 38 48 C 38 52, 35 55, 30 55 L 18 55 C 13 55, 10 52, 10 48 Z" fill="none" stroke="#000" stroke-width="2.5"/>
                <!-- Liquid fill -->
                <path d="M 12 39 C 18 37, 26 41, 36 39 L 37 48 C 37 51, 34 53, 30 53 L 18 53 C 14 53, 11 51, 11 48 Z" fill="#000"/>
              </g>

              <!-- Central Ribbon / Banner: KSP -->
              <g transform="translate(0, 104)">
                <rect x="36" y="0" width="88" height="22" rx="3" fill="#000"/>
                <text x="80" y="16" font-family="'Arial Black', sans-serif" font-weight="900" font-size="16" fill="#fff" text-anchor="middle" letter-spacing="4">KSP</text>
              </g>

              <!-- Bottom text -->
              <path id="curveBottom" d="M 138,80 A 58,58 0 0,1 22,80" fill="none"/>
              <text font-family="'Arial', sans-serif" font-weight="bold" font-size="9" fill="#000" letter-spacing="2">
                <textPath href="#curveBottom" startOffset="50%" text-anchor="middle">
                  ★ METLAND CILEUNGSI ★
                </textPath>
              </text>
            </svg>
        </div>
        <pre class="receipt-pre"><?= esc(implode("\n", $lines)) ?></pre>
    </div>
</body>
</html>
