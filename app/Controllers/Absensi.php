<?php

namespace App\Controllers;

use App\Models\HrdModel;
use App\Models\AuditLogModel;

class Absensi extends BaseController
{
    /**
     * Halaman Mobile-First PWA Absensi Karyawan (bisa dijalankan di HP Android & Desktop)
     */
    public function index()
    {
        $session = session();
        if (!$session->get('is_logged_in')) {
            return redirect()->to('/login?redirect=absensi');
        }

        $hrdModel = new HrdModel();
        $hrdModel->ensureSchema();
        $db = \Config\Database::connect();

        $userId = (int) $session->get('user_id');
        $kodeUser = (string) $session->get('kode_user');
        $role = (string) $session->get('role');
        $userCabangId = (int) ($session->get('id_cabang') ?: 1);
        $canSwitch = ($role === 'admin' || (int) $session->get('can_switch_cabang') === 1);

        $today = date('Y-m-d');
        $bulan = (int) ($this->request->getGet('bulan') ?: date('m'));
        $tahun = (int) ($this->request->getGet('tahun') ?: date('Y'));
        if ($bulan < 1 || $bulan > 12) $bulan = (int) date('m');
        $ym = sprintf('%04d-%02d', $tahun, $bulan);
        $tabActive = (string) ($this->request->getGet('tab') ?: 'absen');
        if (!in_array($tabActive, ['absen', 'riwayat', 'gaji'], true)) {
            $tabActive = 'absen';
        }
        $daysInMonth = (int) date('t', strtotime($ym . '-01'));
        $firstDayIso = (int) date('N', strtotime($ym . '-01')); // 1 (Senin) .. 7 (Minggu)

        // Ambil pengaturan absensi per cabang yang aktif
        $cabangList = $db->table('cabang')->where('status', 'Aktif')->orderBy('is_pusat', 'DESC')->orderBy('id', 'ASC')->get()->getResultArray();
        $settingsMap = [];
        foreach ($cabangList as $cb) {
            $settingsMap[(int) $cb['id']] = $hrdModel->getPengaturanAbsensi((int) $cb['id']);
        }
        $settingAktif = $settingsMap[$userCabangId] ?? $hrdModel->getPengaturanAbsensi($userCabangId);

        // Info komponen jam kerja khusus karyawan jika ada
        $empGaji = $db->table('hrd_karyawan_gaji')->where('user_id', $userId)->get()->getRowArray();

        // Data absensi hari ini untuk user yang login
        $absenHariIni = $db->table('hrd_absensi')
            ->where('user_id', $userId)
            ->where('tanggal', $today)
            ->get()->getRowArray();

        // Riwayat absensi bulan terpilih milik user sendiri
        $riwayatBulanIni = $db->table('hrd_absensi a')
            ->select('a.*, c.nama_cabang')
            ->join('cabang c', 'c.id = a.id_cabang', 'left')
            ->where('a.user_id', $userId)
            ->where("SUBSTR(a.tanggal, 1, 7) =", $ym)
            ->orderBy('a.tanggal', 'DESC')
            ->get()->getResultArray();

        // Hitung ringkasan kehadiran bulan ini milik user sendiri & petakan per tanggal
        $summary = ['Hadir' => 0, 'Terlambat' => 0, 'IzinSakit' => 0, 'Alfa' => 0];
        $riwayatByDate = [];
        foreach ($riwayatBulanIni as $r) {
            $riwayatByDate[$r['tanggal']] = $r;
            if ($r['status_kehadiran'] === 'Hadir') $summary['Hadir']++;
            elseif ($r['status_kehadiran'] === 'Terlambat') $summary['Terlambat']++;
            elseif (in_array($r['status_kehadiran'], ['Izin', 'Sakit'], true)) $summary['IzinSakit']++;
            elseif ($r['status_kehadiran'] === 'Alfa') $summary['Alfa']++;
        }

        // Ambil kasbon aktif milik user sendiri (tanpa bocor ke karyawan lain)
        $kasbonAktif = (float) ($db->table('hrd_kasbon')
            ->selectSum('nominal')
            ->where('user_id', $userId)
            ->where('status', 'Belum Lunas')
            ->get()->getRowArray()['nominal'] ?? 0);

        // Ambil slip gaji milik user sendiri yang sudah Disetujui / Dibayar
        $slipGajiSaya = $db->table('hrd_penggajian')
            ->where('user_id', $userId)
            ->whereIn('status', ['Disetujui', 'Dibayar'])
            ->orderBy('periode_ym', 'DESC')
            ->limit(6)
            ->get()->getResultArray();

        return view('absensi/mobile', [
            'title'            => 'Absensi Karyawan',
            'today'            => $today,
            'bulan'            => $bulan,
            'tahun'            => $tahun,
            'tabActive'        => $tabActive,
            'daysInMonth'      => $daysInMonth,
            'firstDayIso'      => $firstDayIso,
            'riwayatByDate'    => $riwayatByDate,
            'user_id'          => $userId,
            'kode_user'        => $kodeUser,
            'nama_user'        => $session->get('nama_user'),
            'role'             => $role,
            'user_cabang_id'   => $userCabangId,
            'can_switch'       => $canSwitch,
            'cabangList'       => $cabangList,
            'settingsMap'      => $settingsMap,
            'settingAktif'     => $settingAktif,
            'empGaji'          => $empGaji,
            'absenHariIni'     => $absenHariIni,
            'riwayatBulanIni'  => $riwayatBulanIni,
            'summary'          => $summary,
            'kasbonAktif'      => $kasbonAktif,
            'slipGajiSaya'     => $slipGajiSaya,
        ]);
    }

