<?php
$access = json_decode(file_get_contents(__DIR__ . '/access_29nov.json'), true);
$railway = json_decode(file_get_contents(__DIR__ . '/railway_29nov.json'), true);

$accMap = [];
foreach ($access as $a) {
    $val = (int)round((float)$a['Total']);
    $accMap[$val] = ($accMap[$val] ?? 0) + 1;
}

$rlwMap = [];
foreach ($railway as $r) {
    $val = (int)round((float)$r['grand_total']);
    $rlwMap[$val] = ($rlwMap[$val] ?? 0) + 1;
}

$allKeys = array_unique(array_merge(array_keys($accMap), array_keys($rlwMap)));
sort($allKeys);

echo sprintf("%-15s | %-12s | %-12s | %-12s | %-15s\n", "Nominal (Rp)", "Qty Access", "Qty Railway", "Selisih Qty", "Selisih Nilai");
echo str_repeat("-", 75) . "\n";

$netDiff = 0;
foreach ($allKeys as $k) {
    $cA = $accMap[$k] ?? 0;
    $cR = $rlwMap[$k] ?? 0;
    if ($cA !== $cR) {
        $diffQ = $cA - $cR;
        $diffV = $diffQ * $k;
        $netDiff += $diffV;
        echo sprintf("%-15s | %-12s | %-12s | %-12s | %-15s\n",
            number_format($k, 0, ',', '.'),
            $cA,
            $cR,
            ($diffQ > 0 ? "+" : "") . $diffQ,
            ($diffV > 0 ? "+" : "") . number_format($diffV, 0, ',', '.')
        );
    }
}
echo str_repeat("-", 75) . "\n";
echo "Total Selisih Bersih: Rp " . number_format($netDiff, 0, ',', '.') . "\n";
