<?php
$ch = curl_init();
$cookieFile = __DIR__ . '/cookie.txt';

// 1. Check Laporan Pembelian
curl_setopt_array($ch, [
    CURLOPT_URL => 'https://kios-sabun-parfum.up.railway.app/pembelian',
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_COOKIEFILE => $cookieFile,
    CURLOPT_FOLLOWLOCATION => true,
    CURLOPT_SSL_VERIFYPEER => false,
]);
$beliHtml = curl_exec($ch);

$hasNota2609 = (strpos($beliHtml, 'NOTA2609') !== false);
$hasNota2610 = (strpos($beliHtml, 'NOTA2610') !== false);
echo "Pembelian NOTA2609 on Railway: " . ($hasNota2609 ? "YES" : "NO") . "\n";
echo "Pembelian NOTA2610 on Railway: " . ($hasNota2610 ? "YES" : "NO") . "\n";

// 2. Check Laporan Arus Kas
curl_setopt_array($ch, [
    CURLOPT_URL => 'https://kios-sabun-parfum.up.railway.app/laporan/arus-kas?tanggal=2026-11-30',
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_COOKIEFILE => $cookieFile,
    CURLOPT_FOLLOWLOCATION => true,
    CURLOPT_SSL_VERIFYPEER => false,
]);
$kasHtml = curl_exec($ch);
$hasKasAwal = (strpos($kasHtml, '422.000') !== false);
$hasQris = (strpos($kasHtml, '2.111.500') !== false);
echo "Kas Awal Rp 422.000 on Railway : " . ($hasKasAwal ? "YES" : "NO") . "\n";
echo "QRIS Rp 2.111.500 on Railway    : " . ($hasQris ? "YES" : "NO") . "\n";

// 3. Check Stok Opname
curl_setopt_array($ch, [
    CURLOPT_URL => 'https://kios-sabun-parfum.up.railway.app/laporan/stok-opname',
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_COOKIEFILE => $cookieFile,
    CURLOPT_FOLLOWLOCATION => true,
    CURLOPT_SSL_VERIFYPEER => false,
]);
$stoHtml = curl_exec($ch);
$hasNosto2611 = (strpos($stoHtml, 'NOSTO2611') !== false);
echo "Stok Opname NOSTO2611 on Railway: " . ($hasNosto2611 ? "YES" : "NO") . "\n";

curl_close($ch);
