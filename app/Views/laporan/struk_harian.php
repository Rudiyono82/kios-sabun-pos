<?php
// =========================================================================
// STRUK LAPORAN HARIAN KASIR THERMAL 58MM (32 KARAKTER MONOSPACE)
// IDENTIK DENGAN VB6 ASLI & MENCEGAH KERTAS KELUAR PANJANG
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
$lines[] = centerLine("LAPORAN REKAP HARIAN KASIR");
$lines[] = "================================";

// 2. Metadata Laporan
$lines[] = sprintf("%-10s: %s", "No.Laporan", $no_laporan);
$tglDisplay = date('d/m/Y', strtotime($tanggal));
$jamDisplay = strlen((string) $waktu_cetak) >= 19 ? substr((string) $waktu_cetak, 11, 8) : date('H:i:s');
$lines[] = sprintf("%-10s: %s", "Tgl/Waktu", $tglDisplay . ' ' . $jamDisplay);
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

// Hitung tinggi kertas pas dalam millimeter agar tidak menyisakan kertas kosong berlebih di bawah
$lineCount = count($lines);
$logoHeightMm = 18;
$pageHeightMm = max(60, ceil($lineCount * 3.55 + $logoHeightMm + 2));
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
            width: 21mm;
            max-width: 80px;
            height: auto;
            display: block;
            margin: 0 auto;
        }
        .receipt-wrapper {
            width: 58mm;
            max-width: 58mm;
            margin: 132px auto 24px auto; /* Memberikan ruang di atas agar logo & struk tidak tertutup toolbar */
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
    <div class="action-bar no-print" style="flex-wrap:wrap;">
        <button type="button" id="btn-raw-print" class="btn-act btn-act-print" onclick="triggerDailyPrint(false)">
            &#128438; CETAK STRUK
        </button>
        <button type="button" id="btn-capture-wa" class="btn-act btn-act-wa" style="flex:0 0 auto;" onclick="captureDailyReportToWa(false)" title="Capture seluruh kertas laporan harian & salin ke clipboard untuk ditempel (Ctrl+V) di WA Grup Toko">
            &#128247; CAPTURE WA
        </button>
        <button type="button" id="btn-download-wa" class="btn-act" style="flex:0 0 auto;" onclick="captureDailyReportToWa(true)" title="Download gambar full struk laporan harian (.PNG)">
            &#11015; PNG
        </button>
        <button type="button" id="btn-browser-print" class="btn-act" style="display:none; flex:0 0 auto;" onclick="triggerDailyPrint(true)">
            Dialog Browser
        </button>
        <button type="button" class="btn-act" style="flex:0 0 auto;" onclick="window.close()">
            &#10005; TUTUP
        </button>
        <?php if (!empty($is_today)): ?>
            <div id="closing-status-tip" style="width:100%;font-size:11px;font-family:sans-serif;font-weight:bold;padding:4px 8px;border-radius:4px;text-align:center;<?= !empty($is_closed_today) ? 'background:#fef3c7;color:#92400e;border:1px solid #fcd34d;' : 'background:#dbeafe;color:#1e40af;border:1px solid #93c5fd;' ?>">
                <?php if (!empty($is_closed_today)): ?>
                    &#128274; STATUS HARI INI: CLOSED TRANSACTION (Transaksi POS berikutnya masuk Draft Hari Esok)
                <?php else: ?>
                    &#9432; Mencetak struk laporan hari ini akan otomatis menandai POS menjadi <b>CLOSED TRANSACTION</b>.
                <?php endif; ?>
            </div>
        <?php endif; ?>
        <div id="raw-bridge-tip" style="width:100%;font-size:11px;color:#1e293b;background:#e2e8f0;padding:4px 8px;border-radius:4px;text-align:center;">
            <span id="raw-bridge-status" style="display:inline-block;padding:1px 6px;border-radius:3px;border:1px solid #cbd5e1;font-weight:bold;margin-right:4px;">Mengecek Bridge...</span>
            <a href="<?= base_url('downloads/KSP-Raw-Print-Bridge.zip') ?>" style="font-weight:bold;color:#0f172a;">Download KSP Raw Print Bridge</a>
        </div>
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
    <script src="<?= base_url('assets/js/ksp-raw-print.js') ?>?v=1"></script>
    <script>
        (function () {
            var isTodayReport = <?= !empty($is_today) ? 'true' : 'false' ?>;
            var closingMarked = <?= !empty($is_closed_today) ? 'true' : 'false' ?>;
            var markUrl = '<?= base_url('laporan/mark-closing') ?>';
            var payload = {
                tanggal: '<?= esc($tanggal) ?>',
                id_cabang: <?= (int) ($target_cabang_id ?? 1) ?>,
                no_laporan: '<?= esc($no_laporan) ?>',
                snapshot_omzet: <?= (float) ($total_omzet ?? 0) ?>,
                snapshot_transaksi: <?= (int) ($total_transaksi ?? 0) ?>
            };

            function notifyPosClosed(closedAt) {
                var tip = document.getElementById('closing-status-tip');
                if (tip) {
                    tip.style.background = '#fef3c7';
                    tip.style.color = '#92400e';
                    tip.style.borderColor = '#fcd34d';
                    tip.innerHTML = '&#128274; STATUS HARI INI: CLOSED TRANSACTION (Transaksi POS berikutnya masuk Draft Hari Esok)';
                }
                var msg = { type: 'POS_CLOSED_TODAY', tanggal: payload.tanggal, id_cabang: payload.id_cabang, closed_at: closedAt || '' };
                try {
                    if (typeof BroadcastChannel !== 'undefined') {
                        var bc = new BroadcastChannel('ksp_pos_closing');
                        bc.postMessage(msg);
                        bc.close();
                    }
                } catch (e) {}
                try {
                    localStorage.setItem('ksp_pos_closing_event', JSON.stringify(Object.assign({}, msg, { ts: Date.now() })));
                } catch (e) {}
                try {
                    if (window.opener && !window.opener.closed && typeof window.opener.onPosClosedToday === 'function') {
                        window.opener.onPosClosedToday(msg);
                    }
                } catch (e) {}
            }

            function markClosingIfToday() {
                if (!isTodayReport) return Promise.resolve(null);
                return fetch(markUrl, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(payload),
                    keepalive: true
                })
                .then(function (r) { return r.json(); })
                .then(function (res) {
                    if (res && res.is_closed) {
                        closingMarked = true;
                        notifyPosClosed(res.closed_at);
                    }
                    return res;
                })
                .catch(function () { return null; });
            }

            window.triggerDailyPrint = function (useBrowser) {
                markClosingIfToday();
                if (useBrowser) {
                    window.print();
                } else {
                    kspCetakStruk();
                }
            };

            window.addEventListener('beforeprint', function () {
                if (isTodayReport && !closingMarked) {
                    markClosingIfToday();
                }
            });

            function loadSvgLogoImage() {
                return new Promise(function (resolve) {
                    var svg = document.querySelector('.receipt-logo-img');
                    if (!svg) return resolve(null);
                    try {
                        var serializer = new XMLSerializer();
                        var svgStr = serializer.serializeToString(svg);
                        var blob = new Blob([svgStr], { type: 'image/svg+xml;charset=utf-8' });
                        var url = URL.createObjectURL(blob);
                        var img = new Image();
                        img.onload = function () {
                            URL.revokeObjectURL(url);
                            resolve(img);
                        };
                        img.onerror = function () {
                            URL.revokeObjectURL(url);
                            resolve(null);
                        };
                        img.src = url;
                    } catch (e) {
                        resolve(null);
                    }
                });
            }

            window.captureDailyReportToWa = async function (forceDownloadOnly) {
                var btnCopy = document.getElementById('btn-capture-wa');
                var btnDl = document.getElementById('btn-download-wa');
                var pre = document.querySelector('.receipt-pre');
                if (!pre) return;

                var origCopyHtml = btnCopy ? btnCopy.innerHTML : '';
                if (btnCopy) btnCopy.disabled = true;
                if (btnDl) btnDl.disabled = true;

                try {
                    var rawText = (pre.textContent || pre.innerText || '').replace(/\u00a0/g, ' ').replace(/\r\n/g, '\n');
                    var textLines = rawText.split('\n');
                    var logoImg = await loadSvgLogoImage();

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

                    // Frame kertas tipis agar rapi saat ditempel di chat WA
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
                        a.download = 'Laporan-Harian-' + payload.tanggal + '.png';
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
                            alert('Browser memblokir copy clipboard langsung, gambar full laporan sudah di-download sebagai PNG.');
                        }
                    } else {
                        downloadPng();
                    }
                } finally {
                    if (btnCopy) btnCopy.disabled = false;
                    if (btnDl) btnDl.disabled = false;
                }
            };
        })();
    </script>
</body>
</html>
