<?php
$token = '092eWf6yQh5oWq8C10xT'; // from cabang
$target = '6285884790522'; // user's test phone from previous test
$caption = "```\nTEST OPSI A STRUK BERLOGO\nKSP Metland Cileungsi\n```";

// Test sending with url
$url = 'https://api.fonnte.com/send';
$publicLogo = 'https://raw.githubusercontent.com/Rudiyono82/kios-sabun-pos/main/public/assets/images/logo_ksp_thermal.png';

$postData = [
    'target' => $target,
    'message' => $caption,
    'url' => $publicLogo,
    'countryCode' => '62'
];

$ch = curl_init($url);
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => $postData,
    CURLOPT_HTTPHEADER => ['Authorization: ' . $token],
    CURLOPT_SSL_VERIFYPEER => false
]);

$res = curl_exec($ch);
$code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

echo "HTTP Code: $code\n";
echo "Response: $res\n";
