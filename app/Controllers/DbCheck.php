<?php

namespace App\Controllers;

class DbCheck extends BaseController
{
    public function cekNonAktifBerstok()
    {
        if (session()->get('role') !== 'admin') return "Akses ditolak";
        $db = \Config\Database::connect();
        $results = $db->query("SELECT id_barang, nama_barang, status, stok FROM barang WHERE status != 'Aktif' AND stok > 0")->getResultArray();
        
        $out = "<h3>Barang Nonaktif / Pending tapi Masih Punya Stok (" . count($results) . " item)</h3><ul>";
        foreach ($results as $r) {
            $out .= "<li><b>{$r['id_barang']}</b> - {$r['nama_barang']} (Status: <b>{$r['status']}</b>, Stok: <b>{$r['stok']}</b>)</li>";
        }
        $out .= "</ul>";
        return $out;
    }
}
