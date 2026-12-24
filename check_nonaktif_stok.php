<?php
$db = \Config\Database::connect();
$results = $db->query("SELECT id_barang, nama_barang, status, stok FROM barang WHERE status != 'Aktif' AND stok > 0")->getResultArray();
echo "Total barang nonaktif/pending berstok > 0: " . count($results) . "\n";
foreach($results as $r) {
    echo "ID: {$r['id_barang']} | Nama: {$r['nama_barang']} | Status: {$r['status']} | Stok: {$r['stok']}\n";
}
