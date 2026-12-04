<?php

namespace App\Models;

use CodeIgniter\Model;

class PosDraftModel extends Model
{
    protected $table = 'pos_draft_transaksi';
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'id_cabang', 'no_draft', 'tanggal_draft', 'tanggal_target', 'waktu_input',
        'kode_user', 'nama_kasir', 'kode_member', 'total_item', 'total_qty',
        'subtotal', 'diskon', 'potongan_tukar_jerigen', 'kode_voucher',
        'potongan_voucher', 'grand_total', 'bayar', 'kembalian', 'metode_bayar',
        'no_kartu', 'total_profit', 'client_token', 'catatan', 'status',
        'no_faktur_final', 'moved_at', 'moved_by', 'created_at'
    ];

    /**
     * Pastikan tabel `pos_closing_harian`, `pos_draft_transaksi`, dan `pos_draft_detail` tersedia
     * baik di SQLite lokal maupun MySQL production.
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
                CREATE TABLE IF NOT EXISTS `pos_closing_harian` (
                    `id` BIGINT AUTO_INCREMENT PRIMARY KEY,
                    `id_cabang` INT NOT NULL DEFAULT 1,
                    `tanggal` VARCHAR(10) NOT NULL,
                    `kode_user` VARCHAR(50) NULL,
                    `nama_user` VARCHAR(100) NULL,
                    `closed_at` DATETIME NOT NULL,
                    `no_laporan` VARCHAR(50) NULL,
                    `snapshot_omzet` DECIMAL(15,2) NOT NULL DEFAULT 0,
                    `snapshot_transaksi` INT NOT NULL DEFAULT 0,
                    `created_at` DATETIME NULL,
                    UNIQUE KEY `uniq_closing_cabang_tgl` (`id_cabang`, `tanggal`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
            ");

            $db->query("
                CREATE TABLE IF NOT EXISTS `pos_draft_transaksi` (
                    `id` BIGINT AUTO_INCREMENT PRIMARY KEY,
                    `id_cabang` INT NOT NULL DEFAULT 1,
                    `no_draft` VARCHAR(32) NOT NULL,
                    `tanggal_draft` VARCHAR(10) NOT NULL,
                    `tanggal_target` VARCHAR(10) NOT NULL,
                    `waktu_input` DATETIME NOT NULL,
                    `kode_user` VARCHAR(50) NULL,
                    `nama_kasir` VARCHAR(100) NULL,
                    `kode_member` VARCHAR(50) NULL,
                    `total_item` INT NOT NULL DEFAULT 0,
                    `total_qty` DECIMAL(15,2) NOT NULL DEFAULT 0,
                    `subtotal` DECIMAL(15,2) NOT NULL DEFAULT 0,
                    `diskon` DECIMAL(15,2) NOT NULL DEFAULT 0,
                    `potongan_tukar_jerigen` DECIMAL(15,2) NOT NULL DEFAULT 0,
                    `kode_voucher` VARCHAR(50) NULL,
                    `potongan_voucher` DECIMAL(15,2) NOT NULL DEFAULT 0,
                    `grand_total` DECIMAL(15,2) NOT NULL DEFAULT 0,
                    `bayar` DECIMAL(15,2) NOT NULL DEFAULT 0,
                    `kembalian` DECIMAL(15,2) NOT NULL DEFAULT 0,
                    `metode_bayar` VARCHAR(30) DEFAULT 'Cash',
                    `no_kartu` VARCHAR(100) NULL,
                    `total_profit` DECIMAL(15,2) NOT NULL DEFAULT 0,
                    `client_token` VARCHAR(100) NULL,
                    `catatan` TEXT NULL,
                    `status` VARCHAR(20) NOT NULL DEFAULT 'Draft',
                    `no_faktur_final` VARCHAR(32) NULL,
                    `moved_at` DATETIME NULL,
                    `moved_by` VARCHAR(100) NULL,
                    `created_at` DATETIME NULL,
                    UNIQUE KEY `uniq_no_draft` (`no_draft`),
                    KEY `idx_draft_cabang_status` (`id_cabang`, `status`, `tanggal_draft`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
            ");

            $db->query("
                CREATE TABLE IF NOT EXISTS `pos_draft_detail` (
                    `id` BIGINT AUTO_INCREMENT PRIMARY KEY,
                    `id_draft` BIGINT NOT NULL,
                    `no_draft` VARCHAR(32) NOT NULL,
                    `id_barang` VARCHAR(50) NOT NULL,
                    `nama_barang` VARCHAR(255) NOT NULL,
                    `harga_beli` DECIMAL(15,2) NOT NULL DEFAULT 0,
                    `harga_jual` DECIMAL(15,2) NOT NULL DEFAULT 0,
                    `qty` DECIMAL(15,2) NOT NULL DEFAULT 0,
                    `subtotal` DECIMAL(15,2) NOT NULL DEFAULT 0,
                    `profit` DECIMAL(15,2) NOT NULL DEFAULT 0,
                    KEY `idx_draft_detail_id` (`id_draft`),
                    KEY `idx_draft_detail_no` (`no_draft`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
            ");
        } else {
            $db->query("
                CREATE TABLE IF NOT EXISTS `pos_closing_harian` (
                    `id` INTEGER PRIMARY KEY AUTOINCREMENT,
                    `id_cabang` INTEGER NOT NULL DEFAULT 1,
                    `tanggal` VARCHAR(10) NOT NULL,
                    `kode_user` VARCHAR(50),
                    `nama_user` VARCHAR(100),
                    `closed_at` DATETIME NOT NULL,
                    `no_laporan` VARCHAR(50),
                    `snapshot_omzet` DECIMAL(15,2) NOT NULL DEFAULT 0,
                    `snapshot_transaksi` INTEGER NOT NULL DEFAULT 0,
                    `created_at` DATETIME
                )
            ");
            $db->query("CREATE UNIQUE INDEX IF NOT EXISTS `uniq_closing_cabang_tgl` ON `pos_closing_harian` (`id_cabang`, `tanggal`)");

            $db->query("
                CREATE TABLE IF NOT EXISTS `pos_draft_transaksi` (
                    `id` INTEGER PRIMARY KEY AUTOINCREMENT,
                    `id_cabang` INTEGER NOT NULL DEFAULT 1,
                    `no_draft` VARCHAR(32) NOT NULL,
                    `tanggal_draft` VARCHAR(10) NOT NULL,
                    `tanggal_target` VARCHAR(10) NOT NULL,
                    `waktu_input` DATETIME NOT NULL,
                    `kode_user` VARCHAR(50),
                    `nama_kasir` VARCHAR(100),
                    `kode_member` VARCHAR(50),
                    `total_item` INTEGER NOT NULL DEFAULT 0,
                    `total_qty` DECIMAL(15,2) NOT NULL DEFAULT 0,
                    `subtotal` DECIMAL(15,2) NOT NULL DEFAULT 0,
                    `diskon` DECIMAL(15,2) NOT NULL DEFAULT 0,
                    `potongan_tukar_jerigen` DECIMAL(15,2) NOT NULL DEFAULT 0,
                    `kode_voucher` VARCHAR(50),
                    `potongan_voucher` DECIMAL(15,2) NOT NULL DEFAULT 0,
                    `grand_total` DECIMAL(15,2) NOT NULL DEFAULT 0,
                    `bayar` DECIMAL(15,2) NOT NULL DEFAULT 0,
                    `kembalian` DECIMAL(15,2) NOT NULL DEFAULT 0,
                    `metode_bayar` VARCHAR(30) DEFAULT 'Cash',
                    `no_kartu` VARCHAR(100),
                    `total_profit` DECIMAL(15,2) NOT NULL DEFAULT 0,
                    `client_token` VARCHAR(100),
                    `catatan` TEXT,
                    `status` VARCHAR(20) NOT NULL DEFAULT 'Draft',
                    `no_faktur_final` VARCHAR(32),
                    `moved_at` DATETIME,
                    `moved_by` VARCHAR(100),
                    `created_at` DATETIME
                )
            ");
            $db->query("CREATE UNIQUE INDEX IF NOT EXISTS `uniq_no_draft` ON `pos_draft_transaksi` (`no_draft`)");
            $db->query("CREATE INDEX IF NOT EXISTS `idx_draft_cabang_status` ON `pos_draft_transaksi` (`id_cabang`, `status`, `tanggal_draft`)");

            $db->query("
                CREATE TABLE IF NOT EXISTS `pos_draft_detail` (
                    `id` INTEGER PRIMARY KEY AUTOINCREMENT,
                    `id_draft` INTEGER NOT NULL,
                    `no_draft` VARCHAR(32) NOT NULL,
                    `id_barang` VARCHAR(50) NOT NULL,
                    `nama_barang` VARCHAR(255) NOT NULL,
                    `harga_beli` DECIMAL(15,2) NOT NULL DEFAULT 0,
                    `harga_jual` DECIMAL(15,2) NOT NULL DEFAULT 0,
                    `qty` DECIMAL(15,2) NOT NULL DEFAULT 0,
                    `subtotal` DECIMAL(15,2) NOT NULL DEFAULT 0,
                    `profit` DECIMAL(15,2) NOT NULL DEFAULT 0
                )
            ");
            $db->query("CREATE INDEX IF NOT EXISTS `idx_draft_detail_id` ON `pos_draft_detail` (`id_draft`)");
            $db->query("CREATE INDEX IF NOT EXISTS `idx_draft_detail_no` ON `pos_draft_detail` (`no_draft`)");
        }

        $done = true;
    }

    public function getClosingRecord(int $idCabang, string $tanggal): ?array
    {
        $this->ensureSchema();
        $row = $this->db->table('pos_closing_harian')
            ->where('id_cabang', $idCabang)
            ->where('tanggal', $tanggal)
            ->get()
            ->getRowArray();
        return $row ?: null;
    }

    public function isClosedOnDate(int $idCabang, string $tanggal): bool
    {
        return $this->getClosingRecord($idCabang, $tanggal) !== null;
    }

    public function markClosing(int $idCabang, string $tanggal, array $meta = []): array
    {
        $this->ensureSchema();
        $existing = $this->getClosingRecord($idCabang, $tanggal);
        if ($existing) {
            return $existing;
        }

        $now = date('Y-m-d H:i:s');
        $payload = [
            'id_cabang'          => $idCabang,
            'tanggal'            => $tanggal,
            'kode_user'          => $meta['kode_user'] ?? null,
            'nama_user'          => $meta['nama_user'] ?? null,
            'closed_at'          => $now,
            'no_laporan'         => $meta['no_laporan'] ?? null,
            'snapshot_omzet'     => (float) ($meta['snapshot_omzet'] ?? 0),
            'snapshot_transaksi' => (int) ($meta['snapshot_transaksi'] ?? 0),
            'created_at'         => $now,
        ];
        $this->db->table('pos_closing_harian')->insert($payload);
        $payload['id'] = (int) $this->db->insertID();
        return $payload;
    }

    public function generateNoDraft(): string
    {
        $this->ensureSchema();
        $prefix = 'DRF' . date('ymd');
        $last = $this->db->table('pos_draft_transaksi')
            ->like('no_draft', $prefix, 'after')
            ->orderBy('id', 'DESC')
            ->get(1)
            ->getRowArray();

        if ($last && !empty($last['no_draft'])) {
            $lastNum = (int) substr($last['no_draft'], -4);
            $nextNum = str_pad((string) ($lastNum + 1), 4, '0', STR_PAD_LEFT);
        } else {
            $nextNum = '0001';
        }

        return $prefix . $nextNum;
    }

    /**
     * Ambil draft berstatus 'Draft' dari hari sebelumnya (< $today) yang wajib dipindahkan ke POS hari ini.
     */
    public function getUnmovedPastDrafts(?int $idCabang, ?string $today = null): array
    {
        $this->ensureSchema();
        $today = $today ?: date('Y-m-d');
        $builder = $this->db->table('pos_draft_transaksi')
            ->where('status', 'Draft')
            ->where('tanggal_draft <', $today);

        if (!empty($idCabang)) {
            $builder->where('id_cabang', $idCabang);
        }

        return $builder->orderBy('id', 'ASC')->get()->getResultArray();
    }

    /**
     * Ambil seluruh draft aktif (baik yg dibuat hari ini pasca-closing maupun dari hari sebelumnya),
     * lengkap dengan rincian item dari `pos_draft_detail`.
     */
    public function getActiveDraftsWithDetails(?int $idCabang = null): array
    {
        $this->ensureSchema();
        $builder = $this->db->table('pos_draft_transaksi d')
            ->select('d.*, c.nama_cabang')
            ->join('cabang c', 'c.id = d.id_cabang', 'left')
            ->where('d.status', 'Draft');

        if (!empty($idCabang)) {
            $builder->where('d.id_cabang', $idCabang);
        }

        $drafts = $builder->orderBy('d.tanggal_draft', 'ASC')->orderBy('d.id', 'ASC')->get()->getResultArray();
        if (empty($drafts)) {
            return [];
        }

        $ids = array_column($drafts, 'id');
        $details = $this->db->table('pos_draft_detail')
            ->whereIn('id_draft', $ids)
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();

        $byDraft = [];
        foreach ($details as $dt) {
            $byDraft[$dt['id_draft']][] = $dt;
        }

        $today = date('Y-m-d');
        foreach ($drafts as &$d) {
            $d['items'] = $byDraft[$d['id']] ?? [];
            $d['ready_to_move'] = (($d['tanggal_draft'] ?? '') < $today);
        }
        unset($d);

        return $drafts;
    }

    public function getDraftDetailByNo(string $noDraft): ?array
    {
        $this->ensureSchema();
        $draft = $this->db->table('pos_draft_transaksi')
            ->where('no_draft', $noDraft)
            ->get()
            ->getRowArray();
        if (!$draft) {
            return null;
        }

        $items = $this->db->table('pos_draft_detail')
            ->where('id_draft', $draft['id'])
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();

        return [
            'draft' => $draft,
            'items' => $items,
        ];
    }
}
