<?php

namespace App\Controllers;

use App\Models\PembelianModel;
use App\Models\BarangModel;

class Pembelian extends BaseController
{
    // 1. Tampilkan Daftar List Pembelian yang Sudah Tersimpan
    public function index()
    {
        (new PembelianModel())->ensurePaymentSchema();
        $db = \Config\Database::connect();

        // Default filter dari awal bulan sampai hari ini
        $tglMulai = $this->request->getGet('tgl_mulai') ?: date('Y-m-01');
        $tglSelesai = $this->request->getGet('tgl_selesai') ?: date('Y-m-d');
        $kodeSupplier = $this->request->getGet('kode_supplier') ?: '';
        $statusBayar = $this->request->getGet('status_bayar') ?: '';

        $builder = $db->table('pembelian')
            ->where("DATE(tanggal) >=", $tglMulai)
            ->where("DATE(tanggal) <=", $tglSelesai);

        if (!empty($kodeSupplier)) {
            $builder->where('kode_supplier', $kodeSupplier);
        }

        if (!empty($statusBayar) && $statusBayar !== 'semua') {
            if ($statusBayar === 'Lunas') {
                $builder->groupStart()
                    ->where('status_bayar', 'Lunas')
                    ->orWhere('status_bayar', 'Lunas (Tunai)')
                    ->groupEnd();
            } elseif ($statusBayar === 'Hutang') {
                $builder->groupStart()
                    ->where('status_bayar', 'Hutang')
                    ->orWhere('status_bayar', 'Tempo')
                    ->orWhere('status_bayar', 'Hutang / Tempo')
                    ->groupEnd();
            } else {
                $builder->where('status_bayar', $statusBayar);
            }
        }

        $list = $builder->orderBy('id', 'DESC')->get()->getResultArray();

        // Hitung Metrik
        $totalBiaya = 0;
        foreach ($list as $r) {
            $totalBiaya += (float) $r['total_biaya'];
        }

        $suppliers = $db->table('supplier')->orderBy('nama_supplier', 'ASC')->get()->getResultArray();
        $cabangList = $db->table('cabang')->where('status', 'Aktif')->orderBy('is_pusat', 'DESC')->orderBy('id', 'ASC')->get()->getResultArray();

        $data = [
            'title' => 'Daftar Pembelian Supplier & Restock',
            'list' => $list,
            'suppliers' => $suppliers,
            'cabang_list' => $cabangList,
            'tgl_mulai' => $tglMulai,
            'tgl_selesai' => $tglSelesai,
            'kode_supplier_selected' => $kodeSupplier,
            'status_bayar_selected' => $statusBayar,
            'total_biaya' => $totalBiaya,
            'total_nota' => count($list),
        ];

        return view('pembelian/index', $data);
    }

    // 2. Form Input Baru Pembelian Supplier
    public function tambah()
    {
        $db = \Config\Database::connect();
        $pembelianModel = new PembelianModel();

        $data = [
            'title' => 'Input Pembelian Supplier Baru',
            'no_beli' => $pembelianModel->generateNoBeli(),
            'suppliers' => $db->table('supplier')->orderBy('nama_supplier', 'ASC')->get()->getResultArray(),
            // Hanya barang yang sudah disetujui (bukan Pending) yang dapat dibeli dari supplier
            'barangs' => $db->table('barang')->where('status !=', 'Pending')->orderBy('nama_barang', 'ASC')->get()->getResultArray(),
            'isAdmin' => (strtolower((string)session()->get('role')) === 'admin'),
        ];

        return view('pembelian/tambah', $data);
    }

