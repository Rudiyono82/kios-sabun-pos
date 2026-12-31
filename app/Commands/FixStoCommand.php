<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class FixStoCommand extends BaseCommand
{
    protected $group       = 'Database';
    protected $name        = 'sto:fix';
    protected $description = 'Final sync for Jasmin Setrika';

    public function run(array $params)
    {
        $db = \Config\Database::connect();
        $idBarang = 'B2019289';

        $db->transStart();

        // 1. Tetapkan stok master riil 26 (sesuai kartu stok terakhir)
        $db->table('barang')->where('id_barang', $idBarang)->update(['stok' => 26.00]);
        $db->table('stok_cabang')->where('id_barang', $idBarang)->update(['stok' => 26.00]);

        // 2. Koreksi detail STO2612001 agar stok_sistem = 26 dan selisih terhadap fisik 28 adalah +2
        $sto = $db->table('stok_opname')->orderBy('id', 'DESC')->get()->getRowArray();
        if ($sto) {
            $db->table('stok_opname_detail')
                ->where('sto_id', $sto['id'])
                ->where('id_barang', $idBarang)
                ->update([
                    'stok_sistem' => 26.00,
                    'stok_fisik' => 28.00,
                    'selisih' => 2.00,
                    'nilai_selisih' => 2.00 * 14000.00
                ]);
        }

        $db->transComplete();

        if ($db->transStatus() === false) {
            CLI::write("Gagal sinkronisasi Jasmin.", 'red');
        } else {
            CLI::write("Jasmin Setrika berhasil disinkronkan ke: Sistem 26, Fisik 28, Selisih +2.", 'green');
        }
    }
}


