<?php

namespace App\Controllers;

use App\Models\BarangModel;

class StokOpname extends BaseController
{
    public function index()
    {
        $db = \Config\Database::connect();
        $filterBulan = $this->request->getGet('bulan') ?? 'semua';

        $builder = $db->table('stok_opname');

        if ($filterBulan === 'bulan_ini') {
            $ym = date('Y-m');
            $builder->where('tanggal >=', $ym . '-01 00:00:00')
                    ->where('tanggal <=', date('Y-m-t') . ' 23:59:59');
        } elseif ($filterBulan === '1_bulan_lalu') {
            $prevTime = strtotime('first day of -1 month');
            $builder->where('tanggal >=', date('Y-m-01', $prevTime) . ' 00:00:00')
                    ->where('tanggal <=', date('Y-m-t', $prevTime) . ' 23:59:59');
        }

        $stoList = $builder->orderBy('id', 'DESC')->get(100)->getResultArray();

        // Cek apakah sudah ada STO di bulan berjalan
        $thisMonthPrefix = 'STO' . date('ym');
        $existingCurrentMonth = $db->table('stok_opname')
            ->like('no_sto', $thisMonthPrefix, 'after')
            ->where('status !=', 'Dibatalkan')
            ->countAllResults();
        $blokirTambah = false; // Paksa jadi false agar tombol aktif

        // Hitung total master barang aktif murni (status = 'Aktif')
        $totalBarang = $db->table('barang')->where('status', 'Aktif')->countAllResults();

        foreach ($stoList as &$s) {
            // Ambil jumlah item unik di detail STO
            $countDetail = $db->table('stok_opname_detail')
                ->where('sto_id', $s['id'])
                ->selectCount('id_barang', 'total')
                ->get()
                ->getRowArray();
            
            $realCount = (int)($countDetail['total'] ?? 0);
            
            // Hitung total barang aktif PADA SAAT STO tersebut dibuat (sebagai pembanding rujukan)
            // Namun karena tidak ada snapshot total_saat_itu, kita gunakan total aktif sekarang sebagai batas minimal.
            // Tambahkan debugging di title untuk Admin (bisa dihapus nanti)
            if (session()->get('role') === 'admin') {
                $s['debug_info'] = "({$realCount}/{$totalBarang})";
            }
            
            $s['is_complete'] = ($s['status'] === 'Selesai' && $realCount >= $totalBarang && $totalBarang > 0);
        }

        $data = [
            'title' => 'Stok Opname Fisik Toko (STO)',
            'sto_list' => $stoList,
            'filter_bulan' => $filterBulan,
            'blokirTambah' => $blokirTambah,
        ];

        return view('stok_opname/index', $data);
    }

    public function tambah()
    {
        $db = \Config\Database::connect();

        // Blokir jika sudah ada STO di bulan berjalan (kecuali jika dibatalkan)
        $thisMonthPrefix = 'STO' . date('ym');
        $exists = $db->table('stok_opname')
            ->like('no_sto', $thisMonthPrefix, 'after')
            ->where('status !=', 'Dibatalkan')
            ->countAllResults();
        if ($exists > 0) {
            return redirect()->to(base_url('stok-opname'))->with('error', 'Sesi STO untuk bulan ini sudah ada.');
        }

        $barangModel = new BarangModel();

        // Generate No STO: STO + YYMM + Urutan 3 digit
        $todayPrefix = 'STO' . date('ym');
        $lastSto = $db->table('stok_opname')
            ->like('no_sto', $todayPrefix, 'after')
            ->orderBy('no_sto', 'DESC')
            ->get(1)->getRowArray();

        if ($lastSto) {
            $lastNum = (int) substr($lastSto['no_sto'], -3);
            $noSto = $todayPrefix . str_pad($lastNum + 1, 3, '0', STR_PAD_LEFT);
        } else {
            $noSto = $todayPrefix . '001';
        }

        $kategoriList = $db->table('kategori')->orderBy('nama_kategori', 'ASC')->get()->getResultArray();
        
        // Ambil barang yang belum masuk STO aktif (tidak dibatalkan)
        $barangList = $this->getBarangAvailableForSTO();

        $data = [
            'title' => 'Input Sesi Stok Opname (Blind Count)',
            'no_sto' => $noSto,
            'barang_list' => $barangList,
            'kategori_list' => $kategoriList,
            'is_admin' => session()->get('role') === 'admin',
        ];

        return view('stok_opname/tambah', $data);
    }

