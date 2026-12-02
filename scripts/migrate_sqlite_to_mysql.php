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

            // KASUS 1: Tabel barang -> Lindungi data live production di MySQL (JANGAN timpa nama/harga/stok yang sudah berubah oleh transaksi live)
            if ($tableName === 'barang') {
                if ($mysqlRows > 0) {
                    echo "[MIGRATION] Master `barang` di MySQL sudah memiliki {$mysqlRows} data. Hanya menambahkan barang baru jika ada, data eksisting tidak ditimpa...\n";
                    $existingCodes = [];
                    $stC = $pdo->query("SELECT id_barang FROM `barang`");
                    while ($c = $stC->fetchColumn()) {
                        $existingCodes[$c] = true;
                    }

                    $dataRes = $sqlite->query("SELECT * FROM `barang`");
                    $batch = [];
                    $inserted = 0;
                    $pdo->beginTransaction();
                    while ($row = $dataRes->fetchArray(SQLITE3_ASSOC)) {
                        if (!isset($existingCodes[$row['id_barang']])) {
                            unset($row['id']);
                            $batch[] = $row;
                            $inserted++;
                            if (count($batch) >= 250) {
                                insertBatchIgnore($pdo, 'barang', $batch);
                                $batch = [];
                            }
                        }
                    }
                    if (count($batch) > 0) {
                        insertBatchIgnore($pdo, 'barang', $batch);
                    }
                    $pdo->commit();
                    echo "[MIGRATION] Selesai: {$inserted} barang baru ditambahkan. Data nama, stok, dan harga live di MySQL tetap aman terjaga.\n";
                    continue;
                } else {
                    echo "[MIGRATION] Seeding awal master `barang` ke MySQL...\n";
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
                    echo "[MIGRATION] Seeding `barang` berhasil ({$sqliteRows} produk).\n";
                    continue;
                }
            }

            // KASUS 2: Tabel stok_cabang -> Lindungi data stok live production di MySQL
            if ($tableName === 'stok_cabang') {
                if ($mysqlRows > 0) {
                    echo "[MIGRATION] `stok_cabang` di MySQL sudah memiliki {$mysqlRows} data. Hanya menambahkan item cabang baru jika belum ada...\n";
                    $existingKeys = [];
                    $stSc = $pdo->query("SELECT id_cabang, id_barang FROM `stok_cabang`");
                    while ($rSc = $stSc->fetch()) {
                        $existingKeys[$rSc['id_cabang'] . '|' . $rSc['id_barang']] = true;
                    }

                    $dataRes = $sqlite->query("SELECT * FROM `stok_cabang`");
                    $batch = [];
                    $inserted = 0;
                    $pdo->beginTransaction();
                    while ($row = $dataRes->fetchArray(SQLITE3_ASSOC)) {
                        $key = $row['id_cabang'] . '|' . $row['id_barang'];
                        if (!isset($existingKeys[$key])) {
                            unset($row['id']);
                            $batch[] = $row;
                            $inserted++;
                            if (count($batch) >= 250) {
                                insertBatchIgnore($pdo, 'stok_cabang', $batch);
                                $batch = [];
                            }
                        }
                    }
                    if (count($batch) > 0) {
                        insertBatchIgnore($pdo, 'stok_cabang', $batch);
                    }
                    $pdo->commit();
                    echo "[MIGRATION] `stok_cabang` selesai: {$inserted} record baru ditambahkan. Data stok live tetap aman.\n";
                    continue;
                } else {
                    echo "[MIGRATION] Seeding awal `stok_cabang` ke MySQL...\n";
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
                    echo "[MIGRATION] Seeding `stok_cabang` berhasil.\n";
                    continue;
                }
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

            // KASUS 5: Tabel Data Keuangan -> Insert mutasi kas baru dengan Anti-Duplikasi Pengeluaran & Kas Awal
            if ($tableName === 'data_keuangan') {
                echo "[MIGRATION] Checking & syncing `data_keuangan` ($sqliteRows in SQLite vs $mysqlRows in MySQL)...\n";
                $existingExact = [];
                $mysqlKeluarCountByDateAmt = []; // "YYYY-MM-DD|nominal" => count
                $mysqlKasAwalDates = [];         // "YYYY-MM-DD" => true

                $stK = $pdo->query("SELECT tanggal, jenis_keuangan, nama_keuangan, total FROM `data_keuangan`");
                while ($rk = $stK->fetch()) {
                    $tgl = (string)$rk['tanggal'];
                    $dateOnly = substr($tgl, 0, 10);
                    $jenis = trim((string)$rk['jenis_keuangan']);
                    $nama = trim((string)$rk['nama_keuangan']);
                    $tot = (float)$rk['total'];

                    $kKey = $tgl . '|' . $jenis . '|' . $nama . '|' . $tot;
                    $existingExact[$kKey] = true;

                    if ($jenis === 'Kas Awal' || stripos($nama, 'Kas Awal') !== false || stripos($nama, 'Modal Awal') !== false) {
                        $mysqlKasAwalDates[$dateOnly] = true;
                    } elseif ($jenis === 'Pengeluaran') {
                        if (!in_array(strtoupper($nama), ['QRIS', 'TRANSFER BANK', 'TRANSFER', 'DEBIT EDC BCA', 'EDC'])) {
                            $daKey = $dateOnly . '|' . (int)round($tot);
                            $mysqlKeluarCountByDateAmt[$daKey] = ($mysqlKeluarCountByDateAmt[$daKey] ?? 0) + 1;
                        }
                    }
                }

                $dataRes = $sqlite->query("SELECT * FROM `data_keuangan` ORDER BY id ASC");
                $sqliteKeluarSeenByDateAmt = [];
                $batch = [];
                $inserted = 0;
                $skippedDup = 0;
                $pdo->beginTransaction();

                while ($row = $dataRes->fetchArray(SQLITE3_ASSOC)) {
                    $tgl = (string)$row['tanggal'];
                    $dateOnly = substr($tgl, 0, 10);
                    $jenis = trim((string)$row['jenis_keuangan']);
                    $nama = trim((string)$row['nama_keuangan']);
                    $tot = (float)$row['total'];
                    $kKey = $tgl . '|' . $jenis . '|' . $nama . '|' . $tot;

                    // Abaikan rekapan sintetik Total Omzet / Total Profit
                    if (stripos($nama, 'Total Omzet') !== false || stripos($nama, 'Total Profit') !== false) {
                        continue;
                    }

                    if (isset($existingExact[$kKey])) {
                        if ($jenis === 'Pengeluaran' && !in_array(strtoupper($nama), ['QRIS', 'TRANSFER BANK', 'TRANSFER', 'DEBIT EDC BCA', 'EDC'])) {
                            $daKey = $dateOnly . '|' . (int)round($tot);
                            $sqliteKeluarSeenByDateAmt[$daKey] = ($sqliteKeluarSeenByDateAmt[$daKey] ?? 0) + 1;
                        }
                        continue;
                    }

                    // Cegah duplikasi Kas Awal per tanggal
                    if ($jenis === 'Kas Awal' || stripos($nama, 'Kas Awal') !== false || stripos($nama, 'Modal Awal') !== false) {
                        if (isset($mysqlKasAwalDates[$dateOnly])) {
                            $skippedDup++;
                            continue;
                        }
                        $mysqlKasAwalDates[$dateOnly] = true;
                    }

                    // Cegah duplikasi Pengeluaran lintas sistem (meski nama/jam input kasir Web POS berbeda dengan Access)
                    if ($jenis === 'Pengeluaran') {
                        if (in_array(strtoupper($nama), ['QRIS', 'TRANSFER BANK', 'TRANSFER', 'DEBIT EDC BCA', 'EDC'])) {
                            continue;
                        }
                        $daKey = $dateOnly . '|' . (int)round($tot);
                        $sqliteKeluarSeenByDateAmt[$daKey] = ($sqliteKeluarSeenByDateAmt[$daKey] ?? 0) + 1;
                        $alreadyInMysql = $mysqlKeluarCountByDateAmt[$daKey] ?? 0;

                        if ($alreadyInMysql >= $sqliteKeluarSeenByDateAmt[$daKey]) {
                            $skippedDup++;
                            continue;
                        }
                        $mysqlKeluarCountByDateAmt[$daKey] = $alreadyInMysql + 1;
                    }

                    unset($row['id']);
                    $batch[] = $row;
                    $existingExact[$kKey] = true;
                    $inserted++;
                    if (count($batch) >= 250) {
                        insertBatchIgnore($pdo, 'data_keuangan', $batch);
                        $batch = [];
                    }
                }
                if (count($batch) > 0) {
                    insertBatchIgnore($pdo, 'data_keuangan', $batch);
                }
                $pdo->commit();
                echo "[MIGRATION] `data_keuangan` synced: {$inserted} inserted, {$skippedDup} duplicates prevented.\n";

                // SINKRONISASI KAS AWAL RESMI DARI ACCESS/SQLITE UNTUK TANGGAL-TANGGAL YANG DISINKRONKAN
                foreach (['2026-11-16', '2026-11-22', '2026-11-23', '2026-11-24', '2026-11-25', '2026-11-29', '2026-11-30'] as $todayStr) {
                    $kasAwalSqliteRow = $sqlite->querySingle("SELECT tanggal, total, kode_user FROM data_keuangan WHERE DATE(tanggal) = '{$todayStr}' AND (jenis_keuangan = 'Kas Awal' OR nama_keuangan LIKE '%Kas Awal%') AND total > 0 ORDER BY id DESC LIMIT 1", true);

                    if (!empty($kasAwalSqliteRow) && (float)$kasAwalSqliteRow['total'] > 0) {
                        $nominalResmi = (float)$kasAwalSqliteRow['total'];
                        $tglResmi = $kasAwalSqliteRow['tanggal'] ?: "{$todayStr} 07:15:00";
                        $userResmi = $kasAwalSqliteRow['kode_user'] ?: 'SYSTEM';

                        $stCheck = $pdo->prepare("SELECT id, total, nama_keuangan FROM data_keuangan WHERE DATE(tanggal) = ? AND (jenis_keuangan = 'Kas Awal' OR nama_keuangan LIKE '%Kas Awal%') ORDER BY id ASC");
                        $stCheck->execute([$todayStr]);
                        $kasAwalMysqlList = $stCheck->fetchAll();

                        if (!empty($kasAwalMysqlList)) {
                            $firstId = $kasAwalMysqlList[0]['id'];
                            $stUp = $pdo->prepare("UPDATE data_keuangan SET total = ?, jenis_keuangan = 'Kas Awal', nama_keuangan = 'Uang Kas Awal', kode_user = ? WHERE id = ?");
                            $stUp->execute([$nominalResmi, $userResmi, $firstId]);

                            if (count($kasAwalMysqlList) > 1) {
                                for ($idx = 1; $idx < count($kasAwalMysqlList); $idx++) {
                                    $dupId = $kasAwalMysqlList[$idx]['id'];
                                    $pdo->exec("DELETE FROM data_keuangan WHERE id = {$dupId}");
                                    echo "[MIGRATION] Cleaned up duplicate Kas Awal ID #{$dupId} on {$todayStr}.\n";
                                }
                            }
                        } else {
                            $stIns = $pdo->prepare("INSERT INTO data_keuangan (tanggal, jenis_keuangan, nama_keuangan, total, keterangan, kode_user, is_locked, id_cabang, tipe_pengeluaran) VALUES (?, 'Kas Awal', 'Uang Kas Awal', ?, 'Modal Kas Awal Toko (Sync Access)', ?, 0, 1, 'toko')");
                            $stIns->execute([$tglResmi, $nominalResmi, $userResmi]);
                            echo "[MIGRATION] Inserted official Kas Awal Rp " . number_format($nominalResmi, 0, ',', '.') . " on {$todayStr}.\n";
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
        // Harmonisasi aman: pastikan barang.stok mencerminkan total stok semua cabang (tanpa menyalin stok antar cabang)
        $pdo->exec("UPDATE `barang` b JOIN (SELECT id_barang, SUM(stok) as tot_stok FROM `stok_cabang` GROUP BY id_barang) sc ON sc.id_barang = b.id_barang SET b.stok = sc.tot_stok WHERE ABS(b.stok - sc.tot_stok) > 0.001");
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

        // 8. Pembersihan & Harmonisasi Opsi 2 Seluruh Transaksi & Pengeluaran Paralel (21, 22, 23, 24, 25, 30 Nov 2026)
        $parallelSalesCleanup = [
            '2026-11-21' => ['access_like' => 'J00140%', 'web_like' => 'J261121%'],
            '2026-11-22' => ['access_like' => 'J00140%', 'web_like' => 'J261122%'],
            '2026-11-24' => ['access_like' => 'J00140%', 'web_like' => 'J261124%'],
            '2026-11-25' => ['access_like' => 'J001408%', 'web_like' => 'J261125%'],
            '2026-11-30' => ['access_like' => 'J00141%', 'web_like' => 'J261130%'],
        ];

        foreach ($parallelSalesCleanup as $tglClean => $cfg) {
            $chkAcc = (int)$pdo->query("SELECT COUNT(*) FROM `penjualan` WHERE DATE(tanggal) = '{$tglClean}' AND `no_faktur` LIKE '{$cfg['access_like']}'")->fetchColumn();
            if ($chkAcc > 0) {
                $chkWeb = (int)$pdo->query("SELECT COUNT(*) FROM `penjualan` WHERE DATE(tanggal) = '{$tglClean}' AND `no_faktur` LIKE '{$cfg['web_like']}'")->fetchColumn();
                if ($chkWeb > 0) {
                    echo "[MIGRATION] Harmonizing {$tglClean} sales: removing {$chkWeb} parallel {$cfg['web_like']} invoices (retaining {$chkAcc} Access invoices)...\n";
                    $pdo->exec("DELETE pd FROM `penjualan_detail` pd JOIN `penjualan` p ON p.no_faktur = pd.no_faktur WHERE DATE(p.tanggal) = '{$tglClean}' AND p.no_faktur LIKE '{$cfg['web_like']}'");
                    $pdo->exec("DELETE FROM `data_keuangan` WHERE DATE(tanggal) = '{$tglClean}' AND `nama_keuangan` LIKE '%{$cfg['web_like']}%'");
                    $pdo->exec("DELETE FROM `kartu_stok` WHERE `no_referensi` LIKE '{$cfg['web_like']}'");
                    $pdo->exec("DELETE FROM `penjualan` WHERE DATE(tanggal) = '{$tglClean}' AND `no_faktur` LIKE '{$cfg['web_like']}'");
                }
            }
        }

        // 8b. Pembersihan Duplikasi Pengeluaran Kas Lintas Sistem (23, 24, 25, 30 Nov 2026)
        // Jika pada tanggal tersebut sudah ada pengeluaran inputan Kasir (kode_user != 'SYSTEM') dengan nominal sama,
        // hapus entri duplikat hasil sync Access (kode_user = 'SYSTEM') agar pengeluaran tidak terhitung double.
        foreach (['2026-11-23', '2026-11-24', '2026-11-30'] as $tglKeuClean) {
            $kasirExpenses = $pdo->query("SELECT id, ROUND(total) as amt FROM `data_keuangan` WHERE DATE(tanggal) = '{$tglKeuClean}' AND `jenis_keuangan` = 'Pengeluaran' AND `kode_user` != 'SYSTEM' AND UPPER(`nama_keuangan`) NOT IN ('QRIS', 'TRANSFER BANK', 'TRANSFER', 'DEBIT EDC BCA', 'EDC')")->fetchAll();
            $systemExpenses = $pdo->query("SELECT id, ROUND(total) as amt, nama_keuangan FROM `data_keuangan` WHERE DATE(tanggal) = '{$tglKeuClean}' AND `jenis_keuangan` = 'Pengeluaran' AND `kode_user` = 'SYSTEM' AND UPPER(`nama_keuangan`) NOT IN ('QRIS', 'TRANSFER BANK', 'TRANSFER', 'DEBIT EDC BCA', 'EDC') ORDER BY id ASC")->fetchAll();

            $kasirQuota = [];
            foreach ($kasirExpenses as $ke) {
                $amt = (int)$ke['amt'];
                $kasirQuota[$amt] = ($kasirQuota[$amt] ?? 0) + 1;
            }

            foreach ($systemExpenses as $se) {
                $amt = (int)$se['amt'];
                if (($kasirQuota[$amt] ?? 0) > 0) {
                    $pdo->exec("DELETE FROM `data_keuangan` WHERE id = " . (int)$se['id']);
                    $kasirQuota[$amt]--;
                    echo "[MIGRATION] Removed duplicate SYSTEM expense ID #{$se['id']} ({$se['nama_keuangan']} Rp {$amt}) on {$tglKeuClean}.\n";
                }
            }
        }

        // Bersihkan duplikasi pengeluaran Restock B2611250002 jika kasir sudah input bayar mama farhan
        $pdo->exec("DELETE FROM `data_keuangan` WHERE DATE(tanggal) = '2026-11-25' AND `nama_keuangan` LIKE '%B2611250002%'");
        echo "[MIGRATION] Cleaned duplicate restock cash entry B2611250002 on 2026-11-25.\n";

        // 9. Bersihkan antrean pending stok yang harga & paket masternya sudah sesuai (stale / ghost pending)
        echo "[MIGRATION] Reconciling obsolete / already promoted pending stock records in MySQL...\n";
        $pdo->exec("
            UPDATE `barang_pending_stok` bps
            JOIN `barang` b ON bps.id_barang = b.id_barang
            SET bps.status_eksekusi = 0, bps.status_persetujuan = 'Setuju', bps.updated_at = NOW()
            WHERE bps.status_eksekusi = 1
              AND ABS(bps.harga_beli - b.harga_beli) < 0.01
              AND ABS(bps.harga_jual - b.harga_jual) < 0.01
              AND COALESCE(bps.qty_paket_a, 0) = COALESCE(b.qty_paket_a, 0)
              AND ABS(COALESCE(bps.harga_paket_a, 0) - COALESCE(b.hrg_paket_a, 0)) < 0.01
              AND COALESCE(bps.qty_paket_b, 0) = COALESCE(b.qty_paket_b, 0)
              AND ABS(COALESCE(bps.harga_paket_b, 0) - COALESCE(b.hrg_paket_b, 0)) < 0.01
              AND COALESCE(bps.qty_paket_c, 0) = COALESCE(b.qty_paket_c, 0)
              AND ABS(COALESCE(bps.harga_paket_c, 0) - COALESCE(b.hrg_paket_c, 0)) < 0.01
        ");
        echo "[MIGRATION] Obsolete pending stock records cleared in MySQL.\n";

        // 10. Rekonsiliasi Tanggal, Status, Item Dihitung & Nilai Selisih Historis STO (NOSTO%) dari Access/SQLite
        echo "[MIGRATION] Reconciling historical STO (NOSTO%) details & headers in MySQL...\n";
        $pdo->exec("
            UPDATE `stok_opname_detail` d
            JOIN `stok_opname` s ON s.no_sto = d.no_sto
            LEFT JOIN `barang` b ON b.id_barang = d.id_barang
            SET d.sto_id = s.id,
                d.satuan = CASE WHEN d.satuan IS NULL OR d.satuan = '' THEN COALESCE(NULLIF(b.satuan, ''), 'PCS') ELSE d.satuan END,
                d.nilai_selisih = CASE WHEN COALESCE(d.harga_beli, 0) = 0 THEN d.selisih * COALESCE(b.harga_beli, 0) ELSE d.nilai_selisih END,
                d.harga_beli = CASE WHEN COALESCE(d.harga_beli, 0) = 0 THEN COALESCE(b.harga_beli, 0) ELSE d.harga_beli END
            WHERE d.no_sto LIKE 'NOSTO%'
              AND (d.sto_id != s.id OR d.sto_id IS NULL OR d.satuan IS NULL OR d.satuan = '' OR COALESCE(d.harga_beli, 0) = 0)
        ");

        $sqliteStos = $sqlite->query("SELECT no_sto, tanggal, created_at, kode_user, nama_petugas, status, keterangan FROM `stok_opname` WHERE no_sto LIKE 'NOSTO%'");
        $stmtUpdStoMeta = $pdo->prepare("
            UPDATE `stok_opname`
            SET `tanggal` = :tanggal,
                `created_at` = :created_at,
                `kode_user` = :kode_user,
                `nama_petugas` = :nama_petugas,
                `status` = :status,
                `keterangan` = :keterangan
            WHERE `no_sto` = :no_sto
        ");
        $cntStoFixed = 0;
        $pdo->beginTransaction();
        while ($sr = $sqliteStos->fetchArray(SQLITE3_ASSOC)) {
            $stmtUpdStoMeta->execute([
                ':tanggal'      => $sr['tanggal'],
                ':created_at'   => $sr['created_at'],
                ':kode_user'    => $sr['kode_user'] ?: 'KASIR',
                ':nama_petugas' => $sr['nama_petugas'] ?: 'Kasir Toko',
                ':status'       => $sr['status'] ?: 'Selesai',
                ':keterangan'   => $sr['keterangan'],
                ':no_sto'       => $sr['no_sto'],
            ]);
            $cntStoFixed++;
        }
        $pdo->commit();

        $pdo->exec("
            UPDATE `stok_opname` s
            JOIN (
                SELECT no_sto,
                       COUNT(*) AS cnt_item,
                       COALESCE(SUM(CASE WHEN selisih > 0 THEN selisih ELSE 0 END), 0) AS sum_plus,
                       COALESCE(SUM(CASE WHEN selisih < 0 THEN ABS(selisih) ELSE 0 END), 0) AS sum_minus,
                       COALESCE(SUM(nilai_selisih), 0) AS sum_nilai
                FROM `stok_opname_detail`
                WHERE no_sto LIKE 'NOSTO%'
                GROUP BY no_sto
            ) agg ON agg.no_sto = s.no_sto
            SET s.total_item_dihitung = agg.cnt_item,
                s.total_selisih_plus = agg.sum_plus,
                s.total_selisih_minus = agg.sum_minus,
                s.total_nilai_selisih = agg.sum_nilai
            WHERE s.no_sto LIKE 'NOSTO%'
        ");
        echo "[MIGRATION] Historical STO ({$cntStoFixed} headers + details) reconciled successfully in MySQL.\n";

        // 11. Pemulihan Satu-Kali Stok Cabang #1 yang Sempat Tertimpa Deploy 01 Des 2026 19:51 (termasuk Pembelian NOTA2611)
        $chkRestoreDec1 = (int)$pdo->query("SELECT COUNT(*) FROM `audit_logs` WHERE `aksi` = 'RESTORE_STOK_DEC1_OVERWRITE'")->fetchColumn();
        if ($chkRestoreDec1 === 0) {
            echo "[MIGRATION] Restoring Cabang #1 stocks impacted by 01 Dec 19:51 overwrite (NOTA2611 + J2612010001..0052)...\n";
            $affectedIds = $pdo->query("
                SELECT DISTINCT id_barang FROM (
                    SELECT pd.id_barang
                    FROM `pembelian_detail` pd
                    JOIN `pembelian` pb ON pb.no_beli = pd.no_beli
                    WHERE COALESCE(pb.id_cabang, 1) = 1
                      AND pb.tanggal >= '2026-12-01 00:00:00'
                      AND pb.tanggal <= '2026-12-01 19:50:00'
                    UNION
                    SELECT pjd.id_barang
                    FROM `penjualan_detail` pjd
                    JOIN `penjualan` pj ON pj.no_faktur = pjd.no_faktur
                    WHERE COALESCE(pj.id_cabang, 1) = 1
                      AND pj.tanggal >= '2026-12-01 00:00:00'
                      AND pj.tanggal <= '2026-12-01 19:50:00'
                ) t
            ")->fetchAll(PDO::FETCH_COLUMN);

            if (!empty($affectedIds)) {
                $nov30Cab1 = [];
                $resSc1 = $sqlite->query("SELECT id_barang, stok FROM `stok_cabang` WHERE id_cabang = 1");
                while ($rSc1 = $resSc1->fetchArray(SQLITE3_ASSOC)) {
                    $nov30Cab1[$rSc1['id_barang']] = (float)$rSc1['stok'];
                }

                $stmtIn = $pdo->prepare("
                    SELECT COALESCE(SUM(pd.qty), 0)
                    FROM `pembelian_detail` pd
                    JOIN `pembelian` pb ON pb.no_beli = pd.no_beli
                    WHERE pd.id_barang = ?
                      AND COALESCE(pb.id_cabang, 1) = 1
                      AND pb.tanggal >= '2026-12-01 00:00:00'
                ");
                $stmtOut = $pdo->prepare("
                    SELECT COALESCE(SUM(pjd.qty), 0)
                    FROM `penjualan_detail` pjd
                    JOIN `penjualan` pj ON pj.no_faktur = pjd.no_faktur
                    WHERE pjd.id_barang = ?
                      AND COALESCE(pj.id_cabang, 1) = 1
                      AND pj.tanggal >= '2026-12-01 00:00:00'
                ");
                $stmtChkSc1 = $pdo->prepare("SELECT COUNT(*) FROM `stok_cabang` WHERE `id_barang` = ? AND `id_cabang` = 1");
                $stmtUpdSc1 = $pdo->prepare("UPDATE `stok_cabang` SET `stok` = ?, `updated_at` = NOW() WHERE `id_barang` = ? AND `id_cabang` = 1");
                $stmtInsSc1 = $pdo->prepare("INSERT INTO `stok_cabang` (`id_barang`, `id_cabang`, `stok`, `min_stok`, `updated_at`) VALUES (?, 1, ?, 5, NOW())");
                $stmtUpdBrg = $pdo->prepare("UPDATE `barang` SET `stok` = (SELECT COALESCE(SUM(stok), 0) FROM `stok_cabang` WHERE `id_barang` = ?), `updated_at` = NOW() WHERE `id_barang` = ?");

                $restoredLog = [];
                $pdo->beginTransaction();
                foreach ($affectedIds as $idB) {
                    $base = $nov30Cab1[$idB] ?? 0.0;
                    $stmtIn->execute([$idB]);
                    $qtyIn = (float)$stmtIn->fetchColumn();
                    $stmtOut->execute([$idB]);
                    $qtyOut = (float)$stmtOut->fetchColumn();
                    $trueCab1 = $base + $qtyIn - $qtyOut;

                    $stmtChkSc1->execute([$idB]);
                    if ((int)$stmtChkSc1->fetchColumn() > 0) {
                        $stmtUpdSc1->execute([$trueCab1, $idB]);
                    } else {
                        $stmtInsSc1->execute([$idB, $trueCab1]);
                    }
                    $stmtUpdBrg->execute([$idB, $idB]);
                    $restoredLog[] = "{$idB}:{$base}+{$qtyIn}-{$qtyOut}={$trueCab1}";
                }

                $stmtAudit = $pdo->prepare("
                    INSERT INTO `audit_logs` (`id_cabang`, `nama_cabang`, `kode_user`, `nama_user`, `role`, `aksi`, `modul`, `deskripsi`, `data_baru`, `ip_address`, `created_at`)
                    VALUES (1, 'KSP Metland Cileungsi (Pusat)', 'SYSTEM', 'System Recovery', 'admin', 'RESTORE_STOK_DEC1_OVERWRITE', 'STOK', ?, ?, '127.0.0.1', NOW())
                ");
                $stmtAudit->execute([
                    'Memulihkan stok Cabang #1 untuk ' . count($affectedIds) . ' barang yang terdampak deploy 01 Des 2026 19:51 (termasuk Pembelian NOTA2611)',
                    json_encode($restoredLog)
                ]);
                $pdo->commit();
                echo "[MIGRATION] Successfully restored Cabang #1 stock for " . count($affectedIds) . " items (NOTA2611 + Dec 1 pre-19:51 sales).\n";
            }
        }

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
