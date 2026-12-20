<?php

namespace App\Controllers;

use App\Models\BarangModel;
use App\Models\PenjualanModel;
use App\Models\MemberModel;
use App\Models\KeuanganModel;

class Pos extends BaseController
{
    private function getKasAwalHariIni()
    {
        $db = \Config\Database::connect();
        $today = date('Y-m-d');
        $idCabang = (int)(session()->get('id_cabang') ?: 1);
        $row = $db->table('data_keuangan')
            ->select('COALESCE(SUM(total), 0) as total')
            ->where("DATE(tanggal)", $today)
            ->where('id_cabang', $idCabang)
            ->groupStart()
                ->where('jenis_keuangan', 'Kas Awal')
                ->orGroupStart()
                    ->where('jenis_keuangan', 'Pemasukan')
                    ->like('nama_keuangan', 'KAS')
                    ->notLike('nama_keuangan', 'Penjualan')
                    ->notLike('nama_keuangan', 'J2')
                ->groupEnd()
            ->groupEnd()
            ->where('total >', 0)
            ->get()->getRowArray();

        $total = (float)($row['total'] ?? 0);
        return ($total > 0) ? ['total' => $total] : null;
    }

    public function index()
    {
        $penjualanModel = new PenjualanModel();
        $memberModel = new MemberModel();
        $draftModel = new \App\Models\PosDraftModel();

        $idCabang = (int)(session()->get('id_cabang') ?: 1);
        $today = date('Y-m-d');
        $kasAwalRow = $this->getKasAwalHariIni();
        $hasKasAwal = !empty($kasAwalRow);
        $nominalKasAwal = $hasKasAwal ? (float)$kasAwalRow['total'] : 0;

        $closingRow = $draftModel->getClosingRecord($idCabang, $today);
        $unmovedPastDrafts = $draftModel->getUnmovedPastDrafts($idCabang, $today);
        $unmovedDraftsTotal = array_sum(array_map(fn($d) => (float)($d['grand_total'] ?? 0), $unmovedPastDrafts));

        $db = \Config\Database::connect();
        $cabang = $db->table('cabang')->where('id', $idCabang)->get()->getRowArray()
            ?: $db->table('cabang')->where('is_pusat', 1)->get()->getRowArray();
        $cabangTelp = trim((string)($cabang['telepon'] ?? ''));
        if (empty($cabangTelp) || strpos($cabangTelp, '1115') !== false || strpos($cabangTelp, '9298') !== false) {
            $cabangTelp = '0857-7748-8367';
        }
        $cabangInfo = [
            'id'        => $idCabang,
            'nama_toko' => $cabang['nama_cabang'] ?? 'KSP Metland Cileungsi (Pusat)',
            'alamat'    => trim((string)($cabang['alamat'] ?? 'Jl. Metland Cileungsi, Blok BD.04, No.17')),
            'kota'      => trim((string)($cabang['kota'] ?? 'Cileungsi - Bogor')),
            'telepon'   => $cabangTelp,
        ];

        $data = [
            'title' => 'Mesin Kasir POS Modern',
            'no_faktur' => $penjualanModel->generateNoFaktur(),
            'members' => $memberModel->orderBy('nama', 'ASC')->findAll(),
            'has_kas_awal' => $hasKasAwal,
            'nominal_kas_awal' => $nominalKasAwal,
            'is_closed_today' => !empty($closingRow),
            'closing_row' => $closingRow,
            'unmoved_past_drafts' => $unmovedPastDrafts,
            'unmoved_drafts_total' => $unmovedDraftsTotal,
            'cabang_info' => $cabangInfo,
        ];

        return view('pos/index', $data);
    }

    public function closingStatus()
    {
        $draftModel = new \App\Models\PosDraftModel();
        $idCabang = (int)(session()->get('id_cabang') ?: 1);
        $today = date('Y-m-d');
        $closingRow = $draftModel->getClosingRecord($idCabang, $today);
        $unmovedPastDrafts = $draftModel->getUnmovedPastDrafts($idCabang, $today);

        return $this->response->setJSON([
            'status' => 'success',
            'is_closed_today' => !empty($closingRow),
            'closed_at' => $closingRow['closed_at'] ?? null,
            'unmoved_drafts_count' => count($unmovedPastDrafts),
            'unmoved_drafts_total' => array_sum(array_map(fn($d) => (float)($d['grand_total'] ?? 0), $unmovedPastDrafts)),
        ]);
    }

    /**
     * Snapshot katalog barang aktif + member untuk cache mode offline browser (IndexedDB).
     * Mematuhi privasi finansial Kasir: tanpa harga_beli, tanpa profit, dan tanpa stok akhir untuk non-admin.
     */
    public function offlineSnapshot()
    {
        $db = \Config\Database::connect();
        $idCabang = (int) (session()->get('id_cabang') ?: 1);
        $isAdmin = (strtolower((string) (session()->get('role') ?? 'kasir')) === 'admin');

        $rows = $db->table('barang b')
            ->select('b.id, b.id_barang, b.barcode, b.nama_barang, b.satuan, b.harga_beli, b.harga_jual, b.harga_grosir, b.qty_paket_a, b.hrg_paket_a, b.qty_paket_b, b.hrg_paket_b, b.qty_paket_c, b.hrg_paket_c, b.is_jerigen, b.gambar, b.path_file, COALESCE(sc.stok, b.stok) as stok_cabang')
            ->join('stok_cabang sc', 'sc.id_barang = b.id_barang AND sc.id_cabang = ' . $idCabang, 'left')
            ->where('b.status', 'Aktif')
            ->orderBy('b.nama_barang', 'ASC')
            ->get()->getResultArray();

        \App\Models\BarangModel::sanitizeImageList($rows);

        // Batch-load pending aktif untuk menghindari query N+1
        $pendingModel = new \App\Models\BarangPendingStokModel();
        $pendingRows = $db->table('barang_pending_stok bps')
            ->select('bps.id, bps.id_barang, bps.stok_pending, bps.status_persetujuan, bps.harga_beli, bps.harga_jual, bps.qty_paket_a, bps.harga_paket_a, bps.qty_paket_b, bps.harga_paket_b, bps.qty_paket_c, bps.harga_paket_c, pb.id_cabang as pembelian_cabang')
            ->join('pembelian pb', 'pb.no_beli = bps.ref_id', 'left')
            ->where('bps.status_eksekusi', 1)
            ->orderBy('bps.id', 'ASC')
            ->get()->getResultArray();

        $firstPendingByItem = [];
        $sumPendingByItem = [];
        foreach ($pendingRows as $pr) {
            $idBrg = $pr['id_barang'];
            if (!isset($firstPendingByItem[$idBrg])) {
                $firstPendingByItem[$idBrg] = $pr;
            }
            $rowCab = $pr['pembelian_cabang'] !== null ? (int) $pr['pembelian_cabang'] : $idCabang;
            if ($rowCab === $idCabang) {
                $sumPendingByItem[$idBrg] = ($sumPendingByItem[$idBrg] ?? 0.0) + (float) ($pr['stok_pending'] ?? 0);
            }
        }

        $barangs = [];
        foreach ($rows as $row) {
            $idBrg = $row['id_barang'];
            $rawStok = (float) ($row['stok_cabang'] ?? 0);
            $isLocked = false;
            $lockReason = '';

            if (isset($firstPendingByItem[$idBrg])) {
                $ap = $firstPendingByItem[$idBrg];
                if (!$pendingModel->isMasterMatchingPending($row, $ap)) {
                    $totPend = $sumPendingByItem[$idBrg] ?? (float) ($ap['stok_pending'] ?? 0);
                    $stokLama = $rawStok - $totPend;
                    $isApproved = $pendingModel->isApprovedStatus($ap['status_persetujuan'] ?? '');
                    if (($stokLama <= 0 || $rawStok <= 0) && !$isApproved) {
                        $isLocked = true;
                        $lockReason = "Sisa stok lama barang {$row['nama_barang']} telah habis (0). Perubahan harga baru belum disetujui Admin di menu Pending Update Stok.";
                    }
                }
            }

            $itemOut = [
                'id'                   => (int) $row['id'],
                'id_barang'            => $idBrg,
                'barcode'              => (string) ($row['barcode'] ?? ''),
                'nama_barang'          => (string) ($row['nama_barang'] ?? ''),
                'satuan'               => (string) ($row['satuan'] ?? 'PCS'),
                'harga_jual'           => (float) ($row['harga_jual'] ?? 0),
                'harga_grosir'         => (float) ($row['harga_grosir'] ?? 0),
                'qty_paket_a'          => (int) ($row['qty_paket_a'] ?? 0),
                'hrg_paket_a'          => (float) ($row['hrg_paket_a'] ?? 0),
                'qty_paket_b'          => (int) ($row['qty_paket_b'] ?? 0),
                'hrg_paket_b'          => (float) ($row['hrg_paket_b'] ?? 0),
                'qty_paket_c'          => (int) ($row['qty_paket_c'] ?? 0),
                'hrg_paket_c'          => (float) ($row['hrg_paket_c'] ?? 0),
                'is_jerigen'           => (int) ($row['is_jerigen'] ?? 0),
                'gambar'               => $row['gambar'] ?? null,
                'path_file'            => $row['path_file'] ?? null,
                'is_locked_unapproved' => $isLocked,
                'lock_reason'          => $lockReason,
                'stok'                 => $isAdmin ? $rawStok : null,
            ];
            $barangs[] = $itemOut;
        }

        $members = $db->table('member')
            ->select('kode_member, nama, telepon, point')
            ->orderBy('nama', 'ASC')
            ->get()->getResultArray();
        foreach ($members as &$m) {
            $m['point'] = (float) ($m['point'] ?? 0);
            $m['nilai_rupiah_poin'] = $m['point'] * 50;
            $m['vouchers'] = [];
        }
        unset($m);

        $kasAwalRow = $this->getKasAwalHariIni();

        return $this->response->setJSON([
            'status'       => 'success',
            'synced_at'    => date('Y-m-d H:i:s'),
            'id_cabang'    => $idCabang,
            'has_kas_awal' => (!empty($kasAwalRow) && (float) ($kasAwalRow['total'] ?? 0) > 0),
            'barangs'      => $barangs,
            'members'      => $members,
        ]);
    }

