<?php

namespace App\Controllers;

use App\Models\PenjualanModel;
use App\Models\BarangModel;

class Penjualan extends BaseController
{
    // 1. Tampilkan Daftar List Faktur Penjualan
    public function index()
    {
        $db = \Config\Database::connect();

        // Default filter per hari ini (today) dan cabang saat ini login
        $tglMulai = $this->request->getGet('tgl_mulai') ?: date('Y-m-d');
        $tglSelesai = $this->request->getGet('tgl_selesai') ?: date('Y-m-d');
        $metodeBayar = $this->request->getGet('metode_bayar') ?: '';
        $jenisPembeli = $this->request->getGet('jenis_pembeli') ?: '';

        $isAdmin = (session()->get('role') === 'admin');
        $userCabangId = (int)(session()->get('id_cabang') ?: 1);
        $filterCabang = $this->request->getGet('id_cabang');

        // Jika filter cabang belum dipilih (misal saat baru pertama kali buka menu), default ke cabang user yang sedang login
        if ($filterCabang === null) {
            $filterCabang = $userCabangId;
        }

        $builder = $db->table('penjualan')
            ->where("DATE(tanggal) >=", $tglMulai)
            ->where("DATE(tanggal) <=", $tglSelesai);

        // Isolasi Cabang: Kasir hanya bisa melihat transaksi cabangnya sendiri, Admin default cabang aktif (bisa pilih 'semua')
        if (!$isAdmin) {
            $builder->where('id_cabang', $userCabangId);
        } else {
            if ($filterCabang !== 'semua' && !empty($filterCabang)) {
                $builder->where('id_cabang', (int)$filterCabang);
            }
        }

        if (!empty($metodeBayar)) {
            $builder->where('metode_bayar', $metodeBayar);
        }

        if ($jenisPembeli === 'member') {
            $builder->where('kode_member !=', '')->where('kode_member IS NOT NULL');
        } elseif ($jenisPembeli === 'umum') {
            $builder->groupStart()
                ->where('kode_member', '')
                ->orWhere('kode_member IS NULL')
                ->groupEnd();
        }

        $list = $builder->orderBy('tanggal', 'DESC')->orderBy('id', 'DESC')->get()->getResultArray();

        // Ambil daftar cabang untuk filter Admin (Gunakan kolom 'status')
        $cabangList = $isAdmin ? $db->table('cabang')->where('status', 'Aktif')->orderBy('id', 'ASC')->get()->getResultArray() : [];

        // Hitung Metrik Ringkasan
        $totalOmset = 0;
        $totalQty = 0;
        $totalPotonganJerigen = 0;
        $totalPotonganVoucher = 0;

        foreach ($list as $p) {
            $totalOmset += (float)$p['grand_total'];
            $totalQty += (float)$p['total_qty'];
            $totalPotonganJerigen += (float)($p['potongan_tukar_jerigen'] ?? 0);
            $totalPotonganVoucher += (float)($p['potongan_voucher'] ?? 0);
        }

        $data = [
            'title' => 'Daftar Faktur Penjualan Kasir',
            'list' => $list,
            'tgl_mulai' => $tglMulai,
            'tgl_selesai' => $tglSelesai,
            'metode_bayar' => $metodeBayar,
            'jenis_pembeli' => $jenisPembeli,
            'is_admin' => $isAdmin,
            'user_cabang_id' => $userCabangId,
            'filter_cabang' => $filterCabang,
            'cabang_list' => $cabangList,
            'total_omset' => $totalOmset,
            'total_transaksi' => count($list),
            'total_qty' => $totalQty,
            'total_potongan_jerigen' => $totalPotonganJerigen,
            'total_potongan_voucher' => $totalPotonganVoucher,
        ];

        return view('penjualan/index', $data);
    }

