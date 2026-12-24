<?php
$db = new SQLite3(__DIR__ . '/../writable/database.db');
$tables = [];
$res = $db->query("SELECT name FROM sqlite_master WHERE type='table' ORDER BY name");
while ($r = $res->fetchArray(SQLITE3_ASSOC)) {
    $tables[] = $r['name'];
}
echo "SQLite tables: " . implode(', ', $tables) . "\n";
