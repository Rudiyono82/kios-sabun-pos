<?php

namespace App\Controllers;

use App\Models\BarangPendingStokModel;
use App\Models\BarangModel;

class PendingStok extends BaseController
{
    protected BarangPendingStokModel $pendingModel;

    public function __construct()
    {
        $this->pendingModel = new BarangPendingStokModel();
    }

    /**
     * Tampilkan screen Daftar Data Pending Update Stok Barang
     * Terbuka untuk dimonitor oleh Admin maupun Kasir
     */
    public function index()
    {
        $filterStatus = $this->request->getGet('status') ?: 'all';
        $keyword      = trim($this->request->getGet('q') ?: '');

        $db = \Config\Database::connect();
        $activeCabangId = (int) (session()->get('id_cabang') ?: 1);

        $builder = $this->pendingModel->select('barang_pending_stok.*, barang.stok as stok_master_global, barang.satuan, pb.id_cabang as pembelian_cabang')
            ->join('barang', 'barang.id_barang = barang_pending_stok.id_barang', 'left')
            ->join('pembelian pb', 'pb.no_beli = barang_pending_stok.ref_id', 'left');

        if ($filterStatus === 'belum_setuju') {
            $builder->where('barang_pending_stok.status_eksekusi', 1)
                    ->where('barang_pending_stok.status_persetujuan', 'Belum Setuju');
        } elseif ($filterStatus === 'setuju') {
            $builder->where('barang_pending_stok.status_eksekusi', 1)
                    ->whereIn('barang_pending_stok.status_persetujuan', ['Setuju', 'Disetujui']);
        } elseif ($filterStatus === 'setuju_perubahan') {
            $builder->where('barang_pending_stok.status_eksekusi', 1)
                    ->where('barang_pending_stok.status_persetujuan', 'Setuju dengan Perubahan');
        } elseif ($filterStatus === 'selesai') {
            $builder->where('barang_pending_stok.status_eksekusi', 0);
        } elseif ($filterStatus === 'aktif_pending') {
            $builder->where('barang_pending_stok.status_eksekusi', 1);
        }

        if (!empty($keyword)) {
            $builder->groupStart()
                ->like('barang_pending_stok.id_barang', $keyword)
                ->orLike('barang_pending_stok.nama_barang', $keyword)
                ->orLike('barang_pending_stok.ref_id', $keyword)
                ->groupEnd();
        }

        $list = $builder->orderBy('barang_pending_stok.status_eksekusi', 'DESC')
            ->orderBy('barang_pending_stok.id', 'DESC')
            ->findAll();

        // Hitung stok aktual per cabang & total antrean pending aktif per (id_barang, id_cabang)
        // Kompatibel penuh SQLite & MySQL tanpa ketergantungan pada barang.stok konsolidasi
        $cabangRows = $db->table('cabang')->select('id, nama_cabang')->get()->getResultArray();
        $cabangMap = [];
        foreach ($cabangRows as $c) {
            $cabangMap[(int) $c['id']] = $c['nama_cabang'];
        }

        $idBarangList = array_values(array_unique(array_filter(array_column($list, 'id_barang'))));
        $stokCabangMap = [];
        $activePendingSumMap = [];
        $activePendingCountMap = [];

        if (!empty($idBarangList)) {
            $scRows = $db->table('stok_cabang')
                ->select('id_barang, id_cabang, stok')
                ->whereIn('id_barang', $idBarangList)
                ->get()->getResultArray();
            foreach ($scRows as $sc) {
                $stokCabangMap[$sc['id_barang'] . '|' . (int) $sc['id_cabang']] = (float) $sc['stok'];
            }

            $actRows = $db->table('barang_pending_stok bps')
                ->select('bps.id_barang, bps.stok_pending, pb.id_cabang as pembelian_cabang')
                ->join('pembelian pb', 'pb.no_beli = bps.ref_id', 'left')
                ->whereIn('bps.id_barang', $idBarangList)
                ->where('bps.status_eksekusi', 1)
                ->get()->getResultArray();
            foreach ($actRows as $ar) {
                $arCab = $ar['pembelian_cabang'] !== null ? (int) $ar['pembelian_cabang'] : $activeCabangId;
                $k = $ar['id_barang'] . '|' . $arCab;
                $activePendingSumMap[$k] = ($activePendingSumMap[$k] ?? 0.0) + (float) ($ar['stok_pending'] ?? 0);
                $activePendingCountMap[$k] = ($activePendingCountMap[$k] ?? 0) + 1;
            }
        }

        $userRole = strtolower(session()->get('role') ?? 'kasir');
        $isAdmin = ($userRole === 'admin' || $userRole === 'owner');

        foreach ($list as &$row) {
            $rowCab = $row['pembelian_cabang'] !== null ? (int) $row['pembelian_cabang'] : $activeCabangId;
            $key = $row['id_barang'] . '|' . $rowCab;
            $hasSc = array_key_exists($key, $stokCabangMap);
            $stokCabangNow = $hasSc ? $stokCabangMap[$key] : (float) ($row['stok_master_global'] ?? 0);
            $totalPendingCab = $activePendingSumMap[$key] ?? (float) ($row['stok_pending'] ?? 0);
            $countPendingCab = $activePendingCountMap[$key] ?? 0;

            $row['id_cabang_pending'] = $rowCab;
            $row['nama_cabang_pending'] = $cabangMap[$rowCab] ?? ('Cabang #' . $rowCab);
            $row['is_approved_flag'] = $this->pendingModel->isApprovedStatus($row['status_persetujuan'] ?? '');

            if ($isAdmin) {
                $row['stok_master_saat_ini'] = $stokCabangNow;
                $row['stok_cabang_saat_ini'] = $stokCabangNow;
                $row['total_pending_aktif_cabang'] = $totalPendingCab;
                $row['jumlah_pending_aktif_cabang'] = $countPendingCab;
                $row['stok_lama_estimasi'] = ($row['status_eksekusi'] == 1) ? ($stokCabangNow - $totalPendingCab) : null;
            } else {
                // Keamanan privasi stok: jangan kirim angka sisa stok ke role Kasir
                unset($row['stok_master_saat_ini'], $row['stok_master_global'], $row['stok_cabang_saat_ini'], $row['stok_lama_estimasi']);
            }
        }
        unset($row);

        // Hitung Ringkasan Metrik
        $countBelumSetuju = $this->pendingModel->where('status_eksekusi', 1)->where('status_persetujuan', 'Belum Setuju')->countAllResults();
        $countSetuju = $this->pendingModel->where('status_eksekusi', 1)->whereIn('status_persetujuan', ['Setuju', 'Disetujui'])->countAllResults();
        $countSetujuPerubahan = $this->pendingModel->where('status_eksekusi', 1)->where('status_persetujuan', 'Setuju dengan Perubahan')->countAllResults();
        $countSelesai = $this->pendingModel->where('status_eksekusi', 0)->countAllResults();
        $countTotalAktif = $countBelumSetuju + $countSetuju + $countSetujuPerubahan;

        $data = [
            'title'                => 'Daftar Pending Update Stok & Harga Barang',
            'list'                 => $list,
            'filter_status'        => $filterStatus,
            'keyword'              => $keyword,
            'is_admin'             => $isAdmin,
            'count_belum_setuju'   => $countBelumSetuju,
            'count_setuju'         => $countSetuju,
            'count_setuju_ubah'    => $countSetujuPerubahan,
            'count_selesai'        => $countSelesai,
            'count_total_aktif'    => $countTotalAktif,
        ];

        return view('pending_stok/index', $data);
    }