    /**
     * Endpoint JSON Data Kalender Absensi 1 Bulan (untuk Modal Admin maupun AJAX)
     * Privasi: Kasir hanya dapat melihat datanya sendiri; Admin dapat melihat karyawan mana saja.
     */
    public function kalenderData()
    {
        $session = session();
        if (!$session->get('is_logged_in')) {
            return $this->response->setStatusCode(401)->setJSON(['status' => 'error', 'message' => 'Sesi login habis.']);
        }

        $hrdModel = new HrdModel();
        $hrdModel->ensureSchema();
        $db = \Config\Database::connect();

        $isAdmin = ($session->get('role') === 'admin');
        $targetUserId = $isAdmin
            ? (int) ($this->request->getGet('user_id') ?: $session->get('user_id'))
            : (int) $session->get('user_id');

        $bulan = (int) ($this->request->getGet('bulan') ?: date('m'));
        $tahun = (int) ($this->request->getGet('tahun') ?: date('Y'));
        if ($bulan < 1 || $bulan > 12) $bulan = (int) date('m');
        $ym = sprintf('%04d-%02d', $tahun, $bulan);

        $user = $db->table('users')->select('id, kode_user, nama_user')->where('id', $targetUserId)->get()->getRowArray();
        $rows = $db->table('hrd_absensi a')
            ->select('a.id, a.tanggal, a.jam_masuk, a.jam_pulang, a.status_kehadiran, a.menit_terlambat, a.menit_lembur, a.durasi_kerja_menit, a.alamat_masuk, a.alamat_pulang, a.catatan, c.nama_cabang')
            ->join('cabang c', 'c.id = a.id_cabang', 'left')
            ->where('a.user_id', $targetUserId)
            ->where("SUBSTR(a.tanggal, 1, 7) =", $ym)
            ->orderBy('a.tanggal', 'ASC')
            ->get()->getResultArray();

        $summary = ['Hadir' => 0, 'Terlambat' => 0, 'IzinSakit' => 0, 'Alfa' => 0];
        $daysMap = [];
        foreach ($rows as $r) {
            $daysMap[$r['tanggal']] = [
                'status'        => $r['status_kehadiran'],
                'jam_masuk'     => !empty($r['jam_masuk']) ? date('H:i', strtotime($r['jam_masuk'])) : null,
                'jam_pulang'    => !empty($r['jam_pulang']) ? date('H:i', strtotime($r['jam_pulang'])) : null,
                'telat_mnt'     => (int) $r['menit_terlambat'],
                'lembur_mnt'    => (int) $r['menit_lembur'],
                'durasi_mnt'    => (int) $r['durasi_kerja_menit'],
                'cabang'        => $r['nama_cabang'] ?? 'Toko',
                'alamat_masuk'  => $r['alamat_masuk'] ?? '',
                'alamat_pulang' => $r['alamat_pulang'] ?? '',
                'catatan'       => $r['catatan'] ?? '',
            ];
            if ($r['status_kehadiran'] === 'Hadir') $summary['Hadir']++;
            elseif ($r['status_kehadiran'] === 'Terlambat') $summary['Terlambat']++;
            elseif (in_array($r['status_kehadiran'], ['Izin', 'Sakit'], true)) $summary['IzinSakit']++;
            elseif ($r['status_kehadiran'] === 'Alfa') $summary['Alfa']++;
        }

        return $this->response->setJSON([
            'status'         => 'success',
            'user'           => $user,
            'bulan'          => $bulan,
            'tahun'          => $tahun,
            'days_in_month'  => (int) date('t', strtotime($ym . '-01')),
            'first_day_iso'  => (int) date('N', strtotime($ym . '-01')),
            'summary'        => $summary,
            'days'           => $daysMap,
        ]);
    }

