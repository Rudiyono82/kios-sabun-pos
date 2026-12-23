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

        $db = \Config\Database::connect();
        $tables = $db->listTables();

        $sql = "-- ========================================================\n";
        $sql .= "-- KIOS SABUN POS - DATABASE BACKUP\n";
        $sql .= "-- Date: " . date('Y-m-d H:i:s') . "\n";
        $sql .= "-- ========================================================\n\n";
        $sql .= "SET FOREIGN_KEY_CHECKS = 0;\n\n";

        foreach ($tables as $table) {
            // Get create table
            $query = $db->query("SHOW CREATE TABLE `{$table}`");
            $row = $query->getRowArray();
            if (isset($row['Create Table'])) {
                $sql .= "DROP TABLE IF EXISTS `{$table}`;\n";
                $sql .= $row['Create Table'] . ";\n\n";
            }

            // Get table data
            $rows = $db->table($table)->get()->getResultArray();
            if (!empty($rows)) {
                foreach ($rows as $r) {
                    $keys = array_keys($r);
                    $values = array_values($r);

                    $escapedKeys = array_map(function($k) { return "`" . $k . "`"; }, $keys);
                    $escapedValues = array_map(function($v) use ($db) {
                        if ($v === null) return "NULL";
                        return $db->escape($v);
                    }, $values);

                    $sql .= "INSERT INTO `{$table}` (" . implode(', ', $escapedKeys) . ") VALUES (" . implode(', ', $escapedValues) . ");\n";
                }
                $sql .= "\n";
            }
        }

        $sql .= "SET FOREIGN_KEY_CHECKS = 1;\n";

        $filename = "pos_backup_" . date('Y-m-d_H-i-s') . ".sql";

        return $this->response
            ->setHeader('Content-Type', 'application/sql')
            ->setHeader('Content-Disposition', 'attachment; filename="' . $filename . '"')
            ->setBody($sql);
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
            $mysqli = $db->mysqli();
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
