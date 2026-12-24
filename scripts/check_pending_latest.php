<?php
$raw = file_get_contents(__DIR__ . '/access_pending_stok.json');
$raw = preg_replace('/^\xEF\xBB\xBF/', '', $raw);
$p = json_decode($raw, true);
echo "Total Pending Stok: " . count($p) . "\n";
echo "Last 5 Pending Stok:\n";
foreach (array_slice($p, -5) as $r) {
    echo "ID: {$r['ID']} | REF: {$r['REF_ID']} | Tgl: {$r['TGL_INPUT']} | Barang: {$r['ID_BARANG']} | Stok: {$r['STOK_PENDING']} | Beli: {$r['HRG_BELI']} | Jual: {$r['HRG_JUAL']} | Status: {$r['STATUS']}\n";
}