    /**
     * Admin Setujui Langsung (Status: "Setuju")
     */
    public function approve($id)
    {
        $userRole = strtolower(session()->get('role') ?? 'kasir');
        if ($userRole !== 'admin' && $userRole !== 'owner') {
            return $this->response->setStatusCode(403)->setJSON([
                'status'  => 'error',
                'message' => 'Hanya Admin/Owner yang berhak menyetujui perubahan harga barang!'
            ]);
        }

        $pending = $this->pendingModel->find($id);
        if (!$pending) {
            return $this->response->setStatusCode(404)->setJSON([
                'status'  => 'error',
                'message' => 'Data pending tidak ditemukan.'
            ]);
        }

        $adminUser = session()->get('nama_user') ?? (session()->get('kode_user') ?? 'ADMIN');

        $this->pendingModel->update($id, [
            'status_persetujuan' => 'Setuju',
            'user_approved'      => $adminUser,
            'tgl_approved'       => date('Y-m-d H:i:s'),
            'updated_at'         => date('Y-m-d H:i:s'),
        ]);

        \App\Models\AuditLogModel::log(
            'APPROVE_PENDING_HARGA',
            'BARANG',
            "Admin {$adminUser} menyetujui perubahan harga pending barang [{$pending['id_barang']}] {$pending['nama_barang']} (Status: Setuju)",
            ['status_sebelumnya' => $pending['status_persetujuan']],
            ['status_baru' => 'Setuju', 'user_approved' => $adminUser]
        );

        // SOP OPSI 3: Cek apakah stok lama di cabang terkait sudah kosong (0)
        // Menggunakan stok_cabang aktual & akumulasi seluruh antrean pending aktif cabang tsb
        $targetCabangId = $this->pendingModel->getPendingBranchId($pending);
        $breakdown = $this->pendingModel->getStokLamaBreakdown($pending['id_barang'], $targetCabangId);
        $stokSaatIni = $breakdown['stok_cabang'];
        $totalPendingAktif = $breakdown['total_pending'];
        $stokLama = $breakdown['stok_lama'];

        if ($stokLama <= 0 || $stokSaatIni <= 0) {
            // Stok lama kosong/0: Langsung update harga Master Barang sekarang juga!
            $promoteRes = $this->pendingModel->executePromoteToMaster($pending['id_barang'], $adminUser);
            if (!($promoteRes['success'] ?? false)) {
                return $this->response->setStatusCode(500)->setJSON([
                    'status'  => 'error',
                    'message' => $promoteRes['message'] ?? 'Gagal memperbarui harga Master Barang.'
                ]);
            }
            return $this->response->setJSON([
                'status'              => 'success',
                'promoted'            => true,
                'stok_cabang'         => $stokSaatIni,
                'total_pending_aktif' => $totalPendingAktif,
                'stok_lama'           => max(0, $stokLama),
                'message'             => "Perubahan harga barang [{$pending['nama_barang']}] berhasil disetujui. Karena sisa stok lama di cabang ini sudah kosong (0) [Stok cabang: {$stokSaatIni}, total pending aktif: {$totalPendingAktif}], harga Master Barang langsung aktif dan diperbarui otomatis."
            ]);
        }

        return $this->response->setJSON([
            'status'              => 'success',
            'promoted'            => false,
            'stok_cabang'         => $stokSaatIni,
            'total_pending_aktif' => $totalPendingAktif,
            'stok_lama'           => $stokLama,
            'message'             => "Perubahan harga barang [{$pending['nama_barang']}] berhasil disetujui. Sisa stok lama di cabang ini ({$stokLama}) masih ada [Stok cabang: {$stokSaatIni}, total pending aktif: {$totalPendingAktif}], harga baru akan aktif otomatis di kasir saat stok lama habis terjual."
        ]);
    }

