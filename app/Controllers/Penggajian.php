<?php

namespace App\Controllers;

use App\Models\HrdModel;
use App\Models\AuditLogModel;

class Penggajian extends BaseController
{
    private array $namaBulan = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
    ];

    /**
     * Halaman Utama Program Penggajian Karyawan (Khusus Admin / Owner)
     */
    public function index()
    {
        if (session()->get('role') !== 'admin') {
            return redirect()->to('/dashboard')->with('error', 'Akses ditolak! Menu Penggajian Karyawan khusus untuk Pemilik Toko (Admin/Owner).');
        }

        $hrdModel = new HrdModel();
        $hrdModel->ensureSchema();
        $db = \Config\Database::connect();

        $bulan = (int) ($this->request->getGet('bulan') ?: date('m'));
        $tahun = (int) ($this->request->getGet('tahun') ?: date('Y'));
        if ($bulan < 1 || $bulan > 12) $bulan = (int) date('m');
        $ym = sprintf('%04d-%02d', $tahun, $bulan);

        $filterCabang = (string) ($this->request->getGet('id_cabang') ?: 'semua');
        $tabActive = (string) ($this->request->getGet('tab') ?: 'penggajian');

        $cabangList = $db->table('cabang')->where('status', 'Aktif')->orderBy('is_pusat', 'DESC')->orderBy('id', 'ASC')->get()->getResultArray();
        $cabangIdInt = ($filterCabang !== 'semua' && is_numeric($filterCabang)) ? (int) $filterCabang : null;

        // 1. Master Karyawan + Konfigurasi Komponen Gaji
        $karyawanList = $hrdModel->getKaryawanDenganGaji($cabangIdInt, true);

        // 2. Daftar Slip Gaji Periode Terpilih
        $slipBuilder = $db->table('hrd_penggajian g')
            ->select('g.*, c.nama_cabang, u.telepon, kg.no_rekening')
            ->join('cabang c', 'c.id = g.id_cabang', 'left')
            ->join('users u', 'u.id = g.user_id', 'left')
            ->join('hrd_karyawan_gaji kg', 'kg.user_id = g.user_id', 'left')
            ->where('g.periode_ym', $ym);

        if ($cabangIdInt !== null) {
            $slipBuilder->where('g.id_cabang', $cabangIdInt);
        }
        $slipList = $slipBuilder->orderBy('g.nama_user', 'ASC')->get()->getResultArray();

        // Hitung ringkasan total penggajian periode ini
        $totalGajiKotor = 0;
        $totalPotongan = 0;
        $totalGajiBersih = 0;
        $totalSudahBayar = 0;
        $totalBelumBayar = 0;
        foreach ($slipList as $s) {
            $totalGajiKotor += (float) $s['total_pendapatan'];
            $totalPotongan += (float) $s['total_potongan'];
            $totalGajiBersih += (float) $s['gaji_bersih'];
            if ($s['status'] === 'Dibayar') {
                $totalSudahBayar += (float) $s['gaji_bersih'];
            } else {
                $totalBelumBayar += (float) $s['gaji_bersih'];
            }
        }

        // 3. Rekap Absensi & Omzet Periode ini untuk preview cepat
        $rekapAbsenMap = $hrdModel->getRekapAbsensiBulanan($bulan, $tahun, $cabangIdInt);
        $omzetKasirMap = $hrdModel->getOmzetPerKasirBulanan($bulan, $tahun);

        // 4. Daftar Kasbon Karyawan
        $kasbonBuilder = $db->table('hrd_kasbon k')
            ->select('k.*, c.nama_cabang')
            ->join('cabang c', 'c.id = k.id_cabang', 'left');
        if ($cabangIdInt !== null) {
            $kasbonBuilder->where('k.id_cabang', $cabangIdInt);
        }
        $kasbonList = $kasbonBuilder->orderBy("CASE WHEN k.status = 'Belum Lunas' THEN 0 ELSE 1 END", '', false)
            ->orderBy('k.tanggal', 'DESC')
            ->orderBy('k.id', 'DESC')
            ->limit(150)
            ->get()->getResultArray();

        $totalKasbonAktif = 0;
        foreach ($kasbonList as $kb) {
            if ($kb['status'] === 'Belum Lunas') {
                $totalKasbonAktif += (float) $kb['nominal'];
            }
        }

        return view('penggajian/index', [
            'title'             => 'Sistem Penggajian Karyawan (Payroll Owner)',
            'bulan'             => $bulan,
            'tahun'             => $tahun,
            'ym'                => $ym,
            'namaBulan'         => $this->namaBulan,
            'filterCabang'      => $filterCabang,
            'tabActive'         => $tabActive,
            'cabangList'        => $cabangList,
            'karyawanList'      => $karyawanList,
            'slipList'          => $slipList,
            'rekapAbsenMap'     => $rekapAbsenMap,
            'omzetKasirMap'     => $omzetKasirMap,
            'kasbonList'        => $kasbonList,
            'totalGajiKotor'    => $totalGajiKotor,
            'totalPotongan'     => $totalPotongan,
            'totalGajiBersih'   => $totalGajiBersih,
            'totalSudahBayar'   => $totalSudahBayar,
            'totalBelumBayar'   => $totalBelumBayar,
            'totalKasbonAktif'  => $totalKasbonAktif,
        ]);
    }

    /**
     * Simpan Konfigurasi Master Komponen Gaji 1 Karyawan
     */
    public function simpanKomponen()
    {
        if (session()->get('role') !== 'admin') {
            return redirect()->to('/dashboard')->with('error', 'Akses ditolak.');
        }

        $hrdModel = new HrdModel();
        $hrdModel->ensureSchema();
        $db = \Config\Database::connect();

        $userId = (int) $this->request->getPost('user_id');
        $user = $db->table('users')->where('id', $userId)->get()->getRowArray();
        if (!$user) {
            return redirect()->back()->with('error', 'Karyawan tidak ditemukan.');
        }

        $cleanRp = fn($val) => (float) str_replace(['.', ',', ' ', 'Rp'], '', (string) ($val ?? '0'));

        $payload = [
            'user_id'                 => $userId,
            'kode_user'               => $user['kode_user'],
            'jabatan'                 => trim((string) ($this->request->getPost('jabatan') ?: 'Kasir / Staff Toko')),
            'skema_gaji'              => trim((string) ($this->request->getPost('skema_gaji') ?: 'bulanan')),
            'gaji_pokok'              => $cleanRp($this->request->getPost('gaji_pokok')),
            'tarif_harian'            => $cleanRp($this->request->getPost('tarif_harian')),
            'uang_makan_harian'       => $cleanRp($this->request->getPost('uang_makan_harian')),
            'tunjangan_jabatan'       => $cleanRp($this->request->getPost('tunjangan_jabatan')),
            'tunjangan_transport'     => $cleanRp($this->request->getPost('tunjangan_transport')),
            'tarif_lembur_jam'        => $cleanRp($this->request->getPost('tarif_lembur_jam')),
            'komisi_omzet_persen'     => (float) str_replace(',', '.', (string) ($this->request->getPost('komisi_omzet_persen') ?: '0')),
            'potongan_telat_per_kali' => $cleanRp($this->request->getPost('potongan_telat_per_kali')),
            'potongan_alfa_per_hari'  => $cleanRp($this->request->getPost('potongan_alfa_per_hari')),
            'jam_masuk_khusus'        => trim((string) $this->request->getPost('jam_masuk_khusus')) ?: null,
            'jam_pulang_khusus'       => trim((string) $this->request->getPost('jam_pulang_khusus')) ?: null,
            'hari_kerja_sebulan'      => max(1, (int) ($this->request->getPost('hari_kerja_sebulan') ?: 26)),
            'no_rekening'             => trim((string) $this->request->getPost('no_rekening')) ?: null,
            'catatan'                 => trim((string) $this->request->getPost('catatan')) ?: null,
            'updated_at'              => date('Y-m-d H:i:s'),
        ];

        $existing = $db->table('hrd_karyawan_gaji')->where('user_id', $userId)->get()->getRowArray();
        if ($existing) {
            $db->table('hrd_karyawan_gaji')->where('user_id', $userId)->update($payload);
        } else {
            $db->table('hrd_karyawan_gaji')->insert($payload);
        }

        AuditLogModel::log('SETTING_GAJI', 'PENGGAJIAN', "Admin mengatur komponen gaji {$user['nama_user']} ({$user['kode_user']})", null, ['skema' => $payload['skema_gaji'], 'gaji_pokok' => $payload['gaji_pokok']]);

        return redirect()->to(base_url('penggajian?tab=master-gaji'))->with('success', "Komponen gaji {$user['nama_user']} berhasil disimpan!");
    }

    /**
     * Generate / Hitung Ulang Draft Gaji Bulanan Otomatis untuk Semua Karyawan
     */
    public function generateBulan()
    {
        if (session()->get('role') !== 'admin') {
            return redirect()->to('/dashboard')->with('error', 'Akses ditolak.');
        }

        $hrdModel = new HrdModel();
        $hrdModel->ensureSchema();
        $db = \Config\Database::connect();

        $bulan = (int) $this->request->getPost('bulan');
        $tahun = (int) $this->request->getPost('tahun');
        $filterCabang = (string) ($this->request->getPost('id_cabang') ?: 'semua');
        $sertakanAdmin = (bool) $this->request->getPost('sertakan_admin');
        $ym = sprintf('%04d-%02d', $tahun, $bulan);
        $cabangIdInt = ($filterCabang !== 'semua' && is_numeric($filterCabang)) ? (int) $filterCabang : null;

        $karyawanList = $hrdModel->getKaryawanDenganGaji($cabangIdInt, true);
        $rekapAbsenMap = $hrdModel->getRekapAbsensiBulanan($bulan, $tahun, null);
        $omzetMap = $hrdModel->getOmzetPerKasirBulanan($bulan, $tahun);
        $kasbonMap = $hrdModel->getKasbonBelumLunasMap($bulan, $tahun);

        $countCreated = 0;
        $countUpdated = 0;
        $now = date('Y-m-d H:i:s');

        foreach ($karyawanList as $k) {
            $uid = (int) $k['user_id'];
            // Lewati user admin jika tidak dicentang DAN tidak punya konfigurasi gaji khusus
            $hasSalaryConfig = ($k['gaji_pokok'] > 0 || $k['tarif_harian'] > 0);
            if ($k['role'] === 'admin' && !$sertakanAdmin && !$hasSalaryConfig) {
                continue;
            }

            $existing = $db->table('hrd_penggajian')
                ->where('periode_ym', $ym)
                ->where('user_id', $uid)
                ->get()->getRowArray();

            // Jangan ubah slip yang sudah berstatus Dibayar
            if ($existing && $existing['status'] === 'Dibayar') {
                continue;
            }

            $rekap = $rekapAbsenMap[$uid] ?? ['hari_hadir' => 0, 'hari_terlambat' => 0, 'hari_izin_sakit' => 0, 'hari_alfa' => 0, 'total_jam_lembur' => 0];
            $omzet = $omzetMap[strtoupper((string) $k['kode_user'])] ?? 0;
            $kasbon = $kasbonMap[$uid] ?? 0;

            $bonusTambahan = $existing ? (float) $existing['bonus_tambahan_rp'] : 0;
            $potonganLain  = $existing ? (float) $existing['potongan_lain_rp'] : 0;

            $calc = $hrdModel->hitungKomponenGaji($k, $rekap, $omzet, $kasbon, $bonusTambahan, $potonganLain);

            $kodeSlip = $existing ? $existing['kode_slip'] : sprintf('GAJI-%04d%02d-%s', $tahun, $bulan, preg_replace('/[^A-Z0-9]/', '', strtoupper((string) $k['kode_user'])));

            $rowPayload = array_merge($calc, [
                'kode_slip'     => $kodeSlip,
                'periode_bulan' => $bulan,
                'periode_tahun' => $tahun,
                'periode_ym'    => $ym,
                'user_id'       => $uid,
                'kode_user'     => $k['kode_user'],
                'nama_user'     => $k['nama_user'],
                'jabatan'       => $k['jabatan'],
                'id_cabang'     => (int) ($k['id_cabang'] ?: 1),
                'skema_gaji'    => $k['skema_gaji'],
                'status'        => $existing ? $existing['status'] : 'Draft',
                'metode_bayar'  => $existing ? $existing['metode_bayar'] : (!empty($k['no_rekening']) ? 'Transfer' : 'Cash'),
                'catatan'       => $existing ? $existing['catatan'] : null,
                'updated_at'    => $now,
            ]);

            if ($existing) {
                $db->table('hrd_penggajian')->where('id', $existing['id'])->update($rowPayload);
                $countUpdated++;
            } else {
                $rowPayload['created_by'] = session()->get('kode_user');
                $rowPayload['created_at'] = $now;
                $db->table('hrd_penggajian')->insert($rowPayload);
                $countCreated++;
            }
        }

        $blnLabel = ($this->namaBulan[$bulan] ?? $bulan) . ' ' . $tahun;
        AuditLogModel::log('GENERATE_GAJI', 'PENGGAJIAN', "Hitung gaji periode {$blnLabel}: {$countCreated} slip baru, {$countUpdated} slip diperbarui.");

        return redirect()->to(base_url("penggajian?bulan={$bulan}&tahun={$tahun}&id_cabang={$filterCabang}"))
            ->with('success', "Perhitungan Gaji Periode {$blnLabel} selesai! ({$countCreated} slip baru dibuat, {$countUpdated} draft diperbarui).");
    }

    /**
     * Edit / Sesuaikan Nilai Slip Gaji (Bonus, Lembur, Potongan Lain, Status Disetujui)
     */
    public function updateSlip()
    {
        if (session()->get('role') !== 'admin') {
            return $this->response->setStatusCode(403)->setJSON(['status' => 'error', 'message' => 'Akses ditolak.']);
        }

        $hrdModel = new HrdModel();
        $hrdModel->ensureSchema();
        $db = \Config\Database::connect();

        $id = (int) $this->request->getPost('id');
        $slip = $db->table('hrd_penggajian')->where('id', $id)->get()->getRowArray();
        if (!$slip) {
            return $this->response->setStatusCode(404)->setJSON(['status' => 'error', 'message' => 'Slip gaji tidak ditemukan.']);
        }
        if ($slip['status'] === 'Dibayar') {
            return $this->response->setStatusCode(400)->setJSON(['status' => 'error', 'message' => 'Slip yang sudah Dibayar tidak dapat diubah nominalnya.']);
        }

        $cleanRp = fn($val) => max(0, (float) str_replace(['.', ',', ' ', 'Rp'], '', (string) ($val ?? '0')));

        $gajiPokok   = $cleanRp($this->request->getPost('gaji_pokok_rp'));
        $gajiHarian  = $cleanRp($this->request->getPost('gaji_harian_rp'));
        $uangMakan   = $cleanRp($this->request->getPost('uang_makan_rp'));
        $tunjTetap   = $cleanRp($this->request->getPost('tunjangan_tetap_rp'));
        $lembur      = $cleanRp($this->request->getPost('lembur_rp'));
        $komisi      = $cleanRp($this->request->getPost('komisi_omzet_rp'));
        $bonus       = $cleanRp($this->request->getPost('bonus_tambahan_rp'));

        $potTelat    = $cleanRp($this->request->getPost('potongan_telat_rp'));
        $potAlfa     = $cleanRp($this->request->getPost('potongan_alfa_rp'));
        $potKasbon   = $cleanRp($this->request->getPost('potongan_kasbon_rp'));
        $potLain     = $cleanRp($this->request->getPost('potongan_lain_rp'));

        $totalPendapatan = $gajiPokok + $gajiHarian + $uangMakan + $tunjTetap + $lembur + $komisi + $bonus;
        $totalPotongan   = $potTelat + $potAlfa + $potKasbon + $potLain;
        $gajiBersih      = max(0, $totalPendapatan - $totalPotongan);

        $statusBaru = in_array($this->request->getPost('status'), ['Draft', 'Disetujui'], true)
            ? (string) $this->request->getPost('status')
            : $slip['status'];

        $db->table('hrd_penggajian')->where('id', $id)->update([
            'hari_hadir'         => max(0, (int) $this->request->getPost('hari_hadir')),
            'hari_terlambat'     => max(0, (int) $this->request->getPost('hari_terlambat')),
            'hari_alfa'          => max(0, (int) $this->request->getPost('hari_alfa')),
            'gaji_pokok_rp'      => $gajiPokok,
            'gaji_harian_rp'     => $gajiHarian,
            'uang_makan_rp'      => $uangMakan,
            'tunjangan_tetap_rp' => $tunjTetap,
            'lembur_rp'          => $lembur,
            'komisi_omzet_rp'    => $komisi,
            'bonus_tambahan_rp'  => $bonus,
            'potongan_telat_rp'  => $potTelat,
            'potongan_alfa_rp'   => $potAlfa,
            'potongan_kasbon_rp' => $potKasbon,
            'potongan_lain_rp'   => $potLain,
            'total_pendapatan'   => $totalPendapatan,
            'total_potongan'     => $totalPotongan,
            'gaji_bersih'        => $gajiBersih,
            'metode_bayar'       => trim((string) ($this->request->getPost('metode_bayar') ?: 'Transfer')),
            'status'             => $statusBaru,
            'catatan'            => trim((string) $this->request->getPost('catatan')) ?: null,
            'updated_at'         => date('Y-m-d H:i:s'),
        ]);

        return $this->response->setJSON([
            'status'  => 'success',
            'message' => "Slip gaji {$slip['nama_user']} berhasil diperbarui (Gaji Bersih: Rp " . number_format($gajiBersih, 0, ',', '.') . ")."
        ]);
    }

    /**
     * Bayar 1 Slip Gaji -> Otomatis Catat Pengeluaran di Buku Kas & Laporan Owner
     */
    public function bayarSlip($id)
    {
        if (session()->get('role') !== 'admin') {
            return $this->response->setStatusCode(403)->setJSON(['status' => 'error', 'message' => 'Akses ditolak.']);
        }

        $metode = trim((string) ($this->request->getPost('metode_bayar') ?: 'Transfer'));
        $catatKas = ($this->request->getPost('catat_buku_kas') !== '0');

        $result = $this->prosesPembayaranSlip((int) $id, $metode, $catatKas);
        if (!$result['ok']) {
            return $this->response->setStatusCode(400)->setJSON(['status' => 'error', 'message' => $result['message']]);
        }

        return $this->response->setJSON(['status' => 'success', 'message' => $result['message']]);
    }

    /**
     * Helper Inti Pembayaran 1 Slip Gaji (Idempotent + Transactional + Buku Kas + Pelunasan Kasbon)
     */
    private function prosesPembayaranSlip(int $slipId, string $metode, bool $catatBukuKas = true): array
    {
        $hrdModel = new HrdModel();
        $hrdModel->ensureSchema();
        $db = \Config\Database::connect();

        $slip = $db->table('hrd_penggajian')->where('id', $slipId)->get()->getRowArray();
        if (!$slip) {
            return ['ok' => false, 'message' => 'Slip gaji tidak ditemukan.'];
        }
        if ($slip['status'] === 'Dibayar') {
            return ['ok' => false, 'message' => "Slip {$slip['kode_slip']} sudah berstatus Dibayar sebelumnya."];
        }

        $db->transBegin();
        try {
            $now = date('Y-m-d H:i:s');
            $keuanganId = null;
            $gajiBersih = (float) $slip['gaji_bersih'];
            $blnNama = $this->namaBulan[(int) $slip['periode_bulan']] ?? $slip['periode_bulan'];

            // 1. Catat ke Buku Kas & Laporan Owner (data_keuangan) jika gaji_bersih > 0 & belum tercatat
            if ($catatBukuKas && $gajiBersih > 0 && empty($slip['id_keuangan'])) {
                $katExists = $db->table('kategori_keuangan')
                    ->where('LOWER(TRIM(nama_kategori))', 'gaji karyawan')
                    ->where('jenis', 'Pengeluaran')
                    ->get()->getRowArray();

                if (!$katExists) {
                    $maxRow = $db->query("SELECT MAX(id) as max_id FROM kategori_keuangan")->getRowArray();
                    $nextNum = ($maxRow ? (int) $maxRow['max_id'] : 0) + 1;
                    $kodeKat = 'MK' . str_pad((string) $nextNum, 4, '0', STR_PAD_LEFT);
                    $db->table('kategori_keuangan')->insert([
                        'kode_kategori' => $kodeKat,
                        'nama_kategori' => 'Gaji Karyawan',
                        'jenis'         => 'Pengeluaran',
                        'is_active'     => 1,
                    ]);
                }

                $db->table('data_keuangan')->insert([
                    'id_cabang'        => (int) ($slip['id_cabang'] ?: 1),
                    'tanggal'          => $now,
                    'jenis_keuangan'   => 'Pengeluaran',
                    'tipe_pengeluaran' => 'toko',
                    'nama_keuangan'    => 'Gaji Karyawan',
                    'total'            => $gajiBersih,
                    'keterangan'       => "Pembayaran Gaji {$slip['nama_user']} ({$slip['kode_user']}) Periode {$blnNama} {$slip['periode_tahun']} [{$slip['kode_slip']}] via {$metode}",
                    'is_locked'        => 1,
                    'kode_user'        => session()->get('kode_user') ?? 'ADMIN',
                ]);
                $keuanganId = $db->insertID();
            }

            // 2. Tandai Kasbon Belum Lunas milik karyawan sampai akhir bulan periode menjadi Dipotong Gaji
            if ((float) $slip['potongan_kasbon_rp'] > 0) {
                $endDate = sprintf('%04d-%02d-%02d', (int) $slip['periode_tahun'], (int) $slip['periode_bulan'], (int) date('t', strtotime($slip['periode_ym'] . '-01')));
                $db->table('hrd_kasbon')
                    ->where('user_id', (int) $slip['user_id'])
                    ->where('status', 'Belum Lunas')
                    ->where('tanggal <=', $endDate)
                    ->update([
                        'status'        => 'Dipotong Gaji',
                        'id_penggajian' => $slipId,
                    ]);
            }

            // 3. Update status slip menjadi Dibayar
            $db->table('hrd_penggajian')->where('id', $slipId)->update([
                'status'        => 'Dibayar',
                'metode_bayar'  => $metode,
                'tanggal_bayar' => $now,
                'id_keuangan'   => $keuanganId,
                'updated_at'    => $now,
            ]);

            if ($db->transStatus() === false) {
                $db->transRollback();
                return ['ok' => false, 'message' => 'Transaksi database gagal saat memproses pembayaran gaji.'];
            }

            $db->transCommit();
            AuditLogModel::log('BAYAR_GAJI', 'PENGGAJIAN', "Membayar gaji {$slip['nama_user']} ({$slip['kode_slip']}) sebesar Rp " . number_format($gajiBersih, 0, ',', '.') . " via {$metode}", null, ['id_keuangan' => $keuanganId], (int) ($slip['id_cabang'] ?: 1));

            return [
                'ok' => true,
                'message' => "Gaji {$slip['nama_user']} sebesar Rp " . number_format($gajiBersih, 0, ',', '.') . " berhasil dibayar & dicatat ke Buku Kas!"
            ];
        } catch (\Throwable $e) {
            $db->transRollback();
            return ['ok' => false, 'message' => 'Terjadi kesalahan: ' . $e->getMessage()];
        }
    }

    /**
     * Bayar Massal Semua Slip yang Belum Dibayar di Periode Terpilih
     */
    public function bayarSemua()
    {
        if (session()->get('role') !== 'admin') {
            return $this->response->setStatusCode(403)->setJSON(['status' => 'error', 'message' => 'Akses ditolak.']);
        }

        $bulan = (int) $this->request->getPost('bulan');
        $tahun = (int) $this->request->getPost('tahun');
        $filterCabang = (string) ($this->request->getPost('id_cabang') ?: 'semua');
        $ym = sprintf('%04d-%02d', $tahun, $bulan);

        $db = \Config\Database::connect();
        $builder = $db->table('hrd_penggajian')
            ->where('periode_ym', $ym)
            ->where('status !=', 'Dibayar');
        if ($filterCabang !== 'semua' && is_numeric($filterCabang)) {
            $builder->where('id_cabang', (int) $filterCabang);
        }
        $slips = $builder->get()->getResultArray();

        if (empty($slips)) {
            return $this->response->setStatusCode(400)->setJSON(['status' => 'error', 'message' => 'Tidak ada slip gaji yang menunggu pembayaran di periode ini.']);
        }

        $sukses = 0;
        $totalRp = 0;
        foreach ($slips as $sl) {
            $res = $this->prosesPembayaranSlip((int) $sl['id'], (string) ($sl['metode_bayar'] ?: 'Transfer'), true);
            if ($res['ok']) {
                $sukses++;
                $totalRp += (float) $sl['gaji_bersih'];
            }
        }

        return $this->response->setJSON([
            'status'  => 'success',
            'message' => "{$sukses} slip gaji berhasil dibayar (Total Rp " . number_format($totalRp, 0, ',', '.') . ") & otomatis masuk Buku Kas!"
        ]);
    }

    /**
     * Hapus Draft Slip Gaji (Hanya jika belum Dibayar)
     */
    public function hapusSlip($id)
    {
        if (session()->get('role') !== 'admin') {
            return $this->response->setStatusCode(403)->setJSON(['status' => 'error', 'message' => 'Akses ditolak.']);
        }
        $db = \Config\Database::connect();
        $slip = $db->table('hrd_penggajian')->where('id', (int) $id)->get()->getRowArray();
        if (!$slip) {
            return $this->response->setStatusCode(404)->setJSON(['status' => 'error', 'message' => 'Slip tidak ditemukan.']);
        }
        if ($slip['status'] === 'Dibayar') {
            return $this->response->setStatusCode(400)->setJSON(['status' => 'error', 'message' => 'Slip yang sudah Dibayar tidak boleh dihapus.']);
        }
        $db->table('hrd_penggajian')->where('id', (int) $id)->delete();
        return $this->response->setJSON(['status' => 'success', 'message' => 'Draft slip gaji berhasil dihapus.']);
    }

    /**
     * Catat Kasbon Baru Karyawan
     */
    public function simpanKasbon()
    {
        if (session()->get('role') !== 'admin') {
            return redirect()->to('/dashboard')->with('error', 'Akses ditolak.');
        }

        $hrdModel = new HrdModel();
        $hrdModel->ensureSchema();
        $db = \Config\Database::connect();

        $userId = (int) $this->request->getPost('user_id');
        $tanggal = trim((string) ($this->request->getPost('tanggal') ?: date('Y-m-d')));
        $nominal = (float) str_replace(['.', ',', ' ', 'Rp'], '', (string) $this->request->getPost('nominal'));
        $keterangan = trim((string) $this->request->getPost('keterangan'));
        $catatKas = $this->request->getPost('catat_kas_keluar') ? 1 : 0;

        $user = $db->table('users')->where('id', $userId)->get()->getRowArray();
        if (!$user || $nominal <= 0) {
            return redirect()->back()->with('error', 'Karyawan dan nominal kasbon (> 0) wajib diisi.');
        }

        $idCabang = (int) ($user['id_cabang'] ?: 1);
        $now = date('Y-m-d H:i:s');
        $keuanganId = null;

        if ($catatKas === 1) {
            $db->table('data_keuangan')->insert([
                'id_cabang'        => $idCabang,
                'tanggal'          => $tanggal . ' ' . date('H:i:s'),
                'jenis_keuangan'   => 'Pengeluaran',
                'tipe_pengeluaran' => 'toko',
                'nama_keuangan'    => 'Kasbon Karyawan',
                'total'            => $nominal,
                'keterangan'       => "Kasbon {$user['nama_user']} ({$user['kode_user']}): {$keterangan}",
                'is_locked'        => 1,
                'kode_user'        => session()->get('kode_user') ?? 'ADMIN',
            ]);
            $keuanganId = $db->insertID();
        }

        $db->table('hrd_kasbon')->insert([
            'user_id'          => $userId,
            'kode_user'        => $user['kode_user'],
            'nama_user'        => $user['nama_user'],
            'id_cabang'        => $idCabang,
            'tanggal'          => $tanggal,
            'nominal'          => $nominal,
            'keterangan'       => $keterangan ?: 'Kasbon Karyawan',
            'status'           => 'Belum Lunas',
            'catat_kas_keluar' => $catatKas,
            'id_keuangan'      => $keuanganId,
            'created_by'       => session()->get('kode_user'),
            'created_at'       => $now,
        ]);

        return redirect()->to(base_url('penggajian?tab=kasbon'))->with('success', "Kasbon {$user['nama_user']} sebesar Rp " . number_format($nominal, 0, ',', '.') . " berhasil dicatat!");
    }

    /**
     * Hapus atau Lunasi Kasbon Manual
     */
    public function hapusKasbon($id)
    {
        if (session()->get('role') !== 'admin') {
            return $this->response->setStatusCode(403)->setJSON(['status' => 'error', 'message' => 'Akses ditolak.']);
        }
        $db = \Config\Database::connect();
        $row = $db->table('hrd_kasbon')->where('id', (int) $id)->get()->getRowArray();
        if (!$row) {
            return $this->response->setStatusCode(404)->setJSON(['status' => 'error', 'message' => 'Data kasbon tidak ditemukan.']);
        }
        if ($row['status'] === 'Dipotong Gaji') {
            return $this->response->setStatusCode(400)->setJSON(['status' => 'error', 'message' => 'Kasbon yang sudah dipotong di slip gaji tidak bisa dihapus.']);
        }
        $db->table('hrd_kasbon')->where('id', (int) $id)->delete();
        return $this->response->setJSON(['status' => 'success', 'message' => 'Data kasbon berhasil dihapus.']);
    }

    /**
     * Cetak / Lihat Slip Gaji (Admin bisa lihat semua; Karyawan hanya slip miliknya yang Disetujui/Dibayar)
     */
    public function slip($id)
    {
        $session = session();
        if (!$session->get('is_logged_in')) {
            return redirect()->to('/login');
        }

        $hrdModel = new HrdModel();
        $hrdModel->ensureSchema();
        $db = \Config\Database::connect();

        $slip = $db->table('hrd_penggajian g')
            ->select('g.*, c.nama_cabang, c.alamat as alamat_cabang, c.telepon as telepon_cabang, u.telepon, kg.no_rekening')
            ->join('cabang c', 'c.id = g.id_cabang', 'left')
            ->join('users u', 'u.id = g.user_id', 'left')
            ->join('hrd_karyawan_gaji kg', 'kg.user_id = g.user_id', 'left')
            ->where('g.id', (int) $id)
            ->get()->getRowArray();

        if (!$slip) {
            return redirect()->to('/dashboard')->with('error', 'Slip gaji tidak ditemukan.');
        }

        $isAdmin = ($session->get('role') === 'admin');
        if (!$isAdmin) {
            if ((int) $slip['user_id'] !== (int) $session->get('user_id') || !in_array($slip['status'], ['Disetujui', 'Dibayar'], true)) {
                return redirect()->to('/absensi')->with('error', 'Anda tidak memiliki akses melihat slip gaji ini.');
            }
        }

        return view('penggajian/slip', [
            'title'     => 'Slip Gaji - ' . $slip['nama_user'],
            'slip'      => $slip,
            'namaBulan' => $this->namaBulan,
            'isAdmin'   => $isAdmin,
        ]);
    }
}
