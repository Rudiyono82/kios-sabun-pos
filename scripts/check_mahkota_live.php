<?php
$ch = curl_init();
$cookieFile = __DIR__ . '/cookie.txt';
if (file_exists($cookieFile)) unlink($cookieFile);

curl_setopt_array($ch, [
    CURLOPT_URL => 'https://kios-sabun-parfum.up.railway.app/auth/process',
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => http_build_query([
        'kode_user' => 'ADMIN',
        'password'  => 'admin123',
    ]),
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_COOKIEJAR => $cookieFile,
    CURLOPT_COOKIEFILE => $cookieFile,
    CURLOPT_FOLLOWLOCATION => true,
    CURLOPT_SSL_VERIFYPEER => false,
]);
curl_exec($ch);

curl_setopt_array($ch, [
    CURLOPT_URL => 'https://kios-sabun-parfum.up.railway.app/pending-stok/check-status/B2019206',
    CURLOPT_POST => false,
    CURLOPT_RETURNTRANSFER => true,
]);
$res = curl_exec($ch);
curl_close($ch);

echo "Live check-status/B2019206:\n";
echo $res . "\n";
