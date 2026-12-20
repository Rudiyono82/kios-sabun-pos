<?php

namespace App\Controllers;

use App\Models\PenjualanModel;
use App\Models\BarangModel;
use App\Models\MemberModel;
use App\Models\KeuanganModel;

class Dashboard extends BaseController
{
    public function index()
    {
        $penjualanModel = new PenjualanModel();
        $barangModel = new BarangModel();
        $memberModel = new MemberModel();
        $keuanganModel = new KeuanganModel();

        $isAdmin = (session()->get('role') === 'admin');
        $userCabangId = (int)(session()->get('id_cabang') ?: 1);
        $cabangFilter = $isAdmin ? null : $userCabangId;

        $summaryHariIni = $penjualanModel->getSummaryHariIni($cabangFilter);
        $grafik7Hari = $penjualanModel->getGrafikPenjualan7Hari($cabangFilter);
        $topProduk = $penjualanModel->getTopProdukTerlaris(5, $cabangFilter);
        $stokMenipis = $barangModel->getStokMenipis($userCabangId, 100);
        $topMember = $memberModel->getTopMember(5);
        $ringkasanKas = $keuanganModel->getRingkasanHariIni($cabangFilter);

        // Ambil data antrean pending stok aktif (status_eksekusi = 1: Belum Setuju & Setuju Menunggu Stok Habis)
        $pendingModel = new \App\Models\BarangPendingStokModel();
        $pendingStok = $pendingModel->select('barang_pending_stok.*, barang.stok as stok_master_global, barang.satuan, pb.id_cabang as pembelian_cabang')
            ->join('barang', 'barang.id_barang = barang_pending_stok.id_barang', 'left')
            ->join('pembelian pb', 'pb.no_beli = barang_pending_stok.ref_id', 'left')
            ->where('barang_pending_stok.status_eksekusi', 1)
            ->orderBy('barang_pending_stok.id', 'DESC')
            ->findAll(100);

        // Gunakan stok aktual per cabang (stok_cabang) & akumulasi seluruh pending aktif per (id_barang, id_cabang)
        $db = \Config\Database::connect();
        $idBarangPendingList = array_values(array_unique(array_filter(array_column($pendingStok, 'id_barang'))));
        $stokCabangMap = [];
        $activePendingSumMap = [];
        if (!empty($idBarangPendingList)) {
            $scRows = $db->table('stok_cabang')
                ->select('id_barang, id_cabang, stok')
                ->whereIn('id_barang', $idBarangPendingList)
                ->get()->getResultArray();
            foreach ($scRows as $sc) {
                $stokCabangMap[$sc['id_barang'] . '|' . (int) $sc['id_cabang']] = (float) $sc['stok'];
            }

            $actRows = $db->table('barang_pending_stok bps')
                ->select('bps.id_barang, bps.stok_pending, pb.id_cabang as pembelian_cabang')
                ->join('pembelian pb', 'pb.no_beli = bps.ref_id', 'left')
                ->whereIn('bps.id_barang', $idBarangPendingList)
                ->where('bps.status_eksekusi', 1)
                ->get()->getResultArray();
            foreach ($actRows as $ar) {
                $arCab = $ar['pembelian_cabang'] !== null ? (int) $ar['pembelian_cabang'] : $userCabangId;
                $k = $ar['id_barang'] . '|' . $arCab;
                $activePendingSumMap[$k] = ($activePendingSumMap[$k] ?? 0.0) + (float) ($ar['stok_pending'] ?? 0);
            }
        }

        foreach ($pendingStok as &$ps) {
            $rowCab = $ps['pembelian_cabang'] !== null ? (int) $ps['pembelian_cabang'] : $userCabangId;
            $key = $ps['id_barang'] . '|' . $rowCab;
            $stokCabangNow = array_key_exists($key, $stokCabangMap)
                ? $stokCabangMap[$key]
                : (float) ($ps['stok_master_global'] ?? 0);
            $totalPendingCab = $activePendingSumMap[$key] ?? (float) ($ps['stok_pending'] ?? 0);

            if ($isAdmin) {
                $ps['stok_master_saat_ini'] = $stokCabangNow;
                $ps['stok_lama_estimasi'] = $stokCabangNow - $totalPendingCab;
            } else {
                unset($ps['stok_master_saat_ini'], $ps['stok_master_global'], $ps['stok_lama_estimasi']);
            }
        }
        unset($ps);

        // Ambil data Draft Transaksi POS pasca-closing (untuk hari esok)
        $draftModel = new \App\Models\PosDraftModel();
        $posDrafts = $draftModel->getActiveDraftsWithDetails($cabangFilter);
        if (!$isAdmin) {
            foreach ($posDrafts as &$pd) {
                unset($pd['total_profit']);
                if (!empty($pd['items']) && is_array($pd['items'])) {
                    foreach ($pd['items'] as &$pdi) {
                        unset($pdi['profit'], $pdi['harga_beli']);
                    }
                    unset($pdi);
                }
            }
            unset($pd);
        }
        $readyDraftsCount = count(array_filter($posDrafts, fn($d) => !empty($d['ready_to_move'])));
        $isClosedToday = $draftModel->isClosedOnDate($userCabangId, date('Y-m-d'));

        $countPendingBelumSetuju = 0;
        $countPendingSetuju = 0;
        foreach ($pendingStok as $ps) {
            if (!$pendingModel->isApprovedStatus($ps['status_persetujuan'] ?? '')) {
                $countPendingBelumSetuju++;
            } else {
                $countPendingSetuju++;
            }
        }

        // Data total master
        $totalBarang = $barangModel->countAllResults();
        $totalMember = $memberModel->countAllResults();

        // Keamanan Finansial: Jika bukan admin (kasir), sembunyikan total profit
        if (!$isAdmin) {
            $summaryHariIni['total_profit'] = 0;
            foreach ($grafik7Hari as &$g) {
                $g['profit'] = 0;
            }
            unset($g);
        }

        $data = [
            'title' => 'Dashboard Operasional',
            'summary' => $summaryHariIni,
            'grafik' => $grafik7Hari,
            'topProduk' => $topProduk,
            'stokMenipis' => $stokMenipis,
            'pendingStok' => $pendingStok,
            'countPendingBelumSetuju' => $countPendingBelumSetuju,
            'countPendingSetuju' => $countPendingSetuju,
            'topMember' => $topMember,
            'kas' => $ringkasanKas,
            'totalBarang' => $totalBarang,
            'totalMember' => $totalMember,
            'posDrafts' => $posDrafts,
            'readyDraftsCount' => $readyDraftsCount,
            'isClosedToday' => $isClosedToday,
        ];

        return view('dashboard/index', $data);
    }

