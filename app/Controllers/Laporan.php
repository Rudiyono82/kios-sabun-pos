<?php

namespace App\Controllers;

use App\Models\PenjualanModel;
use App\Models\KeuanganModel;

class Laporan extends BaseController
{
    public function harian()
    {
        $db = \Config\Database::connect();
        $tgl = $this->request->getGet('tanggal') ?? date('Y-m-d');

        $isAdmin = (session()->get('role') === 'admin');
        $userCabangId = (int)(session()->get('id_cabang') ?: 1);
        $filterCabang = $this->request->getGet('id_cabang');

        if ($filterCabang === null) {
            $filterCabang = $userCabangId;
        }

        $pBuilder = $db->table('penjualan')->where("DATE(tanggal)", $tgl);
        $kBuilder = $db->table('data_keuangan')->where("DATE(tanggal)", $tgl);

        if (!$isAdmin) {
            $pBuilder->where('id_cabang', $userCabangId);
            $kBuilder->where('id_cabang', $userCabangId);
        } else {
            if ($filterCabang !== 'semua' && !empty($filterCabang)) {
                $pBuilder->where('id_cabang', (int)$filterCabang);
                $kBuilder->where('id_cabang', (int)$filterCabang);
            }
        }

        $penjualan = $pBuilder->orderBy('id', 'DESC')->get()->getResultArray();
        $keuangan = $kBuilder->orderBy('id', 'ASC')->get()->getResultArray();

        $profil = $db->table('profil_toko')->get()->getRowArray();
        $cabangList = $isAdmin ? $db->table('cabang')->where('status', 'Aktif')->orderBy('id', 'ASC')->get()->getResultArray() : [];

        // Rekapitulasi
        $totalOmzet = 0;
        $totalTunai = 0;
        $totalQris = 0;
        $totalTransfer = 0;
        $realTotalProfit = 0;
        $totalQty = 0;
        $totalJerigenTukar = 0;

        foreach ($penjualan as &$p) {
            $gt = (float) $p['grand_total'];
            $totalOmzet += $gt;
            $totalQty += (float) $p['total_qty'];
            $totalJerigenTukar += (float) $p['potongan_tukar_jerigen'];
            $realTotalProfit += (float) ($p['total_profit'] ?? 0);

            $metode = strtolower(trim($p['metode_bayar'] ?? 'cash'));
            if (str_contains($metode, 'qris')) {
                $totalQris += $gt;
            } elseif (str_contains($metode, 'trf') || str_contains($metode, 'transfer')) {
                $totalTransfer += $gt;
            } else {
                $totalTunai += $gt;
            }

            if (!$isAdmin) {
                // Keamanan Finansial: Hapus data profit transaksi dari sisi kasir
                unset($p['total_profit']);
            }
        }
        unset($p);

        $kasAwal = 0;
        $pengeluaran = 0;
        $filteredKeuangan = [];
        foreach ($keuangan as $k) {
            $nama = strtolower($k['nama_keuangan'] ?? '');
            if (!$isAdmin && (strpos($nama, 'profit') !== false || strpos($nama, 'laba') !== false)) {
                continue;
            }
            if (strpos($nama, 'total omzet') !== false || strpos($nama, 'total profit') !== false) {
                continue;
            }
            // Abaikan pencatatan non-tunai laci dari sistem lama (seperti QRIS / TRANSFER BANK di data_keuangan)
            if (in_array(strtoupper(trim($k['nama_keuangan'] ?? '')), ['QRIS', 'TRANSFER BANK', 'TRANSFER', 'DEBIT EDC BCA', 'EDC'])) {
                continue;
            }
            if ($k['jenis_keuangan'] === 'Kas Awal') $kasAwal += (float) $k['total'];
            if ($k['jenis_keuangan'] === 'Pengeluaran') $pengeluaran += (float) $k['total'];
            $filteredKeuangan[] = $k;
        }
        $keuangan = $filteredKeuangan;

        // Nomor Laporan berbasis konversi Hex Profit (warisan VB6 Access agar Owner bisa membaca laba dari kode hex)
        $noLaporan = !empty($realTotalProfit) ? strtoupper(dechex((int) round($realTotalProfit))) : '0';

        $draftModel = new \App\Models\PosDraftModel();
        $targetCabangCheck = !$isAdmin ? $userCabangId : ((!empty($filterCabang) && $filterCabang !== 'semua') ? (int)$filterCabang : $userCabangId);
        $unmovedPastDrafts = $draftModel->getUnmovedPastDrafts($targetCabangCheck, date('Y-m-d'));
        $isClosedToday = $draftModel->isClosedOnDate($targetCabangCheck, $tgl);

        $data = [
            'title' => 'Laporan Harian Toko',
            'tanggal' => $tgl,
            'no_laporan' => $noLaporan,
            'penjualan' => $penjualan,
            'keuangan' => $keuangan,
            'profil' => $profil,
            'is_admin' => $isAdmin,
            'user_cabang_id' => $userCabangId,
            'filter_cabang' => $filterCabang,
            'cabang_list' => $cabangList,
            'unmoved_past_drafts' => $unmovedPastDrafts,
            'is_closed_today' => $isClosedToday,
            'rekap' => [
                'omzet' => $totalOmzet,
                'omzet_tunai' => $totalTunai,
                'omzet_qris' => $totalQris,
                'omzet_transfer' => $totalTransfer,
                'profit' => $isAdmin ? $realTotalProfit : 0,
                'no_laporan' => $noLaporan,
                'qty' => $totalQty,
                'tukar_jerigen' => $totalJerigenTukar,
                'kas_awal' => $kasAwal,
                'pengeluaran' => $pengeluaran,
                'kas_akhir' => $kasAwal + $totalTunai - $pengeluaran,
            ]
        ];

        return view('laporan/harian', $data);
    }

    public function cetakStrukHarian()
    {
        $db = \Config\Database::connect();
        $tgl = $this->request->getGet('tanggal') ?? date('Y-m-d');

        $isAdmin = (session()->get('role') === 'admin');
        $userCabangId = (int)(session()->get('id_cabang') ?: 1);
        $filterCabang = $this->request->getGet('id_cabang');

        $targetCabangId = !$isAdmin ? $userCabangId : (!empty($filterCabang) && $filterCabang !== 'semua' ? (int)$filterCabang : $userCabangId);

        // Profil Toko & Cabang
        $profil = $db->table('profil_toko')->get()->getRowArray() ?? [];
        $cabangInfo = $db->table('cabang')->where('id', $targetCabangId)->get()->getRowArray();
        if ($cabangInfo) {
            $profil['nama_toko'] = $cabangInfo['nama_cabang'];
            if (!empty($cabangInfo['alamat'])) {
                $profil['alamat'] = $cabangInfo['alamat'];
            }
            $cabangTelp = trim((string)($cabangInfo['telepon'] ?? ''));
            if (empty($cabangTelp) || strpos($cabangTelp, '1115') !== false || strpos($cabangTelp, '9298') !== false) {
                $cabangTelp = '0857-7748-8367';
            }
            $profil['telepon'] = $cabangTelp;
        }

        // Validasi SOP Closing: Jika ingin mencetak laporan harian HARI INI, cek apakah masih ada Draft kemarin yang belum dipindahkan
        $draftModel = new \App\Models\PosDraftModel();
        $isToday = ($tgl === date('Y-m-d'));
        if ($isToday) {
            $unmovedPastDrafts = $draftModel->getUnmovedPastDrafts($targetCabangId, $tgl);
            if (!empty($unmovedPastDrafts)) {
                return view('laporan/closing_blocked', [
                    'tanggal'       => $tgl,
                    'cabang'        => $profil['nama_toko'] ?? 'KSP Metland Cileungsi',
                    'drafts'        => $unmovedPastDrafts,
                    'total_draft'   => count($unmovedPastDrafts),
                    'total_nominal' => array_sum(array_map(fn($d) => (float) ($d['grand_total'] ?? 0), $unmovedPastDrafts)),
                ]);
            }
        }

        // Data Penjualan Hari Terpilih Terisolasi Cabang
        $pBuilder = $db->table('penjualan')->where("DATE(tanggal)", $tgl);
        $kBuilder = $db->table('data_keuangan')->where("DATE(tanggal)", $tgl);

        if (!$isAdmin || (!empty($filterCabang) && $filterCabang !== 'semua')) {
            $pBuilder->where('id_cabang', $targetCabangId);
            $kBuilder->where('id_cabang', $targetCabangId);
        }

        $penjualan = $pBuilder->orderBy('id', 'ASC')->get()->getResultArray();

        $totalTransaksi = count($penjualan);
        $totalQty = 0;
        $totalOmzet = 0;
        $totalTunai = 0;
        $totalQris = 0;
        $totalTransfer = 0;
        $totalDiskon = 0;
        $totalTukarJerigen = 0;
        $totalVoucher = 0;
        $totalProfit = 0;

        foreach ($penjualan as $p) {
            $grandTotal = (float) $p['grand_total'];
            $totalOmzet += $grandTotal;
            $totalQty += (float) $p['total_qty'];
            $totalProfit += (float) ($p['total_profit'] ?? 0);
            $totalTukarJerigen += (float) ($p['potongan_tukar_jerigen'] ?? 0);
            $totalVoucher += (float) ($p['potongan_voucher'] ?? 0);
            $totalDiskon += (float) ($p['diskon'] ?? 0);

            $metode = strtolower(trim($p['metode_bayar'] ?? 'cash'));
            if (str_contains($metode, 'qris')) {
                $totalQris += $grandTotal;
            } elseif (str_contains($metode, 'trf') || str_contains($metode, 'transfer')) {
                $totalTransfer += $grandTotal;
            } else {
                $totalTunai += $grandTotal;
            }
        }

        // Data Keuangan (Kas Awal, Pengeluaran, Kas Masuk Lain) Terisolasi Cabang
        $keuangan = $kBuilder->orderBy('id', 'ASC')->get()->getResultArray();

        $kasAwal = 0;
        $tglKasAwal = null;
        $pemasukanLain = 0;
        $listPemasukanLain = [];
        $totalPengeluaran = 0;
        $listPengeluaran = [];

        foreach ($keuangan as $k) {
            $jenis = trim($k['jenis_keuangan'] ?? '');
            $nama = trim($k['nama_keuangan'] ?? '');
            $total = (float) $k['total'];

            if ($jenis === 'Kas Awal' || (stripos($nama, 'KAS') !== false && $jenis === 'Pemasukan' && stripos($nama, 'Penjualan') === false)) {
                $kasAwal += $total;
                if (!$tglKasAwal) $tglKasAwal = $k['tanggal'];
            } elseif ($jenis === 'Pemasukan') {
                // Jangan hitung ulang jika ini adalah rekapan otomatis omzet, profit, atau penjualan dari sistem lama (VB6)
                $isSynthetic = (
                    stripos($nama, 'Penjualan') !== false ||
                    stripos($nama, 'Omzet') !== false ||
                    stripos($nama, 'Profit') !== false ||
                    stripos($nama, 'Laba') !== false ||
                    stripos($nama, 'Kas Awal') !== false ||
                    stripos($nama, 'Modal Awal') !== false
                );
                if (!$isSynthetic) {
                    $pemasukanLain += $total;
                    $listPemasukanLain[] = [
                        'nama' => $nama,
                        'total' => $total,
                        'jam' => date('H:i', strtotime($k['tanggal']))
                    ];
                }
            } elseif ($jenis === 'Pengeluaran') {
                // Abaikan jika ini hanya pencatatan non-tunai laci dari sistem lama (QRIS / Transfer BANK) yang bukan pengeluaran kas riil
                if (in_array(strtoupper(trim($nama)), ['QRIS', 'TRANSFER BANK', 'TRANSFER', 'DEBIT EDC BCA', 'EDC'])) {
                    continue;
                }
                $totalPengeluaran += $total;
                $listPengeluaran[] = [
                    'nama' => $nama,
                    'total' => $total,
                    'jam' => date('H:i', strtotime($k['tanggal']))
                ];
            }
        }

        // Rekapitulasi Kas Fisik Laci (Cash on Hand)
        $fisikKasLaci = $kasAwal + $totalTunai + $pemasukanLain - $totalPengeluaran;

        $kasirName = session()->get('nama_user') ?: session()->get('kode_user') ?: 'Kasir';
        $userRole = strtolower(trim((string)(session()->get('role') ?: 'kasir')));
        $isAdminRole = ($userRole === 'admin');

        // Nomor Laporan berbasis konversi Hex Profit (warisan VB6 Access agar Owner bisa membaca laba dari kertas struk kasir)
        $noLaporan = !empty($totalProfit) ? strtoupper(dechex((int) round($totalProfit))) : '0';

        if ($isAdminRole) {
            $profitAsli = $totalProfit;
        } else {
            $profitAsli = 0;
            $totalProfit = 0;
            foreach ($penjualan as &$pj) {
                unset($pj['total_profit']);
            }
            unset($pj);
        }

        $data = [
            'profil' => $profil,
            'tanggal' => $tgl,
            'waktu_cetak' => date('d/m/Y H:i:s'),
            'kasir' => $kasirName,
            'role' => $userRole,
            'no_laporan' => $noLaporan,
            'total_transaksi' => $totalTransaksi,
            'total_qty' => $totalQty,
            'total_omzet' => $totalOmzet,
            'total_tunai' => $totalTunai,
            'total_qris' => $totalQris,
            'total_transfer' => $totalTransfer,
            'total_diskon' => $totalDiskon,
            'total_tukar_jerigen' => $totalTukarJerigen,
            'total_voucher' => $totalVoucher,
            'total_profit' => $totalProfit,
            'profit_asli' => $profitAsli,
            'kas_awal' => $kasAwal,
            'tgl_kas_awal' => $tglKasAwal,
            'pemasukan_lain' => $pemasukanLain,
            'list_pemasukan_lain' => $listPemasukanLain,
            'total_pengeluaran' => $totalPengeluaran,
            'list_pengeluaran' => $listPengeluaran,
            'fisik_kas_laci' => $fisikKasLaci,
            'penjualan' => $penjualan,
            'is_today' => $isToday,
            'target_cabang_id' => $targetCabangId,
            'is_closed_today' => $draftModel->isClosedOnDate($targetCabangId, $tgl),
        ];

        return view('laporan/struk_harian', $data);
    }