    /**
     * Proses Absen Masuk / Absen Pulang dari HP Android atau Desktop Browser
     */
    public function clock()
    {
        $session = session();
        if (!$session->get('is_logged_in')) {
            return $this->response->setStatusCode(401)->setJSON([
                'status' => 'error',
                'message' => 'Sesi login habis. Silakan login ulang terlebih dahulu.'
            ]);
        }

        $hrdModel = new HrdModel();
        $hrdModel->ensureSchema();
        $db = \Config\Database::connect();

        $userId = (int) $session->get('user_id');
        $kodeUser = (string) $session->get('kode_user');
        $namaUser = (string) $session->get('nama_user');
        $role = (string) $session->get('role');
        $canSwitch = ($role === 'admin' || (int) $session->get('can_switch_cabang') === 1);

        $tipe = strtolower(trim((string) $this->request->getPost('tipe'))); // 'masuk' atau 'pulang'
        if (!in_array($tipe, ['masuk', 'pulang'], true)) {
            return $this->response->setStatusCode(400)->setJSON([
                'status' => 'error',
                'message' => 'Tipe absensi tidak valid.'
            ]);
        }

        $idCabangPost = (int) ($this->request->getPost('id_cabang') ?: $session->get('id_cabang') ?: 1);
        $idCabang = $canSwitch ? $idCabangPost : (int) ($session->get('id_cabang') ?: 1);

        $setting = $hrdModel->getPengaturanAbsensi($idCabang);
        $empGaji = $db->table('hrd_karyawan_gaji')->where('user_id', $userId)->get()->getRowArray();

        $fotoBase64 = trim((string) $this->request->getPost('foto_base64'));
        $lat = $this->request->getPost('latitude');
        $lng = $this->request->getPost('longitude');
        $alamatLokasi = trim((string) $this->request->getPost('alamat_lokasi'));
        if (strlen($alamatLokasi) > 250) {
            $alamatLokasi = substr($alamatLokasi, 0, 247) . '...';
        }
        $catatan = trim((string) $this->request->getPost('catatan'));
        $deviceInfo = substr((string) $this->request->getUserAgent()->getAgentString(), 0, 240);

        // Validasi Foto Selfie jika wajib
        if ((int) ($setting['wajib_selfie'] ?? 1) === 1) {
            if (empty($fotoBase64) || strpos($fotoBase64, 'data:image/') !== 0) {
                return $this->response->setStatusCode(400)->setJSON([
                    'status' => 'error',
                    'message' => 'Foto selfie kamera wajib diambil sebelum melakukan absensi!'
                ]);
            }
        }
        if (strlen($fotoBase64) > 700000) {
            return $this->response->setStatusCode(400)->setJSON([
                'status' => 'error',
                'message' => 'Ukuran foto terlalu besar, silakan ulangi ambil foto.'
            ]);
        }

        // Validasi Lokasi GPS terhadap Koordinat Toko Cabang (jika koordinat toko sudah diset Admin)
        $jarakMeter = null;
        $lokasiValid = 1;
        $tokoLat = $setting['latitude'] !== null && $setting['latitude'] !== '' ? (float) $setting['latitude'] : null;
        $tokoLng = $setting['longitude'] !== null && $setting['longitude'] !== '' ? (float) $setting['longitude'] : null;
        $radiusMax = max(10, (int) ($setting['radius_meter'] ?? 150));
        $wajibGps = ((int) ($setting['wajib_gps'] ?? 1) === 1);

        $hasUserCoords = ($lat !== null && $lat !== '' && $lng !== null && $lng !== '' && is_numeric($lat) && is_numeric($lng));
        if ($wajibGps && !$hasUserCoords) {
            return $this->response->setStatusCode(400)->setJSON([
                'status' => 'error',
                'message' => 'Lokasi GPS HP belum terdeteksi. Aktifkan GPS / Lokasi di HP Android Anda dan izinkan akses lokasi di browser.'
            ]);
        }

        if ($hasUserCoords && $tokoLat !== null && $tokoLng !== null) {
            $jarakMeter = $hrdModel->calculateDistanceMeters((float) $lat, (float) $lng, $tokoLat, $tokoLng);
            if ($jarakMeter > $radiusMax) {
                $lokasiValid = 0;
                if ($wajibGps) {
                    return $this->response->setStatusCode(400)->setJSON([
                        'status' => 'error',
                        'message' => "Posisi Anda berjarak {$jarakMeter} meter dari toko (batas maksimal {$radiusMax} meter). Silakan mendekat ke area toko lalu klik Refresh GPS."
                    ]);
                }
            }
        }

        if ($hasUserCoords && $alamatLokasi === '') {
            $alamatLokasi = (string) ($hrdModel->reverseGeocode((float) $lat, (float) $lng) ?? '');
        }

        $today = date('Y-m-d');
        $now = date('Y-m-d H:i:s');

        $existing = $db->table('hrd_absensi')
            ->where('user_id', $userId)
            ->where('tanggal', $today)
            ->get()->getRowArray();

        $jamMasukStandar = !empty($empGaji['jam_masuk_khusus']) ? $empGaji['jam_masuk_khusus'] : ($setting['jam_masuk'] ?? '08:00');
        $jamPulangStandar = !empty($empGaji['jam_pulang_khusus']) ? $empGaji['jam_pulang_khusus'] : ($setting['jam_pulang'] ?? '21:00');
        $toleransi = max(0, (int) ($setting['toleransi_telat_menit'] ?? 15));

        if ($tipe === 'masuk') {
            if ($existing && !empty($existing['jam_masuk'])) {
                return $this->response->setStatusCode(400)->setJSON([
                    'status' => 'error',
                    'message' => 'Anda sudah melakukan Absen Masuk hari ini pada pukul ' . date('H:i', strtotime($existing['jam_masuk'])) . ' WIB.'
                ]);
            }

            $tsMasuk = strtotime($now);
            $tsStandar = strtotime($today . ' ' . $jamMasukStandar . ':00');
            $selisihMenit = (int) floor(($tsMasuk - $tsStandar) / 60);
            $menitTerlambat = ($selisihMenit > $toleransi) ? $selisihMenit : 0;
            $statusKehadiran = ($menitTerlambat > 0) ? 'Terlambat' : 'Hadir';

            $payload = [
                'user_id'            => $userId,
                'kode_user'          => $kodeUser,
                'nama_user'          => $namaUser,
                'id_cabang'          => $idCabang,
                'tanggal'            => $today,
                'jam_masuk'          => $now,
                'status_kehadiran'   => $statusKehadiran,
                'menit_terlambat'    => $menitTerlambat,
                'lat_masuk'          => $hasUserCoords ? (float) $lat : null,
                'lng_masuk'          => $hasUserCoords ? (float) $lng : null,
                'jarak_masuk_meter'  => $jarakMeter,
                'lokasi_masuk_valid' => $lokasiValid,
                'alamat_masuk'       => $alamatLokasi ?: null,
                'foto_masuk'         => $fotoBase64 ?: null,
                'device_info'        => $deviceInfo,
                'catatan'            => $catatan ?: ($existing['catatan'] ?? null),
                'updated_at'         => $now,
            ];

            if ($existing) {
                $db->table('hrd_absensi')->where('id', $existing['id'])->update($payload);
            } else {
                $payload['created_at'] = $now;
                $db->table('hrd_absensi')->insert($payload);
            }

            AuditLogModel::log('ABSEN_MASUK', 'ABSENSI', "{$namaUser} ({$kodeUser}) absen masuk pukul " . date('H:i:s') . " ({$statusKehadiran})", null, ['jarak_m' => $jarakMeter, 'telat_mnt' => $menitTerlambat], $idCabang);

            $infoTelat = $menitTerlambat > 0 ? " (Terlambat {$menitTerlambat} menit)" : " (Tepat Waktu)";
            return $this->response->setJSON([
                'status'  => 'success',
                'message' => "Absen Masuk berhasil dicatat pukul " . date('H:i:s') . " WIB{$infoTelat}!"
            ]);
        } else {
            // ABSEN PULANG
            if (!$existing || empty($existing['jam_masuk'])) {
                return $this->response->setStatusCode(400)->setJSON([
                    'status' => 'error',
                    'message' => 'Anda belum melakukan Absen Masuk hari ini.'
                ]);
            }
            if (!empty($existing['jam_pulang'])) {
                return $this->response->setStatusCode(400)->setJSON([
                    'status' => 'error',
                    'message' => 'Anda sudah melakukan Absen Pulang hari ini pada pukul ' . date('H:i', strtotime($existing['jam_pulang'])) . ' WIB.'
                ]);
            }

            $tsPulang = strtotime($now);
            $tsMasuk  = strtotime($existing['jam_masuk']);
            $durasiMenit = max(0, (int) round(($tsPulang - $tsMasuk) / 60));

            // Hitung lembur otomatis jika pulang melewati jam pulang standar minimal 30 menit
            $tsPulangStandar = strtotime($today . ' ' . $jamPulangStandar . ':00');
            $extraMenit = (int) floor(($tsPulang - $tsPulangStandar) / 60);
            $menitLembur = ($extraMenit >= 30) ? $extraMenit : (int) ($existing['menit_lembur'] ?? 0);

            $catatanGabung = trim((string) ($existing['catatan'] ?? ''));
            if ($catatan !== '') {
                $catatanGabung = $catatanGabung !== '' ? ($catatanGabung . ' | Pulang: ' . $catatan) : $catatan;
            }

            $db->table('hrd_absensi')->where('id', $existing['id'])->update([
                'jam_pulang'          => $now,
                'durasi_kerja_menit'  => $durasiMenit,
                'menit_lembur'        => $menitLembur,
                'lat_pulang'          => $hasUserCoords ? (float) $lat : null,
                'lng_pulang'          => $hasUserCoords ? (float) $lng : null,
                'jarak_pulang_meter'  => $jarakMeter,
                'lokasi_pulang_valid' => $lokasiValid,
                'alamat_pulang'       => $alamatLokasi ?: null,
                'foto_pulang'         => $fotoBase64 ?: null,
                'catatan'             => $catatanGabung ?: null,
                'updated_at'          => $now,
            ]);

            AuditLogModel::log('ABSEN_PULANG', 'ABSENSI', "{$namaUser} ({$kodeUser}) absen pulang pukul " . date('H:i:s'), null, ['durasi_mnt' => $durasiMenit, 'lembur_mnt' => $menitLembur], $idCabang);

            return $this->response->setJSON([
                'status'  => 'success',
                'message' => "Absen Pulang berhasil dicatat pukul " . date('H:i:s') . " WIB! Total jam kerja: " . floor($durasiMenit / 60) . " jam " . ($durasiMenit % 60) . " menit."
            ]);
        }
    }

