<?php
$vendorPath = 'C:/xampp/htdocs/kios-sabun-parfum-pos/vendor/autoload.php';
if (!file_exists($vendorPath)) {
    die("Vendor autoload not found!\n");
}
require $vendorPath;

define('FCPATH', 'C:/xampp/htdocs/kios-sabun-parfum-pos/public' . DIRECTORY_SEPARATOR);
chdir('C:/xampp/htdocs/kios-sabun-parfum-pos');

require 'app/Config/Paths.php';
$paths = new Config\Paths();
require 'system/Test/bootstrap.php';

$app = Config\Services::codeigniter();
$app->initialize();

$penjualanModel = new \App\Models\PenjualanModel();
$summary = $penjualanModel->getSummaryHariIni();
echo "=== SUMMARY PENJUALAN HARI INI (30-Nov-2026) ===\n";
echo "Total Transaksi : " . $summary['total_transaksi'] . "\n";
echo "Total Qty       : " . $summary['total_qty'] . "\n";
echo "Total Omzet     : Rp " . number_format($summary['grand_total'], 0, ',', '.') . "\n";
echo "Total Profit    : Rp " . number_format($summary['total_profit'], 0, ',', '.') . "\n";

$keuanganModel = new \App\Models\DataKeuanganModel();
$kas = $keuanganModel->getRingkasanHariIni();
echo "\n=== RINGKASAN KAS HARI INI ===\n";
echo "Kas Awal        : Rp " . number_format($kas['kas_awal'], 0, ',', '.') . "\n";
echo "Total Masuk     : Rp " . number_format($kas['total_pemasukan'], 0, ',', '.') . "\n";
echo "Total Keluar    : Rp " . number_format($kas['total_pengeluaran'], 0, ',', '.') . "\n";
echo "Saldo Akhir     : Rp " . number_format($kas['saldo_akhir'], 0, ',', '.') . "\n";
