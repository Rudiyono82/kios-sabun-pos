<?php
// Skrip Impor STO yang disempurnakan dari file TXT Access ke MySQL Railway

$host = getenv('DB_HOST') ?: (getenv('MYSQLHOST') ?: '127.0.0.1');
$port = (int)(getenv('DB_PORT') ?: (getenv('MYSQLPORT') ?: 3306));
$user = getenv('DB_USER') ?: (getenv('MYSQLUSER') ?: 'root');
$pass = getenv('DB_PASSWORD') ?: (getenv('MYSQLPASSWORD') ?: '');
$dbName = getenv('DB_NAME') ?: (getenv('MYSQLDATABASE') ?: 'railway');

try {
    $pdo = new PDO("mysql:host={$host};port={$port};dbname={$dbName};charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);
    echo "[IMPORT] Connected to MySQL successfully.\n";
} catch (Exception $e) {
    die("[IMPORT ERROR] Connection failed: " . $e->getMessage() . "\n");
}

// 1. Impor STOK_OPNAME_HDR
$hdrPath = __DIR__ . '/../writable/STOK_OPNAME_HDR.txt';
if (file_exists($hdrPath)) {
    $content = file_get_contents($hdrPath);
    $lines = explode("\n", str_replace("\r", "", $content));
    echo "[IMPORT] Processing STOK_OPNAME_HDR.txt (" . count($lines) . " lines)...\n";
    
    $pdo->exec("TRUNCATE TABLE `stok_opname`");
    $stmt = $pdo->prepare("INSERT INTO `stok_opname` (id, no_sto, tanggal, status, total_item_dihitung, keterangan, created_at) VALUES (?, ?, ?, ?, ?, ?, NOW())");
    
    $inserted = 0;
    foreach ($lines as $line) {
        $cols = preg_split('/[\t]+/', trim($line));
        if (count($cols) >= 2) {
            // Cari kolom yang mirip nomor STO (misal berawalan STO atau NO)
            $id = ctype_digit($cols[0]) ? $cols[0] : null;
            $noSto = null;
            $tanggal = date('Y-m-d H:i:s');
            $status = 'Selesai';
            $keterangan = '';

            foreach ($cols as $c) {
                if (preg_match('/^(STO|NO)/i', $c)) {
                    $noSto = trim($c);
                }
                if (preg_match('/^\d{2}\/\d{2}\/\d{4}/', $c)) {
                    $dtParts = explode('/', substr($c, 0, 10));
                    if (count($dtParts) === 3) {
                        $tanggal = "{$dtParts[2]}-{$dtParts[1]}-{$dtParts[0]} 00:00:00";
                    }
                }
                if (in_array(strtolower($c), ['selesai', 'dibatalkan', 'proses'])) {
                    $status = ucfirst(strtolower($c));
                }
            }

            if (!$noSto && isset($cols[1]) && strlen(trim($cols[1])) > 2) {
                $noSto = trim($cols[1]);
            }

            if ($noSto && $noSto !== 'NO_STO') {
                try {
                    $stmt->execute([$id, $noSto, $tanggal, $status, 0, $keterangan]);
                    $inserted++;
                } catch (\Throwable $e) {}
            }
        }
    }
    echo "[IMPORT] STOK_OPNAME_HDR done: {$inserted} rows inserted.\n";
}

// 2. Impor STOK_OPNAME_DTL
$dtlPath = __DIR__ . '/../writable/STOK_OPNAME_DTL.txt';
if (file_exists($dtlPath)) {
    $content = file_get_contents($dtlPath);
    $lines = explode("\n", str_replace("\r", "", $content));
    echo "[IMPORT] Processing STOK_OPNAME_DTL.txt (" . count($lines) . " lines)...\n";
    
    $pdo->exec("TRUNCATE TABLE `stok_opname_detail`");
    $stmt = $pdo->prepare("INSERT INTO `stok_opname_detail` (id, sto_id, no_sto, id_barang, nama_barang, stok_sistem, stok_fisik, selisih) VALUES (?, 1, ?, ?, ?, ?, ?, ?)");
    
    $inserted = 0;
    foreach ($lines as $line) {
        $cols = preg_split('/[\t]+/', trim($line));
        if (count($cols) >= 3) {
            $id = ctype_digit($cols[0]) ? $cols[0] : null;
            $noSto = null;
            $idBarang = null;
            $namaBarang = '';
            $stokSistem = 0;
            $stokFisik = 0;

            foreach ($cols as $idx => $c) {
                $c = trim($c);
                if (preg_match('/^(STO|NO)/i', $c)) {
                    $noSto = $c;
                } elseif (preg_match('/^B\d+/', $c)) {
                    $idBarang = $c;
                } elseif (is_numeric($c) && $stokSistem == 0) {
                    $stokSistem = (float)$c;
                } elseif (is_numeric($c)) {
                    $stokFisik = (float)$c;
                } elseif (strlen($c) > 3 && !preg_match('/^\d/', $c) && empty($namaBarang)) {
                    $namaBarang = $c;
                }
            }

            if (!$noSto && isset($cols[1])) $noSto = trim($cols[1]);
            if (!$idBarang && isset($cols[2])) $idBarang = trim($cols[2]);

            $selisih = $stokFisik - $stokSistem;

            if ($noSto && $idBarang && $noSto !== 'NO_STO') {
                try {
                    $stmt->execute([$id, $noSto, $idBarang, $namaBarang ?: 'Barang STO', $stokSistem, $stokFisik, $selisih]);
                    $inserted++;
                } catch (\Throwable $e) {}
            }
        }
    }
    echo "[IMPORT] STOK_OPNAME_DTL done: {$inserted} rows inserted.\n";
}
echo "[IMPORT] Improved STO import script completed successfully!\n";
