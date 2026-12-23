<?php

namespace App\Controllers;

class DbCheck extends BaseController
{
    public function checkDetailCount($stoId)
    {
        if (session()->get('role') !== 'admin') return "Akses ditolak";
        
        $db = \Config\Database::connect();
        
        if (!is_numeric($stoId)) {
            $sto = $db->table('stok_opname')->where('no_sto', $stoId)->get()->getRowArray();
            if ($sto) {
                $stoId = $sto['id'];
            }
        }
        
        // Cek duplicate items
        $duplicates = $db->query("
            SELECT id_barang, COUNT(*) as count 
            FROM stok_opname_detail 
            WHERE sto_id = ? 
            GROUP BY id_barang 
            HAVING count > 1
        ", [$stoId])->getResultArray();
        
        $totalRows = $db->table('stok_opname_detail')->where('sto_id', $stoId)->countAllResults();
        
        return "Total baris di STO $stoId: $totalRows. Jumlah duplikat: " . count($duplicates);
    }
}
