<?php

/**
 * Perbaikan Tanggal Header, Status, Petugas, dan Agregat Item/Selisih STO (NOSTO%)
 * di SQLite (pos-ci-ci4 & xampp) berdasarkan export asli MS Access STOK_OPNAME_HDR.
 */

$jsonPath = __DIR__ . '/access_sto_hdr.json';
if (!file_exists($jsonPath)) {
    die("File $jsonPath tidak ditemukan.\n");
}

$raw = preg_replace('/^\xEF\xBB\xBF/', '', file_get_contents($jsonPath));
$hdrRows = json_decode($raw, true);
if (!is_array($hdrRows) || empty($hdrRows)) {
    die("Gagal membaca access_sto_hdr.json.\n");
}

// Petakan per NO_STO (prioritaskan STATUS = 'Selesai' bila ada duplikat seperti NOSTO2411)
$accessMap = [];
foreach ($hdrRows as $h) {
    $no = trim((string)($h['NO_STO'] ?? ''));
    if ($no === '') continue;
    if (!isset($accessMap[$no]) || ($h['STATUS'] ?? '') === 'Selesai') {
        $accessMap[$no] = $h;
    }
}

echo "Total distinct NO_STO di access_sto_hdr.json: " . count($accessMap) . "\n";

$targets = [
    'D:/dev/ksr/APLIKASI POS/pos-ci-ci4/writable/database.db',
    'C:/xampp/htdocs/kios-sabun-parfum-pos/writable/database.db',
];

foreach ($targets as $dbPath) {
    if (!file_exists($dbPath)) {
        echo "Lewati $dbPath (tidak ditemukan)\n";
        continue;
    }

    echo "\n=== Memproses $dbPath ===\n";
    $db = new PDO("sqlite:" . $dbPath, null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);

    $db->beginTransaction();

    // 1. Align sto_id, satuan, harga_beli, nilai_selisih di stok_opname_detail untuk NOSTO%
    $alignedStoId = $db->exec("
        UPDATE stok_opname_detail
        SET sto_id = (SELECT s.id FROM stok_opname s WHERE s.no_sto = stok_opname_detail.no_sto LIMIT 1)
        WHERE no_sto LIKE 'NOSTO%'
          AND EXISTS (SELECT 1 FROM stok_opname s WHERE s.no_sto = stok_opname_detail.no_sto)
          AND (sto_id IS NULL OR sto_id != (SELECT s.id FROM stok_opname s WHERE s.no_sto = stok_opname_detail.no_sto LIMIT 1))
    ");
    echo " - Aligned sto_id pada $alignedStoId baris detail.\n";

    $filledSatuan = $db->exec("
        UPDATE stok_opname_detail
        SET satuan = COALESCE(NULLIF((SELECT b.satuan FROM barang b WHERE b.id_barang = stok_opname_detail.id_barang LIMIT 1), ''), 'PCS')
        WHERE no_sto LIKE 'NOSTO%' AND (satuan IS NULL OR satuan = '')
    ");
    echo " - Mengisi satuan pada $filledSatuan baris detail.\n";

    $filledHarga = $db->exec("
        UPDATE stok_opname_detail
        SET harga_beli = COALESCE((SELECT b.harga_beli FROM barang b WHERE b.id_barang = stok_opname_detail.id_barang LIMIT 1), 0),
            nilai_selisih = selisih * COALESCE((SELECT b.harga_beli FROM barang b WHERE b.id_barang = stok_opname_detail.id_barang LIMIT 1), 0)
        WHERE no_sto LIKE 'NOSTO%' AND COALESCE(harga_beli, 0) = 0
    ");
    echo " - Backfill harga_beli & nilai_selisih pada $filledHarga baris detail.\n";

    // 2. Hitung agregat dari stok_opname_detail per no_sto
    $aggStmt = $db->query("
        SELECT no_sto,
               COUNT(*) AS cnt_item,
               COALESCE(SUM(CASE WHEN selisih > 0 THEN selisih ELSE 0 END), 0) AS sum_plus,
               COALESCE(SUM(CASE WHEN selisih < 0 THEN ABS(selisih) ELSE 0 END), 0) AS sum_minus,
               COALESCE(SUM(nilai_selisih), 0) AS sum_nilai
        FROM stok_opname_detail
        WHERE no_sto LIKE 'NOSTO%'
        GROUP BY no_sto
    ");
    $aggMap = [];
    while ($a = $aggStmt->fetch()) {
        $aggMap[$a['no_sto']] = $a;
    }

    // 3. Update header stok_opname
    $updHdr = $db->prepare("
        UPDATE stok_opname
        SET tanggal = :tanggal,
            created_at = :created_at,
            kode_user = COALESCE(NULLIF(kode_user, ''), 'KASIR'),
            nama_petugas = COALESCE(NULLIF(nama_petugas, ''), 'Kasir Toko'),
            total_item_dihitung = :total_item,
            total_selisih_plus = :plus,
            total_selisih_minus = :minus,
            total_nilai_selisih = :nilai,
            status = :status,
            keterangan = :keterangan
        WHERE no_sto = :no_sto
    ");

    $updatedHdrs = 0;
    foreach ($accessMap as $no => $h) {
        $tglStart = $h['TGL_STO_START'] ?: ($h['TGL_STO_END'] ?: date('Y-m-d H:i:s'));
        $agg = $aggMap[$no] ?? ['cnt_item' => 0, 'sum_plus' => 0, 'sum_minus' => 0, 'sum_nilai' => 0];
        $updHdr->execute([
            ':tanggal'    => $tglStart,
            ':created_at' => $tglStart,
            ':total_item' => (int)$agg['cnt_item'],
            ':plus'       => (float)$agg['sum_plus'],
            ':minus'      => (float)$agg['sum_minus'],
            ':nilai'      => (float)$agg['sum_nilai'],
            ':status'     => $h['STATUS'] ?: 'Selesai',
            ':keterangan' => $h['KETERANGAN'] ?: ('STOK OPNAME ' . $no),
            ':no_sto'     => $no,
        ]);
        $updatedHdrs += $updHdr->rowCount();
    }

    $db->commit();
    echo " - Berhasil memperbarui $updatedHdrs header stok_opname.\n";

    // Ringkasan verifikasi
    $checkRows = $db->query("SELECT no_sto, tanggal, total_item_dihitung, total_selisih_plus, total_selisih_minus, total_nilai_selisih, status FROM stok_opname WHERE no_sto IN ('NOSTO2611', 'NOSTO2610', 'NOSTO2609', 'NOSTO2411') ORDER BY id DESC")->fetchAll();
    foreach ($checkRows as $cr) {
        echo "   * {$cr['no_sto']} | {$cr['tanggal']} | {$cr['total_item_dihitung']} item | +{$cr['total_selisih_plus']} / -{$cr['total_selisih_minus']} | Rp " . number_format((float)$cr['total_nilai_selisih'], 0, ',', '.') . " | {$cr['status']}\n";
    }
}