    // 2. Detail Item Faktur Penjualan (JSON untuk Modal Popup)
    public function detail($noFaktur)
    {
        $db = \Config\Database::connect();
        $penjualan = $db->table('penjualan')->where('no_faktur', $noFaktur)->get()->getRowArray();

        if (!$penjualan) {
            return $this->response->setStatusCode(404)->setJSON([
                'status' => 'error',
                'message' => 'Faktur penjualan tidak ditemukan!'
            ]);
        }

        // Branch Isolation: Kasir tidak boleh melihat detail faktur cabang lain
        $isAdmin = (session()->get('role') === 'admin');
        $userCabangId = (int)(session()->get('id_cabang') ?: 1);
        if (!$isAdmin && (int)($penjualan['id_cabang'] ?? 1) !== $userCabangId) {
            return $this->response->setStatusCode(403)->setJSON([
                'status' => 'error',
                'message' => 'Akses ditolak! Faktur penjualan ini milik cabang lain.'
            ]);
        }

        // Ambil data member jika ada
        $member = null;
        if (!empty($penjualan['kode_member'])) {
            $member = $db->table('member')->where('kode_member', $penjualan['kode_member'])->get()->getRowArray();
        }

        $items = $db->table('penjualan_detail')->where('no_faktur', $noFaktur)->get()->getResultArray();

        // Keamanan Finansial: Sembunyikan margin profit dari akun kasir (harga beli boleh dilihat untuk operasional pembelian & retur)
        if (!$isAdmin) {
            unset($penjualan['total_profit']);
            foreach ($items as &$it) {
                unset($it['profit']);
            }
            unset($it);
        }

        return $this->response->setJSON([
            'status' => 'success',
            'penjualan' => $penjualan,
            'member' => $member,
            'items' => $items
        ]);
    }

