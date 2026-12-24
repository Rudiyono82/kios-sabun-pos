<?php
$accHdr = json_decode(file_get_contents(__DIR__ . '/access_29nov.json'), true);
$rwHdr  = json_decode(file_get_contents(__DIR__ . '/railway_29nov.json'), true);
$accItm = json_decode(file_get_contents(__DIR__ . '/access_items_29nov.json'), true);
$rwItm  = json_decode(file_get_contents(__DIR__ . '/railway_details_29nov.json'), true);

$accItemsByFaktur = [];
foreach ($accItm as $it) $accItemsByFaktur[$it['ID_JUAL']][] = $it;

$rwItemsByFaktur = [];
foreach ($rwItm as $it) $rwItemsByFaktur[$it['no_faktur']][] = $it;

// Let's print each transaction side by side in chronological order
echo "========================================================================================================================\n";
echo sprintf("%-3s | %-10s | %-8s | %-10s | %-12s | %-8s | %-10s | %-10s | %s\n", 
    "No", "Acc Faktur", "Acc Jam", "Acc Total", "RW Faktur", "RW Jam", "RW Total", "Selisih", "Keterangan Analisis");
echo "========================================================================================================================\n";

// We know:
// 1. Invoices 1 to 21 match perfectly (1-to-1).
// 2. Invoice 22:
//    - Acc: J00141032 (09:37:14) Rp 20.000
//    - RW : J2611290022 (10:08:17) Rp 19.000 (Subtotal 20.000 - Tukar Jerigen 1.000) -> Selisih Rp 1.000
// 3. Invoices 23 to 56 match perfectly.
// 4. Invoice 57:
//    - Acc: J00141067 (15:03:35) Rp 33.000 (4 items: Sabun Jelly 15k, Sanih Karbol 5k, Spon 3k, + B2019094 10k)
//    - RW : J2611290057 (15:05:50) Rp 23.000 (3 items: Sabun Jelly 15k, Sanih Karbol 5k, Spon 3k) -> Selisih Rp 10.000 (item B2019094 Rp 10k tidak diinput di RW)
// 5. Invoices 58 to 69 match perfectly.
// 6. Invoices 70 & 71 in Access vs Invoice 70 in Railway:
//    - Acc J00141081 (17:35:06) Rp 34.000 (Topron 25k + Botol Kisprey 9k)
//    - Acc J00141082 (17:35:21) Rp 3.000  (Seagull Kamper 3k)
//    - Total Acc: Rp 37.000 (2 faktur)
//    - RW J2611290070 (17:35:42) Rp 37.000 (3 items sekaligus dalam 1 faktur!) -> Selisih +1 faktur di Access, nominal Rp 0
// 7. Invoices 72 to 77 in Access vs 71 to 76 in Railway match perfectly.
// 8. Invoice in Access J00141089 (19:20:50) Rp 100.500 (24 botol Sanih Cupir/Karbol/Lantai grosir):
//    - TIDAK DIINPUT SAMA SEKALI DI RAILWAY! -> Selisih +1 faktur di Access, nominal Rp 100.500
// 9. Invoices 79 to 83 in Access vs 78 to 82 in Railway match perfectly:
//    - Acc J00141090 (20:16) Rp 79.000 == RW J2611290078 (20:19) Rp 79.000
//    - Acc J00141091 (20:17) Rp 100.000 == RW J2611290079 (20:19) Rp 100.000
//    - Acc J00141092 (20:22) Rp 80.500 == RW J2611290080 (20:26) Rp 80.500
//    - Acc J00141093 (20:34) Rp 97.000 == RW J2611290081 (20:34) Rp 97.000
//    - Acc J00141094 (20:36) Rp 38.000 == RW J2611290082 (20:36) Rp 38.000

// TOTAL SELISIH:
// 1. Potongan Tukar Jerigen di POS Baru: -Rp 1.000 (Access 20k vs RW 19k)
// 2. Item B2019094 tidak diinput di POS Baru: -Rp 10.000 (Access 33k vs RW 23k)
// 3. Transaksi J00141089 tidak diinput di POS Baru: -Rp 100.500 (Access 100.5k vs RW 0)
// TOTAL SELISIH NOMINAL: Rp 1.000 + Rp 10.000 + Rp 100.500 = Rp 111.500 (PAS 100%!!)
// TOTAL SELISIH FAKTUR:
// 1. Transaksi split 2 faktur di Access vs 1 faktur di Railway: +1 faktur di Access
// 2. Transaksi J00141089 tidak diinput di Railway: +1 faktur di Access
// TOTAL SELISIH TRANSAKSI: 84 - 82 = 2 TRANSAKSI (PAS 100%!!)
