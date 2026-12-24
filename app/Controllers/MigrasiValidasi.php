<?php

namespace App\Controllers;

class MigrasiValidasi extends BaseController
{
    public function cekStokLama()
    {
        // Koneksi ke database lama (Access)
        // Menggunakan file DSN atau koneksi string direct
        try {
            $dbLama = \Config\Database::connect('db_lama_access');
            
            // Query stok dari database lama
            // Asumsi: tabel barang atau stok di database lama
            $barangLama = $dbLama->query("
                SELECT TOP 100 * FROM barang 
                ORDER BY nama_barang ASC
            ")->getResultArray();
            
            // Query stok baru
            $dbBaru = \Config\Database::connect();
            $barangBaru = $dbBaru->table('barang')
                ->select('id_barang, nama_barang, stok')
                ->orderBy('nama_barang', 'ASC')
                ->limit(100)
                ->get()
                ->getResultArray();
            
            $data = [
                'title' => 'Validasi Migrasi Stok',
                'stok_lama' => $barangLama,
                'stok_baru' => $barangBaru,
            ];
            
            return view('migrasi/validasi_stok', $data);
        } catch (\Exception $e) {
            return $this->response->setJSON([
                'status' => 'error',
                'message' => 'Gagal koneksi database lama: ' . $e->getMessage()
            ]);
        }
    }
}
