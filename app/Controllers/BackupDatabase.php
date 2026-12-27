<?php

namespace App\Controllers;

class BackupDatabase extends BaseController
{
    public function index()
    {
        if (session()->get('role') !== 'admin') {
            return redirect()->to(base_url('dashboard'))->with('error', 'Akses khusus Admin/Owner.');
        }

        $db = \Config\Database::connect();
        
        $dbDriver = $db->DBDriver;
        if ($dbDriver !== 'MySQLi') {
            return redirect()->back()->with('error', 'Fitur backup SQL saat ini dioptimalkan untuk database MySQLi (Railway).');
        }

        $tables = $db->listTables();

        $data = [
            'title' => 'Backup & Restore Database',
            'tables' => $tables
        ];

        return view('backup/index', $data);
    }

    public function download()
    {
        if (session()->get('role') !== 'admin') {
            return redirect()->to(base_url('dashboard'))->with('error', 'Akses khusus Admin/Owner.');
        }

        return $this->streamBackup('pos_backup_');
    }

    /**
     * Auto-backup database saat closing kasir (cetak struk laporan harian).
     * Dapat diakses oleh kasir maupun admin yang sudah login.
     */
    public function downloadClosing()
    {
        if (!session()->get('logged_in') && !session()->get('kode_user')) {
            return $this->response->setStatusCode(401)->setBody('Unauthorized');
        }

        $prefix = 'pos_closing_backup_' . date('Y-m-d') . '_';
        return $this->streamBackup($prefix);
    }

    private function streamBackup(string $prefix)
    {
        ini_set('memory_limit', '512M');
        set_time_limit(300);

        $db = \Config\Database::connect();
        $dbDriver = $db->DBDriver;

        if ($dbDriver !== 'MySQLi') {
            // Mode lokal SQLite: langsung kirim file database.db
            $sqlitePath = WRITEPATH . 'database.db';
            if (is_file($sqlitePath)) {
                $filename = $prefix . date('H-i-s') . '.db';
                return $this->response->download($sqlitePath, null)->setFileName($filename);
            }
            return redirect()->back()->with('error', 'File database lokal tidak ditemukan.');
        }

        $tables = $db->listTables();

        // Tulis bertahap ke file sementara agar memori PHP tidak habis pada database besar
        $path = tempnam(sys_get_temp_dir(), 'backup_');
        $out  = fopen($path, 'w');

        fwrite($out, "-- ========================================================\n");
        fwrite($out, "-- KIOS SABUN POS - DATABASE BACKUP\n");
        fwrite($out, "-- Date: " . date('Y-m-d H:i:s') . "\n");
        fwrite($out, "-- ========================================================\n\n");
        fwrite($out, "SET FOREIGN_KEY_CHECKS = 0;\nSET autocommit = 0;\n\n");

        foreach ($tables as $table) {
            // Get create table
            $query = $db->query("SHOW CREATE TABLE `{$table}`");
            $row = $query->getRowArray();
            if (isset($row['Create Table'])) {
                fwrite($out, "DROP TABLE IF EXISTS `{$table}`;\n");
                fwrite($out, $row['Create Table'] . ";\n\n");
            }

            // Get table data using chunking to prevent memory exhaustion
            $limit = 500;
            $offset = 0;
            do {
                $rows = $db->table($table)->limit($limit, $offset)->get()->getResultArray();
                if (empty($rows)) {
                    break;
                }

                foreach ($rows as $r) {
                    $keys = array_map(static function ($k) { return "`" . $k . "`"; }, array_keys($r));
                    $values = array_map(static function ($v) use ($db) {
                        return $v === null ? "NULL" : $db->escape($v);
                    }, array_values($r));

                    fwrite($out, "INSERT INTO `{$table}` (" . implode(', ', $keys) . ") VALUES (" . implode(', ', $values) . ");\n");
                }

                $offset += $limit;
            } while (count($rows) === $limit);

            fwrite($out, "\n");
        }

        fwrite($out, "COMMIT;\nSET autocommit = 1;\nSET FOREIGN_KEY_CHECKS = 1;\n");
        fclose($out);

        // Hapus file sementara setelah respons terkirim
        register_shutdown_function(static function () use ($path) { @unlink($path); });

        $filename = $prefix . date('H-i-s') . ".sql";

        return $this->response->download($path, null)->setFileName($filename);
    }

    public function restore()
    {
        if (session()->get('role') !== 'admin') {
            return redirect()->to(base_url('dashboard'))->with('error', 'Akses khusus Admin/Owner.');
        }

        $file = $this->request->getFile('backup_file');
        if (!$file || !$file->isValid()) {
            return redirect()->back()->with('error', 'Pilih file backup (.sql) yang valid.');
        }

        if ($file->getExtension() !== 'sql') {
            return redirect()->back()->with('error', 'Format file harus .sql');
        }

        $path = $file->getTempPath();
        $sqlContent = file_get_contents($path);

        if (empty($sqlContent)) {
            return redirect()->back()->with('error', 'File backup kosong.');
        }

        $db = \Config\Database::connect();

        try {
            // Disable FK checks
            $db->query("SET FOREIGN_KEY_CHECKS = 0;");

            // Split statements or execute via multi_query if available
            $mysqli = method_exists($db, 'mysqli') ? $db->mysqli() : null;
            if ($mysqli) {
                // Use multi_query
                if ($mysqli->multi_query($sqlContent)) {
                    do {
                        // store first result set
                        if ($result = $mysqli->store_result()) {
                            $result->free();
                        }
                    } while ($mysqli->more_results() && $mysqli->next_result());
                }
            } else {
                // Fallback for sqlite/pdo
                $statements = array_filter(array_map('trim', explode(';', $sqlContent)));
                foreach ($statements as $stmt) {
                    if (!empty($stmt)) {
                        $db->query($stmt);
                    }
                }
            }

            $db->query("SET FOREIGN_KEY_CHECKS = 1;");

            return redirect()->to(base_url('backup-database'))->with('success', 'Database berhasil di-restore dengan sukses!');
        } catch (\Throwable $e) {
            $db->query("SET FOREIGN_KEY_CHECKS = 1;");
            return redirect()->back()->with('error', 'Gagal restore database: ' . $e->getMessage());
        }
    }
}
