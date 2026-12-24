<?php
function readJsonFile($path) {
    if (!file_exists($path)) return [];
    $content = file_get_contents($path);
    $content = preg_replace('/^\xEF\xBB\xBF/', '', $content);
    return json_decode($content, true) ?: [];
}

$hdr = readJsonFile(__DIR__ . '/access_sto_hdr.json');
echo "=== STO HDR (Count: " . count($hdr) . ") ===\n";
foreach ($hdr as $h) {
    echo "{$h['ID']} | {$h['NO_STO']} | {$h['TGL_STO_START']} | {$h['TGL_STO_END']} | {$h['STATUS']} | {$h['KETERANGAN']}\n";
}

$dtl = readJsonFile(__DIR__ . '/access_sto_dtl.json');
echo "\n=== STO DTL (Count: " . count($dtl) . ", Top 5) ===\n";
foreach (array_slice($dtl, 0, 5) as $d) {
    echo "{$d['NO_STO']} | {$d['ID_BARANG']} | {$d['NAMA']} | {$d['TGL_STO']} | Awal: {$d['STOK_AWALSTO']} -> Akhir: {$d['STOK']} | {$d['KETERANGAN']}\n";
}

$keu = readJsonFile(__DIR__ . '/access_keuangan_30nov.json');
echo "\n=== DATA KEUANGAN 30 NOV (Count: " . count($keu) . ") ===\n";
foreach ($keu as $k) {
    echo "{$k['ID']} | {$k['Tanggal']} | {$k['JenisKeuangan']} | {$k['KodeKeuangan']} | {$k['NamaKeuangan']} | Rp " . number_format($k['Total'], 0, ',', '.') . "\n";
}

$mb = readJsonFile(__DIR__ . '/access_masterbeli_30nov.json');
echo "\n=== MASTER BELI 30 NOV (Count: " . count($mb) . ") ===\n";
foreach ($mb as $b) {
    echo "{$b['ID_BELI']} | {$b['TGL_BELI']} | Supp: {$b['KODE_SUPPLIER']} | Total: Rp " . number_format($b['TOT_BIAYA'], 0, ',', '.') . " | {$b['KETERANGAN']}\n";
}

$pbd = readJsonFile(__DIR__ . '/access_pembelian_detail_30nov.json');
echo "\n=== PEMBELIAN DETAIL 30 NOV (Count: " . count($pbd) . ") ===\n";
foreach ($pbd as $pd) {
    echo "ID_BELI: {$pd['ID_BELI']} | ID_BARANG: {$pd['ID_BARANG']} | Qty: {$pd['JUMLAH']} | Hrg: {$pd['HRG_BELI']} | Sub: " . ($pd['JUMLAH'] * $pd['HRG_BELI']) . "\n";
}

$mj = readJsonFile(__DIR__ . '/access_masterjual_30nov.json');
echo "\n=== MASTER JUAL 30 NOV ===\n";
echo "Count: " . count($mj) . "\n";
$omzet = array_sum(array_column($mj, 'TOT_BIAYA'));
$bayar = array_sum(array_column($mj, 'TOT_BAYAR'));
echo "Total Omzet: Rp " . number_format($omzet, 0, ',', '.') . "\n";
echo "Total Bayar: Rp " . number_format($bayar, 0, ',', '.') . "\n";
echo "First: " . ($mj[0]['ID_JUAL'] ?? '-') . " at " . ($mj[0]['TGL_JUAL'] ?? '-') . "\n";
echo "Last: " . (end($mj)['ID_JUAL'] ?? '-') . " at " . (end($mj)['TGL_JUAL'] ?? '-') . "\n";
