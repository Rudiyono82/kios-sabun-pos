<?php
$acc = json_decode(file_get_contents(__DIR__ . '/access_29nov.json'), true);
$rw = json_decode(file_get_contents(__DIR__ . '/railway_29nov.json'), true);

$accTotal = 0;
foreach ($acc as $a) $accTotal += $a['Total'];
$rwTotal = 0;
foreach ($rw as $r) $rwTotal += $r['grand_total'];

echo "Access Total: Rp " . number_format($accTotal, 0, ',', '.') . " (" . count($acc) . " tx)\n";
echo "Railway Total: Rp " . number_format($rwTotal, 0, ',', '.') . " (" . count($rw) . " tx)\n";
echo "Selisih: Rp " . number_format($accTotal - $rwTotal, 0, ',', '.') . "\n\n";

// Let's do an alignment algorithm (Needleman-Wunsch / LCS or sequence comparison)
// Or simple index step:
$i = 0; // index in acc
$j = 0; // index in rw

echo sprintf("%-4s | %-10s | %-10s | %-10s | %-10s | %-8s | %s\n", "No", "Acc Faktur", "Acc Total", "RW Faktur", "RW Total", "Status", "Note");
echo str_repeat("-", 80) . "\n";

while ($i < count($acc) || $j < count($rw)) {
    $a = $acc[$i] ?? null;
    $r = $rw[$j] ?? null;

    if ($a && $r && $a['Total'] == $r['grand_total']) {
        // Matched!
        echo sprintf("%-4d | %-10s | %-10s | %-10s | %-10s | %-8s | %s\n", 
            $i + 1, $a['NoFaktur'], number_format($a['Total'],0,',','.'), 
            $r['no_faktur'], number_format($r['grand_total'],0,',','.'), "MATCH", $a['Tanggal'] . " vs " . $r['tanggal']);
        $i++;
        $j++;
    } else {
        // Discrepancy! Look ahead
        // Check if acc has extra transaction(s), or rw has extra, or amounts differ
        echo sprintf("%-4s | %-10s | %-10s | %-10s | %-10s | %-8s | %s\n", 
            "DIFF", 
            $a ? $a['NoFaktur'] : "-", 
            $a ? number_format($a['Total'],0,',','.') : "-", 
            $r ? $r['no_faktur'] : "-", 
            $r ? number_format($r['grand_total'],0,',','.') : "-", 
            "MISMATCH", 
            ($a ? $a['Tanggal'] : '') . " vs " . ($r ? $r['tanggal'] : ''));

        // Let's see if skipping $a or $r finds a match
        $found = false;
        // Check if $a matches next rw
        for ($lookJ = $j + 1; $lookJ < min($j + 4, count($rw)); $lookJ++) {
            if ($a && $rw[$lookJ]['grand_total'] == $a['Total']) {
                // $rw has extra item!
                break;
            }
        }
        // Check if $r matches next acc
        for ($lookI = $i + 1; $lookI < min($i + 4, count($acc)); $lookI++) {
            if ($r && $acc[$lookI]['Total'] == $r['grand_total']) {
                // $acc has extra item!
                break;
            }
        }
        
        // Print next 3 from each to inspect manually
        echo "   --> LOOKAHEAD:\n";
        echo "   Acc next: ";
        for ($k = $i; $k < min($i+3, count($acc)); $k++) echo $acc[$k]['NoFaktur'] . " (" . $acc[$k]['Total'] . ") ";
        echo "\n   RW next : ";
        for ($k = $j; $k < min($j+3, count($rw)); $k++) echo $rw[$k]['no_faktur'] . " (" . $rw[$k]['grand_total'] . ") ";
        echo "\n";
        
        // Advance $i or $j wisely or stop to see
        // Let's inspect the first mismatch and break or advance
        // For now, advance both or one
        $i++;
        $j++;
    }
}
