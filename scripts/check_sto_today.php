<?php
$raw = file_get_contents(__DIR__ . '/access_sto_dtl_nosto2611.json');
$raw = preg_replace('/^\xEF\xBB\xBF/', '', $raw);
$dtl = json_decode($raw, true);

$todayCount = 0;
$todayItems = [];
foreach ($dtl as $d) {
    if (strpos($d['KETERANGAN'], '30/11/2026') !== false) {
        $todayCount++;
        $todayItems[] = $d;
    }
}
echo "Total STO DTL in NOSTO2611: " . count($dtl) . "\n";
echo "Total STO items updated today (30/11/2026): $todayCount\n";
echo "Sample 5 items updated today:\n";
foreach (array_slice($todayItems, 0, 5) as $it) {
    echo "  - {$it['ID_BARANG']} | {$it['NAMA']} | Awal: {$it['STOK_AWALSTO']} -> Fisik/Akhir: {$it['STOK']} | {$it['KETERANGAN']}\n";
}