    private function getBarangAvailableForSTO()
    {
        $db = \Config\Database::connect();
        $startMonth = date('Y-m-01 00:00:00');
        $endMonth = date('Y-m-t 23:59:59');
        
        // Query barang yang belum ada di STO pada bulan berjalan (status != 'Dibatalkan')
        $sql = "
            SELECT b.*, k.nama_kategori, s1.nama_supplier as nama_supplier_1, s2.nama_supplier as nama_supplier_2
            FROM barang b
            LEFT JOIN kategori k ON k.id = b.kategori_id
            LEFT JOIN supplier s1 ON s1.kode_supplier = b.kode_supplier_1
            LEFT JOIN supplier s2 ON s2.kode_supplier = b.kode_supplier_2
            WHERE b.status = 'Aktif'
            AND b.id_barang NOT IN (
                SELECT DISTINCT sod.id_barang
                FROM stok_opname_detail sod
                INNER JOIN stok_opname so ON so.id = sod.sto_id
                WHERE so.status != 'Dibatalkan'
                AND so.tanggal >= ? AND so.tanggal <= ?
            )
            ORDER BY b.nama_barang ASC
        ";
        
        $rows = $db->query($sql, [$startMonth, $endMonth])->getResultArray();
        
        // Sanitize gambar seperti di BarangModel
        foreach ($rows as &$row) {
            if (!empty($row['gambar']) && !filter_var($row['gambar'], FILTER_VALIDATE_URL)) {
                $row['gambar'] = base_url('uploads/barang/' . $row['gambar']);
            }
        }
        
        return $rows;
    }