    public function search()
    {
        $keyword = $this->request->getGet('term') ?? '';
        $idCabang = session()->get('id_cabang') ?: 1;
        $barangModel = new BarangModel();
        $items = $barangModel->cariBarangPOS($keyword, $idCabang);

        $pendingModel = new \App\Models\BarangPendingStokModel();
        $isAdmin = (session()->get('role') === 'admin');

        foreach ($items as &$item) {
            $rawStok = (float)($item['stok'] ?? 0);
            $activePending = $pendingModel->getActivePending($item['id_barang']);
            if ($activePending) {
                // Jika seluruh harga & paket master saat ini SUDAH sama dengan harga pending, otomatis selesaikan pending
                if ($pendingModel->isMasterMatchingPending($item, $activePending)) {
                    $pendingModel->update($activePending['id'], [
                        'status_eksekusi'    => 0,
                        'status_persetujuan' => 'Setuju',
                        'catatan'            => ($activePending['catatan'] ? $activePending['catatan'] . ' | ' : '') . 'Harga master sudah sesuai (auto-closed)',
                        'updated_at'         => date('Y-m-d H:i:s')
                    ]);
                    $activePending = null;
                }
            }
            if ($activePending) {
                $breakdown = $pendingModel->getStokLamaBreakdown($item['id_barang'], $idCabang, $rawStok);
                $stokLama = $breakdown['stok_lama'];
                $statusPersetujuan = trim((string) $activePending['status_persetujuan']);
                $isApproved = $pendingModel->isApprovedStatus($statusPersetujuan);
                $isOldStockDepleted = ($stokLama <= 0 || $rawStok <= 0);

                if ($isOldStockDepleted && !$isApproved) {
                    $item['is_locked_unapproved'] = true;
                    $item['lock_reason'] = "Sisa stok lama barang {$item['nama_barang']} telah habis (0). Perubahan harga baru belum disetujui Admin di menu Pending Update Stok. Barang ini dikunci dan tidak dapat dijual!";
                }
            }

            if (!$isAdmin) {
                // Sembunyikan stok akhir dari kasir / non-admin
                $item['stok'] = null;
            }
        }

        return $this->response->setJSON($items);
    }

    public function searchMember()
    {
        $keyword = trim((string) $this->request->getGet('term'));
        $db = \Config\Database::connect();
        
        $builder = $db->table('member');
        if (!empty($keyword)) {
            $builder->groupStart()
                    ->like('nama', $keyword)
                    ->orLike('telepon', $keyword)
                    ->orLike('kode_member', $keyword)
                    ->groupEnd();
        }
        $members = $builder->orderBy('nama', 'ASC')->limit(10)->get()->getResultArray();

        // Sertakan info voucher aktif & nilai rupiah poin
        foreach ($members as &$m) {
            $m['nilai_rupiah_poin'] = (float)$m['point'] * 50; // 1 Poin = Rp 50
            $m['vouchers'] = $db->table('voucher')
                ->where('kode_member', $m['kode_member'])
                ->where('is_aktif', 1)
                ->orderBy('nilai_voucher', 'DESC')
                ->get()
                ->getResultArray();
        }

        return $this->response->setJSON($members);
    }

    public function getMemberVouchers($kodeMember)
    {
        $db = \Config\Database::connect();
        $member = $db->table('member')->where('kode_member', $kodeMember)->get()->getRowArray();
        if (!$member) {
            return $this->response->setStatusCode(404)->setJSON(['status' => 'error', 'message' => 'Member tidak ditemukan']);
        }

        $vouchers = $db->table('voucher')
            ->where('kode_member', $kodeMember)
            ->where('is_aktif', 1)
            ->orderBy('nilai_voucher', 'DESC')
            ->get()->getResultArray();

        $point = (float)($member['point'] ?? 0);
        $kuotaVoucherRp = $point * 50; // 1 Poin = Rp 50

        return $this->response->setJSON([
            'status'            => 'success',
            'kode_member'       => $kodeMember,
            'nama_member'       => $member['nama'],
            'telepon'           => $member['telepon'],
            'point'             => $point,
            'kuota_voucher_rp'  => $kuotaVoucherRp,
            'vouchers'          => $vouchers,
            'voucher_count'     => count($vouchers)
        ]);
    }

    public function tukarPoinMember()
    {
        $db = \Config\Database::connect();
        $db->transStart();

        $kodeMember = trim((string)($this->request->getPost('kode_member') ?? ''));
        $pointTukar = (float)($this->request->getPost('point_tukar') ?? 0);

        if (empty($kodeMember)) {
            return $this->response->setStatusCode(400)->setJSON([
                'status' => 'error',
                'message' => 'Member belum dipilih!'
            ]);
        }

        if ($pointTukar <= 0) {
            return $this->response->setStatusCode(400)->setJSON([
                'status' => 'error',
                'message' => 'Jumlah poin yang ditukar harus lebih dari 0!'
            ]);
        }

        $member = $db->table('member')->where('kode_member', $kodeMember)->get()->getRowArray();
        if (!$member) {
            return $this->response->setStatusCode(404)->setJSON([
                'status' => 'error',
                'message' => 'Data member tidak ditemukan!'
            ]);
        }

        $currentPoint = (float)($member['point'] ?? 0);
        if ($currentPoint < $pointTukar) {
            return $this->response->setStatusCode(400)->setJSON([
                'status' => 'error',
                'message' => "Poin member tidak mencukupi! Saldo poin: " . number_format($currentPoint, 0, ',', '.') . " Poin."
            ]);
        }

        $nilaiVoucher = $pointTukar * 50; // 1 Poin = Rp 50
        $voucherModel = new \App\Models\VoucherModel();
        $kodeVoucher = $voucherModel->generateKodeVoucher($kodeMember);
        $namaVoucher = "Voucher Belanja POS " . date('d/m/Y') . " Member: " . $member['nama'];

        // 1. Potong Poin Member
        $sisaPoin = $currentPoint - $pointTukar;
        $db->table('member')->where('kode_member', $kodeMember)->update(['point' => $sisaPoin]);

        // 2. Terbitkan Voucher Baru untuk Member
        $voucherData = [
            'kode_voucher'   => $kodeVoucher,
            'nama_voucher'   => $namaVoucher,
            'tgl_voucher'    => date('Y-m-d'),
            'kode_member'    => $kodeMember,
            'nama_member'    => $member['nama'],
            'point_ditukar'  => $pointTukar,
            'nilai_voucher'  => $nilaiVoucher,
            'is_aktif'       => 1,
            'created_at'     => date('Y-m-d H:i:s')
        ];
        $voucherModel->insert($voucherData);

        $db->transComplete();

        if ($db->transStatus() === false) {
            return $this->response->setStatusCode(500)->setJSON([
                'status' => 'error',
                'message' => 'Gagal menerbitkan voucher poin member!'
            ]);
        }

        return $this->response->setJSON([
            'status'            => 'success',
            'message'           => "Voucher {$kodeVoucher} senilai Rp " . number_format($nilaiVoucher, 0, ',', '.') . " berhasil diterbitkan!",
            'voucher'           => $voucherData,
            'sisa_point'        => $sisaPoin,
            'kuota_voucher_rp'  => $sisaPoin * 50
        ]);
    }