    /**
     * Admin Setujui Dengan Perubahan Harga (Status: "Setuju dengan Perubahan")
     */
    public function approveWithChange($id)
    {
        $userRole = strtolower(session()->get('role') ?? 'kasir');
        if ($userRole !== 'admin' && $userRole !== 'owner') {
            return $this->response->setStatusCode(403)->setJSON([
                'status'  => 'error',
                'message' => 'Hanya Admin/Owner yang berhak menyetujui dan merevisi harga barang!'
            ]);
        }

        $pending = $this->pendingModel->find($id);
        if (!$pending) {
            return $this->response->setStatusCode(404)->setJSON([
                'status'  => 'error',
                'message' => 'Data pending tidak ditemukan.'
            ]);
        }

        $json = $this->request->getPost();
        if (empty($json)) {
            $rawBody = trim((string) $this->request->getBody());
            if ($rawBody !== '') {
                $decoded = json_decode($rawBody, true);
                if (is_array($decoded)) {
                    $json = $decoded;
                }
            }
        }

        $cleanNumber = function ($val): float {
            $s = trim(str_ireplace(['Rp', ' '], '', (string) ($val ?? 0)));
            if ($s === '') {
                return 0.0;
            }
            if (str_contains($s, ',') && str_contains($s, '.')) {
                if (strrpos($s, ',') > strrpos($s, '.')) {
                    $s = str_replace('.', '', $s);
                    $s = str_replace(',', '.', $s);
                } else {
                    $s = str_replace(',', '', $s);
                }
            } elseif (str_contains($s, ',')) {
                $s = str_replace(',', '.', $s);
            } elseif (preg_match('/^-?\d{1,3}(\.\d{3})+$/', $s)) {
                $s = str_replace('.', '', $s);
            }
            return (float) $s;
        };

        $hargaBeli  = $cleanNumber($json['harga_beli'] ?? $pending['harga_beli']);
        $hargaJual  = $cleanNumber($json['harga_jual'] ?? $pending['harga_jual']);
        $qtyPaketA  = (int) ($json['qty_paket_a'] ?? $pending['qty_paket_a']);
        $hrgPaketA  = $cleanNumber($json['harga_paket_a'] ?? $pending['harga_paket_a']);
        $qtyPaketB  = (int) ($json['qty_paket_b'] ?? $pending['qty_paket_b']);
        $hrgPaketB  = $cleanNumber($json['harga_paket_b'] ?? $pending['harga_paket_b']);
        $qtyPaketC  = (int) ($json['qty_paket_c'] ?? $pending['qty_paket_c']);
        $hrgPaketC  = $cleanNumber($json['harga_paket_c'] ?? $pending['harga_paket_c']);
        $catatan    = trim($json['catatan_admin'] ?? ($json['catatan'] ?? ''));

        if ($hargaBeli <= 0) {
            return $this->response->setStatusCode(400)->setJSON([
                'status'  => 'error',
                'message' => 'Harga beli modal baru harus lebih besar dari 0!'
            ]);
        }

        if ($hargaJual <= 0) {
            return $this->response->setStatusCode(400)->setJSON([
                'status'  => 'error',
                'message' => 'Harga jual baru harus lebih besar dari 0!'
            ]);
        }

        if ($hargaBeli >= $hargaJual) {
            return $this->response->setStatusCode(400)->setJSON([
                'status'  => 'error',
                'message' => 'Harga Beli modal tidak boleh sama dengan atau lebih besar dari Harga Jual eceran!'
            ]);
        }

        $adminUser = session()->get('nama_user') ?? (session()->get('kode_user') ?? 'ADMIN');

        $updateData = [
            'harga_beli'         => $hargaBeli,
            'harga_jual'         => $hargaJual,
            'qty_paket_a'        => $qtyPaketA,
            'harga_paket_a'      => $hrgPaketA,
            'qty_paket_b'        => $qtyPaketB,
            'harga_paket_b'      => $hrgPaketB,
            'qty_paket_c'        => $qtyPaketC,
            'harga_paket_c'      => $hrgPaketC,
            'status_persetujuan' => 'Setuju dengan Perubahan',
            'user_approved'      => $adminUser,
            'tgl_approved'       => date('Y-m-d H:i:s'),
            'catatan'            => $catatan ?: $pending['catatan'],
            'updated_at'         => date('Y-m-d H:i:s'),
        ];

        $this->pendingModel->update($id, $updateData);

        \App\Models\AuditLogModel::log(
            'APPROVE_REVISI_PENDING_HARGA',
            'BARANG',
            "Admin {$adminUser} menyetujui dengan perubahan harga untuk [{$pending['id_barang']}] {$pending['nama_barang']} (Hrg Beli: Rp " . number_format($hargaBeli, 0, ',', '.') . ", Hrg Jual: Rp " . number_format($hargaJual, 0, ',', '.') . ")",
            $pending,
            $updateData
        );

        // SOP OPSI 3: Cek apakah stok lama di cabang terkait sudah kosong (0)
        $targetCabangId = $this->pendingModel->getPendingBranchId($pending);
        $breakdown = $this->pendingModel->getStokLamaBreakdown($pending['id_barang'], $targetCabangId);
        $stokSaatIni = $breakdown['stok_cabang'];
        $totalPendingAktif = $breakdown['total_pending'];
        $stokLama = $breakdown['stok_lama'];

        if ($stokLama <= 0 || $stokSaatIni <= 0) {
            // Stok lama kosong/0: Langsung update harga Master Barang sekarang juga!
            $promoteRes = $this->pendingModel->executePromoteToMaster($pending['id_barang'], $adminUser);
            if (!($promoteRes['success'] ?? false)) {
                return $this->response->setStatusCode(500)->setJSON([
                    'status'  => 'error',
                    'message' => $promoteRes['message'] ?? 'Gagal memperbarui harga Master Barang.'
                ]);
            }
            return $this->response->setJSON([
                'status'              => 'success',
                'promoted'            => true,
                'stok_cabang'         => $stokSaatIni,
                'total_pending_aktif' => $totalPendingAktif,
                'stok_lama'           => max(0, $stokLama),
                'message'             => "Harga barang [{$pending['nama_barang']}] berhasil direvisi & disetujui. Karena sisa stok lama di cabang ini sudah kosong (0) [Stok cabang: {$stokSaatIni}, total pending aktif: {$totalPendingAktif}], harga Master Barang langsung aktif dan diperbarui otomatis."
            ]);
        }

        return $this->response->setJSON([
            'status'              => 'success',
            'promoted'            => false,
            'stok_cabang'         => $stokSaatIni,
            'total_pending_aktif' => $totalPendingAktif,
            'stok_lama'           => $stokLama,
            'message'             => "Harga barang [{$pending['nama_barang']}] berhasil direvisi & disetujui. Sisa stok lama di cabang ini ({$stokLama}) masih ada [Stok cabang: {$stokSaatIni}, total pending aktif: {$totalPendingAktif}], harga baru akan aktif otomatis di kasir saat stok lama habis terjual."
        ]);
    }

