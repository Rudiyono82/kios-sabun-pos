<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class FixStoCommand extends BaseCommand
{
    protected $group       = 'Database';
    protected $name        = 'sto:fix';
    protected $description = 'Fix Jasmin Setrika Botol 1 L (B2019289)';

    public function run(array $params)
    {
        $db = \Config\Database::connect();
        $idBarang = 'B2019289';

        $db->transStart();

        // Berdasarkan riwayat kartu stok, sebelum penyesuaian berulang, stok riil bersih dari transaksi penjualan adalah 66 (setelah dikurangi penjualan 1, 1, 2)
        // Fisik riil saat ini yang dihitung kasir adalah 28
        // Maka stok sistem seharusnya 68, fisik 28, selisih -40 (atau sesuai data riil Anda)
        $stokSistemBenar = 68.00;
        $stokFisikBenar  = 28.00;
        $selisihBenar    = -40.00;
        $nilaiSelisih    = $selisihBenar * 14000.00; // harga beli per satuan

        // 1. Update stok master & cabang
        $db->table('barang')->where('id_barang', $idBarang)->update(['stok' => $stokFisikBenar]);
        $db->table('stok_cabang')->where('id_barang', $idBarang)->update(['stok' => $stokFisikBenar]);

        // 2. Update detail STO aktif
        $sto = $db->table('stok_opname')->orderBy('id', 'DESC')->get()->getRowArray();
        if ($sto) {
            $db->table('stok_opname_detail')
                ->where('sto_id', $sto['id'])
                ->where('id_barang', $idBarang)
                ->update([
                    'stok_sistem'   => $stokSistemBenar,
                    'stok_fisik'    => $stokFisikBenar,
                    'selisih'       => $selisihBenar,
                    'nilai_selisih' => $nilaiSelisih
                ]);
        }

        $db->transComplete();

        if ($db->transStatus() === false) {
            CLI::write("Gagal memperbaiki data Jasmin Setrika.", 'red');
        } else {
            CLI::write("Berhasil memperbaiki data Jasmin Setrika Botol 1 L (B2019289)! Sistem: 68, Fisik: 28, Selisih: -40.", 'green');
        }
    }
}

