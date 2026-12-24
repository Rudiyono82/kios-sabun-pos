<?php
$url = 'https://kios-sabun-parfum.up.railway.app/api/compare-today?tanggal=2026-11-29';

echo "Fetching from Railway...\n";
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($httpCode !== 200) {
    die("Error: HTTP $httpCode - $response\n");
}

$data = json_decode($response, true);
if (!$data || !isset($data['data'])) {
    die("Invalid response: $response\n");
}

echo "Success! Received " . $data['count'] . " records. Grand total: Rp " . number_format($data['sum_grand_total'], 0, ',', '.') . "\n";
file_put_contents(__DIR__ . '/railway_29nov.json', json_encode($data['data'], JSON_PRETTY_PRINT));

if (isset($data['details'])) {
    echo "Received " . count($data['details']) . " details records.\n";
    file_put_contents(__DIR__ . '/railway_details_29nov.json', json_encode($data['details'], JSON_PRETTY_PRINT));
}

echo "Saved to railway_29nov.json and railway_details_29nov.json\n";