    // 3. Simpan Transaksi Pembelian Baru
    public function simpan()
    {
        (new PembelianModel())->ensurePaymentSchema();
        $db = \Config\Database::connect();
        $db->transStart();

        $json = $this->request->getJSON(true);
        if (!$json || empty($json['items'])) {
            return $this->response->setStatusCode(400)->setJSON([
                'status' => 'error',
                'message' => 'Daftar barang belanja tidak boleh kosong!'
            ]);
        }

        $pembelianModel = new PembelianModel();

        // Cegah Transaksi Duplikat (Double Click / Debounce 3 Detik)
        $threeSecAgo = date('Y-m-d H:i:s', time() - 3);
        $recentDuplicate = $db->table('pembelian')
            ->where('kode_supplier', $json['kode_supplier'])
            ->where('kode_user', session()->get('kode_user') ?? 'KASIR1')
            ->where('created_at >=', $threeSecAgo)
            ->orderBy('id', 'DESC')
            ->get()->getRowArray();

        if ($recentDuplicate) {
            $db->transRollback();
            return $this->response->setJSON([
                'status' => 'success',
                'message' => 'Transaksi pembelian berhasil disimpan!',
                'no_beli' => $recentDuplicate['no_beli']
            ]);
        }

        $noBeli = $pembelianModel->generateNoBeli();

        $totalBiaya = 0;
        $detailRecords = [];
        $kartuStokRecords = [];
        $idCabang = session()->get('id_cabang') ?: 1;
        $stokCabangModel = new \App\Models\StokCabangModel();
        $userRole = strtolower((string) session()->get('role'));
        $userName = session()->get('nama_user') ?? session()->get('kode_user') ?? 'KASIR1';

        foreach ($json['items'] as $item) {
            $barang = $db->table('barang')->where('id_barang', $item['id_barang'])->get()->getRowArray();
            if (!$barang) continue;

            if (($barang['status'] ?? '') === 'Pending') {
                return $this->response->setStatusCode(400)->setJSON([
                    'status' => 'error',
                    'message' => "Barang '" . ($barang['nama_barang'] ?? $item['id_barang']) . "' masih berstatus PENDING (belum disetujui Admin) sehingga belum dapat dibeli!"
                ]);
            }

            $qty = (float) $item['qty'];
            $hargaBeliMaster = (float) $barang['harga_beli'];
            // Harga beli dari nota fisik supplier (jika ada perubahan harga dari supplier)
            $hargaBeliInput = isset($item['harga_beli']) && (float)$item['harga_beli'] > 0 ? (float)$item['harga_beli'] : $hargaBeliMaster;
            
            $subtotal = $qty * $hargaBeliInput;
            $totalBiaya += $subtotal;

            $detailRecords[] = [
                'no_beli' => $noBeli,
                'id_barang' => $item['id_barang'],
                'nama_barang' => $barang['nama_barang'],
                'harga_beli' => $hargaBeliInput,
                'qty' => $qty,
                'subtotal' => $subtotal,
            ];

            // Tambah stok barang ke cabang aktif
            $sisaStokCabang = $stokCabangModel->updateStok($item['id_barang'], $idCabang, $qty);

            // Update akumulasi stok di tabel master barang (untuk konsolidasi total)
            $db->query("UPDATE barang SET stok = (SELECT COALESCE(SUM(stok), 0) FROM stok_cabang WHERE id_barang = ?) WHERE id_barang = ?", [$item['id_barang'], $item['id_barang']]);
            $stokBaru = $sisaStokCabang;

            // Catat Kartu Stok
            $kartuStokRecords[] = [
                'tanggal' => date('Y-m-d H:i:s'),
                'id_barang' => $item['id_barang'],
                'tipe' => 'MASUK',
                'no_referensi' => $noBeli,
                'masuk' => $qty,
                'keluar' => 0,
                'sisa' => $stokBaru,
                'keterangan' => 'Pembelian Nota ' . $noBeli . ' dari ' . ($json['nama_supplier'] ?? 'Supplier')
            ];

            // SOP MULTI-TIER (OPSI 3): Cek apakah harga beli modal, harga jual, atau paket grosir diusulkan berubah
            $inputHargaJual = isset($item['harga_jual']) && (float)$item['harga_jual'] > 0 ? (float)$item['harga_jual'] : (float)$barang['harga_jual'];
            $inputQtyA = isset($item['qty_paket_a']) ? (int)$item['qty_paket_a'] : (int)($barang['qty_paket_a'] ?? 0);
            $inputHrgA = isset($item['harga_paket_a']) ? (float)$item['harga_paket_a'] : (float)($barang['hrg_paket_a'] ?? 0);
            $inputQtyB = isset($item['qty_paket_b']) ? (int)$item['qty_paket_b'] : (int)($barang['qty_paket_b'] ?? 0);
            $inputHrgB = isset($item['harga_paket_b']) ? (float)$item['harga_paket_b'] : (float)($barang['hrg_paket_b'] ?? 0);
            $inputQtyC = isset($item['qty_paket_c']) ? (int)$item['qty_paket_c'] : (int)($barang['qty_paket_c'] ?? 0);
            $inputHrgC = isset($item['harga_paket_c']) ? (float)$item['harga_paket_c'] : (float)($barang['hrg_paket_c'] ?? 0);

            $isPriceChanged = (
                ($hargaBeliInput > 0 && abs($hargaBeliInput - $hargaBeliMaster) > 0.01) ||
                abs($inputHargaJual - (float)$barang['harga_jual']) > 0.01 ||
                abs($inputHrgA - (float)($barang['hrg_paket_a'] ?? 0)) > 0.01 ||
                abs($inputHrgB - (float)($barang['hrg_paket_b'] ?? 0)) > 0.01 ||
                abs($inputHrgC - (float)($barang['hrg_paket_c'] ?? 0)) > 0.01 ||
                $inputQtyA !== (int)($barang['qty_paket_a'] ?? 0) ||
                $inputQtyB !== (int)($barang['qty_paket_b'] ?? 0) ||
                $inputQtyC !== (int)($barang['qty_paket_c'] ?? 0)
            );

            if ($isPriceChanged) {
                // Semua input harga baru dari restock masuk antrean pending 'Belum Setuju' untuk diapprove owner
                $statusPersetujuan = 'Belum Setuju';
                $userApproved = null;
                $tglApproved = null;

                $db->table('barang_pending_stok')->insert([
                    'ref_id'             => $noBeli,
                    'tgl_input'          => date('Y-m-d H:i:s'),
                    'id_barang'          => $item['id_barang'],
                    'nama_barang'        => $barang['nama_barang'],
                    'stok_pending'       => $qty,
                    'harga_beli_lama'    => $hargaBeliMaster,
                    'harga_beli'         => $hargaBeliInput > 0 ? $hargaBeliInput : $hargaBeliMaster,
                    'harga_jual_lama'    => (float)$barang['harga_jual'],
                    'harga_jual'         => $inputHargaJual,
                    'qty_paket_a'        => $inputQtyA,
                    'harga_paket_a'      => $inputHrgA,
                    'qty_paket_b'        => $inputQtyB,
                    'harga_paket_b'      => $inputHrgB,
                    'qty_paket_c'        => $inputQtyC,
                    'harga_paket_c'      => $inputHrgC,
                    'status_persetujuan' => $statusPersetujuan,
                    'status_eksekusi'    => 1,
                    'user_input'         => $userName,
                    'user_approved'      => $userApproved,
                    'tgl_approved'       => $tglApproved,
                    'catatan'            => 'Restock Pembelian Nota ' . $noBeli . ' (Menunggu Approval Owner)',
                    'created_at'         => date('Y-m-d H:i:s'),
                ]);
            }
        }

        $finalTotalBiaya = roundPosTotal($totalBiaya);

        $statusBayar = $json['status_bayar'] ?? 'Lunas (Transfer)';
        $isTempoInit = (stripos($statusBayar, 'hutang') !== false || stripos($statusBayar, 'tempo') !== false);
        $nowStr = date('Y-m-d H:i:s');

        // Insert Master
        $db->table('pembelian')->insert([
            'no_beli' => $noBeli,
            'tanggal' => $nowStr,
            'tanggal_bayar' => $isTempoInit ? null : $nowStr,
            'id_cabang' => $idCabang,
            'kode_supplier' => $json['kode_supplier'] ?? null,
            'nama_supplier' => $json['nama_supplier'] ?? null,
            'kode_user' => session()->get('kode_user') ?? 'ADMIN',
            'total_biaya' => $finalTotalBiaya,
            'status_bayar' => $statusBayar,
            'catatan' => $json['catatan'] ?? null,
            'created_at' => $nowStr,
        ]);

        if (!empty($detailRecords)) {
            $db->table('pembelian_detail')->insertBatch($detailRecords);
        }

        if (!empty($kartuStokRecords)) {
            $db->table('kartu_stok')->insertBatch($kartuStokRecords);
        }

        // Catat pengeluaran di keuangan jika lunas tunai (potong kas toko)
        // Jika status_bayar == 'Lunas (Transfer)', 'Lunas (Tidak Potong Kas)', atau 'Hutang / Tempo', TIDAK memotong kas toko hari ini
        if ($statusBayar === 'Lunas' || $statusBayar === 'Lunas (Tunai)') {
            $catatanText = trim((string)($json['catatan'] ?? ''));
            // Jika kasir mengisi kolom keterangan/catatan, gunakan keterangan tersebut sebagai nama pengeluaran
            // Contoh: kasir menulis "Bayar mama farhan", maka nama pengeluaran di kas = "Bayar mama farhan"
            // Jika kolom catatan kosong, default ke "Belanja Restock " . $noBeli
            $namaKeuangan = !empty($catatanText) ? $catatanText : ('Belanja Restock ' . $noBeli);

            $db->table('data_keuangan')->insert([
                'tanggal' => $nowStr,
                'jenis_keuangan' => 'Pengeluaran',
                'tipe_pengeluaran' => 'supplier',
                'nama_keuangan' => $namaKeuangan,
                'total' => $finalTotalBiaya,
                'keterangan' => 'Supplier: ' . ($json['nama_supplier'] ?? '-') . ' (Nota: ' . $noBeli . ' - Tunai Kas Laci)',
                'kode_user' => session()->get('kode_user') ?? 'ADMIN',
                'id_cabang' => $idCabang
            ]);
        }

        $db->transComplete();

        if ($db->transStatus() === false) {
            return $this->response->setStatusCode(500)->setJSON([
                'status' => 'error',
                'message' => 'Gagal memproses transaksi pembelian!'
            ]);
        }

        return $this->response->setJSON([
            'status' => 'success',
            'message' => 'Pembelian berhasil dicatat dan stok bertambah!',
            'no_beli' => $noBeli,
            'total_biaya' => $finalTotalBiaya,
            'raw_total' => $totalBiaya,
            'pembulatan' => $finalTotalBiaya - $totalBiaya
        ]);
    }

