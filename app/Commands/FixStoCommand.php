<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class FixStoCommand extends BaseCommand
{
    protected $group       = 'Database';
    protected $name        = 'sto:fix';
    protected $description = 'Sync STO system stock with Kartu Stok for Jasmin Setrika';

    public function run(array $params)
    {
        $db = \Config\Database::connect();
        $idBarang = 'B2019289'; // Jasmin Setrika Botol 1 L

        $db->transStart();

        // 1. Ambil sisa stok terakhir dari kartu_stok
        $lastKartu = $db->table('kartu_stok')
            ->where('id_barang', $idBarang)
            ->orderBy('tanggal', 'DESC')
            ->orderBy('id', 'DESC')
            ->get()
            ->getRowArray();

        $stokAktifKartu = $lastKartu ? (float)$lastKartu['sisa'] : 26.00;

        // 2. Update master barang & cabang
        $db->table('barang')->where('id_barang', $idBarang)->update(['stok' => $stokAktifKartu]);
        $db->table('stok_cabang')->where('id_barang', $idBarang)->update(['stok' => $stokAktifKartu]);

        // 3. Update detail STO aktif (STO2612001) agar stok_sistem sinkron dengan kartu stok
        $sto = $db->table('stok_opname')->orderBy('id', 'DESC')->get()->getRowArray();
        if ($sto) {
            $stokFisikAktif = 28.00; // Sesuai hitungan fisik riil
            $selisihBaru = $stokFisikAktif - $stokAktifKartu;
            $nilaiSelisihBaru = $selisihBaru * 14000.00; // Harga beli

            $db->table('stok_opname_detail')
                ->where('sto_id', $sto['id'])
                ->where('id_barang', $idBarang)
                ->update([
                    'stok_sistem'   => $stokAktifKartu,
                    'stok_fisik'    => $stokFisikAktif,
                    'selisih'       => $selisihBaru,
                    'nilai_selisih' => $nilaiSelisihBaru
                ]);
        }

        $db->transComplete();

        if ($db->transStatus() === false) {
            CLI::write("Gagal menyelaraskan stok STO dengan Kartu Stok.", 'red');
        } else {
            CLI::write("Berhasil menyelaraskan! Stok Sistem STO sekarang: {$stokAktifKartu}, Fisik: 28, Selisih: " . ($stokFisikAktif - $stokAktifKartu), 'green');
        }
    }
}


