<?php
$ch = curl_init();
$cookieFile = __DIR__ . '/cookie.txt';

// Fetch penjualan list for 2026-11-30
curl_setopt_array($ch, [
    CURLOPT_URL => 'https://kios-sabun-parfum.up.railway.app/penjualan?tanggal=2026-11-30',
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_COOKIEFILE => $cookieFile,
    CURLOPT_FOLLOWLOCATION => true,
    CURLOPT_SSL_VERIFYPEER => false,
]);
$penjualanHtml = curl_exec($ch);
curl_close($ch);

// Match fakturs
preg_match_all('/(J\d{6}\d+|J261130\d+)/', $penjualanHtml, $mFakturs);
$fakturs = array_unique($mFakturs[0] ?? []);
echo "Found " . count($fakturs) . " unique faktur matches on page:\n";
$prefixCount = [];
foreach ($fakturs as $f) {
    $prefix = substr($f, 0, 7);
    $prefixCount[$prefix] = ($prefixCount[$prefix] ?? 0) + 1;
}
print_r($prefixCount);
