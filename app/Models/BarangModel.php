<?php

namespace App\Models;

use CodeIgniter\Model;

class BarangModel extends Model
{
    protected $table = 'barang';
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'id_barang', 'barcode', 'nama_barang', 'kategori_id', 'satuan',
        'harga_beli', 'harga_jual', 'harga_grosir', 'stok', 'min_stok',
        'is_jerigen', 'status', 'kode_supplier_1', 'kode_supplier_2',
        'qty_paket_a', 'hrg_paket_a',
        'qty_paket_b', 'hrg_paket_b', 'qty_paket_c', 'hrg_paket_c',
        'gambar', 'path_file', 'created_at', 'updated_at'
    ];
    protected $useTimestamps = true;

    public function getBarangWithKategori($id = null)
    {
        $builder = $this->db->table('barang b')
            ->select('b.*, k.nama_kategori, s1.nama_supplier as nama_supplier_1, s2.nama_supplier as nama_supplier_2')
            ->join('kategori k', 'k.id = b.kategori_id', 'left')
            ->join('supplier s1', 's1.kode_supplier = b.kode_supplier_1', 'left')
            ->join('supplier s2', 's2.kode_supplier = b.kode_supplier_2', 'left');
        
        if ($id !== null) {
            $row = $builder->where('b.id', $id)->get()->getRowArray();
            if ($row) {
                self::sanitizeImageRow($row);
            }
            return $row;
        }
        $rows = $builder->orderBy('b.nama_barang', 'ASC')->get()->getResultArray();
        self::sanitizeImageList($rows);
        return $rows;
    }

    public function cariBarangPOS($keyword, $idCabang = 1)
    {
        $rows = $this->db->table('barang b')
            ->select('b.*, COALESCE(sc.stok, b.stok) as stok, COALESCE(sc.min_stok, b.min_stok) as min_stok')
            ->join('stok_cabang sc', 'sc.id_barang = b.id_barang AND sc.id_cabang = ' . (int)$idCabang, 'left')
            ->where('b.status', 'Aktif')
            ->groupStart()
                ->like('b.id_barang', $keyword)
                ->orLike('b.barcode', $keyword)
                ->orLike('b.nama_barang', $keyword)
            ->groupEnd()
            ->limit(15)
            ->get()->getResultArray();

        self::sanitizeImageList($rows);
        return $rows;
    }

    public function getStokMenipis($idCabang = null, $limit = 100)
    {
        $cbg = (int)($idCabang ?: (session()->get('id_cabang') ?: 1));
        $oneYearAgo = date('Y-m-d', strtotime('-1 year')) . ' 00:00:00';

        // Prioritaskan barang aktif yang memiliki histori pembelian/restock dalam 1 tahun terakhir,
        // diurutkan berdasarkan frekuensi restock terbanyak (mengabaikan barang mati yang lama kosong).
        $sql = "
            SELECT
                b.id, b.id_barang, b.barcode, b.nama_barang, b.kategori_id,
                k.nama_kategori, b.satuan, b.harga_beli, b.harga_jual, b.gambar,
                b.kode_supplier_1, s.nama_supplier,
                COALESCE(sc.stok, b.stok) AS stok,
                COALESCE(sc.min_stok, b.min_stok) AS min_stok,
                pb_stats.freq_restock,
                pb_stats.total_qty_restock,
                pb_stats.last_restock
            FROM barang b
            INNER JOIN (
                SELECT
                    pd.id_barang,
                    COUNT(DISTINCT p.no_beli) AS freq_restock,
                    COALESCE(SUM(pd.qty), 0) AS total_qty_restock,
                    MAX(p.tanggal) AS last_restock
                FROM pembelian_detail pd
                INNER JOIN pembelian p ON p.no_beli = pd.no_beli
                WHERE p.tanggal >= ?
                  AND COALESCE(p.id_cabang, 1) = ?
                GROUP BY pd.id_barang
            ) pb_stats ON pb_stats.id_barang = b.id_barang
            LEFT JOIN kategori k ON k.id = b.kategori_id
            LEFT JOIN supplier s ON s.kode_supplier = b.kode_supplier_1
            LEFT JOIN stok_cabang sc ON sc.id_barang = b.id_barang AND sc.id_cabang = ?
            WHERE b.status = 'Aktif'
              AND (COALESCE(sc.stok, b.stok) <= COALESCE(sc.min_stok, b.min_stok) OR COALESCE(sc.stok, b.stok) <= 0)
            ORDER BY pb_stats.freq_restock DESC, pb_stats.last_restock DESC, stok ASC, b.nama_barang ASC
        ";

        $params = [$oneYearAgo, $cbg, $cbg];
        if ($limit > 0) {
            $sql .= " LIMIT " . (int)$limit;
        }

        $rows = $this->db->query($sql, $params)->getResultArray();
        self::sanitizeImageList($rows);
        return $rows;
    }

    /**
     * Pastikan hanya nama file foto yang benar-benar ada secara fisik di public/uploads/barang
     * yang dikirim ke UI/API, agar file warisan lama yang hilang tidak memicu HTTP 400/404.
     */
    public static function sanitizeImageRow(array &$row): void
    {
        $uploadBase = rtrim(FCPATH, '/\\') . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'barang' . DIRECTORY_SEPARATOR;
        $gambar = trim((string) ($row['gambar'] ?? ''));
        $pathFile = trim((string) ($row['path_file'] ?? ''));

        $validGambar = ($gambar !== '' && is_file($uploadBase . $gambar)) ? $gambar : null;
        $validPath = ($pathFile !== '' && is_file($uploadBase . $pathFile)) ? $pathFile : null;

        $row['gambar'] = $validGambar ?: $validPath;
        if (array_key_exists('path_file', $row)) {
            $row['path_file'] = $validPath;
        }
    }

    public static function sanitizeImageList(array &$rows): void
    {
        foreach ($rows as &$row) {
            if (is_array($row)) {
                self::sanitizeImageRow($row);
            }
        }
        unset($row);
    }

    /**
     * Generate Kode Barang Otomatis
     * Format: 'B' + [Tahun 4 digit] + [Nomor Urut Sequence 3 digit per tahun]
     * Contoh: B2026001, B2026074, dst.
     */
    public function generateKodeBarang(?string $year = null): string
    {
        $year = $year ?: date('Y');
        $prefix = 'B' . $year;

        $rows = $this->db->table($this->table)
            ->select('id_barang')
            ->like('id_barang', $prefix, 'after')
            ->get()->getResultArray();

        $maxSeq = 0;
        foreach ($rows as $r) {
            $code = trim($r['id_barang'] ?? '');
            $numPart = substr($code, strlen($prefix));
            if (is_numeric($numPart)) {
                $val = (int)$numPart;
                if ($val > $maxSeq) {
                    $maxSeq = $val;
                }
            }
        }

        $nextSeq = $maxSeq + 1;
        return $prefix . str_pad((string)$nextSeq, 3, '0', STR_PAD_LEFT);
    }
}

