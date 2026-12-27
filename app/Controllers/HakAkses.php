<?php

namespace App\Controllers;

use App\Libraries\KasirAccess;

class HakAkses extends BaseController
{
    public function index()
    {
        if (session()->get('role') !== 'admin') {
            return redirect()->to(base_url('dashboard'))->with('error', 'Akses khusus Admin/Owner.');
        }

        KasirAccess::clearCache();

        $data = [
            'title'       => 'Hak Akses Menu & Ikon Kasir',
            'definitions' => KasirAccess::definitions(),
            'settings'    => KasirAccess::getAll(),
        ];

        return view('hak_akses/index', $data);
    }

    public function simpan()
    {
        if (session()->get('role') !== 'admin') {
            return redirect()->to(base_url('dashboard'))->with('error', 'Akses khusus Admin/Owner.');
        }

        KasirAccess::ensureTable();
        $db = \Config\Database::connect();
        $posted = $this->request->getPost('access') ?? [];
        $now = date('Y-m-d H:i:s');

        foreach (KasirAccess::definitions() as $items) {
            foreach ($items as $key => $meta) {
                $isAllowed = isset($posted[$key]) ? 1 : 0;
                $exists = $db->table('kasir_access_settings')
                    ->where('setting_key', $key)
                    ->countAllResults();

                if ($exists > 0) {
                    $db->table('kasir_access_settings')
                        ->where('setting_key', $key)
                        ->update([
                            'is_allowed' => $isAllowed,
                            'updated_at' => $now,
                        ]);
                } else {
                    $db->table('kasir_access_settings')->insert([
                        'setting_key' => $key,
                        'is_allowed'  => $isAllowed,
                        'updated_at'  => $now,
                    ]);
                }
            }
        }

        KasirAccess::clearCache();

        return redirect()->to(base_url('hak-akses-kasir'))
            ->with('success', 'Pengaturan hak akses menu dan ikon untuk Kasir berhasil disimpan!');
    }
}
