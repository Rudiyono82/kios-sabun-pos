<?php
$db = new SQLite3(__DIR__ . '/../writable/database.db');
foreach (['stok_opname', 'stok_opname_detail'] as $tbl) {
    echo "=== $tbl ===\n";
    $res = $db->query("PRAGMA table_info($tbl)");
    while ($r = $res->fetchArray(SQLITE3_ASSOC)) {
        echo "{$r['name']} ({$r['type']})\n";
    }
}