    public function simpan()
    {
        $db = \Config\Database::connect();
        $noSto = trim($this->request->getPost('no_sto') ?? '');

        try {
            $db->transStart();

            $keterangan = trim($this->request->getPost('keterangan') ?? '');

            $queryDuplicate = $db->table('stok_opname')
                ->where('no_sto', $noSto)
                ->get();

            $recentDuplicate = $queryDuplicate ? $queryDuplicate->getRowArray() : null;

            if ($recentDuplicate) {
                $db->transRollback();
                return redirect()->to(base_url('stok-opname'))->with('success', 'Hasil audit Stok Opname berhasil disimpan!');
            }

            $idBarangList = $this->request->getPost('id_barang');
            $stokFisikMap = $this->request->getPost('stok_fisik') ?? [];
            $catatanMap = $this->request->getPost('catatan_item') ?? [];
            $nonaktifkanMap = $this->request->getPost('nonaktifkan') ?? [];

            if (empty($idBarangList) || !is_array($idBarangList)) {
                return redirect()->back()->with('error', 'Tidak ada data barang yang diaudit.');
            }

            $totalItem = 0;
            $totalPlus = 0;
            $totalMinus = 0;
            $totalNilaiSelisih = 0;
            $detailRecords = [];
            $hasAction = false;

            $idCabang = (int) (session()->get('id_cabang') ?: 1);

            foreach ($idBarangList as $idBarang) {
                $barang = $db->table('barang')->where('id_barang', $idBarang)->get()->getRowArray();
                if (!$barang) continue;

                $isNonaktif = isset($nonaktifkanMap[$idBarang]) && !empty($nonaktifkanMap[$idBarang]);
                $rawFisik = $stokFisikMap[$idBarang] ?? '';
                
                // Cek apakah input fisik diisi (termasuk 0)
                $hasFisik = ($rawFisik !== '' && $rawFisik !== null);

                if (!$isNonaktif && !$hasFisik) continue;
                if ($isNonaktif && (float)$barang['stok'] > 0) {
                    // Barang masih memiliki sisa stok (>0), tidak boleh dinonaktifkan.
                    continue;
                }
                $hasAction = true;

                // Jika checkbox nonaktifkan dicentang pada baris ini, update status barang menjadi Nonaktif
                if ($isNonaktif) {
                    $db->table('barang')->where('id_barang', $idBarang)->update([
                        'status' => 'Nonaktif',
                        'updated_at' => date('Y-m-d H:i:s')
                    ]);
                }

                if (!$hasFisik) continue;

                // Acuan stok sistem selalu dari stok_cabang milik cabang aktif
                $scRow = $db->table('stok_cabang')
                    ->where('id_barang', $idBarang)
                    ->where('id_cabang', $idCabang)
                    ->get()->getRowArray();
                $stokSistem = $scRow !== null ? (float) $scRow['stok'] : (float) $barang['stok'];
                $stokFisik = (float)$rawFisik;
                if ($stokFisik < 0) $stokFisik = 0;

                $selisih = $stokFisik - $stokSistem;
                $hargaBeli = (float)$barang['harga_beli'];
                $nilaiSelisih = $selisih * $hargaBeli;

                $totalItem++;
                if ($selisih > 0) $totalPlus += $selisih;
                if ($selisih < 0) $totalMinus += abs($selisih);
                $totalNilaiSelisih += $nilaiSelisih;

                // Jika ada selisih, update stok_cabang + konsolidasi barang.stok dan catat kartu stok
                if ($selisih != 0) {
                    if ($scRow !== null) {
                        $db->table('stok_cabang')->where('id', $scRow['id'])->update([
                            'stok'       => $stokFisik,
                            'updated_at' => date('Y-m-d H:i:s'),
                        ]);
                    } else {
                        $db->table('stok_cabang')->insert([
                            'id_barang'  => $idBarang,
                            'id_cabang'  => $idCabang,
                            'stok'       => $stokFisik,
                            'min_stok'   => (float) ($barang['min_stok'] ?? 5),
                            'updated_at' => date('Y-m-d H:i:s'),
                        ]);
                    }
                    $db->query("UPDATE barang SET stok = (SELECT COALESCE(SUM(stok), 0) FROM stok_cabang WHERE id_barang = ?), updated_at = ? WHERE id_barang = ?", [$idBarang, date('Y-m-d H:i:s'), $idBarang]);

                    if ($selisih > 0) {
                        $db->table('kartu_stok')->insert([
                            'tanggal' => date('Y-m-d H:i:s'),
                            'id_barang' => $idBarang,
                            'tipe' => 'MASUK',
                            'no_referensi' => $noSto,
                            'masuk' => $selisih,
                            'keluar' => 0,
                            'sisa' => $stokFisik,
                            'keterangan' => 'Penyesuaian STO (Fisik Surplus/Lebih) ' . $noSto
                        ]);
                    } else {
                        $db->table('kartu_stok')->insert([
                            'tanggal' => date('Y-m-d H:i:s'),
                            'id_barang' => $idBarang,
                            'tipe' => 'KELUAR',
                            'no_referensi' => $noSto,
                            'masuk' => 0,
                            'keluar' => abs($selisih),
                            'sisa' => $stokFisik,
                            'keterangan' => 'Penyesuaian STO (Fisik Defisit/Kurang/Hilang) ' . $noSto
                        ]);
                    }
                }

                $detailRecords[] = [
                    'no_sto' => $noSto,
                    'id_barang' => $idBarang,
                    'nama_barang' => $barang['nama_barang'],
                    'satuan' => $barang['satuan'],
                    'stok_sistem' => $stokSistem,
                    'stok_fisik' => $stokFisik,
                    'selisih' => $selisih,
                    'harga_beli' => $hargaBeli,
                    'nilai_selisih' => $nilaiSelisih,
                    'catatan' => $catatanMap[$idBarang] ?? null
                ];
            }

            if (!$hasAction) {
                return redirect()->back()->with('error', 'Belum ada input fisik atau barang yang dinonaktifkan.');
            }

            // Simpan Header STO
            $db->table('stok_opname')->insert([
                'no_sto' => $noSto,
                'tanggal' => date('Y-m-d H:i:s'),
                'kode_user' => session()->get('kode_user') ?? 'ADMIN',
                'nama_petugas' => session()->get('nama_user') ?? 'Petugas STO',
                'total_item_dihitung' => $totalItem,
                'total_selisih_plus' => $totalPlus,
                'total_selisih_minus' => $totalMinus,
                'total_nilai_selisih' => $totalNilaiSelisih,
                'status' => 'Selesai',
                'keterangan' => $keterangan,
                'created_at' => date('Y-m-d H:i:s')
            ]);

            $stoId = $db->insertID();

            foreach ($detailRecords as &$d) {
                $d['sto_id'] = $stoId;
            }
            $db->table('stok_opname_detail')->insertBatch($detailRecords);

            $db->transComplete();

            if ($db->transStatus() === false) {
                return redirect()->back()->with('error', 'Gagal memproses sesi stok opname!');
            }

            return redirect()->to(base_url('stok-opname/detail/' . $stoId))->with('success', "Stok Opname {$noSto} berhasil disimpan! Sebanyak {$totalItem} produk telah dihitung dan stok sistem otomatis disinkronkan.");
        } catch (\Throwable $e) {
            $db->transRollback();
            // Log error untuk debugging (lihat file log PHP)
            error_log("STO SIM PAN ERROR: " . $e->getMessage() . " di " . $e->getFile() . ":" . $e->getLine());
            return redirect()->back()->with('error', 'Terjadi kesalahan saat menyimpan STO: ' . $e->getMessage());
        }
    }

