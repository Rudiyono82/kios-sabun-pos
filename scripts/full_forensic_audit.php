<?php
$accHdr = json_decode(file_get_contents(__DIR__ . '/access_29nov.json'), true);
$rwHdr  = json_decode(file_get_contents(__DIR__ . '/railway_29nov.json'), true);
$accItm = json_decode(file_get_contents(__DIR__ . '/access_items_29nov.json'), true);
$rwItm  = json_decode(file_get_contents(__DIR__ . '/railway_details_29nov.json'), true);

// Index details by invoice
$accItemsByFaktur = [];
foreach ($accItm as $it) {
    $accItemsByFaktur[$it['ID_JUAL']][] = $it;
}

$rwItemsByFaktur = [];
foreach ($rwItm as $it) {
    $rwItemsByFaktur[$it['no_faktur']][] = $it;
}

echo "=== SUMMARY ===\n";
echo "Access Headers: " . count($accHdr) . " | Total: Rp " . number_format(array_sum(array_column($accHdr, 'Total')), 0, ',', '.') . "\n";
echo "Railway Headers: " . count($rwHdr) . " | Total: Rp " . number_format(array_sum(array_column($rwHdr, 'grand_total')), 0, ',', '.') . "\n";
echo "Access Items: " . count($accItm) . "\n";
echo "Railway Items: " . count($rwItm) . "\n\n";

// Let's do a forensic match:
// For each Access invoice, search for the best matching Railway invoice
// Matching score based on: total amount equal (very strong), items identical, time close
$unmatchedAcc = [];
$unmatchedRw = $rwHdr;

$matchedPairs = [];

foreach ($accHdr as $a) {
    $bestIndex = null;
    $bestScore = -1;

    foreach ($unmatchedRw as $idx => $r) {
        $score = 0;
        // Check amount
        if (abs($a['Total'] - $r['grand_total']) < 0.01) {
            $score += 100;
        }
        
        // Check time proximity (minutes difference)
        $tAcc = strtotime($a['Tanggal']);
        $tRw  = strtotime($r['tanggal']);
        $diffMin = abs($tAcc - $tRw) / 60;
        
        if ($diffMin < 5) {
            $score += 50;
        } elseif ($diffMin < 30) {
            $score += 30;
        } elseif ($diffMin < 120) {
            $score += 10;
        }

        if ($score > $bestScore && $score >= 100) {
            $bestScore = $score;
            $bestIndex = $idx;
        }
    }

    if ($bestIndex !== null) {
        $matchedPairs[] = [
            'acc' => $a,
            'rw'  => $unmatchedRw[$bestIndex],
            'score' => $bestScore
        ];
        unset($unmatchedRw[$bestIndex]);
    } else {
        $unmatchedAcc[] = $a;
    }
}

echo "Matched Transactions: " . count($matchedPairs) . "\n";
echo "Unmatched in Access: " . count($unmatchedAcc) . "\n";
echo "Unmatched in Railway: " . count($unmatchedRw) . "\n\n";

echo "--- UNMATCHED IN ACCESS (" . count($unmatchedAcc) . ") ---\n";
foreach ($unmatchedAcc as $a) {
    echo sprintf("Faktur: %s | Jam: %s | Total: Rp %s | Bayar: %s | Ket: %s\n",
        $a['NoFaktur'], $a['Tanggal'], number_format($a['Total'], 0, ',', '.'), $a['Bayar'], $a['Keterangan']);
    if (isset($accItemsByFaktur[$a['NoFaktur']])) {
        foreach ($accItemsByFaktur[$a['NoFaktur']] as $it) {
            echo sprintf("   * %s (Qty: %s @ Rp %s = Rp %s)\n", 
                $it['ID_BARANG'], $it['JUMLAH'], number_format($it['HARGA_JUAL'], 0, ',', '.'), number_format($it['JUMLAH']*$it['HARGA_JUAL'], 0, ',', '.'));
        }
    }
}

echo "\n--- UNMATCHED IN RAILWAY (" . count($unmatchedRw) . ") ---\n";
foreach ($unmatchedRw as $r) {
    echo sprintf("Faktur: %s | Jam: %s | Total: Rp %s | Bayar: %s | Disc/Voucher: %s\n",
        $r['no_faktur'], $r['tanggal'], number_format($r['grand_total'], 0, ',', '.'), $r['bayar'], $r['potongan_voucher'] + $r['potongan_tukar_jerigen']);
    if (isset($rwItemsByFaktur[$r['no_faktur']])) {
        foreach ($rwItemsByFaktur[$r['no_faktur']] as $it) {
            echo sprintf("   * %s - %s (Qty: %s @ Rp %s = Rp %s)\n",
                $it['kode_barang'], $it['nama_barang'], $it['qty'], number_format($it['harga_jual'], 0, ',', '.'), number_format($it['subtotal'], 0, ',', '.'));
        }
    }
}