    /**
     * Pengajuan Izin / Sakit oleh Karyawan dari HP Android
     */
    public function ajukanIzin()
    {
        $session = session();
        if (!$session->get('is_logged_in')) {
            return $this->response->setStatusCode(401)->setJSON(['status' => 'error', 'message' => 'Sesi login berakhir.']);
        }

        $hrdModel = new HrdModel();
        $hrdModel->ensureSchema();
        $db = \Config\Database::connect();

        $userId = (int) $session->get('user_id');
        $kodeUser = (string) $session->get('kode_user');
        $namaUser = (string) $session->get('nama_user');
        $idCabang = (int) ($session->get('id_cabang') ?: 1);

        $tanggal = trim((string) ($this->request->getPost('tanggal') ?: date('Y-m-d')));
        $status = trim((string) $this->request->getPost('status_kehadiran'));
        $catatan = trim((string) $this->request->getPost('catatan'));

        if (!in_array($status, ['Izin', 'Sakit'], true)) {
            return $this->response->setStatusCode(400)->setJSON(['status' => 'error', 'message' => 'Pilih jenis Izin atau Sakit.']);
        }
        if ($catatan === '') {
            return $this->response->setStatusCode(400)->setJSON(['status' => 'error', 'message' => 'Alasan / keterangan izin wajib diisi.']);
        }

        $existing = $db->table('hrd_absensi')
            ->where('user_id', $userId)
            ->where('tanggal', $tanggal)
            ->get()->getRowArray();

        if ($existing && !empty($existing['jam_masuk'])) {
            return $this->response->setStatusCode(400)->setJSON(['status' => 'error', 'message' => 'Tanggal tersebut sudah memiliki catatan absen masuk.']);
        }

        $now = date('Y-m-d H:i:s');
        $payload = [
            'user_id'          => $userId,
            'kode_user'        => $kodeUser,
            'nama_user'        => $namaUser,
            'id_cabang'        => $idCabang,
            'tanggal'          => $tanggal,
            'status_kehadiran' => $status,
            'menit_terlambat'  => 0,
            'menit_lembur'     => 0,
            'catatan'          => $catatan,
            'updated_at'       => $now,
        ];

        if ($existing) {
            $db->table('hrd_absensi')->where('id', $existing['id'])->update($payload);
        } else {
            $payload['created_at'] = $now;
            $db->table('hrd_absensi')->insert($payload);
        }

        AuditLogModel::log('ABSEN_IZIN', 'ABSENSI', "{$namaUser} mengajukan {$status} tanggal {$tanggal}: {$catatan}", null, null, $idCabang);

        return $this->response->setJSON([
            'status'  => 'success',
            'message' => "Pengajuan {$status} untuk tanggal " . date('d/m/Y', strtotime($tanggal)) . " berhasil disimpan."
        ]);
    }