    /**
     * Admin Membatalkan / Menolak Pending Stok
     */
    public function reject($id)
    {
        $userRole = strtolower(session()->get('role') ?? 'kasir');
        if ($userRole !== 'admin' && $userRole !== 'owner') {
            return $this->response->setStatusCode(403)->setJSON([
                'status'  => 'error',
                'message' => 'Hanya Admin/Owner yang berhak menolak antrean pending harga!'
            ]);
        }

        $pending = $this->pendingModel->find($id);
        if (!$pending) {
            return $this->response->setStatusCode(404)->setJSON([
                'status'  => 'error',
                'message' => 'Data pending tidak ditemukan.'
            ]);
        }

        $this->pendingModel->delete($id);

        return $this->response->setJSON([
            'status'  => 'success',
            'message' => "Data antrean pending barang [{$pending['nama_barang']}] telah dihapus/dibatalkan."
        ]);
    }

    /**
     * API Pemeriksaan Status Pending untuk POS & LookUp
     * Memeriksa apakah barang memiliki antrean pending dan apakah stok lama sudah habis
     */
    public function checkStatus($idBarang)
    {
        $db = \Config\Database::connect();
        $barang = $db->table('barang')->where('id_barang', $idBarang)->get()->getRowArray();
        if (!$barang) {
            return $this->response->setStatusCode(404)->setJSON([
                'status'  => 'error',
                'message' => 'Barang tidak ditemukan.'
            ]);
        }

        $idCabang = (int) (session()->get('id_cabang') ?: 1);
        $activePending = $this->pendingModel->getActivePending($idBarang);
        if (!$activePending) {
            $stokCabangNow = $this->pendingModel->getBranchStok($idBarang, $idCabang);
            return $this->response->setJSON([
                'has_pending' => false,
                'stok_master' => $stokCabangNow
            ]);
        }

        // Jika seluruh harga & paket master saat ini SUDAH sama dengan harga pending, otomatis selesaikan antrean pending
        if ($this->pendingModel->isMasterMatchingPending($barang, $activePending)) {
            $this->pendingModel->update($activePending['id'], [
                'status_eksekusi'    => 0,
                'status_persetujuan' => 'Setuju',
                'catatan'            => ($activePending['catatan'] ? $activePending['catatan'] . ' | ' : '') . 'Harga master sudah sesuai (auto-closed)',
                'updated_at'         => date('Y-m-d H:i:s')
            ]);
            $stokCabangNow = $this->pendingModel->getBranchStok($idBarang, $idCabang);
            return $this->response->setJSON([
                'has_pending' => false,
                'stok_master' => $stokCabangNow
            ]);
        }

        $statusPersetujuan = trim((string) $activePending['status_persetujuan']);
        $isApproved = $this->pendingModel->isApprovedStatus($statusPersetujuan);

        $breakdown = $this->pendingModel->getStokLamaBreakdown($idBarang, $idCabang);
        $stokToko = $breakdown['stok_cabang'];
        $stokPending = $breakdown['total_pending'];
        $stokLama = $breakdown['stok_lama'];
        // Jika sisa stok lama cabang sudah habis (<= 0)
        $isOldStockDepleted = ($stokLama <= 0 || $stokToko <= 0);

        // SOP OPSI 3: Jika stok lama habis tapi status belum disetujui Admin, barang DIKUNCI dari penjualan
        $isLocked = ($isOldStockDepleted && !$isApproved);

        return $this->response->setJSON([
            'has_pending'           => true,
            'pending_id'            => $activePending['id'],
            'ref_id'                => $activePending['ref_id'],
            'id_barang'             => $idBarang,
            'nama_barang'           => $barang['nama_barang'],
            'stok_master'           => $stokToko,
            'stok_lama'             => max(0, $stokLama),
            'stok_pending'          => $stokPending,
            'harga_beli_lama'       => (float) $activePending['harga_beli_lama'],
            'harga_beli_baru'       => (float) $activePending['harga_beli'],
            'harga_jual_lama'       => (float) $activePending['harga_jual_lama'],
            'harga_jual_baru'       => (float) $activePending['harga_jual'],
            'status_persetujuan'    => $statusPersetujuan,
            'is_approved'           => $isApproved,
            'is_old_stock_depleted' => $isOldStockDepleted,
            'is_locked'             => $isLocked,
            'lock_message'          => "Sisa stok lama barang {$barang['nama_barang']} telah habis (0). Perubahan harga baru belum disetujui Admin di menu Pending Update Stok. Barang ini sementara DIKUNCI dan belum dapat dijual sampai disetujui Admin.",
            // Flag peringatan jika stok lama habis tapi status masih 'Belum Setuju'
            'show_warning'          => $isLocked,
            'warning_message'       => "⚠️ PERHATIAN: Sisa stok lama barang {$barang['nama_barang']} sudah habis, dan perubahan harga baru masih berstatus 'Belum Setuju'. Barang dikunci dari penjualan."
        ]);
    }