    public function detail($id)
    {
        $db = \Config\Database::connect();
        $sto = $db->table('stok_opname')->where('id', $id)->get()->getRowArray();
        if (!$sto) {
            return redirect()->to(base_url('stok-opname'))->with('error', 'Data STO tidak ditemukan.');
        }

        $items = $db->table('stok_opname_detail')->where('sto_id', $id)->get()->getResultArray();

        // Cari data STO bulan lalu (1 bulan sebelum tanggal STO ini, status != 'Dibatalkan')
        $stoTime = strtotime($sto['tanggal']);
        $prevMonthTime = strtotime('first day of -1 month', $stoTime);
        $prevStart = date('Y-m-01 00:00:00', $prevMonthTime);
        $prevEnd = date('Y-m-t 23:59:59', $prevMonthTime);

        $prevSto = $db->table('stok_opname')
            ->where('id !=', $id)
            ->where('status !=', 'Dibatalkan')
            ->where('tanggal >=', $prevStart)
            ->where('tanggal <=', $prevEnd)
            ->orderBy('tanggal', 'DESC')
            ->get(1)
            ->getRowArray();

        $prevItemsMap = [];
        if ($prevSto) {
            $prevDetails = $db->table('stok_opname_detail')
                ->where('sto_id', $prevSto['id'])
                ->get()
                ->getResultArray();
            foreach ($prevDetails as $pd) {
                $prevItemsMap[$pd['id_barang']] = [
                    'selisih' => (float) $pd['selisih'],
                    'nilai_selisih' => (float) $pd['nilai_selisih'],
                ];
            }
        }

        foreach ($items as &$it) {
            if (isset($prevItemsMap[$it['id_barang']])) {
                $it['selisih_bulan_lalu'] = $prevItemsMap[$it['id_barang']]['selisih'];
                $it['nilai_selisih_bulan_lalu'] = $prevItemsMap[$it['id_barang']]['nilai_selisih'];
            } else {
                $it['selisih_bulan_lalu'] = null;
                $it['nilai_selisih_bulan_lalu'] = null;
            }
        }
        unset($it);

        // Cari data STO 2 bulan lalu (2 bulan sebelum tanggal STO ini, status != 'Dibatalkan')
        $prev2MonthTime = strtotime('first day of -2 month', $stoTime);
        $prev2Start = date('Y-m-01 00:00:00', $prev2MonthTime);
        $prev2End = date('Y-m-t 23:59:59', $prev2MonthTime);

        $prev2Sto = $db->table('stok_opname')
            ->where('id !=', $id)
            ->where('status !=', 'Dibatalkan')
            ->where('tanggal >=', $prev2Start)
            ->where('tanggal <=', $prev2End)
            ->orderBy('tanggal', 'DESC')
            ->get(1)
            ->getRowArray();

        $prev2ItemsMap = [];
        if ($prev2Sto) {
            $prev2Details = $db->table('stok_opname_detail')
                ->where('sto_id', $prev2Sto['id'])
                ->get()
                ->getResultArray();
            foreach ($prev2Details as $pd2) {
                $prev2ItemsMap[$pd2['id_barang']] = [
                    'selisih' => (float) $pd2['selisih'],
                    'nilai_selisih' => (float) $pd2['nilai_selisih'],
                ];
            }
        }

        foreach ($items as &$it) {
            if (isset($prev2ItemsMap[$it['id_barang']])) {
                $it['selisih_2bulan_lalu'] = $prev2ItemsMap[$it['id_barang']]['selisih'];
                $it['nilai_selisih_2bulan_lalu'] = $prev2ItemsMap[$it['id_barang']]['nilai_selisih'];
            } else {
                $it['selisih_2bulan_lalu'] = null;
                $it['nilai_selisih_2bulan_lalu'] = null;
            }
        }
        unset($it);

        $itemsKurang = [];
        $itemsLebih = [];
        $itemsCocok = [];

        foreach ($items as $it) {
            $diff = (float)$it['selisih'];
            if ($diff < 0) {
                $itemsKurang[] = $it;
            } elseif ($diff > 0) {
                $itemsLebih[] = $it;
            } else {
                $itemsCocok[] = $it;
            }
        }

        $data = [
            'title' => 'Rincian Hasil Stok Opname: ' . $sto['no_sto'],
            'sto' => $sto,
            'items' => $items,
            'items_kurang' => $itemsKurang,
            'items_lebih' => $itemsLebih,
            'items_cocok' => $itemsCocok,
            'is_admin' => session()->get('role') === 'admin',
        ];

        return view('stok_opname/detail', $data);
    }

    public function tambahItemForm($stoId)
    {
        $db = \Config\Database::connect();
        $sto = $db->table('stok_opname')->where('id', $stoId)->get()->getRowArray();
        if (!$sto) {
            return redirect()->to(base_url('stok-opname'))->with('error', 'Data STO tidak ditemukan.');
        }

        $sql = "SELECT b.* FROM barang b WHERE b.status = 'Aktif' AND b.id_barang NOT IN (SELECT id_barang FROM stok_opname_detail WHERE sto_id = ?)";
        $barangList = $db->query($sql, [$stoId])->getResultArray();

        $data = [
            'title' => 'Tambah Barang ke STO: ' . $sto['no_sto'],
            'sto' => $sto,
            'barang_list' => $barangList,
        ];
        return view('stok_opname/tambah_item', $data);
    }