    /**
     * Halaman Monitor & Kelola Absensi Seluruh Karyawan (Khusus Admin / Owner)
     */
    public function rekap()
    {
        if (session()->get('role') !== 'admin') {
            return redirect()->to('/absensi')->with('error', 'Halaman Rekap Absensi hanya untuk Admin/Owner.');
        }

        $hrdModel = new HrdModel();
        $hrdModel->ensureSchema();
        $db = \Config\Database::connect();

        $bulan = (int) ($this->request->getGet('bulan') ?: date('m'));
        $tahun = (int) ($this->request->getGet('tahun') ?: date('Y'));
        $tanggalFilter = trim((string) ($this->request->getGet('tanggal') ?? ''));
        $filterCabang = (string) ($this->request->getGet('id_cabang') ?: 'semua');
        $filterUser = (string) ($this->request->getGet('user_id') ?: 'semua');
        $ym = sprintf('%04d-%02d', $tahun, $bulan);

        $cabangList = $db->table('cabang')->where('status', 'Aktif')->orderBy('is_pusat', 'DESC')->orderBy('id', 'ASC')->get()->getResultArray();
        $karyawanList = $hrdModel->getKaryawanDenganGaji(null, true);

        // Pengaturan per cabang
        $settingsList = [];
        foreach ($cabangList as $cb) {
            $settingsList[$cb['id']] = $hrdModel->getPengaturanAbsensi((int) $cb['id']);
        }

        $builder = $db->table('hrd_absensi a')
            ->select('a.*, c.nama_cabang')
            ->join('cabang c', 'c.id = a.id_cabang', 'left');

        if ($tanggalFilter !== '') {
            $builder->where('a.tanggal', $tanggalFilter);
        } else {
            $builder->where("SUBSTR(a.tanggal, 1, 7) =", $ym);
        }

        if ($filterCabang !== 'semua' && is_numeric($filterCabang)) {
            $builder->where('a.id_cabang', (int) $filterCabang);
        }
        if ($filterUser !== 'semua' && is_numeric($filterUser)) {
            $builder->where('a.user_id', (int) $filterUser);
        }

        $absensiRows = $builder->orderBy('a.tanggal', 'DESC')->orderBy('a.jam_masuk', 'DESC')->get()->getResultArray();
        $this->backfillAbsensiAddresses($db, $hrdModel, $absensiRows);

        // Ringkasan bulanan per karyawan
        $rekapMap = $hrdModel->getRekapAbsensiBulanan($bulan, $tahun, ($filterCabang !== 'semua' && is_numeric($filterCabang)) ? (int) $filterCabang : null);

        // Statistik hari ini
        $today = date('Y-m-d');
        $todayRows = $db->table('hrd_absensi')->where('tanggal', $today)->get()->getResultArray();
        $statToday = ['hadir' => 0, 'telat' => 0, 'izin' => 0, 'belum' => 0];
        $checkedInIds = [];
        foreach ($todayRows as $tr) {
            $checkedInIds[(int) $tr['user_id']] = true;
            if ($tr['status_kehadiran'] === 'Hadir') $statToday['hadir']++;
            elseif ($tr['status_kehadiran'] === 'Terlambat') $statToday['telat']++;
            elseif (in_array($tr['status_kehadiran'], ['Izin', 'Sakit'], true)) $statToday['izin']++;
        }
        foreach ($karyawanList as $kr) {
            if ($kr['role'] !== 'admin' && empty($checkedInIds[(int) $kr['user_id']])) {
                $statToday['belum']++;
            }
        }

        return view('absensi/rekap', [
            'title'         => 'Monitoring Absensi Karyawan & Pengaturan GPS',
            'bulan'         => $bulan,
            'tahun'         => $tahun,
            'tanggalFilter' => $tanggalFilter,
            'filterCabang'  => $filterCabang,
            'filterUser'    => $filterUser,
            'cabangList'    => $cabangList,
            'karyawanList'  => $karyawanList,
            'settingsList'  => $settingsList,
            'absensiRows'   => $absensiRows,
            'rekapMap'      => $rekapMap,
            'statToday'     => $statToday,
            'today'         => $today,
        ]);
    }

