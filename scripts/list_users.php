<?php
$db = new SQLite3(__DIR__ . '/../writable/database.db');
$res = $db->query('SELECT id, username, role FROM users');
while ($r = $res->fetchArray(SQLITE3_ASSOC)) {
    echo "{$r['id']} | {$r['username']} | {$r['role']}\n";
}
