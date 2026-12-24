<?php
// Read token from database.db
$db = new SQLite3('C:/xampp/htdocs/kios-sabun-parfum-pos/writable/database.db');
$res = $db->query("SELECT wa_gateway_token, wa_gateway_provider FROM cabang WHERE is_pusat = 1");
$row = $res->fetchArray(SQLITE3_ASSOC);
echo "Token: " . ($row['wa_gateway_token'] ?? 'NONE') . "\n";
echo "Provider: " . ($row['wa_gateway_provider'] ?? 'NONE') . "\n";
