<?php

namespace App\Models;

use CodeIgniter\Model;

class BarangPendingStokModel extends Model
{
    protected $table            = 'barang_pending_stok';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'ref_id',
        'tgl_input',
        'id_barang',
        'nama_barang',
        'stok_pending',
        'harga_beli_lama',
        'harga_beli',
        'harga_jual_lama',
        'harga_jual',
        'qty_paket_a',
        'harga_paket_a',
        'qty_paket_b',
        'harga_paket_b',
        'qty_paket_c',
        'harga_paket_c',
        'status_persetujuan',
        'status_eksekusi',
        'user_input',
        'user_approved',
        'tgl_approved',
        'catatan',
        'created_at',
        'updated_at'
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    /**
     * Hitung jumlah pending yang berstatus 'Belum Setuju' untuk notifikasi badge sidebar
     */
    public function countBelumSetuju(): int
    {
        return $this->where('status_eksekusi', 1)
            ->where('status_persetujuan', 'Belum Setuju')
            ->countAllResults();
    }

    /**
     * Cek apakah status persetujuan sudah disetujui (case-insensitive).
     * Mencakup: "Setuju", "Setuju dengan Perubahan", "Disetujui"
     * Menolak: "Belum Setuju", "Ditolak", "Dibatalkan", kosong
     */
    public function isApprovedStatus(?string $statusPersetujuan): bool
    {
        $s = strtolower(trim((string) ($statusPersetujuan ?? '')));
        if ($s === '' || $s === 'belum setuju' || str_contains($s, 'tolak') || str_contains($s, 'batal')) {
            return false;
        }
        return str_contains($s, 'setuju');
    }

    /**
     * Ambil id_cabang terkait sebuah baris pending berdasarkan nota pembelian (ref_id),
     * atau fallback ke cabang aktif sesi.
     */
    public function getPendingBranchId(array $pending, ?int $fallbackCabangId = null): int
    {
        $fallback = $fallbackCabangId ?: (int) (session()->get('id_cabang') ?: 1);
        $refId = trim((string) ($pending['ref_id'] ?? ''));
        if ($refId !== '') {
            $pb = $this->db->table('pembelian')
                ->select('id_cabang')
                ->where('no_beli', $refId)
                ->get()->getRowArray();
            if ($pb && !empty($pb['id_cabang'])) {
                return (int) $pb['id_cabang'];
            }
        }
        return $fallback;
    }

    /**
     * Ambil stok aktual per cabang (dari tabel stok_cabang).
     * Jika baris stok_cabang ADA (termasuk bernilai 0), TIDAK fallback ke barang.stok.
     */
    public function getBranchStok(string $idBarang, int $idCabang): float
    {
        $sc = $this->db->table('stok_cabang')
            ->select('stok')
            ->where('id_barang', $idBarang)
            ->where('id_cabang', $idCabang)
            ->get()->getRowArray();

        if ($sc !== null) {
            return (float) ($sc['stok'] ?? 0);
        }

        $brg = $this->db->table('barang')
            ->select('stok')
            ->where('id_barang', $idBarang)
            ->get()->getRowArray();
        return (float) ($brg['stok'] ?? 0);
    }

    /**
     * Hitung total stok_pending dari seluruh antrean aktif (status_eksekusi = 1)
     * untuk barang tertentu pada cabang tertentu.
     */
    public function getTotalPendingQtyForCabang(string $idBarang, int $idCabang): float
    {
        $rows = $this->db->table('barang_pending_stok bps')
            ->select('bps.stok_pending, pb.id_cabang as pembelian_cabang')
            ->join('pembelian pb', 'pb.no_beli = bps.ref_id', 'left')
            ->where('bps.id_barang', $idBarang)
            ->where('bps.status_eksekusi', 1)
            ->get()->getResultArray();

        $total = 0.0;
        foreach ($rows as $r) {
            $rowCabang = $r['pembelian_cabang'] !== null ? (int) $r['pembelian_cabang'] : $idCabang;
            if ($rowCabang === $idCabang) {
                $total += (float) ($r['stok_pending'] ?? 0);
            }
        }
        return $total;
    }

    /**
     * Ambil rincian sisa stok cabang, total pending aktif cabang, dan sisa stok lama.
     */
    public function getStokLamaBreakdown(string $idBarang, int $idCabang, ?float $knownBranchStok = null): array
    {
        $stokCabang = $knownBranchStok !== null ? $knownBranchStok : $this->getBranchStok($idBarang, $idCabang);
        $totalPending = $this->getTotalPendingQtyForCabang($idBarang, $idCabang);
        return [
            'id_cabang'     => $idCabang,
            'stok_cabang'   => $stokCabang,
            'total_pending' => $totalPending,
            'stok_lama'     => $stokCabang - $totalPending,
        ];
    }

    /**
     * Ambil data pending aktif untuk barang tertentu (eksekusi = 1)
     */
    public function getActivePending(string $idBarang): ?array
    {
        return $this->where('id_barang', $idBarang)
            ->where('status_eksekusi', 1)
            ->orderBy('id', 'ASC')
            ->first();
    }