    /**
     * Lengkapi alamat GPS masuk/pulang untuk baris log absensi yang sudah punya koordinat namun belum ber-alamat.
     */
    private function backfillAbsensiAddresses($db, HrdModel $hrdModel, array &$rows): void
    {
        $externalHits = 0;
        $maxExternalPerRequest = 5;

        foreach ($rows as &$row) {
            $updates = [];

            if (!empty($row['lat_masuk']) && !empty($row['lng_masuk']) && empty($row['alamat_masuk'])) {
                $usedExt = false;
                if ($externalHits > 0 && $externalHits < $maxExternalPerRequest) {
                    // Hormati rate-limit Nominatim bila perlu request eksternal baru
                }
                if ($externalHits < $maxExternalPerRequest) {
                    $addr = $hrdModel->reverseGeocode((float) $row['lat_masuk'], (float) $row['lng_masuk'], $usedExt);
                    if ($usedExt) {
                        $externalHits++;
                        usleep(250000);
                    }
                    if (!empty($addr)) {
                        $row['alamat_masuk'] = $addr;
                        $updates['alamat_masuk'] = $addr;
                    }
                }
            }

            if (!empty($row['lat_pulang']) && !empty($row['lng_pulang']) && empty($row['alamat_pulang'])) {
                if ($externalHits < $maxExternalPerRequest) {
                    $usedExt = false;
                    $addrOut = $hrdModel->reverseGeocode((float) $row['lat_pulang'], (float) $row['lng_pulang'], $usedExt);
                    if ($usedExt) {
                        $externalHits++;
                        usleep(250000);
                    }
                    if (!empty($addrOut)) {
                        $row['alamat_pulang'] = $addrOut;
                        $updates['alamat_pulang'] = $addrOut;
                    }
                }
            }

            if (!empty($updates) && !empty($row['id'])) {
                $db->table('hrd_absensi')->where('id', (int) $row['id'])->update($updates);
            }
        }
        unset($row);
    }