    /**
     * API Eksekusi UpdateDataHargaMasterBarang(strIDBarang)
     * Dipanggil oleh POS ketika stok lama habis dan status mengandung kata "Setuju"
     */
    public function executeUpdate()
    {
        $idBarang = $this->request->getPost('id_barang');
        if (empty($idBarang)) {
            $rawBody = trim((string) $this->request->getBody());
            if ($rawBody !== '') {
                $decoded = json_decode($rawBody, true);
                if (is_array($decoded)) {
                    $idBarang = $decoded['id_barang'] ?? '';
                }
            }
        }
        if (empty($idBarang)) {
            return $this->response->setStatusCode(400)->setJSON([
                'status'  => 'error',
                'message' => 'Parameter id_barang wajib diisi.'
            ]);
        }

        $user = session()->get('nama_user') ?? 'POS_CASHIER';
        $result = $this->pendingModel->executePromoteToMaster($idBarang, $user);

        if ($result['success']) {
            return $this->response->setJSON([
                'status'  => 'success',
                'data'    => $result,
                'message' => $result['message']
            ]);
        } else {
            return $this->response->setStatusCode(400)->setJSON([
                'status'        => 'error',
                'is_unapproved' => $result['is_unapproved'] ?? false,
                'status_persetujuan' => $result['status_persetujuan'] ?? 'Belum Setuju',
                'message'       => $result['message']
            ]);
        }
    }
}

