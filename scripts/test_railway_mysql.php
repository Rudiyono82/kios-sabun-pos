<?php
$host = 'interchange.proxy.rlwy.net';
$port = 51668;
$user = 'root';
$pass = 'KiosSabunPos2026Secure!';
$dbName = 'railway';

try {
    $pdo = new PDO("mysql:host={$host};port={$port};dbname={$dbName};charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_TIMEOUT => 10
    ]);
    echo "Connected successfully to Railway MySQL!\n";

    $stmt = $pdo->query("SELECT COUNT(*) as cnt, SUM(grand_total) as omzet FROM penjualan WHERE DATE(tanggal) = '2026-11-29'");
    $res = $stmt->fetch();
    echo "Penjualan 2026-11-29 on Railway: Count = {$res['cnt']}, Omzet = Rp " . number_format($res['omzet'], 0, ',', '.') . "\n";

    // Query all invoices for 2026-11-29
    $stmt2 = $pdo->query("SELECT no_faktur, tanggal, total_item, total_qty, subtotal, diskon, potongan_tukar_jerigen, potongan_voucher, grand_total, bayar, kembalian, metode_bayar, nama_kasir, created_at FROM penjualan WHERE DATE(tanggal) = '2026-11-29' ORDER BY no_faktur ASC");
    $railwayList = $stmt2->fetchAll();

    file_put_contents(__DIR__ . '/railway_29nov.json', json_encode($railwayList, JSON_PRETTY_PRINT));
    echo "Saved " . count($railwayList) . " invoices to railway_29nov.json\n";
} catch (Exception $e) {
    echo "Connection failed: " . $e->getMessage() . "\n";
}
