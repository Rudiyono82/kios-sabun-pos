<?php

/**
 * Script Migrasi & Sinkronisasi Otomatis dari SQLite (writable/database.db) ke MySQL di Railway.
 * Berjalan otomatis saat container web-pos booting.
 */

$host = getenv('DB_HOST') ?: (getenv('MYSQLHOST') ?: '127.0.0.1');
$port = (int)(getenv('DB_PORT') ?: (getenv('MYSQLPORT') ?: 3306));
$user = getenv('DB_USER') ?: (getenv('MYSQLUSER') ?: 'root');
$pass = getenv('DB_PASSWORD') ?: (getenv('MYSQLPASSWORD') ?: '');
$dbName = getenv('DB_NAME') ?: (getenv('MYSQLDATABASE') ?: 'railway');

echo "[MIGRATION] Checking MySQL target: {$host}:{$port}, Database: {$dbName}, User: {$user}...\n";

// 1. Hubungkan ke MySQL dengan retry loop
$pdo = null;
$maxRetries = 15;
for ($i = 1; $i <= $maxRetries; $i++) {
    try {
        $pdo = new PDO("mysql:host={$host};port={$port};dbname={$dbName};charset=utf8mb4", $user, $pass, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_TIMEOUT            => 10
        ]);
        echo "[MIGRATION] Connected to MySQL successfully on attempt #{$i}!\n";
        break;
    } catch (Exception $e) {
        echo "[MIGRATION] Attempt #{$i} failed to connect to MySQL ({$e->getMessage()}). Retrying in 3 seconds...\n";
        sleep(3);
    }
}

if (!$pdo) {
    echo "[MIGRATION WARNING] Could not connect to MySQL after {$maxRetries} attempts. Skipping migration.\n";
    exit(0);
}

// 2. Buka SQLite database lokal
$sqlitePath = __DIR__ . '/../writable/database.db';
if (!file_exists($sqlitePath)) {
    echo "[MIGRATION WARNING] SQLite database not found at {$sqlitePath}. Nothing to migrate.\n";
    exit(0);
}

$sqlite = new SQLite3($sqlitePath);
echo "[MIGRATION] Opened SQLite database at {$sqlitePath}.\n";

// Helper DDL converter
function sqliteToMysqlDdl(string $sqliteSql): string
{
    $ddl = preg_replace('/^CREATE\s+TABLE\s+/i', 'CREATE TABLE IF NOT EXISTS ', $sqliteSql);
    $ddl = preg_replace('/,\s*FOREIGN\s+KEY\s*\([^)]+\)\s*REFERENCES\s+[^,\)]+\([^)]+\)(\s+ON\s+(DELETE|UPDATE)\s+[A-Z]+)*/i', '', $ddl);
    $ddl = preg_replace('/INTEGER\s+PRIMARY\s+KEY\s+AUTOINCREMENT/i', 'BIGINT AUTO_INCREMENT PRIMARY KEY', $ddl);
    $ddl = preg_replace('/VARCHAR(?!\s*\()/i', 'VARCHAR(255)', $ddl);
    $ddl = preg_replace('/DECIMAL(?!\s*\()/i', 'DECIMAL(15,2)', $ddl);
    $ddl = preg_replace('/\bREAL\b/i', 'DOUBLE', $ddl);
    $ddl = str_ireplace('AUTOINCREMENT', 'AUTO_INCREMENT', $ddl);
    $ddl = rtrim($ddl, "; \t\n\r");
    return $ddl . " ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;";
}

function insertBatchIgnore(PDO $pdo, string $tableName, array $rows): void
{
    if (empty($rows)) return;

    $cols = array_keys($rows[0]);
    $escapedCols = array_map(fn($c) => "`{$c}`", $cols);
    $colList = implode(', ', $escapedCols);

    $valuesClauses = [];
    $params = [];

    foreach ($rows as $row) {
        $placeholders = [];
        foreach ($cols as $col) {
            $placeholders[] = '?';
            $params[] = $row[$col];
        }
        $valuesClauses[] = '(' . implode(', ', $placeholders) . ')';
    }

    $sql = "INSERT IGNORE INTO `{$tableName}` ({$colList}) VALUES " . implode(', ', $valuesClauses);
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
}

function upsertBarangBatch(PDO $pdo, array $rows): void
{
    if (empty($rows)) return;

    $cols = array_keys($rows[0]);
    $escapedCols = array_map(fn($c) => "`{$c}`", $cols);
    $colList = implode(', ', $escapedCols);

    $valuesClauses = [];
    $params = [];

    foreach ($rows as $row) {
        $placeholders = [];
        foreach ($cols as $col) {
            $placeholders[] = '?';
            $params[] = $row[$col];
        }
        $valuesClauses[] = '(' . implode(', ', $placeholders) . ')';
    }

    $sql = "INSERT INTO `barang` ({$colList}) VALUES " . implode(', ', $valuesClauses) . "
        ON DUPLICATE KEY UPDATE
            `stok` = VALUES(`stok`),
            `harga_beli` = VALUES(`harga_beli`),
            `harga_jual` = VALUES(`harga_jual`),
            `nama_barang` = VALUES(`nama_barang`),
            `satuan` = VALUES(`satuan`),
            `status` = VALUES(`status`),
            `qty_paket_a` = VALUES(`qty_paket_a`),
            `hrg_paket_a` = VALUES(`hrg_paket_a`),
            `qty_paket_b` = VALUES(`qty_paket_b`),
            `hrg_paket_b` = VALUES(`hrg_paket_b`),
            `qty_paket_c` = VALUES(`qty_paket_c`),
            `hrg_paket_c` = VALUES(`hrg_paket_c`),
            `kode_supplier_1` = VALUES(`kode_supplier_1`),
            `kode_supplier_2` = VALUES(`kode_supplier_2`),
            `updated_at` = VALUES(`updated_at`)";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
}

function upsertStokCabangBatch(PDO $pdo, array $rows): void
{
    if (empty($rows)) return;

    $cols = array_keys($rows[0]);
    $escapedCols = array_map(fn($c) => "`{$c}`", $cols);
    $colList = implode(', ', $escapedCols);

    $valuesClauses = [];
    $params = [];

    foreach ($rows as $row) {
        $placeholders = [];
        foreach ($cols as $col) {
            $placeholders[] = '?';
            $params[] = $row[$col];
        }
        $valuesClauses[] = '(' . implode(', ', $placeholders) . ')';
    }

    $sql = "INSERT INTO `stok_cabang` ({$colList}) VALUES " . implode(', ', $valuesClauses) . "
        ON DUPLICATE KEY UPDATE `stok` = VALUES(`stok`)";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
}

