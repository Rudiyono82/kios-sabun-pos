<?php
$db = new SQLite3('writable/database.db');
$res = $db->query('PRAGMA table_info(barang_pending_stok);');
echo "=== barang_pending_stok columns ===\n";
while ($row = $res->fetchArray(SQLITE3_ASSOC)) {
    echo $row['name'] . ' (' . $row['type'] . ")\n";
}
?>
