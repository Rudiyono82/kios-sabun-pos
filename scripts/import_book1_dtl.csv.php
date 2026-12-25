<?php
// Skrip Import Data Detail STO dari file CSV (Book1Dtl.csv) ke MySQL Railway
// Header CSV: ID,NO_STO,ID_BARANG,NAMA,TGL_STO,STOK_AWALSTO,STOK,ID_MASTERJUAL,ID_MASTERBELI,KETERANGAN,ID_STO_HDR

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

// 1. Impor Data Header STO (Book1.csv)
$hdrPath = __DIR__ . '/../writable/Book1.csv';
if (!file_exists($hdrPath)) {
    $hdrPath = 'C:/Users/Lenovo/Documents/Book1.csv';
}

if (file_exists($hdrPath)) {
    echo "[IMPORT] Loading Header from $hdrPath...\n";
    $handle = fopen($hdrPath, "r");
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 0");
    $pdo->exec("TRUNCATE TABLE `stok_opname`");
    $stmt = $pdo->prepare("INSERT INTO `stok_opname` (id, no_sto, tanggal, status, total_item_dihitung, keterangan, created_at) VALUES (?, ?, ?, ?, 0, ?, NOW())");
    
    $inserted = 0;
    $headerParsed = false;
    while (($cols = fgetcsv($handle)) !== FALSE) {
        if (!$headerParsed) { $headerParsed = true; continue; }
        if (count($cols) >= 6) {
            $id = (int)$cols[0];
            $noSto = $cols[1];
            $tgl = $cols[2];
            $ket = $cols[4];
            $status = $cols[5] ?: 'Selesai';
            
            // Parse date dd-M-y (e.g., 25-Jan-19) to Y-m-d H:i:s
            $dt = DateTime::createFromFormat('d-M-y', $tgl);
            $tanggal = $dt ? $dt->format('Y-m-d H:i:s') : date('Y-m-d H:i:s');
            
            try {
                $stmt->execute([$id, $noSto, $tanggal, $status, $ket]);
                $inserted++;
            } catch (Exception $e) {
                // echo "[ERR] ID $id: " . $e->getMessage() . "\n";
            }
        }
    }
    fclose($handle);
    echo "[IMPORT] STOK_OPNAME imported: $inserted rows.\n";
}

// 2. Impor Data Detail STO (Book1Dtl.csv)
$dtlPath = __DIR__ . '/../writable/Book1Dtl.csv';
if (!file_exists($dtlPath)) {
    $dtlPath = 'C:/Users/Lenovo/Documents/Book1Dtl.csv';
}

if (file_exists($dtlPath)) {
    echo "[IMPORT] Loading Detail from $dtlPath...\n";
    $handle = fopen($dtlPath, "r");
    $pdo->exec("TRUNCATE TABLE `stok_opname_detail`");
    $stmt = $pdo->prepare("INSERT INTO `stok_opname_detail` (id, sto_id, no_sto, id_barang, nama_barang, stok_sistem, stok_fisik, selisih) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    
    $inserted = 0;
    $headerParsed = false;
    while (($cols = fgetcsv($handle)) !== FALSE) {
        if (!$headerParsed) { $headerParsed = true; continue; }
        if (count($cols) >= 11) {
            $id = (int)$cols[0];
            $noSto = $cols[1];
            $idBarang = $cols[2];
            $namaBarang = $cols[3];
            $stokSistem = (float)$cols[5]; // STOK_AWALSTO
            $stokFisik = (float)$cols[6];  // STOK
            $stoIdHdr = (int)$cols[10];   // ID_STO_HDR
            $selisih = $stokFisik - $stokSistem;

            // Parse date d/M/Y H:i (e.g., 14/02/2021 19:41) to Y-m-d H:i:s
            $tglSto = DateTime::createFromFormat('d/m/Y H:i', trim($cols[4]));
            $tanggal = $tglSto ? $tglSto->format('Y-m-d H:i:s') : date('Y-m-d H:i:s');

            try {
                $stmt->execute([$id, $stoIdHdr, $noSto, $idBarang, $namaBarang, $stokSistem, $stokFisik, $selisih]);
                $inserted++;
            } catch (Exception $e) {
                // echo "[ERR] DTL ID $id: " . $e->getMessage() . "\n";
            }
        }
    }
    fclose($handle);
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
    echo "[IMPORT] STOK_OPNAME_DETAIL imported: $inserted rows.\n";
}
echo "[IMPORT] Migration finished.\n";
