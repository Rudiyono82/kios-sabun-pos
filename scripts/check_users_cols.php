<?php
$db = new SQLite3(__DIR__ . '/../writable/database.db');
$res = $db->query("PRAGMA table_info(users)");
while ($r = $res->fetchArray(SQLITE3_ASSOC)) {
    echo "{$r['name']} ({$r['type']})\n";
}
$res2 = $db->query("SELECT * FROM users LIMIT 3");
while ($r = $res2->fetchArray(SQLITE3_ASSOC)) {
    print_r($r);
}