    /**
     * Admin simpan / koreksi data absensi manual karyawan
     */
    public function simpanManual()
    {
        if (session()->get('role') !== 'admin') {
            return redirect()->to('/absensi')->with('error', 'Akses ditolak.');
        }

        $hrdModel = new HrdModel();
        $hrdModel->ensureSchema();
        $db = \Config\Database::connect();

        $userId = (int) $this->request->getPost('user_id');
        $tanggal = trim((string) $this->request->getPost('tanggal'));
        $status = trim((string) $this->request->getPost('status_kehadiran'));
        $jamMasukInp = trim((string) $this->request->getPost('jam_masuk'));
        $jamPulangInp = trim((string) $this->request->getPost('jam_pulang'));
        $menitTerlambat = max(0, (int) $this->request->getPost('menit_terlambat'));
        $menitLembur = max(0, (int) $this->request->getPost('menit_lembur'));
        $catatan = trim((string) $this->request->getPost('catatan'));

        $user = $db->table('users')->where('id', $userId)->get()->getRowArray();
        if (!$user || $tanggal === '') {
            return redirect()->back()->with('error', 'Karyawan dan tanggal wajib dipilih.');
        }

        $idCabang = (int) ($this->request->getPost('id_cabang') ?: $user['id_cabang'] ?: 1);
        $jamMasuk = $jamMasukInp !== '' ? ($tanggal . ' ' . (strlen($jamMasukInp) === 5 ? $jamMasukInp . ':00' : $jamMasukInp)) : null;
        $jamPulang = $jamPulangInp !== '' ? ($tanggal . ' ' . (strlen($jamPulangInp) === 5 ? $jamPulangInp . ':00' : $jamPulangInp)) : null;

        $durasi = 0;
        if ($jamMasuk && $jamPulang) {
            $durasi = max(0, (int) round((strtotime($jamPulang) - strtotime($jamMasuk)) / 60));
        }

        $now = date('Y-m-d H:i:s');
        $existing = $db->table('hrd_absensi')->where('user_id', $userId)->where('tanggal', $tanggal)->get()->getRowArray();

        $payload = [
            'user_id'            => $userId,
            'kode_user'          => $user['kode_user'],
            'nama_user'          => $user['nama_user'],
            'id_cabang'          => $idCabang,
            'tanggal'            => $tanggal,
            'jam_masuk'          => $jamMasuk,
            'jam_pulang'         => $jamPulang,
            'status_kehadiran'   => $status,
            'menit_terlambat'    => $menitTerlambat,
            'menit_lembur'       => $menitLembur,
            'durasi_kerja_menit' => $durasi,
            'catatan'            => $catatan ?: null,
            'approved_by'        => session()->get('kode_user'),
            'updated_at'         => $now,
        ];

        if ($existing) {
            $db->table('hrd_absensi')->where('id', $existing['id'])->update($payload);
        } else {
            $payload['created_at'] = $now;
            $db->table('hrd_absensi')->insert($payload);
        }

        return redirect()->back()->with('success', "Data absensi {$user['nama_user']} tanggal {$tanggal} ({$status}) berhasil disimpan.");
    }