    // 2.5 Hapus Per Item Penjualan (Kembalikan Stok & Rekalkulasi Total Faktur)
    public function hapusItem($idDetail)
    {
        $db = \Config\Database::connect();

        // Cek otorisasi Super Admin jika bukan role admin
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

        // Ambil item yang akan dihapus
        $item = $db->table('penjualan_detail')->where('id', $idDetail)->get()->getRowArray();
        if (!$item) {
            return $this->response->setStatusCode(404)->setJSON([
                'status' => 'error',
                'message' => 'Item produk dalam faktur ini tidak ditemukan atau sudah dihapus!'
            ]);
        }

        $noFaktur = $item['no_faktur'];
        $penjualan = $db->table('penjualan')->where('no_faktur', $noFaktur)->get()->getRowArray();
        if (!$penjualan) {
            return $this->response->setStatusCode(404)->setJSON([
                'status' => 'error',
                'message' => 'Faktur induk ' . $noFaktur . ' tidak ditemukan!'
            ]);
        }

        $userCabangId = (int)(session()->get('id_cabang') ?: 1);
        if (!$isCurrentAdmin && (int)($penjualan['id_cabang'] ?? 1) !== $userCabangId) {
            return $this->response->setStatusCode(403)->setJSON([
                'status' => 'error',
                'message' => 'Akses ditolak! Anda tidak dapat mengubah faktur milik cabang lain.'
            ]);
        }

        $db->transStart();

        // 1. Pulihkan stok barang di cabang bersangkutan & master
        $idFakturCabang = (int)($penjualan['id_cabang'] ?? 1);
        $stokCabangModel = new \App\Models\StokCabangModel();
        $stokBaru = $stokCabangModel->updateStok($item['id_barang'], $idFakturCabang, (float)$item['qty']);
        $db->query("UPDATE barang SET stok = (SELECT COALESCE(SUM(stok), 0) FROM stok_cabang WHERE id_barang = ?) WHERE id_barang = ?", [$item['id_barang'], $item['id_barang']]);

        // Catat Kartu Stok MASUK
        $db->table('kartu_stok')->insert([
            'tanggal' => date('Y-m-d H:i:s'),
            'id_barang' => $item['id_barang'],
            'tipe' => 'MASUK',
            'no_referensi' => $noFaktur,
            'masuk' => (float)$item['qty'],
            'keluar' => 0,
            'sisa' => $stokBaru,
            'keterangan' => 'Hapus Item [' . $item['nama_barang'] . '] dari Faktur ' . $noFaktur . ' (Cabang #' . $idFakturCabang . ')'
        ]);

        // Cek sisa item lainnya pada faktur ini
        $sisaItem = $db->table('penjualan_detail')
            ->where('no_faktur', $noFaktur)
            ->where('id !=', $idDetail)
            ->get()->getResultArray();

        $isFakturDeleted = false;

        if (empty($sisaItem)) {
            // Jika ini item terakhir, hapus seluruh faktur
            if (!empty($penjualan['kode_member'])) {
                $member = $db->table('member')->where('kode_member', $penjualan['kode_member'])->get()->getRowArray();
                if ($member) {
                    $grandTotal = (float)$penjualan['grand_total'];
                    $pointKurang = floor($grandTotal / 10000);
                    $pointBaru = max(0, (float)$member['point'] - $pointKurang);
                    $belanjaBaru = max(0, (float)$member['total_belanja'] - $grandTotal);
                    $db->table('member')->where('kode_member', $penjualan['kode_member'])->update([
                        'point' => $pointBaru,
                        'total_belanja' => $belanjaBaru
                    ]);
                }

                if (!empty($penjualan['kode_voucher'])) {
                    $db->table('voucher')->where('kode_voucher', $penjualan['kode_voucher'])->update([
                        'is_aktif' => 1,
                        'tgl_terpakai' => null,
                        'no_faktur_terpakai' => null
                    ]);
                }
            }

            $db->table('data_keuangan')->like('nama_keuangan', $noFaktur)->delete();
            $db->table('penjualan_detail')->where('id', $idDetail)->delete();
            $db->table('penjualan')->where('no_faktur', $noFaktur)->delete();
            $isFakturDeleted = true;
        } else {
            // Hitung ulang totalan faktur
            $newTotalItem = count($sisaItem);
            $newTotalQty = 0;
            $newSubtotal = 0;
            $newTotalProfit = 0;

            foreach ($sisaItem as $si) {
                $newTotalQty += (float)$si['qty'];
                $newSubtotal += (float)$si['subtotal'];
                $newTotalProfit += (float)$si['profit'];
            }

            $potonganJerigen = (float)($penjualan['potongan_tukar_jerigen'] ?? 0);
            $potonganVoucher = (float)($penjualan['potongan_voucher'] ?? 0);
            $newGrandTotal = max(0, $newSubtotal - $potonganJerigen - $potonganVoucher);
            $bayar = (float)$penjualan['bayar'];
            $newKembalian = max(0, $bayar - $newGrandTotal);

            // Update master penjualan
            $db->table('penjualan')->where('no_faktur', $noFaktur)->update([
                'total_item' => $newTotalItem,
                'total_qty' => $newTotalQty,
                'subtotal' => $newSubtotal,
                'grand_total' => $newGrandTotal,
                'total_profit' => $newTotalProfit,
                'kembalian' => $newKembalian
            ]);

            // Sesuaikan catatan arus kas di data_keuangan
            $db->table('data_keuangan')->like('nama_keuangan', $noFaktur)->update([
                'total' => $newGrandTotal
            ]);

            // Sesuaikan poin & riwayat belanja member jika ada
            if (!empty($penjualan['kode_member'])) {
                $member = $db->table('member')->where('kode_member', $penjualan['kode_member'])->get()->getRowArray();
                if ($member) {
                    $oldGrandTotal = (float)$penjualan['grand_total'];
                    $oldPoints = floor($oldGrandTotal / 10000);
                    $newPoints = floor($newGrandTotal / 10000);
                    $diffPoints = $oldPoints - $newPoints;

                    $pointBaru = max(0, (float)$member['point'] - $diffPoints);
                    $belanjaBaru = max(0, (float)$member['total_belanja'] - (float)$item['subtotal']);

                    $db->table('member')->where('kode_member', $penjualan['kode_member'])->update([
                        'point' => $pointBaru,
                        'total_belanja' => $belanjaBaru
                    ]);
                }
            }

            // Hapus detail item
            $db->table('penjualan_detail')->where('id', $idDetail)->delete();
        }

        $db->transComplete();

        if ($db->transStatus() === false) {
            return $this->response->setStatusCode(500)->setJSON([
                'status' => 'error',
                'message' => 'Gagal menghapus item produk dari faktur penjualan!'
            ]);
        }

        return $this->response->setJSON([
            'status' => 'success',
            'message' => "Item [{$item['nama_barang']}] sebanyak {$item['qty']} berhasil dihapus dari faktur {$noFaktur}, stok gudang dikembalikan!",
            'is_faktur_deleted' => $isFakturDeleted,
            'no_faktur' => $noFaktur
        ]);
    }