    public function markClosing()
    {
        $rawBody = trim((string) $this->request->getBody());
        $payload = $this->request->getPost();
        if (empty($payload) && $rawBody !== '') {
            $decoded = json_decode($rawBody, true);
            if (is_array($decoded)) {
                $payload = $decoded;
            }
        }

        $today = date('Y-m-d');
        $tgl = trim((string) ($payload['tanggal'] ?? $today));
        if ($tgl !== $today) {
            return $this->response->setJSON([
                'status'    => 'ignored',
                'is_closed' => false,
                'message'   => 'Hanya pencetakan laporan hari ini yang memicu Closing Transaction.'
            ]);
        }

        $isAdmin = (session()->get('role') === 'admin');
        $userCabangId = (int) (session()->get('id_cabang') ?: 1);
        $reqCabangId = (int) ($payload['id_cabang'] ?? $userCabangId);
        $targetCabangId = $isAdmin && $reqCabangId > 0 ? $reqCabangId : $userCabangId;

        $draftModel = new \App\Models\PosDraftModel();
        $unmovedPastDrafts = $draftModel->getUnmovedPastDrafts($targetCabangId, $today);
        if (!empty($unmovedPastDrafts)) {
            return $this->response->setStatusCode(400)->setJSON([
                'status'  => 'error',
                'blocked' => true,
                'message' => 'Tidak dapat closing! Masih ada ' . count($unmovedPastDrafts) . ' data Draft POS dari hari sebelumnya yang belum dipindahkan ke POS hari ini.'
            ]);
        }

        $alreadyClosed = $draftModel->isClosedOnDate($targetCabangId, $today);
        $closing = $draftModel->markClosing($targetCabangId, $today, [
            'kode_user'          => session()->get('kode_user') ?? 'KASIR',
            'nama_user'          => session()->get('nama_user') ?? 'Kasir',
            'no_laporan'         => $payload['no_laporan'] ?? null,
            'snapshot_omzet'     => (float) ($payload['snapshot_omzet'] ?? 0),
            'snapshot_transaksi' => (int) ($payload['snapshot_transaksi'] ?? 0),
        ]);

        if (!$alreadyClosed) {
            \App\Models\AuditLogModel::log(
                'CLOSING_HARIAN',
                'LAPORAN',
                "Kasir mencetak Struk Rekap Harian ({$today}) — Status POS otomatis berpindah ke CLOSED TRANSACTION (Mode Draft Hari Esok).",
                null,
                [
                    'tanggal'            => $today,
                    'no_laporan'         => $closing['no_laporan'] ?? null,
                    'snapshot_omzet'     => (float) ($closing['snapshot_omzet'] ?? 0),
                    'snapshot_transaksi' => (int) ($closing['snapshot_transaksi'] ?? 0),
                ],
                $targetCabangId
            );
        }

        return $this->response->setJSON([
            'status'     => 'success',
            'is_closed'  => true,
            'already'    => $alreadyClosed,
            'closed_at'  => $closing['closed_at'] ?? date('Y-m-d H:i:s'),
            'message'    => 'Closing Transaction berhasil dicatat. Transaksi POS baru hari ini akan masuk sebagai Draft untuk hari esok.'
        ]);
    }

    public function kartuStok()
    {
        if (!\App\Libraries\KasirAccess::can('menu_kartu_stok')) {
            return redirect()->to('/dashboard')->with('error', 'Akses ditolak: Anda tidak memiliki izin untuk membuka Kartu Stok & Mutasi Barang.');
        }

        $db = \Config\Database::connect();
        $idBarang = trim((string)($this->request->getGet('id_barang') ?? ''));
        $bulan = (int)($this->request->getGet('bulan') ?: date('n'));
        $tahun = (int)($this->request->getGet('tahun') ?: date('Y'));

        if ($bulan < 1 || $bulan > 12) {
            $bulan = (int)date('n');
        }
        if ($tahun < 2000 || $tahun > ((int)date('Y') + 2)) {
            $tahun = (int)date('Y');
        }

        // Daftar barang lengkap untuk popup lookup barang (seperti POS)
        $barangs = $db->table('barang b')
            ->select('b.id_barang, b.barcode, b.nama_barang, b.satuan, b.stok, b.min_stok, b.status, b.gambar, k.nama_kategori')
            ->join('kategori k', 'k.id = b.kategori_id', 'left')
            ->orderBy('b.nama_barang', 'ASC')
            ->get()
            ->getResultArray();

        $startDate = sprintf('%04d-%02d-01 00:00:00', $tahun, $bulan);
        $endDate   = date('Y-m-t 23:59:59', strtotime($startDate));
        $prevMonthEnd = date('Y-m-d', strtotime('-1 day', strtotime($startDate)));

        if ($idBarang === '') {
            return view('laporan/kartu_stok', [
                'title'          => 'Kartu Stok & Audit Mutasi',
                'barangs'        => $barangs,
                'barangInfo'     => null,
                'selectedBarang' => '',
                'mutasi'         => [],
                'bulan'          => $bulan,
                'tahun'          => $tahun,
                'saldoAwal'      => 0.0,
                'prevMonthEnd'   => $prevMonthEnd,
                'totalMasuk'     => 0.0,
                'totalKeluar'    => 0.0,
                'sisaAkhir'      => 0.0,
            ]);
        }

        $barangInfo = $db->table('barang b')
            ->select('b.*, k.nama_kategori')
            ->join('kategori k', 'k.id = b.kategori_id', 'left')
            ->where('b.id_barang', $idBarang)
            ->get()
            ->getRowArray();

        // Kumpulkan semua mutasi asli dari pembelian, penjualan, dan penyesuaian non-duplikat di kartu_stok
        $allMovements = [];
        $seenRefs = [];

        // 1. Pembelian (MASUK)
        $pembelianRows = $db->table('pembelian_detail pd')
            ->select('p.tanggal, pd.no_beli, pd.qty, p.nama_supplier, p.catatan')
            ->join('pembelian p', 'p.no_beli = pd.no_beli', 'inner')
            ->where('pd.id_barang', $idBarang)
            ->get()
            ->getResultArray();

        foreach ($pembelianRows as $pr) {
            $ref = (string)($pr['no_beli'] ?? '');
            $seenRefs[$ref] = true;
            $ket = 'Pembelian dari Supplier ' . ($pr['nama_supplier'] ?: '-');
            if (!empty($pr['catatan'])) {
                $ket .= ' | ' . $pr['catatan'];
            }
            $allMovements[] = [
                'tanggal'      => $pr['tanggal'],
                'tipe'         => 'MASUK',
                'no_referensi' => $ref,
                'masuk'        => (float)$pr['qty'],
                'keluar'       => 0.0,
                'keterangan'   => $ket,
                'sort_order'   => 1,
            ];
        }

        // 2. Penjualan (KELUAR)
        $penjualanRows = $db->table('penjualan_detail pjd')
            ->select('pj.tanggal, pjd.no_faktur, pjd.qty, pj.metode_bayar, pj.kode_member, pj.catatan')
            ->join('penjualan pj', 'pj.no_faktur = pjd.no_faktur', 'inner')
            ->where('pjd.id_barang', $idBarang)
            ->get()
            ->getResultArray();

        foreach ($penjualanRows as $jr) {
            $ref = (string)($jr['no_faktur'] ?? '');
            $seenRefs[$ref] = true;
            $ketParts = [];
            if (!empty($jr['metode_bayar'])) {
                $ketParts[] = $jr['metode_bayar'];
            }
            if (!empty($jr['kode_member'])) {
                $ketParts[] = 'Kode Member: ' . $jr['kode_member'];
            }
            if (!empty($jr['catatan']) && strcasecmp(trim((string)$jr['catatan']), trim((string)($jr['metode_bayar'] ?? ''))) !== 0) {
                $ketParts[] = $jr['catatan'];
            }
            $allMovements[] = [
                'tanggal'      => $jr['tanggal'],
                'tipe'         => 'KELUAR',
                'no_referensi' => $ref,
                'masuk'        => 0.0,
                'keluar'       => (float)$jr['qty'],
                'keterangan'   => !empty($ketParts) ? implode(' | ', $ketParts) : 'Penjualan',
                'sort_order'   => 2,
            ];
        }

        // 3. Penyesuaian / STO / Retur / Transfer / Produksi dari tabel kartu_stok (tanpa menduplikasi pembelian/penjualan)
        $ksRows = $db->table('kartu_stok')
            ->select('id, tanggal, tipe, no_referensi, masuk, keluar, keterangan')
            ->where('id_barang', $idBarang)
            ->get()
            ->getResultArray();

        foreach ($ksRows as $kr) {
            $ref = (string)($kr['no_referensi'] ?? '');
            if ($ref !== '' && isset($seenRefs[$ref])) {
                continue;
            }
            $allMovements[] = [
                'tanggal'      => $kr['tanggal'],
                'tipe'         => $kr['tipe'] ?: 'PENYESUAIAN',
                'no_referensi' => $ref,
                'masuk'        => (float)($kr['masuk'] ?? 0),
                'keluar'       => (float)($kr['keluar'] ?? 0),
                'keterangan'   => $kr['keterangan'] ?: '-',
                'sort_order'   => 3,
            ];
        }

        // Urutkan kronologis dari transaksi paling awal
        usort($allMovements, static function (array $a, array $b): int {
            $cmp = strcmp((string)$a['tanggal'], (string)$b['tanggal']);
            if ($cmp !== 0) {
                return $cmp;
            }
            if ($a['sort_order'] !== $b['sort_order']) {
                return $a['sort_order'] <=> $b['sort_order'];
            }
            return strcmp((string)$a['no_referensi'], (string)$b['no_referensi']);
        });

        // Hitung saldo berjalan: saldo awal sebelum bulan terpilih + mutasi dalam bulan terpilih
        $runningBalance = 0.0;
        $saldoAwal = 0.0;
        $totalMasuk = 0.0;
        $totalKeluar = 0.0;
        $mutasi = [];

        foreach ($allMovements as $mv) {
            if ($mv['tanggal'] < $startDate) {
                $runningBalance += ($mv['masuk'] - $mv['keluar']);
                $saldoAwal = $runningBalance;
                continue;
            }
            if ($mv['tanggal'] > $endDate) {
                break;
            }
            $runningBalance += ($mv['masuk'] - $mv['keluar']);
            $totalMasuk += $mv['masuk'];
            $totalKeluar += $mv['keluar'];
            $mv['sisa'] = $runningBalance;
            $mutasi[] = $mv;
        }

        $sisaAkhir = $runningBalance;

        $data = [
            'title'          => 'Kartu Stok: ' . ($barangInfo['nama_barang'] ?? $idBarang),
            'mode'           => 'detail',
            'barangs'        => $barangs,
            'barangInfo'     => $barangInfo,
            'selectedBarang' => $idBarang,
            'mutasi'         => $mutasi,
            'bulan'          => $bulan,
            'tahun'          => $tahun,
            'saldoAwal'      => $saldoAwal,
            'prevMonthEnd'   => $prevMonthEnd,
            'totalMasuk'     => $totalMasuk,
            'totalKeluar'    => $totalKeluar,
            'sisaAkhir'      => $sisaAkhir,
        ];

        return view('laporan/kartu_stok', $data);
    }

