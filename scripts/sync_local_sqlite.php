<?php
$dbPath = __DIR__ . '/../writable/database.db';
if (!file_exists($dbPath)) {
    die("Database not found\n");
}

$pdo = new PDO('sqlite:' . $dbPath);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// Check if J2611290083 already exists
$stmt = $pdo->prepare("SELECT COUNT(*) FROM penjualan WHERE no_faktur = 'J2611290083'");
$stmt->execute();
if ($stmt->fetchColumn() > 0) {
    echo "Already synced in local SQLite.\n";
} else {
    $pdo->beginTransaction();

    $noFakturSanih = 'J2611290083';
    $tglSanih = '2026-11-29 19:20:50';
    $idCabang = 1;
    $kasirCode = 'KASIR07';
    $kasirName = 'WARDAH';

    $itemsSanih = [
        ['id_barang' => 'B2020400', 'nama_barang' => 'SANIH CUPIR 600 mL', 'qty' => 8.00, 'harga_beli' => 3000, 'harga_jual' => 4187.50, 'subtotal' => 33500.00],
        ['id_barang' => 'B2020402', 'nama_barang' => 'SANIH Deterjen 600 mL', 'qty' => 6.00, 'harga_beli' => 3000, 'harga_jual' => 4187.50, 'subtotal' => 25125.00],
        ['id_barang' => 'B2020401', 'nama_barang' => 'SANIH Softener 600 mL', 'qty' => 5.00, 'harga_beli' => 3000, 'harga_jual' => 4187.50, 'subtotal' => 20937.50],
        ['id_barang' => 'B2020404', 'nama_barang' => 'SANIH Karbol 600 mL', 'qty' => 5.00, 'harga_beli' => 3000, 'harga_jual' => 4187.50, 'subtotal' => 20937.50],
    ];

    $totalProfitSanih = 0;
    foreach ($itemsSanih as $it) {
        $profit = ($it['harga_jual'] - $it['harga_beli']) * $it['qty'];
        $totalProfitSanih += $profit;

        $insDetail = $pdo->prepare("INSERT INTO penjualan_detail (no_faktur, id_barang, nama_barang, harga_beli, harga_jual, qty, subtotal, profit) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $insDetail->execute([$noFakturSanih, $it['id_barang'], $it['nama_barang'], $it['harga_beli'], $it['harga_jual'], $it['qty'], $it['subtotal'], $profit]);

        // Kartu stok
        $insStok = $pdo->prepare("INSERT INTO kartu_stok (tanggal, id_barang, tipe, no_referensi, masuk, keluar, sisa, keterangan) VALUES (?, ?, 'KELUAR', ?, 0, ?, 0, ?)");
        $insStok->execute([$tglSanih, $it['id_barang'], $noFakturSanih, $it['qty'], 'Penjualan Kasir ' . $noFakturSanih]);
    }

    // Header J2611290083
    $insHdr = $pdo->prepare("INSERT INTO penjualan (id_cabang, no_faktur, tanggal, kode_user, nama_kasir, total_item, total_qty, subtotal, diskon, potongan_tukar_jerigen, grand_total, bayar, kembalian, metode_bayar, total_profit, client_token, catatan, created_at) VALUES (?, ?, ?, ?, ?, 4, 24, 100500, 0, 0, 100500, 101000, 500, 'Cash', ?, 'SYNC-POS-J00141089', 'Sinkronisasi Transaksi J00141089 dari POS Lama (Access)', ?)");
    $insHdr->execute([$idCabang, $noFakturSanih, $tglSanih, $kasirCode, $kasirName, $totalProfitSanih, $tglSanih]);

    // Data keuangan J2611290083
    $insKeu = $pdo->prepare("INSERT INTO data_keuangan (id_cabang, tanggal, jenis_keuangan, nama_keuangan, total, keterangan, kode_user) VALUES (?, ?, 'Pemasukan', ?, 100500, 'Kasir POS', ?)");
    $insKeu->execute([$idCabang, $tglSanih, 'Penjualan ' . $noFakturSanih . ' (Cash)', $kasirCode]);

    // Update J2611290057
    $insKanebo = $pdo->prepare("INSERT INTO penjualan_detail (no_faktur, id_barang, nama_barang, harga_beli, harga_jual, qty, subtotal, profit) VALUES ('J2611290057', 'B2019094', 'Kanebo Plastik', 5000, 10000, 1, 10000, 5000)");
    $insKanebo->execute();

    $pdo->query("UPDATE penjualan SET total_item = total_item + 1, total_qty = total_qty + 1, subtotal = subtotal + 10000, grand_total = grand_total + 10000, bayar = bayar + 10000 WHERE no_faktur = 'J2611290057'");
    $pdo->query("UPDATE data_keuangan SET total = total + 10000 WHERE nama_keuangan LIKE '%J2611290057%'");

    // Update J2611290022
    $pdo->query("UPDATE penjualan SET potongan_tukar_jerigen = 0, grand_total = 20000, bayar = 20000 WHERE no_faktur = 'J2611290022'");
    $pdo->query("UPDATE data_keuangan SET total = 20000 WHERE nama_keuangan LIKE '%J2611290022%'");

    $pdo->commit();
    echo "Successfully synced local SQLite database!\n";
}

$sum = $pdo->query("SELECT SUM(grand_total) FROM penjualan WHERE date(tanggal) = '2026-11-29'")->fetchColumn();
echo "SQLite 2026-11-29 Omzet: Rp " . number_format($sum, 0, ',', '.') . "\n";