    public function grafik()
    {
        $penjualanModel = new PenjualanModel();
        $periode = $this->request->getGet('periode') ?? '7_hari';
        $isAdmin = (session()->get('role') === 'admin');
        $userCabangId = (int)(session()->get('id_cabang') ?: 1);
        $cabangFilter = $isAdmin ? null : $userCabangId;

        $data = $penjualanModel->getGrafikPenjualan($periode, $cabangFilter);

        return $this->response->setJSON([
            'status'    => 'success',
            'periode'   => $periode,
            'labels'    => array_column($data, 'label'),
            'omzet'     => array_column($data, 'omzet'),
            'profit'    => $isAdmin ? array_column($data, 'profit') : [],
            'transaksi' => array_column($data, 'transaksi'),
        ]);
    }

    public function liveKasir()
    {
        if (session()->get('role') !== 'admin') {
            return redirect()->to('/dashboard')->with('error', 'Hanya Administrator/Pemilik yang memiliki akses memantau kinerja kasir live!');
        }

        $db = \Config\Database::connect();
        $today = date('Y-m-d');

        // Ambil seluruh user dengan role kasir dan admin yang bertugas
        $users = $db->table('users as u')
            ->select('u.id, u.kode_user, u.nama_user, u.role, u.is_active, u.id_cabang, u.last_login, c.nama_cabang, c.kode_cabang')
            ->join('cabang as c', 'c.id = u.id_cabang', 'left')
            ->where('u.is_active', 1)
            ->whereIn('u.role', ['kasir', 'admin'])
            ->orderBy('u.role', 'ASC')
            ->orderBy('u.nama_user', 'ASC')
            ->get()->getResultArray();

        $kasirPerformance = [];
        $totalKasirAktif = 0;
        $totalOmsetHariIni = 0;
        $totalKasLaciSemua = 0;
        $totalTransaksiHariIni = 0;

        foreach ($users as $u) {
            $kodeUser = $u['kode_user'];

            // 1. Data Penjualan Hari Ini
            $salesToday = $db->table('penjualan')
                ->where('kode_user', $kodeUser)
                ->where("DATE(tanggal) =", $today)
                ->select("COUNT(id) as total_trx, COALESCE(SUM(grand_total), 0) as total_omset, COALESCE(SUM(CASE WHEN metode_bayar IN ('Cash', 'Tunai') THEN grand_total ELSE 0 END), 0) as total_tunai")
                ->get()->getRowArray();

            $trxCount   = (int)($salesToday['total_trx'] ?? 0);
            $omset      = (float)($salesToday['total_omset'] ?? 0);
            $omsetTunai = (float)($salesToday['total_tunai'] ?? 0);

            $totalTransaksiHariIni += $trxCount;
            $totalOmsetHariIni += $omset;

            // 2. Data Kas Awal Laci Hari Ini (Mencakup input kasir langsung maupun sinkronisasi sistem)
            $kasAwalRow = $db->table('data_keuangan')
                ->where("DATE(tanggal) =", $today)
                ->groupStart()
                    ->where('kode_user', $kodeUser)
                    ->orWhere('kode_user', 'SYSTEM')
                    ->orWhere('kode_user', 'KASIR')
                ->groupEnd()
                ->groupStart()
                    ->where('jenis_keuangan', 'Kas Awal')
                    ->orLike('nama_keuangan', 'Kas Awal')
                ->groupEnd()
                ->select("COALESCE(SUM(total), 0) as total_kas_awal")
                ->get()->getRowArray();
            $kasAwal = (float)($kasAwalRow['total_kas_awal'] ?? 0);

            // 3. Estimasi Kas di Laci Kasir = Kas Awal + Penjualan Tunai
            $kasDiLaci = $kasAwal + $omsetTunai;
            $totalKasLaciSemua += $kasDiLaci;

            // 4. Aktivitas Terakhir (dari audit_logs atau penjualan)
            $lastActivity = $db->table('audit_logs')
                ->where('kode_user', $kodeUser)
                ->orderBy('id', 'DESC')
                ->limit(1)
                ->get()->getRowArray();

            $lastTrx = $db->table('penjualan')
                ->where('kode_user', $kodeUser)
                ->where("DATE(tanggal) =", $today)
                ->orderBy('id', 'DESC')
                ->limit(1)
                ->get()->getRowArray();

            // Hitung status: Aktif / Standby / Offline
            $status = 'offline';
            $statusLabel = 'Offline / Tidak Bertugas';
            $statusBadge = 'secondary';
            $waktuAktivitas = null;

            if ($lastActivity) {
                $lastTime = strtotime($lastActivity['created_at']);
                $diffMinutes = (time() - $lastTime) / 60;
                $waktuAktivitas = $lastActivity['created_at'];

                if ($diffMinutes <= 15) {
                    $status = 'aktif';
                    $statusLabel = 'Aktif Melayani Pelanggan';
                    $statusBadge = 'success';
                    $totalKasirAktif++;
                } elseif (date('Y-m-d', $lastTime) === $today) {
                    $status = 'standby';
                    $statusLabel = 'Standby / Siaga di Kasir';
                    $statusBadge = 'warning';
                }
            } elseif ($trxCount > 0) {
                $status = 'standby';
                $statusLabel = 'Standby / Siaga di Kasir';
                $statusBadge = 'warning';
            }

            $kasirPerformance[] = [
                'user'            => $u,
                'status'          => $status,
                'status_label'    => $statusLabel,
                'status_badge'    => $statusBadge,
                'total_trx'       => $trxCount,
                'total_omset'     => $omset,
                'kas_awal'        => $kasAwal,
                'kas_di_laci'     => $kasDiLaci,
                'last_activity'   => $lastActivity,
                'last_trx'        => $lastTrx,
                'waktu_aktivitas' => $waktuAktivitas,
            ];
        }

        $data = [
            'title'                 => 'Pantau Kinerja Kasir Real-Time (Live)',
            'kasirPerformance'      => $kasirPerformance,
            'totalKasir'            => count($users),
            'totalKasirAktif'       => $totalKasirAktif,
            'totalOmsetHariIni'     => $totalOmsetHariIni,
            'totalKasLaciSemua'     => $totalKasLaciSemua,
            'totalTransaksiHariIni' => $totalTransaksiHariIni,
        ];

        return view('dashboard/live_kasir', $data);
    }
}
