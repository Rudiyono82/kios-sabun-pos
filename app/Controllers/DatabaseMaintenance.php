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
            // MySQL tidak mendukung "CREATE INDEX IF NOT EXISTS" secara langsung. Kita gunakan try-catch.
            @$db->query("CREATE INDEX idx_sto_id ON stok_opname_detail(sto_id)");
            @$db->query("CREATE INDEX idx_barang_cabang ON stok_cabang(id_barang, id_cabang)");
            @$db->query("CREATE INDEX idx_barang_status ON barang(status)");

            return "Index database berhasil ditambahkan atau sudah ada di server MySQL!";
        } catch (\Throwable $e) {
            return "Catatan index: " . $e->getMessage();
        }
    }
}

    public function updateStatusOldSTO()
    {
        if (session()->get('role') !== 'admin') {
            return redirect()->to(base_url('dashboard'))->with('error', 'Akses khusus Admin.');
        }

        $db = \Config\Database::connect();
        
        try {
            // Update semua STO (kecuali yang Dibatalkan) yang belum 'Selesai' menjadi 'Selesai'
            $db->table('stok_opname')
               ->where('status !=', 'Dibatalkan')
               ->where('status !=', 'Selesai')
               ->update(['status' => 'Selesai']);

            return "Status STO lampau berhasil diperbarui menjadi 'Selesai'.";
        } catch (\Throwable $e) {
            return "Catatan error update status: " . $e->getMessage();
        }
    }
}