    // 3. Hapus Faktur Penjualan (Otorisasi Super Admin)
    public function hapus($noFaktur)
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

        $penjualan = $db->table('penjualan')->where('no_faktur', $noFaktur)->get()->getRowArray();
        if (!$penjualan) {
            return $this->response->setStatusCode(404)->setJSON([
                'status' => 'error',
                'message' => 'Faktur penjualan tidak ditemukan!'
            ]);
        }

        $userCabangId = (int)(session()->get('id_cabang') ?: 1);
        if (!$isCurrentAdmin && (int)($penjualan['id_cabang'] ?? 1) !== $userCabangId) {
            return $this->response->setStatusCode(403)->setJSON([
                'status' => 'error',
                'message' => 'Akses ditolak! Anda tidak dapat membatalkan faktur milik cabang lain.'
            ]);
        }

        $db->transStart();

        // 2. Kembalikan stok setiap barang yang terjual (karena transaksi dihapus/dibatalkan)
        $idFakturCabang = (int)($penjualan['id_cabang'] ?? 1);
        $stokCabangModel = new \App\Models\StokCabangModel();
        $items = $db->table('penjualan_detail')->where('no_faktur', $noFaktur)->get()->getResultArray();
        foreach ($items as $item) {
            $stokBaru = $stokCabangModel->updateStok($item['id_barang'], $idFakturCabang, (float)$item['qty']);
            $db->query("UPDATE barang SET stok = (SELECT COALESCE(SUM(stok), 0) FROM stok_cabang WHERE id_barang = ?) WHERE id_barang = ?", [$item['id_barang'], $item['id_barang']]);

            // Catat Kartu Stok MASUK (Pembatalan Penjualan)
            $db->table('kartu_stok')->insert([
                'tanggal' => date('Y-m-d H:i:s'),
                'id_barang' => $item['id_barang'],
                'tipe' => 'MASUK',
                'no_referensi' => $noFaktur,
                'masuk' => (float)$item['qty'],
                'keluar' => 0,
                'sisa' => $stokBaru,
                'keterangan' => 'Pembatalan Faktur ' . $noFaktur . ' (Cabang #' . $idFakturCabang . ')'
            ]);
        }

        // 3. Jika Transaksi Member: Kembalikan Poin & Aktifkan Kembali Voucher yang Terpakai
        if (!empty($penjualan['kode_member'])) {
            $member = $db->table('member')->where('kode_member', $penjualan['kode_member'])->get()->getRowArray();
            if ($member) {
                $grandTotal = (float)$penjualan['grand_total'];
                $pointKurang = floor($grandTotal / 10000);

                $pointBaru = max(0, (float)$member['point'] - $pointKurang);
                $belanjaBaru = max(0, (float)$member['total_belanja'] - $grandTotal);

                $db->table('member')->where('kode_member', $penjualan['kode_member'])->update([
                    'point' => $pointBaru,
                    'total_belanja' => $belanjaBaru
                ]);
            }

            // Jika transaksi menggunakan voucher belanja, pulihkan kembali status voucher agar tidak hangus
            if (!empty($penjualan['kode_voucher'])) {
                $db->table('voucher')->where('kode_voucher', $penjualan['kode_voucher'])->update([
                    'is_aktif' => 1,
                    'tgl_terpakai' => null,
                    'no_faktur_terpakai' => null
                ]);
            }
        }