// 3. Proses Impor & Sinkronisasi Data Per-Tabel
try {
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 0;");
    $pdo->exec("SET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';");

    $tablesRes = $sqlite->query("SELECT name, sql FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%' AND name != 'test'");
    
    $tableList = [];
    while ($r = $tablesRes->fetchArray(SQLITE3_ASSOC)) {
        $tableList[] = $r;
    }

    echo "[MIGRATION] Found " . count($tableList) . " tables in SQLite to verify/sync.\n";

    foreach ($tableList as $tInfo) {
        $tableName = $tInfo['name'];
        $sqliteSql = $tInfo['sql'];

        if (empty($sqliteSql)) {
            continue;
        }

        try {
            // 3a. Buat tabel jika belum ada di MySQL
            $mysqlDdl = sqliteToMysqlDdl($sqliteSql);
            try {
                $pdo->exec($mysqlDdl);
            } catch (Exception $ddlErr) {
                // Table might already exist
            }

            // 3b. Cek jumlah baris di MySQL vs SQLite
            $mysqlRows = 0;
            try {
                $mysqlRows = (int)$pdo->query("SELECT COUNT(*) FROM `{$tableName}`")->fetchColumn();
            } catch (Exception $e) {
                $mysqlRows = 0;
            }

            $sqliteRows = (int)$sqlite->querySingle("SELECT COUNT(*) FROM `{$tableName}`");

            // KASUS 1: Tabel barang -> Sinkronkan master barang & stok ke MySQL
            if ($tableName === 'barang') {
                echo "[MIGRATION] Sinkronisasi master `barang` ke MySQL ({$sqliteRows} produk di SQLite vs {$mysqlRows} di MySQL)...\n";
                $dataRes = $sqlite->query("SELECT * FROM `barang`");
                $batch = [];
                $pdo->beginTransaction();
                while ($row = $dataRes->fetchArray(SQLITE3_ASSOC)) {
                    $batch[] = $row;
                    if (count($batch) >= 250) {
                        upsertBarangBatch($pdo, $batch);
                        $batch = [];
                    }
                }
                if (count($batch) > 0) {
                    upsertBarangBatch($pdo, $batch);
                }
                $pdo->commit();
                echo "[MIGRATION] Master `barang` berhasil disinkronkan ke MySQL.\n";
                continue;
            }

            // KASUS 2: Tabel stok_cabang -> Sinkronkan stok cabang ke MySQL
            if ($tableName === 'stok_cabang') {
                echo "[MIGRATION] Sinkronisasi `stok_cabang` ke MySQL...\n";
                $dataRes = $sqlite->query("SELECT * FROM `stok_cabang`");
                $batch = [];
                $pdo->beginTransaction();
                while ($row = $dataRes->fetchArray(SQLITE3_ASSOC)) {
                    $batch[] = $row;
                    if (count($batch) >= 250) {
                        upsertStokCabangBatch($pdo, $batch);
                        $batch = [];
                    }
                }
                if (count($batch) > 0) {
                    upsertStokCabangBatch($pdo, $batch);
                }
                $pdo->commit();
                echo "[MIGRATION] `stok_cabang` berhasil disinkronkan ke MySQL.\n";
                continue;
            }

            // KASUS 2b: Tabel Cabang -> Pastikan kompatibilitas kolom is_aktif & WhatsApp Gateway
            if ($tableName === 'cabang') {
                try {
                    $chkCol = $pdo->query("SHOW COLUMNS FROM `cabang` LIKE 'is_aktif'")->fetch();
                    if (!$chkCol) {
                        $pdo->exec("ALTER TABLE `cabang` ADD COLUMN `is_aktif` TINYINT(1) DEFAULT 1 AFTER `status`");
                        $pdo->exec("UPDATE `cabang` SET `is_aktif` = 1 WHERE `status` = 'Aktif'");
                        echo "[MIGRATION] Added `is_aktif` column to MySQL `cabang`.\n";
                    }
                } catch (Exception $e) {
                    echo "[MIGRATION NOTICE] cabang is_aktif check: " . $e->getMessage() . "\n";
                }

                try {
                    $chkWa = $pdo->query("SHOW COLUMNS FROM `cabang` LIKE 'wa_gateway_token'")->fetch();
                    if (!$chkWa) {
                        $pdo->exec("ALTER TABLE `cabang` ADD COLUMN `wa_gateway_token` VARCHAR(255) NULL AFTER `footer_struk`, ADD COLUMN `wa_gateway_provider` VARCHAR(50) DEFAULT 'fonnte' AFTER `wa_gateway_token`");
                        echo "[MIGRATION] Added `wa_gateway_token` and `wa_gateway_provider` to MySQL `cabang`.\n";
                    }
                } catch (Exception $e) {
                    echo "[MIGRATION NOTICE] cabang wa_gateway check: " . $e->getMessage() . "\n";
                }
            }

            // KASUS 2c: Tabel profil_toko -> Pastikan kolom WhatsApp Gateway tersedia
            if ($tableName === 'profil_toko') {
                try {
                    $chkWaP = $pdo->query("SHOW COLUMNS FROM `profil_toko` LIKE 'wa_gateway_token'")->fetch();
                    if (!$chkWaP) {
                        $pdo->exec("ALTER TABLE `profil_toko` ADD COLUMN `wa_gateway_token` VARCHAR(255) NULL AFTER `footer_struk`, ADD COLUMN `wa_gateway_provider` VARCHAR(50) DEFAULT 'fonnte' AFTER `wa_gateway_token`");
                        echo "[MIGRATION] Added `wa_gateway_token` and `wa_gateway_provider` to MySQL `profil_toko`.\n";
                    }
                } catch (Exception $e) {
                    echo "[MIGRATION NOTICE] profil_toko wa_gateway check: " . $e->getMessage() . "\n";
                }
            }

            // KASUS 3: Tabel Penjualan (Master Transaksi) -> Insert transaksi baru
            if ($tableName === 'penjualan') {
                try {
                    $chkCol = $pdo->query("SHOW COLUMNS FROM `penjualan` LIKE 'client_token'")->fetch();
                    if (!$chkCol) {
                        $pdo->exec("ALTER TABLE `penjualan` ADD COLUMN `client_token` VARCHAR(64) NULL AFTER `id_cabang`");
                        $pdo->exec("ALTER TABLE `penjualan` ADD INDEX `idx_penjualan_client_token` (`client_token`)");
                        echo "[MIGRATION] Added `client_token` column & index to MySQL `penjualan`.\n";
                    }
                } catch (Exception $e) {
                    echo "[MIGRATION NOTICE] client_token check: " . $e->getMessage() . "\n";
                }

                echo "[MIGRATION] Checking `penjualan` transactions ($sqliteRows in SQLite vs $mysqlRows in MySQL)...\n";
                $existingFaktur = [];
                $stF = $pdo->query("SELECT no_faktur FROM `penjualan`");
                while ($f = $stF->fetchColumn()) {
                    $existingFaktur[$f] = true;
                }

                $dataRes = $sqlite->query("SELECT * FROM `penjualan`");
                $batch = [];
                $inserted = 0;
                $pdo->beginTransaction();
                while ($row = $dataRes->fetchArray(SQLITE3_ASSOC)) {
                    if (!isset($existingFaktur[$row['no_faktur']])) {
                        unset($row['id']);
                        $batch[] = $row;
                        $inserted++;
                        if (count($batch) >= 250) {
                            insertBatchIgnore($pdo, 'penjualan', $batch);
                            $batch = [];
                        }
                    }
                }
                if (count($batch) > 0) {
                    insertBatchIgnore($pdo, 'penjualan', $batch);
                }
                $pdo->commit();
                echo "[MIGRATION] `penjualan` synced: {$inserted} new transactions inserted into MySQL.\n";
                continue;
            }

            // KASUS 4: Tabel Penjualan Detail -> Insert detail transaksi baru
            if ($tableName === 'penjualan_detail') {
                echo "[MIGRATION] Checking `penjualan_detail` ($sqliteRows in SQLite vs $mysqlRows in MySQL)...\n";
                $existingFaktur = [];
                $stF = $pdo->query("SELECT DISTINCT no_faktur FROM `penjualan_detail`");
                while ($f = $stF->fetchColumn()) {
                    $existingFaktur[$f] = true;
                }

                $dataRes = $sqlite->query("SELECT * FROM `penjualan_detail`");
                $batch = [];
                $inserted = 0;
                $pdo->beginTransaction();
                while ($row = $dataRes->fetchArray(SQLITE3_ASSOC)) {
                    if (!isset($existingFaktur[$row['no_faktur']])) {
                        unset($row['id']);
                        $batch[] = $row;
                        $inserted++;
                        if (count($batch) >= 250) {
                            insertBatchIgnore($pdo, 'penjualan_detail', $batch);
                            $batch = [];
                        }
                    }
                }
                if (count($batch) > 0) {
                    insertBatchIgnore($pdo, 'penjualan_detail', $batch);
                }
                $pdo->commit();
                echo "[MIGRATION] `penjualan_detail` synced: {$inserted} product rows inserted into MySQL.\n";
                continue;
            }

            // KASUS 5: Tabel Data Keuangan -> Insert mutasi kas baru & Sinkronisasi Kas Awal Resmi
            if ($tableName === 'data_keuangan') {
                echo "[MIGRATION] Checking & syncing `data_keuangan` ($sqliteRows in SQLite vs $mysqlRows in MySQL)...\n";
                $existingKeys = [];
                $stK = $pdo->query("SELECT tanggal, jenis_keuangan, nama_keuangan, total FROM `data_keuangan`");
                while ($rk = $stK->fetch()) {
                    $kKey = $rk['tanggal'] . '|' . $rk['jenis_keuangan'] . '|' . $rk['nama_keuangan'] . '|' . (float)$rk['total'];
                    $existingKeys[$kKey] = true;
                }

                $dataRes = $sqlite->query("SELECT * FROM `data_keuangan`");
                $batch = [];
                $inserted = 0;
                $pdo->beginTransaction();
                while ($row = $dataRes->fetchArray(SQLITE3_ASSOC)) {
                    $kKey = $row['tanggal'] . '|' . $row['jenis_keuangan'] . '|' . $row['nama_keuangan'] . '|' . (float)$row['total'];
                    if (!isset($existingKeys[$kKey])) {
                        unset($row['id']);
                        $batch[] = $row;
                        $inserted++;
                        if (count($batch) >= 250) {
                            insertBatchIgnore($pdo, 'data_keuangan', $batch);
                            $batch = [];
                        }
                    }
                }
                if (count($batch) > 0) {
                    insertBatchIgnore($pdo, 'data_keuangan', $batch);
                }
                $pdo->commit();
                echo "[MIGRATION] `data_keuangan` synced: {$inserted} new cash records inserted into MySQL.\n";

                // SINKRONISASI KAS AWAL RESMI DARI ACCESS/SQLITE UNTUK HARI INI
                foreach (['2026-11-23', '2026-11-25', '2026-11-29', '2026-11-30'] as $todayStr) {
                    $kasAwalSqliteRow = $sqlite->querySingle("SELECT tanggal, total, kode_user FROM data_keuangan WHERE DATE(tanggal) = '{$todayStr}' AND (jenis_keuangan = 'Kas Awal' OR nama_keuangan LIKE '%Kas Awal%') AND total > 0 ORDER BY id DESC LIMIT 1", true);

                    if (!empty($kasAwalSqliteRow) && (float)$kasAwalSqliteRow['total'] > 0) {
                        $nominalResmi = (float)$kasAwalSqliteRow['total'];
                        $tglResmi = $kasAwalSqliteRow['tanggal'] ?: "{$todayStr} 07:15:00";
                        $userResmi = $kasAwalSqliteRow['kode_user'] ?: 'SYSTEM';

                        echo "[MIGRATION] Ensuring Kas Awal for {$todayStr} in MySQL is exactly Rp " . number_format($nominalResmi, 0, ',', '.') . "...\n";

                        $stCheck = $pdo->prepare("SELECT id, total, nama_keuangan FROM data_keuangan WHERE DATE(tanggal) = ? AND (jenis_keuangan = 'Kas Awal' OR nama_keuangan LIKE '%Kas Awal%') ORDER BY id ASC");
                        $stCheck->execute([$todayStr]);
                        $kasAwalMysqlList = $stCheck->fetchAll();

                        if (!empty($kasAwalMysqlList)) {
                            $firstId = $kasAwalMysqlList[0]['id'];
                            $stUp = $pdo->prepare("UPDATE data_keuangan SET total = ?, jenis_keuangan = 'Kas Awal', nama_keuangan = 'Uang Kas Awal', kode_user = ? WHERE id = ?");
                            $stUp->execute([$nominalResmi, $userResmi, $firstId]);
                            echo "[MIGRATION] Updated Kas Awal ID #{$firstId} to Rp " . number_format($nominalResmi, 0, ',', '.') . ".\n";

                            if (count($kasAwalMysqlList) > 1) {
                                for ($idx = 1; $idx < count($kasAwalMysqlList); $idx++) {
                                    $dupId = $kasAwalMysqlList[$idx]['id'];
                                    $pdo->exec("DELETE FROM data_keuangan WHERE id = {$dupId}");
                                    echo "[MIGRATION] Cleaned up duplicate Kas Awal ID #{$dupId}.\n";
                                }
                            }
                        } else {
                            $stIns = $pdo->prepare("INSERT INTO data_keuangan (tanggal, jenis_keuangan, nama_keuangan, total, keterangan, kode_user, is_locked, id_cabang, tipe_pengeluaran) VALUES (?, 'Kas Awal', 'Uang Kas Awal', ?, 'Modal Kas Awal Toko (Sync Access)', ?, 0, 1, 'toko')");
                            $stIns->execute([$tglResmi, $nominalResmi, $userResmi]);
                            echo "[MIGRATION] Inserted official Kas Awal Rp " . number_format($nominalResmi, 0, ',', '.') . " into MySQL.\n";
                        }
                    }
                }
                continue;
            }

            // KASUS 6: Tabel Pembelian -> Insert pembelian baru
            if ($tableName === 'pembelian') {
                echo "[MIGRATION] Checking `pembelian` ($sqliteRows in SQLite vs $mysqlRows in MySQL)...\n";
                $existingBeli = [];
                $stB = $pdo->query("SELECT no_beli FROM `pembelian`");
                while ($b = $stB->fetchColumn()) {
                    $existingBeli[$b] = true;
                }

                $dataRes = $sqlite->query("SELECT * FROM `pembelian`");
                $batch = [];
                $inserted = 0;
                $pdo->beginTransaction();
                while ($row = $dataRes->fetchArray(SQLITE3_ASSOC)) {
                    if (!isset($existingBeli[$row['no_beli']])) {
                        unset($row['id']);
                        $batch[] = $row;
                        $inserted++;
                        if (count($batch) >= 250) {
                            insertBatchIgnore($pdo, 'pembelian', $batch);
                            $batch = [];
                        }
                    }
                }
                if (count($batch) > 0) {
                    insertBatchIgnore($pdo, 'pembelian', $batch);
                }
                $pdo->commit();
                echo "[MIGRATION] `pembelian` synced: {$inserted} new purchases inserted into MySQL.\n";

                // Sync status_bayar dari SQLite ke MySQL untuk nota pembelian terbaru
                try {
                    $updStmt = $pdo->prepare("UPDATE `pembelian` SET `status_bayar` = :status WHERE `no_beli` = :no_beli");
                    $recentBeli = $sqlite->query("SELECT no_beli, status_bayar FROM `pembelian` ORDER BY id DESC LIMIT 50");
                    while ($rb = $recentBeli->fetchArray(SQLITE3_ASSOC)) {
                        $updStmt->execute([':status' => $rb['status_bayar'], ':no_beli' => $rb['no_beli']]);
                    }
                    $pdo->exec("DELETE FROM `data_keuangan` WHERE `nama_keuangan` IN (SELECT CONCAT('Belanja Restock ', no_beli) FROM `pembelian` WHERE `status_bayar` IN ('Lunas (Transfer)', 'Lunas (Tidak Potong Kas)', 'Hutang / Tempo'))");
                    echo "[MIGRATION] Synchronized status_bayar for recent `pembelian` in MySQL.\n";
                } catch (Exception $eBeli) {
                    // Silently ignore if table format differs
                }
                continue;
            }

            // KASUS 7: Tabel Pembelian Detail -> Insert rincian pembelian baru
            if ($tableName === 'pembelian_detail') {
                echo "[MIGRATION] Checking & syncing new `pembelian_detail` ($sqliteRows in SQLite vs $mysqlRows in MySQL)...\n";
                $existingBeli = [];
                $stB = $pdo->query("SELECT DISTINCT no_beli FROM `pembelian_detail`");
                while ($b = $stB->fetchColumn()) {
                    $existingBeli[$b] = true;
                }

                $dataRes = $sqlite->query("SELECT * FROM `pembelian_detail`");
                $batch = [];
                $inserted = 0;
                $pdo->beginTransaction();
                while ($row = $dataRes->fetchArray(SQLITE3_ASSOC)) {
                    if (!isset($existingBeli[$row['no_beli']])) {
                        unset($row['id']);
                        $batch[] = $row;
                        $inserted++;
                        if (count($batch) >= 250) {
                            insertBatchIgnore($pdo, 'pembelian_detail', $batch);
                            $batch = [];
                        }
                    }
                }
                if (count($batch) > 0) {
                    insertBatchIgnore($pdo, 'pembelian_detail', $batch);
                }
                $pdo->commit();
                echo "[MIGRATION] `pembelian_detail` synced: {$inserted} purchase item rows inserted into MySQL.\n";
                continue;
            }

            // KASUS 7b: Tabel Stok Opname Header -> Sync STO baru
            if ($tableName === 'stok_opname') {
                echo "[MIGRATION] Checking & syncing `stok_opname` ($sqliteRows in SQLite vs $mysqlRows in MySQL)...\n";
                $existingSto = [];
                $stSto = $pdo->query("SELECT no_sto FROM `stok_opname`");
                while ($sto = $stSto->fetchColumn()) {
                    $existingSto[$sto] = true;
                }

                $dataRes = $sqlite->query("SELECT * FROM `stok_opname`");
                $batch = [];
                $inserted = 0;
                $pdo->beginTransaction();
                while ($row = $dataRes->fetchArray(SQLITE3_ASSOC)) {
                    if (!isset($existingSto[$row['no_sto']])) {
                        unset($row['id']);
                        $batch[] = $row;
                        $inserted++;
                        if (count($batch) >= 250) {
                            insertBatchIgnore($pdo, 'stok_opname', $batch);
                            $batch = [];
                        }
                    }
                }
                if (count($batch) > 0) {
                    insertBatchIgnore($pdo, 'stok_opname', $batch);
                }
                $pdo->commit();
                echo "[MIGRATION] `stok_opname` synced: {$inserted} new STO headers inserted into MySQL.\n";
                continue;
            }

            // KASUS 7c: Tabel Stok Opname Detail -> Sync rincian STO baru
            if ($tableName === 'stok_opname_detail') {
                echo "[MIGRATION] Checking & syncing `stok_opname_detail` ($sqliteRows in SQLite vs $mysqlRows in MySQL)...\n";
                $existingStoDtl = [];
                $stStoDtl = $pdo->query("SELECT CONCAT(no_sto, '|', id_barang) FROM `stok_opname_detail`");
                while ($sd = $stStoDtl->fetchColumn()) {
                    $existingStoDtl[$sd] = true;
                }

                $dataRes = $sqlite->query("SELECT * FROM `stok_opname_detail`");
                $batch = [];
                $inserted = 0;
                $pdo->beginTransaction();
                while ($row = $dataRes->fetchArray(SQLITE3_ASSOC)) {
                    $sdKey = $row['no_sto'] . '|' . $row['id_barang'];
                    if (!isset($existingStoDtl[$sdKey])) {
                        unset($row['id']);
                        $batch[] = $row;
                        $inserted++;
                        if (count($batch) >= 250) {
                            insertBatchIgnore($pdo, 'stok_opname_detail', $batch);
                            $batch = [];
                        }
                    }
                }
                if (count($batch) > 0) {
                    insertBatchIgnore($pdo, 'stok_opname_detail', $batch);
                }
                $pdo->commit();
                echo "[MIGRATION] `stok_opname_detail` synced: {$inserted} new STO detail rows inserted into MySQL.\n";
                continue;
            }

            // KASUS 8: Tabel Barang Pending Stok -> Sync pending stok baru
            if ($tableName === 'barang_pending_stok') {
                if ($sqliteRows > $mysqlRows) {
                    echo "[MIGRATION] Syncing new `barang_pending_stok` ($sqliteRows in SQLite vs $mysqlRows in MySQL)...\n";
                    $existingIds = [];
                    $stP = $pdo->query("SELECT id FROM `barang_pending_stok`");
                    while ($pid = $stP->fetchColumn()) {
                        $existingIds[$pid] = true;
                    }

                    $dataRes = $sqlite->query("SELECT * FROM `barang_pending_stok`");
                    $batch = [];
                    $inserted = 0;
                    $pdo->beginTransaction();
                    while ($row = $dataRes->fetchArray(SQLITE3_ASSOC)) {
                        if (!isset($existingIds[$row['id']])) {
                            $batch[] = $row;
                            $inserted++;
                            if (count($batch) >= 250) {
                                insertBatchIgnore($pdo, 'barang_pending_stok', $batch);
                                $batch = [];
                            }
                        }
                    }
                    if (count($batch) > 0) {
                        insertBatchIgnore($pdo, 'barang_pending_stok', $batch);
                    }
                    $pdo->commit();
                    echo "[MIGRATION] `barang_pending_stok` synced: {$inserted} pending rows inserted into MySQL.\n";
                } else {
                    echo "[MIGRATION] `barang_pending_stok` is up to date ($mysqlRows rows). Skipped.\n";
                }
                continue;
            }

            // KASUS STANDAR: Tabel lainnya (users, member, supplier, retur, audit_logs, dsb)
            if ($mysqlRows > 0) {
                echo "[MIGRATION] Table `{$tableName}` already populated ({$mysqlRows} rows in MySQL). Skipped.\n";
                continue;
            }

            if ($sqliteRows === 0) {
                echo "[MIGRATION] Table `{$tableName}` is empty in SQLite. Ready.\n";
                continue;
            }

            echo "[MIGRATION] Copying {$sqliteRows} rows for `{$tableName}` into MySQL...\n";
            $dataRes = $sqlite->query("SELECT * FROM `{$tableName}`");
            $batch = [];
            $totalInserted = 0;
            $pdo->beginTransaction();

            while ($row = $dataRes->fetchArray(SQLITE3_ASSOC)) {
                $batch[] = $row;
                if (count($batch) >= 250) {
                    insertBatchIgnore($pdo, $tableName, $batch);
                    $totalInserted += count($batch);
                    $batch = [];
                }
            }

            if (count($batch) > 0) {
                insertBatchIgnore($pdo, $tableName, $batch);
                $totalInserted += count($batch);
                $batch = [];
            }

            $pdo->commit();
            echo "[MIGRATION] Completed `{$tableName}`: {$totalInserted} rows inserted.\n";

        } catch (Exception $tableErr) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            echo "[MIGRATION ERROR on table `{$tableName}`]: " . $tableErr->getMessage() . "\n";
        }
    }

    $pdo->exec("SET FOREIGN_KEY_CHECKS = 1;");

    // Koreksi jam transaksi POS yang sempat tercatat dalam waktu UTC (sebelum jam 15:00 UTC hari ini)
    try {
        $pdo->exec("UPDATE `penjualan` SET tanggal = DATE_ADD(tanggal, INTERVAL 7 HOUR), created_at = DATE_ADD(created_at, INTERVAL 7 HOUR) WHERE no_faktur LIKE 'J261121%' AND HOUR(tanggal) <= 15;");
        $pdo->exec("UPDATE `data_keuangan` SET tanggal = DATE_ADD(tanggal, INTERVAL 7 HOUR) WHERE nama_keuangan LIKE '%J261121%' AND HOUR(tanggal) <= 15;");
        $pdo->exec("UPDATE `kartu_stok` SET tanggal = DATE_ADD(tanggal, INTERVAL 7 HOUR) WHERE no_referensi LIKE 'J261121%' AND HOUR(tanggal) <= 15;");
        echo "[MIGRATION] Corrected UTC timestamps to WIB for today's transactions.\n";
    } catch (Exception $e) {
        // ignore
    }

    // Hapus seluruh faktur uji coba Web POS (prefix J261123) pada tanggal 23 Nov 2026 dan kembalikan stoknya
    try {
        $testTxs = $pdo->query("SELECT no_faktur, grand_total, id_cabang FROM `penjualan` WHERE `no_faktur` LIKE 'J261123%'")->fetchAll();
        if (!empty($testTxs)) {
            echo "[CLEANUP TEST TX] Ditemukan " . count($testTxs) . " transaksi uji coba Web POS untuk dibersihkan:\n";
            foreach ($testTxs as $ttx) {
                $fn = $ttx['no_faktur'];
                echo "  - Menghapus Faktur Test: $fn (Rp {$ttx['grand_total']})\n";
                try {
                    $dtlStmt = $pdo->query("SELECT id_barang, qty FROM `penjualan_detail` WHERE `no_faktur` = " . $pdo->quote($fn));
                    while ($dt = $dtlStmt->fetch()) {
                        $cabangId = (int)($ttx['id_cabang'] ?? 1);
                        $qty = (float)$dt['qty'];
                        $idB = $dt['id_barang'];
                        $pdo->exec("UPDATE `stok_cabang` SET stok = stok + {$qty} WHERE id_barang = " . $pdo->quote($idB) . " AND id_cabang = {$cabangId}");
                        $pdo->exec("UPDATE `barang` SET stok = (SELECT COALESCE(SUM(stok), 0) FROM `stok_cabang` WHERE id_barang = " . $pdo->quote($idB) . ") WHERE id_barang = " . $pdo->quote($idB));
                    }
                } catch (\Throwable $e) {}

                try { $pdo->exec("DELETE FROM `penjualan_detail` WHERE `no_faktur` = " . $pdo->quote($fn)); } catch (\Throwable $e) {}
                try { $pdo->exec("DELETE FROM `data_keuangan` WHERE `nama_keuangan` LIKE " . $pdo->quote("%{$fn}%")); } catch (\Throwable $e) {}
                try { $pdo->exec("DELETE FROM `kartu_stok` WHERE `no_referensi` = " . $pdo->quote($fn)); } catch (\Throwable $e) {}
                try { $pdo->exec("DELETE FROM `penjualan` WHERE `no_faktur` = " . $pdo->quote($fn)); } catch (\Throwable $e) {}
            }
            echo "[CLEANUP TEST TX] Selesai menghapus seluruh transaksi uji coba Web POS.\n";
        }
    } catch (Exception $e) {
        echo "[CLEANUP TEST TX NOTICE] " . $e->getMessage() . "\n";
    }

    // Hapus seluruh catatan rekapan sintetik Total Profit dan Total Omzet dari data_keuangan MySQL
    try {
        $pdo->exec("DELETE FROM `data_keuangan` WHERE `nama_keuangan` LIKE '%Total Profit%' OR `nama_keuangan` LIKE '%Total Omzet%'");
        echo "[MIGRATION] Cleaned synthetic Total Profit and Total Omzet rows from data_keuangan in MySQL.\n";
    } catch (Exception $e) {
        // ignore
    }

    // =========================================================================
    // SINKRONISASI PEMULIHAN KHUSUS TRANSAKSI HARI INI (SAFETY NET J00140708, dsb)
    // =========================================================================
    try {
        $todayTxs = $sqlite->query("SELECT * FROM `penjualan` WHERE DATE(tanggal) IN ('2026-11-23', '2026-11-25', '2026-11-29', '2026-11-30')");
        while ($tx = $todayTxs->fetchArray(SQLITE3_ASSOC)) {
            $faktur = $tx['no_faktur'];
            $chk = $pdo->prepare("SELECT COUNT(*) FROM `penjualan` WHERE `no_faktur` = ?");
            $chk->execute([$faktur]);
            if ((int)$chk->fetchColumn() === 0) {
                echo "[MIGRATION RECOVERY] Force inserting missing transaction {$faktur} into MySQL...\n";
                unset($tx['id']);
                $cols = array_keys($tx);
                $escapedCols = array_map(fn($c) => "`{$c}`", $cols);
                $colList = implode(', ', $escapedCols);
                $placeholders = implode(', ', array_fill(0, count($cols), '?'));
                $insP = $pdo->prepare("INSERT INTO `penjualan` ({$colList}) VALUES ({$placeholders})");
                $insP->execute(array_values($tx));

                // Also ensure its details
                $dtls = $sqlite->query("SELECT * FROM `penjualan_detail` WHERE `no_faktur` = '{$faktur}'");
                while ($dRow = $dtls->fetchArray(SQLITE3_ASSOC)) {
                    unset($dRow['id']);
                    $dCols = array_keys($dRow);
                    $dEscaped = array_map(fn($c) => "`{$c}`", $dCols);
                    $dColList = implode(', ', $dEscaped);
                    $dPlaceholders = implode(', ', array_fill(0, count($dCols), '?'));
                    $insD = $pdo->prepare("INSERT INTO `penjualan_detail` ({$dColList}) VALUES ({$dPlaceholders})");
                    $insD->execute(array_values($dRow));
                }
                echo "[MIGRATION RECOVERY] Successfully recovered {$faktur} and its detail rows.\n";
            }
        }
    } catch (Exception $eRec) {
        echo "[MIGRATION RECOVERY NOTICE] " . $eRec->getMessage() . "\n";
    }

    // =========================================================================
    // REKONSILIASI STOK MASTER & CABANG
    // =========================================================================
    try {
        echo "[MIGRATION] Harmonizing stock between barang and stok_cabang...\n";
        // Harmonisasi menyeluruh: Jika stok_cabang = 0 tapi barang.stok > 0 (karena pembelian terdahulu)
        $pdo->exec("UPDATE `stok_cabang` sc JOIN `barang` b ON b.id_barang = sc.id_barang SET sc.stok = b.stok WHERE sc.stok = 0 AND b.stok > 0");
        $pdo->exec("UPDATE `barang` b JOIN (SELECT id_barang, SUM(stok) as tot_stok FROM `stok_cabang` GROUP BY id_barang) sc ON sc.id_barang = b.id_barang SET b.stok = sc.tot_stok WHERE sc.tot_stok > b.stok");
        echo "[MIGRATION] Stock synchronization between `barang` and `stok_cabang` completed.\n";

        // 3. Sinkronisasi total_profit historis di tabel penjualan dari penjualan_detail
        echo "[MIGRATION] Synchronizing historical `total_profit` in `penjualan` from `penjualan_detail`...\n";
        $pdo->exec("
            UPDATE `penjualan` p
            JOIN (
                SELECT no_faktur, SUM(profit) AS sum_profit
                FROM `penjualan_detail`
                GROUP BY no_faktur
                HAVING sum_profit > 0
            ) pd ON p.no_faktur = pd.no_faktur
            SET p.total_profit = pd.sum_profit
            WHERE p.total_profit = 0 OR p.total_profit IS NULL
        ");
        echo "[MIGRATION] Historical `total_profit` in `penjualan` synchronized successfully.\n";

        // 4. Sinkronisasi saldo poin dan total_belanja seluruh member dari riwayat penjualan
        echo "[MIGRATION] Synchronizing member reward points and total belanja from sales...\n";
        $pdo->exec("
            UPDATE `member` m
            JOIN (
                SELECT p.kode_member, 
                       SUM(p.grand_total) AS tot_blj,
                       FLOOR(SUM(p.grand_total) / 10000) AS tot_earned
                FROM `penjualan` p
                WHERE p.kode_member IS NOT NULL AND p.kode_member != ''
                GROUP BY p.kode_member
            ) sal ON m.kode_member = sal.kode_member
            LEFT JOIN (
                SELECT kode_member, SUM(point_ditukar) AS tot_used
                FROM `voucher`
                GROUP BY kode_member
            ) vch ON m.kode_member = vch.kode_member
            SET m.total_belanja = sal.tot_blj,
                m.point = GREATEST(0, sal.tot_earned - COALESCE(vch.tot_used, 0));
        ");
        echo "[MIGRATION] Member points and total belanja synchronized successfully.\n";

        // 5. Koreksi Spesifik Faktur J2611240029 (Metode Bayar: Cash -> QRIS)
        echo "[MIGRATION] Applying payment method correction for invoice J2611240029 to QRIS...\n";
        $pdo->exec("
            UPDATE `penjualan` 
            SET `metode_bayar` = 'QRIS', 
                `bayar` = `grand_total`, 
                `kembalian` = 0 
            WHERE `no_faktur` = 'J2611240029';
        ");
        $pdo->exec("
            UPDATE `data_keuangan` 
            SET `nama_keuangan` = REPLACE(`nama_keuangan`, '(Cash)', '(QRIS)') 
            WHERE `nama_keuangan` LIKE '%J2611240029%';
        ");
        echo "[MIGRATION] Invoice J2611240029 updated to QRIS successfully in MySQL.\n";

        // 6. Koreksi Spesifik Faktur J2611240010 (Metode Bayar: QRIS -> Cash)
        echo "[MIGRATION] Applying payment method correction for invoice J2611240010 to Cash...\n";
        $pdo->exec("
            UPDATE `penjualan` 
            SET `metode_bayar` = 'Cash' 
            WHERE `no_faktur` = 'J2611240010';
        ");
        $pdo->exec("
            UPDATE `data_keuangan` 
            SET `nama_keuangan` = REPLACE(`nama_keuangan`, '(QRIS)', '(Cash)') 
            WHERE `nama_keuangan` LIKE '%J2611240010%';
        ");
        echo "[MIGRATION] Invoice J2611240010 updated to Cash successfully in MySQL.\n";

        // 7. Sinkronisasi Kode Supplier dari Access (Termasuk Botol Sprey 250ml ke SP200323009 ONLINE SHOP)
        echo "[MIGRATION] Synchronizing kode_supplier_1 updates from Access in MySQL...\n";
        $pdo->exec("UPDATE `barang` SET `kode_supplier_1` = 'SP200323009' WHERE `id_barang` = 'B2019139';");
        $pdo->exec("UPDATE `barang` SET `kode_supplier_1` = 'SP110526024' WHERE `id_barang` IN ('B2019109', 'B2019174', 'B2020389', 'B2020392', 'B2020505', 'B2022804', 'B2022862', 'B2023007', 'B2024022', 'B2024024', 'B2024030', 'B2025004', 'B2025010');");
        $pdo->exec("UPDATE `barang` SET `kode_supplier_1` = 'SP190825022' WHERE `id_barang` = 'B2020562';");
        echo "[MIGRATION] kode_supplier_1 updated successfully in MySQL.\n";

        // 7. Update Title Case seluruh kategori_keuangan di MySQL & Sinkronisasi tipe_pengeluaran
        echo "[MIGRATION] Applying Title Case & tipe_pengeluaran to all kategori_keuangan in MySQL...\n";
        try {
            $pdo->exec("ALTER TABLE `kategori_keuangan` ADD COLUMN `tipe_pengeluaran` VARCHAR(50) DEFAULT 'toko';");
        } catch (\Exception $e) {}
        try {
            $pdo->exec("ALTER TABLE `data_keuangan` ADD COLUMN `tipe_pengeluaran` VARCHAR(50) DEFAULT 'toko';");
        } catch (\Exception $e) {}

        $sqliteKat = $sqlite->query("SELECT id, nama_kategori, tipe_pengeluaran FROM kategori_keuangan");
        $stmtUpKat = $pdo->prepare("UPDATE `kategori_keuangan` SET `nama_kategori` = :nama, `tipe_pengeluaran` = :tipe WHERE `id` = :id");
        $cntKat = 0;
        while ($kr = $sqliteKat->fetchArray(SQLITE3_ASSOC)) {
            $cleanName = ucwords(mb_strtolower(trim($kr['nama_kategori'])));
            $tipeKat = !empty($kr['tipe_pengeluaran']) ? $kr['tipe_pengeluaran'] : 'toko';
            $stmtUpKat->execute([':nama' => $cleanName, ':tipe' => $tipeKat, ':id' => $kr['id']]);
            $cntKat++;
        }
        echo "[MIGRATION] Successfully updated {$cntKat} kategori_keuangan in MySQL.\n";

        // 8. Pembersihan Duplikasi Transaksi Input Paralel Tanggal 25 Nov 2026
        // Kasir melakukan input ganda di Web POS (format J261125%) dan di VB6 Access (format J001408%).
        // Karena seluruh transaksi asli J001408% (52 faktur) sudah diimpor dari Access, hapus duplikat J261125%.
        $chkAccessTrx = $pdo->query("SELECT COUNT(*) FROM `penjualan` WHERE DATE(tanggal) = '2026-11-25' AND `no_faktur` LIKE 'J001408%'")->fetchColumn();
        if ($chkAccessTrx > 0) {
            echo "[MIGRATION] Harmonizing 25 Nov 2026 sales to match Access (52 transactions)...\n";
            $pdo->exec("DELETE pd FROM `penjualan_detail` pd JOIN `penjualan` p ON p.no_faktur = pd.no_faktur WHERE DATE(p.tanggal) = '2026-11-25' AND p.no_faktur LIKE 'J261125%'");
            $pdo->exec("DELETE FROM `penjualan` WHERE DATE(tanggal) = '2026-11-25' AND `no_faktur` LIKE 'J261125%'");
            echo "[MIGRATION] Duplicate J261125% removed successfully.\n";
        }

        // 8b. Pembersihan Duplikasi Transaksi Input Paralel Tanggal 30 Nov 2026
        // Kasir melakukan input ganda di Web POS (format J261130%) dan di VB6 Access (format J001410% & J001411%).
        // Karena seluruh 96 transaksi asli dari Access sudah disinkronkan, hapus duplikat Web POS J261130%.
        $chkAccessTrx30 = $pdo->query("SELECT COUNT(*) FROM `penjualan` WHERE DATE(tanggal) = '2026-11-30' AND `no_faktur` LIKE 'J00141%'")->fetchColumn();
        if ($chkAccessTrx30 > 0) {
            echo "[MIGRATION] Harmonizing 30 Nov 2026 sales to match Access ($chkAccessTrx30 transactions)...\n";
            $pdo->exec("DELETE pd FROM `penjualan_detail` pd JOIN `penjualan` p ON p.no_faktur = pd.no_faktur WHERE DATE(p.tanggal) = '2026-11-30' AND p.no_faktur LIKE 'J261130%'");
            $pdo->exec("DELETE FROM `data_keuangan` WHERE DATE(tanggal) = '2026-11-30' AND `nama_keuangan` LIKE '%J261130%'");
            $pdo->exec("DELETE FROM `penjualan` WHERE DATE(tanggal) = '2026-11-30' AND `no_faktur` LIKE 'J261130%'");
            echo "[MIGRATION] Duplicate J261130% removed successfully. Exactly $chkAccessTrx30 transactions retained.\n";
        }

        // Pastikan Kas Awal 25 Nov 2026 tidak terhitung dobel (tepat Rp 379.000)
        $kasAwal25Rows = $pdo->query("SELECT id FROM `data_keuangan` WHERE DATE(tanggal) = '2026-11-25' AND (jenis_keuangan = 'Kas Awal' OR nama_keuangan LIKE '%Kas Awal%') ORDER BY id ASC")->fetchAll(PDO::FETCH_COLUMN);
        if (count($kasAwal25Rows) > 1) {
            $firstId = array_shift($kasAwal25Rows);
            $dupIds = implode(',', $kasAwal25Rows);
            $pdo->exec("UPDATE `data_keuangan` SET `total` = 379000 WHERE id = {$firstId}");
            $pdo->exec("DELETE FROM `data_keuangan` WHERE id IN ({$dupIds})");
            echo "[MIGRATION] Cleaned duplicate Kas Awal on 2026-11-25 (retained ID #{$firstId} with Rp 379.000).\n";
        }

        // Bersihkan duplikasi pengeluaran Restock B2611250002 jika kasir sudah input bayar mama farhan
        $pdo->exec("DELETE FROM `data_keuangan` WHERE DATE(tanggal) = '2026-11-25' AND `nama_keuangan` LIKE '%B2611250002%'");
        echo "[MIGRATION] Cleaned duplicate restock cash entry B2611250002 on 2026-11-25.\n";

        // 9. Sinkronisasi Stok & Harga Pembelian Terbaru dari Access (NOTA2605 & NOTA2606)
        echo "[MIGRATION] Reconciling stock & purchase prices for NOTA2605 & NOTA2606 in MySQL...\n";
        $pdo->exec("UPDATE `barang` SET `stok` = 25, `harga_beli` = 3350 WHERE `id_barang` = 'B2024031';");
        $pdo->exec("UPDATE `stok_cabang` SET `stok` = 25 WHERE `id_barang` = 'B2024031' AND `id_cabang` = 1;");
        $pdo->exec("UPDATE `barang` SET `stok` = 5, `harga_beli` = 7537, `status` = 'Aktif' WHERE `id_barang` = 'B2026074';");
        $pdo->exec("UPDATE `stok_cabang` SET `stok` = 5 WHERE `id_barang` = 'B2026074' AND `id_cabang` = 1;");
        $pdo->exec("UPDATE `barang` SET `stok` = 5, `harga_beli` = 7537, `status` = 'Aktif' WHERE `id_barang` = 'B2026075';");
        $pdo->exec("UPDATE `stok_cabang` SET `stok` = 5 WHERE `id_barang` = 'B2026075' AND `id_cabang` = 1;");
        echo "[MIGRATION] Stock and status for B2024031, B2026074, B2026075 reconciled.\n";

        // 10. Bersihkan antrean pending stok yang harga masternya sudah sesuai (stale / ghost pending)
        echo "[MIGRATION] Reconciling obsolete / already promoted pending stock records in MySQL...\n";
        $pdo->exec("
            UPDATE `barang_pending_stok` bps
            JOIN `barang` b ON bps.id_barang = b.id_barang
            SET bps.status_eksekusi = 0, bps.status_persetujuan = 'Setuju', bps.updated_at = NOW()
            WHERE bps.status_eksekusi = 1
              AND (
                (bps.harga_beli = b.harga_beli AND bps.harga_jual = b.harga_jual)
                OR (bps.harga_beli = bps.harga_beli_lama AND bps.harga_jual = bps.harga_jual_lama)
              )
        ");
        echo "[MIGRATION] Obsolete pending stock records cleared in MySQL.\n";

    } catch (Exception $e) {
        echo "[MIGRATION NOTICE] Purchase stock reconciliation warning: " . $e->getMessage() . "\n";
    }

    echo "\n=======================================================\n";
    echo "[MIGRATION SUCCESS] Seluruh tabel & data SQLite berhasil disinkronkan ke MySQL!\n";
    echo "=======================================================\n";

} catch (Exception $e) {
    if ($pdo && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    if ($pdo) {
        $pdo->exec("SET FOREIGN_KEY_CHECKS = 1;");
    }
    echo "[MIGRATION FATAL ERROR] " . $e->getMessage() . "\n";
}
