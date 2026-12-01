<?php

/**
 * Script Sinkronisasi Data 30 November 2026 dari MS Access (D:\dev\ksr\APLIKASI POS\dbgrosir.mdb)
 * ke Database SQLite Lokal (pos-ci-ci4 & xampp).
 */

echo "=======================================================\n";
echo "MEMULAI SINKRONISASI DATA 30 NOVEMBER 2026 KE SQLITE\n";
echo "=======================================================\n";

function loadJson($filename) {
    $path = __DIR__ . '/' . $filename;
    if (!file_exists($path)) {
        die("File $path tidak ditemukan!\n");
    }
    $raw = file_get_contents($path);
    $raw = preg_replace('/^\xEF\xBB\xBF/', '', $raw);
    return json_decode($raw, true) ?: [];
}

$barangList = loadJson('access_barang_all.json');
$mjList = loadJson('access_masterjual_30nov.json');
$pjdList = loadJson('access_penjualan_detail_30nov.json');
$mbList = loadJson('access_masterbeli_30nov.json');
$pbdList = loadJson('access_pembelian_detail_30nov.json');
$keuList = loadJson('access_keuangan_30nov.json');
$stoHdrList = loadJson('access_sto_hdr.json');
$stoDtlList = loadJson('access_sto_dtl_nosto2611.json');
$pendingList = loadJson('access_pending_stok.json');

echo "Data berhasil dimuat:\n";
echo " - Barang            : " . count($barangList) . " produk\n";
echo " - Penjualan (Header): " . count($mjList) . " faktur\n";
echo " - Penjualan (Detail): " . count($pjdList) . " baris\n";
echo " - Pembelian (Header): " . count($mbList) . " faktur\n";
echo " - Pembelian (Detail): " . count($pbdList) . " baris\n";
echo " - Data Keuangan     : " . count($keuList) . " baris\n";
echo " - STO DTL NOSTO2611 : " . count($stoDtlList) . " baris\n";
echo " - Pending Stok      : " . count($pendingList) . " baris\n\n";

$targetDatabases = [
    'D:/dev/ksr/APLIKASI POS/pos-ci-ci4/writable/database.db',
    'C:/xampp/htdocs/kios-sabun-parfum-pos/writable/database.db',
];

