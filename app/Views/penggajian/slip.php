<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($title) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        body {
            background: #e2e8f0;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            padding: 20px 12px;
        }
        .slip-container {
            max-width: 720px;
            margin: 0 auto;
        }
        .slip-paper {
            background: #ffffff;
            border-radius: 16px;
            padding: 28px;
            box-shadow: 0 10px 30px rgba(15, 23, 42, 0.12);
            border: 1px solid #cbd5e1;
        }
        .slip-header {
            border-bottom: 2px solid #0f172a;
            padding-bottom: 14px;
            margin-bottom: 18px;
        }
        .thp-box {
            background: #ecfdf5;
            border: 2px solid #10b981;
            border-radius: 12px;
            padding: 14px 18px;
        }
        @media print {
            body { background: #ffffff; padding: 0; }
            .no-print { display: none !important; }
            .slip-paper { box-shadow: none; border: none; padding: 12px; }
        }
    </style>
</head>
<body>
<?php
    $periodeLabel = ($namaBulan[(int)$slip['periode_bulan']] ?? $slip['periode_bulan']) . ' ' . $slip['periode_tahun'];
    $hpRaw = preg_replace('/[^0-9]/', '', (string)($slip['telepon'] ?? ''));
    if (str_starts_with($hpRaw, '0')) {
        $hpWa = '62' . substr($hpRaw, 1);
    } else {
        $hpWa = $hpRaw;
    }
    $waText = "*SLIP GAJI KARYAWAN*\n"
        . ($slip['nama_cabang'] ?: 'Kios Sabun & Parfum') . "\n"
        . "Periode: *{$periodeLabel}*\n"
        . "No Slip: {$slip['kode_slip']}\n"
        . "Nama: *{$slip['nama_user']}* ({$slip['kode_user']})\n"
        . "Kehadiran: " . ((int)$slip['hari_hadir'] + (int)$slip['hari_terlambat']) . " hari masuk (Telat {$slip['hari_terlambat']}x, Izin {$slip['hari_izin_sakit']}x, Alfa {$slip['hari_alfa']}x)\n"
        . "Total Pendapatan: Rp " . number_format((float)$slip['total_pendapatan'], 0, ',', '.') . "\n"
        . "Total Potongan: Rp " . number_format((float)$slip['total_potongan'], 0, ',', '.') . "\n"
        . "*GAJI BERSIH DITERIMA: Rp " . number_format((float)$slip['gaji_bersih'], 0, ',', '.') . "*\n"
        . "Status: {$slip['status']} ({$slip['metode_bayar']})";
?>
<div class="slip-container">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 no-print">
        <a href="<?= base_url($isAdmin ? 'penggajian?bulan=' . $slip['periode_bulan'] . '&tahun=' . $slip['periode_tahun'] : 'absensi') ?>" class="btn btn-light btn-sm rounded-pill px-3 fw-semibold shadow-sm">
            <i class="bi bi-arrow-left me-1"></i> Kembali
        </a>
        <div class="d-flex flex-wrap gap-2">
            <button type="button" class="btn btn-primary btn-sm rounded-pill px-3 fw-semibold" onclick="window.print()">
                <i class="bi bi-printer-fill me-1"></i> Cetak / PDF
            </button>
            <button type="button" class="btn btn-info text-white btn-sm rounded-pill px-3 fw-semibold" onclick="downloadSlipPng()">
                <i class="bi bi-image me-1"></i> Simpan Gambar (PNG)
            </button>
            <?php if ($isAdmin): ?>
                <a href="https://wa.me/<?= esc($hpWa) ?>?text=<?= urlencode($waText) ?>" target="_blank" class="btn btn-success btn-sm rounded-pill px-3 fw-semibold">
                    <i class="bi bi-whatsapp me-1"></i> Kirim WA
                </a>
            <?php endif; ?>
        </div>
    </div>

    <div class="slip-paper" id="slip-capture-area">
        <div class="slip-header d-flex justify-content-between align-items-start flex-wrap gap-2">
            <div>
                <h5 class="fw-bold mb-0 text-uppercase"><?= esc($slip['nama_cabang'] ?: 'KIOS SABUN & PARFUM') ?></h5>
                <small class="text-muted d-block"><?= esc($slip['alamat_cabang'] ?: 'Cileungsi - Bogor') ?></small>
                <?php if (!empty($slip['telepon_cabang'])): ?>
                    <small class="text-muted">Telp/WA: <?= esc($slip['telepon_cabang']) ?></small>
                <?php endif; ?>
            </div>
            <div class="text-end">
                <div class="badge bg-dark fs-6 px-3 py-2 mb-1">SLIP GAJI KARYAWAN</div>
                <div class="small fw-bold text-primary"><?= esc($slip['kode_slip']) ?></div>
                <div class="small text-muted">Periode: <strong><?= esc($periodeLabel) ?></strong></div>
            </div>
        </div>

        <!-- Identitas Karyawan -->
        <div class="row g-2 small mb-4 bg-light p-3 rounded-3 border">
            <div class="col-md-6">
                <div><span class="text-muted">Nama Karyawan:</span> <strong><?= esc($slip['nama_user']) ?></strong></div>
                <div><span class="text-muted">Kode User:</span> <strong><?= esc($slip['kode_user']) ?></strong></div>
                <div><span class="text-muted">Jabatan:</span> <strong><?= esc($slip['jabatan']) ?></strong></div>
            </div>
            <div class="col-md-6">
                <div><span class="text-muted">Skema Gaji:</span> <strong class="text-uppercase"><?= esc($slip['skema_gaji']) ?></strong></div>
                <div><span class="text-muted">Rekening / Transfer:</span> <strong><?= esc($slip['no_rekening'] ?: '-') ?></strong></div>
                <div>
                    <span class="text-muted">Status:</span>
                    <span class="badge <?= $slip['status'] === 'Dibayar' ? 'bg-success' : ($slip['status'] === 'Disetujui' ? 'bg-info text-dark' : 'bg-secondary') ?>">
                        <?= esc($slip['status']) ?> (<?= esc($slip['metode_bayar']) ?>)
                    </span>
                </div>
            </div>
        </div>

        <!-- Ringkasan Kehadiran -->
        <div class="row g-2 text-center mb-4">
            <div class="col-3">
                <div class="border rounded-3 py-2">
                    <small class="text-muted d-block" style="font-size:0.72rem;">Hadir Tepat</small>
                    <strong class="text-success fs-6"><?= (int)$slip['hari_hadir'] ?> hr</strong>
                </div>
            </div>
            <div class="col-3">
                <div class="border rounded-3 py-2">
                    <small class="text-muted d-block" style="font-size:0.72rem;">Terlambat</small>
                    <strong class="text-warning fs-6"><?= (int)$slip['hari_terlambat'] ?> x</strong>
                </div>
            </div>
            <div class="col-3">
                <div class="border rounded-3 py-2">
                    <small class="text-muted d-block" style="font-size:0.72rem;">Izin / Sakit</small>
                    <strong class="text-info fs-6"><?= (int)$slip['hari_izin_sakit'] ?> hr</strong>
                </div>
            </div>
            <div class="col-3">
                <div class="border rounded-3 py-2">
                    <small class="text-muted d-block" style="font-size:0.72rem;">Alfa / Lembur</small>
                    <strong class="text-dark fs-6"><?= (int)$slip['hari_alfa'] ?>A / <?= number_format((float)$slip['total_jam_lembur'], 1) ?>j</strong>
                </div>
            </div>
        </div>

        <!-- Rincian Pendapatan & Potongan -->
        <div class="row g-4 mb-4">
            <div class="col-md-6">
                <h6 class="fw-bold text-success border-bottom pb-2 mb-2">RINCIAN PENDAPATAN</h6>
                <table class="table table-sm table-borderless small mb-0">
                    <tr><td>Gaji Pokok</td><td class="text-end fw-semibold">Rp <?= number_format((float)$slip['gaji_pokok_rp'], 0, ',', '.') ?></td></tr>
                    <tr><td>Upah Harian</td><td class="text-end fw-semibold">Rp <?= number_format((float)$slip['gaji_harian_rp'], 0, ',', '.') ?></td></tr>
                    <tr><td>Uang Makan</td><td class="text-end fw-semibold">Rp <?= number_format((float)$slip['uang_makan_rp'], 0, ',', '.') ?></td></tr>
                    <tr><td>Tunjangan Tetap</td><td class="text-end fw-semibold">Rp <?= number_format((float)$slip['tunjangan_tetap_rp'], 0, ',', '.') ?></td></tr>
                    <tr><td>Uang Lembur</td><td class="text-end fw-semibold">Rp <?= number_format((float)$slip['lembur_rp'], 0, ',', '.') ?></td></tr>
                    <tr><td>Komisi Omzet Kasir</td><td class="text-end fw-semibold">Rp <?= number_format((float)$slip['komisi_omzet_rp'], 0, ',', '.') ?></td></tr>
                    <tr><td>Bonus Tambahan / THR</td><td class="text-end fw-semibold">Rp <?= number_format((float)$slip['bonus_tambahan_rp'], 0, ',', '.') ?></td></tr>
                    <tr class="border-top fw-bold text-success">
                        <td class="pt-2">TOTAL PENDAPATAN</td>
                        <td class="pt-2 text-end">Rp <?= number_format((float)$slip['total_pendapatan'], 0, ',', '.') ?></td>
                    </tr>
                </table>
            </div>

            <div class="col-md-6">
                <h6 class="fw-bold text-danger border-bottom pb-2 mb-2">RINCIAN POTONGAN</h6>
                <table class="table table-sm table-borderless small mb-0">
                    <tr><td>Potongan Terlambat</td><td class="text-end fw-semibold">Rp <?= number_format((float)$slip['potongan_telat_rp'], 0, ',', '.') ?></td></tr>
                    <tr><td>Potongan Alfa (Mangkir)</td><td class="text-end fw-semibold">Rp <?= number_format((float)$slip['potongan_alfa_rp'], 0, ',', '.') ?></td></tr>
                    <tr><td>Potongan Kasbon</td><td class="text-end fw-semibold">Rp <?= number_format((float)$slip['potongan_kasbon_rp'], 0, ',', '.') ?></td></tr>
                    <tr><td>Potongan Lain-lain</td><td class="text-end fw-semibold">Rp <?= number_format((float)$slip['potongan_lain_rp'], 0, ',', '.') ?></td></tr>
                    <tr class="border-top fw-bold text-danger">
                        <td class="pt-2">TOTAL POTONGAN</td>
                        <td class="pt-2 text-end">Rp <?= number_format((float)$slip['total_potongan'], 0, ',', '.') ?></td>
                    </tr>
                </table>
            </div>
        </div>

        <!-- Take Home Pay -->
        <div class="thp-box d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
            <div>
                <div class="fw-bold text-success small text-uppercase">GAJI BERSIH DITERIMA (TAKE HOME PAY)</div>
                <?php if (!empty($slip['catatan'])): ?>
                    <small class="text-muted">Catatan: <?= esc($slip['catatan']) ?></small>
                <?php endif; ?>
            </div>
            <div class="fs-3 fw-bold text-success">Rp <?= number_format((float)$slip['gaji_bersih'], 0, ',', '.') ?></div>
        </div>

        <div class="d-flex justify-content-between text-muted small pt-2">
            <div>Tanggal Cetak: <?= date('d/m/Y H:i') ?> WIB</div>
            <div>
                <?= $slip['tanggal_bayar'] ? 'Dibayar tgl: ' . date('d/m/Y H:i', strtotime($slip['tanggal_bayar'])) : 'Menunggu Pembayaran' ?>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/html2canvas@1.4.1/dist/html2canvas.min.js"></script>
<script>
function downloadSlipPng() {
    const el = document.getElementById('slip-capture-area');
    html2canvas(el, { scale: 2, backgroundColor: '#ffffff' }).then(canvas => {
        const a = document.createElement('a');
        a.download = '<?= esc($slip['kode_slip']) ?>.png';
        a.href = canvas.toDataURL('image/png');
        a.click();
    });
}
</script>
</body>
</html>