    public function simpanTransaksi()
    {
        // 1. Validasi Wajib Kas Awal Hari Ini (SOP Kasir & Alur FrmJual VB6)
        $kasAwalRow = $this->getKasAwalHariIni();
        if (empty($kasAwalRow) || (float)$kasAwalRow['total'] <= 0) {
            return $this->response->setStatusCode(400)->setJSON([
                'status' => 'error',
                'require_kas_awal' => true,
                'message' => 'Uang Kas Kasir masih Rp 0! Kasir wajib menginput saldo kas awal laci hari ini terlebih dahulu untuk uang kembalian konsumen sebelum melakukan transaksi penjualan.'
            ]);
        }

        $db = \Config\Database::connect();
        $userCode = session()->get('kode_user') ?? 'KASIR1';
        $idCabang = (int)(session()->get('id_cabang') ?: 1);
        $today = date('Y-m-d');
        $draftModel = new \App\Models\PosDraftModel();
        $isClosedToday = $draftModel->isClosedOnDate($idCabang, $today);

        $json = $this->request->getJSON(true);
        if (!$json || empty($json['items'])) {
            return $this->response->setStatusCode(400)->setJSON([
                'status' => 'error',
                'message' => 'Keranjang belanja masih kosong!'
            ]);
        }

        // 1.1 Named Lock & Read Committed: Serialisasi request bersamaan dari kasir/cabang yang sama
        $isMysql = (strpos(strtolower($db->DBDriver), 'mysql') !== false);
        $lockName = 'pos_tx_lock_' . md5($userCode . '_' . $idCabang);
        if ($isMysql) {
            try {
                $db->query("SET TRANSACTION ISOLATION LEVEL READ COMMITTED;");
            } catch (\Throwable $e) {}
            $db->query("SELECT GET_LOCK(?, 10)", [$lockName]);
        }

        try {
            // 1.2 Idempotency Check: Cek apakah token transaksi dari client sudah pernah diproses (baik reguler maupun draft)
            $clientToken = !empty($json['client_token']) ? trim((string)$json['client_token']) : null;
            if ($clientToken) {
                $tokenMatch = $db->table('penjualan')
                    ->groupStart()
                        ->where('client_token', $clientToken)
                        ->orLike('catatan', '[TOKEN:' . $clientToken . ']')
                    ->groupEnd()
                    ->orderBy('id', 'DESC')
                    ->get()->getRowArray();

                if ($tokenMatch) {
                    return $this->response->setJSON([
                        'status' => 'success',
                        'is_draft' => false,
                        'message' => 'Transaksi berhasil diproses!',
                        'no_faktur' => $tokenMatch['no_faktur'],
                        'grand_total' => (float)$tokenMatch['grand_total'],
                        'raw_total' => (float)$tokenMatch['grand_total'],
                        'pembulatan' => 0,
                        'bayar' => (float)$tokenMatch['bayar'],
                        'kembalian' => (float)$tokenMatch['kembalian'],
                        'is_member' => !empty($tokenMatch['kode_member']),
                        'wa_auto_sent' => false,
                        'wa_send_msg' => ''
                    ]);
                }

                $draftTokenMatch = $db->table('pos_draft_transaksi')
                    ->where('client_token', $clientToken)
                    ->orderBy('id', 'DESC')
                    ->get()->getRowArray();

                if ($draftTokenMatch) {
                    return $this->response->setJSON([
                        'status' => 'success',
                        'is_draft' => true,
                        'message' => 'Transaksi Draft pasca-closing berhasil disimpan untuk hari esok!',
                        'no_faktur' => $draftTokenMatch['no_draft'],
                        'grand_total' => (float)$draftTokenMatch['grand_total'],
                        'raw_total' => (float)$draftTokenMatch['grand_total'],
                        'pembulatan' => 0,
                        'bayar' => (float)$draftTokenMatch['bayar'],
                        'kembalian' => (float)$draftTokenMatch['kembalian'],
                        'is_member' => !empty($draftTokenMatch['kode_member']),
                        'wa_auto_sent' => false,
                        'wa_send_msg' => ''
                    ]);
                }
            }

            // Hitung kalkulasi item terlebih dahulu sebelum transaksi & pemotongan stok
            $totalItem = count($json['items']);
            $totalQty = 0;
            $subtotal = 0;
            $totalProfit = 0;
            $itemHolders = [];

            foreach ($json['items'] as $item) {
                $barang = $db->table('barang')->where('id_barang', $item['id_barang'])->get()->getRowArray();
                if (!$barang) continue;

                if (($barang['status'] ?? '') !== 'Aktif') {
                    $db->transRollback();
                    return $this->response->setStatusCode(400)->setJSON([
                        'status' => 'error',
                        'message' => "Barang '" . ($barang['nama_barang'] ?? $item['id_barang']) . "' masih berstatus Pending atau tidak aktif sehingga tidak dapat dijual!"
                    ]);
                }

                $qty = (float) $item['qty'];
                $hargaJual = (float) $item['harga_jual'];
                $hargaBeli = (float) $barang['harga_beli'];
                $itemSubtotal = $qty * $hargaJual;
                $itemProfit = ($hargaJual - $hargaBeli) * $qty;

                $totalQty += $qty;
                $subtotal += $itemSubtotal;
                $totalProfit += $itemProfit;

                $itemHolders[] = [
                    'id_barang' => $item['id_barang'],
                    'nama_barang' => $barang['nama_barang'],
                    'satuan' => $barang['satuan'] ?? 'PCS',
                    'harga_beli' => $hargaBeli,
                    'harga_jual' => $hargaJual,
                    'qty' => $qty,
                    'subtotal' => $itemSubtotal,
                    'profit' => $itemProfit,
                    'barang_master' => $barang,
                ];
            }

            $diskon = (float) str_replace(['.', ',', ' '], '', (string)($json['diskon'] ?? 0));
            $potonganJerigen = (float) ($json['potongan_tukar_jerigen'] ?? 0);
            $kodeVoucher = !empty($json['kode_voucher']) ? trim((string)$json['kode_voucher']) : null;
            $potonganVoucher = 0;

            // Validasi Voucher Point Member
            if (!empty($kodeVoucher)) {
                $vch = $db->table('voucher')
                    ->where('kode_voucher', $kodeVoucher)
                    ->where('is_aktif', 1)
                    ->get()->getRowArray();

                if ($vch) {
                    if (!empty($json['kode_member']) && !empty($vch['kode_member']) && $vch['kode_member'] !== $json['kode_member']) {
                        return $this->response->setStatusCode(400)->setJSON([
                            'status' => 'error',
                            'message' => 'Voucher ' . $kodeVoucher . ' bukan milik member yang dipilih!'
                        ]);
                    }
                    $maxPotongan = max(0, $subtotal - $diskon - $potonganJerigen);
                    $potonganVoucher = min((float)$vch['nilai_voucher'], $maxPotongan);
                } else {
                    return $this->response->setStatusCode(400)->setJSON([
                        'status' => 'error',
                        'message' => 'Voucher ' . $kodeVoucher . ' tidak aktif atau sudah pernah digunakan!'
                    ]);
                }
            }

            $rawGrandTotal = max(0, $subtotal - $diskon - $potonganJerigen - $potonganVoucher);
            $grandTotal = roundPosTotal($rawGrandTotal);
            $pembulatan = $grandTotal - $rawGrandTotal;

            $bayar = (float) str_replace(['.', ',', ' '], '', (string)($json['bayar'] ?? 0));
            $kembalian = $bayar - $grandTotal;

            // 1.3 Debounce Check: Cek transaksi terakhir kasir ini dalam window 30 detik
            // Dilewati untuk sinkronisasi antrean offline (karena 2 transaksi identik bisa tersimpan offline & disinkron berurutan;
            // duplikasi sudah dijaga ketat oleh idempotency check client_token di atas)
            $isOfflineSync = !empty($json['is_offline_sync']);
            if (!$isOfflineSync && $isClosedToday) {
                $lastDraftTx = $db->table('pos_draft_transaksi')
                    ->where('kode_user', $userCode)
                    ->where('id_cabang', $idCabang)
                    ->orderBy('id', 'DESC')
                    ->limit(1)
                    ->get()->getRowArray();

                if ($lastDraftTx) {
                    $txTime = strtotime($lastDraftTx['created_at'] ?? $lastDraftTx['waktu_input'] ?? '');
                    $timeDiff = abs(time() - $txTime);
                    if ($timeDiff <= 30 && (float)$lastDraftTx['grand_total'] == $grandTotal && (int)$lastDraftTx['total_item'] == $totalItem && (float)$lastDraftTx['total_qty'] == $totalQty) {
                        return $this->response->setJSON([
                            'status' => 'success',
                            'is_draft' => true,
                            'message' => 'Transaksi Draft pasca-closing berhasil disimpan untuk hari esok!',
                            'no_faktur' => $lastDraftTx['no_draft'],
                            'grand_total' => (float)$lastDraftTx['grand_total'],
                            'raw_total' => (float)$lastDraftTx['grand_total'],
                            'pembulatan' => 0,
                            'bayar' => (float)$lastDraftTx['bayar'],
                            'kembalian' => (float)$lastDraftTx['kembalian'],
                            'is_member' => !empty($lastDraftTx['kode_member']),
                            'wa_auto_sent' => false,
                            'wa_send_msg' => ''
                        ]);
                    }
                }
            } elseif (!$isOfflineSync) {
                $lastTx = $db->table('penjualan')
                    ->where('kode_user', $userCode)
                    ->where('id_cabang', $idCabang)
                    ->orderBy('id', 'DESC')
                    ->limit(1)
                    ->get()->getRowArray();

                if ($lastTx) {
                    $txTime = strtotime($lastTx['created_at'] ?? $lastTx['tanggal'] ?? '');
                    $timeDiff = abs(time() - $txTime);
                    if ($timeDiff <= 30 && (float)$lastTx['grand_total'] == $grandTotal && (int)$lastTx['total_item'] == $totalItem && (float)$lastTx['total_qty'] == $totalQty) {
                        return $this->response->setJSON([
                            'status' => 'success',
                            'is_draft' => false,
                            'message' => 'Transaksi berhasil diproses!',
                            'no_faktur' => $lastTx['no_faktur'],
                            'grand_total' => (float)$lastTx['grand_total'],
                            'raw_total' => (float)$lastTx['grand_total'],
                            'pembulatan' => 0,
                            'bayar' => (float)$lastTx['bayar'],
                            'kembalian' => (float)$lastTx['kembalian'],
                            'is_member' => !empty($lastTx['kode_member']),
                            'wa_auto_sent' => false,
                            'wa_send_msg' => ''
                        ]);
                    }
                }
            }

            $db->transStart();

            $penjualanModel = new PenjualanModel();
            $noFaktur = $isClosedToday ? $draftModel->generateNoDraft() : $penjualanModel->generateNoFaktur();

            $detailRecords = [];
            $kartuStokRecords = [];
            $stokCabangModel = new \App\Models\StokCabangModel();
            $pendingModel = new \App\Models\BarangPendingStokModel();
            $promotedItems = [];
            $unapprovedZeroStockAlerts = [];

            foreach ($itemHolders as $item) {
                $detailRecords[] = [
                    'no_faktur' => $noFaktur,
                    'id_barang' => $item['id_barang'],
                    'nama_barang' => $item['nama_barang'],
                    'harga_beli' => $item['harga_beli'],
                    'harga_jual' => $item['harga_jual'],
                    'qty' => $item['qty'],
                    'subtotal' => $item['subtotal'],
                    'profit' => $item['profit'],
                ];

                // Potong stok barang di cabang aktif
                $sisaStok = $stokCabangModel->updateStok($item['id_barang'], $idCabang, -$item['qty']);

                // Update akumulasi stok di tabel master barang (untuk konsolidasi total)
                $db->query("UPDATE barang SET stok = (SELECT COALESCE(SUM(stok), 0) FROM stok_cabang WHERE id_barang = ?) WHERE id_barang = ?", [$item['id_barang'], $item['id_barang']]);

                // SOP OPSI 3: Cek apakah barang memiliki pending update harga / stok
                $activePending = $pendingModel->getActivePending($item['id_barang']);
                if ($activePending) {
                    // Jika seluruh harga & paket master saat ini SUDAH identik dengan harga pending, otomatis selesaikan pending
                    if ($pendingModel->isMasterMatchingPending($item['barang_master'], $activePending)) {
                        $pendingModel->update($activePending['id'], [
                            'status_eksekusi'    => 0,
                            'status_persetujuan' => 'Setuju',
                            'catatan'            => ($activePending['catatan'] ? $activePending['catatan'] . ' | ' : '') . 'Harga master sudah sesuai (auto-closed)',
                            'updated_at'         => date('Y-m-d H:i:s')
                        ]);
                        $activePending = null;
                    }
                }
                if ($activePending) {
                    $breakdown = $pendingModel->getStokLamaBreakdown($item['id_barang'], $idCabang, (float)$sisaStok);
                    $sisaStokLama = $breakdown['stok_lama'];
                    $statusPersetujuan = trim((string) $activePending['status_persetujuan']);
                    $isApproved = $pendingModel->isApprovedStatus($statusPersetujuan);

                    if ($sisaStokLama <= 0 || $sisaStok <= 0) {
                        if ($isApproved) {
                            // Status SUDAH disetujui Admin: Auto-promote harga baru ke master barang sekarang juga!
                            try {
                                $promoteRes = $pendingModel->executePromoteToMaster($item['id_barang'], 'POS_AUTO_PROMOTE');
                                if ($promoteRes['success'] ?? false) {
                                    $promotedItems[] = [
                                        'id_barang'       => $item['id_barang'],
                                        'nama_barang'     => $item['nama_barang'],
                                        'harga_jual_baru' => (float)$activePending['harga_jual']
                                    ];
                                }
                            } catch (\Throwable $promEx) {
                                log_message('error', 'Auto promote failed for ' . $item['id_barang'] . ': ' . $promEx->getMessage());
                                \App\Models\SystemErrorModel::captureException($promEx, 500, 'POS');
                            }
                        } else {
                            // Status BELUM disetujui Admin:
                            // Berikan notifikasi bahwa sisa stok lama sudah 0 dan barang dikunci untuk transaksi selanjutnya
                            $unapprovedZeroStockAlerts[] = [
                                'id_barang'   => $item['id_barang'],
                                'nama_barang' => $item['nama_barang'],
                                'message'     => "Sisa stok lama barang [{$item['id_barang']}] {$item['nama_barang']} telah habis (0). Perubahan harga baru belum disetujui Admin di menu Pending Update Stok. Barang ini dikunci dan tidak dapat dijual untuk transaksi selanjutnya sampai disetujui Admin."
                            ];
                        }
                    }
                }

                // Catat ke kartu stok
                $kartuStokRecords[] = [
                    'tanggal' => date('Y-m-d H:i:s'),
                    'id_barang' => $item['id_barang'],
                    'tipe' => 'KELUAR',
                    'no_referensi' => $noFaktur,
                    'masuk' => 0,
                    'keluar' => $item['qty'],
                    'sisa' => $sisaStok,
                    'keterangan' => 'Penjualan Kasir ' . $noFaktur . ' (Cabang #' . $idCabang . ')'
                ];
            }

            $nowTs = date('Y-m-d H:i:s');
            if ($isOfflineSync && !empty($json['offline_timestamp'])) {
                $parsedTs = strtotime((string) $json['offline_timestamp']);
                // Terima timestamp transaksi offline hanya jika valid, tidak > 5 menit di masa depan, dan <= 7 hari ke belakang
                if ($parsedTs !== false && $parsedTs <= (time() + 300) && $parsedTs >= (time() - 7 * 86400)) {
                    $nowTs = date('Y-m-d H:i:s', $parsedTs);
                }
            }
            $offlineRef = ($isOfflineSync && !empty($json['offline_ref'])) ? preg_replace('/[^A-Za-z0-9\-_]/', '', (string) $json['offline_ref']) : '';
            $catatanTag = ($clientToken ? ' [TOKEN:' . $clientToken . ']' : '') . ($offlineRef !== '' ? ' [OFFLINE-SYNC:' . $offlineRef . ']' : '');
            if ($isClosedToday) {
                // Mode Draft Pasca-Closing: simpan ke pos_draft_transaksi (TIDAK menambah omzet / data_keuangan hari ini)
                $draftPayload = [
                    'id_cabang'              => $idCabang,
                    'no_draft'               => $noFaktur,
                    'tanggal_draft'          => $today,
                    'tanggal_target'         => date('Y-m-d', strtotime($today . ' +1 day')),
                    'waktu_input'            => $nowTs,
                    'kode_user'              => $userCode,
                    'nama_kasir'             => session()->get('nama_user') ?? 'Kasir Utama',
                    'kode_member'            => !empty($json['kode_member']) ? $json['kode_member'] : null,
                    'total_item'             => $totalItem,
                    'total_qty'              => $totalQty,
                    'subtotal'               => $subtotal,
                    'diskon'                 => $diskon,
                    'potongan_tukar_jerigen' => $potonganJerigen,
                    'kode_voucher'           => $kodeVoucher,
                    'potongan_voucher'       => $potonganVoucher,
                    'grand_total'            => $grandTotal,
                    'bayar'                  => $bayar,
                    'kembalian'              => $kembalian >= 0 ? $kembalian : 0,
                    'metode_bayar'           => $json['metode_bayar'] ?? 'Cash',
                    'no_kartu'               => $json['no_kartu'] ?? null,
                    'total_profit'           => $totalProfit,
                    'client_token'           => $clientToken,
                    'catatan'                => trim(($json['catatan'] ?? '') . $catatanTag),
                    'status'                 => 'Draft',
                    'created_at'             => $nowTs,
                ];
                $db->table('pos_draft_transaksi')->insert($draftPayload);
                $idDraft = (int) $db->insertID();

                if (!empty($detailRecords)) {
                    $draftDetailRecords = array_map(function ($dr) use ($idDraft, $noFaktur) {
                        return [
                            'id_draft'    => $idDraft,
                            'no_draft'    => $noFaktur,
                            'id_barang'   => $dr['id_barang'],
                            'nama_barang' => $dr['nama_barang'],
                            'harga_beli'  => $dr['harga_beli'],
                            'harga_jual'  => $dr['harga_jual'],
                            'qty'         => $dr['qty'],
                            'subtotal'    => $dr['subtotal'],
                            'profit'      => $dr['profit'],
                        ];
                    }, $detailRecords);
                    $db->table('pos_draft_detail')->insertBatch($draftDetailRecords);
                }
            } else {
                // Insert Master Penjualan Reguler
                $db->table('penjualan')->insert([
                    'id_cabang' => $idCabang,
                    'no_faktur' => $noFaktur,
                    'tanggal' => $nowTs,
                    'kode_user' => $userCode,
                    'nama_kasir' => session()->get('nama_user') ?? 'Kasir Utama',
                    'kode_member' => $json['kode_member'] ?: null,
                    'total_item' => $totalItem,
                    'total_qty' => $totalQty,
                    'subtotal' => $subtotal,
                    'diskon' => $diskon,
                    'potongan_tukar_jerigen' => $potonganJerigen,
                    'kode_voucher' => $kodeVoucher,
                    'potongan_voucher' => $potonganVoucher,
                    'grand_total' => $grandTotal,
                    'bayar' => $bayar,
                    'kembalian' => $kembalian >= 0 ? $kembalian : 0,
                    'metode_bayar' => $json['metode_bayar'] ?? 'Cash',
                    'no_kartu' => $json['no_kartu'] ?? null,
                    'total_profit' => $totalProfit,
                    'client_token' => $clientToken,
                    'catatan' => trim(($json['catatan'] ?? '') . $catatanTag),
                    'created_at' => $nowTs,
                ]);

                // Insert Details
                if (!empty($detailRecords)) {
                    $db->table('penjualan_detail')->insertBatch($detailRecords);
                }

                // Catat ke Arus Kas
                $db->table('data_keuangan')->insert([
                    'id_cabang' => $idCabang,
                    'tanggal' => $nowTs,
                    'jenis_keuangan' => 'Pemasukan',
                    'nama_keuangan' => 'Penjualan ' . $noFaktur . ' (' . ($json['metode_bayar'] ?? 'Cash') . ')',
                    'total' => $grandTotal,
                    'keterangan' => 'Kasir POS (' . (session()->get('nama_cabang') ?? 'Cabang') . ')',
                    'kode_user' => session()->get('kode_user') ?? 'KASIR1'
                ]);
            }

            // Jika ada voucher yang digunakan, tandai terpakai
            if (!empty($kodeVoucher)) {
                $db->table('voucher')->where('kode_voucher', $kodeVoucher)->update([
                    'is_aktif' => 0,
                    'no_faktur_terpakai' => $noFaktur,
                    'tgl_terpakai' => $nowTs
                ]);
            }

            // Insert Kartu Stok
            if (!empty($kartuStokRecords)) {
                $db->table('kartu_stok')->insertBatch($kartuStokRecords);
            }

            // Catat ke Audit Trail
            if ($isClosedToday) {
                \App\Models\AuditLogModel::log('TRANSAKSI_POS_DRAFT', 'POS', "Draft Penjualan Pasca-Closing {$noFaktur} senilai Rp " . number_format($grandTotal, 0, ',', '.') . " (" . ($json['metode_bayar'] ?? 'Cash') . ") untuk hari esok oleh " . (session()->get('nama_user') ?? 'Kasir'), null, ['no_draft' => $noFaktur, 'grand_total' => $grandTotal, 'total_item' => $totalItem], $idCabang);
            } else {
                \App\Models\AuditLogModel::log('TRANSAKSI_POS', 'POS', "Penjualan Faktur {$noFaktur} senilai Rp " . number_format($grandTotal, 0, ',', '.') . " (" . ($json['metode_bayar'] ?? 'Cash') . ") oleh " . (session()->get('nama_user') ?? 'Kasir'), null, ['no_faktur' => $noFaktur, 'grand_total' => $grandTotal, 'total_item' => $totalItem], $idCabang);
            }

            // Ambil profil cabang / toko untuk struk & WA
            $cabang = $db->table('cabang')->where('id', $idCabang)->get()->getRowArray()
                ?: $db->table('cabang')->where('is_pusat', 1)->get()->getRowArray();
            $cabangTelp = trim((string)($cabang['telepon'] ?? ''));
            if (empty($cabangTelp) || strpos($cabangTelp, '1115') !== false || strpos($cabangTelp, '9298') !== false) {
                $cabangTelp = '0857-7748-8367';
            }
            $profil = [
                'nama_toko'    => $cabang['nama_cabang'] ?? 'KSP Metland Cileungsi (Pusat)',
                'alamat_1'     => $cabang['alamat'] ?? 'Jl. Metland Cileungsi, Blok BD.04, No.17',
                'alamat_2'     => $cabang['kota'] ?? 'Cileungsi - Bogor',
                'telepon'      => $cabangTelp,
                'footer_struk' => $cabang['footer_struk'] ?? 'Terima Kasih Atas Kunjungan Anda!'
            ];

            // Jika ada member, tambah point & total belanja dan siapkan data WA
            $memberData = null;
            $totalPoin = 0;
            $waUrl = null;
            $waText = null;
            $waAutoSent = false;
            $waSendMsg = '';

            if (!empty($json['kode_member'])) {
                $memberData = $db->table('member')->where('kode_member', $json['kode_member'])->get()->getRowArray();
                $pointTambah = floor($grandTotal / 10000); // 1 point per 10rb
                $totalPoin = ($memberData['point'] ?? 0) + $pointTambah;

                $db->query("UPDATE member SET point = point + ?, total_belanja = total_belanja + ? WHERE kode_member = ?", [
                    $pointTambah, $grandTotal, $json['kode_member']
                ]);

                // Susun pesan WhatsApp dengan FORMAT STRUK THERMAL 100% IDENTIK DENGAN PRINT PREVIEW POS
                $phoneRaw = $memberData['telepon'] ?? '';
                $phoneClean = preg_replace('/[^0-9]/', '', $phoneRaw);
                if (str_starts_with($phoneClean, '0')) {
                    $phoneClean = '62' . substr($phoneClean, 1);
                }

                $txDataForReceipt = [
                    'no_faktur'              => $noFaktur,
                    'nama_kasir'             => session()->get('nama_user') ?? 'Kasir',
                    'tanggal'                => $nowTs,
                    'total_item'             => $totalItem,
                    'total_qty'              => $totalQty,
                    'subtotal'               => $subtotal,
                    'diskon'                 => $diskon,
                    'potongan_tukar_jerigen' => $potonganJerigen,
                    'potongan_voucher'       => $potonganVoucher,
                    'grand_total'            => $grandTotal,
                    'bayar'                  => $bayar,
                    'kembalian'              => $kembalian >= 0 ? $kembalian : 0,
                    'metode_bayar'           => $json['metode_bayar'] ?? 'Cash',
                    'kode_member'            => $json['kode_member'],
                ];

                // Generate gambar PNG struk penjualan penuh berlogo (identik fitur Capture WA) agar rapi di WhatsApp HP pembeli
                $receiptPlain = self::formatThermalText($txDataForReceipt, $itemHolders, $profil, ['point' => $totalPoin]);
                $strukPngPath = \App\Libraries\StrukImageRenderer::renderThermalReceiptPng($receiptPlain, $noFaktur);

                $receiptUrl = 'https://kios-sabun-parfum.up.railway.app/pos/cetak-struk/' . $noFaktur;
                if (!empty($_SERVER['HTTP_HOST']) && strpos($_SERVER['HTTP_HOST'], 'railway') !== false) {
                    $receiptUrl = base_url('pos/cetak-struk/' . $noFaktur);
                }

                // File logo gambar sebagai fallback jika GD belum tersedia
                $localLogo = FCPATH . 'assets/images/logo_ksp_thermal.png';
                $publicLogo = 'https://raw.githubusercontent.com/Rudiyono82/kios-sabun-pos/main/public/assets/images/logo_ksp_thermal.png';
                $logoMedia = file_exists($localLogo) ? $localLogo : $publicLogo;

                // Prioritaskan kirim file gambar PNG struk utuh; caption teks dibuat ringkas tanpa garis panjang yg turun baris
                $mediaToSend = ($strukPngPath && file_exists($strukPngPath)) ? $strukPngPath : $logoMedia;
                $waText = self::formatWaCaptionText($txDataForReceipt, $itemHolders, $profil, ['point' => $totalPoin, 'nama' => $memberData['nama'] ?? ''], $receiptUrl);

                if (!empty($phoneClean) && strlen($phoneClean) >= 8) {
                    $waUrl = 'https://api.whatsapp.com/send?phone=' . $phoneClean . '&text=' . rawurlencode($waText);

                    // OTOMATIS KIRIM LANGSUNG VIA WHATSAPP GATEWAY (OPSI A / OPSI B)
                    try {
                        $waSendResult = \App\Libraries\WaGateway::send($phoneClean, $waText, $mediaToSend);
                        if (!empty($waSendResult['success'])) {
                            $waAutoSent = true;
                            $waSendMsg = 'Struk belanja telah otomatis terkirim langsung ke WhatsApp member (' . $phoneClean . ')!';
                        } else {
                            $waAutoSent = false;
                            $waSendMsg = $waSendResult['message'] ?? 'WhatsApp Gateway belum terhubung.';
                        }
                    } catch (\Throwable $e) {
                        $waAutoSent = false;
                        $waSendMsg = 'Koneksi Gateway bermasalah: ' . $e->getMessage();
                    }
                }
            }

            $db->transComplete();

            if ($db->transStatus() === false) {
                \App\Models\SystemErrorModel::capture('ERROR', 'CONTROLLER', 'POS', 'Transaksi penjualan POS gagal disimpan dan di-rollback oleh database.', ['payload' => $json]);
                return $this->response->setStatusCode(500)->setJSON([
                    'status' => 'error',
                    'message' => 'Gagal memproses transaksi penjualan!'
                ]);
            }

            return $this->response->setJSON([
                'status' => 'success',
                'is_draft' => $isClosedToday,
                'message' => $isClosedToday ? 'Transaksi Draft pasca-closing berhasil disimpan untuk hari esok!' : 'Transaksi berhasil diproses!',
                'no_faktur' => $noFaktur,
                'grand_total' => $grandTotal,
                'raw_total' => $rawGrandTotal,
                'pembulatan' => $pembulatan,
                'bayar' => $bayar,
                'kembalian' => $kembalian,
                'is_member' => !empty($json['kode_member']),
                'member_nama' => $memberData['nama'] ?? null,
                'member_phone' => $memberData['telepon'] ?? null,
                'wa_url' => $waUrl,
                'wa_text' => $waText,
                'wa_auto_sent' => $waAutoSent,
                'wa_send_msg' => $waSendMsg,
                'promoted_items' => $promotedItems,
                'unapproved_zero_stock_alerts' => $unapprovedZeroStockAlerts
            ]);
        } finally {
            if ($isMysql) {
                try {
                    $db->query("SELECT RELEASE_LOCK(?)", [$lockName]);
                } catch (\Throwable $e) {}
            }
        }
    }

