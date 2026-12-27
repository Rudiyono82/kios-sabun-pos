<?= $this->extend('layout/main') ?>

<?= $this->section('content') ?>

<?php
$namaBulan = [
    1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
    5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
    9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
];
$currentYear = (int) date('Y');
$startYear = min(2023, (int) $tahun);
$endYear = max($currentYear, (int) $tahun);
?>

<?php if (($mode ?? 'list') === 'list'): ?>

<div class="card-modern p-4 mb-4">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
            <h5 class="fw-bold mb-1">Kartu Stok &amp; Audit Mutasi Barang</h5>
            <small class="text-muted">Pilih barang dan klik ikon kartu stok di kolom paling kanan untuk melihat riwayat mutasi per bulan</small>
        </div>
    </div>

    <!-- Filter Status Barang -->
    <div class="row g-2 mb-3 align-items-center">
        <div class="col-auto">
            <label class="small fw-bold text-muted"><i class="bi bi-funnel me-1"></i> Filter Status:</label>
        </div>
        <div class="col-auto">
            <select id="filter-status-kartu-stok" class="form-select form-select-sm fw-semibold text-dark rounded-pill px-3">
                <option value="">Semua Status</option>
                <option value="Aktif">Aktif</option>
                <option value="Pending">Pending</option>
                <option value="Nonaktif">Nonaktif</option>
            </select>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle" id="table-master-kartu-stok">
            <thead class="table-light small text-uppercase">
                <tr>
                    <th style="width: 50px;" class="text-center">Foto</th>
                    <th>Kode / Barcode</th>
                    <th>Nama Barang</th>
                    <th>Kategori</th>
                    <th>Satuan</th>
                    <th class="text-end">Harga Beli</th>
                    <th class="text-end">Harga Jual</th>
                    <th class="text-center">Stok</th>
                    <th>Status</th>
                    <th class="text-center" style="width: 110px;">Kartu Stok</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($barangList as $b): ?>
                    <tr>
                        <td class="text-center">
                            <?php $imgDisplay = !empty($b['gambar']) ? $b['gambar'] : (!empty($b['path_file']) ? $b['path_file'] : ''); ?>
                            <?php if (!empty($imgDisplay)): ?>
                                <img src="<?= base_url('uploads/barang/' . $imgDisplay) ?>" alt="<?= esc($b['nama_barang']) ?>" class="rounded border shadow-xs" style="width: 36px; height: 36px; object-fit: cover;" onerror="this.parentElement.innerHTML='<div class=\'rounded border bg-light d-flex align-items-center justify-content-center text-muted mx-auto\' style=\'width: 36px; height: 36px; font-size: 0.8rem;\'><i class=\'bi bi-image\'></i></div>';">
                            <?php else: ?>
                                <div class="rounded border bg-light d-flex align-items-center justify-content-center text-muted mx-auto" style="width: 36px; height: 36px; font-size: 0.8rem;">
                                    <i class="bi bi-image"></i>
                                </div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="fw-bold text-dark font-monospace"><?= esc($b['id_barang']) ?></div>
                            <small class="text-muted"><i class="bi bi-upc"></i> <?= esc($b['barcode'] ?: '-') ?></small>
                        </td>
                        <td>
                            <div class="fw-semibold text-dark"><?= esc($b['nama_barang']) ?></div>
                            <?php if (!empty($b['kode_supplier_1'])): ?>
                                <div class="mt-1" style="font-size: 0.72rem;">
                                    <span class="text-primary fw-medium"><i class="bi bi-truck me-1"></i><?= esc($b['nama_supplier_1'] ?? $b['kode_supplier_1']) ?></span>
                                    <?php if (!empty($b['kode_supplier_2'])): ?>
                                        <span class="text-muted ms-1">/ <?= esc($b['nama_supplier_2'] ?? $b['kode_supplier_2']) ?></span>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                        </td>
                        <td><span class="badge bg-light text-dark border"><?= esc($b['nama_kategori'] ?? 'Umum') ?></span></td>
                        <td><span class="badge bg-secondary-subtle text-secondary"><?= esc($b['satuan']) ?></span></td>
                        <td class="text-end text-muted">Rp <?= number_format((float)$b['harga_beli'], 0, ',', '.') ?></td>
                        <td class="text-end fw-bold text-primary">Rp <?= number_format((float)$b['harga_jual'], 0, ',', '.') ?></td>
                        <td class="text-center">
                            <span class="badge <?= (float)$b['stok'] <= (float)$b['min_stok'] ? 'bg-danger' : 'bg-success' ?> fs-6 px-3 py-2">
                                <?= $b['stok'] ?>
                            </span>
                        </td>
                        <td>
                            <?php if ($b['status'] === 'Pending'): ?>
                                <span class="badge bg-warning text-dark fw-bold px-2 py-1 shadow-sm">
                                    <i class="bi bi-clock-history me-1"></i>Pending
                                </span>
                            <?php elseif ($b['status'] === 'Aktif'): ?>
                                <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1">
                                    <i class="bi bi-check-circle me-1"></i>Aktif
                                </span>
                            <?php else: ?>
                                <span class="badge bg-secondary-subtle text-secondary px-2 py-1">
                                    <i class="bi bi-dash-circle me-1"></i><?= esc($b['status']) ?>
                                </span>
                            <?php endif; ?>
                        </td>
                        <td class="text-center">
                            <a href="<?= base_url('laporan/kartu-stok?id_barang=' . urlencode($b['id_barang']) . '&bulan=' . (int)$bulan . '&tahun=' . (int)$tahun) ?>"
                               class="btn btn-sm btn-outline-primary rounded-pill px-3"
                               title="Buka Kartu Stok <?= esc($b['nama_barang']) ?>">
                                <i class="bi bi-card-list fs-6"></i>
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php else: ?>