    // 4. Detail Item Pembelian (JSON untuk Modal Popup)
    public function detail($noBeli)
    {
        (new PembelianModel())->ensurePaymentSchema();
        $db = \Config\Database::connect();
        $pembelian = $db->table('pembelian')->where('no_beli', $noBeli)->get()->getRowArray();

        if (!$pembelian) {
            return $this->response->setStatusCode(404)->setJSON([
                'status' => 'error',
                'message' => 'Data pembelian tidak ditemukan!'
            ]);
        }

        $items = $db->table('pembelian_detail')->where('no_beli', $noBeli)->get()->getResultArray();

        return $this->response->setJSON([
            'status' => 'success',
            'pembelian' => $pembelian,
            'items' => $items
        ]);
    }

    // 5. Hapus Transaksi Pembelian (Otorisasi Super Admin)
    public function hapus($noBeli)
    {
        $db = \Config\Database::connect();
        
        // Jika user yang sedang login adalah Super Admin (role = admin), langsung izinkan
        $isCurrentAdmin = (session()->get('role') === 'admin');
        if (!$isCurrentAdmin) {
            $password = trim($this->request->getPost('password_admin') ?? '');
            if (!$this->verifySuperAdminPassword($password)) {
                return $this->response->setStatusCode(403)->setJSON([
                    'status' => 'error',
                    'message' => 'Akses ditolak! Password Super Admin salah.'
                ]);
            }
        }

        $pembelian = $db->table('pembelian')->where('no_beli', $noBeli)->get()->getRowArray();
        if (!$pembelian) {
            return $this->response->setStatusCode(404)->setJSON([
                'status' => 'error',
                'message' => 'Data pembelian tidak ditemukan!'
            ]);
        }

        $db->transStart();

        // 1. Ambil detail barang dan kurangi stok kembali (karena pembelian dibatalkan)
        $idCabang = (int)($pembelian['id_cabang'] ?? (session()->get('id_cabang') ?: 1));
        $stokCabangModel = new \App\Models\StokCabangModel();
        $items = $db->table('pembelian_detail')->where('no_beli', $noBeli)->get()->getResultArray();
        foreach ($items as $item) {
            $barang = $db->table('barang')->where('id_barang', $item['id_barang'])->get()->getRowArray();
            if ($barang) {
                $stokBaruCabang = $stokCabangModel->updateStok($item['id_barang'], $idCabang, -(float)$item['qty']);
                $db->query("UPDATE barang SET stok = (SELECT COALESCE(SUM(stok), 0) FROM stok_cabang WHERE id_barang = ?) WHERE id_barang = ?", [$item['id_barang'], $item['id_barang']]);
                $stokBaru = $stokBaruCabang;

                // Catat Kartu Stok Keluar (Pembatalan Pembelian)
                $db->table('kartu_stok')->insert([
                    'tanggal' => date('Y-m-d H:i:s'),
                    'id_barang' => $item['id_barang'],
                    'tipe' => 'KELUAR',
                    'no_referensi' => $noBeli,
                    'masuk' => 0,
                    'keluar' => (float)$item['qty'],
                    'sisa' => $stokBaru,
                    'keterangan' => 'Hapus Pembelian ' . $noBeli . ' (Otorisasi Super Admin)'
                ]);
            }
        }

        // 2. Hapus detail & master pembelian serta antrean pending stok terkait (jika belum dieksekusi)
        $db->table('barang_pending_stok')
            ->where('ref_id', $noBeli)
            ->where('status_eksekusi', 1)
            ->delete();
        $db->table('pembelian_detail')->where('no_beli', $noBeli)->delete();
        $db->table('pembelian')->where('no_beli', $noBeli)->delete();

        // 3. Hapus catatan kas pengeluaran jika ada
        $db->table('data_keuangan')
            ->groupStart()
                ->like('nama_keuangan', $noBeli)
                ->orLike('keterangan', $noBeli)
            ->groupEnd()
            ->delete();

        $db->transComplete();

        if ($db->transStatus() === false) {
            return $this->response->setStatusCode(500)->setJSON([
                'status' => 'error',
                'message' => 'Gagal menghapus transaksi pembelian!'
            ]);
        }

        return $this->response->setJSON([
            'status' => 'success',
            'message' => "Transaksi pembelian {$noBeli} berhasil dihapus dan stok barang telah disesuaikan kembali!"
        ]);
    }