        // 4. Hapus catatan kas di data_keuangan jika ada
        $db->table('data_keuangan')->like('nama_keuangan', $noFaktur)->delete();

        // 5. Hapus detail & master penjualan
        $db->table('penjualan_detail')->where('no_faktur', $noFaktur)->delete();
        $db->table('penjualan')->where('no_faktur', $noFaktur)->delete();

        $db->transComplete();

        if ($db->transStatus() === false) {
            return $this->response->setStatusCode(500)->setJSON([
                'status' => 'error',
                'message' => 'Gagal menghapus faktur penjualan!'
            ]);
        }

        return $this->response->setJSON([
            'status' => 'success',
            'message' => "Faktur penjualan {$noFaktur} berhasil dihapus, stok barang dipulihkan, dan data member telah disesuaikan kembali!"
        ]);
    }

    // Update Metode Pembayaran Faktur Penjualan (Misal: Cash -> QRIS atau sebaliknya)
    public function updateMetodeBayar()
    {
        $db = \Config\Database::connect();
        $noFaktur = trim($this->request->getPost('no_faktur') ?? '');
        $metodeBaru = trim($this->request->getPost('metode_bayar') ?? '');

        if (empty($noFaktur) || empty($metodeBaru)) {
            return $this->response->setStatusCode(400)->setJSON([
                'status' => 'error',
                'message' => 'Parameter no_faktur dan metode_bayar wajib diisi!'
            ]);
        }

        $penjualan = $db->table('penjualan')->where('no_faktur', $noFaktur)->get()->getRowArray();
        if (!$penjualan) {
            return $this->response->setStatusCode(404)->setJSON([
                'status' => 'error',
                'message' => "Faktur penjualan {$noFaktur} tidak ditemukan!"
            ]);
        }

        $isCurrentAdmin = (session()->get('role') === 'admin');
        $tglFaktur = substr($penjualan['tanggal'], 0, 10);
        $today = date('Y-m-d');
        $isPastDate = ($tglFaktur < $today);

        // Jika transaksi hari lampau dan bukan admin, wajib otorisasi password admin
        if ($isPastDate && !$isCurrentAdmin) {
            $passwordAdmin = trim($this->request->getPost('password_admin') ?? '');
            if (!$this->verifySuperAdminPassword($passwordAdmin)) {
                return $this->response->setStatusCode(403)->setJSON([
                    'status' => 'error',
                    'message' => 'Otorisasi ditolak! Password Admin/Owner salah. Koreksi transaksi tanggal lampau memerlukan izin Admin.'
                ]);
            }
        }

        $db->transStart();

        $updateData = ['metode_bayar' => $metodeBaru];
        if ($metodeBaru === 'QRIS' || $metodeBaru === 'Transfer' || $metodeBaru === 'Debit') {
            $updateData['bayar'] = (float)$penjualan['grand_total'];
            $updateData['kembalian'] = 0;
        }

        $db->table('penjualan')->where('no_faktur', $noFaktur)->update($updateData);

        // Update keterangan di data_keuangan jika ada
        $existingKeu = $db->table('data_keuangan')->like('nama_keuangan', $noFaktur)->get()->getRowArray();
        if ($existingKeu) {
            $namaKeuBaru = 'Penjualan ' . $noFaktur . ' (' . $metodeBaru . ')';
            $db->table('data_keuangan')->where('id', $existingKeu['id'])->update([
                'nama_keuangan' => $namaKeuBaru
            ]);
        }

        \App\Models\AuditLogModel::log(
            'UBAH_METODE_BAYAR',
            'PENJUALAN',
            "Ubah metode bayar faktur {$noFaktur} dari '{$penjualan['metode_bayar']}' menjadi '{$metodeBaru}' oleh " . (session()->get('nama_user') ?? 'User') . ($isCurrentAdmin ? ' (Admin)' : ' (Kasir)'),
            null,
            ['no_faktur' => $noFaktur, 'metode_lama' => $penjualan['metode_bayar'], 'metode_baru' => $metodeBaru],
            (int)($penjualan['id_cabang'] ?? 1)
        );

        $db->transComplete();

        if ($db->transStatus() === false) {
            return $this->response->setStatusCode(500)->setJSON([
                'status' => 'error',
                'message' => 'Gagal memperbarui metode bayar faktur!'
            ]);
        }

        return $this->response->setJSON([
            'status' => 'success',
            'message' => "Metode pembayaran faktur {$noFaktur} berhasil diubah menjadi {$metodeBaru}!",
            'no_faktur' => $noFaktur,
            'metode_bayar' => $metodeBaru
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

    public function apiSyncOmset()
    {
        $db = \Config\Database::connect();
        
        // 1. Cek apakah J2611290083 sudah pernah dibuat
        $existing = $db->table('penjualan')->where('no_faktur', 'J2611290083')->get()->getRowArray();
        if ($existing) {
            $totalHariIni = $db->table('penjualan')
                ->where('DATE(tanggal) =', '2026-11-29')
                ->selectSum('grand_total')
                ->get()->getRowArray()['grand_total'] ?? 0;
            return $this->response->setJSON([
                'status' => 'already_synced',
                'message' => 'Sinkronisasi sudah pernah dijalankan sebelumnya.',
                'total_omset_sekarang' => (float)$totalHariIni
            ]);
        }

        $db->transStart();

        // 1. Ambil data barang untuk transaksi Sanih Grosir dan Kanebo
        $bSanihCupir    = $db->table('barang')->where('id_barang', 'B2020400')->get()->getRowArray();
        $bSanihDeterjen = $db->table('barang')->where('id_barang', 'B2020402')->get()->getRowArray();
        $bSanihSoftener = $db->table('barang')->where('id_barang', 'B2020401')->get()->getRowArray();
        $bSanihKarbol   = $db->table('barang')->where('id_barang', 'B2020404')->get()->getRowArray();
        $bKanebo        = $db->table('barang')->where('id_barang', 'B2019094')->get()->getRowArray();

        // 2. Insert Transaksi Baru J2611290083 (Sanih 24 Botol Grosir senilai Rp 100.500)
        $noFakturSanih = 'J2611290083';
        $tglSanih = '2026-11-29 19:20:50';
        $idCabang = 1;
        $kasirCode = 'KASIR07';
        $kasirName = 'WARDAH';

        $itemsSanih = [
            [
                'id_barang' => 'B2020400',
                'nama_barang' => $bSanihCupir['nama_barang'] ?? 'SANIH CUPIR 600 mL',
                'qty' => 8.00,
                'harga_beli' => (float)($bSanihCupir['harga_beli'] ?? 3000),
                'harga_jual' => 4187.50,
                'subtotal' => 33500.00,
            ],
            [
                'id_barang' => 'B2020402',
                'nama_barang' => $bSanihDeterjen['nama_barang'] ?? 'SANIH Deterjen 600 mL',
                'qty' => 6.00,
                'harga_beli' => (float)($bSanihDeterjen['harga_beli'] ?? 3000),
                'harga_jual' => 4187.50,
                'subtotal' => 25125.00,
            ],
            [
                'id_barang' => 'B2020401',
                'nama_barang' => $bSanihSoftener['nama_barang'] ?? 'SANIH Softener 600 mL',
                'qty' => 5.00,
                'harga_beli' => (float)($bSanihSoftener['harga_beli'] ?? 3000),
                'harga_jual' => 4187.50,
                'subtotal' => 20937.50,
            ],
            [
                'id_barang' => 'B2020404',
                'nama_barang' => $bSanihKarbol['nama_barang'] ?? 'SANIH Karbol 600 mL',
                'qty' => 5.00,
                'harga_beli' => (float)($bSanihKarbol['harga_beli'] ?? 3000),
                'harga_jual' => 4187.50,
                'subtotal' => 20937.50,
            ],
        ];

        $totalProfitSanih = 0;
        $detailRecords = [];
        $kartuStokRecords = [];

        foreach ($itemsSanih as $it) {
            $profit = ($it['harga_jual'] - $it['harga_beli']) * $it['qty'];
            $totalProfitSanih += $profit;

            $detailRecords[] = [
                'no_faktur' => $noFakturSanih,
                'id_barang' => $it['id_barang'],
                'nama_barang' => $it['nama_barang'],
                'harga_beli' => $it['harga_beli'],
                'harga_jual' => $it['harga_jual'],
                'qty' => $it['qty'],
                'subtotal' => $it['subtotal'],
                'profit' => $profit,
            ];

            // Potong stok
            $db->query("UPDATE stok_cabang SET stok = stok - ? WHERE id_barang = ? AND id_cabang = ?", [$it['qty'], $it['id_barang'], $idCabang]);
            $db->query("UPDATE barang SET stok = (SELECT COALESCE(SUM(stok), 0) FROM stok_cabang WHERE id_barang = ?) WHERE id_barang = ?", [$it['id_barang'], $it['id_barang']]);

            $kartuStokRecords[] = [
                'tanggal' => $tglSanih,
                'id_barang' => $it['id_barang'],
                'tipe' => 'KELUAR',
                'no_referensi' => $noFakturSanih,
                'masuk' => 0,
                'keluar' => $it['qty'],
                'sisa' => 0,
                'keterangan' => 'Penjualan Kasir ' . $noFakturSanih . ' (Cabang #' . $idCabang . ')'
            ];
        }

        // Header J2611290083
        $db->table('penjualan')->insert([
            'id_cabang' => $idCabang,
            'no_faktur' => $noFakturSanih,
            'tanggal' => $tglSanih,
            'kode_user' => $kasirCode,
            'nama_kasir' => $kasirName,
            'kode_member' => null,
            'total_item' => 4,
            'total_qty' => 24.00,
            'subtotal' => 100500.00,
            'diskon' => 0.00,
            'potongan_tukar_jerigen' => 0.00,
            'kode_voucher' => null,
            'potongan_voucher' => 0.00,
            'grand_total' => 100500.00,
            'bayar' => 101000.00,
            'kembalian' => 500.00,
            'metode_bayar' => 'Cash',
            'no_kartu' => null,
            'total_profit' => $totalProfitSanih,
            'client_token' => 'SYNC-POS-J00141089',
            'catatan' => 'Sinkronisasi Transaksi J00141089 dari POS Lama (Access) [TOKEN:SYNC-POS-J00141089]',
            'created_at' => $tglSanih,
        ]);

        $db->table('penjualan_detail')->insertBatch($detailRecords);
        $db->table('kartu_stok')->insertBatch($kartuStokRecords);

        // Kas keuangan J2611290083
        $db->table('data_keuangan')->insert([
            'id_cabang' => $idCabang,
            'tanggal' => $tglSanih,
            'jenis_keuangan' => 'Pemasukan',
            'nama_keuangan' => 'Penjualan ' . $noFakturSanih . ' (Cash)',
            'total' => 100500.00,
            'keterangan' => 'Kasir POS (KSP Metland Cileungsi (Pusat))',
            'kode_user' => $kasirCode
        ]);

        // 3. Update Faktur J2611290057: Tambahkan Kanebo Plastik Rp 10.000
        $faktur57 = $db->table('penjualan')->where('no_faktur', 'J2611290057')->get()->getRowArray();
        if ($faktur57) {
            $beliKanebo = (float)($bKanebo['harga_beli'] ?? 5000);
            $profitKanebo = 10000.00 - $beliKanebo;

            // Tambahkan ke penjualan_detail
            $db->table('penjualan_detail')->insert([
                'no_faktur' => 'J2611290057',
                'id_barang' => 'B2019094',
                'nama_barang' => $bKanebo['nama_barang'] ?? 'Kanebo Plastik',
                'harga_beli' => $beliKanebo,
                'harga_jual' => 10000.00,
                'qty' => 1.00,
                'subtotal' => 10000.00,
                'profit' => $profitKanebo
            ]);

            // Potong stok Kanebo
            $db->query("UPDATE stok_cabang SET stok = stok - 1 WHERE id_barang = 'B2019094' AND id_cabang = ?", [$idCabang]);
            $db->query("UPDATE barang SET stok = (SELECT COALESCE(SUM(stok), 0) FROM stok_cabang WHERE id_barang = ?) WHERE id_barang = 'B2019094'", ['B2019094']);

            $db->table('kartu_stok')->insert([
                'tanggal' => $faktur57['tanggal'],
                'id_barang' => 'B2019094',
                'tipe' => 'KELUAR',
                'no_referensi' => 'J2611290057',
                'masuk' => 0,
                'keluar' => 1,
                'sisa' => 0,
                'keterangan' => 'Penjualan Kasir J2611290057 (Cabang #' . $idCabang . ')'
            ]);

            // Update header J2611290057
            $db->table('penjualan')->where('no_faktur', 'J2611290057')->update([
                'total_item' => (int)$faktur57['total_item'] + 1,
                'total_qty' => (float)$faktur57['total_qty'] + 1,
                'subtotal' => (float)$faktur57['subtotal'] + 10000.00,
                'grand_total' => (float)$faktur57['grand_total'] + 10000.00,
                'bayar' => (float)$faktur57['bayar'] + 10000.00,
                'total_profit' => (float)$faktur57['total_profit'] + $profitKanebo,
            ]);

            // Update data keuangan
            $db->table('data_keuangan')
                ->like('nama_keuangan', 'J2611290057')
                ->update(['total' => (float)$faktur57['grand_total'] + 10000.00]);
        }

        // 4. Update Faktur J2611290022: Hilangkan Potongan Tukar Jerigen Rp 1.000 (menjadi full Rp 20.000)
        $faktur22 = $db->table('penjualan')->where('no_faktur', 'J2611290022')->get()->getRowArray();
        if ($faktur22 && (float)$faktur22['potongan_tukar_jerigen'] > 0) {
            $db->table('penjualan')->where('no_faktur', 'J2611290022')->update([
                'potongan_tukar_jerigen' => 0.00,
                'grand_total' => 20000.00,
                'bayar' => 20000.00,
            ]);

            // Update data keuangan
            $db->table('data_keuangan')
                ->like('nama_keuangan', 'J2611290022')
                ->update(['total' => 20000.00]);
        }

        $db->transComplete();

        // 5. Cek Total Omzet Baru
        $totalBaru = $db->table('penjualan')
            ->where('DATE(tanggal) =', '2026-11-29')
            ->selectSum('grand_total')
            ->get()->getRowArray()['grand_total'] ?? 0;

        $countBaru = $db->table('penjualan')
            ->where('DATE(tanggal) =', '2026-11-29')
            ->countAllResults();

        return $this->response->setJSON([
            'status' => 'success',
            'message' => 'Sinkronisasi berhasil! Omzet POS Baru telah disesuaikan dengan POS Lama.',
            'new_count' => $countBaru,
            'new_total_omset' => (float)$totalBaru,
            'target_access_omset' => 4556000
        ]);
    }
}

