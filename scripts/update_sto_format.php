<?php
// Skrip Update Nomor STO hasil migrasi (NOSTOxxxx -> STOYYMMxxx)
// Berdasarkan tanggal di tabel stok_opname

$host = getenv('DB_HOST') ?: (getenv('MYSQLHOST') ?: '127.0.0.1');
$port = (int)(getenv('DB_PORT') ?: (getenv('MYSQLPORT') ?: 3306));
$user = getenv('DB_USER') ?: (getenv('MYSQLUSER') ?: 'root');
$pass = getenv('DB_PASSWORD') ?: (getenv('MYSQLPASSWORD') ?: '');
$dbName = getenv('DB_NAME') ?: (getenv('MYSQLDATABASE') ?: 'railway');

try {
    $pdo = new PDO("mysql:host={$host};port={$port};dbname={$dbName};charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);
    echo "[UPDATE] Connected to MySQL successfully.\n";
} catch (Exception $e) {
    die("[UPDATE ERROR] Connection failed: " . $e->getMessage() . "\n");
}

// Ambil semua STO yang berawalan NOSTO
$stmt = $pdo->query("SELECT id, no_sto, tanggal FROM stok_opname WHERE no_sto LIKE 'NOSTO%' ORDER BY tanggal ASC, id ASC");
$stos = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo "[UPDATE] Found " . count($stos) . " records to update.\n";

$counters = [];

foreach ($stos as $sto) {
    $id = $sto['id'];
    $oldNo = $sto['no_sto'];
    $date = $sto['tanggal'];
    
    $ym = date('ym', strtotime($date));
    if (!isset($counters[$ym])) {
        $counters[$ym] = 1;
    } else {
        $counters[$ym]++;
    }
    
    $newNo = 'STO' . $ym . str_pad($counters[$ym], 3, '0', STR_PAD_LEFT);
    
    echo "[UPDATE] ID $id: $oldNo -> $newNo\n";
    
    try {
        $pdo->beginTransaction();
        
        // Update Header
        $updHdr = $pdo->prepare("UPDATE stok_opname SET no_sto = ? WHERE id = ?");
        $updHdr->execute([$newNo, $id]);
        
        // Update Detail (hubungkan lewat sto_id atau no_sto lama)
        $updDtl = $pdo->prepare("UPDATE stok_opname_detail SET no_sto = ? WHERE sto_id = ? OR no_sto = ?");
        $updDtl->execute([$newNo, $id, $oldNo]);
        
        $pdo->commit();
    } catch (Exception $e) {
        $pdo->rollBack();
        echo "[ERR] Failed updating ID $id: " . $e->getMessage() . "\n";
    }
}

echo "[UPDATE] Finished updating " . count($stos) . " STO records.\n";