    // 6. Penyesuaian Harga Master Barang dari Screen Pembelian (Dengan Approval Admin)
    public function updateHargaBarang()
    {
        $db = \Config\Database::connect();

        $cleanNumber = function($val) {
            if ($val === null || $val === '') return 0.0;
            return (float) str_replace(['.', ',', ' '], '', (string)$val);
        };

        $idBarang = trim($this->request->getPost('id_barang') ?? '');
        $hargaBeliBaru = $cleanNumber($this->request->getPost('harga_beli'));
        $hargaJualBaru = $cleanNumber($this->request->getPost('harga_jual'));
        $hargaGrosirBaru = $cleanNumber($this->request->getPost('harga_grosir'));
        $qtyPaketA = (float) ($this->request->getPost('qty_paket_a') ?? 0);
        $hrgPaketA = $cleanNumber($this->request->getPost('hrg_paket_a'));
        $qtyPaketB = (float) ($this->request->getPost('qty_paket_b') ?? 0);
        $hrgPaketB = $cleanNumber($this->request->getPost('hrg_paket_b'));
        $qtyPaketC = (float) ($this->request->getPost('qty_paket_c') ?? 0);
        $hrgPaketC = $cleanNumber($this->request->getPost('hrg_paket_c'));

        if (empty($idBarang) || $hargaBeliBaru <= 0) {
            return $this->response->setStatusCode(400)->setJSON([
                'status' => 'error',
                'message' => 'Barang dan Harga Beli Baru wajib diisi dengan benar (> 0)!'
            ]);
        }

        $barang = $db->table('barang')->where('id_barang', $idBarang)->get()->getRowArray();
        if (!$barang) {
            return $this->response->setStatusCode(404)->setJSON([
                'status' => 'error',
                'message' => "Barang dengan ID {$idBarang} tidak ditemukan!"
            ]);
        }

        $userRole = strtolower((string) session()->get('role'));
        $approverUser = session()->get('nama_user') ?? session()->get('kode_user') ?? 'Admin';

        $statusPersetujuan = 'Setuju';
        $userApproved = $approverUser;
        $tglApproved = date('Y-m-d H:i:s');

        // Jika user yang login BUKAN Admin (misal Kasir) dan tidak memasukkan password admin, masuk sebagai 'Belum Setuju'
        if ($userRole !== 'admin' && $userRole !== 'owner') {
            $adminPassword = trim($this->request->getPost('admin_password') ?? '');
            if (empty($adminPassword) || !$this->verifySuperAdminPassword($adminPassword)) {
                $statusPersetujuan = 'Belum Setuju';
                $userApproved = null;
                $tglApproved = null;
            } else {
                $statusPersetujuan = 'Setuju';
                $userApproved = 'Admin (Otorisasi Password)';
                $tglApproved = date('Y-m-d H:i:s');
            }
        }

        // Catat ke antrean pending harga barang (VB6 frmListPendingHargaBarang & frmUbahHargaBarang)
        $db->table('barang_pending_stok')->insert([
            'ref_id'             => 'UHB-' . date('YmdHis'),
            'tgl_input'          => date('Y-m-d H:i:s'),
            'id_barang'          => $idBarang,
            'nama_barang'        => $barang['nama_barang'],
            'stok_pending'       => (float)($this->request->getPost('stok_pending') ?? 0),
            'harga_beli_lama'    => (float)$barang['harga_beli'],
            'harga_beli'         => $hargaBeliBaru,
            'harga_jual_lama'    => (float)$barang['harga_jual'],
            'harga_jual'         => $hargaJualBaru > 0 ? $hargaJualBaru : (float)$barang['harga_jual'],
            'qty_paket_a'        => (int)$qtyPaketA,
            'harga_paket_a'      => (float)$hrgPaketA,
            'qty_paket_b'        => (int)$qtyPaketB,
            'harga_paket_b'      => (float)$hrgPaketB,
            'qty_paket_c'        => (int)$qtyPaketC,
            'harga_paket_c'      => (float)$hrgPaketC,
            'status_persetujuan' => $statusPersetujuan,
            'status_eksekusi'    => ($statusPersetujuan === 'Setuju') ? 0 : 1,
            'user_input'         => session()->get('nama_user') ?? (session()->get('kode_user') ?? 'KASIR1'),
            'user_approved'      => $userApproved,
            'tgl_approved'       => $tglApproved,
            'catatan'            => $this->request->getPost('catatan') ?? 'Input Penyesuaian Harga Belanja',
            'created_at'         => date('Y-m-d H:i:s'),
        ]);

        // Jika statusnya 'Setuju', perbarui juga master barang
        if ($statusPersetujuan === 'Setuju') {
            $updateData = [
                'harga_beli' => $hargaBeliBaru,
                'updated_at' => date('Y-m-d H:i:s')
            ];

            if ($hargaJualBaru > 0) {
                $updateData['harga_jual'] = $hargaJualBaru;
            }
            if ($hargaGrosirBaru > 0) {
                $updateData['harga_grosir'] = $hargaGrosirBaru;
            }
            if ($qtyPaketA > 0 || $hrgPaketA > 0) {
                $updateData['qty_paket_a'] = $qtyPaketA;
                $updateData['hrg_paket_a'] = $hrgPaketA;
            }
            if ($qtyPaketB > 0 || $hrgPaketB > 0) {
                $updateData['qty_paket_b'] = $qtyPaketB;
                $updateData['hrg_paket_b'] = $hrgPaketB;
            }
            if ($qtyPaketC > 0 || $hrgPaketC > 0) {
                $updateData['qty_paket_c'] = $qtyPaketC;
                $updateData['hrg_paket_c'] = $hrgPaketC;
            }

            $db->table('barang')->where('id_barang', $idBarang)->update($updateData);
        }

        $msg = ($statusPersetujuan === 'Setuju')
            ? "Harga Master Produk ({$barang['nama_barang']}) berhasil disetujui & diperbarui (Status: Setuju)!"
            : "Usulan harga baru dicatat ke Antrean Pending dengan status 'Belum Setuju'. Admin dapat mereview & menyetujuinya di menu Pending Update Stok.";

        return $this->response->setJSON([
            'status' => 'success',
            'status_persetujuan' => $statusPersetujuan,
            'message' => $msg,
            'data' => [
                'id_barang' => $idBarang,
                'nama_barang' => $barang['nama_barang'],
                'satuan' => $barang['satuan'],
                'harga_beli' => $hargaBeliBaru,
                'harga_jual' => $updateData['harga_jual'] ?? (float)$barang['harga_jual'],
                'harga_grosir' => $updateData['harga_grosir'] ?? (float)$barang['harga_grosir'],
                'qty_paket_a' => $updateData['qty_paket_a'] ?? (float)$barang['qty_paket_a'],
                'hrg_paket_a' => $updateData['hrg_paket_a'] ?? (float)$barang['hrg_paket_a'],
                'qty_paket_b' => $updateData['qty_paket_b'] ?? (float)$barang['qty_paket_b'],
                'hrg_paket_b' => $updateData['hrg_paket_b'] ?? (float)$barang['hrg_paket_b'],
                'qty_paket_c' => $updateData['qty_paket_c'] ?? (float)$barang['qty_paket_c'],
                'hrg_paket_c' => $updateData['hrg_paket_c'] ?? (float)$barang['hrg_paket_c'],
                'approver' => $approverUser
            ]
        ]);
    }