    public function cetakStruk($noFaktur)
    {
        $db = \Config\Database::connect();
        $isDraft = false;
        $noFakturFinal = null;
        $penjualan = $db->table('penjualan')->where('no_faktur', $noFaktur)->get()->getRowArray();

        if ($penjualan) {
            $items = $db->table('penjualan_detail')->where('no_faktur', $noFaktur)->get()->getResultArray();
        } else {
            $draftModel = new \App\Models\PosDraftModel();
            $draftBundle = $draftModel->getDraftDetailByNo($noFaktur);
            if (!$draftBundle) {
                return 'Faktur tidak ditemukan!';
            }
            $dr = $draftBundle['draft'];
            $isDraft = true;
            $noFakturFinal = $dr['no_faktur_final'] ?? null;
            $penjualan = [
                'id_cabang'              => $dr['id_cabang'],
                'no_faktur'              => $dr['no_draft'],
                'tanggal'                => $dr['waktu_input'],
                'kode_user'              => $dr['kode_user'],
                'nama_kasir'             => $dr['nama_kasir'],
                'kode_member'            => $dr['kode_member'],
                'total_item'             => $dr['total_item'],
                'total_qty'              => $dr['total_qty'],
                'subtotal'               => $dr['subtotal'],
                'diskon'                 => $dr['diskon'],
                'potongan_tukar_jerigen' => $dr['potongan_tukar_jerigen'],
                'kode_voucher'           => $dr['kode_voucher'],
                'potongan_voucher'       => $dr['potongan_voucher'],
                'grand_total'            => $dr['grand_total'],
                'bayar'                  => $dr['bayar'],
                'kembalian'              => $dr['kembalian'],
                'metode_bayar'           => $dr['metode_bayar'],
            ];
            $items = $draftBundle['items'];
        }
        
        // Prioritaskan informasi cabang tempat transaksi dibuat
        $cabang = null;
        if (!empty($penjualan['id_cabang'])) {
            $cabang = $db->table('cabang')->where('id', $penjualan['id_cabang'])->get()->getRowArray();
        }
        if (!$cabang) {
            $cabang = $db->table('cabang')->where('is_pusat', 1)->get()->getRowArray();
        }

        $profil = $db->table('profil_toko')->get()->getRowArray();
        if ($cabang) {
            $cabangTelp = trim((string)($cabang['telepon'] ?? ''));
            if (empty($cabangTelp) || strpos($cabangTelp, '1115') !== false || strpos($cabangTelp, '9298') !== false) {
                $cabangTelp = '0857-7748-8367';
            }
            $profil = [
                'nama_toko'    => $cabang['nama_cabang'],
                'alamat_1'     => $cabang['alamat'],
                'alamat_2'     => $cabang['kota'],
                'telepon'      => $cabangTelp,
                'footer_struk' => $cabang['footer_struk'] ?? ($profil['footer_struk'] ?? 'Terima Kasih atas Kunjungan Anda!')
            ];
        }

        $data = [
            'penjualan'       => $penjualan,
            'items'           => $items,
            'profil'          => $profil,
            'cabang'          => $cabang,
            'is_draft'        => $isDraft,
            'no_faktur_final' => $noFakturFinal,
        ];

        return view('pos/struk', $data);
    }

