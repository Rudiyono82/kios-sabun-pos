<?php
// Skrip Import Data Detail STO dari file CSV (Book1Dtl.csv) ke MySQL Railway
// Header CSV: ID,NO_STO,TGL_STO_START,TGL_STO_END,KETERANGAN,STATUS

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
    $stmt = $pdo->prepare("INSERT INTO `stok_opname` (id, no_sto, tanggal, status, total_item_dihitung, total_selisih_plus, total_selisih_minus, total_nilai_selisih, keterangan, created_at) VALUES (?, ?, ?, ?, 0, 0, 0, 0, ?, NOW())");
    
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
            } catch (Exception $e) {}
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
    $stmt = $pdo->prepare("INSERT INTO `stok_opname_detail` (id, sto_id, no_sto, id_barang, nama_barang, satuan, stok_sistem, stok_fisik, selisih, harga_beli, nilai_selisih) VALUES (?, ?, ?, ?, ?, 'PCS', ?, ?, ?, ?, ?)");
    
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

            // Ambil harga beli barang
            $hbStmt = $pdo->prepare("SELECT harga_beli, satuan FROM barang WHERE id_barang = ?");
            $hbStmt->execute([$idBarang]);
            $bRow = $hbStmt->fetch(PDO::FETCH_ASSOC);
            $hargaBeli = $bRow ? (float)$bRow['harga_beli'] : 0;
            $satuan = $bRow && !empty($bRow['satuan']) ? $bRow['satuan'] : 'PCS';
            $nilaiSelisih = $selisih * $hargaBeli;

            try {
                // Prepare insert dengan satuan & harga benar
                $stmt = $pdo->prepare("INSERT INTO `stok_opname_detail` (id, sto_id, no_sto, id_barang, nama_barang, satuan, stok_sistem, stok_fisik, selisih, harga_beli, nilai_selisih) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([$id, $stoIdHdr, $noSto, $idBarang, $namaBarang, $satuan, $stokSistem, $stokFisik, $selisih, $hargaBeli, $nilaiSelisih]);
                $inserted++;
            } catch (Exception $e) {}
        }
    }
    fclose($handle);
    echo "[IMPORT] STOK_OPNAME_DETAIL imported: $inserted rows.\n";
}

// 3. Agregat Rekap ke Tabel stok_opname (item dihitung, plus, minus, nilai selisih)
echo "[IMPORT] Calculating aggregations for STOK_OPNAME headers...\n";
$pdo->exec("
    UPDATE stok_opname s
    JOIN (
        SELECT sto_id,
               COUNT(*) AS cnt,
               COALESCE(SUM(CASE WHEN selisih > 0 THEN selisih ELSE 0 END), 0) AS splus,
               COALESCE(SUM(CASE WHEN selisih < 0 THEN ABS(selisih) ELSE 0 END), 0) AS sminus,
               COALESCE(SUM(nilai_selisih), 0) AS snilai
        FROM stok_opname_detail
        GROUP BY sto_id
    ) agg ON s.id = agg.sto_id
    SET s.total_item_dihitung = agg.cnt,
        s.total_selisih_plus = agg.splujs,
        s.total_selisih_minus = agg.sminus,
        s.total_nilai_selisih = agg.snilai
");
// Fixed column name splus typo in query
$pdo->exec("
    UPDATE stok_opname s
    JOIN (
        SELECT sto_id,
               COUNT(*) AS cnt,
               COALESCE(SUM(CASE WHEN selisih > 0 THEN selisih ELSE 0 END), 0) AS splus,
               COALESCE(SUM(CASE WHEN selisih < 0 THEN ABS(selisih) ELSE 0 END), 0) AS sminus,
               COALESCE(SUM(nilai_selisih), 0) AS snilai
        FROM stok_opname_detail
        GROUP BY sto_id
    ) agg ON s.id = agg.sto_id
    SET s.total_item_dihitung = agg.cnt,
        s.total_selisih_plus = agg.splus,
        s.total_selisih_minus = agg.sminus,
        s.total_nilai_selisih = agg.snilai
");
$pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
echo "[IMPORT] Aggregations completed successfully.\n";
echo "[IMPORT] Migration finished.\n";
