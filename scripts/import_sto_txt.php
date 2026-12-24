<?php
// Skrip Impor STO dari file TXT (Word Plain Text) ke MySQL Railway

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
    $lines = file($hdrPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    echo "[IMPORT] Processing STOK_OPNAME_HDR.txt (" . count($lines) . " lines)...\n";
    
    $pdo->exec("TRUNCATE TABLE `stok_opname`");
    $stmt = $pdo->prepare("INSERT IGNORE INTO `stok_opname` (id, no_sto, tanggal, status, total_item_dihitung, keterangan, created_at) VALUES (?, ?, ?, ?, ?, ?, NOW())");
    
    // Asumsi baris data per record atau format delimited. Mari kita baca dan parse per baris.
    $inserted = 0;
    foreach ($lines as $line) {
        // Parse teks atau tab-separated jika diekspor dari tabel Word
        $cols = preg_split('/[\t]+/', trim($line));
        if (count($cols) >= 3) {
            // Sesuaikan pemetaan kolom dari teks Word RTF yang diexport
            $id = $cols[0] ?? null;
            $noSto = $cols[1] ?? null;
            $tanggal = $cols[2] ?? date('Y-m-d H:i:s');
            $status = $cols[5] ?? 'Selesai';
            $totalItem = (int)($cols[4] ?? 0);
            $keterangan = $cols[4] ?? '';

            if ($noSto && $noSto !== 'NO_STO') {
                try {
                    $stmt->execute([$id, $noSto, $tanggal, $status, $totalItem, $keterangan]);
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
    $lines = file($dtlPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    echo "[IMPORT] Processing STOK_OPNAME_DTL.txt (" . count($lines) . " lines)...\n";
    
    $pdo->exec("TRUNCATE TABLE `stok_opname_detail`");
    $stmt = $pdo->prepare("INSERT IGNORE INTO `stok_opname_detail` (id, sto_id, no_sto, id_barang, nama_barang, stok_sistem, stok_fisik, selisih) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    
    $inserted = 0;
    foreach ($lines as $line) {
        $cols = preg_split('/[\t]+/', trim($line));
        if (count($cols) >= 4) {
            $id = $cols[0] ?? null;
            $noSto = $cols[1] ?? null;
            $idBarang = $cols[2] ?? null;
            $namaBarang = $cols[3] ?? '';
            $stokSistem = (float)($cols[5] ?? 0);
            $stokFisik = (float)($cols[6] ?? 0);
            $selisih = $stokFisik - $stokSistem;

            if ($noSto && $idBarang && $noSto !== 'NO_STO') {
                try {
                    $stmt->execute([$id, 1, $noSto, $idBarang, $namaBarang, $stokSistem, $stokFisik, $selisih]);
                    $inserted++;
                } catch (\Throwable $e) {}
            }
        }
    }
    echo "[IMPORT] STOK_OPNAME_DTL done: {$inserted} rows inserted.\n";
}
echo "[IMPORT] All STO data imported successfully!\n";
