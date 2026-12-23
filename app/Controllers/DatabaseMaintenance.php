<?php

namespace App\Controllers;

class DatabaseMaintenance extends BaseController
{
    public function addIndexes()
    {
        if (session()->get('role') !== 'admin') {
            return redirect()->to(base_url('dashboard'))->with('error', 'Akses khusus Admin.');
        }

        $db = \Config\Database::connect();
        
        try {
            // Optimasi stok_opname_detail
            $db->query("CREATE INDEX IF NOT EXISTS idx_sto_id ON stok_opname_detail(sto_id)");
            
            // Optimasi stok_cabang
            $db->query("CREATE INDEX IF NOT EXISTS idx_barang_cabang ON stok_cabang(id_barang, id_cabang)");
            
            // Optimasi barang (untuk lookup)
            $db->query("CREATE INDEX IF NOT EXISTS idx_barang_status ON barang(status)");

            return "Index berhasil ditambahkan (atau sudah ada).";
        } catch (\Throwable $e) {
            return "Error menambahkan index: " . $e->getMessage();
        }
    }
}
