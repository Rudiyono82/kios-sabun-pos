<?php
require 'vendor/autoload.php';

$db = \Config\Database::connect();
$schema = $db->table('stok_cabang')->getSchema();
print_r($schema);