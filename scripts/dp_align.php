<?php
$acc = json_decode(file_get_contents(__DIR__ . '/access_29nov.json'), true);
$rw = json_decode(file_get_contents(__DIR__ . '/railway_29nov.json'), true);

$n = count($acc);
$m = count($rw);

// DP for Longest Common Subsequence of amounts
// Let's allow exact match or close match
$dp = array_fill(0, $n + 1, array_fill(0, $m + 1, 0));

for ($i = 0; $i < $n; $i++) {
    for ($j = 0; $j < $m; $j++) {
        if (abs($acc[$i]['Total'] - $rw[$j]['grand_total']) < 0.01) {
            $dp[$i + 1][$j + 1] = $dp[$i][$j] + 1;
        } else {
            $dp[$i + 1][$j + 1] = max($dp[$i + 1][$j], $dp[$i][$j + 1]);
        }
    }
}

echo "LCS Max Matches: " . $dp[$n][$m] . "\n";

// Backtrack to find alignment
$i = $n;
$j = $m;
$alignment = [];

while ($i > 0 || $j > 0) {
    if ($i > 0 && $j > 0 && abs($acc[$i - 1]['Total'] - $rw[$j - 1]['grand_total']) < 0.01 && $dp[$i][$j] == $dp[$i - 1][$j - 1] + 1) {
        $alignment[] = ['type' => 'MATCH', 'acc' => $acc[$i - 1], 'rw' => $rw[$j - 1]];
        $i--;
        $j--;
    } elseif ($j > 0 && ($i == 0 || $dp[$i][$j - 1] >= $dp[$i - 1][$j])) {
        $alignment[] = ['type' => 'EXTRA_RW', 'acc' => null, 'rw' => $rw[$j - 1]];
        $j--;
    } else {
        $alignment[] = ['type' => 'EXTRA_ACC', 'acc' => $acc[$i - 1], 'rw' => null];
        $i--;
    }
}

$alignment = array_reverse($alignment);

echo "\n--- HASIL ALIGNMENT DP ---\n";
$accIndex = 0;
$rwIndex = 0;
foreach ($alignment as $step) {
    if ($step['type'] === 'MATCH') {
        $accIndex++;
        $rwIndex++;
        // uncomment if needed:
        // echo sprintf("[OK] Acc #%02d (%s: Rp %s) == RW #%02d (%s: Rp %s) at %s\n", 
        //     $accIndex, $step['acc']['NoFaktur'], number_format($step['acc']['Total'],0,',','.'),
        //     $rwIndex, $step['rw']['no_faktur'], number_format($step['rw']['grand_total'],0,',','.'),
        //     $step['acc']['Tanggal']);
    } elseif ($step['type'] === 'EXTRA_ACC') {
        $accIndex++;
        echo sprintf("[HANYA DI ACCESS] Acc #%02d -> Faktur: %s | Jam: %s | Total: Rp %s | Bayar: %s | Keterangan: %s | Kasir: %s\n",
            $accIndex, $step['acc']['NoFaktur'], $step['acc']['Tanggal'], 
            number_format($step['acc']['Total'],0,',','.'), $step['acc']['Bayar'],
            $step['acc']['Keterangan'], $step['acc']['User']);
    } elseif ($step['type'] === 'EXTRA_RW') {
        $rwIndex++;
        echo sprintf("[HANYA DI RAILWAY] RW #%02d -> Faktur: %s | Jam: %s | Total: Rp %s | Bayar: %s | Kasir: %s\n",
            $rwIndex, $step['rw']['no_faktur'], $step['rw']['tanggal'],
            number_format($step['rw']['grand_total'],0,',','.'), $step['rw']['bayar'],
            $step['rw']['nama_kasir']);
    }
}
