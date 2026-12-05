<?php

namespace App\Controllers;

use App\Models\CabangModel;
use App\Models\SystemErrorModel;

class SystemErrors extends BaseController
{
    protected SystemErrorModel $errorModel;

    public function __construct()
    {
        $this->errorModel = new SystemErrorModel();
    }

    /**
     * Tampilkan halaman Monitoring Error Backend (Eksklusif Admin)
     */
    public function index()
    {
        if (session()->get('role') !== 'admin') {
            return redirect()->to('/dashboard')->with('error', 'Hanya Administrator yang memiliki akses ke modul Monitoring Error Sistem!');
        }

        $db = \Config\Database::connect();
        SystemErrorModel::ensureTableExists($db);

        // Bersihkan log lama akibat request foto produk (/uploads/barang/) yang file fisiknya sudah tidak ada
        $db->table('system_errors')
            ->where('status_penanganan', 'BARU')
            ->like('request_url', 'uploads/barang/', 'both')
            ->like('error_message', 'disallowed characters', 'both')
            ->update([
                'status_penanganan' => 'SELESAI',
                'catatan_admin'     => 'Auto-resolved: Foto produk lama tanpa file fisik sudah disaring sebelum dimuat UI.',
                'resolved_by'       => 'SYSTEM',
                'resolved_at'       => date('Y-m-d H:i:s'),
            ]);

        $cabangList = (new CabangModel())->findAll();

        $builder = $db->table('system_errors');

        $status = $this->request->getGet('status') ?: 'all';
        if ($status !== 'all') {
            $builder->where('status_penanganan', strtoupper($status));
        }

        $source = $this->request->getGet('source') ?: 'all';
        if ($source !== 'all') {
            $builder->where('source', strtoupper($source));
        }

        $idCabang = $this->request->getGet('id_cabang');
        if (!empty($idCabang) && $idCabang !== 'all') {
            $builder->where('id_cabang', (int)$idCabang);
        }

        $tglMulai = $this->request->getGet('tgl_mulai') ?? date('Y-m-d', strtotime('-7 days'));
        $tglSelesai = $this->request->getGet('tgl_selesai') ?? date('Y-m-d');
        if (!empty($tglMulai)) {
            $builder->where('DATE(created_at) >=', $tglMulai);
        }
        if (!empty($tglSelesai)) {
            $builder->where('DATE(created_at) <=', $tglSelesai);
        }

        $keyword = trim((string)$this->request->getGet('keyword'));
        if (!empty($keyword)) {
            $builder->groupStart()
                ->like('error_message', $keyword)
                ->orLike('modul', $keyword)
                ->orLike('request_url', $keyword)
                ->orLike('sql_query', $keyword)
                ->orLike('file_path', $keyword)
                ->orLike('nama_user', $keyword)
            ->groupEnd();
        }

        $errors = $builder->orderBy('id', 'DESC')->limit(200)->get()->getResultArray();

        // Hitung statistik global (keseluruhan tabel) & statistik sesuai filter
        $stats = [
            'total_baru'     => (int)$db->table('system_errors')->where('status_penanganan', 'BARU')->countAllResults(),
            'total_ditinjau' => (int)$db->table('system_errors')->where('status_penanganan', 'DITINJAU')->countAllResults(),
            'total_selesai'  => (int)$db->table('system_errors')->where('status_penanganan', 'SELESAI')->countAllResults(),
            'total_db_error' => (int)$db->table('system_errors')->where('source', 'DB_QUERY')->countAllResults(),
            'filtered_count' => count($errors),
        ];

        $data = [
            'title'      => 'Monitoring Error Sistem (Backend)',
            'errors'     => $errors,
            'cabangList' => $cabangList,
            'stats'      => $stats,
            'filters'    => [
                'status'      => $status,
                'source'      => $source,
                'id_cabang'   => $idCabang,
                'tgl_mulai'   => $tglMulai,
                'tgl_selesai' => $tglSelesai,
                'keyword'     => $keyword,
            ],
        ];

        return view('system_errors/index', $data);
    }

    /**
     * Update status penanganan & catatan Admin pada error log tertentu
     */
    public function updateStatus($id)
    {
        if (session()->get('role') !== 'admin') {
            return $this->response->setStatusCode(403)->setJSON([
                'status'  => 'error',
                'message' => 'Hanya Administrator yang berhak memperbarui status error!'
            ]);
        }

        $err = $this->errorModel->find($id);
        if (!$err) {
            return $this->response->setStatusCode(404)->setJSON([
                'status'  => 'error',
                'message' => 'Data error log tidak ditemukan.'
            ]);
        }

        $json = $this->request->getJSON(true) ?: $this->request->getPost();
        $newStatus = strtoupper(trim((string)($json['status_penanganan'] ?? 'SELESAI')));
        if (!in_array($newStatus, ['BARU', 'DITINJAU', 'SELESAI'], true)) {
            $newStatus = 'SELESAI';
        }

        $catatan = trim((string)($json['catatan_admin'] ?? ''));
        $adminName = session()->get('nama_user') ?? (session()->get('kode_user') ?? 'ADMIN');

        $updateData = [
            'status_penanganan' => $newStatus,
            'catatan_admin'     => $catatan,
            'resolved_by'       => $newStatus === 'SELESAI' ? $adminName : null,
            'resolved_at'       => $newStatus === 'SELESAI' ? date('Y-m-d H:i:s') : null,
        ];

        $this->errorModel->update($id, $updateData);

        return $this->response->setJSON([
            'status'  => 'success',
            'message' => "Status error #{$id} berhasil diperbarui menjadi {$newStatus}."
        ]);
    }

    /**
     * Hapus log error yang sudah berstatus SELESAI (Housekeeping Admin)
     */
    public function clearResolved()
    {
        if (session()->get('role') !== 'admin') {
            return $this->response->setStatusCode(403)->setJSON([
                'status'  => 'error',
                'message' => 'Hanya Administrator yang berhak membersihkan log error!'
            ]);
        }

        $db = \Config\Database::connect();
        SystemErrorModel::ensureTableExists($db);

        $db->table('system_errors')->where('status_penanganan', 'SELESAI')->delete();

        return $this->response->setJSON([
            'status'  => 'success',
            'message' => 'Seluruh log error yang sudah selesai berhasil dibersihkan.'
        ]);
    }
}