    public function stokOpname()
    {
        if (session()->get('role') !== 'admin') {
            return redirect()->to('/dashboard')->with('error', 'Akses ditolak: Laporan valuasi aset toko & STO hanya dapat diakses oleh Admin.');
        }

        $db = \Config\Database::connect();

        $tipePeriode = $this->request->getGet('tipe_periode') ?? 'bulan';
        $bulanParam = $this->request->getGet('bulan') ?? date('Y-m');
        $tglAwalParam = $this->request->getGet('tgl_awal') ?? date('Y-m-01');
        $tglAkhirParam = $this->request->getGet('tgl_akhir') ?? date('Y-m-d');
        $filterSelisih = $this->request->getGet('filter_selisih') ?? 'semua';

        // Tentukan range tanggal awal dan akhir
        if ($tipePeriode === 'rentang') {
            $startDate = $tglAwalParam . ' 00:00:00';
            $endDate = $tglAkhirParam . ' 23:59:59';
            $periodeLabel = date('d/m/Y', strtotime($tglAwalParam)) . ' s/d ' . date('d/m/Y', strtotime($tglAkhirParam));
        } else {
            $startDate = date('Y-m-01 00:00:00', strtotime($bulanParam . '-01'));
            $endDate = date('Y-m-t 23:59:59', strtotime($bulanParam . '-01'));
            
            $namaBulan = [
                '01' => 'Januari', '02' => 'Februari', '03' => 'Maret',
                '04' => 'April', '05' => 'Mei', '06' => 'Juni',
                '07' => 'Juli', '08' => 'Agustus', '09' => 'September',
                '10' => 'Oktober', '11' => 'November', '12' => 'Desember'
            ];
            $parts = explode('-', $bulanParam);
            $thn = $parts[0] ?? date('Y');
            $bln = $parts[1] ?? date('m');
            $periodeLabel = 'Bulan ' . ($namaBulan[$bln] ?? $bln) . ' ' . $thn;
        }

        // 1. Profil Toko
        $profil = $db->table('profil_toko')->get()->getRowArray() ?? [];

        // 2. Valuasi Nilai Total Aset Inventaris Toko Saat Ini (Modal HPP & Omzet)
        $asetSummary = $db->table('barang')
            ->select('COUNT(*) as total_sku, 
                      SUM(stok) as total_unit, 
                      SUM(stok * harga_beli) as total_hpp, 
                      SUM(stok * harga_jual) as total_jual')
            ->get()->getRowArray() ?? [];

        $totalSku = (int) ($asetSummary['total_sku'] ?? 0);
        $totalUnit = (float) ($asetSummary['total_unit'] ?? 0);
        $totalHpp = (float) ($asetSummary['total_hpp'] ?? 0);
        $totalJual = (float) ($asetSummary['total_jual'] ?? 0);
        $potensiMargin = $totalJual - $totalHpp;
        $persenMargin = $totalJual > 0 ? ($potensiMargin / $totalJual) * 100 : 0;

        // 3. Breakdown Aset per Kategori Barang
        $kategoriAset = $db->table('barang b')
            ->select("COALESCE(k.nama_kategori, 'Tanpa Kategori') as nama_kategori,
                      COUNT(b.id_barang) as total_sku,
                      SUM(b.stok) as total_unit,
                      SUM(b.stok * b.harga_beli) as total_hpp,
                      SUM(b.stok * b.harga_jual) as total_jual")
            ->join('kategori k', 'k.id = b.kategori_id', 'left')
            ->groupBy('b.kategori_id, k.nama_kategori')
            ->orderBy('total_hpp', 'DESC')
            ->get()->getResultArray();

        // 4. Daftar Sesi Stok Opname pada Periode Terpilih
        $sesiSto = $db->table('stok_opname')
            ->where('tanggal >=', $startDate)
            ->where('tanggal <=', $endDate)
            ->orderBy('tanggal', 'DESC')
            ->get()->getResultArray();

        // 5. Audit Selisih Barang (Shrinkage & Cash Flow Discrepancy)
        $detailBuilder = $db->table('stok_opname_detail sod')
            ->select("sod.*, 
                      so.tanggal as tgl_sto, 
                      so.status as status_sto, 
                      so.nama_petugas, 
                      b.harga_jual, 
                      b.barcode, 
                      COALESCE(k.nama_kategori, 'Tanpa Kategori') as nama_kategori")
            ->join('stok_opname so', 'so.no_sto = sod.no_sto', 'inner')
            ->join('barang b', 'b.id_barang = sod.id_barang', 'left')
            ->join('kategori k', 'k.id = b.kategori_id', 'left')
            ->where('so.tanggal >=', $startDate)
            ->where('so.tanggal <=', $endDate);

        $allItems = $detailBuilder->orderBy('sod.id', 'DESC')->get()->getResultArray();

        // Agregasi Dampak Selisih STO terhadap Cash Flow & Laba-Rugi
        $totalItemDihitung = count($allItems);
        $countCocok = 0;
        $countMinus = 0;
        $countPlus = 0;
        $unitMinus = 0;
        $unitPlus = 0;
        $rugiShrinkageHpp = 0; // Total Kebocoran Kas / Kerugian Barang Hilang
        $surplusHpp = 0;        // Total Penambahan Aset Tak Tercatat
        $filteredItems = [];

        foreach ($allItems as $item) {
            $selisih = (float) $item['selisih'];
            $nilaiSelisih = (float) $item['nilai_selisih'];

            if ($selisih < 0) {
                $countMinus++;
                $unitMinus += abs($selisih);
                $rugiShrinkageHpp += abs($nilaiSelisih);
            } elseif ($selisih > 0) {
                $countPlus++;
                $unitPlus += $selisih;
                $surplusHpp += $nilaiSelisih;
            } else {
                $countCocok++;
            }

            // Terapkan filter selisih untuk tampilan tabel rincian
            if ($filterSelisih === 'minus' && $selisih >= 0) continue;
            if ($filterSelisih === 'plus' && $selisih <= 0) continue;
            if ($filterSelisih === 'cocok' && $selisih != 0) continue;
            if ($filterSelisih === 'selisih' && $selisih == 0) continue;

            $filteredItems[] = $item;
        }

        $netDiscrepancy = $surplusHpp - $rugiShrinkageHpp;
        $akurasiSto = $totalItemDihitung > 0 ? ($countCocok / $totalItemDihitung) * 100 : 100;

        $data = [
            'title' => 'Laporan Aset Toko & Audit Stok Opname',
            'tipe_periode' => $tipePeriode,
            'bulan' => $bulanParam,
            'tgl_awal' => $tglAwalParam,
            'tgl_akhir' => $tglAkhirParam,
            'periode_label' => $periodeLabel,
            'filter_selisih' => $filterSelisih,
            'profil' => $profil,
            'aset' => [
                'total_sku' => $totalSku,
                'total_unit' => $totalUnit,
                'total_hpp' => $totalHpp,
                'total_jual' => $totalJual,
                'potensi_margin' => $potensiMargin,
                'persen_margin' => $persenMargin,
            ],
            'kategori_aset' => $kategoriAset,
            'sesi_sto' => $sesiSto,
            'audit' => [
                'total_sesi' => count($sesiSto),
                'total_dihitung' => $totalItemDihitung,
                'count_cocok' => $countCocok,
                'count_minus' => $countMinus,
                'count_plus' => $countPlus,
                'unit_minus' => $unitMinus,
                'unit_plus' => $unitPlus,
                'rugi_shrinkage_hpp' => $rugiShrinkageHpp,
                'surplus_hpp' => $surplusHpp,
                'net_discrepancy' => $netDiscrepancy,
                'akurasi' => $akurasiSto,
            ],
            'detail_items' => $filteredItems,
        ];

        return view('laporan/stok_opname', $data);
    }

    // =========================================================================
    // 5. LAPORAN MASTER BARANG (FILTER, PREVIEW, CETAK/PDF & EXCEL)
    // =========================================================================
    public function barang()
    {
        $db = \Config\Database::connect();
        
        $kategoriId = $this->request->getGet('kategori_id') ?? '';
        $satuan     = $this->request->getGet('satuan') ?? '';
        $status     = $this->request->getGet('status') ?? 'Aktif';
        $mode       = $this->request->getGet('mode') ?? 'eksternal'; // 'eksternal' (orang luar) atau 'internal' (lengkap)
        $q          = trim($this->request->getGet('q') ?? '');

        $builder = $db->table('barang b')
            ->select('b.*, k.nama_kategori')
            ->join('kategori k', 'k.id = b.kategori_id', 'left');

        if (!empty($kategoriId) && $kategoriId !== 'semua') {
            $builder->where('b.kategori_id', $kategoriId);
        }

        if (!empty($satuan) && $satuan !== 'semua') {
            $builder->where('b.satuan', $satuan);
        }

        if (!empty($status) && $status !== 'semua') {
            $builder->where('b.status', $status);
        }

        if (!empty($q)) {
            $builder->groupStart()
                ->like('b.nama_barang', $q)
                ->orLike('b.id_barang', $q)
                ->orLike('b.barcode', $q)
                ->groupEnd();
        }

        // Diurutkan sesuai abjad nama barang (A-Z)
        $builder->orderBy('b.nama_barang', 'ASC');

        $barangList = $builder->get()->getResultArray();

        $kategoriList = $db->table('kategori')->orderBy('nama_kategori', 'ASC')->get()->getResultArray();
        $satuanList   = $db->table('satuan')->orderBy('nama_satuan', 'ASC')->get()->getResultArray();
        $profil       = $db->table('profil_toko')->get()->getRowArray() ?? [];

        $data = [
            'title'         => 'Laporan Katalog & Harga Barang',
            'barang_list'   => $barangList,
            'kategori_list' => $kategoriList,
            'satuan_list'   => $satuanList,
            'kategori_id'   => $kategoriId,
            'satuan'        => $satuan,
            'status'        => $status,
            'mode'          => $mode,
            'q'             => $q,
            'profil'        => $profil
        ];

        return view('laporan/barang', $data);
    }

    public function cetakBarang()
    {
        $db = \Config\Database::connect();
        
        $kategoriId = $this->request->getGet('kategori_id') ?? '';
        $satuan     = $this->request->getGet('satuan') ?? '';
        $status     = $this->request->getGet('status') ?? 'Aktif';
        $mode       = $this->request->getGet('mode') ?? 'eksternal';
        $q          = trim($this->request->getGet('q') ?? '');

        $builder = $db->table('barang b')
            ->select('b.*, k.nama_kategori')
            ->join('kategori k', 'k.id = b.kategori_id', 'left');

        if (!empty($kategoriId) && $kategoriId !== 'semua') {
            $builder->where('b.kategori_id', $kategoriId);
        }

        if (!empty($satuan) && $satuan !== 'semua') {
            $builder->where('b.satuan', $satuan);
        }

        if (!empty($status) && $status !== 'semua') {
            $builder->where('b.status', $status);
        }

        if (!empty($q)) {
            $builder->groupStart()
                ->like('b.nama_barang', $q)
                ->orLike('b.id_barang', $q)
                ->orLike('b.barcode', $q)
                ->groupEnd();
        }

        $builder->orderBy('b.nama_barang', 'ASC');
        $barangList = $builder->get()->getResultArray();

        $profil = $db->table('profil_toko')->get()->getRowArray() ?? [];

        $kategoriNama = 'Semua Kategori';
        if (!empty($kategoriId) && $kategoriId !== 'semua') {
            $kat = $db->table('kategori')->where('id', $kategoriId)->get()->getRowArray();
            if ($kat) $kategoriNama = $kat['nama_kategori'];
        }

        $data = [
            'title'         => ($mode === 'eksternal' ? 'Daftar Harga & Katalog Produk (Pricelist)' : 'Laporan Master Data Barang Lengkap'),
            'barang_list'   => $barangList,
            'kategori_id'   => $kategoriId,
            'kategori_nama' => $kategoriNama,
            'satuan'        => $satuan,
            'status'        => $status,
            'mode'          => $mode,
            'q'             => $q,
            'profil'        => $profil
        ];

        return view('laporan/cetak_barang', $data);
    }

    public function excelBarang()
    {
        $db = \Config\Database::connect();
        
        $kategoriId = $this->request->getGet('kategori_id') ?? '';
        $satuan     = $this->request->getGet('satuan') ?? '';
        $status     = $this->request->getGet('status') ?? 'Aktif';
        $mode       = $this->request->getGet('mode') ?? 'eksternal';
        $q          = trim($this->request->getGet('q') ?? '');

        $builder = $db->table('barang b')
            ->select('b.*, k.nama_kategori')
            ->join('kategori k', 'k.id = b.kategori_id', 'left');

        if (!empty($kategoriId) && $kategoriId !== 'semua') {
            $builder->where('b.kategori_id', $kategoriId);
        }

        if (!empty($satuan) && $satuan !== 'semua') {
            $builder->where('b.satuan', $satuan);
        }

        if (!empty($status) && $status !== 'semua') {
            $builder->where('b.status', $status);
        }

        if (!empty($q)) {
            $builder->groupStart()
                ->like('b.nama_barang', $q)
                ->orLike('b.id_barang', $q)
                ->orLike('b.barcode', $q)
                ->groupEnd();
        }

        $builder->orderBy('b.nama_barang', 'ASC');
        $barangList = $builder->get()->getResultArray();

        $profil = $db->table('profil_toko')->get()->getRowArray() ?? [];
        $namaToko = $profil['nama_toko'] ?? 'Kios Sabun & Parfum';

        $kategoriNama = 'Semua Kategori';
        if (!empty($kategoriId) && $kategoriId !== 'semua') {
            $kat = $db->table('kategori')->where('id', $kategoriId)->get()->getRowArray();
            if ($kat) $kategoriNama = $kat['nama_kategori'];
        }

        $filename = ($mode === 'eksternal' ? 'Pricelist_Katalog_Barang_' : 'Laporan_Master_Barang_') . date('Ymd_His') . '.xls';

        $data = [
            'nama_toko'     => $namaToko,
            'profil'        => $profil,
            'barang_list'   => $barangList,
            'mode'          => $mode,
            'kategori_nama' => $kategoriNama,
            'satuan'        => $satuan,
            'status'        => $status
        ];

        header('Content-Type: application/vnd.ms-excel; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: max-age=0');

        return view('laporan/excel_barang', $data);
    }

    // =========================================================================
    // 6. LAPORAN PENJUALAN PER PERIODE
    // =========================================================================
    public function penjualan()
    {
        $db = \Config\Database::connect();

        $tglMulai     = $this->request->getGet('tgl_mulai') ?: date('Y-m-d');
        $tglSelesai   = $this->request->getGet('tgl_selesai') ?: date('Y-m-d');
        $metodeBayar  = $this->request->getGet('metode_bayar') ?: 'semua';
        $kasir        = $this->request->getGet('kasir') ?: 'semua';
        $tipeTampilan = $this->request->getGet('tipe') ?: 'transaksi'; // 'transaksi' (per faktur) atau 'barang' (per item produk)
        $q            = trim($this->request->getGet('q') ?: '');

        $isAdmin = (session()->get('role') === 'admin');
        $userCabangId = (int)(session()->get('id_cabang') ?: 1);
        $filterCabang = $this->request->getGet('id_cabang');

        if ($filterCabang === null) {
            $filterCabang = $userCabangId;
        }

        // Daftar Kasir untuk Dropdown Filter terisolasi per cabang
        $kasirBuilder = $db->table('penjualan')
            ->select('kode_user, nama_kasir');
        if (!$isAdmin) {
            $kasirBuilder->where('id_cabang', $userCabangId);
        } elseif (!empty($filterCabang) && $filterCabang !== 'semua') {
            $kasirBuilder->where('id_cabang', (int)$filterCabang);
        }
        $kasirList = $kasirBuilder->groupBy(['kode_user', 'nama_kasir'])->get()->getResultArray();

        $profil = $db->table('profil_toko')->get()->getRowArray() ?? [];
        $cabangList = $isAdmin ? $db->table('cabang')->where('status', 'Aktif')->orderBy('id', 'ASC')->get()->getResultArray() : [];

        if ($tipeTampilan === 'barang') {
            // Rekap Penjualan Berdasarkan Produk Terjual
            $builder = $db->table('penjualan_detail pd')
                ->select('pd.id_barang, pd.nama_barang, b.satuan, b.kategori_id, k.nama_kategori,
                          SUM(pd.qty) as total_qty, 
                          SUM(pd.subtotal) as total_omzet, 
                          SUM(pd.profit) as total_profit, 
                          (SUM(pd.subtotal) / SUM(pd.qty)) as avg_harga_jual')
                ->join('penjualan p', 'p.no_faktur = pd.no_faktur', 'inner')
                ->join('barang b', 'b.id_barang = pd.id_barang', 'left')
                ->join('kategori k', 'k.id = b.kategori_id', 'left')
                ->where("DATE(p.tanggal) >=", $tglMulai)
                ->where("DATE(p.tanggal) <=", $tglSelesai);

            if (!$isAdmin) {
                $builder->where('p.id_cabang', $userCabangId);
            } elseif (!empty($filterCabang) && $filterCabang !== 'semua') {
                $builder->where('p.id_cabang', (int)$filterCabang);
            }

            if ($metodeBayar !== 'semua' && !empty($metodeBayar)) {
                $builder->where('p.metode_bayar', $metodeBayar);
            }
            if ($kasir !== 'semua' && !empty($kasir)) {
                $builder->where('p.kode_user', $kasir);
            }
            if (!empty($q)) {
                $builder->groupStart()
                    ->like('pd.nama_barang', $q)
                    ->orLike('pd.id_barang', $q)
                    ->groupEnd();
            }

            $listBarang = $builder->groupBy('pd.id_barang, pd.nama_barang, b.satuan, b.kategori_id, k.nama_kategori')
                ->orderBy('total_omzet', 'DESC')
                ->get()->getResultArray();

            $totalOmzet = 0;
            $totalQty = 0;
            $totalProfit = 0;
            foreach ($listBarang as $b) {
                $totalOmzet += (float)$b['total_omzet'];
                $totalQty += (float)$b['total_qty'];
                $totalProfit += (float)$b['total_profit'];
            }

            $data = [
                'title'         => 'Laporan Penjualan per Periode (Per Item Produk)',
                'tgl_mulai'     => $tglMulai,
                'tgl_selesai'   => $tglSelesai,
                'metode_bayar'  => $metodeBayar,
                'kasir'         => $kasir,
                'tipe'          => $tipeTampilan,
                'q'             => $q,
                'kasir_list'    => $kasirList,
                'list_barang'   => $listBarang,
                'total_omzet'   => $totalOmzet,
                'total_qty'     => $totalQty,
                'total_profit'  => $isAdmin ? $totalProfit : 0,
                'profil'        => $profil,
                'is_admin'      => $isAdmin,
                'user_cabang_id'=> $userCabangId,
                'filter_cabang' => $filterCabang,
                'cabang_list'   => $cabangList,
            ];

            return view('laporan/penjualan', $data);
        }

        // Default: Rekap Penjualan Berdasarkan Transaksi / Faktur
        $builder = $db->table('penjualan')
            ->where("DATE(tanggal) >=", $tglMulai)
            ->where("DATE(tanggal) <=", $tglSelesai);

        if (!$isAdmin) {
            $builder->where('id_cabang', $userCabangId);
        } elseif (!empty($filterCabang) && $filterCabang !== 'semua') {
            $builder->where('id_cabang', (int)$filterCabang);
        }

        if ($metodeBayar !== 'semua' && !empty($metodeBayar)) {
            $builder->where('metode_bayar', $metodeBayar);
        }
        if ($kasir !== 'semua' && !empty($kasir)) {
            $builder->where('kode_user', $kasir);
        }
        if (!empty($q)) {
            $builder->groupStart()
                ->like('no_faktur', $q)
                ->orLike('nama_kasir', $q)
                ->orLike('kode_member', $q)
                ->groupEnd();
        }

        $list = $builder->orderBy('tanggal', 'DESC')->orderBy('id', 'DESC')->get()->getResultArray();

        // Rekapitulasi Metrik
        $totalOmzet = 0;
        $totalQty = 0;
        $totalProfit = 0;
        $totalDiskon = 0;
        $totalTukarJerigen = 0;
        $totalVoucher = 0;
        $totalTunai = 0;
        $totalQris = 0;
        $totalTransfer = 0;

        foreach ($list as $p) {
            $grand = (float)$p['grand_total'];
            $totalOmzet += $grand;
            $totalQty += (float)$p['total_qty'];
            $totalProfit += (float)($p['total_profit'] ?? 0);
            $totalDiskon += (float)($p['diskon'] ?? 0);
            $totalTukarJerigen += (float)($p['potongan_tukar_jerigen'] ?? 0);
            $totalVoucher += (float)($p['potongan_voucher'] ?? 0);

            $m = strtolower(trim($p['metode_bayar'] ?? 'cash'));
            if (str_contains($m, 'qris')) {
                $totalQris += $grand;
            } elseif (str_contains($m, 'trf') || str_contains($m, 'transfer')) {
                $totalTransfer += $grand;
            } else {
                $totalTunai += $grand;
            }
        }

        $data = [
            'title'               => 'Laporan Penjualan Kasir per Periode',
            'tgl_mulai'           => $tglMulai,
            'tgl_selesai'         => $tglSelesai,
            'metode_bayar'        => $metodeBayar,
            'kasir'               => $kasir,
            'tipe'                => $tipeTampilan,
            'q'                   => $q,
            'kasir_list'          => $kasirList,
            'list'                => $list,
            'total_omzet'         => $totalOmzet,
            'total_transaksi'     => count($list),
            'total_qty'           => $totalQty,
            'total_profit'        => $isAdmin ? $totalProfit : 0,
            'total_diskon'        => $totalDiskon,
            'total_tukar_jerigen' => $totalTukarJerigen,
            'total_voucher'       => $totalVoucher,
            'total_tunai'         => $totalTunai,
            'total_qris'          => $totalQris,
            'total_transfer'      => $totalTransfer,
            'profil'              => $profil,
            'is_admin'            => $isAdmin,
            'user_cabang_id'      => $userCabangId,
            'filter_cabang'       => $filterCabang,
            'cabang_list'         => $cabangList,
        ];

        return view('laporan/penjualan', $data);
    }

    public function detailPenjualan($noFaktur)
    {
        $db = \Config\Database::connect();
        $penjualan = $db->table('penjualan')->where('no_faktur', $noFaktur)->get()->getRowArray();

        if (!$penjualan) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Faktur tidak ditemukan']);
        }

        $isAdmin = (session()->get('role') === 'admin');
        $userCabangId = (int)(session()->get('id_cabang') ?: 1);
        if (!$isAdmin && (int)($penjualan['id_cabang'] ?? 1) !== $userCabangId) {
            return $this->response->setStatusCode(403)->setJSON(['status' => 'error', 'message' => 'Akses ditolak: Faktur milik cabang lain']);
        }

        $items = $db->table('penjualan_detail pd')
            ->select('pd.*, b.satuan')
            ->join('barang b', 'b.id_barang = pd.id_barang', 'left')
            ->where('pd.no_faktur', $noFaktur)
            ->get()->getResultArray();

        return $this->response->setJSON([
            'status'    => 'success',
            'penjualan' => $penjualan,
            'items'     => $items
        ]);
    }

    public function cetakPenjualan()
    {
        $db = \Config\Database::connect();

        $tglMulai     = $this->request->getGet('tgl_mulai') ?: date('Y-m-01');
        $tglSelesai   = $this->request->getGet('tgl_selesai') ?: date('Y-m-d');
        $metodeBayar  = $this->request->getGet('metode_bayar') ?: 'semua';
        $kasir        = $this->request->getGet('kasir') ?: 'semua';
        $tipeTampilan = $this->request->getGet('tipe') ?: 'transaksi';
        $q            = trim($this->request->getGet('q') ?: '');

        $isAdmin = (session()->get('role') === 'admin');
        $userCabangId = (int)(session()->get('id_cabang') ?: 1);
        $filterCabang = $this->request->getGet('id_cabang');

        $profil = $db->table('profil_toko')->get()->getRowArray() ?? [];

        if ($tipeTampilan === 'barang') {
            $builder = $db->table('penjualan_detail pd')
                ->select('pd.id_barang, pd.nama_barang, b.satuan, k.nama_kategori,
                          SUM(pd.qty) as total_qty, 
                          SUM(pd.subtotal) as total_omzet, 
                          SUM(pd.profit) as total_profit, 
                          (SUM(pd.subtotal) / SUM(pd.qty)) as avg_harga_jual')
                ->join('penjualan p', 'p.no_faktur = pd.no_faktur', 'inner')
                ->join('barang b', 'b.id_barang = pd.id_barang', 'left')
                ->join('kategori k', 'k.id = b.kategori_id', 'left')
                ->where("DATE(p.tanggal) >=", $tglMulai)
                ->where("DATE(p.tanggal) <=", $tglSelesai);

            if (!$isAdmin) {
                $builder->where('p.id_cabang', $userCabangId);
            } elseif (!empty($filterCabang) && $filterCabang !== 'semua') {
                $builder->where('p.id_cabang', (int)$filterCabang);
            }

            if ($metodeBayar !== 'semua' && !empty($metodeBayar)) $builder->where('p.metode_bayar', $metodeBayar);
            if ($kasir !== 'semua' && !empty($kasir)) $builder->where('p.kode_user', $kasir);
            if (!empty($q)) {
                $builder->groupStart()->like('pd.nama_barang', $q)->orLike('pd.id_barang', $q)->groupEnd();
            }

            $listBarang = $builder->groupBy('pd.id_barang, pd.nama_barang, b.satuan, k.nama_kategori')
                ->orderBy('total_omzet', 'DESC')
                ->get()->getResultArray();

            $data = [
                'title'       => 'Cetak Laporan Penjualan (Per Produk)',
                'tgl_mulai'   => $tglMulai,
                'tgl_selesai' => $tglSelesai,
                'metode_bayar'=> $metodeBayar,
                'kasir'       => $kasir,
                'tipe'        => $tipeTampilan,
                'list_barang' => $listBarang,
                'profil'      => $profil,
                'is_admin'    => $isAdmin
            ];
            return view('laporan/cetak_penjualan', $data);
        }

        $builder = $db->table('penjualan')
            ->where("DATE(tanggal) >=", $tglMulai)
            ->where("DATE(tanggal) <=", $tglSelesai);

        if (!$isAdmin) {
            $builder->where('id_cabang', $userCabangId);
        } elseif (!empty($filterCabang) && $filterCabang !== 'semua') {
            $builder->where('id_cabang', (int)$filterCabang);
        }

        if ($metodeBayar !== 'semua' && !empty($metodeBayar)) $builder->where('metode_bayar', $metodeBayar);
        if ($kasir !== 'semua' && !empty($kasir)) $builder->where('kode_user', $kasir);
        if (!empty($q)) {
            $builder->groupStart()->like('no_faktur', $q)->orLike('nama_kasir', $q)->groupEnd();
        }

        $list = $builder->orderBy('tanggal', 'ASC')->get()->getResultArray();

        $data = [
            'title'       => 'Cetak Laporan Penjualan (Per Faktur)',
            'tgl_mulai'   => $tglMulai,
            'tgl_selesai' => $tglSelesai,
            'metode_bayar'=> $metodeBayar,
            'kasir'       => $kasir,
            'tipe'        => $tipeTampilan,
            'list'        => $list,
            'profil'      => $profil,
            'is_admin'    => $isAdmin
        ];
        return view('laporan/cetak_penjualan', $data);
    }

    public function excelPenjualan()
    {
        $db = \Config\Database::connect();

        $tglMulai     = $this->request->getGet('tgl_mulai') ?: date('Y-m-01');
        $tglSelesai   = $this->request->getGet('tgl_selesai') ?: date('Y-m-d');
        $metodeBayar  = $this->request->getGet('metode_bayar') ?: 'semua';
        $kasir        = $this->request->getGet('kasir') ?: 'semua';
        $tipeTampilan = $this->request->getGet('tipe') ?: 'transaksi';
        $q            = trim($this->request->getGet('q') ?: '');

        $isAdmin = (session()->get('role') === 'admin');
        $userCabangId = (int)(session()->get('id_cabang') ?: 1);
        $filterCabang = $this->request->getGet('id_cabang');

        $profil = $db->table('profil_toko')->get()->getRowArray() ?? [];
        $namaToko = $profil['nama_toko'] ?? 'Kios Sabun & Parfum';

        if ($tipeTampilan === 'barang') {
            $builder = $db->table('penjualan_detail pd')
                ->select('pd.id_barang, pd.nama_barang, b.satuan, k.nama_kategori,
                          SUM(pd.qty) as total_qty, 
                          SUM(pd.subtotal) as total_omzet, 
                          SUM(pd.profit) as total_profit, 
                          (SUM(pd.subtotal) / SUM(pd.qty)) as avg_harga_jual')
                ->join('penjualan p', 'p.no_faktur = pd.no_faktur', 'inner')
                ->join('barang b', 'b.id_barang = pd.id_barang', 'left')
                ->join('kategori k', 'k.id = b.kategori_id', 'left')
                ->where("DATE(p.tanggal) >=", $tglMulai)
                ->where("DATE(p.tanggal) <=", $tglSelesai);

            if (!$isAdmin) {
                $builder->where('p.id_cabang', $userCabangId);
            } elseif (!empty($filterCabang) && $filterCabang !== 'semua') {
                $builder->where('p.id_cabang', (int)$filterCabang);
            }

            if ($metodeBayar !== 'semua' && !empty($metodeBayar)) $builder->where('p.metode_bayar', $metodeBayar);
            if ($kasir !== 'semua' && !empty($kasir)) $builder->where('p.kode_user', $kasir);
            if (!empty($q)) {
                $builder->groupStart()->like('pd.nama_barang', $q)->orLike('pd.id_barang', $q)->groupEnd();
            }

            $listBarang = $builder->groupBy('pd.id_barang, pd.nama_barang, b.satuan, k.nama_kategori')
                ->orderBy('total_omzet', 'DESC')
                ->get()->getResultArray();

            $filename = 'Laporan_Penjualan_Produk_' . str_replace('-', '', $tglMulai) . '_' . str_replace('-', '', $tglSelesai) . '.xls';

            $data = [
                'nama_toko'   => $namaToko,
                'profil'      => $profil,
                'tgl_mulai'   => $tglMulai,
                'tgl_selesai' => $tglSelesai,
                'metode_bayar'=> $metodeBayar,
                'kasir'       => $kasir,
                'tipe'        => $tipeTampilan,
                'list_barang' => $listBarang,
                'is_admin'    => $isAdmin
            ];

            header('Content-Type: application/vnd.ms-excel; charset=utf-8');
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            header('Cache-Control: max-age=0');
            return view('laporan/excel_penjualan', $data);
        }

        $builder = $db->table('penjualan')
            ->where("DATE(tanggal) >=", $tglMulai)
            ->where("DATE(tanggal) <=", $tglSelesai);

        if (!$isAdmin) {
            $builder->where('id_cabang', $userCabangId);
        } elseif (!empty($filterCabang) && $filterCabang !== 'semua') {
            $builder->where('id_cabang', (int)$filterCabang);
        }

        if ($metodeBayar !== 'semua' && !empty($metodeBayar)) $builder->where('metode_bayar', $metodeBayar);
        if ($kasir !== 'semua' && !empty($kasir)) $builder->where('kode_user', $kasir);
        if (!empty($q)) {
            $builder->groupStart()->like('no_faktur', $q)->orLike('nama_kasir', $q)->groupEnd();
        }

        $list = $builder->orderBy('tanggal', 'ASC')->get()->getResultArray();

        $filename = 'Laporan_Penjualan_Faktur_' . str_replace('-', '', $tglMulai) . '_' . str_replace('-', '', $tglSelesai) . '.xls';

        $data = [
            'nama_toko'   => $namaToko,
            'profil'      => $profil,
            'tgl_mulai'   => $tglMulai,
            'tgl_selesai' => $tglSelesai,
            'metode_bayar'=> $metodeBayar,
            'kasir'       => $kasir,
            'tipe'        => $tipeTampilan,
            'list'        => $list,
            'is_admin'    => $isAdmin
        ];

        header('Content-Type: application/vnd.ms-excel; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: max-age=0');
        return view('laporan/excel_penjualan', $data);
    }

    // =========================================================================
    // 7. LAPORAN PEMBELIAN PER PERIODE
    // =========================================================================
    public function pembelian()
    {
        $db = \Config\Database::connect();

        $tglMulai     = $this->request->getGet('tgl_mulai') ?: date('Y-m-01');
        $tglSelesai   = $this->request->getGet('tgl_selesai') ?: date('Y-m-d');
        $kodeSupplier = $this->request->getGet('kode_supplier') ?: 'semua';
        $statusBayar  = $this->request->getGet('status_bayar') ?: 'semua';
        $tipeTampilan = $this->request->getGet('tipe') ?: 'transaksi'; // 'transaksi' (per nota) atau 'barang' (per item produk kulakan)
        $q            = trim($this->request->getGet('q') ?: '');

        $suppliers = $db->table('supplier')->orderBy('nama_supplier', 'ASC')->get()->getResultArray();
        $profil = $db->table('profil_toko')->get()->getRowArray() ?? [];

        if ($tipeTampilan === 'barang') {
            $builder = $db->table('pembelian_detail pd')
                ->select('pd.id_barang, pd.nama_barang, b.satuan, k.nama_kategori,
                          SUM(pd.qty) as total_qty, 
                          SUM(pd.subtotal) as total_biaya, 
                          (SUM(pd.subtotal) / SUM(pd.qty)) as avg_harga_beli')
                ->join('pembelian p', 'p.no_beli = pd.no_beli', 'inner')
                ->join('barang b', 'b.id_barang = pd.id_barang', 'left')
                ->join('kategori k', 'k.id = b.kategori_id', 'left')
                ->where("DATE(p.tanggal) >=", $tglMulai)
                ->where("DATE(p.tanggal) <=", $tglSelesai);

            if ($kodeSupplier !== 'semua' && !empty($kodeSupplier)) {
                $builder->where('p.kode_supplier', $kodeSupplier);
            }
            if ($statusBayar !== 'semua' && !empty($statusBayar)) {
                $builder->where('p.status_bayar', $statusBayar);
            }
            if (!empty($q)) {
                $builder->groupStart()
                    ->like('pd.nama_barang', $q)
                    ->orLike('pd.id_barang', $q)
                    ->groupEnd();
            }

            $listBarang = $builder->groupBy('pd.id_barang, pd.nama_barang, b.satuan, k.nama_kategori')
                ->orderBy('total_biaya', 'DESC')
                ->get()->getResultArray();

            $totalBiaya = 0;
            $totalQty = 0;
            foreach ($listBarang as $b) {
                $totalBiaya += (float)$b['total_biaya'];
                $totalQty += (float)$b['total_qty'];
            }

            $data = [
                'title'         => 'Laporan Pembelian per Periode (Per Item Produk Kulakan)',
                'tgl_mulai'     => $tglMulai,
                'tgl_selesai'   => $tglSelesai,
                'kode_supplier' => $kodeSupplier,
                'status_bayar'  => $statusBayar,
                'tipe'          => $tipeTampilan,
                'q'             => $q,
                'suppliers'     => $suppliers,
                'list_barang'   => $listBarang,
                'total_biaya'   => $totalBiaya,
                'total_qty'     => $totalQty,
                'profil'        => $profil
            ];

            return view('laporan/pembelian', $data);
        }

        // Default: Rekap Pembelian Berdasarkan Transaksi / Nota
        $builder = $db->table('pembelian')
            ->where("DATE(tanggal) >=", $tglMulai)
            ->where("DATE(tanggal) <=", $tglSelesai);

        if ($kodeSupplier !== 'semua' && !empty($kodeSupplier)) {
            $builder->where('kode_supplier', $kodeSupplier);
        }
        if ($statusBayar !== 'semua' && !empty($statusBayar)) {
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
        if (!empty($q)) {
            $builder->groupStart()
                ->like('no_beli', $q)
                ->orLike('nama_supplier', $q)
                ->orLike('catatan', $q)
                ->groupEnd();
        }

        $list = $builder->orderBy('tanggal', 'DESC')->orderBy('id', 'DESC')->get()->getResultArray();

        $totalBiaya = 0;
        $totalLunas = 0;
        $totalHutang = 0;
        $suppliersCount = [];

        foreach ($list as $b) {
            $biaya = (float)$b['total_biaya'];
            $totalBiaya += $biaya;
            if (strtolower(trim($b['status_bayar'] ?? '')) === 'lunas') {
                $totalLunas += $biaya;
            } else {
                $totalHutang += $biaya;
            }
            if (!empty($b['kode_supplier'])) {
                $suppliersCount[$b['kode_supplier']] = true;
            }
        }

        $data = [
            'title'           => 'Laporan Pembelian Supplier & Restock per Periode',
            'tgl_mulai'       => $tglMulai,
            'tgl_selesai'     => $tglSelesai,
            'kode_supplier'   => $kodeSupplier,
            'status_bayar'    => $statusBayar,
            'tipe'            => $tipeTampilan,
            'q'               => $q,
            'suppliers'       => $suppliers,
            'list'            => $list,
            'total_biaya'     => $totalBiaya,
            'total_nota'      => count($list),
            'total_lunas'     => $totalLunas,
            'total_hutang'    => $totalHutang,
            'total_supplier'  => count($suppliersCount),
            'profil'          => $profil
        ];

        return view('laporan/pembelian', $data);
    }

    public function detailPembelian($noBeli)
    {
        $db = \Config\Database::connect();
        $pembelian = $db->table('pembelian')->where('no_beli', $noBeli)->get()->getRowArray();

        if (!$pembelian) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Nota pembelian tidak ditemukan']);
        }

        $items = $db->table('pembelian_detail pd')
            ->select('pd.*, b.satuan')
            ->join('barang b', 'b.id_barang = pd.id_barang', 'left')
            ->where('pd.no_beli', $noBeli)
            ->get()->getResultArray();

        return $this->response->setJSON([
            'status'    => 'success',
            'pembelian' => $pembelian,
            'items'     => $items
        ]);
    }

    public function cetakPembelian()
    {
        $db = \Config\Database::connect();

        $tglMulai     = $this->request->getGet('tgl_mulai') ?: date('Y-m-01');
        $tglSelesai   = $this->request->getGet('tgl_selesai') ?: date('Y-m-d');
        $kodeSupplier = $this->request->getGet('kode_supplier') ?: 'semua';
        $statusBayar  = $this->request->getGet('status_bayar') ?: 'semua';
        $tipeTampilan = $this->request->getGet('tipe') ?: 'transaksi';
        $q            = trim($this->request->getGet('q') ?: '');

        $profil = $db->table('profil_toko')->get()->getRowArray() ?? [];

        if ($tipeTampilan === 'barang') {
            $builder = $db->table('pembelian_detail pd')
                ->select('pd.id_barang, pd.nama_barang, b.satuan, k.nama_kategori,
                          SUM(pd.qty) as total_qty, 
                          SUM(pd.subtotal) as total_biaya, 
                          (SUM(pd.subtotal) / SUM(pd.qty)) as avg_harga_beli')
                ->join('pembelian p', 'p.no_beli = pd.no_beli', 'inner')
                ->join('barang b', 'b.id_barang = pd.id_barang', 'left')
                ->join('kategori k', 'k.id = b.kategori_id', 'left')
                ->where("DATE(p.tanggal) >=", $tglMulai)
                ->where("DATE(p.tanggal) <=", $tglSelesai);

            if ($kodeSupplier !== 'semua' && !empty($kodeSupplier)) $builder->where('p.kode_supplier', $kodeSupplier);
            if ($statusBayar !== 'semua' && !empty($statusBayar)) $builder->where('p.status_bayar', $statusBayar);
            if (!empty($q)) {
                $builder->groupStart()->like('pd.nama_barang', $q)->orLike('pd.id_barang', $q)->groupEnd();
            }

            $listBarang = $builder->groupBy('pd.id_barang, pd.nama_barang, b.satuan, k.nama_kategori')
                ->orderBy('total_biaya', 'DESC')
                ->get()->getResultArray();

            $data = [
                'title'         => 'Cetak Laporan Pembelian (Per Item Produk)',
                'tgl_mulai'     => $tglMulai,
                'tgl_selesai'   => $tglSelesai,
                'kode_supplier' => $kodeSupplier,
                'status_bayar'  => $statusBayar,
                'tipe'          => $tipeTampilan,
                'list_barang'   => $listBarang,
                'profil'        => $profil
            ];
            return view('laporan/cetak_pembelian', $data);
        }

        $builder = $db->table('pembelian')
            ->where("DATE(tanggal) >=", $tglMulai)
            ->where("DATE(tanggal) <=", $tglSelesai);

        if ($kodeSupplier !== 'semua' && !empty($kodeSupplier)) $builder->where('kode_supplier', $kodeSupplier);
        if ($statusBayar !== 'semua' && !empty($statusBayar)) $builder->where('status_bayar', $statusBayar);
        if (!empty($q)) {
            $builder->groupStart()->like('no_beli', $q)->orLike('nama_supplier', $q)->groupEnd();
        }

        $list = $builder->orderBy('tanggal', 'ASC')->get()->getResultArray();

        $data = [
            'title'         => 'Cetak Laporan Pembelian Supplier & Restock',
            'tgl_mulai'     => $tglMulai,
            'tgl_selesai'   => $tglSelesai,
            'kode_supplier' => $kodeSupplier,
            'status_bayar'  => $statusBayar,
            'tipe'          => $tipeTampilan,
            'list'          => $list,
            'profil'        => $profil
        ];
        return view('laporan/cetak_pembelian', $data);
    }

    public function excelPembelian()
    {
        $db = \Config\Database::connect();

        $tglMulai     = $this->request->getGet('tgl_mulai') ?: date('Y-m-01');
        $tglSelesai   = $this->request->getGet('tgl_selesai') ?: date('Y-m-d');
        $kodeSupplier = $this->request->getGet('kode_supplier') ?: 'semua';
        $statusBayar  = $this->request->getGet('status_bayar') ?: 'semua';
        $tipeTampilan = $this->request->getGet('tipe') ?: 'transaksi';
        $q            = trim($this->request->getGet('q') ?: '');

        $profil = $db->table('profil_toko')->get()->getRowArray() ?? [];
        $namaToko = $profil['nama_toko'] ?? 'Kios Sabun & Parfum';

        if ($tipeTampilan === 'barang') {
            $builder = $db->table('pembelian_detail pd')
                ->select('pd.id_barang, pd.nama_barang, b.satuan, k.nama_kategori,
                          SUM(pd.qty) as total_qty, 
                          SUM(pd.subtotal) as total_biaya, 
                          (SUM(pd.subtotal) / SUM(pd.qty)) as avg_harga_beli')
                ->join('pembelian p', 'p.no_beli = pd.no_beli', 'inner')
                ->join('barang b', 'b.id_barang = pd.id_barang', 'left')
                ->join('kategori k', 'k.id = b.kategori_id', 'left')
                ->where("DATE(p.tanggal) >=", $tglMulai)
                ->where("DATE(p.tanggal) <=", $tglSelesai);

            if ($kodeSupplier !== 'semua' && !empty($kodeSupplier)) $builder->where('p.kode_supplier', $kodeSupplier);
            if ($statusBayar !== 'semua' && !empty($statusBayar)) $builder->where('p.status_bayar', $statusBayar);
            if (!empty($q)) {
                $builder->groupStart()->like('pd.nama_barang', $q)->orLike('pd.id_barang', $q)->groupEnd();
            }

            $listBarang = $builder->groupBy('pd.id_barang, pd.nama_barang, b.satuan, k.nama_kategori')
                ->orderBy('total_biaya', 'DESC')
                ->get()->getResultArray();

            $filename = 'Laporan_Pembelian_Produk_' . str_replace('-', '', $tglMulai) . '_' . str_replace('-', '', $tglSelesai) . '.xls';

            $data = [
                'nama_toko'     => $namaToko,
                'profil'        => $profil,
                'tgl_mulai'     => $tglMulai,
                'tgl_selesai'   => $tglSelesai,
                'kode_supplier' => $kodeSupplier,
                'status_bayar'  => $statusBayar,
                'tipe'          => $tipeTampilan,
                'list_barang'   => $listBarang
            ];

            header('Content-Type: application/vnd.ms-excel; charset=utf-8');
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            header('Cache-Control: max-age=0');
            return view('laporan/excel_pembelian', $data);
        }

        $builder = $db->table('pembelian')
            ->where("DATE(tanggal) >=", $tglMulai)
            ->where("DATE(tanggal) <=", $tglSelesai);

        if ($kodeSupplier !== 'semua' && !empty($kodeSupplier)) $builder->where('kode_supplier', $kodeSupplier);
        if ($statusBayar !== 'semua' && !empty($statusBayar)) $builder->where('status_bayar', $statusBayar);
        if (!empty($q)) {
            $builder->groupStart()->like('no_beli', $q)->orLike('nama_supplier', $q)->groupEnd();
        }

        $list = $builder->orderBy('tanggal', 'ASC')->get()->getResultArray();

        $filename = 'Laporan_Pembelian_Nota_' . str_replace('-', '', $tglMulai) . '_' . str_replace('-', '', $tglSelesai) . '.xls';

        $data = [
            'nama_toko'     => $namaToko,
            'profil'        => $profil,
            'tgl_mulai'     => $tglMulai,
            'tgl_selesai'   => $tglSelesai,
            'kode_supplier' => $kodeSupplier,
            'status_bayar'  => $statusBayar,
            'tipe'          => $tipeTampilan,
            'list'          => $list
        ];

        header('Content-Type: application/vnd.ms-excel; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: max-age=0');
        return view('laporan/excel_pembelian', $data);
    }

    // =========================================================================
    // 8. LAPORAN ARUS KAS (CASH FLOW) & VALUASI KEKAYAAN / ASET TOKO
    // =========================================================================
    public function arusKas()
    {
        if (session()->get('role') !== 'admin') {
            return redirect()->to(base_url('dashboard'))->with('error', 'Akses ditolak! Laporan Arus Kas & Valuasi Aset hanya dapat diakses oleh Admin.');
        }

        $db = \Config\Database::connect();

        $modePeriode = $this->request->getGet('mode_periode') ?: 'bulan'; // 'bulan' atau 'rentang'
        $bulanParam  = $this->request->getGet('bulan') ?: date('Y-m');
        $tglMulai    = $this->request->getGet('tgl_mulai') ?: date('Y-m-01');
        $tglSelesai  = $this->request->getGet('tgl_selesai') ?: date('Y-m-d');
        $jenisFilter = $this->request->getGet('jenis') ?: 'semua';
        $q           = trim($this->request->getGet('q') ?: '');

        if ($modePeriode === 'bulan') {
            $startDate = date('Y-m-01 00:00:00', strtotime($bulanParam . '-01'));
            $endDate   = date('Y-m-t 23:59:59', strtotime($bulanParam . '-01'));

            $namaBulan = [
                '01' => 'Januari', '02' => 'Februari', '03' => 'Maret',
                '04' => 'April', '05' => 'Mei', '06' => 'Juni',
                '07' => 'Juli', '08' => 'Agustus', '09' => 'September',
                '10' => 'Oktober', '11' => 'November', '12' => 'Desember'
            ];
            $parts = explode('-', $bulanParam);
            $thn = $parts[0] ?? date('Y');
            $bln = $parts[1] ?? date('m');
            $periodeLabel = ($namaBulan[$bln] ?? $bln) . ' ' . $thn;
        } else {
            $startDate = $tglMulai . ' 00:00:00';
            $endDate   = $tglSelesai . ' 23:59:59';
            $periodeLabel = date('d/m/Y', strtotime($tglMulai)) . ' s/d ' . date('d/m/Y', strtotime($tglSelesai));
        }

        // 1. Profil Toko & Cabang
        $profil = $db->table('profil_toko')->get()->getRowArray() ?? [];
        $isAdmin = (session()->get('role') === 'admin');
        $userCabangId = (int)(session()->get('id_cabang') ?: 1);
        $filterCabang = $this->request->getGet('id_cabang');
        $cabangList = $isAdmin ? $db->table('cabang')->where('status', 'Aktif')->orderBy('id', 'ASC')->get()->getResultArray() : [];

        // 2. Saldo Awal Kas (Sebelum Periode Ini Dimulai) Terisolasi Cabang
        // Mengikutsertakan Omzet Penjualan POS Kasir Masa Lalu agar merefleksikan arus kas masuk riil toko
        $qPosLalu = $db->table('penjualan')
            ->select("COALESCE(SUM(grand_total), 0) as omzet_lalu")
            ->where('tanggal <', $startDate);
        if (!$isAdmin) {
            $qPosLalu->where('id_cabang', $userCabangId);
        } elseif (!empty($filterCabang) && $filterCabang !== 'semua') {
            $qPosLalu->where('id_cabang', (int)$filterCabang);
        }
        $omzetLalu = (float)($qPosLalu->get()->getRowArray()['omzet_lalu'] ?? 0);

        $saldoSql = "
            SELECT COALESCE(SUM(CASE 
                WHEN jenis_keuangan IN ('Kas Awal', 'Pemasukan') THEN total 
                WHEN jenis_keuangan = 'Pengeluaran' THEN -total 
                ELSE 0 END), 0) as saldo_buku_lalu
            FROM data_keuangan
            WHERE tanggal < ?
        ";
        $saldoParams = [$startDate];
        if (!$isAdmin) {
            $saldoSql .= " AND id_cabang = ?";
            $saldoParams[] = $userCabangId;
        } elseif (!empty($filterCabang) && $filterCabang !== 'semua') {
            $saldoSql .= " AND id_cabang = ?";
            $saldoParams[] = (int)$filterCabang;
        }
        $saldoAwalRow = $db->query($saldoSql, $saldoParams)->getRowArray();
        $saldoBukuLalu = (float)($saldoAwalRow['saldo_buku_lalu'] ?? 0);

        // Saldo Awal Kas Gabungan = Omzet POS Masa Lalu + Mutasi Buku Kas Masa Lalu
        $saldoAwal = max(0, $omzetLalu + $saldoBukuLalu);

        // 3. Mutasi Transaksi Arus Kas dalam Periode
        $builder = $db->table('data_keuangan')
            ->where('tanggal >=', $startDate)
            ->where('tanggal <=', $endDate);

        if (!$isAdmin) {
            $builder->where('id_cabang', $userCabangId);
        } elseif (!empty($filterCabang) && $filterCabang !== 'semua') {
            $builder->where('id_cabang', (int)$filterCabang);
        }

        if ($jenisFilter !== 'semua' && !empty($jenisFilter)) {
            $builder->where('jenis_keuangan', $jenisFilter);
        }

        if (!empty($q)) {
            $builder->groupStart()
                ->like('nama_keuangan', $q)
                ->orLike('keterangan', $q)
                ->orLike('kode_user', $q)
                ->groupEnd();
        }

        $rawList = $builder->orderBy('tanggal', 'ASC')->orderBy('id', 'ASC')->get()->getResultArray();

        // 4. Hitung Saldo Kas Berjalan & Kategori Arus Kas
        $runningBalance = $saldoAwal;
        $totalPemasukan = 0;
        $totalPengeluaran = 0;
        $totalKasAwal = 0;
        $totalPenjualanPOS = 0;
        $totalPemasukanLain = 0;
        $totalBelanjaRestock = 0;
        $totalBiayaOperasional = 0;

        $transaksiList = [];
        foreach ($rawList as $r) {
            $nom = (float)$r['total'];
            $masuk = 0;
            $keluar = 0;

            if ($r['jenis_keuangan'] === 'Pemasukan' || $r['jenis_keuangan'] === 'Kas Awal') {
                $masuk = $nom;
                $totalPemasukan += $masuk;

                if ($r['jenis_keuangan'] === 'Kas Awal') {
                    $totalKasAwal += $nom;
                } else {
                    if (stripos($r['nama_keuangan'], 'Penjualan') !== false) {
                        $totalPenjualanPOS += $nom;
                    } else {
                        $totalPemasukanLain += $nom;
                    }
                }
            } elseif ($r['jenis_keuangan'] === 'Pengeluaran') {
                $keluar = $nom;
                $totalPengeluaran += $keluar;

                if (stripos($r['nama_keuangan'], 'Belanja') !== false || stripos($r['nama_keuangan'], 'Restock') !== false) {
                    $totalBelanjaRestock += $nom;
                } else {
                    $totalBiayaOperasional += $nom;
                }
            }

            $runningBalance = $runningBalance + $masuk - $keluar;
            $r['kas_masuk'] = $masuk;
            $r['kas_keluar'] = $keluar;
            $r['saldo_berjalan'] = $runningBalance;
            $transaksiList[] = $r;
        }

        $netCashFlow = $totalPemasukan - $totalPengeluaran;
        $saldoAkhirKas = $runningBalance;

        // 5. Valuasi Nilai Persediaan Barang Dagang (Inventory Asset)
        $asetBarang = $db->table('barang')
            ->select('COUNT(*) as total_sku, 
                      SUM(stok) as total_unit, 
                      SUM(stok * harga_beli) as total_hpp, 
                      SUM(stok * harga_jual) as total_jual')
            ->get()->getRowArray() ?? [];

        $totalSku = (int)($asetBarang['total_sku'] ?? 0);
        $totalUnit = (float)($asetBarang['total_unit'] ?? 0);
        $nilaiAsetHpp = (float)($asetBarang['total_hpp'] ?? 0);
        $nilaiAsetJual = (float)($asetBarang['total_jual'] ?? 0);
        $potensiKeuntunganStok = max(0, $nilaiAsetJual - $nilaiAsetHpp);
        $persenMarginStok = ($nilaiAsetHpp > 0) ? round(($potensiKeuntunganStok / $nilaiAsetHpp) * 100, 1) : 0;

        // 6. Pemisahan Komponen Kas Riil: Uang Tunai Fisik Toko vs Uang di Rekening Bank & QRIS
        // A. Penjualan Non-Tunai Periode Ini (Bank, QRIS, Debit)
        $qPerBankIn = $db->table('penjualan')
            ->select("COALESCE(SUM(grand_total), 0) as bank_in")
            ->where('tanggal >=', $startDate)
            ->where('tanggal <=', $endDate)
            ->whereIn('metode_bayar', ['Transfer', 'QRIS', 'Debit', 'debit', 'transfer', 'qris']);
        if (!$isAdmin) {
            $qPerBankIn->where('id_cabang', $userCabangId);
        } elseif (!empty($filterCabang) && $filterCabang !== 'semua') {
            $qPerBankIn->where('id_cabang', (int)$filterCabang);
        }
        $periodePenjualanBank = (float)($qPerBankIn->get()->getRowArray()['bank_in'] ?? 0);

        // B. Penjualan Tunai Periode Ini (Cash / Tunai)
        $qPerCashIn = $db->table('penjualan')
            ->select("COALESCE(SUM(grand_total), 0) as cash_in")
            ->where('tanggal >=', $startDate)
            ->where('tanggal <=', $endDate)
            ->groupStart()
                ->whereIn('metode_bayar', ['Cash', 'Tunai', 'cash', 'tunai'])
                ->orWhere('metode_bayar IS NULL')
                ->orWhere('metode_bayar', '')
            ->groupEnd();
        if (!$isAdmin) {
            $qPerCashIn->where('id_cabang', $userCabangId);
        } elseif (!empty($filterCabang) && $filterCabang !== 'semua') {
            $qPerCashIn->where('id_cabang', (int)$filterCabang);
        }
        $periodePenjualanCash = (float)($qPerCashIn->get()->getRowArray()['cash_in'] ?? 0);

        if ($totalPenjualanPOS <= 0) {
            $totalPenjualanPOS = $periodePenjualanCash + $periodePenjualanBank;
        }

        // C. Pengeluaran via Transfer Bank pada Periode Ini
        $qBankOut = $db->table('data_keuangan')
            ->select("COALESCE(SUM(total), 0) as bank_out")
            ->where('tanggal >=', $startDate)
            ->where('tanggal <=', $endDate)
            ->where('jenis_keuangan', 'Pengeluaran')
            ->groupStart()
                ->like('nama_keuangan', 'Transfer Ke')
                ->orLike('nama_keuangan', 'Bayar lewat Transfer')
                ->orLike('nama_keuangan', 'Transfer PT')
                ->orLike('nama_keuangan', 'Transfer RD')
                ->orLike('nama_keuangan', 'Transfer BCA')
                ->orLike('nama_keuangan', 'Transfer Mandiri')
                ->orLike('nama_keuangan', 'Transfer BRI')
            ->groupEnd();
        if (!$isAdmin) {
            $qBankOut->where('id_cabang', $userCabangId);
        } elseif (!empty($filterCabang) && $filterCabang !== 'semua') {
            $qBankOut->where('id_cabang', (int)$filterCabang);
        }
        $bankOutRow = $qBankOut->get()->getRowArray();
        $totalBankOut = (float)($bankOutRow['bank_out'] ?? 0);

        // Pilar 2: Saldo Kas Bank & QRIS (Murni Penjualan Non-Tunai Masuk - Pengeluaran Transfer Resmi)
        $saldoKasBank = max(0, $periodePenjualanBank - $totalBankOut);

        // Pengeluaran Tunai Toko (Total Pengeluaran dikurangi pengeluaran transfer bank)
        $pengeluaranTunaiToko = max(0, $totalPengeluaran - $totalBankOut);

        // Pilar 1: Saldo Kas Tunai Fisik Toko (Kas Awal + Penjualan Tunai + Pemasukan Kas Lain - Pengeluaran Tunai Toko)
        $saldoKasTunai = max(0, ($totalKasAwal + $periodePenjualanCash + $totalPemasukanLain) - $pengeluaranTunaiToko);

        // 7. Total Valuasi Kekayaan / Aset Bersih Toko (Pilar 1 + Pilar 2 + Pilar 3)
        $totalKekayaanToko = $saldoKasTunai + $saldoKasBank + $nilaiAsetHpp;

        $data = [
            'title'                  => 'Laporan Arus Kas (Cash Flow) & Valuasi Kekayaan Toko',
            'mode_periode'           => $modePeriode,
            'bulan'                  => $bulanParam,
            'tgl_mulai'              => $tglMulai,
            'tgl_selesai'            => $tglSelesai,
            'periode_label'          => $periodeLabel,
            'jenis'                  => $jenisFilter,
            'q'                      => $q,
            'saldo_awal'             => $saldoAwal,
            'transaksi_list'         => $transaksiList,
            'total_pemasukan'        => $totalPemasukan,
            'total_pengeluaran'      => $totalPengeluaran,
            'net_cash_flow'          => $netCashFlow,
            'saldo_akhir_kas'        => $saldoAkhirKas,
            'saldo_kas_tunai'        => $saldoKasTunai,
            'saldo_kas_bank'         => $saldoKasBank,
            'total_penjualan_pos'    => $totalPenjualanPOS,
            'periode_penjualan_cash' => $periodePenjualanCash,
            'periode_penjualan_bank' => $periodePenjualanBank,
            'total_pemasukan_lain'   => $totalPemasukanLain,
            'total_kas_awal'         => $totalKasAwal,
            'total_belanja_restock'  => $totalBelanjaRestock,
            'total_biaya_operasional'=> $totalBiayaOperasional,
            'total_sku'              => $totalSku,
            'total_unit'             => $totalUnit,
            'nilai_aset_hpp'         => $nilaiAsetHpp,
            'nilai_aset_jual'        => $nilaiAsetJual,
            'potensi_keuntungan_stok'=> $potensiKeuntunganStok,
            'persen_margin_stok'     => $persenMarginStok,
            'total_kekayaan_toko'    => $totalKekayaanToko,
            'profil'                 => $profil,
            'is_admin'               => $isAdmin,
            'user_cabang_id'         => $userCabangId,
            'filter_cabang'          => $filterCabang,
            'cabang_list'            => $cabangList,
        ];

        return view('laporan/arus_kas', $data);
    }

    public function cetakArusKas()
    {
        if (session()->get('role') !== 'admin') {
            return redirect()->to(base_url('dashboard'))->with('error', 'Akses ditolak! Laporan Arus Kas & Valuasi Aset hanya dapat diakses oleh Admin.');
        }

        $db = \Config\Database::connect();

        $modePeriode = $this->request->getGet('mode_periode') ?: 'bulan';
        $bulanParam  = $this->request->getGet('bulan') ?: date('Y-m');
        $tglMulai    = $this->request->getGet('tgl_mulai') ?: date('Y-m-01');
        $tglSelesai  = $this->request->getGet('tgl_selesai') ?: date('Y-m-d');
        $jenisFilter = $this->request->getGet('jenis') ?: 'semua';
        $q           = trim($this->request->getGet('q') ?: '');

        if ($modePeriode === 'bulan') {
            $startDate = date('Y-m-01 00:00:00', strtotime($bulanParam . '-01'));
            $endDate   = date('Y-m-t 23:59:59', strtotime($bulanParam . '-01'));

            $namaBulan = [
                '01' => 'Januari', '02' => 'Februari', '03' => 'Maret',
                '04' => 'April', '05' => 'Mei', '06' => 'Juni',
                '07' => 'Juli', '08' => 'Agustus', '09' => 'September',
                '10' => 'Oktober', '11' => 'November', '12' => 'Desember'
            ];
            $parts = explode('-', $bulanParam);
            $thn = $parts[0] ?? date('Y');
            $bln = $parts[1] ?? date('m');
            $periodeLabel = ($namaBulan[$bln] ?? $bln) . ' ' . $thn;
        } else {
            $startDate = $tglMulai . ' 00:00:00';
            $endDate   = $tglSelesai . ' 23:59:59';
            $periodeLabel = date('d/m/Y', strtotime($tglMulai)) . ' s/d ' . date('d/m/Y', strtotime($tglSelesai));
        }

        $profil = $db->table('profil_toko')->get()->getRowArray() ?? [];
        $isAdmin = (session()->get('role') === 'admin');
        $userCabangId = (int)(session()->get('id_cabang') ?: 1);
        $filterCabang = $this->request->getGet('id_cabang');

        // Mengikutsertakan Omzet Penjualan POS Kasir Masa Lalu agar merefleksikan arus kas masuk riil toko
        $qPosLalu = $db->table('penjualan')
            ->select("COALESCE(SUM(grand_total), 0) as omzet_lalu")
            ->where('tanggal <', $startDate);
        if (!$isAdmin) {
            $qPosLalu->where('id_cabang', $userCabangId);
        } elseif (!empty($filterCabang) && $filterCabang !== 'semua') {
            $qPosLalu->where('id_cabang', (int)$filterCabang);
        }
        $omzetLalu = (float)($qPosLalu->get()->getRowArray()['omzet_lalu'] ?? 0);

        $saldoSql = "
            SELECT COALESCE(SUM(CASE 
                WHEN jenis_keuangan IN ('Kas Awal', 'Pemasukan') THEN total 
                WHEN jenis_keuangan = 'Pengeluaran' THEN -total 
                ELSE 0 END), 0) as saldo_buku_lalu
            FROM data_keuangan
            WHERE tanggal < ?
        ";
        $saldoParams = [$startDate];
        if (!$isAdmin) {
            $saldoSql .= " AND id_cabang = ?";
            $saldoParams[] = $userCabangId;
        } elseif (!empty($filterCabang) && $filterCabang !== 'semua') {
            $saldoSql .= " AND id_cabang = ?";
            $saldoParams[] = (int)$filterCabang;
        }
        $saldoAwalRow = $db->query($saldoSql, $saldoParams)->getRowArray();
        $saldoBukuLalu = (float)($saldoAwalRow['saldo_buku_lalu'] ?? 0);

        // Saldo Awal Kas Gabungan = Omzet POS Masa Lalu + Mutasi Buku Kas Masa Lalu
        $saldoAwal = max(0, $omzetLalu + $saldoBukuLalu);

        $builder = $db->table('data_keuangan')
            ->where('tanggal >=', $startDate)
            ->where('tanggal <=', $endDate);

        if (!$isAdmin) {
            $builder->where('id_cabang', $userCabangId);
        } elseif (!empty($filterCabang) && $filterCabang !== 'semua') {
            $builder->where('id_cabang', (int)$filterCabang);
        }

        if ($jenisFilter !== 'semua' && !empty($jenisFilter)) {
            $builder->where('jenis_keuangan', $jenisFilter);
        }
        if (!empty($q)) {
            $builder->groupStart()->like('nama_keuangan', $q)->orLike('keterangan', $q)->groupEnd();
        }

        $rawList = $builder->orderBy('tanggal', 'ASC')->orderBy('id', 'ASC')->get()->getResultArray();

        $runningBalance = $saldoAwal;
        $totalPemasukan = 0;
        $totalPengeluaran = 0;
        $totalKasAwal = 0;
        $totalPenjualanPOS = 0;
        $totalPemasukanLain = 0;
        $transaksiList = [];

        foreach ($rawList as $r) {
            $nom = (float)$r['total'];
            $masuk = 0;
            $keluar = 0;

            if ($r['jenis_keuangan'] === 'Pemasukan' || $r['jenis_keuangan'] === 'Kas Awal') {
                $masuk = $nom;
                $totalPemasukan += $masuk;

                if ($r['jenis_keuangan'] === 'Kas Awal') {
                    $totalKasAwal += $nom;
                } else {
                    if (stripos($r['nama_keuangan'], 'Penjualan') !== false) {
                        $totalPenjualanPOS += $nom;
                    } else {
                        $totalPemasukanLain += $nom;
                    }
                }
            } elseif ($r['jenis_keuangan'] === 'Pengeluaran') {
                $keluar = $nom;
                $totalPengeluaran += $keluar;
            }

            $runningBalance = $runningBalance + $masuk - $keluar;
            $r['kas_masuk'] = $masuk;
            $r['kas_keluar'] = $keluar;
            $r['saldo_berjalan'] = $runningBalance;
            $transaksiList[] = $r;
        }

        $asetBarang = $db->table('barang')
            ->select('COUNT(*) as total_sku, SUM(stok) as total_unit, SUM(stok * harga_beli) as total_hpp')
            ->get()->getRowArray() ?? [];

        $totalSku = (int)($asetBarang['total_sku'] ?? 0);
        $totalUnit = (float)($asetBarang['total_unit'] ?? 0);
        $nilaiAsetHpp = (float)($asetBarang['total_hpp'] ?? 0);

        // Komponen Kas Tunai vs Bank (Pilar 1 & Pilar 2 Berbasis Arus Kas Riil Periode)
        // A. Penjualan Non-Tunai Periode Ini (Bank, QRIS, Debit)
        $qPerBankIn = $db->table('penjualan')
            ->select("COALESCE(SUM(grand_total), 0) as bank_in")
            ->where('tanggal >=', $startDate)
            ->where('tanggal <=', $endDate)
            ->whereIn('metode_bayar', ['Transfer', 'QRIS', 'Debit', 'debit', 'transfer', 'qris']);
        if (!$isAdmin) {
            $qPerBankIn->where('id_cabang', $userCabangId);
        } elseif (!empty($filterCabang) && $filterCabang !== 'semua') {
            $qPerBankIn->where('id_cabang', (int)$filterCabang);
        }
        $bankInRow = $qPerBankIn->get()->getRowArray();
        $periodePenjualanBank = (float)($bankInRow['bank_in'] ?? 0);

        // B. Penjualan Tunai Periode Ini (Cash / Tunai)
        $qPerCashIn = $db->table('penjualan')
            ->select("COALESCE(SUM(grand_total), 0) as cash_in")
            ->where('tanggal >=', $startDate)
            ->where('tanggal <=', $endDate)
            ->groupStart()
                ->whereIn('metode_bayar', ['Cash', 'Tunai', 'cash', 'tunai'])
                ->orWhere('metode_bayar IS NULL')
                ->orWhere('metode_bayar', '')
            ->groupEnd();
        if (!$isAdmin) {
            $qPerCashIn->where('id_cabang', $userCabangId);
        } elseif (!empty($filterCabang) && $filterCabang !== 'semua') {
            $qPerCashIn->where('id_cabang', (int)$filterCabang);
        }
        $periodePenjualanCash = (float)($qPerCashIn->get()->getRowArray()['cash_in'] ?? 0);

        // C. Pengeluaran via Transfer Bank pada Periode Ini
        $qBankOut = $db->table('data_keuangan')
            ->select("COALESCE(SUM(total), 0) as bank_out")
            ->where('tanggal >=', $startDate)
            ->where('tanggal <=', $endDate)
            ->where('jenis_keuangan', 'Pengeluaran')
            ->groupStart()
                ->like('nama_keuangan', 'Transfer Ke')
                ->orLike('nama_keuangan', 'Bayar lewat Transfer')
                ->orLike('nama_keuangan', 'Transfer PT')
                ->orLike('nama_keuangan', 'Transfer RD')
                ->orLike('nama_keuangan', 'Transfer BCA')
                ->orLike('nama_keuangan', 'Transfer Mandiri')
                ->orLike('nama_keuangan', 'Transfer BRI')
            ->groupEnd();
        if (!$isAdmin) {
            $qBankOut->where('id_cabang', $userCabangId);
        } elseif (!empty($filterCabang) && $filterCabang !== 'semua') {
            $qBankOut->where('id_cabang', (int)$filterCabang);
        }
        $bankOutRow = $qBankOut->get()->getRowArray();
        $totalBankOut = (float)($bankOutRow['bank_out'] ?? 0);

        // Pilar 2: Saldo Kas Bank & QRIS
        $saldoKasBank = max(0, $periodePenjualanBank - $totalBankOut);

        // Pengeluaran Tunai Toko
        $pengeluaranTunaiToko = max(0, $totalPengeluaran - $totalBankOut);

        // Pilar 1: Saldo Kas Tunai Fisik Toko
        $saldoKasTunai = max(0, ($totalKasAwal + $periodePenjualanCash + $totalPemasukanLain) - $pengeluaranTunaiToko);

        $totalKekayaanToko = $saldoKasTunai + $saldoKasBank + $nilaiAsetHpp;

        $data = [
            'title'               => 'Cetak Laporan Arus Kas & Valuasi Kekayaan Toko',
            'periode_label'       => $periodeLabel,
            'saldo_awal'          => $saldoAwal,
            'transaksi_list'      => $transaksiList,
            'total_pemasukan'     => $totalPemasukan,
            'total_pengeluaran'   => $totalPengeluaran,
            'net_cash_flow'       => $totalPemasukan - $totalPengeluaran,
            'saldo_akhir_kas'     => $runningBalance,
            'saldo_kas_tunai'     => $saldoKasTunai,
            'saldo_kas_bank'      => $saldoKasBank,
            'total_sku'           => $totalSku,
            'total_unit'          => $totalUnit,
            'nilai_aset_hpp'      => $nilaiAsetHpp,
            'total_kekayaan_toko' => $totalKekayaanToko,
            'profil'              => $profil,
            'mode_periode'        => $modePeriode,
            'bulan'               => $bulanParam,
            'tgl_mulai'           => $tglMulai,
            'tgl_selesai'         => $tglSelesai,
            'jenis'               => $jenisFilter
        ];

        return view('laporan/cetak_arus_kas', $data);
    }

    public function excelArusKas()
    {
        if (session()->get('role') !== 'admin') {
            return redirect()->to(base_url('dashboard'))->with('error', 'Akses ditolak! Laporan Arus Kas & Valuasi Aset hanya dapat diakses oleh Admin.');
        }

        $db = \Config\Database::connect();

        $modePeriode = $this->request->getGet('mode_periode') ?: 'bulan';
        $bulanParam  = $this->request->getGet('bulan') ?: date('Y-m');
        $tglMulai    = $this->request->getGet('tgl_mulai') ?: date('Y-m-01');
        $tglSelesai  = $this->request->getGet('tgl_selesai') ?: date('Y-m-d');
        $jenisFilter = $this->request->getGet('jenis') ?: 'semua';
        $q           = trim($this->request->getGet('q') ?: '');

        if ($modePeriode === 'bulan') {
            $startDate = date('Y-m-01 00:00:00', strtotime($bulanParam . '-01'));
            $endDate   = date('Y-m-t 23:59:59', strtotime($bulanParam . '-01'));
            $periodeLabel = 'Bulan ' . $bulanParam;
        } else {
            $startDate = $tglMulai . ' 00:00:00';
            $endDate   = $tglSelesai . ' 23:59:59';
            $periodeLabel = $tglMulai . ' s/d ' . $tglSelesai;
        }

        $profil = $db->table('profil_toko')->get()->getRowArray() ?? [];
        $namaToko = $profil['nama_toko'] ?? 'Kios Sabun & Parfum';
        $isAdmin = (session()->get('role') === 'admin');
        $userCabangId = (int)(session()->get('id_cabang') ?: 1);
        $filterCabang = $this->request->getGet('id_cabang');

        // Mengikutsertakan Omzet Penjualan POS Kasir Masa Lalu agar merefleksikan arus kas masuk riil toko
        $qPosLalu = $db->table('penjualan')
            ->select("COALESCE(SUM(grand_total), 0) as omzet_lalu")
            ->where('tanggal <', $startDate);
        if (!$isAdmin) {
            $qPosLalu->where('id_cabang', $userCabangId);
        } elseif (!empty($filterCabang) && $filterCabang !== 'semua') {
            $qPosLalu->where('id_cabang', (int)$filterCabang);
        }
        $omzetLalu = (float)($qPosLalu->get()->getRowArray()['omzet_lalu'] ?? 0);

        $saldoSql = "
            SELECT COALESCE(SUM(CASE 
                WHEN jenis_keuangan IN ('Kas Awal', 'Pemasukan') THEN total 
                WHEN jenis_keuangan = 'Pengeluaran' THEN -total 
                ELSE 0 END), 0) as saldo_buku_lalu
            FROM data_keuangan
            WHERE tanggal < ?
        ";
        $saldoParams = [$startDate];
        if (!$isAdmin) {
            $saldoSql .= " AND id_cabang = ?";
            $saldoParams[] = $userCabangId;
        } elseif (!empty($filterCabang) && $filterCabang !== 'semua') {
            $saldoSql .= " AND id_cabang = ?";
            $saldoParams[] = (int)$filterCabang;
        }
        $saldoAwalRow = $db->query($saldoSql, $saldoParams)->getRowArray();
        $saldoBukuLalu = (float)($saldoAwalRow['saldo_buku_lalu'] ?? 0);

        // Saldo Awal Kas Gabungan = Omzet POS Masa Lalu + Mutasi Buku Kas Masa Lalu
        $saldoAwal = max(0, $omzetLalu + $saldoBukuLalu);

        $builder = $db->table('data_keuangan')
            ->where('tanggal >=', $startDate)
            ->where('tanggal <=', $endDate);

        if (!$isAdmin) {
            $builder->where('id_cabang', $userCabangId);
        } elseif (!empty($filterCabang) && $filterCabang !== 'semua') {
            $builder->where('id_cabang', (int)$filterCabang);
        }

        if ($jenisFilter !== 'semua' && !empty($jenisFilter)) $builder->where('jenis_keuangan', $jenisFilter);
        if (!empty($q)) {
            $builder->groupStart()->like('nama_keuangan', $q)->orLike('keterangan', $q)->groupEnd();
        }

        $rawList = $builder->orderBy('tanggal', 'ASC')->orderBy('id', 'ASC')->get()->getResultArray();

        $runningBalance = $saldoAwal;
        $totalPemasukan = 0;
        $totalPengeluaran = 0;
        $totalKasAwal = 0;
        $totalPenjualanPOS = 0;
        $totalPemasukanLain = 0;
        $transaksiList = [];

        foreach ($rawList as $r) {
            $nom = (float)$r['total'];
            $masuk = 0;
            $keluar = 0;

            if ($r['jenis_keuangan'] === 'Pemasukan' || $r['jenis_keuangan'] === 'Kas Awal') {
                $masuk = $nom;
                $totalPemasukan += $masuk;

                if ($r['jenis_keuangan'] === 'Kas Awal') {
                    $totalKasAwal += $nom;
                } else {
                    if (stripos($r['nama_keuangan'], 'Penjualan') !== false) {
                        $totalPenjualanPOS += $nom;
                    } else {
                        $totalPemasukanLain += $nom;
                    }
                }
            } elseif ($r['jenis_keuangan'] === 'Pengeluaran') {
                $keluar = $nom;
                $totalPengeluaran += $keluar;
            }

            $runningBalance = $runningBalance + $masuk - $keluar;
            $r['kas_masuk'] = $masuk;
            $r['kas_keluar'] = $keluar;
            $r['saldo_berjalan'] = $runningBalance;
            $transaksiList[] = $r;
        }

        $asetBarang = $db->table('barang')
            ->select('COUNT(*) as total_sku, SUM(stok) as total_unit, SUM(stok * harga_beli) as total_hpp')
            ->get()->getRowArray() ?? [];

        $totalSku = (int)($asetBarang['total_sku'] ?? 0);
        $totalUnit = (float)($asetBarang['total_unit'] ?? 0);
        $nilaiAsetHpp = (float)($asetBarang['total_hpp'] ?? 0);

        // Komponen Kas Tunai vs Bank (Pilar 1 & Pilar 2 Berbasis Arus Kas Riil Periode)
        // A. Penjualan Non-Tunai Periode Ini (Bank, QRIS, Debit)
        $qPerBankIn = $db->table('penjualan')
            ->select("COALESCE(SUM(grand_total), 0) as bank_in")
            ->where('tanggal >=', $startDate)
            ->where('tanggal <=', $endDate)
            ->whereIn('metode_bayar', ['Transfer', 'QRIS', 'Debit', 'debit', 'transfer', 'qris']);
        if (!$isAdmin) {
            $qPerBankIn->where('id_cabang', $userCabangId);
        } elseif (!empty($filterCabang) && $filterCabang !== 'semua') {
            $qPerBankIn->where('id_cabang', (int)$filterCabang);
        }
        $bankInRow = $qPerBankIn->get()->getRowArray();
        $periodePenjualanBank = (float)($bankInRow['bank_in'] ?? 0);

        // B. Penjualan Tunai Periode Ini (Cash / Tunai)
        $qPerCashIn = $db->table('penjualan')
            ->select("COALESCE(SUM(grand_total), 0) as cash_in")
            ->where('tanggal >=', $startDate)
            ->where('tanggal <=', $endDate)
            ->groupStart()
                ->whereIn('metode_bayar', ['Cash', 'Tunai', 'cash', 'tunai'])
                ->orWhere('metode_bayar IS NULL')
                ->orWhere('metode_bayar', '')
            ->groupEnd();
        if (!$isAdmin) {
            $qPerCashIn->where('id_cabang', $userCabangId);
        } elseif (!empty($filterCabang) && $filterCabang !== 'semua') {
            $qPerCashIn->where('id_cabang', (int)$filterCabang);
        }
        $periodePenjualanCash = (float)($qPerCashIn->get()->getRowArray()['cash_in'] ?? 0);

        // C. Pengeluaran via Transfer Bank pada Periode Ini
        $qBankOut = $db->table('data_keuangan')
            ->select("COALESCE(SUM(total), 0) as bank_out")
            ->where('tanggal >=', $startDate)
            ->where('tanggal <=', $endDate)
            ->where('jenis_keuangan', 'Pengeluaran')
            ->groupStart()
                ->like('nama_keuangan', 'Transfer Ke')
                ->orLike('nama_keuangan', 'Bayar lewat Transfer')
                ->orLike('nama_keuangan', 'Transfer PT')
                ->orLike('nama_keuangan', 'Transfer RD')
                ->orLike('nama_keuangan', 'Transfer BCA')
                ->orLike('nama_keuangan', 'Transfer Mandiri')
                ->orLike('nama_keuangan', 'Transfer BRI')
            ->groupEnd();
        if (!$isAdmin) {
            $qBankOut->where('id_cabang', $userCabangId);
        } elseif (!empty($filterCabang) && $filterCabang !== 'semua') {
            $qBankOut->where('id_cabang', (int)$filterCabang);
        }
        $bankOutRow = $qBankOut->get()->getRowArray();
        $totalBankOut = (float)($bankOutRow['bank_out'] ?? 0);

        // Pilar 2: Saldo Kas Bank & QRIS
        $saldoKasBank = max(0, $periodePenjualanBank - $totalBankOut);

        // Pengeluaran Tunai Toko
        $pengeluaranTunaiToko = max(0, $totalPengeluaran - $totalBankOut);

        // Pilar 1: Saldo Kas Tunai Fisik Toko
        $saldoKasTunai = max(0, ($totalKasAwal + $periodePenjualanCash + $totalPemasukanLain) - $pengeluaranTunaiToko);

        $totalKekayaanToko = $saldoKasTunai + $saldoKasBank + $nilaiAsetHpp;

        $filename = 'Laporan_Arus_Kas_' . str_replace(['-', ' ', '/'], '_', $periodeLabel) . '.xls';

        $data = [
            'nama_toko'           => $namaToko,
            'profil'              => $profil,
            'periode_label'       => $periodeLabel,
            'saldo_awal'          => $saldoAwal,
            'transaksi_list'      => $transaksiList,
            'total_pemasukan'     => $totalPemasukan,
            'total_pengeluaran'   => $totalPengeluaran,
            'net_cash_flow'       => $totalPemasukan - $totalPengeluaran,
            'saldo_akhir_kas'     => $runningBalance,
            'saldo_kas_tunai'     => $saldoKasTunai,
            'saldo_kas_bank'      => $saldoKasBank,
            'total_sku'           => $totalSku,
            'total_unit'          => $totalUnit,
            'nilai_aset_hpp'      => $nilaiAsetHpp,
            'total_kekayaan_toko' => $totalKekayaanToko
        ];

        header('Content-Type: application/vnd.ms-excel; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: max-age=0');
        return view('laporan/excel_arus_kas', $data);
    }
}

