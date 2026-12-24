<?php

namespace App\Controllers;

class DbCheck extends BaseController
{
    public function revertAllStoEndpoint()
    {
        if (session()->get('role') !== 'admin') return "Akses ditolak";
        $db = \Config\Database::connect();
        $db->transStart();

        $stoList = $db->table('stok_opname')->where('status !=', 'Dibatalkan')->get()->getResultArray();
        foreach ($stoList as $sto) {
            $stoId = $sto['id'];
            $noSto = $sto['no_sto'];
            
            $details = $db->table('stok_opname_detail')->where('sto_id', $stoId)->get()->getResultArray();
            foreach ($details as $d) {
                $selisih = (float)$d['selisih'];
                if ($selisih != 0) {
                    $idBarang = $d['id_barang'];
                    $sc = $db->table('stok_cabang')->where('id_barang', $idBarang)->where('id_cabang', 1)->get()->getRowArray();
                    if ($sc) {
                        $stokLama = (float)$sc['stok'] - $selisih;
                        if ($stokLama < 0) $stokLama = 0;
                        $db->table('stok_cabang')->where('id', $sc['id'])->update(['stok' => $stokLama, 'updated_at' => date('Y-m-d H:i:s')]);
                    }
                    $db->query("UPDATE barang SET stok = (SELECT COALESCE(SUM(stok), 0) FROM stok_cabang WHERE id_barang = ?), updated_at = ? WHERE id_barang = ?", [$idBarang, date('Y-m-d H:i:s'), $idBarang]);
                    
                    $db->table('kartu_stok')->insert([
                        'tanggal' => date('Y-m-d H:i:s'),
                        'id_barang' => $idBarang,
                        'tipe' => $selisih > 0 ? 'KELUAR' : 'MASUK',
                        'no_referensi' => $noSto . '-REV',
                        'masuk' => $selisih < 0 ? abs($selisih) : 0,
                        'keluar' => $selisih > 0 ? $selisih : 0,
                        'sisa' => (float)($db->table('barang')->where('id_barang', $idBarang)->get()->getRow('stok') ?? 0),
                        'keterangan' => 'Revert Pembatalan STO ' . $noSto
                    ]);
                }
            }
            $db->table('stok_opname')->where('id', $stoId)->update(['status' => 'Dibatalkan']);
        }

        // Hapus juga detail duplikat / kosong di stok_opname_detail agar bersih total
        $db->query("DELETE FROM stok_opname_detail WHERE sto_id IN (SELECT id FROM stok_opname WHERE status = 'Dibatalkan')");

        $db->transComplete();
        if ($db->transStatus() === false) {
            return "Gagal mereset STO.";
        }
        return "Berhasil mereset/revert seluruh sesi STO ke kondisi awal. Silakan buat sesi STO baru untuk bulan ini agar kasir dapat menginput stok riil.";
    }
}
