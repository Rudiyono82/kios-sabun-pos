<?php
$sqlitePaths = [
    'pos-ci-ci4' => 'd:/dev/ksr/APLIKASI POS/pos-ci-ci4/writable/database.db',
    'xampp' => 'C:/xampp/htdocs/kios-sabun-parfum-pos/writable/database.db'
];
foreach ($sqlitePaths as $name => $path) {
    if (!file_exists($path)) { echo "$name: not found\n"; continue; }
    $db = new SQLite3($path);
    $res = $db->query("SELECT COUNT(*) as cnt, SUM(grand_total) as total FROM penjualan WHERE tanggal >= '2026-11-30 00:00:00' AND tanggal <= '2026-11-30 23:59:59'");
    $row = $res->fetchArray(SQLITE3_ASSOC);
    echo "$name Penjualan 30-Nov: cnt = {$row['cnt']}, total = Rp " . number_format((float)($row['total'] ?? 0), 0, ',', '.') . "\n";
    
    $resB = $db->query("SELECT COUNT(*) as cnt, SUM(total_biaya) as total FROM pembelian WHERE tanggal >= '2026-11-30 00:00:00' AND tanggal <= '2026-11-30 23:59:59'");
    $rowB = $resB->fetchArray(SQLITE3_ASSOC);
    echo "$name Pembelian 30-Nov: cnt = {$rowB['cnt']}, total = Rp " . number_format((float)($rowB['total'] ?? 0), 0, ',', '.') . "\n";
    
    $resK = $db->query("SELECT COUNT(*) as cnt FROM data_keuangan WHERE tanggal >= '2026-11-30 00:00:00' AND tanggal <= '2026-11-30 23:59:59'");
    $rowK = $resK->fetchArray(SQLITE3_ASSOC);
    echo "$name Keuangan 30-Nov: cnt = {$rowK['cnt']}\n";
}