    /**
     * Pindahkan satu transaksi Draft pasca-closing ke penjualan POS hari ini.
     * Stok TIDAK dipotong ulang karena sudah dipotong saat Draft dibuat.
     */
    public function simpanDraftHariIni()
    {
        $rawBody = trim((string) $this->request->getBody());
        $payload = $this->request->getPost();
        if (empty($payload) && $rawBody !== '') {
            $decoded = json_decode($rawBody, true);
            if (is_array($decoded)) {
                $payload = $decoded;
            }
        }

        $draftId = (int) ($payload['id_draft'] ?? $payload['id'] ?? 0);
        if ($draftId <= 0) {
            return $this->response->setStatusCode(400)->setJSON([
                'status'  => 'error',
                'message' => 'ID Draft transaksi wajib disertakan.'
            ]);
        }

        $result = $this->promoteSingleDraft($draftId);
        return $this->response->setStatusCode($result['http_code'])->setJSON($result['body']);
    }

    /**
     * Pindahkan seluruh transaksi Draft pasca-closing hari sebelumnya ke POS hari ini.
     */
    public function simpanSemuaDraft()
    {
        $isAdmin = (session()->get('role') === 'admin');
        $userCabangId = (int) (session()->get('id_cabang') ?: 1);
        $rawBody = trim((string) $this->request->getBody());
        $payload = $this->request->getPost();
        if (empty($payload) && $rawBody !== '') {
            $decoded = json_decode($rawBody, true);
            if (is_array($decoded)) {
                $payload = $decoded;
            }
        }
        $reqCabang = $payload['id_cabang'] ?? null;
        $targetCabang = $isAdmin
            ? (($reqCabang !== null && $reqCabang !== '' && $reqCabang !== 'semua') ? (int) $reqCabang : null)
            : $userCabangId;

        $draftModel = new \App\Models\PosDraftModel();
        $drafts = $draftModel->getUnmovedPastDrafts($targetCabang, date('Y-m-d'));
        if (empty($drafts)) {
            return $this->response->setStatusCode(400)->setJSON([
                'status'  => 'error',
                'message' => 'Tidak ada Draft transaksi dari hari sebelumnya yang siap dipindahkan ke POS hari ini.'
            ]);
        }

        $moved = [];
        $errors = [];
        foreach ($drafts as $d) {
            $res = $this->promoteSingleDraft((int) $d['id']);
            if ($res['http_code'] === 200) {
                $moved[] = $res['body']['no_faktur'] ?? $d['no_draft'];
            } else {
                $errors[] = ($d['no_draft'] ?? $d['id']) . ': ' . ($res['body']['message'] ?? 'Gagal');
            }
        }

        if (empty($moved)) {
            return $this->response->setStatusCode(400)->setJSON([
                'status'  => 'error',
                'message' => implode(' | ', $errors)
            ]);
        }

        return $this->response->setJSON([
            'status'      => 'success',
            'moved_count' => count($moved),
            'fakturs'     => $moved,
            'message'     => count($moved) . ' transaksi Draft berhasil disimpan ke POS hari ini (' . implode(', ', $moved) . ').'
        ]);
    }