    /**
     * Cek apakah seluruh struktur harga pada master barang sudah identik dengan data pending
     */
    public function isMasterMatchingPending(array $masterBarang, array $pending): bool
    {
        return abs((float)($masterBarang['harga_beli'] ?? 0) - (float)($pending['harga_beli'] ?? 0)) < 0.01
            && abs((float)($masterBarang['harga_jual'] ?? 0) - (float)($pending['harga_jual'] ?? 0)) < 0.01
            && (int)($masterBarang['qty_paket_a'] ?? 0) === (int)($pending['qty_paket_a'] ?? 0)
            && abs((float)($masterBarang['hrg_paket_a'] ?? 0) - (float)($pending['harga_paket_a'] ?? 0)) < 0.01
            && (int)($masterBarang['qty_paket_b'] ?? 0) === (int)($pending['qty_paket_b'] ?? 0)
            && abs((float)($masterBarang['hrg_paket_b'] ?? 0) - (float)($pending['harga_paket_b'] ?? 0)) < 0.01
            && (int)($masterBarang['qty_paket_c'] ?? 0) === (int)($pending['qty_paket_c'] ?? 0)
            && abs((float)($masterBarang['hrg_paket_c'] ?? 0) - (float)($pending['harga_paket_c'] ?? 0)) < 0.01;
    }

    /**
     * Eksekusi promosi harga pending ke master barang jika status mengandung kata "Setuju"
     */
    public function executePromoteToMaster(string $idBarang, ?string $executedBy = 'SYSTEM_POS'): array
    {
        $db = \Config\Database::connect();
        $isNested = ($db->transDepth > 0);
        if (!$isNested) {
            $db->transStart();
        }

        $pending = $this->where('id_barang', $idBarang)
            ->where('status_eksekusi', 1)
            ->orderBy('id', 'ASC')
            ->first();

        if (!$pending) {
            if (!$isNested) $db->transRollback();
            return [
                'success' => false,
                'message' => 'Tidak ada antrean pending harga untuk barang ini.'
            ];
        }

        // Cek apakah harga master barang saat ini SUDAH sama dengan harga pending (termasuk paket)
        $currentMaster = $db->table('barang')->where('id_barang', $idBarang)->get()->getRowArray();
        if ($currentMaster && $this->isMasterMatchingPending($currentMaster, $pending)) {
            
            // Tandai pending selesai langsung
            $this->update($pending['id'], [
                'status_eksekusi' => 0,
                'status_persetujuan' => 'Setuju',
                'catatan'         => ($pending['catatan'] ? $pending['catatan'] . ' | ' : '') . 'Harga master sudah sesuai (auto-closed)',
                'updated_at'      => date('Y-m-d H:i:s')
            ]);

            if (!$isNested) $db->transComplete();

            return [
                'success'            => true,
                'status_persetujuan' => 'Setuju',
                'harga_beli'         => (float) $pending['harga_beli'],
                'harga_jual'         => (float) $pending['harga_jual'],
                'message'            => "Harga master barang [{$idBarang}] sudah sesuai."
            ];
        }

        // Cek syarat mutlak: Status persetujuan HARUS sudah disetujui (case-insensitive)
        // Mencakup: "Setuju", "Setuju dengan Perubahan", "Disetujui"
        $statusPersetujuan = trim((string) $pending['status_persetujuan']);
        if (!$this->isApprovedStatus($statusPersetujuan)) {
            if (!$isNested) $db->transRollback();
            return [
                'success' => false,
                'is_unapproved' => true,
                'status_persetujuan' => $statusPersetujuan,
                'message' => "Harga baru belum disetujui oleh Admin (Status: {$statusPersetujuan}). Master barang tidak dapat diperbarui dan masih menggunakan harga lama."
            ];
        }

        // Update data master BARANG (gunakan kolom hrg_paket_a/b/c sesuai skema tabel barang)
        $updateMaster = [
            'harga_beli'  => (float) $pending['harga_beli'],
            'harga_jual'  => (float) $pending['harga_jual'],
            'qty_paket_a' => (int) ($pending['qty_paket_a'] ?? 0),
            'hrg_paket_a' => (float) ($pending['harga_paket_a'] ?? 0),
            'qty_paket_b' => (int) ($pending['qty_paket_b'] ?? 0),
            'hrg_paket_b' => (float) ($pending['harga_paket_b'] ?? 0),
            'qty_paket_c' => (int) ($pending['qty_paket_c'] ?? 0),
            'hrg_paket_c' => (float) ($pending['harga_paket_c'] ?? 0),
            'updated_at'  => date('Y-m-d H:i:s'),
        ];

        $db->table('barang')->where('id_barang', $idBarang)->update($updateMaster);

        // Update status pending menjadi Selesai (status_eksekusi = 0)
        $this->update($pending['id'], [
            'status_eksekusi' => 0,
            'catatan'         => ($pending['catatan'] ? $pending['catatan'] . ' | ' : '') . 'Promoted to Master by ' . $executedBy . ' on ' . date('d/m/Y H:i:s'),
            'updated_at'      => date('Y-m-d H:i:s')
        ]);

        if (!$isNested) {
            $db->transComplete();

            if ($db->transStatus() === false) {
                return [
                    'success' => false,
                    'message' => 'Gagal memperbarui harga master ke database.'
                ];
            }
        }

        // Catat Audit Trail
        try {
            \App\Models\AuditLogModel::log(
                'UPDATE_HARGA_MASTER',
                'BARANG',
                "Otomatis mempromosikan harga pending barang [{$idBarang}] {$pending['nama_barang']} ke Master (Status: {$statusPersetujuan}, Hrg Beli: Rp " . number_format($pending['harga_beli'], 0, ',', '.') . ", Hrg Jual: Rp " . number_format($pending['harga_jual'], 0, ',', '.') . ")",
                ['harga_beli' => $pending['harga_beli_lama'], 'harga_jual' => $pending['harga_jual_lama']],
                $updateMaster
            );
        } catch (\Throwable $t) {}

        return [
            'success'            => true,
            'status_persetujuan' => $statusPersetujuan,
            'harga_beli'         => (float) $pending['harga_beli'],
            'harga_jual'         => (float) $pending['harga_jual'],
            'message'            => "Sukses! Harga master barang [{$idBarang}] berhasil diperbarui ke harga baru."
        ];
    }
}

