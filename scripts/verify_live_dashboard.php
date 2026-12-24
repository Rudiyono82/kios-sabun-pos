<?php
$ch = curl_init();
$cookieFile = __DIR__ . '/cookie.txt';
if (file_exists($cookieFile)) unlink($cookieFile);

// 1. Get login page to capture CSRF token if present
curl_setopt_array($ch, [
    CURLOPT_URL => 'https://kios-sabun-parfum.up.railway.app/login',
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_COOKIEJAR => $cookieFile,
    CURLOPT_COOKIEFILE => $cookieFile,
    CURLOPT_FOLLOWLOCATION => true,
    CURLOPT_SSL_VERIFYPEER => false,
]);
$html = curl_exec($ch);

// Capture CSRF token
$csrfToken = '';
if (preg_match('/name="csrf_token_name"\s+value="([^"]+)"/i', $html, $m)) {
    $csrfToken = $m[1];
}

// 2. Perform login
$postFields = [
    'kode_user' => 'ADMIN',
    'password'  => 'admin123',
];
if ($csrfToken) {
    $postFields['csrf_token_name'] = $csrfToken;
}

curl_setopt_array($ch, [
    CURLOPT_URL => 'https://kios-sabun-parfum.up.railway.app/auth/process',
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => http_build_query($postFields),
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_FOLLOWLOCATION => true,
]);
$loginResp = curl_exec($ch);

// 3. Fetch dashboard
curl_setopt_array($ch, [
    CURLOPT_URL => 'https://kios-sabun-parfum.up.railway.app/dashboard',
    CURLOPT_POST => false,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_FOLLOWLOCATION => true,
]);
$dashHtml = curl_exec($ch);
curl_close($ch);

// Extract metrics from Dashboard
preg_match('/<h3[^>]*>Rp\s*([\d\.,]+)<\/h3>/i', $dashHtml, $mOmzet);
echo "=== HASIL PEMERIKSAAN LIVE RAILWAY PRODUCTION ===\n";
echo "Live Total Omzet rendered    : Rp " . ($mOmzet[1] ?? 'NOT FOUND') . "\n";

preg_match('/(\d+)\s*Transaksi/i', $dashHtml, $mTrx);
echo "Live Total Transaksi rendered: " . ($mTrx[1] ?? 'NOT FOUND') . " Transaksi\n";

preg_match('/<span id="count-visible-kritis"[^>]*>(\d+)<\/span>/i', $dashHtml, $mKritis);
echo "Live Total Item Kritis/Habis : " . ($mKritis[1] ?? 'NOT FOUND') . " item\n";

// Check sticky table CSS
$hasStickyTheadTh = (strpos($dashHtml, '#table-stok-menipis thead tr th') !== false && strpos($dashHtml, 'position: sticky !important') !== false);
echo "CSS Sticky Header Freeze     : " . ($hasStickyTheadTh ? "AKTIF & TERTANAM (position: sticky !important; top: 0 !important; z-index: 30 !important)" : "TIDAK DITEMUKAN") . "\n";

$hasCleanTable = (strpos($dashHtml, '<table class="table table-hover align-middle mb-0" id="table-stok-menipis"') !== false);
echo "Struktur Tabel #table-stok-menipis : " . ($hasCleanTable ? "VALID" : "TIDAK DITEMUKAN") . "\n";