    private function promoteSingleDraft(int $draftId): array
    {
        $db = \Config\Database::connect();
        $draftModel = new \App\Models\PosDraftModel();
        $draftModel->ensureSchema();

        $isAdmin = (session()->get('role') === 'admin');
        $userCabangId = (int) (session()->get('id_cabang') ?: 1);
        $today = date('Y-m-d');
        $nowTs = date('Y-m-d H:i:s');
        $callerNama = session()->get('nama_user') ?? session()->get('kode_user') ?? 'Kasir';

        $isMysql = (stripos((string) $db->DBDriver, 'mysql') !== false);
        $lockName = 'pos_draft_promote_' . $draftId;
        if ($isMysql) {
            try {
                $db->query("SELECT GET_LOCK(?, 10)", [$lockName]);
            } catch (\Throwable $e) {}
        }

        try {
            $draft = $db->table('pos_draft_transaksi')->where('id', $draftId)->get()->getRowArray();
            if (!$draft) {
                return ['http_code' => 404, 'body' => ['status' => 'error', 'message' => 'Data Draft transaksi tidak ditemukan.']];
            }

            $draftCabangId = (int) ($draft['id_cabang'] ?: 1);
            if (!$isAdmin && $draftCabangId !== $userCabangId) {
                return ['http_code' => 403, 'body' => ['status' => 'error', 'message' => 'Anda tidak berhak memindahkan Draft cabang lain.']];
            }

            if (($draft['status'] ?? '') !== 'Draft') {
                return [
                    'http_code' => 400,
                    'body' => ['status' => 'error', 'message' => 'Draft ' . $draft['no_draft'] . ' sudah dipindahkan sebelumnya (' . ($draft['no_faktur_final'] ?? '-') . ').']
                ];
            }

            if (($draft['tanggal_draft'] ?? '') >= $today) {
                return [
                    'http_code' => 400,
                    'body' => ['status' => 'error', 'message' => 'Draft ' . $draft['no_draft'] . ' baru dibuat hari ini pasca-closing dan hanya boleh dipindahkan mulai hari esok (' . date('d/m/Y', strtotime($draft['tanggal_target'])) . ').']
                ];
            }

            if ($draftModel->isClosedOnDate($draftCabangId, $today)) {
                return [
                    'http_code' => 400,
                    'body' => ['status' => 'error', 'message' => 'Hari ini sudah Closing Harian, Draft tidak dapat dimasukkan ke omzet hari ini.']
                ];
            }

            $details = $db->table('pos_draft_detail')->where('id_draft', $draftId)->orderBy('id', 'ASC')->get()->getResultArray();
            $penjualanModel = new PenjualanModel();

            $db->transStart();
            $noFaktur = $penjualanModel->generateNoFaktur();

            $catatanOrigin = trim((string) ($draft['catatan'] ?? ''));
            $catatanFinal = trim(($catatanOrigin !== '' ? $catatanOrigin . ' | ' : '') . '[DARI DRAFT ' . $draft['no_draft'] . ' TGL ' . date('d/m/Y H:i', strtotime($draft['waktu_input'])) . ']');

            $db->table('penjualan')->insert([
                'id_cabang'              => $draftCabangId,
                'no_faktur'              => $noFaktur,
                'tanggal'                => $nowTs,
                'kode_user'              => $draft['kode_user'] ?: (session()->get('kode_user') ?? 'KASIR1'),
                'nama_kasir'             => $draft['nama_kasir'] ?: $callerNama,
                'kode_member'            => $draft['kode_member'] ?: null,
                'total_item'             => (int) $draft['total_item'],
                'total_qty'              => (float) $draft['total_qty'],
                'subtotal'               => (float) $draft['subtotal'],
                'diskon'                 => (float) $draft['diskon'],
                'potongan_tukar_jerigen' => (float) $draft['potongan_tukar_jerigen'],
                'kode_voucher'           => $draft['kode_voucher'] ?: null,
                'potongan_voucher'       => (float) $draft['potongan_voucher'],
                'grand_total'            => (float) $draft['grand_total'],
                'bayar'                  => (float) $draft['bayar'],
                'kembalian'              => (float) $draft['kembalian'],
                'metode_bayar'           => $draft['metode_bayar'] ?: 'Cash',
                'no_kartu'               => $draft['no_kartu'] ?: null,
                'total_profit'           => (float) $draft['total_profit'],
                'client_token'           => 'FROM-DRAFT-' . $draft['no_draft'],
                'catatan'                => $catatanFinal,
                'created_at'             => $nowTs,
            ]);

            if (!empty($details)) {
                $detailBatch = array_map(function ($d) use ($noFaktur) {
                    return [
                        'no_faktur'   => $noFaktur,
                        'id_barang'   => $d['id_barang'],
                        'nama_barang' => $d['nama_barang'],
                        'harga_beli'  => (float) $d['harga_beli'],
                        'harga_jual'  => (float) $d['harga_jual'],
                        'qty'         => (float) $d['qty'],
                        'subtotal'    => (float) $d['subtotal'],
                        'profit'      => (float) $d['profit'],
                    ];
                }, $details);
                $db->table('penjualan_detail')->insertBatch($detailBatch);
            }

            $db->table('data_keuangan')->insert([
                'id_cabang'      => $draftCabangId,
                'tanggal'        => $nowTs,
                'jenis_keuangan' => 'Pemasukan',
                'nama_keuangan'  => 'Penjualan ' . $noFaktur . ' (' . ($draft['metode_bayar'] ?: 'Cash') . ')',
                'total'          => (float) $draft['grand_total'],
                'keterangan'     => 'Kasir POS - Pindah Draft ' . $draft['no_draft'],
                'kode_user'      => $draft['kode_user'] ?: (session()->get('kode_user') ?? 'KASIR1'),
            ]);

            $db->table('pos_draft_transaksi')->where('id', $draftId)->update([
                'status'          => 'Tersimpan',
                'no_faktur_final' => $noFaktur,
                'moved_at'        => $nowTs,
                'moved_by'        => $callerNama,
            ]);

            \App\Models\AuditLogModel::log(
                'PINDAH_DRAFT_POS',
                'POS',
                "Draft {$draft['no_draft']} (Rp " . number_format((float) $draft['grand_total'], 0, ',', '.') . ") dipindahkan menjadi Faktur {$noFaktur} oleh {$callerNama}",
                null,
                ['no_draft' => $draft['no_draft'], 'no_faktur' => $noFaktur, 'grand_total' => (float) $draft['grand_total']],
                $draftCabangId
            );

            $db->transComplete();

            if ($db->transStatus() === false) {
                return ['http_code' => 500, 'body' => ['status' => 'error', 'message' => 'Gagal menyimpan Draft ke POS hari ini.']];
            }

            return [
                'http_code' => 200,
                'body' => [
                    'status'    => 'success',
                    'no_draft'  => $draft['no_draft'],
                    'no_faktur' => $noFaktur,
                    'message'   => "Draft {$draft['no_draft']} berhasil disimpan ke POS hari ini sebagai Faktur {$noFaktur}."
                ]
            ];
        } finally {
            if ($isMysql) {
                try {
                    $db->query("SELECT RELEASE_LOCK(?)", [$lockName]);
                } catch (\Throwable $e) {}
            }
        }
    }

