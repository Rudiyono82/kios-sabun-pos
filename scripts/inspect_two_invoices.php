<?php
$ch = curl_init();
$cookieFile = __DIR__ . '/cookie.txt';

curl_setopt_array($ch, [
    CURLOPT_URL => 'https://kios-sabun-parfum.up.railway.app/penjualan/detail/J2611300001',
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_COOKIEFILE => $cookieFile,
    CURLOPT_FOLLOWLOCATION => true,
    CURLOPT_SSL_VERIFYPEER => false,
]);
$resp1 = curl_exec($ch);

curl_setopt_array($ch, [
    CURLOPT_URL => 'https://kios-sabun-parfum.up.railway.app/penjualan/detail/J00141095',
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_COOKIEFILE => $cookieFile,
    CURLOPT_FOLLOWLOCATION => true,
    CURLOPT_SSL_VERIFYPEER => false,
]);
$resp2 = curl_exec($ch);
curl_close($ch);

echo "=== J2611300001 ===\n";
echo substr(strip_tags($resp1), 0, 400) . "\n\n";

echo "=== J00141095 ===\n";
echo substr(strip_tags($resp2), 0, 400) . "\n";
