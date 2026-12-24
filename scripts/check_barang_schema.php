<?php
$db = new SQLite3(__DIR__ . '/../writable/database.db');
$res = $db->query("PRAGMA table_info(barang)");
while ($r = $res->fetchArray(SQLITE3_ASSOC)) {
    echo "{$r['name']} ({$r['type']})\n";
}