    /**
     * Batalkan transaksi Draft pasca-closing & kembalikan stok, kartu stok, poin member, serta voucher.
     * Wajib password Admin jika dilakukan dari akun Kasir.
     */
    public function batalDraft()
    {
        $rawBody = trim((string) $this->request->getBody());
        $payload = $this->request->getPost();
        if (empty($payload) && $rawBody !== '') {
            $decoded = json_decode($rawBody, true);
            if (is_array($decoded)) {
                $payload = $decoded;
            }
        }

        $draftId = (int) ($payload['id_draft'] ?? $payload['id'] ?? 0);
        if ($draftId <= 0) {
            return $this->response->setStatusCode(400)->setJSON([
                'status'  => 'error',
                'message' => 'ID Draft transaksi wajib disertakan.'
            ]);
        }

        $isAdmin = (session()->get('role') === 'admin');
        if (!$isAdmin) {
            $passwordAdmin = trim((string) ($payload['password_admin'] ?? ''));
            if (!$this->verifyRealSuperAdminPassword($passwordAdmin)) {
                return $this->response->setStatusCode(403)->setJSON([
                    'status'  => 'error',
                    'message' => 'Akses ditolak! Password Admin/Owner salah atau kosong.'
                ]);
            }
        }

        $db = \Config\Database::connect();
        $draftModel = new \App\Models\PosDraftModel();
        $draftModel->ensureSchema();

        $userCabangId = (int) (session()->get('id_cabang') ?: 1);
        $callerNama = session()->get('nama_user') ?? session()->get('kode_user') ?? 'User';
        $nowTs = date('Y-m-d H:i:s');

        $isMysql = (stripos((string) $db->DBDriver, 'mysql') !== false);
        $lockName = 'pos_draft_cancel_' . $draftId;
        if ($isMysql) {
            try {
                $db->query("SELECT GET_LOCK(?, 10)", [$lockName]);
            } catch (\Throwable $e) {}
        }

        try {
            $draft = $db->table('pos_draft_transaksi')->where('id', $draftId)->get()->getRowArray();
            if (!$draft) {
                return $this->response->setStatusCode(404)->setJSON([
                    'status'  => 'error',
                    'message' => 'Data Draft transaksi tidak ditemukan.'
                ]);
            }

            $draftCabangId = (int) ($draft['id_cabang'] ?: 1);
            if (!$isAdmin && $draftCabangId !== $userCabangId) {
                return $this->response->setStatusCode(403)->setJSON([
                    'status'  => 'error',
                    'message' => 'Akses ditolak! Anda tidak dapat membatalkan Draft cabang lain.'
                ]);
            }

            if (($draft['status'] ?? '') !== 'Draft') {
                return $this->response->setStatusCode(400)->setJSON([
                    'status'  => 'error',
                    'message' => 'Draft ' . $draft['no_draft'] . ' sudah berstatus "' . ($draft['status'] ?? '-') . '" sehingga tidak dapat dibatalkan lagi.'
                ]);
            }

            $items = $db->table('pos_draft_detail')->where('id_draft', $draftId)->get()->getResultArray();
            $stokCabangModel = new \App\Models\StokCabangModel();

            $db->transStart();

            // 1. Kembalikan stok setiap barang yang sempat terpotong saat Draft dibuat
            foreach ($items as $item) {
                $qtyRestore = (float) ($item['qty'] ?? 0);
                if ($qtyRestore <= 0) continue;

                $stokBaru = $stokCabangModel->updateStok($item['id_barang'], $draftCabangId, $qtyRestore);
                $db->query(
                    "UPDATE barang SET stok = (SELECT COALESCE(SUM(stok), 0) FROM stok_cabang WHERE id_barang = ?) WHERE id_barang = ?",
                    [$item['id_barang'], $item['id_barang']]
                );

                $db->table('kartu_stok')->insert([
                    'tanggal'      => $nowTs,
                    'id_barang'    => $item['id_barang'],
                    'tipe'         => 'MASUK',
                    'no_referensi' => $draft['no_draft'],
                    'masuk'        => $qtyRestore,
                    'keluar'       => 0,
                    'sisa'         => $stokBaru,
                    'keterangan'   => 'Pembatalan Draft POS ' . $draft['no_draft'] . ' (Cabang #' . $draftCabangId . ')'
                ]);
            }

            // 2. Kembalikan poin/belanja member & aktifkan kembali voucher jika dipakai
            if (!empty($draft['kode_member'])) {
                $member = $db->table('member')->where('kode_member', $draft['kode_member'])->get()->getRowArray();
                if ($member) {
                    $grandTotal = (float) ($draft['grand_total'] ?? 0);
                    $pointKurang = floor($grandTotal / 10000);
                    $db->table('member')->where('kode_member', $draft['kode_member'])->update([
                        'point'         => max(0, (float) ($member['point'] ?? 0) - $pointKurang),
                        'total_belanja' => max(0, (float) ($member['total_belanja'] ?? 0) - $grandTotal),
                    ]);
                }
            }

            if (!empty($draft['kode_voucher'])) {
                $db->table('voucher')->where('kode_voucher', $draft['kode_voucher'])->update([
                    'is_aktif'           => 1,
                    'tgl_terpakai'       => null,
                    'no_faktur_terpakai' => null,
                ]);
            }

            // 3. Pastikan tidak ada catatan kas/penjualan & ubah status Draft menjadi 'Dibatalkan'
            $catatanOrigin = trim((string) ($draft['catatan'] ?? ''));
            $catatanBatal = trim(($catatanOrigin !== '' ? $catatanOrigin . ' | ' : '') . '[DIBATALKAN ' . $nowTs . ' oleh ' . $callerNama . ($isAdmin ? ' (Admin)' : ' (Kasir via Otorisasi Admin)') . ']');

            $db->table('pos_draft_transaksi')->where('id', $draftId)->update([
                'status'   => 'Dibatalkan',
                'moved_at' => $nowTs,
                'moved_by' => $callerNama,
                'catatan'  => $catatanBatal,
            ]);

            \App\Models\AuditLogModel::log(
                'BATAL_DRAFT_POS',
                'POS',
                "Pembatalan Draft POS {$draft['no_draft']} (Rp " . number_format((float) ($draft['grand_total'] ?? 0), 0, ',', '.') . ") oleh {$callerNama}" . ($isAdmin ? ' (Admin)' : ' (Otorisasi Admin)'),
                null,
                ['no_draft' => $draft['no_draft'], 'grand_total' => (float) ($draft['grand_total'] ?? 0), 'items_restored' => count($items)],
                $draftCabangId
            );

            $db->transComplete();

            if ($db->transStatus() === false) {
                return $this->response->setStatusCode(500)->setJSON([
                    'status'  => 'error',
                    'message' => 'Gagal membatalkan Draft transaksi!'
                ]);
            }

            return $this->response->setJSON([
                'status'   => 'success',
                'no_draft' => $draft['no_draft'],
                'message'  => "Draft {$draft['no_draft']} berhasil dibatalkan, stok barang, poin member & voucher telah dikembalikan!"
            ]);
        } finally {
            if ($isMysql) {
                try {
                    $db->query("SELECT RELEASE_LOCK(?)", [$lockName]);
                } catch (\Throwable $e) {}
            }
        }
    }

