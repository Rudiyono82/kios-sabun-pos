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

// 2. Buka SQLite database lokal (jika ada)
$sqlitePath = __DIR__ . '/../writable/database.db';
if (!file_exists($sqlitePath)) {
    echo "[MIGRATION INFO] SQLite database not found at {$sqlitePath}. Skipping migration, running pure MySQL.\n";
    exit(0);
}

$sqlite = new SQLite3($sqlitePath);
echo "[MIGRATION] Opened SQLite database at {$sqlitePath}.\n";
