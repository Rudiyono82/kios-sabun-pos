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
            @$db->query("CREATE INDEX idx_sto_id ON stok_opname_detail(sto_id)");
            @$db->query("CREATE INDEX idx_barang_cabang ON stok_cabang(id_barang, id_cabang)");
            @$db->query("CREATE INDEX idx_barang_status ON barang(status)");

            return "Index database berhasil ditambahkan atau sudah ada di server MySQL!";
        } catch (\Throwable $e) {
            return "Catatan index: " . $e->getMessage();
        }
    }

    public function updateStatusOldSTO()
    {
        if (session()->get('role') !== 'admin') {
            return redirect()->to(base_url('dashboard'))->with('error', 'Akses khusus Admin.');
        }

        $db = \Config\Database::connect();
        
        try {
            $db->table('stok_opname')
               ->where('status !=', 'Dibatalkan')
               ->where('status !=', 'Selesai')
               ->update(['status' => 'Selesai']);

            return "Status STO lampau berhasil diperbarui menjadi 'Selesai'.";
        } catch (\Throwable $e) {
            return "Catatan error update status: " . $e->getMessage();
        }
    }

    public function cleanDuplicateStoItems($stoId)
    {
        if (session()->get('role') !== 'admin') return "Akses ditolak";
        
        $db = \Config\Database::connect();
        
        if (!is_numeric($stoId)) {
            $sto = $db->table('stok_opname')->where('no_sto', $stoId)->get()->getRowArray();
            if ($sto) {
                $stoId = $sto['id'];
            }
        }

        $db->transStart();

        // 1. Hapus item yang status barangnya sudah tidak AKTIF di master
        $db->query("
            DELETE sod FROM stok_opname_detail sod
            LEFT JOIN barang b ON b.id_barang = sod.id_barang
            WHERE sod.sto_id = ? AND (b.status != 'Aktif' OR b.id_barang IS NULL)
        ", [$stoId]);

        // 2. Hapus duplikat id_barang (sisakan satu ID terkecil per barang dalam STO tersebut)
        $db->query("
            DELETE sod1 FROM stok_opname_detail sod1
            INNER JOIN stok_opname_detail sod2 
            WHERE sod1.id > sod2.id 
            AND sod1.id_barang = sod2.id_barang 
            AND sod1.sto_id = sod2.sto_id
            AND sod1.sto_id = ?
        ", [$stoId]);

        // 3. Update total_item_dihitung di header STO agar sinkron
        $count = $db->table('stok_opname_detail')->where('sto_id', $stoId)->countAllResults();
        $db->table('stok_opname')->where('id', $stoId)->update(['total_item_dihitung' => $count]);

        $db->transComplete();

        if ($db->transStatus() === false) {
            return "Gagal membersihkan data STO $stoId.";
        }

        return "Pembersihan selesai! STO ID $stoId kini memiliki $count item unik (hanya barang aktif).";
    }
}