foreach ($targetDatabases as $sqlitePath) {
    if (!file_exists($sqlitePath)) {
        echo "Lewati: $sqlitePath (tidak ditemukan)\n";
        continue;
    }

    echo "=======================================================\n";
    echo "MEMPROSES: $sqlitePath\n";
    echo "=======================================================\n";

    $db = new PDO("sqlite:" . $sqlitePath, null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);

    // 1. UPDATE MASTER BARANG & STOK CABANG
    echo "--- 1. Sinkronisasi Master Barang & Stok ---\n";
    $db->beginTransaction();

    $stmtUpdBarang = $db->prepare("UPDATE barang SET
        barcode = :barcode,
        nama_barang = :nama,
        satuan = :satuan,
        harga_beli = :hrg_beli,
        harga_jual = :hrg_jual,
        stok = :stok,
        kode_supplier_1 = COALESCE(NULLIF(:kode_supp, ''), kode_supplier_1),
        qty_paket_a = :qa,
        hrg_paket_a = :ha,
        qty_paket_b = :qb,
        hrg_paket_b = :hb,
        qty_paket_c = :qc,
        hrg_paket_c = :hc,
        status = :status,
        updated_at = :updated_at
        WHERE id_barang = :id_barang");

    $stmtInsBarang = $db->prepare("INSERT INTO barang (
        id_barang, barcode, nama_barang, satuan, harga_beli, harga_jual,
        stok, kode_supplier_1, qty_paket_a, hrg_paket_a, qty_paket_b, hrg_paket_b, qty_paket_c, hrg_paket_c,
        status, created_at, updated_at
    ) VALUES (
        :id_barang, :barcode, :nama, :satuan, :hrg_beli, :hrg_jual,
        :stok, :kode_supp, :qa, :ha, :qb, :hb, :qc, :hc,
        :status, :created_at, :updated_at
    )");

    $stmtStokCabang = $db->prepare("INSERT INTO stok_cabang (id_barang, id_cabang, stok, min_stok)
        VALUES (:id_barang, 1, :stok, 5)
        ON CONFLICT(id_barang, id_cabang) DO UPDATE SET stok = :stok");

    $existingBarang = [];
    $resB = $db->query("SELECT id_barang FROM barang");
    while ($r = $resB->fetch()) {
        $existingBarang[$r['id_barang']] = true;
    }

    $cUpd = 0; $cIns = 0;
    foreach ($barangList as $b) {
        $idB = trim($b['ID_BARANG'] ?? '');
        if (empty($idB)) continue;

        $p = [
            ':id_barang' => $idB,
            ':barcode'   => $b['KODE_BARCODE'] ?: '',
            ':nama'      => $b['NAMA'] ?: $idB,
            ':satuan'    => $b['SATUAN'] ?: 'PCS',
            ':hrg_beli'  => (float)($b['HRG_BELI'] ?: 0),
            ':hrg_jual'  => (float)($b['HRG_JUAL'] ?: 0),
            ':stok'      => (float)($b['STOK'] ?: 0),
            ':kode_supp' => $b['KODE_SUPPLIER'] ?: '',
            ':qa'        => (float)($b['QTY_PAKET_A'] ?: 0),
            ':ha'        => (float)($b['HRG_PAKET_A'] ?: 0),
            ':qb'        => (float)($b['QTY_PAKET_B'] ?: 0),
            ':hb'        => (float)($b['HRG_PAKET_B'] ?: 0),
            ':qc'        => (float)($b['QTY_PAKET_C'] ?: 0),
            ':hc'        => (float)($b['HRG_PAKET_C'] ?: 0),
            ':status'    => ($b['ISACTIVE'] == 1 ? 'Aktif' : 'Tidak Aktif'),
            ':updated_at'=> date('Y-m-d H:i:s'),
        ];

        if (isset($existingBarang[$idB])) {
            $stmtUpdBarang->execute($p);
            $cUpd++;
        } else {
            $p[':created_at'] = date('Y-m-d H:i:s');
            $stmtInsBarang->execute($p);
            $cIns++;
            $existingBarang[$idB] = true;
        }

        $stmtStokCabang->execute([
            ':id_barang' => $idB,
            ':stok'      => (float)($b['STOK'] ?: 0)
        ]);
    }
    $db->commit();
    echo "Barang: $cUpd di-update, $cIns baru dimasukkan.\n";

    // Peta Nama & Harga Barang
    $barangMap = [];
    $resBM = $db->query("SELECT id_barang, nama_barang, harga_beli, harga_jual FROM barang");
    while ($r = $resBM->fetch()) {
        $barangMap[$r['id_barang']] = $r;
    }

    // 2. PENJUALAN 30 NOV 2026
    echo "--- 2. Sinkronisasi Penjualan 30 Nov 2026 ---\n";
    $itemsByFaktur = [];
    foreach ($pjdList as $pd) {
        $faktur = trim($pd['ID_JUAL']);
        if (!isset($itemsByFaktur[$faktur])) {
            $itemsByFaktur[$faktur] = [];
        }
        $itemsByFaktur[$faktur][] = $pd;
    }

    $existingFaktur = [];
    $resF = $db->query("SELECT no_faktur FROM penjualan");
    while ($r = $resF->fetch()) {
        $existingFaktur[$r['no_faktur']] = true;
    }

    $stmtInsJual = $db->prepare("INSERT INTO penjualan (
        no_faktur, tanggal, kode_user, nama_kasir, kode_member,
        total_item, total_qty, subtotal, diskon, potongan_tukar_jerigen,
        grand_total, bayar, kembalian, metode_bayar, no_kartu,
        total_profit, catatan, created_at, kode_voucher, potongan_voucher, id_cabang, client_token
    ) VALUES (
        :no_faktur, :tanggal, :kode_user, :nama_kasir, :kode_member,
        :total_item, :total_qty, :subtotal, 0, 0,
        :grand_total, :bayar, :kembalian, :metode_bayar, :no_kartu,
        :total_profit, :catatan, :created_at, '', 0, 1, :client_token
    )");

    $stmtInsDetail = $db->prepare("INSERT INTO penjualan_detail (
        no_faktur, id_barang, nama_barang, harga_beli, harga_jual,
        qty, subtotal, profit
    ) VALUES (
        :no_faktur, :id_barang, :nama_barang, :harga_beli, :harga_jual,
        :qty, :subtotal, :profit
    )");

    $stmtInsKartu = $db->prepare("INSERT INTO kartu_stok (
        tanggal, id_barang, tipe, no_referensi, masuk, keluar, sisa, keterangan
    ) VALUES (
        :tanggal, :id_barang, 'KELUAR', :no_referensi, 0, :keluar, :sisa, :keterangan
    )");

    $cNewJual = 0; $cNewJualDtl = 0;
    $db->beginTransaction();

    foreach ($mjList as $mj) {
        $faktur = trim($mj['ID_JUAL']);
        if (empty($faktur) || isset($existingFaktur[$faktur])) {
            continue;
        }

        $items = $itemsByFaktur[$faktur] ?? [];
        $totItem = count($items);
        $totQty = 0;
        $totProfit = 0;

        foreach ($items as $it) {
            $q = (float)($it['JUMLAH'] ?: 0);
            $hj = (float)($it['HARGA_JUAL'] ?: 0);
            $hb = (float)($it['HRG_BELI'] ?: 0);
            $totQty += $q;
            $totProfit += (($hj - $hb) * $q);
        }

        $grandTotal = (float)($mj['TOT_BIAYA'] ?: 0);
        $bayar = (float)($mj['TOT_BAYAR'] ?: 0);
        $sisa = (float)($mj['TOT_SISA'] ?: 0);

        $metode = 'Cash';
        $ket = trim((string)($mj['KETERANGAN'] ?? ''));
        if (stripos($ket, 'QRIS') !== false) {
            $metode = 'QRIS';
        } elseif (stripos($ket, 'TRANSFER') !== false || stripos($ket, 'BCA') !== false || stripos($ket, 'MANDIRI') !== false) {
            $metode = 'Transfer';
        } elseif ((int)($mj['CARA_BAYAR'] ?? 1) == 2) {
            $metode = 'Debit';
        }

        $stmtInsJual->execute([
            ':no_faktur'    => $faktur,
            ':tanggal'      => $mj['TGL_JUAL'],
            ':kode_user'    => $mj['KODE_USER'] ?: 'KASIR',
            ':nama_kasir'   => $mj['KODE_USER'] ?: 'KASIR',
            ':kode_member'  => $mj['KODE_PELANGGAN'] ?: null,
            ':total_item'   => $totItem,
            ':total_qty'    => $totQty,
            ':subtotal'     => $grandTotal,
            ':grand_total'  => $grandTotal,
            ':bayar'        => $bayar,
            ':kembalian'    => $sisa,
            ':metode_bayar' => $metode,
            ':no_kartu'     => $mj['NOKARTU_DEBIT'] ?: '',
            ':total_profit' => $totProfit,
            ':catatan'      => $ket,
            ':created_at'   => $mj['TGL_JUAL'],
            ':client_token' => 'SYNC-POS-' . $faktur,
        ]);
        $cNewJual++;
        $existingFaktur[$faktur] = true;

        foreach ($items as $it) {
            $idB = trim($it['ID_BARANG']);
            $bRef = $barangMap[$idB] ?? null;
            $namaB = $bRef ? $bRef['nama_barang'] : ('Barang ' . $idB);

            $q = (float)($it['JUMLAH'] ?: 0);
            $hj = (float)($it['HARGA_JUAL'] ?: 0);
            $hb = (float)($it['HRG_BELI'] ?: 0);
            $sub = $q * $hj;
            $prf = ($hj - $hb) * $q;

            $stmtInsDetail->execute([
                ':no_faktur'   => $faktur,
                ':id_barang'   => $idB,
                ':nama_barang' => $namaB,
                ':harga_beli'  => $hb,
                ':harga_jual'  => $hj,
                ':qty'         => $q,
                ':subtotal'    => $sub,
                ':profit'      => $prf
            ]);
            $cNewJualDtl++;

            $stmtInsKartu->execute([
                ':tanggal'      => $mj['TGL_JUAL'],
                ':id_barang'    => $idB,
                ':no_referensi' => $faktur,
                ':keluar'       => $q,
                ':sisa'         => (float)($bRef['stok'] ?? 0),
                ':keterangan'   => 'Penjualan Kasir ' . $faktur
            ]);
        }
    }
    $db->commit();
    echo "Penjualan: $cNewJual faktur ($cNewJualDtl rincian barang) berhasil dimasukkan.\n";

    // 3. PEMBELIAN 30 NOV 2026
    echo "--- 3. Sinkronisasi Pembelian 30 Nov 2026 ---\n";
    $itemsByBeli = [];
    foreach ($pbdList as $pbd) {
        $noB = trim($pbd['ID_BELI']);
        if (!isset($itemsByBeli[$noB])) $itemsByBeli[$noB] = [];
        $itemsByBeli[$noB][] = $pbd;
    }

    $existingBeli = [];
    $resBeli = $db->query("SELECT no_beli FROM pembelian");
    while ($r = $resBeli->fetch()) {
        $existingBeli[$r['no_beli']] = true;
    }

    $stmtInsBeli = $db->prepare("INSERT INTO pembelian (
        no_beli, tanggal, kode_supplier, nama_supplier, kode_user,
        total_biaya, status_bayar, catatan, created_at, id_cabang
    ) VALUES (
        :no_beli, :tanggal, :kode_supplier, :nama_supplier, :kode_user,
        :total_biaya, :status_bayar, :catatan, :created_at, 1
    )");

    $stmtInsBeliDtl = $db->prepare("INSERT INTO pembelian_detail (
        no_beli, id_barang, nama_barang, harga_beli, qty, subtotal
    ) VALUES (
        :no_beli, :id_barang, :nama_barang, :harga_beli, :qty, :subtotal
    )");

    $stmtInsKartuMasuk = $db->prepare("INSERT INTO kartu_stok (
        tanggal, id_barang, tipe, no_referensi, masuk, keluar, sisa, keterangan
    ) VALUES (
        :tanggal, :id_barang, 'MASUK', :no_referensi, :masuk, 0, :sisa, :keterangan
    )");

    $cNewBeli = 0; $cNewBeliDtl = 0;
    $db->beginTransaction();

    foreach ($mbList as $mb) {
        $noB = trim($mb['ID_BELI']);
        if (empty($noB) || isset($existingBeli[$noB])) continue;

        $totBiaya = (float)($mb['TOT_BIAYA'] ?: 0);
        $suppName = ($mb['KODE_SUPPLIER'] === 'SP200323009') ? 'ONLINE SHOP' : ($mb['KODE_SUPPLIER'] ?: 'SUPPLIER');

        $stmtInsBeli->execute([
            ':no_beli'       => $noB,
            ':tanggal'       => $mb['TGL_BELI'],
            ':kode_supplier' => $mb['KODE_SUPPLIER'] ?: '',
            ':nama_supplier' => $suppName,
            ':kode_user'     => $mb['KODE_USER'] ?: 'ADMIN',
            ':total_biaya'   => $totBiaya,
            ':status_bayar'  => 'Lunas',
            ':catatan'       => $mb['KETERANGAN'] ?: 'Pembelian Supplier dari Access',
            ':created_at'    => $mb['TGL_BELI']
        ]);
        $cNewBeli++;
        $existingBeli[$noB] = true;

        $dtls = $itemsByBeli[$noB] ?? [];
        foreach ($dtls as $d) {
            $idB = trim($d['ID_BARANG']);
            $bRef = $barangMap[$idB] ?? null;
            $namaB = $bRef ? $bRef['nama_barang'] : ('Barang ' . $idB);

            $q = (float)($d['JUMLAH'] ?: 0);
            $hb = (float)($d['HRG_BELI'] ?: 0);
            $sub = $q * $hb;

            $stmtInsBeliDtl->execute([
                ':no_beli'     => $noB,
                ':id_barang'   => $idB,
                ':nama_barang' => $namaB,
                ':harga_beli'  => $hb,
                ':qty'         => $q,
                ':subtotal'    => $sub
            ]);
            $cNewBeliDtl++;

            $stmtInsKartuMasuk->execute([
                ':tanggal'      => $mb['TGL_BELI'],
                ':id_barang'    => $idB,
                ':no_referensi' => $noB,
                ':masuk'        => $q,
                ':sisa'         => (float)($bRef['stok'] ?? 0),
                ':keterangan'   => 'Pembelian Restock Supplier ' . $noB
            ]);
        }
    }
    $db->commit();
    echo "Pembelian: $cNewBeli faktur ($cNewBeliDtl detail item) berhasil dimasukkan.\n";

    // 4. DATA KEUANGAN 30 NOV 2026 (DENGAN ANTI-DUPLIKASI LINTAS SISTEM)
    echo "--- 4. Sinkronisasi Data Keuangan 30 Nov 2026 ---\n";
    $existingKeu = [];
    $sqliteKeluarCountByDateAmt = [];
    $sqliteKasAwalDates = [];
    $resK = $db->query("SELECT tanggal, jenis_keuangan, nama_keuangan, total FROM data_keuangan WHERE DATE(tanggal) = '2026-11-30'");
    while ($r = $resK->fetch()) {
        $tgl = (string)$r['tanggal'];
        $dateOnly = substr($tgl, 0, 10);
        $jenis = trim((string)$r['jenis_keuangan']);
        $nama = trim((string)$r['nama_keuangan']);
        $tot = (float)$r['total'];

        $kKey = $tgl . '|' . $jenis . '|' . $nama . '|' . $tot;
        $existingKeu[$kKey] = true;

        if ($jenis === 'Kas Awal' || stripos($nama, 'Kas Awal') !== false || stripos($nama, 'Modal Awal') !== false) {
            $sqliteKasAwalDates[$dateOnly] = true;
        } elseif ($jenis === 'Pengeluaran' && !in_array(strtoupper($nama), ['QRIS', 'TRANSFER BANK', 'TRANSFER', 'DEBIT EDC BCA', 'EDC'])) {
            $daKey = $dateOnly . '|' . (int)round($tot);
            $sqliteKeluarCountByDateAmt[$daKey] = ($sqliteKeluarCountByDateAmt[$daKey] ?? 0) + 1;
        }
    }

    $stmtInsKeu = $db->prepare("INSERT INTO data_keuangan (
        tanggal, jenis_keuangan, nama_keuangan, total, keterangan,
        kode_user, is_locked, id_cabang, tipe_pengeluaran
    ) VALUES (
        :tanggal, :jenis_keuangan, :nama_keuangan, :total, :keterangan,
        :kode_user, :is_locked, 1, :tipe_pengeluaran
    )");

    $accessKeluarSeenByDateAmt = [];
    $cNewKeu = 0;
    $cSkippedDupKeu = 0;
    $db->beginTransaction();

    foreach ($keuList as $k) {
        $namaK = trim($k['NamaKeuangan'] ?? '');
        // Lewati catatan sintetik & penanda non-tunai Access
        if (stripos($namaK, 'Total Omzet') !== false || stripos($namaK, 'Total Profit') !== false) {
            continue;
        }
        if (in_array(strtoupper($namaK), ['QRIS', 'TRANSFER BANK', 'TRANSFER', 'DEBIT EDC BCA', 'EDC'])) {
            continue;
        }

        $tgl = (string)$k['Tanggal'];
        $dateOnly = substr($tgl, 0, 10);
        $jenis = ($namaK === 'Uang Kas Awal') ? 'Kas Awal' : ($k['JenisKeuangan'] ?: 'Pengeluaran');
        $tot = (float)($k['Total'] ?: 0);
        $kKey = $tgl . '|' . $jenis . '|' . $namaK . '|' . $tot;

        if (isset($existingKeu[$kKey])) {
            if ($jenis === 'Pengeluaran') {
                $daKey = $dateOnly . '|' . (int)round($tot);
                $accessKeluarSeenByDateAmt[$daKey] = ($accessKeluarSeenByDateAmt[$daKey] ?? 0) + 1;
            }
            continue;
        }

        if ($jenis === 'Kas Awal') {
            if (isset($sqliteKasAwalDates[$dateOnly])) {
                $cSkippedDupKeu++;
                continue;
            }
            $sqliteKasAwalDates[$dateOnly] = true;
        }

        if ($jenis === 'Pengeluaran') {
            $daKey = $dateOnly . '|' . (int)round($tot);
            $accessKeluarSeenByDateAmt[$daKey] = ($accessKeluarSeenByDateAmt[$daKey] ?? 0) + 1;
            $alreadyInDb = $sqliteKeluarCountByDateAmt[$daKey] ?? 0;
            if ($alreadyInDb >= $accessKeluarSeenByDateAmt[$daKey]) {
                $cSkippedDupKeu++;
                continue;
            }
            $sqliteKeluarCountByDateAmt[$daKey] = $alreadyInDb + 1;
        }

        $stmtInsKeu->execute([
            ':tanggal'          => $tgl,
            ':jenis_keuangan'   => $jenis,
            ':nama_keuangan'    => $namaK,
            ':total'            => $tot,
            ':keterangan'       => $k['KodeKeuangan'] ?: 'Sync Access',
            ':kode_user'        => 'SYSTEM',
            ':is_locked'        => ($k['IsSettle'] ? 1 : 0),
            ':tipe_pengeluaran' => 'toko'
        ]);
        $existingKeu[$kKey] = true;
        $cNewKeu++;
    }
    $db->commit();
    echo "Data Keuangan: $cNewKeu catatan kas/keuangan dimasukkan, $cSkippedDupKeu duplikat dicegah.\n";

    // 5. STOK OPNAME NOSTO2611
    echo "--- 5. Sinkronisasi Stok Opname NOSTO2611 ---\n";
    $existingSto = $db->query("SELECT id FROM stok_opname WHERE no_sto = 'NOSTO2611'")->fetch();
    $stoId = null;

    if ($existingSto) {
        $stoId = $existingSto['id'];
        echo "Stok Opname NOSTO2611 sudah ada (ID: $stoId).\n";
    } else {
        $stmtInsSto = $db->prepare("INSERT INTO stok_opname (
            no_sto, tanggal, kode_user, nama_petugas, total_item_dihitung,
            total_selisih_plus, total_selisih_minus, total_nilai_selisih,
            status, keterangan, created_at
        ) VALUES (
            'NOSTO2611', '2026-11-02 14:55:56', 'ADMIN', 'Admin / Kasir Toko',
            517, 0, 0, 0, 'Selesai', 'STOK OPNAME PER TANGGAL 02/11/2026', '2026-11-02 14:55:56'
        )");
        $stmtInsSto->execute();
        $stoId = $db->lastInsertId();
        echo "Stok Opname NOSTO2611 berhasil dibuat (ID: $stoId).\n";
    }

    // Detail STO
    $existingStoDtl = [];
    $resStoDtl = $db->query("SELECT id_barang FROM stok_opname_detail WHERE no_sto = 'NOSTO2611'");
    while ($r = $resStoDtl->fetch()) {
        $existingStoDtl[$r['id_barang']] = true;
    }

    $stmtInsStoDtl = $db->prepare("INSERT INTO stok_opname_detail (
        sto_id, no_sto, id_barang, nama_barang, satuan,
        stok_sistem, stok_fisik, selisih, harga_beli, nilai_selisih, catatan
    ) VALUES (
        :sto_id, 'NOSTO2611', :id_barang, :nama_barang, :satuan,
        :stok_sistem, :stok_fisik, :selisih, :harga_beli, :nilai_selisih, :catatan
    )");

    $cNewStoDtl = 0;
    $db->beginTransaction();
    foreach ($stoDtlList as $sd) {
        $idB = trim($sd['ID_BARANG']);
        if (isset($existingStoDtl[$idB])) continue;

        $bRef = $barangMap[$idB] ?? null;
        $namaB = $sd['NAMA'] ?: ($bRef['nama_barang'] ?? $idB);
        $satuan = $bRef['satuan'] ?? 'PCS';
        $hb = (float)($bRef['harga_beli'] ?? 0);

        $stokAwal = (float)($sd['STOK_AWALSTO'] ?: 0);
        $stokFisik = (float)($sd['STOK'] ?: 0);
        $selisih = $stokFisik - $stokAwal;
        $nilaiSelisih = $selisih * $hb;

        $stmtInsStoDtl->execute([
            ':sto_id'       => $stoId,
            ':id_barang'    => $idB,
            ':nama_barang'  => $namaB,
            ':satuan'       => $satuan,
            ':stok_sistem'  => $stokAwal,
            ':stok_fisik'   => $stokFisik,
            ':selisih'      => $selisih,
            ':harga_beli'   => $hb,
            ':nilai_selisih'=> $nilaiSelisih,
            ':catatan'      => $sd['KETERANGAN'] ?: 'Stok Opname 30/11/2026'
        ]);
        $cNewStoDtl++;
        $existingStoDtl[$idB] = true;
    }
    $db->commit();
    echo "Stok Opname Detail: $cNewStoDtl baris dimasukkan.\n";

    // 6. BARANG PENDING STOK
    echo "--- 6. Sinkronisasi Barang Pending Stok ---\n";
    $existingPending = [];
    $resP = $db->query("SELECT id FROM barang_pending_stok");
    while ($r = $resP->fetch()) {
        $existingPending[$r['id']] = true;
    }

    $stmtInsPending = $db->prepare("INSERT INTO barang_pending_stok (
        id, ref_id, tgl_input, id_barang, nama_barang, stok_pending,
        harga_beli_lama, harga_beli, harga_jual_lama, harga_jual,
        qty_paket_a, harga_paket_a, qty_paket_b, harga_paket_b, qty_paket_c, harga_paket_c,
        status_persetujuan, status_eksekusi, user_input, created_at, updated_at
    ) VALUES (
        :id, :ref_id, :tgl_input, :id_barang, :nama_barang, :stok_pending,
        :harga_beli_lama, :harga_beli, :harga_jual_lama, :harga_jual,
        :qty_paket_a, :harga_paket_a, :qty_paket_b, :harga_paket_b, :qty_paket_c, :harga_paket_c,
        :status_persetujuan, :status_eksekusi, :user_input, :created_at, :updated_at
    )");

    $cNewPending = 0;
    $db->beginTransaction();
    foreach ($pendingList as $ps) {
        $id = (int)$ps['ID'];
        if (isset($existingPending[$id])) continue;

        $idB = trim($ps['ID_BARANG']);
        $bRef = $barangMap[$idB] ?? null;
        $namaB = $bRef ? $bRef['nama_barang'] : ('Barang ' . $idB);

        $stmtInsPending->execute([
            ':id'                 => $id,
            ':ref_id'             => $ps['REF_ID'] ?: '',
            ':tgl_input'          => $ps['TGL_INPUT'],
            ':id_barang'          => $idB,
            ':nama_barang'        => $namaB,
            ':stok_pending'       => (float)($ps['STOK_PENDING'] ?: 0),
            ':harga_beli_lama'    => (float)($bRef['harga_beli'] ?? 0),
            ':harga_beli'         => (float)($ps['HRG_BELI'] ?: 0),
            ':harga_jual_lama'    => (float)($bRef['harga_jual'] ?? 0),
            ':harga_jual'         => (float)($ps['HRG_JUAL'] ?: 0),
            ':qty_paket_a'        => (int)($ps['QTY_PAKET_A'] ?: 0),
            ':harga_paket_a'      => (float)($ps['HRG_PAKET_A'] ?: 0),
            ':qty_paket_b'        => (int)($ps['QTY_PAKET_B'] ?: 0),
            ':harga_paket_b'      => (float)($ps['HRG_PAKET_B'] ?: 0),
            ':qty_paket_c'        => (int)($ps['QTY_PAKET_C'] ?: 0),
            ':harga_paket_c'      => (float)($ps['HRG_PAKET_C'] ?: 0),
            ':status_persetujuan' => ($ps['STATUS'] == 1 ? 'Setuju' : 'Belum Setuju'),
            ':status_eksekusi'    => ($ps['STATUS'] == 1 ? 1 : 0),
            ':user_input'         => 'KASIR',
            ':created_at'         => $ps['TGL_INPUT'],
            ':updated_at'         => date('Y-m-d H:i:s'),
        ]);
        $existingPending[$id] = true;
        $cNewPending++;
    }
    $db->commit();
    echo "Barang Pending Stok: $cNewPending baris baru dimasukkan.\n";

    // 7. VERIFIKASI HASIL DI DATABASE
    $cntJual = $db->query("SELECT COUNT(*) FROM penjualan WHERE DATE(tanggal) = '2026-11-30'")->fetchColumn();
    $sumOmzet = $db->query("SELECT SUM(grand_total) FROM penjualan WHERE DATE(tanggal) = '2026-11-30'")->fetchColumn();
    $cntBeli = $db->query("SELECT COUNT(*) FROM pembelian WHERE DATE(tanggal) = '2026-11-30'")->fetchColumn();
    $sumBeli = $db->query("SELECT SUM(total_biaya) FROM pembelian WHERE DATE(tanggal) = '2026-11-30'")->fetchColumn();
    $cntKeu = $db->query("SELECT COUNT(*) FROM data_keuangan WHERE DATE(tanggal) = '2026-11-30'")->fetchColumn();
    $cntSto = $db->query("SELECT COUNT(*) FROM stok_opname_detail WHERE no_sto = 'NOSTO2611'")->fetchColumn();

    echo "\nRingkasan Sinkronisasi 30 Nov 2026 pada $sqlitePath:\n";
    echo "  - Penjualan          : $cntJual faktur (Omzet: Rp " . number_format((float)$sumOmzet, 0, ',', '.') . ")\n";
    echo "  - Pembelian          : $cntBeli faktur (Total: Rp " . number_format((float)$sumBeli, 0, ',', '.') . ")\n";
    echo "  - Data Keuangan/Kas  : $cntKeu catatan kas\n";
    echo "  - Stok Opname DTL    : $cntSto item di NOSTO2611\n";
}

echo "\n=======================================================\n";
echo "SINKRONISASI LOKAL SELESAI DENGAN SUKSES!\n";
echo "=======================================================\n";