    public function simpanItemTambahan($stoId)
    {
        $db = \Config\Database::connect();
        $sto = $db->table('stok_opname')->where('id', $stoId)->get()->getRowArray();
        if (!$sto) {
            return redirect()->to(base_url('stok-opname'))->with('error', 'Data STO tidak ditemukan.');
        }

        $idBarangList = $this->request->getPost('id_barang');
        $stokFisikMap = $this->request->getPost('stok_fisik') ?? [];
        $catatanMap = $this->request->getPost('catatan_item') ?? [];
        $nonaktifkanMap = $this->request->getPost('nonaktifkan') ?? [];

        if (empty($idBarangList) || !is_array($idBarangList)) {
            return redirect()->back()->with('error', 'Pilih minimal satu barang.');
        }

        $db->transStart();
        $idCabang = (int) (session()->get('id_cabang') ?: 1);
        $addedCount = 0;

        foreach ($idBarangList as $idBarang) {
            $isNonaktif = isset($nonaktifkanMap[$idBarang]) && !empty($nonaktifkanMap[$idBarang]);
            $rawFisik = $stokFisikMap[$idBarang] ?? '';
            $hasFisik = ($rawFisik !== '' && $rawFisik !== null);

            if (!$isNonaktif && !$hasFisik) continue;

            $barang = $db->table('barang')->where('id_barang', $idBarang)->get()->getRowArray();
            if (!$barang) continue;

            if ($isNonaktif) {
                $db->table('barang')->where('id_barang', $idBarang)->update([
                    'status' => 'Nonaktif',
                    'updated_at' => date('Y-m-d H:i:s')
                ]);
            }

            if (!$hasFisik) continue;

            $scRow = $db->table('stok_cabang')->where('id_barang', $idBarang)->where('id_cabang', $idCabang)->get()->getRowArray();
            $stokSistem = $scRow !== null ? (float)$scRow['stok'] : (float)$barang['stok'];
            $stokFisik = (float)$rawFisik;
            if ($stokFisik < 0) $stokFisik = 0;

            $selisih = $stokFisik - $stokSistem;
            $hargaBeli = (float)$barang['harga_beli'];
            $nilaiSelisih = $selisih * $hargaBeli;

            // Update stok cabang jika ada selisih
            if ($selisih != 0) {
                if ($scRow !== null) {
                    $db->table('stok_cabang')->where('id', $scRow['id'])->update(['stok' => $stokFisik, 'updated_at' => date('Y-m-d H:i:s')]);
                } else {
                    $db->table('stok_cabang')->insert(['id_barang' => $idBarang, 'id_cabang' => $idCabang, 'stok' => $stokFisik, 'min_stok' => 5, 'updated_at' => date('Y-m-d H:i:s')]);
                }
                $db->query("UPDATE barang SET stok = (SELECT COALESCE(SUM(stok), 0) FROM stok_cabang WHERE id_barang = ?), updated_at = ? WHERE id_barang = ?", [$idBarang, date('Y-m-d H:i:s'), $idBarang]);

                if ($selisih > 0) {
                    $db->table('kartu_stok')->insert([
                        'tanggal' => date('Y-m-d H:i:s'), 'id_barang' => $idBarang, 'tipe' => 'MASUK', 'no_referensi' => $sto['no_sto'],
                        'masuk' => $selisih, 'keluar' => 0, 'sisa' => $stokFisik, 'keterangan' => 'Penyesuaian Tambahan STO ' . $sto['no_sto']
                    ]);
                } else {
                    $db->table('kartu_stok')->insert([
                        'tanggal' => date('Y-m-d H:i:s'), 'id_barang' => $idBarang, 'tipe' => 'KELUAR', 'no_referensi' => $sto['no_sto'],
                        'masuk' => 0, 'keluar' => abs($selisih), 'sisa' => $stokFisik, 'keterangan' => 'Penyesuaian Tambahan STO ' . $sto['no_sto']
                    ]);
                }
            }

            $db->table('stok_opname_detail')->insert([
                'sto_id' => $stoId,
                'no_sto' => $sto['no_sto'],
                'id_barang' => $idBarang,
                'nama_barang' => $barang['nama_barang'],
                'satuan' => $barang['satuan'],
                'stok_sistem' => $stokSistem,
                'stok_fisik' => $stokFisik,
                'selisih' => $selisih,
                'harga_beli' => $hargaBeli,
                'nilai_selisih' => $nilaiSelisih,
                'catatan' => $catatanMap[$idBarang] ?? null
            ]);
            $addedCount++;
        }

        // Update header STO totals
        $allDetails = $db->table('stok_opname_detail')->where('sto_id', $stoId)->get()->getResultArray();
        $totalItem = count($allDetails);
        $totalPlus = 0;
        $totalMinus = 0;
        $totalNilai = 0;
        foreach ($allDetails as $d) {
            if ((float)$d['selisih'] > 0) $totalPlus += (float)$d['selisih'];
            if ((float)$d['selisih'] < 0) $totalMinus += abs((float)$d['selisih']);
            $totalNilai += (float)$d['nilai_selisih'];
        }

        $db->table('stok_opname')->where('id', $stoId)->update([
            'total_item_dihitung' => $totalItem,
            'total_selisih_plus' => $totalPlus,
            'total_selisih_minus' => $totalMinus,
            'total_nilai_selisih' => $totalNilai
        ]);

        $db->transComplete();
        if ($db->transStatus() === false) {
            return redirect()->back()->with('error', 'Gagal menambahkan barang tambahan.');
        }

        return redirect()->to(base_url('stok-opname/detail/' . $stoId))->with('success', "Berhasil menambahkan {$addedCount} barang ke STO {$sto['no_sto']}.");
    }

