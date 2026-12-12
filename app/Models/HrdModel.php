<?php

namespace App\Models;

use CodeIgniter\Model;

class HrdModel extends Model
{
    protected $table = 'hrd_penggajian';
    protected $primaryKey = 'id';
    protected $returnType = 'array';

    /**
     * Pastikan seluruh tabel HRD, Absensi, Kasbon, dan Penggajian tersedia
     * baik di SQLite lokal maupun MySQL production (Railway).
     */
    public function ensureSchema(): void
    {
        static $done = false;
        if ($done) {
            return;
        }

        $db = \Config\Database::connect();
        $isMysql = (stripos((string) $db->DBDriver, 'mysql') !== false);

        if ($isMysql) {
            $db->query("
                CREATE TABLE IF NOT EXISTS `hrd_pengaturan_absensi` (
                    `id` BIGINT AUTO_INCREMENT PRIMARY KEY,
                    `id_cabang` INT NOT NULL DEFAULT 1,
                    `jam_masuk` VARCHAR(8) NOT NULL DEFAULT '08:00',
                    `jam_pulang` VARCHAR(8) NOT NULL DEFAULT '21:00',
                    `toleransi_telat_menit` INT NOT NULL DEFAULT 15,
                    `wajib_selfie` TINYINT NOT NULL DEFAULT 1,
                    `wajib_gps` TINYINT NOT NULL DEFAULT 1,
                    `latitude` DOUBLE NULL,
                    `longitude` DOUBLE NULL,
                    `radius_meter` INT NOT NULL DEFAULT 150,
                    `denda_telat_default` DECIMAL(15,2) NOT NULL DEFAULT 10000,
                    `denda_alfa_default` DECIMAL(15,2) NOT NULL DEFAULT 50000,
                    `uang_makan_default` DECIMAL(15,2) NOT NULL DEFAULT 15000,
                    `updated_at` DATETIME NULL,
                    UNIQUE KEY `uniq_hrd_setting_cabang` (`id_cabang`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
            ");

            $db->query("
                CREATE TABLE IF NOT EXISTS `hrd_karyawan_gaji` (
                    `id` BIGINT AUTO_INCREMENT PRIMARY KEY,
                    `user_id` INT NOT NULL,
                    `kode_user` VARCHAR(50) NOT NULL,
                    `jabatan` VARCHAR(80) NOT NULL DEFAULT 'Kasir / Staff Toko',
                    `skema_gaji` VARCHAR(20) NOT NULL DEFAULT 'bulanan',
                    `gaji_pokok` DECIMAL(15,2) NOT NULL DEFAULT 0,
                    `tarif_harian` DECIMAL(15,2) NOT NULL DEFAULT 0,
                    `uang_makan_harian` DECIMAL(15,2) NOT NULL DEFAULT 0,
                    `tunjangan_jabatan` DECIMAL(15,2) NOT NULL DEFAULT 0,
                    `tunjangan_transport` DECIMAL(15,2) NOT NULL DEFAULT 0,
                    `tarif_lembur_jam` DECIMAL(15,2) NOT NULL DEFAULT 0,
                    `komisi_omzet_persen` DECIMAL(6,2) NOT NULL DEFAULT 0,
                    `potongan_telat_per_kali` DECIMAL(15,2) NOT NULL DEFAULT 10000,
                    `potongan_alfa_per_hari` DECIMAL(15,2) NOT NULL DEFAULT 50000,
                    `jam_masuk_khusus` VARCHAR(8) NULL,
                    `jam_pulang_khusus` VARCHAR(8) NULL,
                    `hari_kerja_sebulan` INT NOT NULL DEFAULT 26,
                    `no_rekening` VARCHAR(120) NULL,
                    `catatan` TEXT NULL,
                    `updated_at` DATETIME NULL,
                    UNIQUE KEY `uniq_hrd_gaji_user` (`user_id`),
                    KEY `idx_hrd_gaji_kode` (`kode_user`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
            ");

            $db->query("
                CREATE TABLE IF NOT EXISTS `hrd_absensi` (
                    `id` BIGINT AUTO_INCREMENT PRIMARY KEY,
                    `user_id` INT NOT NULL,
                    `kode_user` VARCHAR(50) NOT NULL,
                    `nama_user` VARCHAR(100) NOT NULL,
                    `id_cabang` INT NOT NULL DEFAULT 1,
                    `tanggal` VARCHAR(10) NOT NULL,
                    `jam_masuk` DATETIME NULL,
                    `jam_pulang` DATETIME NULL,
                    `status_kehadiran` VARCHAR(20) NOT NULL DEFAULT 'Hadir',
                    `menit_terlambat` INT NOT NULL DEFAULT 0,
                    `menit_lembur` INT NOT NULL DEFAULT 0,
                    `durasi_kerja_menit` INT NOT NULL DEFAULT 0,
                    `lat_masuk` DOUBLE NULL,
                    `lng_masuk` DOUBLE NULL,
                    `jarak_masuk_meter` INT NULL,
                    `lokasi_masuk_valid` TINYINT NOT NULL DEFAULT 1,
                    `alamat_masuk` VARCHAR(255) NULL,
                    `foto_masuk` MEDIUMTEXT NULL,
                    `lat_pulang` DOUBLE NULL,
                    `lng_pulang` DOUBLE NULL,
                    `jarak_pulang_meter` INT NULL,
                    `lokasi_pulang_valid` TINYINT NOT NULL DEFAULT 1,
                    `alamat_pulang` VARCHAR(255) NULL,
                    `foto_pulang` MEDIUMTEXT NULL,
                    `device_info` VARCHAR(255) NULL,
                    `catatan` TEXT NULL,
                    `approved_by` VARCHAR(50) NULL,
                    `created_at` DATETIME NULL,
                    `updated_at` DATETIME NULL,
                    UNIQUE KEY `uniq_absensi_user_tgl` (`user_id`, `tanggal`),
                    KEY `idx_absensi_tgl_cabang` (`tanggal`, `id_cabang`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
            ");

            $db->query("
                CREATE TABLE IF NOT EXISTS `hrd_kasbon` (
                    `id` BIGINT AUTO_INCREMENT PRIMARY KEY,
                    `user_id` INT NOT NULL,
                    `kode_user` VARCHAR(50) NOT NULL,
                    `nama_user` VARCHAR(100) NOT NULL,
                    `id_cabang` INT NOT NULL DEFAULT 1,
                    `tanggal` VARCHAR(10) NOT NULL,
                    `nominal` DECIMAL(15,2) NOT NULL DEFAULT 0,
                    `keterangan` TEXT NULL,
                    `status` VARCHAR(25) NOT NULL DEFAULT 'Belum Lunas',
                    `id_penggajian` BIGINT NULL,
                    `catat_kas_keluar` TINYINT NOT NULL DEFAULT 0,
                    `id_keuangan` BIGINT NULL,
                    `created_by` VARCHAR(50) NULL,
                    `created_at` DATETIME NULL,
                    KEY `idx_kasbon_user_status` (`user_id`, `status`),
                    KEY `idx_kasbon_tgl` (`tanggal`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
            ");

            $db->query("
                CREATE TABLE IF NOT EXISTS `hrd_penggajian` (
                    `id` BIGINT AUTO_INCREMENT PRIMARY KEY,
                    `kode_slip` VARCHAR(50) NOT NULL,
                    `periode_bulan` INT NOT NULL,
                    `periode_tahun` INT NOT NULL,
                    `periode_ym` VARCHAR(7) NOT NULL,
                    `user_id` INT NOT NULL,
                    `kode_user` VARCHAR(50) NOT NULL,
                    `nama_user` VARCHAR(100) NOT NULL,
                    `jabatan` VARCHAR(80) NOT NULL DEFAULT 'Kasir / Staff Toko',
                    `id_cabang` INT NOT NULL DEFAULT 1,
                    `skema_gaji` VARCHAR(20) NOT NULL DEFAULT 'bulanan',
                    `hari_hadir` INT NOT NULL DEFAULT 0,
                    `hari_terlambat` INT NOT NULL DEFAULT 0,
                    `hari_izin_sakit` INT NOT NULL DEFAULT 0,
                    `hari_alfa` INT NOT NULL DEFAULT 0,
                    `total_jam_lembur` DECIMAL(8,2) NOT NULL DEFAULT 0,
                    `total_omzet_kasir` DECIMAL(15,2) NOT NULL DEFAULT 0,
                    `gaji_pokok_rp` DECIMAL(15,2) NOT NULL DEFAULT 0,
                    `gaji_harian_rp` DECIMAL(15,2) NOT NULL DEFAULT 0,
                    `uang_makan_rp` DECIMAL(15,2) NOT NULL DEFAULT 0,
                    `tunjangan_tetap_rp` DECIMAL(15,2) NOT NULL DEFAULT 0,
                    `lembur_rp` DECIMAL(15,2) NOT NULL DEFAULT 0,
                    `komisi_omzet_rp` DECIMAL(15,2) NOT NULL DEFAULT 0,
                    `bonus_tambahan_rp` DECIMAL(15,2) NOT NULL DEFAULT 0,
                    `potongan_telat_rp` DECIMAL(15,2) NOT NULL DEFAULT 0,
                    `potongan_alfa_rp` DECIMAL(15,2) NOT NULL DEFAULT 0,
                    `potongan_kasbon_rp` DECIMAL(15,2) NOT NULL DEFAULT 0,
                    `potongan_lain_rp` DECIMAL(15,2) NOT NULL DEFAULT 0,
                    `total_pendapatan` DECIMAL(15,2) NOT NULL DEFAULT 0,
                    `total_potongan` DECIMAL(15,2) NOT NULL DEFAULT 0,
                    `gaji_bersih` DECIMAL(15,2) NOT NULL DEFAULT 0,
                    `status` VARCHAR(20) NOT NULL DEFAULT 'Draft',
                    `metode_bayar` VARCHAR(30) NOT NULL DEFAULT 'Transfer',
                    `tanggal_bayar` DATETIME NULL,
                    `id_keuangan` BIGINT NULL,
                    `catatan` TEXT NULL,
                    `created_by` VARCHAR(50) NULL,
                    `created_at` DATETIME NULL,
                    `updated_at` DATETIME NULL,
                    UNIQUE KEY `uniq_kode_slip` (`kode_slip`),
                    UNIQUE KEY `uniq_gaji_periode_user` (`periode_ym`, `user_id`),
                    KEY `idx_gaji_periode_cabang` (`periode_ym`, `id_cabang`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
            ");
        } else {
            $db->query("
                CREATE TABLE IF NOT EXISTS `hrd_pengaturan_absensi` (
                    `id` INTEGER PRIMARY KEY AUTOINCREMENT,
                    `id_cabang` INTEGER NOT NULL DEFAULT 1,
                    `jam_masuk` VARCHAR(8) NOT NULL DEFAULT '08:00',
                    `jam_pulang` VARCHAR(8) NOT NULL DEFAULT '21:00',
                    `toleransi_telat_menit` INTEGER NOT NULL DEFAULT 15,
                    `wajib_selfie` INTEGER NOT NULL DEFAULT 1,
                    `wajib_gps` INTEGER NOT NULL DEFAULT 1,
                    `latitude` REAL,
                    `longitude` REAL,
                    `radius_meter` INTEGER NOT NULL DEFAULT 150,
                    `denda_telat_default` DECIMAL(15,2) NOT NULL DEFAULT 10000,
                    `denda_alfa_default` DECIMAL(15,2) NOT NULL DEFAULT 50000,
                    `uang_makan_default` DECIMAL(15,2) NOT NULL DEFAULT 15000,
                    `updated_at` DATETIME
                )
            ");
            $db->query("CREATE UNIQUE INDEX IF NOT EXISTS `uniq_hrd_setting_cabang` ON `hrd_pengaturan_absensi` (`id_cabang`)");

            $db->query("
                CREATE TABLE IF NOT EXISTS `hrd_karyawan_gaji` (
                    `id` INTEGER PRIMARY KEY AUTOINCREMENT,
                    `user_id` INTEGER NOT NULL,
                    `kode_user` VARCHAR(50) NOT NULL,
                    `jabatan` VARCHAR(80) NOT NULL DEFAULT 'Kasir / Staff Toko',
                    `skema_gaji` VARCHAR(20) NOT NULL DEFAULT 'bulanan',
                    `gaji_pokok` DECIMAL(15,2) NOT NULL DEFAULT 0,
                    `tarif_harian` DECIMAL(15,2) NOT NULL DEFAULT 0,
                    `uang_makan_harian` DECIMAL(15,2) NOT NULL DEFAULT 0,
                    `tunjangan_jabatan` DECIMAL(15,2) NOT NULL DEFAULT 0,
                    `tunjangan_transport` DECIMAL(15,2) NOT NULL DEFAULT 0,
                    `tarif_lembur_jam` DECIMAL(15,2) NOT NULL DEFAULT 0,
                    `komisi_omzet_persen` DECIMAL(6,2) NOT NULL DEFAULT 0,
                    `potongan_telat_per_kali` DECIMAL(15,2) NOT NULL DEFAULT 10000,
                    `potongan_alfa_per_hari` DECIMAL(15,2) NOT NULL DEFAULT 50000,
                    `jam_masuk_khusus` VARCHAR(8),
                    `jam_pulang_khusus` VARCHAR(8),
                    `hari_kerja_sebulan` INTEGER NOT NULL DEFAULT 26,
                    `no_rekening` VARCHAR(120),
                    `catatan` TEXT,
                    `updated_at` DATETIME
                )
            ");
            $db->query("CREATE UNIQUE INDEX IF NOT EXISTS `uniq_hrd_gaji_user` ON `hrd_karyawan_gaji` (`user_id`)");
            $db->query("CREATE INDEX IF NOT EXISTS `idx_hrd_gaji_kode` ON `hrd_karyawan_gaji` (`kode_user`)");

            $db->query("
                CREATE TABLE IF NOT EXISTS `hrd_absensi` (
                    `id` INTEGER PRIMARY KEY AUTOINCREMENT,
                    `user_id` INTEGER NOT NULL,
                    `kode_user` VARCHAR(50) NOT NULL,
                    `nama_user` VARCHAR(100) NOT NULL,
                    `id_cabang` INTEGER NOT NULL DEFAULT 1,
                    `tanggal` VARCHAR(10) NOT NULL,
                    `jam_masuk` DATETIME,
                    `jam_pulang` DATETIME,
                    `status_kehadiran` VARCHAR(20) NOT NULL DEFAULT 'Hadir',
                    `menit_terlambat` INTEGER NOT NULL DEFAULT 0,
                    `menit_lembur` INTEGER NOT NULL DEFAULT 0,
                    `durasi_kerja_menit` INTEGER NOT NULL DEFAULT 0,
                    `lat_masuk` REAL,
                    `lng_masuk` REAL,
                    `jarak_masuk_meter` INTEGER,
                    `lokasi_masuk_valid` INTEGER NOT NULL DEFAULT 1,
                    `alamat_masuk` VARCHAR(255),
                    `foto_masuk` TEXT,
                    `lat_pulang` REAL,
                    `lng_pulang` REAL,
                    `jarak_pulang_meter` INTEGER,
                    `lokasi_pulang_valid` INTEGER NOT NULL DEFAULT 1,
                    `alamat_pulang` VARCHAR(255),
                    `foto_pulang` TEXT,
                    `device_info` VARCHAR(255),
                    `catatan` TEXT,
                    `approved_by` VARCHAR(50),
                    `created_at` DATETIME,
                    `updated_at` DATETIME
                )
            ");
            $db->query("CREATE UNIQUE INDEX IF NOT EXISTS `uniq_absensi_user_tgl` ON `hrd_absensi` (`user_id`, `tanggal`)");
            $db->query("CREATE INDEX IF NOT EXISTS `idx_absensi_tgl_cabang` ON `hrd_absensi` (`tanggal`, `id_cabang`)");

            $db->query("
                CREATE TABLE IF NOT EXISTS `hrd_kasbon` (
                    `id` INTEGER PRIMARY KEY AUTOINCREMENT,
                    `user_id` INTEGER NOT NULL,
                    `kode_user` VARCHAR(50) NOT NULL,
                    `nama_user` VARCHAR(100) NOT NULL,
                    `id_cabang` INTEGER NOT NULL DEFAULT 1,
                    `tanggal` VARCHAR(10) NOT NULL,
                    `nominal` DECIMAL(15,2) NOT NULL DEFAULT 0,
                    `keterangan` TEXT,
                    `status` VARCHAR(25) NOT NULL DEFAULT 'Belum Lunas',
                    `id_penggajian` INTEGER,
                    `catat_kas_keluar` INTEGER NOT NULL DEFAULT 0,
                    `id_keuangan` INTEGER,
                    `created_by` VARCHAR(50),
                    `created_at` DATETIME
                )
            ");
            $db->query("CREATE INDEX IF NOT EXISTS `idx_kasbon_user_status` ON `hrd_kasbon` (`user_id`, `status`)");
            $db->query("CREATE INDEX IF NOT EXISTS `idx_kasbon_tgl` ON `hrd_kasbon` (`tanggal`)");

            $db->query("
                CREATE TABLE IF NOT EXISTS `hrd_penggajian` (
                    `id` INTEGER PRIMARY KEY AUTOINCREMENT,
                    `kode_slip` VARCHAR(50) NOT NULL,
                    `periode_bulan` INTEGER NOT NULL,
                    `periode_tahun` INTEGER NOT NULL,
                    `periode_ym` VARCHAR(7) NOT NULL,
                    `user_id` INTEGER NOT NULL,
                    `kode_user` VARCHAR(50) NOT NULL,
                    `nama_user` VARCHAR(100) NOT NULL,
                    `jabatan` VARCHAR(80) NOT NULL DEFAULT 'Kasir / Staff Toko',
                    `id_cabang` INTEGER NOT NULL DEFAULT 1,
                    `skema_gaji` VARCHAR(20) NOT NULL DEFAULT 'bulanan',
                    `hari_hadir` INTEGER NOT NULL DEFAULT 0,
                    `hari_terlambat` INTEGER NOT NULL DEFAULT 0,
                    `hari_izin_sakit` INTEGER NOT NULL DEFAULT 0,
                    `hari_alfa` INTEGER NOT NULL DEFAULT 0,
                    `total_jam_lembur` DECIMAL(8,2) NOT NULL DEFAULT 0,
                    `total_omzet_kasir` DECIMAL(15,2) NOT NULL DEFAULT 0,
                    `gaji_pokok_rp` DECIMAL(15,2) NOT NULL DEFAULT 0,
                    `gaji_harian_rp` DECIMAL(15,2) NOT NULL DEFAULT 0,
                    `uang_makan_rp` DECIMAL(15,2) NOT NULL DEFAULT 0,
                    `tunjangan_tetap_rp` DECIMAL(15,2) NOT NULL DEFAULT 0,
                    `lembur_rp` DECIMAL(15,2) NOT NULL DEFAULT 0,
                    `komisi_omzet_rp` DECIMAL(15,2) NOT NULL DEFAULT 0,
                    `bonus_tambahan_rp` DECIMAL(15,2) NOT NULL DEFAULT 0,
                    `potongan_telat_rp` DECIMAL(15,2) NOT NULL DEFAULT 0,
                    `potongan_alfa_rp` DECIMAL(15,2) NOT NULL DEFAULT 0,
                    `potongan_kasbon_rp` DECIMAL(15,2) NOT NULL DEFAULT 0,
                    `potongan_lain_rp` DECIMAL(15,2) NOT NULL DEFAULT 0,
                    `total_pendapatan` DECIMAL(15,2) NOT NULL DEFAULT 0,
                    `total_potongan` DECIMAL(15,2) NOT NULL DEFAULT 0,
                    `gaji_bersih` DECIMAL(15,2) NOT NULL DEFAULT 0,
                    `status` VARCHAR(20) NOT NULL DEFAULT 'Draft',
                    `metode_bayar` VARCHAR(30) NOT NULL DEFAULT 'Transfer',
                    `tanggal_bayar` DATETIME,
                    `id_keuangan` INTEGER,
                    `catatan` TEXT,
                    `created_by` VARCHAR(50),
                    `created_at` DATETIME,
                    `updated_at` DATETIME
                )
            ");
            $db->query("CREATE UNIQUE INDEX IF NOT EXISTS `uniq_kode_slip` ON `hrd_penggajian` (`kode_slip`)");
            $db->query("CREATE UNIQUE INDEX IF NOT EXISTS `uniq_gaji_periode_user` ON `hrd_penggajian` (`periode_ym`, `user_id`)");
            $db->query("CREATE INDEX IF NOT EXISTS `idx_gaji_periode_cabang` ON `hrd_penggajian` (`periode_ym`, `id_cabang`)");
        }

        // Pastikan kolom alamat_masuk & alamat_pulang tersedia pada tabel hrd_absensi yang sudah ada
        if ($isMysql) {
            $cols = array_column($db->query("SHOW COLUMNS FROM `hrd_absensi`")->getResultArray(), 'Field');
            if (!in_array('alamat_masuk', $cols, true)) {
                $db->query("ALTER TABLE `hrd_absensi` ADD COLUMN `alamat_masuk` VARCHAR(255) NULL AFTER `lokasi_masuk_valid`");
            }
            if (!in_array('alamat_pulang', $cols, true)) {
                $db->query("ALTER TABLE `hrd_absensi` ADD COLUMN `alamat_pulang` VARCHAR(255) NULL AFTER `lokasi_pulang_valid`");
            }
        } else {
            $cols = array_column($db->query("PRAGMA table_info(`hrd_absensi`)")->getResultArray(), 'name');
            if (!in_array('alamat_masuk', $cols, true)) {
                $db->query("ALTER TABLE `hrd_absensi` ADD COLUMN `alamat_masuk` VARCHAR(255)");
            }
            if (!in_array('alamat_pulang', $cols, true)) {
                $db->query("ALTER TABLE `hrd_absensi` ADD COLUMN `alamat_pulang` VARCHAR(255)");
            }
        }

        $done = true;
    }

    /**
     * Ambil pengaturan absensi per cabang (buat default jika belum ada).
     */
    public function getPengaturanAbsensi(int $idCabang): array
    {
        $this->ensureSchema();
        $db = \Config\Database::connect();
        $row = $db->table('hrd_pengaturan_absensi')->where('id_cabang', $idCabang)->get()->getRowArray();
        if (!$row) {
            $default = [
                'id_cabang'             => $idCabang,
                'jam_masuk'             => '08:00',
                'jam_pulang'            => '21:00',
                'toleransi_telat_menit' => 15,
                'wajib_selfie'          => 1,
                'wajib_gps'             => 1,
                'latitude'              => null,
                'longitude'             => null,
                'radius_meter'          => 150,
                'denda_telat_default'   => 10000,
                'denda_alfa_default'    => 50000,
                'uang_makan_default'    => 15000,
                'updated_at'            => date('Y-m-d H:i:s'),
            ];
            $db->table('hrd_pengaturan_absensi')->insert($default);
            $row = $db->table('hrd_pengaturan_absensi')->where('id_cabang', $idCabang)->get()->getRowArray();
        }
        return $row ?: [];
    }

    /**
     * Hitung jarak dua koordinat GPS dalam satuan meter (Haversine).
     */
    public function calculateDistanceMeters(float $lat1, float $lng1, float $lat2, float $lng2): int
    {
        $earthRadius = 6371000;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) * sin($dLat / 2)
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2))
            * sin($dLng / 2) * sin($dLng / 2);
        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
        return (int) round($earthRadius * $c);
    }

    /**
     * Format komponen alamat Nominatim menjadi label lokasi ringkas Indonesia
     * (Nama Jalan, Area/Perumahan/Tempat, Desa/Kelurahan, Kecamatan/Kota).
     */
    public function formatIndonesianAddress(array $addr, string $poiName = '', string $displayName = ''): string
    {
        $road = trim((string) ($addr['road'] ?? $addr['pedestrian'] ?? $addr['footway'] ?? $addr['path'] ?? ''));
        $village = trim((string) ($addr['village'] ?? $addr['suburb'] ?? ''));
        $areaCandidates = [
            $poiName,
            (string) ($addr['amenity'] ?? ''),
            (string) ($addr['shop'] ?? ''),
            (string) ($addr['building'] ?? ''),
            (string) ($addr['residential'] ?? ''),
            (string) ($addr['neighbourhood'] ?? ''),
            (string) ($addr['quarter'] ?? ''),
            (string) ($addr['hamlet'] ?? ''),
        ];

        $area = '';
        foreach ($areaCandidates as $cand) {
            $candTrim = trim($cand);
            if ($candTrim !== '' && strcasecmp($candTrim, $road) !== 0 && strcasecmp($candTrim, $village) !== 0) {
                $area = $candTrim;
                break;
            }
        }

        $town = trim((string) ($addr['city_district'] ?? $addr['town'] ?? $addr['subdistrict'] ?? $addr['municipality'] ?? $addr['city'] ?? ''));
        $villageLabel = '';
        if ($village !== '') {
            if (stripos($village, 'desa') === false && stripos($village, 'kel') === false && empty($addr['city'])) {
                $villageLabel = 'Desa ' . $village;
            } else {
                $villageLabel = $village;
            }
        }

        $parts = [];
        $seenLower = [];
        foreach ([$road, $area, $villageLabel, $town] as $piece) {
            $piece = trim($piece);
            if ($piece === '') {
                continue;
            }
            $low = strtolower($piece);
            $bareLow = strtolower(preg_replace('/^(desa|kel\.?)\s+/i', '', $piece));
            if (isset($seenLower[$low]) || isset($seenLower[$bareLow])) {
                continue;
            }
            $seenLower[$low] = true;
            $seenLower[$bareLow] = true;
            $parts[] = $piece;
        }

        if (empty($parts) && $displayName !== '') {
            $fallbackParts = array_slice(array_filter(array_map('trim', explode(',', $displayName))), 0, 3);
            $parts = $fallbackParts;
        }

        $result = implode(', ', $parts);
        if (strlen($result) > 245) {
            $result = substr($result, 0, 242) . '...';
        }
        return $result;
    }

    /**
     * Reverse geocode koordinat GPS menjadi nama jalan, area tempat, dan desa.
     * Menggunakan cache koordinat in-memory, cache database terdekat, Nominatim OSM, serta fallback BigDataCloud.
     */
    public function reverseGeocode(float $lat, float $lng, bool &$usedExternal = false): ?string
    {
        static $coordCache = [];
        $cacheKey = round($lat, 4) . ',' . round($lng, 4);
        if (array_key_exists($cacheKey, $coordCache)) {
            return $coordCache[$cacheKey];
        }

        $this->ensureSchema();
        $db = \Config\Database::connect();

        // Cek apakah koordinat berdekatan (~15 meter) sudah pernah tersimpan alamatnya
        $delta = 0.00015;
        $cachedIn = $db->table('hrd_absensi')
            ->select('alamat_masuk')
            ->where('alamat_masuk IS NOT NULL')
            ->where('alamat_masuk !=', '')
            ->where('lat_masuk >=', $lat - $delta)
            ->where('lat_masuk <=', $lat + $delta)
            ->where('lng_masuk >=', $lng - $delta)
            ->where('lng_masuk <=', $lng + $delta)
            ->limit(1)
            ->get()
            ->getRowArray();
        if (!empty($cachedIn['alamat_masuk'])) {
            $coordCache[$cacheKey] = $cachedIn['alamat_masuk'];
            return $coordCache[$cacheKey];
        }

        $cachedOut = $db->table('hrd_absensi')
            ->select('alamat_pulang')
            ->where('alamat_pulang IS NOT NULL')
            ->where('alamat_pulang !=', '')
            ->where('lat_pulang >=', $lat - $delta)
            ->where('lat_pulang <=', $lat + $delta)
            ->where('lng_pulang >=', $lng - $delta)
            ->where('lng_pulang <=', $lng + $delta)
            ->limit(1)
            ->get()
            ->getRowArray();
        if (!empty($cachedOut['alamat_pulang'])) {
            $coordCache[$cacheKey] = $cachedOut['alamat_pulang'];
            return $coordCache[$cacheKey];
        }

        if (!function_exists('curl_init')) {
            return null;
        }

        $usedExternal = true;
        $resolved = null;

        // 1. OpenStreetMap Nominatim (zoom 18 agar detail jalan, komplek/tempat, dan desa muncul)
        $nomUrl = 'https://nominatim.openstreetmap.org/reverse?format=jsonv2&lat=' . rawurlencode((string) $lat)
            . '&lon=' . rawurlencode((string) $lng) . '&zoom=18&addressdetails=1&accept-language=id';
        $ch = curl_init($nomUrl);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 4,
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_USERAGENT      => 'KiosSabunPOS/1.0 (hrd-absensi)',
            CURLOPT_SSL_VERIFYPEER => false,
        ]);
        $raw = curl_exec($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode === 200 && is_string($raw) && $raw !== '') {
            $json = json_decode($raw, true);
            if (is_array($json)) {
                $formatted = $this->formatIndonesianAddress(
                    is_array($json['address'] ?? null) ? $json['address'] : [],
                    (string) ($json['name'] ?? ''),
                    (string) ($json['display_name'] ?? '')
                );
                if ($formatted !== '') {
                    $resolved = $formatted;
                }
            }
        }

        // 2. Fallback BigDataCloud jika Nominatim gagal / rate-limited
        if ($resolved === null) {
            $bdcUrl = 'https://api.bigdatacloud.net/data/reverse-geocode-client?latitude=' . rawurlencode((string) $lat)
                . '&longitude=' . rawurlencode((string) $lng) . '&localityLanguage=id';
            $ch2 = curl_init($bdcUrl);
            curl_setopt_array($ch2, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT        => 4,
                CURLOPT_CONNECTTIMEOUT => 3,
                CURLOPT_SSL_VERIFYPEER => false,
            ]);
            $raw2 = curl_exec($ch2);
            $httpCode2 = (int) curl_getinfo($ch2, CURLINFO_HTTP_CODE);
            curl_close($ch2);

            if ($httpCode2 === 200 && is_string($raw2) && $raw2 !== '') {
                $j2 = json_decode($raw2, true);
                if (is_array($j2)) {
                    $parts = array_values(array_unique(array_filter([
                        trim((string) ($j2['locality'] ?? '')),
                        trim((string) ($j2['city'] ?? '')),
                    ])));
                    if (!empty($parts)) {
                        $resolved = substr(implode(', ', $parts), 0, 245);
                    }
                }
            }
        }

        if ($resolved !== null) {
            $coordCache[$cacheKey] = $resolved;
        }
        return $resolved;
    }

    /**
     * Ambil daftar user karyawan beserta konfigurasi komponen gajinya.
     */
    public function getKaryawanDenganGaji(?int $idCabang = null, bool $includeAdmin = true): array
    {
        $this->ensureSchema();
        $db = \Config\Database::connect();

        $builder = $db->table('users u')
            ->select('u.id as user_id, u.kode_user, u.nama_user, u.role, u.telepon, u.nip, u.id_cabang, u.is_active,
                      c.nama_cabang, c.kode_cabang,
                      g.jabatan, g.skema_gaji, g.gaji_pokok, g.tarif_harian, g.uang_makan_harian,
                      g.tunjangan_jabatan, g.tunjangan_transport, g.tarif_lembur_jam, g.komisi_omzet_persen,
                      g.potongan_telat_per_kali, g.potongan_alfa_per_hari, g.jam_masuk_khusus, g.jam_pulang_khusus,
                      g.hari_kerja_sebulan, g.no_rekening, g.catatan as catatan_gaji')
            ->join('cabang c', 'c.id = u.id_cabang', 'left')
            ->join('hrd_karyawan_gaji g', 'g.user_id = u.id', 'left')
            ->where('u.is_active', 1);

        if (!$includeAdmin) {
            $builder->where('u.role !=', 'admin');
        }
        if ($idCabang !== null && $idCabang > 0) {
            $builder->where('u.id_cabang', $idCabang);
        }

        $rows = $builder->orderBy('u.role', 'DESC')->orderBy('u.kode_user', 'ASC')->get()->getResultArray();

        foreach ($rows as &$r) {
            $r['jabatan']                 = $r['jabatan'] ?: ($r['role'] === 'admin' ? 'Supervisor / Admin' : 'Kasir / Staff Toko');
            $r['skema_gaji']              = $r['skema_gaji'] ?: 'bulanan';
            $r['gaji_pokok']              = (float) ($r['gaji_pokok'] ?? 0);
            $r['tarif_harian']            = (float) ($r['tarif_harian'] ?? 0);
            $r['uang_makan_harian']       = (float) ($r['uang_makan_harian'] ?? 0);
            $r['tunjangan_jabatan']       = (float) ($r['tunjangan_jabatan'] ?? 0);
            $r['tunjangan_transport']     = (float) ($r['tunjangan_transport'] ?? 0);
            $r['tarif_lembur_jam']        = (float) ($r['tarif_lembur_jam'] ?? 0);
            $r['komisi_omzet_persen']     = (float) ($r['komisi_omzet_persen'] ?? 0);
            $r['potongan_telat_per_kali'] = (float) ($r['potongan_telat_per_kali'] ?? 10000);
            $r['potongan_alfa_per_hari']  = (float) ($r['potongan_alfa_per_hari'] ?? 50000);
            $r['hari_kerja_sebulan']      = (int) ($r['hari_kerja_sebulan'] ?? 26);
        }
        unset($r);

        return $rows;
    }

    /**
     * Rekap absensi bulanan teragregasi per user_id.
     */
    public function getRekapAbsensiBulanan(int $bulan, int $tahun, ?int $idCabang = null): array
    {
        $this->ensureSchema();
        $db = \Config\Database::connect();
        $ym = sprintf('%04d-%02d', $tahun, $bulan);

        $builder = $db->table('hrd_absensi')
            ->select("user_id,
                SUM(CASE WHEN status_kehadiran = 'Hadir' THEN 1 ELSE 0 END) as hari_hadir,
                SUM(CASE WHEN status_kehadiran = 'Terlambat' THEN 1 ELSE 0 END) as hari_terlambat,
                SUM(CASE WHEN status_kehadiran IN ('Izin', 'Sakit') THEN 1 ELSE 0 END) as hari_izin_sakit,
                SUM(CASE WHEN status_kehadiran = 'Alfa' THEN 1 ELSE 0 END) as hari_alfa,
                COALESCE(SUM(menit_terlambat), 0) as total_menit_telat,
                COALESCE(SUM(menit_lembur), 0) as total_menit_lembur")
            ->where("SUBSTR(tanggal, 1, 7) =", $ym);

        if ($idCabang !== null && $idCabang > 0) {
            $builder->where('id_cabang', $idCabang);
        }

        $rows = $builder->groupBy('user_id')->get()->getResultArray();
        $map = [];
        foreach ($rows as $row) {
            $map[(int) $row['user_id']] = [
                'hari_hadir'         => (int) $row['hari_hadir'],
                'hari_terlambat'     => (int) $row['hari_terlambat'],
                'hari_izin_sakit'    => (int) $row['hari_izin_sakit'],
                'hari_alfa'          => (int) $row['hari_alfa'],
                'total_menit_telat'  => (int) $row['total_menit_telat'],
                'total_jam_lembur'   => round(((float) $row['total_menit_lembur']) / 60, 2),
            ];
        }
        return $map;
    }

    /**
     * Ambil total omzet penjualan per kode_user untuk periode bulan tertentu.
     */
    public function getOmzetPerKasirBulanan(int $bulan, int $tahun): array
    {
        $db = \Config\Database::connect();
        $ym = sprintf('%04d-%02d', $tahun, $bulan);

        $rows = $db->table('penjualan')
            ->select('kode_user, COALESCE(SUM(grand_total), 0) as total_omzet')
            ->where("SUBSTR(tanggal, 1, 7) =", $ym)
            ->groupBy('kode_user')
            ->get()->getResultArray();

        $map = [];
        foreach ($rows as $r) {
            $map[strtoupper((string) $r['kode_user'])] = (float) $r['total_omzet'];
        }
        return $map;
    }

    /**
     * Ambil total kasbon Belum Lunas per user_id sampai akhir bulan periode.
     */
    public function getKasbonBelumLunasMap(int $bulan, int $tahun): array
    {
        $this->ensureSchema();
        $db = \Config\Database::connect();
        $endDate = sprintf('%04d-%02d-%02d', $tahun, $bulan, (int) date('t', strtotime(sprintf('%04d-%02d-01', $tahun, $bulan))));

        $rows = $db->table('hrd_kasbon')
            ->select('user_id, COALESCE(SUM(nominal), 0) as total_kasbon')
            ->where('status', 'Belum Lunas')
            ->where('tanggal <=', $endDate)
            ->groupBy('user_id')
            ->get()->getResultArray();

        $map = [];
        foreach ($rows as $r) {
            $map[(int) $r['user_id']] = (float) $r['total_kasbon'];
        }
        return $map;
    }

    /**
     * Hitung kalkulasi komponen gaji bulanan 1 karyawan.
     */
    public function hitungKomponenGaji(
        array $karyawan,
        array $rekapAbsen,
        float $omzetKasir,
        float $kasbonBelumLunas,
        float $bonusTambahan = 0,
        float $potonganLain = 0
    ): array {
        $hadir      = (int) ($rekapAbsen['hari_hadir'] ?? 0);
        $terlambat  = (int) ($rekapAbsen['hari_terlambat'] ?? 0);
        $izinSakit  = (int) ($rekapAbsen['hari_izin_sakit'] ?? 0);
        $alfa       = (int) ($rekapAbsen['hari_alfa'] ?? 0);
        $jamLembur  = (float) ($rekapAbsen['total_jam_lembur'] ?? 0);
        $hariMasuk  = $hadir + $terlambat;

        $skema = $karyawan['skema_gaji'] ?: 'bulanan';
        $gajiPokokRp = ($skema === 'harian') ? 0 : (float) ($karyawan['gaji_pokok'] ?? 0);
        $gajiHarianRp = ($skema === 'harian' || $skema === 'kombinasi')
            ? round((float) ($karyawan['tarif_harian'] ?? 0) * $hariMasuk)
            : 0;
        $uangMakanRp = round((float) ($karyawan['uang_makan_harian'] ?? 0) * $hariMasuk);
        $tunjanganTetapRp = round((float) ($karyawan['tunjangan_jabatan'] ?? 0) + (float) ($karyawan['tunjangan_transport'] ?? 0));
        $lemburRp = round($jamLembur * (float) ($karyawan['tarif_lembur_jam'] ?? 0));
        $komisiOmzetRp = round($omzetKasir * ((float) ($karyawan['komisi_omzet_persen'] ?? 0) / 100));

        $potTelatRp = round($terlambat * (float) ($karyawan['potongan_telat_per_kali'] ?? 0));
        $potAlfaRp  = round($alfa * (float) ($karyawan['potongan_alfa_per_hari'] ?? 0));
        $potKasbonRp = round($kasbonBelumLunas);

        $totalPendapatan = $gajiPokokRp + $gajiHarianRp + $uangMakanRp + $tunjanganTetapRp + $lemburRp + $komisiOmzetRp + $bonusTambahan;
        $totalPotongan   = $potTelatRp + $potAlfaRp + $potKasbonRp + $potonganLain;
        $gajiBersih      = max(0, $totalPendapatan - $totalPotongan);

        return [
            'hari_hadir'        => $hadir,
            'hari_terlambat'    => $terlambat,
            'hari_izin_sakit'   => $izinSakit,
            'hari_alfa'         => $alfa,
            'total_jam_lembur'  => $jamLembur,
            'total_omzet_kasir' => $omzetKasir,
            'gaji_pokok_rp'     => $gajiPokokRp,
            'gaji_harian_rp'    => $gajiHarianRp,
            'uang_makan_rp'     => $uangMakanRp,
            'tunjangan_tetap_rp'=> $tunjanganTetapRp,
            'lembur_rp'         => $lemburRp,
            'komisi_omzet_rp'   => $komisiOmzetRp,
            'bonus_tambahan_rp' => $bonusTambahan,
            'potongan_telat_rp' => $potTelatRp,
            'potongan_alfa_rp'  => $potAlfaRp,
            'potongan_kasbon_rp'=> $potKasbonRp,
            'potongan_lain_rp'  => $potonganLain,
            'total_pendapatan'  => $totalPendapatan,
            'total_potongan'    => $totalPotongan,
            'gaji_bersih'       => $gajiBersih,
        ];
    }
}