    private function verifyRealSuperAdminPassword(?string $password): bool
    {
        if (empty($password)) {
            return false;
        }
        $db = \Config\Database::connect();
        $admins = $db->table('users')
            ->where('role', 'admin')
            ->where('is_active', 1)
            ->get()
            ->getResultArray();

        foreach ($admins as $adm) {
            if (password_verify($password, $adm['password'])) {
                return true;
            }
        }
        return false;
    }

    /**
     * Membangun teks struk monospace thermal 32-karakter yang 100% identik dengan print preview POS & struk cetak
     */
    public static function formatThermalText($penjualan, $items, $profil, $member = null)
    {
        $lines = [];

        $centerLine = function($text, $width = 32) {
            $text = trim($text);
            $len = strlen($text);
            if ($len >= $width) return substr($text, 0, $width);
            $left = (int)floor(($width - $len) / 2);
            return str_repeat(' ', $left) . $text;
        };

        // 1. Header Profil Toko (Rata Tengah)
        $namaToko = trim($profil['nama_toko'] ?? 'KSP Metland Cileungsi (Pusat)');
        if (stripos($namaToko, 'kios') !== false && stripos($namaToko, 'metland') !== false) {
            $namaToko = 'KSP Metland Cileungsi (Pusat)';
        }
        $lines[] = $centerLine($namaToko);
        $lines[] = $centerLine("Jl. Metland Cileungsi,");
        $lines[] = $centerLine("Blok BD.04, No.17");
        $lines[] = $centerLine("Cileungsi - Bogor");

        $waRaw = !empty($profil['telepon']) ? trim($profil['telepon']) : '0857-7748-8367';
        if (strpos($waRaw, '1115') !== false || strpos($waRaw, '9298') !== false) {
            $waRaw = '0857-7748-8367';
        }
        $waClean = preg_replace('/[^0-9\-]/', '', $waRaw);
        $waLine = "WA." . ($waClean ?: '0857-7748-8367');
        $lines[] = $centerLine($waLine);

        $lines[] = "================================";

        // 2. Metadata Transaksi
        $lines[] = sprintf("No. Struk : %s", $penjualan['no_faktur']);
        $lines[] = sprintf("Kasir     : %s", $penjualan['nama_kasir'] ?? 'WARDAH');
        $lines[] = sprintf("Tanggal   : %s", date('d/m/Y H:i:s', strtotime($penjualan['tanggal'] ?? date('Y-m-d H:i:s'))));

        $lines[] = "--------------------------------";
        $lines[] = "Nama Item        Qty     Harga  ";
        $lines[] = "--------------------------------";

        // 3. Rincian Item Barang
        $totalItem = 0;
        $totalQty = 0;

        foreach ($items as $it) {
            $totalItem++;
            $qty = (float)$it['qty'];
            $totalQty += $qty;
            $harga = (float)$it['harga_jual'];
            $subtotal = (float)$it['subtotal'];

            $namaBrg = strtoupper(trim($it['nama_barang']));
            $wrappedName = explode("\n", wordwrap($namaBrg, 32, "\n", true));
            foreach ($wrappedName as $wn) {
                $lines[] = trim($wn);
            }

            $satuan = !empty($it['satuan']) ? str_replace('#', '', trim($it['satuan'])) : 'PCS';
            $qtyStr = sprintf("   %s %s", $qty, $satuan);
            if (strlen($qtyStr) > 10) $qtyStr = substr($qtyStr, 0, 10);
            
            $hrgStr = "@" . number_format($harga, 0, '.', ',');
            $subStr = number_format($subtotal, 0, '.', ',');

            $line2 = sprintf("%-10s%11s%11s", $qtyStr, $hrgStr, $subStr);
            $lines[] = $line2;
        }

        $lines[] = "=============================(+)";

        // 4. Rekap Total Transaksi
        $lines[] = sprintf("%-16s: %14s", "TOTAL ITEM", $totalItem);
        $lines[] = sprintf("%-16s: %14s", "TOTAL QTY", $totalQty);

        if (!empty($penjualan['potongan_tukar_jerigen']) && (float)$penjualan['potongan_tukar_jerigen'] > 0) {
            $lines[] = sprintf("%-16s: Rp.%11s", "TUKAR JERIGEN", "-" . number_format((float)$penjualan['potongan_tukar_jerigen'], 0, '.', ','));
        }
        if (!empty($penjualan['potongan_voucher']) && (float)$penjualan['potongan_voucher'] > 0) {
            $lines[] = sprintf("%-16s: Rp.%11s", "POT. VOUCHER", "-" . number_format((float)$penjualan['potongan_voucher'], 0, '.', ','));
        }
        if (!empty($penjualan['diskon']) && (float)$penjualan['diskon'] > 0) {
            $lines[] = sprintf("%-16s: Rp.%11s", "DISKON", "-" . number_format((float)$penjualan['diskon'], 0, '.', ','));
        }

        $metode = strtoupper($penjualan['metode_bayar'] ?? 'CASH');
        $paymentLabel = $metode . " PAYMENT";
        if (strlen($paymentLabel) > 16) $paymentLabel = substr($paymentLabel, 0, 16);

        $lines[] = sprintf("%-16s: Rp.%11s", $paymentLabel, number_format((float)$penjualan['bayar'], 0, '.', ','));
        $lines[] = sprintf("%-16s: Rp.%11s", "TOTAL PRICE", number_format((float)$penjualan['grand_total'], 0, '.', ','));

        $lines[] = "=============================(-)";

        $kembalian = (float)($penjualan['kembalian'] ?? 0);
        $lines[] = sprintf("%-16s: Rp.%11s", "CHANGE", number_format($kembalian, 0, '.', ','));

        if (!empty($penjualan['kode_member'])) {
            $lines[] = "--------------------------------";
            $lines[] = sprintf("Member    : %s", $penjualan['kode_member']);
            $lines[] = sprintf("Poin      : %s Poin", number_format((float)($member['point'] ?? 0), 0, '.', ','));
        }

        // 5. Footer Struk
        $lines[] = "";
        $lines[] = "********* Terima Kasih *********";
        $lines[] = "**** Selamat Datang Kembali ****";
        $lines[] = "********************************";

        return implode("\n", $lines);
    }

    /**
     * Format pesan/caption WhatsApp yang bersih dan proporsional di layar HP (tanpa garis monospace ====== yang turun baris).
     */
    public static function formatWaCaptionText(array $penjualan, array $items, array $profil, ?array $member = null, string $receiptUrl = ''): string
    {
        $namaToko = trim($profil['nama_toko'] ?? 'KSP Metland Cileungsi (Pusat)');
        if (stripos($namaToko, 'kios') !== false && stripos($namaToko, 'metland') !== false) {
            $namaToko = 'KSP Metland Cileungsi (Pusat)';
        }

        $tglWaktu = date('d/m/Y H:i', strtotime($penjualan['tanggal'] ?? date('Y-m-d H:i:s')));
        $fmtRp = fn($n) => 'Rp ' . number_format((float)$n, 0, ',', '.');

        $lines = [];
        $lines[] = "*STRUK BELANJA - {$namaToko}*";
        $lines[] = "No. Struk: *" . ($penjualan['no_faktur'] ?? '-') . "*";
        $lines[] = "Tgl/Waktu: {$tglWaktu} | Kasir: " . ($penjualan['nama_kasir'] ?? 'Kasir');
        if (!empty($member['nama'])) {
            $lines[] = "Member: *{$member['nama']}*";
        }
        $lines[] = "";
        $lines[] = "*Rincian Item:*";
        foreach ($items as $idx => $it) {
            $satuan = !empty($it['satuan']) ? str_replace('#', '', trim((string)$it['satuan'])) : 'Pcs';
            $qty = (float)($it['qty'] ?? 0);
            $lines[] = ($idx + 1) . ". " . strtoupper(trim((string)($it['nama_barang'] ?? '-')));
            $lines[] = "   {$qty} {$satuan} x " . $fmtRp($it['harga_jual'] ?? 0) . " = *" . $fmtRp($it['subtotal'] ?? 0) . "*";
        }
        $lines[] = "";
        if (!empty($penjualan['potongan_tukar_jerigen']) && (float)$penjualan['potongan_tukar_jerigen'] > 0) {
            $lines[] = "Tukar Jerigen: -" . $fmtRp($penjualan['potongan_tukar_jerigen']);
        }
        if (!empty($penjualan['potongan_voucher']) && (float)$penjualan['potongan_voucher'] > 0) {
            $lines[] = "Pot. Voucher: -" . $fmtRp($penjualan['potongan_voucher']);
        }
        if (!empty($penjualan['diskon']) && (float)$penjualan['diskon'] > 0) {
            $lines[] = "Diskon: -" . $fmtRp($penjualan['diskon']);
        }
        $metode = $penjualan['metode_bayar'] ?? 'Cash';
        $lines[] = "*Total Belanja: " . $fmtRp($penjualan['grand_total'] ?? 0) . "* ({$metode})";
        $lines[] = "Bayar: " . $fmtRp($penjualan['bayar'] ?? 0) . " | Kembali: " . $fmtRp($penjualan['kembalian'] ?? 0);
        if (!empty($penjualan['kode_member'])) {
            $lines[] = "Poin Member: *" . number_format((float)($member['point'] ?? 0), 0, ',', '.') . " Poin*";
        }
        if ($receiptUrl !== '') {
            $lines[] = "";
            $lines[] = "📄 *Lihat Struk Digital:*";
            $lines[] = $receiptUrl;
        }
        $lines[] = "";
        $lines[] = "Terima kasih atas kunjungan Anda!";

        return implode("\n", $lines);
    }
}