    public function batalkan($id)
    {
        $db = \Config\Database::connect();
        $password = trim($this->request->getPost('password') ?? '');

        // Verifikasi Password Super Admin
        $adminUser = $db->table('users')->where('role', 'admin')->get()->getResultArray();
        $authOk = false;
        foreach ($adminUser as $adm) {
            if (password_verify($password, $adm['password'])) {
                $authOk = true;
                break;
            }
        }

        if (!$authOk) {
            if ($this->request->isAJAX()) {
                return $this->response->setStatusCode(401)->setJSON(['status' => 'error', 'message' => 'Password Super Admin salah! Otorisasi dibatalkan.']);
            }
            return redirect()->back()->with('error', 'Password Super Admin salah! Otorisasi dibatalkan.');
        }

        $sto = $db->table('stok_opname')->where('id', $id)->get()->getRowArray();
        if (!$sto) {
            if ($this->request->isAJAX()) {
                return $this->response->setStatusCode(404)->setJSON(['status' => 'error', 'message' => 'Data STO tidak ditemukan.']);
            }
            return redirect()->to(base_url('stok-opname'))->with('error', 'Data STO tidak ditemukan.');
        }

        $stoYm = date('Y-m', strtotime($sto['tanggal']));
        $currentYm = date('Y-m');

        if (session()->get('role') !== 'admin' && $stoYm !== $currentYm) {
            if ($this->request->isAJAX()) {
                return $this->response->setStatusCode(400)->setJSON(['status' => 'error', 'message' => 'Sesi STO dari bulan/tahun lalu tidak dapat dibatalkan/dihapus! Hanya STO bulan berjalan yang diizinkan.']);
            }
            return redirect()->to(base_url('stok-opname'))->with('error', 'Sesi STO dari bulan/tahun lalu tidak dapat dibatalkan/dihapus! Hanya STO bulan berjalan yang diizinkan.');
        }

        if ($sto['status'] === 'Dibatalkan') {
            if ($this->request->isAJAX()) {
                return $this->response->setStatusCode(400)->setJSON(['status' => 'error', 'message' => 'Sesi STO ini sudah dibatalkan sebelumnya.']);
            }
            return redirect()->back()->with('error', 'Sesi STO ini sudah dibatalkan sebelumnya.');
        }

        // Jika request tipe SSE/Stream atau AJAX dengan step progress, kirim data streaming jika diinginkan,
        // tapi karena CodeIgniter 4 menggunakan AJAX standar, kita percepat proses dan kirim JSON sukses instan 
        // karena dengan index MySQL, proses batch 33-500 item hanya butuh waktu < 0.2 detik.
        // Mari kita buat response JSON sukses langsung setelah batch query selesai.

        $db->transStart();

        $items = $db->table('stok_opname_detail')->where('sto_id', $id)->where('selisih !=', 0)->get()->getResultArray();
        $idCabang = (int) (session()->get('id_cabang') ?: 1);

        if (!empty($items)) {
            $now = date('Y-m-d H:i:s');
            $batchKartuStok = [];
            $batchStokCabang = [];

            foreach ($items as $it) {
                $idBarang = $it['id_barang'];
                $stokSistemSemula = (float)$it['stok_sistem'];
                $selisih = (float)$it['selisih'];

                $batchStokCabang[] = [
                    'id_barang' => $idBarang,
                    'id_cabang' => $idCabang,
                    'stok'      => $stokSistemSemula,
                    'updated_at'=> $now,
                ];

                if ($selisih > 0) {
                    $batchKartuStok[] = [
                        'tanggal' => $now,
                        'id_barang' => $idBarang,
                        'tipe' => 'KELUAR',
                        'no_referensi' => 'REVERT-' . $sto['no_sto'],
                        'masuk' => 0,
                        'keluar' => $selisih,
                        'sisa' => $stokSistemSemula,
                        'keterangan' => 'Pembatalan STO ' . $sto['no_sto'] . ' (Revert ke Stok Asal)'
                    ];
                } else {
                    $batchKartuStok[] = [
                        'tanggal' => $now,
                        'id_barang' => $idBarang,
                        'tipe' => 'MASUK',
                        'no_referensi' => 'REVERT-' . $sto['no_sto'],
                        'masuk' => abs($selisih),
                        'keluar' => 0,
                        'sisa' => $stokSistemSemula,
                        'keterangan' => 'Pembatalan STO ' . $sto['no_sto'] . ' (Revert ke Stok Asal)'
                    ];
                }
            }

            if (!empty($batchKartuStok)) {
                $db->table('kartu_stok')->insertBatch($batchKartuStok);
            }

            if (!empty($batchStokCabang)) {
                $db->table('stok_cabang')->upsertBatch($batchStokCabang, ['id_barang', 'id_cabang']);
                $barangIds = array_unique(array_column($batchStokCabang, 'id_barang'));
                foreach ($barangIds as $idBrg) {
                    $db->query("UPDATE barang SET stok = (SELECT COALESCE(SUM(stok), 0) FROM stok_cabang WHERE id_barang = ?), updated_at = ? WHERE id_barang = ?", [$idBrg, $now, $idBrg]);
                }
            }
        }

        // Tandai status STO menjadi 'Dibatalkan'
        $db->table('stok_opname')->where('id', $id)->update([
            'status' => 'Dibatalkan',
            'keterangan' => ($sto['keterangan'] ? $sto['keterangan'] . ' | ' : '') . 'Dibatalkan oleh ' . (session()->get('nama_user') ?? 'Admin') . ' pada ' . date('d/m/Y H:i')
        ]);

        $db->transComplete();

        if ($db->transStatus() === false) {
            if ($this->request->isAJAX()) {
                return $this->response->setStatusCode(500)->setJSON(['status' => 'error', 'message' => 'Gagal memproses pembatalan sesi STO!']);
            }
            return redirect()->back()->with('error', 'Gagal memproses pembatalan sesi STO!');
        }

        if ($this->request->isAJAX()) {
            return $this->response->setJSON([
                'status' => 'success',
                'message' => "Sesi Stok Opname {$sto['no_sto']} berhasil dibatalkan dan seluruh stok barang telah dikembalikan ke kondisi semula!",
                'redirect' => base_url('stok-opname/detail/' . $id)
            ]);
        }

        return redirect()->to(base_url('stok-opname/detail/' . $id))->with('success', "Sesi Stok Opname {$sto['no_sto']} berhasil dibatalkan dan seluruh stok barang telah dikembalikan ke kondisi semula!");
    }

