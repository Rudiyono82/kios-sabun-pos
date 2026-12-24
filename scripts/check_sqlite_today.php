<?php
$sqlitePaths = [
    'pos-ci-ci4' => 'd:/dev/ksr/APLIKASI POS/pos-ci-ci4/writable/database.db',
    'xampp' => 'C:/xampp/htdocs/kios-sabun-parfum-pos/writable/database.db'
];

foreach ($sqlitePaths as $name => $path) {
    if (!file_exists($path)) {
        echo "$name: not found\n";
        continue;
    }
    $db = new SQLite3($path);
    $res = $db->query("SELECT COUNT(*) as cnt, SUM(grand_total) as total FROM penjualan WHERE tanggal >= '2026-11-29 00:00:00' AND tanggal <= '2026-11-29 23:59:59'");
    $row = $res->fetchArray(SQLITE3_ASSOC);
    echo "$name SQLite: cnt = {$row['cnt']}, total = {$row['total']}\n";
}
