<?php
$token = 'GLzBYEw2ajtuZ5w9Q1gZ';
$phone = '6285884790522';
$publicLogo = 'https://raw.githubusercontent.com/Rudiyono82/kios-sabun-pos/main/public/assets/images/logo_ksp_thermal.png';
$localFile = 'd:/dev/ksr/APLIKASI POS/pos-ci-ci4/public/assets/images/logo_ksp_thermal.png';

// Test 1: Sending via 'url'
echo "=== TEST 1: Sending via 'url' ===\n";
$ch = curl_init('https://api.fonnte.com/send');
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => [
        'target' => $phone,
        'message' => "```\nTEST LOGO VIA URL\nKSP Metland Cileungsi\n```",
        'url' => $publicLogo,
        'countryCode' => '62'
    ],
    CURLOPT_HTTPHEADER => ['Authorization: ' . $token],
    CURLOPT_SSL_VERIFYPEER => false
]);
$res1 = curl_exec($ch);
$code1 = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);
echo "HTTP: $code1, Response: $res1\n\n";

// Test 2: Sending via 'file'
echo "=== TEST 2: Sending via 'file' ===\n";
$ch2 = curl_init('https://api.fonnte.com/send');
curl_setopt_array($ch2, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => [
        'target' => $phone,
        'message' => "```\nTEST LOGO VIA FILE\nKSP Metland Cileungsi\n```",
        'file' => new CURLFile(realpath($localFile), 'image/png', 'logo_ksp.png'),
        'countryCode' => '62'
    ],
    CURLOPT_HTTPHEADER => ['Authorization: ' . $token],
    CURLOPT_SSL_VERIFYPEER => false
]);
$res2 = curl_exec($ch2);
$code2 = curl_getinfo($ch2, CURLINFO_HTTP_CODE);
curl_close($ch2);
echo "HTTP: $code2, Response: $res2\n";
