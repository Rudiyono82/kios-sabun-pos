<?php
$access = json_decode(file_get_contents(__DIR__ . '/access_29nov.json'), true);
$railway = json_decode(file_get_contents(__DIR__ . '/railway_29nov.json'), true);

echo "Total Access : " . count($access) . " | Total Omzet: Rp " . number_format(array_sum(array_column($access, 'Total')), 0, ',', '.') . "\n";
echo "Total Railway: " . count($railway) . " | Total Omzet: Rp " . number_format(array_sum(array_column($railway, 'grand_total')), 0, ',', '.') . "\n";
$diffOmzet = array_sum(array_column($access, 'Total')) - array_sum(array_column($railway, 'grand_total'));
echo "Selisih Omzet: Rp " . number_format($diffOmzet, 0, ',', '.') . " (" . (count($access) - count($railway)) . " transaksi)\n\n";

// Let's print table comparing line by line
// In Access: NoFaktur (J00141011..), Tanggal, Total, Bayar, Kembalian, CaraBayar
// In Railway: no_faktur (J2611290001..), tanggal, grand_total, bayar, kembalian, metode_bayar

$max = max(count($access), count($railway));
echo sprintf("%-4s | %-12s %-8s %-10s | %-13s %-8s %-10s | %-10s\n", 
    "No", "Faktur Access", "Jam Acc", "Total Acc", "Faktur Rlwy", "Jam Rlwy", "Total Rlwy", "Status");
echo str_repeat("-", 85) . "\n";

$unmatchedAccess = [];
$unmatchedRailway = [];
$matchedPairs = [];

// Matching heuristic:
// Sort both by time
usort($access, fn($a, $b) => strcmp($a['Tanggal'], $b['Tanggal']));
usort($railway, fn($a, $b) => strcmp($a['tanggal'], $b['tanggal']));

$usedRailway = [];

foreach ($access as $idxA => $acc) {
    $timeA = substr($acc['Tanggal'], 11, 8);
    $timeA_ts = strtotime($acc['Tanggal']);
    $totalA = (float)$acc['Total'];
    
    // Look for matching railway transaction within +/- 180 seconds and same amount
    $foundMatch = -1;
    $bestScore = 999999;
    
    foreach ($railway as $idxR => $rlw) {
        if (isset($usedRailway[$idxR])) continue;
        
        $timeR_ts = strtotime($rlw['tanggal']);
        $totalR = (float)$rlw['grand_total'];
        
        $timeDiff = abs($timeA_ts - $timeR_ts);
        
        // Exact total match and time within 10 minutes
        if (abs($totalA - $totalR) < 1 && $timeDiff <= 600) {
            if ($timeDiff < $bestScore) {
                $bestScore = $timeDiff;
                $foundMatch = $idxR;
            }
        }
    }
    
    if ($foundMatch !== -1) {
        $usedRailway[$foundMatch] = true;
        $rlw = $railway[$foundMatch];
        $timeR = substr($rlw['tanggal'], 11, 8);
        $totalR = (float)$rlw['grand_total'];
        
        $matchedPairs[] = [
            'access' => $acc,
            'railway' => $rlw,
            'timediff' => $bestScore
        ];
    } else {
        $unmatchedAccess[] = $acc;
    }
}

foreach ($railway as $idxR => $rlw) {
    if (!isset($usedRailway[$idxR])) {
        $unmatchedRailway[] = $rlw;
    }
}

echo "\n=======================================================\n";
echo "1. TRANSAKSI DI ACCESS LAMA TAPI TIDAK ADA DI RAILWAY:\n";
echo "=======================================================\n";
if (empty($unmatchedAccess)) {
    echo "Tidak ada (semua cocok).\n";
} else {
    foreach ($unmatchedAccess as $ua) {
        echo sprintf("Faktur: %s | Jam: %s | Total: Rp %s | Bayar: Rp %s | Kembali: Rp %s | Cara: %s | Ket: %s\n",
            $ua['NoFaktur'],
            $ua['Tanggal'],
            number_format($ua['Total'], 0, ',', '.'),
            number_format($ua['Bayar'], 0, ',', '.'),
            number_format($ua['Kembalian'], 0, ',', '.'),
            $ua['CaraBayar'],
            $ua['Keterangan']
        );
    }
}

echo "\n=======================================================\n";
echo "2. TRANSAKSI DI RAILWAY TAPI TIDAK ADA DI ACCESS:\n";
echo "=======================================================\n";
if (empty($unmatchedRailway)) {
    echo "Tidak ada.\n";
} else {
    foreach ($unmatchedRailway as $ur) {
        echo sprintf("Faktur: %s | Jam: %s | Total: Rp %s | Bayar: Rp %s | Kembali: Rp %s | Kasir: %s | Metode: %s\n",
            $ur['no_faktur'],
            $ur['tanggal'],
            number_format($ur['grand_total'], 0, ',', '.'),
            number_format($ur['bayar'], 0, ',', '.'),
            number_format($ur['kembalian'], 0, ',', '.'),
            $ur['nama_kasir'],
            $ur['metode_bayar']
        );
    }
}

echo "\nTotal Cocok: " . count($matchedPairs) . " transaksi\n";