    // 7. Update Status Bayar Transaksi Pembelian & Pelunasan Tempo (Cash Potong Kas / Cash Non-Kas / Transfer)
    public function updateStatusBayar()
    {
        (new PembelianModel())->ensurePaymentSchema();
        $db = \Config\Database::connect();
        $noBeli = trim($this->request->getPost('no_beli') ?? '');
        $statusBaru = trim($this->request->getPost('status_bayar') ?? '');

        if (empty($noBeli) || empty($statusBaru)) {
            return $this->response->setStatusCode(400)->setJSON([
                'status' => 'error',
                'message' => 'Parameter no_beli dan status_bayar wajib diisi!'
            ]);
        }

        $pembelian = $db->table('pembelian')->where('no_beli', $noBeli)->get()->getRowArray();
        if (!$pembelian) {
            return $this->response->setStatusCode(404)->setJSON([
                'status' => 'error',
                'message' => "Transaksi pembelian {$noBeli} tidak ditemukan!"
            ]);
        }

        $isCurrentAdmin = (strtolower((string) session()->get('role')) === 'admin');
        $tglBeli = substr((string) $pembelian['tanggal'], 0, 10);
        $today = date('Y-m-d');
        $isPastDate = ($tglBeli < $today);

        $statusLama = (string) ($pembelian['status_bayar'] ?? '');
        $wasTempo = (stripos($statusLama, 'hutang') !== false || stripos($statusLama, 'tempo') !== false);

        $isTargetCashPotongKas = ($statusBaru === 'Lunas' || $statusBaru === 'Lunas (Tunai)');
        $isTargetCashNonKas    = ($statusBaru === 'Lunas (Tidak Potong Kas)');
        $isTargetTransfer      = ($statusBaru === 'Lunas (Transfer)');
        $isTargetTempo         = (stripos($statusBaru, 'hutang') !== false || stripos($statusBaru, 'tempo') !== false);

        $opsiTgl = trim((string) ($this->request->getPost('tgl_potong_kas') ?? 'hari_ini'));
        $tglBayarInput = trim((string) ($this->request->getPost('tanggal_bayar') ?? ''));

        // Aturan Otorisasi Pelunasan Tempo & Perubahan Status:
        // 1) Tempo -> Transfer: HANYA login Admin
        if ($isTargetTransfer && !$isCurrentAdmin && ($wasTempo || $isPastDate)) {
            return $this->response->setStatusCode(403)->setJSON([
                'status' => 'error',
                'message' => 'Akses ditolak! Pelunasan nota Tempo via Transfer hanya dapat diinput melalui login Admin / Owner.'
            ]);
        }
        // 2) Tempo -> Cash Tidak Potong Kas: HANYA login Admin
        if ($isTargetCashNonKas && !$isCurrentAdmin && ($wasTempo || $isPastDate)) {
            return $this->response->setStatusCode(403)->setJSON([
                'status' => 'error',
                'message' => 'Akses ditolak! Pelunasan Cash Tidak Potong Kas hanya dapat diinput melalui login Admin / Owner.'
            ]);
        }
        // 3) Kasir melunasi Tempo -> Cash Potong Kas Hari Ini: DIIZINKAN tanpa password Admin!
        //    Tetapi jika Kasir mencoba mengubah tanggal potong kas ke tanggal nota lampau, wajib Admin.
        if ($wasTempo && $isTargetCashPotongKas && !$isCurrentAdmin && $opsiTgl === 'tgl_nota' && $isPastDate) {
            return $this->response->setStatusCode(403)->setJSON([
                'status' => 'error',
                'message' => 'Akses ditolak! Kasir hanya diperbolehkan melunasi Tempo dengan potong kas hari ini.'
            ]);
        }
        // 4) Mengubah nota non-Tempo bertanggal lampau oleh bukan Admin tetap wajib password Admin
        if (!$wasTempo && $isPastDate && !$isCurrentAdmin) {
            $passwordAdmin = trim($this->request->getPost('password_admin') ?? '');
            if (!$this->verifySuperAdminPassword($passwordAdmin)) {
                return $this->response->setStatusCode(403)->setJSON([
                    'status' => 'error',
                    'message' => 'Otorisasi ditolak! Password Admin/Owner salah. Mengubah status pembayaran nota tanggal lampau (' . date('d/m/Y', strtotime($tglBeli)) . ') memerlukan persetujuan Admin/Owner.'
                ]);
            }
        }

        // Tentukan timestamp tanggal_bayar aktual
        $nowFull = date('Y-m-d H:i:s');
        if ($isTargetTempo) {
            $tglBayarFinal = null;
        } elseif ($isCurrentAdmin && $opsiTgl === 'tgl_nota' && $isTargetCashPotongKas) {
            $tglBayarFinal = $pembelian['tanggal'];
        } elseif ($isCurrentAdmin && preg_match('/^\d{4}-\d{2}-\d{2}$/', $tglBayarInput)) {
            $tglBayarFinal = ($tglBayarInput === $today) ? $nowFull : ($tglBayarInput . ' ' . date('H:i:s'));
        } else {
            $tglBayarFinal = $nowFull;
        }

        $statusDisimpan = ($statusBaru === 'Lunas') ? 'Lunas (Tunai)' : $statusBaru;

        $db->transStart();

        // Update status_bayar & tanggal_bayar di master pembelian
        $db->table('pembelian')->where('no_beli', $noBeli)->update([
            'status_bayar'  => $statusDisimpan,
            'tanggal_bayar' => $tglBayarFinal,
        ]);

        // Cek penyesuaian kas di data_keuangan
        if ($isTargetCashPotongKas) {
            $existingKeu = $db->table('data_keuangan')
                ->groupStart()
                    ->like('nama_keuangan', $noBeli)
                    ->orLike('keterangan', $noBeli)
                ->groupEnd()
                ->get()->getRowArray();

            if ($existingKeu) {
                $db->table('data_keuangan')->where('id', $existingKeu['id'])->update([
                    'tanggal'          => $tglBayarFinal,
                    'tipe_pengeluaran' => 'supplier',
                ]);
            } else {
                $catatanText = trim((string)($pembelian['catatan'] ?? ''));
                $namaKeuangan = !empty($catatanText) ? $catatanText : ('Belanja Restock ' . $noBeli);

                $db->table('data_keuangan')->insert([
                    'tanggal'          => $tglBayarFinal,
                    'jenis_keuangan'   => 'Pengeluaran',
                    'tipe_pengeluaran' => 'supplier',
                    'nama_keuangan'    => $namaKeuangan,
                    'total'            => (float)$pembelian['total_biaya'],
                    'keterangan'       => 'Supplier: ' . ($pembelian['nama_supplier'] ?: '-') . ' (Nota: ' . $noBeli . ' - Tunai Kas Laci)',
                    'kode_user'        => session()->get('kode_user') ?: 'ADMIN',
                    'id_cabang'        => (int)($pembelian['id_cabang'] ?? (session()->get('id_cabang') ?: 1))
                ]);
            }
        } else {
            // Jika Lunas (Transfer), Lunas (Tidak Potong Kas), atau Hutang / Tempo -> HAPUS dari buku kas agar tidak memotong kas fisik laci
            $db->table('data_keuangan')
                ->groupStart()
                    ->like('nama_keuangan', $noBeli)
                    ->orLike('keterangan', $noBeli)
                ->groupEnd()
                ->delete();
        }

        if ($isPastDate || $wasTempo) {
            \App\Models\AuditLogModel::log(
                $wasTempo ? 'PELUNASAN_TEMPO_PEMBELIAN' : 'UBAH_STATUS_BAYAR_LAMPAU',
                'PEMBELIAN',
                "Perubahan status bayar nota {$noBeli} (tgl nota: {$tglBeli}) dari '{$statusLama}' menjadi '{$statusDisimpan}'" . ($tglBayarFinal ? " pada tgl bayar {$tglBayarFinal}" : '') . " oleh " . (session()->get('nama_user') ?? 'User'),
                null,
                ['no_beli' => $noBeli, 'status_baru' => $statusDisimpan, 'tgl_nota' => $tglBeli, 'tgl_bayar' => $tglBayarFinal],
                (int)($pembelian['id_cabang'] ?? 1)
            );
        }

        $db->transComplete();

        if ($db->transStatus() === false) {
            return $this->response->setStatusCode(500)->setJSON([
                'status' => 'error',
                'message' => 'Gagal memperbarui status pembayaran pembelian!'
            ]);
        }

        return $this->response->setJSON([
            'status'       => 'success',
            'message'      => "Status pembayaran {$noBeli} berhasil diperbarui menjadi '{$statusDisimpan}'!",
            'no_beli'      => $noBeli,
            'status_bayar' => $statusDisimpan,
            'tanggal_bayar'=> $tglBayarFinal,
        ]);
    }