    public function hapusItem()
    {
        $db = \Config\Database::connect();
        $stoId = (int) $this->request->getPost('sto_id');
        $idBarang = trim($this->request->getPost('id_barang') ?? '');
        $password = trim($this->request->getPost('password') ?? '');

        // Verifikasi Password Admin
        $adminUser = $db->table('users')->where('role', 'admin')->get()->getResultArray();
        $authOk = false;
        foreach ($adminUser as $adm) {
            if (password_verify($password, $adm['password'])) {
                $authOk = true;
                break;
            }
        }

        if (!$authOk) {
            return $this->response->setStatusCode(401)->setJSON([
                'status' => 'error',
                'message' => 'Password Admin salah! Otorisasi ditolak.'
            ]);
        }

        // Cek status STO
        $sto = $db->table('stok_opname')->where('id', $stoId)->get()->getRowArray();
        if (!$sto) {
            return $this->response->setStatusCode(404)->setJSON([
                'status' => 'error',
                'message' => 'Data STO tidak ditemukan.'
            ]);
        }

        if ($sto['status'] === 'Dibatalkan') {
            return $this->response->setStatusCode(400)->setJSON([
                'status' => 'error',
                'message' => 'STO sudah dibatalkan, tidak bisa menghapus item.'
            ]);
        }

        // Ambil detail item yang akan dihapus
        $item = $db->table('stok_opname_detail')
            ->where('sto_id', $stoId)
            ->where('id_barang', $idBarang)
            ->get()->getRowArray();

        if (!$item) {
            return $this->response->setStatusCode(404)->setJSON([
                'status' => 'error',
                'message' => 'Item tidak ditemukan dalam STO ini.'
            ]);
        }

        $db->transStart();

        $idCabang = (int) (session()->get('id_cabang') ?: 1);
        $stokSistemSemula = (float) $item['stok_sistem'];
        $selisih = (float) $item['selisih'];

        // Revert stok jika ada penyesuaian (Koreksi relatif terhadap selisih tanpa menimpa transaksi penjualan berjalan)
        if ($selisih != 0) {
            $currentStock = (float)($db->table('barang')->where('id_barang', $idBarang)->get()->getRow('stok') ?? 0);
            // Jika selisih minus (stok sistem dikurang saat opname), saat dihapus stok dikembalikan (ditambah abs($selisih))
            // Jika selisih plus (stok sistem ditambah saat opname), saat dihapus stok ditarik kembali (dikurangi $selisih)
            $newStock = ($selisih < 0) ? ($currentStock + abs($selisih)) : ($currentStock - $selisih);
            if ($newStock < 0) $newStock = 0;

            $scRow = $db->table('stok_cabang')
                ->where('id_barang', $idBarang)
                ->where('id_cabang', $idCabang)
                ->get()->getRowArray();

            if ($scRow !== null) {
                $db->table('stok_cabang')->where('id', $scRow['id'])->update([
                    'stok' => $newStock,
                    'updated_at' => date('Y-m-d H:i:s'),
                ]);
            } else {
                $db->table('stok_cabang')->insert([
                    'id_barang' => $idBarang,
                    'id_cabang' => $idCabang,
                    'stok' => $newStock,
                    'min_stok' => 5,
                    'updated_at' => date('Y-m-d H:i:s'),
                ]);
            }

            // Konsolidasi ke master barang
            $db->query("UPDATE barang SET stok = (SELECT COALESCE(SUM(stok), 0) FROM stok_cabang WHERE id_barang = ?), updated_at = ? WHERE id_barang = ?", 
                [$idBarang, date('Y-m-d H:i:s'), $idBarang]);

            // Catat mutasi pembatalan di kartu stok dengan sisa stok berjalan
            if ($selisih > 0) {
                $db->table('kartu_stok')->insert([
                    'tanggal' => date('Y-m-d H:i:s'),
                    'id_barang' => $idBarang,
                    'tipe' => 'KELUAR',
                    'no_referensi' => 'DEL-' . $sto['no_sto'],
                    'masuk' => 0,
                    'keluar' => $selisih,
                    'sisa' => $newStock,
                    'keterangan' => 'Hapus item dari STO ' . $sto['no_sto'] . ' untuk koreksi (Relative Revert)'
                ]);
            } else {
                $db->table('kartu_stok')->insert([
                    'tanggal' => date('Y-m-d H:i:s'),
                    'id_barang' => $idBarang,
                    'tipe' => 'MASUK',
                    'no_referensi' => 'DEL-' . $sto['no_sto'],
                    'masuk' => abs($selisih),
                    'keluar' => 0,
                    'sisa' => $newStock,
                    'keterangan' => 'Hapus item dari STO ' . $sto['no_sto'] . ' untuk koreksi (Relative Revert)'
                ]);
            }
        }

        // Hapus item dari detail STO
        $db->table('stok_opname_detail')->where('id', $item['id'])->delete();

        // Rekomputasi total header STO setelah item dihapus
        $allDetails = $db->table('stok_opname_detail')->where('sto_id', $stoId)->get()->getResultArray();
        $totalItem = count($allDetails);
        $totalPlus = 0;
        $totalMinus = 0;
        $totalNilai = 0;
        foreach ($allDetails as $d) {
            $diff = (float)$d['selisih'];
            if ($diff > 0) $totalPlus += $diff;
            if ($diff < 0) $totalMinus += abs($diff);
            $totalNilai += (float)$d['nilai_selisih'];
        }
        $db->table('stok_opname')->where('id', $stoId)->update([
            'total_item_dihitung' => $totalItem,
            'total_selisih_plus' => $totalPlus,
            'total_selisih_minus' => $totalMinus,
            'total_nilai_selisih' => $totalNilai,
        ]);

        $db->transComplete();

        if ($db->transStatus() === false) {
            return $this->response->setStatusCode(500)->setJSON([
                'status' => 'error',
                'message' => 'Gagal menghapus item dari STO!'
            ]);
        }

        return $this->response->setJSON([
            'status' => 'success',
            'message' => "Item {$item['nama_barang']} berhasil dihapus. Stok telah dikembalikan untuk hitung ulang.",
            'redirect' => base_url('stok-opname/detail/' . $stoId)
        ]);
    }
}
