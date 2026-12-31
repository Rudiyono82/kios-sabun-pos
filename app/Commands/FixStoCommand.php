<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class FixStoCommand extends BaseCommand
{
    protected $group       = 'Database';
    protected $name        = 'sto:fix';
    protected $description = 'Set Jasmin Setrika to Sistem 66, Fisik 26, Selisih -40';

    public function run(array $params)
    {
        $db = \Config\Database::connect();
        $idBarang = 'B2019289';

        $db->transStart();

        $stokSistem = 66.00;
        $stokFisik  = 26.00;
        $selisih    = -40.00;
        $nilai      = $selisih * 14000.00;

        // 1. Update master barang & cabang ke posisi stok riil (26)
        $db->table('barang')->where('id_barang', $idBarang)->update(['stok' => $stokFisik]);
        $db->table('stok_cabang')->where('id_barang', $idBarang)->update(['stok' => $stokFisik]);

        // 2. Update detail STO aktif sesuai permintaan (Sistem 66, Fisik 26, Selisih -40)
        $sto = $db->table('stok_opname')->orderBy('id', 'DESC')->get()->getRowArray();
        if ($sto) {
            $db->table('stok_opname_detail')
                ->where('sto_id', $sto['id'])
                ->where('id_barang', $idBarang)
                ->update([
                    'stok_sistem'   => $stokSistem,
                    'stok_fisik'    => $stokFisik,
                    'selisih'       => $selisih,
                    'nilai_selisih' => $nilai
                ]);
        }

        $db->transComplete();

        if ($db->transStatus() === false) {
            CLI::write("Gagal update Jasmin Setrika.", 'red');
        } else {
            CLI::write("Berhasil update Jasmin Setrika! Sistem: {$stokSistem}, Fisik: {$stokFisik}, Selisih: {$selisih}.", 'green');
        }
    }
}