    /**
     * Admin hapus satu entri absensi
     */
    public function hapus($id)
    {
        if (session()->get('role') !== 'admin') {
            return $this->response->setStatusCode(403)->setJSON(['status' => 'error', 'message' => 'Akses ditolak.']);
        }
        $db = \Config\Database::connect();
        $db->table('hrd_absensi')->where('id', (int) $id)->delete();
        return $this->response->setJSON(['status' => 'success', 'message' => 'Catatan absensi berhasil dihapus.']);
    }

    /**
     * Admin simpan pengaturan jam kerja & titik koordinat GPS per cabang
     */
    public function simpanPengaturan()
    {
        if (session()->get('role') !== 'admin') {
            return redirect()->to('/absensi')->with('error', 'Akses ditolak.');
        }

        $hrdModel = new HrdModel();
        $hrdModel->ensureSchema();
        $db = \Config\Database::connect();

        $idCabang = (int) ($this->request->getPost('id_cabang') ?: 1);
        $hrdModel->getPengaturanAbsensi($idCabang);

        $latRaw = trim((string) $this->request->getPost('latitude'));
        $lngRaw = trim((string) $this->request->getPost('longitude'));

        $cleanNum = fn($v) => (float) str_replace(['.', ',', ' '], '', (string) $v);

        $data = [
            'jam_masuk'             => trim((string) ($this->request->getPost('jam_masuk') ?: '08:00')),
            'jam_pulang'            => trim((string) ($this->request->getPost('jam_pulang') ?: '21:00')),
            'toleransi_telat_menit' => max(0, (int) $this->request->getPost('toleransi_telat_menit')),
            'wajib_selfie'          => $this->request->getPost('wajib_selfie') ? 1 : 0,
            'wajib_gps'             => $this->request->getPost('wajib_gps') ? 1 : 0,
            'latitude'              => ($latRaw !== '' && is_numeric($latRaw)) ? (float) $latRaw : null,
            'longitude'             => ($lngRaw !== '' && is_numeric($lngRaw)) ? (float) $lngRaw : null,
            'radius_meter'          => max(10, (int) ($this->request->getPost('radius_meter') ?: 150)),
            'denda_telat_default'   => $cleanNum($this->request->getPost('denda_telat_default')),
            'denda_alfa_default'    => $cleanNum($this->request->getPost('denda_alfa_default')),
            'uang_makan_default'    => $cleanNum($this->request->getPost('uang_makan_default')),
            'updated_at'            => date('Y-m-d H:i:s'),
        ];

        $db->table('hrd_pengaturan_absensi')->where('id_cabang', $idCabang)->update($data);

        return redirect()->back()->with('success', 'Pengaturan jam kerja & lokasi GPS absensi cabang berhasil disimpan!');
    }

    /**
     * Web App Manifest khusus PWA Absensi HP Android
     */
    public function manifest()
    {
        $manifest = [
            'name'             => 'Absensi Karyawan - Kios Sabun & Parfum',
            'short_name'       => 'Absensi KSP',
            'description'      => 'Aplikasi Absensi Selfie & GPS Karyawan Kios Sabun & Parfum',
            'start_url'        => base_url('absensi'),
            'scope'            => base_url(),
            'display'          => 'standalone',
            'orientation'      => 'portrait',
            'background_color' => '#0f172a',
            'theme_color'      => '#0284c7',
            'icons'            => [
                [
                    'src'     => base_url('assets/images/icon-absensi-192.png'),
                    'sizes'   => '192x192',
                    'type'    => 'image/png',
                    'purpose' => 'any maskable',
                ],
                [
                    'src'     => base_url('assets/images/icon-absensi-512.png'),
                    'sizes'   => '512x512',
                    'type'    => 'image/png',
                    'purpose' => 'any maskable',
                ],
            ],
        ];

        return $this->response
            ->setHeader('Content-Type', 'application/manifest+json; charset=utf-8')
            ->setBody(json_encode($manifest, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT));
    }
}
