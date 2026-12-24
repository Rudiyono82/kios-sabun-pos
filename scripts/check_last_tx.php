<?php
$accHdr = json_decode(file_get_contents(__DIR__ . '/access_29nov.json'), true);
$rwHdr  = json_decode(file_get_contents(__DIR__ . '/railway_29nov.json'), true);
$accItm = json_decode(file_get_contents(__DIR__ . '/access_items_29nov.json'), true);
$rwItm  = json_decode(file_get_contents(__DIR__ . '/railway_details_29nov.json'), true);

$accByFaktur = [];
foreach ($accHdr as $a) $accByFaktur[$a['NoFaktur']] = $a;

$rwByFaktur = [];
foreach ($rwHdr as $r) $rwByFaktur[$r['no_faktur']] = $r;

$accItemsByFaktur = [];
foreach ($accItm as $it) $accItemsByFaktur[$it['ID_JUAL']][] = $it;

$rwItemsByFaktur = [];
foreach ($rwItm as $it) $rwItemsByFaktur[$it['no_faktur']][] = $it;

echo "=== CHECKING J00141089, J00141090, J00141091, J00141092 ===\n";
foreach (['J00141089', 'J00141090', 'J00141091', 'J00141092', 'J00141093', 'J00141094'] as $nofak) {
    if (isset($accByFaktur[$nofak])) {
        $a = $accByFaktur[$nofak];
        echo "ACC " . $nofak . " | " . $a['Tanggal'] . " | Total: " . $a['Total'] . "\n";
        if (isset($accItemsByFaktur[$nofak])) {
            foreach ($accItemsByFaktur[$nofak] as $it) {
                echo "   -> " . $it['ID_BARANG'] . " | Qty: " . $it['JUMLAH'] . " | Hrg: " . $it['HARGA_JUAL'] . "\n";
            }
        }
    }
}

echo "\n=== CHECKING LAST 5 RAILWAY INVOICES ===\n";
foreach (array_slice($rwHdr, -6) as $r) {
    echo "RW " . $r['no_faktur'] . " | " . $r['tanggal'] . " | Grand Total: " . $r['grand_total'] . "\n";
    if (isset($rwItemsByFaktur[$r['no_faktur']])) {
        foreach ($rwItemsByFaktur[$r['no_faktur']] as $it) {
            echo "   -> " . $it['id_barang'] . " (" . $it['nama_barang'] . ") | Qty: " . $it['qty'] . " | Hrg: " . $it['harga_jual'] . "\n";
        }
    }
}
