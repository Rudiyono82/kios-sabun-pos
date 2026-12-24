<?php
$db = \Config\Database::connect();
$db->transStart();

// 1. Batalkan/revert semua STO aktif/selesai agar stok kembali ke kondisi semula
$stoList = $db->table('stok_opname')->where('status !=', 'Dibatalkan')->get()->getResultArray();
foreach ($stoList as $sto) {
    $stoId = $sto['id'];
    $noSto = $sto['no_sto'];
    
    // Kembalikan stok cabang & kartu stok jika sudah disesuaikan
    $details = $db->table('stok_opname_detail')->where('sto_id', $stoId)->get()->getResultArray();
    foreach ($details as $d) {
        $selisih = (float)$d['selisih'];
        if ($selisih != 0) {
            $idBarang = $d['id_barang'];
            // Revert stok_cabang
            $sc = $db->table('stok_cabang')->where('id_barang', $idBarang)->where('id_cabang', 1)->get()->getRowArray();
            if ($sc) {
                $stokLama = (float)$sc['stok'] - $selisih;
                if ($stokLama < 0) $stokLama = 0;
                $db->table('stok_cabang')->where('id', $sc['id'])->update(['stok' => $stokLama, 'updated_at' => date('Y-m-d H:i:s')]);
            }
            $db->query("UPDATE barang SET stok = (SELECT COALESCE(SUM(stok), 0) FROM stok_cabang WHERE id_barang = ?), updated_at = ? WHERE id_barang = ?", [$idBarang, date('Y-m-d H:i:s'), $idBarang]);
            
            // Catat kartu stok revert
            $db->table('kartu_stok')->insert([
                'tanggal' => date('Y-m-d H:i:s'),
                'id_barang' => $idBarang,
                'tipe' => $selisih > 0 ? 'KELUAR' : 'MASUK',
                'no_referensi' => $noSto . '-REVERT',
                'masuk' => $selisih < 0 ? abs($selisih) : 0,
                'keluar' => $selisih > 0 ? $selisih : 0,
                'sisa' => (float)$db->table('barang')->where('id_barang', $idBarang)->get()->getRow('stok'),
                'keterangan' => 'Revert Pembatalan STO ' . $noSto
            ]);
        }
    }
    
    // Ubah status STO menjadi Dibatalkan
    $db->table('stok_opname')->where('id', $stoId)->update(['status' => 'Dibatalkan']);
}

$db->transComplete();
if ($db->transStatus() === false) {
    echo "Gagal mereset STO.\n";
} else {
    echo "Berhasil merevert dan membatalkan seluruh sesi STO. Stok telah dikembalikan ke posisi semula.\n";
}
