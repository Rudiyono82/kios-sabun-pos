<?php

namespace App\Libraries;

class KasirAccess
{
    private static ?array $cache = null;

    /**
     * Daftar seluruh menu & action ikon yang dapat diatur tampil/sembunyinya untuk role Kasir.
     * Format: [group => [key => ['label' => ..., 'default' => 0|1]]]
     */
    public static function definitions(): array
    {
        return [
            'Menu Umum' => [
                'menu_dashboard' => ['label' => 'Dashboard', 'default' => 1],
                'menu_absensi'   => ['label' => 'Absensi Karyawan (HP)', 'default' => 1],
            ],
            'Menu Master Data' => [
                'menu_barang'   => ['label' => 'Master Barang & Stok', 'default' => 1],
                'menu_kategori' => ['label' => 'Master Kategori Produk', 'default' => 1],
                'menu_satuan'   => ['label' => 'Master Satuan Barang', 'default' => 1],
                'menu_supplier' => ['label' => 'Master Data Supplier', 'default' => 1],
                'menu_member'   => ['label' => 'Pelanggan & Member', 'default' => 1],
                'menu_barcode'  => ['label' => 'Cetak Barcode & Label', 'default' => 1],
            ],
            'Menu Transaksi' => [
                'menu_pos'           => ['label' => 'Kasir POS', 'default' => 1],
                'menu_penjualan'     => ['label' => 'Faktur Penjualan', 'default' => 1],
                'menu_transfer_stok' => ['label' => 'Mutasi / Transfer Stok', 'default' => 1],
                'menu_pembelian'     => ['label' => 'Pembelian / Restock', 'default' => 1],
                'menu_pending_stok'  => ['label' => 'Pending Update Stok', 'default' => 1],
                'menu_retur'         => ['label' => 'Retur Supplier (Rijek)', 'default' => 1],
                'menu_produksi'      => ['label' => 'Produksi Sabun', 'default' => 1],
                'menu_keuangan'      => ['label' => 'Buku Kas & Operasional', 'default' => 1],
                'menu_stok_opname'   => ['label' => 'Stok Opname (STO)', 'default' => 1],
            ],
            'Menu Laporan' => [
                'menu_laporan_barang'    => ['label' => 'Katalog & Daftar Harga', 'default' => 1],
                'menu_laporan_penjualan' => ['label' => 'Laporan Penjualan (Periode)', 'default' => 1],
                'menu_laporan_pembelian' => ['label' => 'Laporan Pembelian (Periode)', 'default' => 1],
                'menu_laporan_harian'    => ['label' => 'Laporan Toko Harian', 'default' => 1],
                'menu_struk_harian'      => ['label' => 'Struk Rekap Kasir (Thermal)', 'default' => 1],
                'menu_kartu_stok'        => ['label' => 'Kartu Stok & Audit Mutasi', 'default' => 0],
            ],
            'Menu Sistem Konfigurasi' => [
                'menu_profile' => ['label' => 'Profil Akun Pengguna', 'default' => 1],
            ],
            'Aksi & Ikon Tombol' => [
                'action_barang_tambah'   => ['label' => 'Master Barang: Tombol Tambah Barang', 'default' => 1],
                'action_barang_edit'     => ['label' => 'Master Barang: Ikon Edit Barang', 'default' => 1],
                'action_barang_hapus'    => ['label' => 'Master Barang: Ikon Hapus Barang', 'default' => 0],
                'action_penjualan_cetak' => ['label' => 'Penjualan: Ikon Cetak Struk', 'default' => 1],
                'action_penjualan_hapus' => ['label' => 'Penjualan: Ikon Hapus/Batal Faktur', 'default' => 0],
                'action_laporan_cetak'   => ['label' => 'Laporan: Tombol Cetak / Print', 'default' => 1],
                'action_laporan_export'  => ['label' => 'Laporan: Tombol Export Excel', 'default' => 0],
                'action_sto_tambah_item' => ['label' => 'STO: Tombol Tambah Barang Belum Dihitung', 'default' => 1],
                'action_sto_hapus_item'  => ['label' => 'STO: Ikon Hapus Item STO', 'default' => 0],
            ],
        ];
    }

    public static function ensureTable(): void
    {
        $db = \Config\Database::connect();
        if (!$db->tableExists('kasir_access_settings')) {
            $sql = "CREATE TABLE IF NOT EXISTS kasir_access_settings (
                setting_key VARCHAR(100) NOT NULL PRIMARY KEY,
                is_allowed TINYINT NOT NULL DEFAULT 1,
                updated_at DATETIME NULL
            )";
            $db->query($sql);
        }
    }

    public static function getAll(): array
    {
        if (self::$cache !== null) {
            return self::$cache;
        }

        $defaults = [];
        foreach (self::definitions() as $items) {
            foreach ($items as $key => $meta) {
                $defaults[$key] = (int) $meta['default'];
            }
        }

        try {
            self::ensureTable();
            $db = \Config\Database::connect();
            $rows = $db->table('kasir_access_settings')->get()->getResultArray();
            foreach ($rows as $row) {
                $defaults[$row['setting_key']] = (int) $row['is_allowed'];
            }
        } catch (\Throwable $e) {
            // Fallback ke default jika ada kendala DB
        }

        self::$cache = $defaults;
        return self::$cache;
    }

    public static function can(string $key): bool
    {
        if (session()->get('role') === 'admin') {
            return true;
        }

        $all = self::getAll();
        return !empty($all[$key]);
    }

    public static function clearCache(): void
    {
        self::$cache = null;
    }
}