<div class="card-modern p-4 mb-4">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-3">
        <div>
            <h5 class="fw-bold mb-1">Kartu Stok &amp; Audit Mutasi Barang</h5>
            <small class="text-muted">Periode: <strong><?= esc($namaBulan[(int)$bulan] ?? $bulan) ?> <?= (int)$tahun ?></strong></small>
        </div>
        <div class="d-flex gap-2">
            <a href="<?= base_url('laporan/kartu-stok') ?>" class="btn btn-outline-secondary rounded-pill px-3 shadow-sm">
                <i class="bi bi-arrow-left me-1"></i> Kembali ke Daftar Barang
            </a>
        </div>
    </div>

    <!-- Filter Barang, Bulan, dan Tahun -->
    <form action="<?= base_url('laporan/kartu-stok') ?>" method="GET" id="filter-form" class="row g-2 align-items-end bg-light border rounded-3 p-3 mb-4">
        <div class="col-12 col-md-5">
            <label for="barang-filter-select" class="form-label small fw-bold text-secondary mb-1">Barang</label>
            <select name="id_barang" id="barang-filter-select" class="form-select form-select-sm">
                <?php foreach ($barangs as $b): ?>
                    <option value="<?= esc($b['id_barang']) ?>" <?= $selectedBarang == $b['id_barang'] ? 'selected' : '' ?>>
                        <?= esc($b['nama_barang']) ?> (<?= esc($b['id_barang']) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-6 col-md-3">
            <label for="bulan-filter-select" class="form-label small fw-bold text-secondary mb-1">Bulan</label>
            <select name="bulan" id="bulan-filter-select" class="form-select form-select-sm">
                <?php foreach ($namaBulan as $num => $label): ?>
                    <option value="<?= $num ?>" <?= (int)$bulan === $num ? 'selected' : '' ?>><?= esc($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-6 col-md-2">
            <label for="tahun-filter-select" class="form-label small fw-bold text-secondary mb-1">Tahun</label>
            <select name="tahun" id="tahun-filter-select" class="form-select form-select-sm">
                <?php for ($y = $endYear; $y >= $startYear; $y--): ?>
                    <option value="<?= $y ?>" <?= (int)$tahun === $y ? 'selected' : '' ?>><?= $y ?></option>
                <?php endfor; ?>
            </select>
        </div>
        <div class="col-12 col-md-2 d-grid">
            <button type="submit" class="btn btn-primary btn-sm fw-bold rounded-pill">
                <i class="bi bi-funnel-fill me-1"></i> Tampilkan
            </button>
        </div>
    </form>

    <!-- Panel Informasi Barang & Ringkasan Mutasi -->
    <div class="row g-3 mb-4">
        <div class="col-12 col-lg-5">
            <div class="border rounded-3 p-3 h-100 bg-white shadow-sm">
                <div class="row g-2 small">
                    <div class="col-5 text-muted fw-semibold">Kode Barang</div>
                    <div class="col-7 fw-bold font-monospace text-dark">: <?= esc($barangInfo['id_barang'] ?? $selectedBarang) ?></div>

                    <div class="col-5 text-muted fw-semibold">Nama Barang</div>
                    <div class="col-7 fw-bold text-dark">: <?= esc($barangInfo['nama_barang'] ?? '-') ?></div>

                    <div class="col-5 text-muted fw-semibold">Kategori</div>
                    <div class="col-7">: <span class="badge bg-light text-dark border"><?= esc($barangInfo['nama_kategori'] ?? 'Umum') ?></span></div>

                    <div class="col-5 text-muted fw-semibold">Satuan</div>
                    <div class="col-7">: <span class="badge bg-secondary-subtle text-secondary"><?= esc($barangInfo['satuan'] ?? '-') ?></span></div>
                </div>
            </div>
        </div>
        <div class="col-4 col-lg-2">
            <div class="border-start border-4 border-success rounded-3 p-3 h-100 bg-light">
                <div class="text-muted small text-uppercase fw-semibold">Total Stok Masuk</div>
                <h4 class="fw-bold text-success mb-0 mt-1">+<?= number_format((float)$totalMasuk, 2, ',', '.') ?></h4>
                <small class="text-muted"><?= esc($namaBulan[(int)$bulan] ?? $bulan) ?> <?= (int)$tahun ?></small>
            </div>
        </div>
        <div class="col-4 col-lg-2">
            <div class="border-start border-4 border-danger rounded-3 p-3 h-100 bg-light">
                <div class="text-muted small text-uppercase fw-semibold">Total Stok Keluar</div>
                <h4 class="fw-bold text-danger mb-0 mt-1">-<?= number_format((float)$totalKeluar, 2, ',', '.') ?></h4>
                <small class="text-muted"><?= esc($namaBulan[(int)$bulan] ?? $bulan) ?> <?= (int)$tahun ?></small>
            </div>
        </div>
        <div class="col-4 col-lg-3">
            <div class="border-start border-4 border-primary rounded-3 p-3 h-100 bg-light">
                <div class="text-muted small text-uppercase fw-semibold">Total Sisa Stok</div>
                <h4 class="fw-bold text-primary mb-0 mt-1"><?= number_format((float)$sisaAkhir, 2, ',', '.') ?></h4>
                <small class="text-muted">Akhir periode (Awal: <?= number_format((float)$saldoAwal, 2, ',', '.') ?>)</small>
            </div>
        </div>
    </div>

    <!-- Tabel Mutasi Stok -->
    <div class="table-responsive">
        <table class="table table-hover align-middle" id="table-kartu-stok">
            <thead class="table-light small text-uppercase">
                <tr>
                    <th style="width: 150px;">Tanggal &amp; Waktu</th>
                    <th style="width: 130px;">Tipe Mutasi</th>
                    <th style="width: 160px;">No. Referensi</th>
                    <th class="text-center text-success" style="width: 110px;">Masuk (+)</th>
                    <th class="text-center text-danger" style="width: 110px;">Keluar (-)</th>
                    <th class="text-center fw-bold" style="width: 120px;">Sisa Stok</th>
                    <th>Keterangan</th>
                </tr>
            </thead>
            <tbody>
                <!-- Baris Pertama: Sisa Stok dari Bulan Kemarin -->
                <tr class="table-info bg-opacity-25">
                    <td class="fw-semibold"><?= date('d/m/Y', strtotime($prevMonthEnd)) ?></td>
                    <td>
                        <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle">
                            <i class="bi bi-clock-history me-1"></i> Saldo Awal
                        </span>
                    </td>
                    <td><span class="text-muted">-</span></td>
                    <td class="text-center text-muted">-</td>
                    <td class="text-center text-muted">-</td>
                    <td class="text-center fw-bold fs-6 bg-light text-primary"><?= number_format((float)$saldoAwal, 2, ',', '.') ?></td>
                    <td class="fw-semibold text-dark">Sisa stok mutasi bulan kemarin</td>
                </tr>

                <?php if (empty($mutasi)): ?>
                    <tr>
                        <td colspan="7" class="text-center text-muted py-4">
                            Tidak ada transaksi mutasi stok pada bulan <strong><?= esc($namaBulan[(int)$bulan] ?? $bulan) ?> <?= (int)$tahun ?></strong>.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($mutasi as $m): ?>
                        <tr>
                            <td><?= date('d/m/Y H:i', strtotime($m['tanggal'])) ?></td>
                            <td>
                                <?php if ($m['tipe'] == 'MASUK'): ?>
                                    <span class="badge bg-success-subtle text-success border border-success-subtle"><i class="bi bi-box-arrow-in-down"></i> Masuk</span>
                                <?php elseif ($m['tipe'] == 'KELUAR'): ?>
                                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle"><i class="bi bi-box-arrow-up"></i> Keluar</span>
                                <?php else: ?>
                                    <span class="badge bg-warning-subtle text-warning border border-warning-subtle"><i class="bi bi-sliders"></i> Penyesuaian</span>
                                <?php endif; ?>
                            </td>
                            <td><span class="fw-semibold text-dark"><?= esc($m['no_referensi'] ?: '-') ?></span></td>
                            <td class="text-center fw-bold text-success"><?= (float)$m['masuk'] > 0 ? '+' . number_format((float)$m['masuk'], 2, ',', '.') : '-' ?></td>
                            <td class="text-center fw-bold text-danger"><?= (float)$m['keluar'] > 0 ? '-' . number_format((float)$m['keluar'], 2, ',', '.') : '-' ?></td>
                            <td class="text-center fw-bold fs-6 bg-light"><?= number_format((float)$m['sisa'], 2, ',', '.') ?></td>
                            <td><small class="text-muted"><?= esc($m['keterangan'] ?: '-') ?></small></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php endif; ?>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
    $(document).ready(function() {
        <?php if (($mode ?? 'list') === 'list'): ?>
        var tableMaster = $('#table-master-kartu-stok').DataTable({
            pageLength: 50,
            order: [[2, 'asc']],
            language: { search: "Cari Barang:" }
        });

        $('#filter-status-kartu-stok').on('change', function() {
            var val = $(this).val();
            tableMaster.column(8).search(val ? '^' + val + '$' : '', true, false).draw();
        });
        <?php else: ?>
        $('#barang-filter-select, #bulan-filter-select, #tahun-filter-select').on('change', function() {
            $('#filter-form').submit();
        });
        <?php endif; ?>
    });
</script>
<?= $this->endSection() ?>