    /**
     * Konversi Nota Pembelian yang terlanjur diinput dari Cabang Sendiri menjadi Dokumen Mutasi / Transfer Stok Cabang
     * (Menjaga stok cabang penerima tetap akurat tanpa masuk ke Belanja Supplier / Laporan Owner)
     */
    public function konversiTransfer()
    {
        if (strtolower((string) session()->get('role')) !== 'admin') {
            return $this->response->setStatusCode(403)->setJSON([
                'status'  => 'error',
                'message' => 'Akses ditolak! Konversi nota pembelian ke transfer cabang khusus Administrator.'
            ]);
        }

        $db = \Config\Database::connect();
        $noBeli = trim((string) ($this->request->getPost('no_beli') ?? ''));
        $idCabangAsal = (int) ($this->request->getPost('id_cabang_asal') ?? 0);
        $potongStokAsal = ($this->request->getPost('potong_stok_asal') == '1');

        if ($noBeli === '' || $idCabangAsal <= 0) {
            return $this->response->setStatusCode(400)->setJSON([
                'status'  => 'error',
                'message' => 'Nomor nota pembelian dan cabang pengirim wajib dipilih.'
            ]);
        }

        $pembelian = $db->table('pembelian')->where('no_beli', $noBeli)->get()->getRowArray();
        if (!$pembelian) {
            return $this->response->setStatusCode(404)->setJSON([
                'status'  => 'error',
                'message' => "Nota pembelian {$noBeli} tidak ditemukan."
            ]);
        }

        $idCabangTujuan = (int) ($pembelian['id_cabang'] ?: 1);
        if ($idCabangAsal === $idCabangTujuan) {
            return $this->response->setStatusCode(400)->setJSON([
                'status'  => 'error',
                'message' => 'Cabang pengirim tidak boleh sama dengan cabang penerima nota ini.'
            ]);
        }

        $cabangAsal = $db->table('cabang')->where('id', $idCabangAsal)->get()->getRowArray();
        $cabangTujuan = $db->table('cabang')->where('id', $idCabangTujuan)->get()->getRowArray();
        $details = $db->table('pembelian_detail')->where('no_beli', $noBeli)->get()->getResultArray();
        if (empty($details)) {
            return $this->response->setStatusCode(400)->setJSON([
                'status'  => 'error',
                'message' => "Detail item pada nota {$noBeli} kosong sehingga tidak dapat dikonversi."
            ]);
        }

        $transferModel = new \App\Models\TransferStokModel();
        $detailModel = new \App\Models\TransferStokDetailModel();
        $stokCabangModel = new \App\Models\StokCabangModel();
        $barangModel = new \App\Models\BarangModel();

        $db->transStart();

        $noTransfer = \App\Models\TransferStokModel::generateNoTransfer();
        $totalItem = 0;
        $totalQty = 0;
        $transferDetails = [];

        foreach ($details as $d) {
            $qty = (float) ($d['qty'] ?? 0);
            if ($qty <= 0) continue;

            $idBarang = (string) $d['id_barang'];
            $barang = $barangModel->where('id_barang', $idBarang)->first();
            $satuan = $barang['satuan'] ?? 'Pcs';

            if ($potongStokAsal) {
                $stokAsalNow = $stokCabangModel->getStok($idBarang, $idCabangAsal);
                if ($stokAsalNow > 0) {
                    $stokCabangModel->updateStok($idBarang, $idCabangAsal, -min($stokAsalNow, $qty));
                }
                $db->query("UPDATE barang SET stok = (SELECT COALESCE(SUM(stok), 0) FROM stok_cabang WHERE id_barang = ?) WHERE id_barang = ?", [$idBarang, $idBarang]);
            }

            $transferDetails[] = [
                'id_barang'   => $idBarang,
                'nama_barang' => $d['nama_barang'] ?: ($barang['nama_barang'] ?? $idBarang),
                'satuan'      => $satuan,
                'qty'         => $qty,
                'qty_terima'  => $qty,
                'catatan'     => 'Konversi dari ' . $noBeli,
            ];
            $totalItem++;
            $totalQty += $qty;
        }

        $tglNota = $pembelian['tanggal'] ?: date('Y-m-d H:i:s');
        $catatanTransfer = "Konversi dari {$noBeli} (" . ($pembelian['nama_supplier'] ?: 'Cabang') . ")";
        if (!empty(trim((string) ($pembelian['catatan'] ?? '')))) {
            $catatanTransfer .= ' - ' . trim((string) $pembelian['catatan']);
        }

        $transferId = $transferModel->insert([
            'no_transfer'        => $noTransfer,
            'tanggal'            => $tglNota,
            'id_cabang_asal'     => $idCabangAsal,
            'id_cabang_tujuan'   => $idCabangTujuan,
            'total_item'         => $totalItem,
            'total_qty'          => $totalQty,
            'status'             => 'Diterima',
            'catatan'            => $catatanTransfer,
            'kode_user_pengirim' => 'CABANG',
            'nama_user_pengirim' => ($cabangAsal['nama_cabang'] ?? 'Cabang') . ' (Fisik)',
            'kode_user_penerima' => $pembelian['kode_user'] ?: (session()->get('kode_user') ?? 'KASIR'),
            'nama_user_penerima' => $pembelian['kode_user'] ?: (session()->get('nama_user') ?? 'Kasir'),
            'tgl_terima'         => $tglNota,
            'created_at'         => $tglNota,
            'updated_at'         => date('Y-m-d H:i:s'),
        ]);

        foreach ($transferDetails as $td) {
            $td['transfer_id'] = $transferId;
            $detailModel->insert($td);
        }

        // Perbarui referensi Kartu Stok agar tidak mengarah ke nota pembelian yang sudah dipindah
        $db->table('kartu_stok')
            ->where('no_referensi', $noBeli)
            ->update([
                'no_referensi' => $noTransfer,
                'keterangan'   => 'Mutasi Masuk dari ' . ($cabangAsal['nama_cabang'] ?? 'Cabang') . " (Konversi {$noBeli})"
            ]);

        // Bersihkan catatan pengeluaran Buku Kas jika nota lama sempat memotong kas
        $db->table('data_keuangan')
            ->groupStart()
                ->like('nama_keuangan', $noBeli)
                ->orLike('keterangan', $noBeli)
            ->groupEnd()
            ->delete();

        // Hapus header & detail dari pembelian (stok di cabang penerima tidak diubah agar tetap akurat)
        $db->table('pembelian_detail')->where('no_beli', $noBeli)->delete();
        $db->table('pembelian')->where('no_beli', $noBeli)->delete();

        \App\Models\AuditLogModel::log(
            'KONVERSI_PEMBELIAN_TRANSFER',
            'PEMBELIAN',
            "Mengonversi nota pembelian {$noBeli} (Rp " . number_format((float)$pembelian['total_biaya'], 0, ',', '.') . ") menjadi Mutasi Transfer {$noTransfer} dari " . ($cabangAsal['nama_cabang'] ?? 'Cabang') . " ke " . ($cabangTujuan['nama_cabang'] ?? 'Pusat'),
            ['no_beli' => $noBeli, 'total_biaya' => $pembelian['total_biaya']],
            ['no_transfer' => $noTransfer, 'id_cabang_asal' => $idCabangAsal, 'potong_stok_asal' => $potongStokAsal],
            $idCabangTujuan
        );

        $db->transComplete();

        if ($db->transStatus() === false) {
            return $this->response->setStatusCode(500)->setJSON([
                'status'  => 'error',
                'message' => 'Gagal mengonversi nota pembelian ke transfer cabang.'
            ]);
        }

        return $this->response->setJSON([
            'status'      => 'success',
            'no_transfer' => $noTransfer,
            'message'     => "Nota {$noBeli} berhasil dipindahkan menjadi Mutasi Transfer {$noTransfer} (" . ($cabangAsal['nama_cabang'] ?? 'Cabang') . " → " . ($cabangTujuan['nama_cabang'] ?? 'Pusat') . "). Stok penerima tetap akurat & belanja supplier di Laporan Owner sudah dibersihkan!"
        ]);
    }

    // Helper Otorisasi Password Super Admin
    private function verifySuperAdminPassword($password)
    {
        if (empty($password)) return false;

        $db = \Config\Database::connect();
        $admins = $db->table('users')
            ->where('role', 'admin')
            ->where('is_active', 1)
            ->get()->getResultArray();

        foreach ($admins as $adm) {
            if (password_verify($password, $adm['password'])) {
                return true;
            }
        }

        return false;
    }
}
