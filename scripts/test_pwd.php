<?php
$db = new SQLite3(__DIR__ . '/../writable/database.db');
$hash = $db->querySingle("SELECT password FROM users WHERE kode_user = 'ADMIN'");
foreach (['admin', 'admin123', 'password', '123456', '1234', 'ADMIN'] as $p) {
    if (password_verify($p, $hash)) {
        echo "Password for ADMIN is: $p\n";
        break;
    }
}
$hash2 = $db->querySingle("SELECT password FROM users WHERE kode_user = 'ADMIN01'");
foreach (['admin', 'admin123', 'password', '123456', '1234', 'ADMIN', 'asna', 'ASNA'] as $p) {
    if (password_verify($p, $hash2)) {
        echo "Password for ADMIN01 is: $p\n";
        break;
    }
}
