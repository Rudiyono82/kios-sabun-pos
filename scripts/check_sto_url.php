<?php
$ch = curl_init();
$cookieFile = __DIR__ . '/cookie.txt';

curl_setopt_array($ch, [
    CURLOPT_URL => 'https://kios-sabun-parfum.up.railway.app/stok-opname',
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_COOKIEFILE => $cookieFile,
    CURLOPT_FOLLOWLOCATION => true,
    CURLOPT_SSL_VERIFYPEER => false,
]);
$stoHtml = curl_exec($ch);
curl_close($ch);

$hasNosto2611 = (strpos($stoHtml, 'NOSTO2611') !== false);
echo "Stok Opname NOSTO2611 at /stok-opname: " . ($hasNosto2611 ? "YES" : "NO") . "\n";
if (preg_match_all('/NOSTO\d+/', $stoHtml, $m)) {
    echo "NOSTO matches on page: " . implode(', ', array_unique($m[0])) . "\n";
}
