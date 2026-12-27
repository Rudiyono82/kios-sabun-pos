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
$displayBarang = !empty($barangInfo)
    ? ($barangInfo['nama_barang'] . ' (' . $barangInfo['id_barang'] . ')')
    : ($selectedBarang !== '' ? $selectedBarang : '');
?>

<div class="card-modern p-4 mb-4">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-3">
        <div>
            <h5 class="fw-bold mb-1">Kartu Stok &amp; Audit Mutasi Barang</h5>
            <small class="text-muted">Periode: <strong><?= esc($namaBulan[(int)$bulan] ?? $bulan) ?> <?= (int)$tahun ?></strong></small>
        </div>
    </div>

    <!-- Filter Barang (Popup Lookup seperti POS), Bulan, dan Tahun -->
    <form action="<?= base_url('laporan/kartu-stok') ?>" method="GET" id="filter-form" class="row g-2 align-items-end bg-light border rounded-3 p-3 mb-4">
        <div class="col-12 col-md-5">
            <label for="display-barang-input" class="form-label small fw-bold text-secondary mb-1">Kode / Nama Barang</label>
            <input type="hidden" name="id_barang" id="hidden-id-barang" value="<?= esc($selectedBarang) ?>">
            <div class="input-group input-group-sm">
                <input type="text"
                       id="display-barang-input"
                       class="form-control bg-white fw-semibold"
                       placeholder="Klik tombol Cari untuk memilih barang..."
                       value="<?= esc($displayBarang) ?>"
                       readonly
                       style="cursor: pointer;"
                       data-bs-toggle="modal"
                       data-bs-target="#modalLookupBarang">
                <button type="button"
                        class="btn btn-primary fw-bold px-3"
                        data-bs-toggle="modal"
                        data-bs-target="#modalLookupBarang"
                        title="Lookup / Cari Barang">
                    <i class="bi bi-search me-1"></i> Cari
                </button>
            </div>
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
                    <div class="col-7 fw-bold font-monospace text-dark">: <?= esc($barangInfo['id_barang'] ?? ($selectedBarang ?: '-')) ?></div>

                    <div class="col-5 text-muted fw-semibold">Nama Barang</div>
                    <div class="col-7 fw-bold text-dark">: <?= esc($barangInfo['nama_barang'] ?? '-') ?></div>

                    <div class="col-5 text-muted fw-semibold">Kategori</div>
                    <div class="col-7">: <span class="badge bg-light text-dark border"><?= esc($barangInfo['nama_kategori'] ?? '-') ?></span></div>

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
            <thead class="table-dark small text-uppercase">
                <tr>
                    <th style="width: 150px;">Tanggal &amp; Waktu</th>
                    <th style="width: 130px;">Tipe Mutasi</th>
                    <th style="width: 160px;">No. Referensi</th>
                    <th class="text-center" style="width: 110px;">Masuk (+)</th>
                    <th class="text-center" style="width: 110px;">Keluar (-)</th>
                    <th class="text-center" style="width: 120px;">Sisa Stok</th>
                    <th>Keterangan</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($selectedBarang === ''): ?>
                    <tr>
                        <td colspan="7" class="text-center text-muted py-5">
                            <i class="bi bi-search fs-2 d-block mb-2 text-primary"></i>
                            Silakan klik tombol <strong>Cari</strong> di atas untuk memilih barang dan melihat riwayat mutasi stok.
                        </td>
                    </tr>
                <?php else: ?>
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
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Popup Lookup Barang (seperti POS) -->
<div class="modal fade" id="modalLookupBarang" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content rounded-4 border-0 shadow-lg">
            <div class="modal-header bg-primary text-white py-3 px-4">
                <h5 class="modal-title fw-bold mb-0"><i class="bi bi-search me-2"></i>Lookup / Pilih Barang</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-3">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0" id="table-lookup-barang" style="width: 100%;">
                        <thead class="table-light small text-uppercase">
                            <tr>
                                <th class="text-center" style="width: 50px;">Foto</th>
                                <th style="width: 140px;">Kode / Barcode</th>
                                <th>Nama Barang</th>
                                <th style="width: 140px;">Kategori</th>
                                <th class="text-center" style="width: 90px;">Satuan</th>
                                <th class="text-center" style="width: 80px;">Stok</th>
                                <th class="text-center" style="width: 90px;">Status</th>
                                <th class="text-center" style="width: 90px;">Pilih</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($barangs as $b): ?>
                                <tr class="lookup-row" style="cursor: pointer;"
                                    data-id="<?= esc($b['id_barang']) ?>"
                                    data-label="<?= esc($b['nama_barang'] . ' (' . $b['id_barang'] . ')') ?>">
                                    <td class="text-center">
                                        <?php if (!empty($b['gambar'])): ?>
                                            <img src="<?= base_url('uploads/barang/' . $b['gambar']) ?>" alt="<?= esc($b['nama_barang']) ?>" class="rounded border" style="width: 34px; height: 34px; object-fit: cover;" onerror="this.parentElement.innerHTML='<i class=\'bi bi-image text-muted\'></i>';">
                                        <?php else: ?>
                                            <i class="bi bi-image text-muted"></i>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="fw-bold font-monospace text-dark"><?= esc($b['id_barang']) ?></div>
                                        <small class="text-muted"><?= esc($b['barcode'] ?: '-') ?></small>
                                    </td>
                                    <td class="fw-semibold text-dark"><?= esc($b['nama_barang']) ?></td>
                                    <td><span class="badge bg-light text-dark border"><?= esc($b['nama_kategori'] ?? 'Umum') ?></span></td>
                                    <td class="text-center small"><?= esc($b['satuan']) ?></td>
                                    <td class="text-center">
                                        <span class="badge <?= (float)$b['stok'] <= (float)($b['min_stok'] ?? 0) ? 'bg-danger' : 'bg-success' ?>">
                                            <?= $b['stok'] ?>
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <?php if (($b['status'] ?? '') === 'Aktif'): ?>
                                            <span class="badge bg-success-subtle text-success border border-success-subtle">Aktif</span>
                                        <?php elseif (($b['status'] ?? '') === 'Pending'): ?>
                                            <span class="badge bg-warning text-dark">Pending</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary-subtle text-secondary"><?= esc($b['status'] ?? '-') ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center">
                                        <button type="button"
                                                class="btn btn-sm btn-primary rounded-pill px-3 btn-pilih-barang"
                                                data-id="<?= esc($b['id_barang']) ?>"
                                                data-label="<?= esc($b['nama_barang'] . ' (' . $b['id_barang'] . ')') ?>">
                                            Pilih
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
    $(document).ready(function() {
        var lookupTable = $('#table-lookup-barang').DataTable({
            pageLength: 25,
            order: [[2, 'asc']],
            language: { search: "Cari Kode / Nama Barang:" }
        });

        // Fokus otomatis ke kolom search saat modal lookup dibuka
        $('#modalLookupBarang').on('shown.bs.modal', function() {
            $('#table-lookup-barang_filter input').trigger('focus');
        });

        function selectBarang(idBarang, label) {
            $('#hidden-id-barang').val(idBarang);
            $('#display-barang-input').val(label);
            var modalEl = document.getElementById('modalLookupBarang');
            var modal = bootstrap.Modal.getInstance(modalEl);
            if (modal) {
                modal.hide();
            }
            $('#filter-form').submit();
        }

        $(document).on('click', '.btn-pilih-barang', function(e) {
            e.stopPropagation();
            selectBarang($(this).data('id'), $(this).data('label'));
        });

        $(document).on('click', '.lookup-row', function() {
            selectBarang($(this).data('id'), $(this).data('label'));
        });

        $('#bulan-filter-select, #tahun-filter-select').on('change', function() {
            if ($('#hidden-id-barang').val()) {
                $('#filter-form').submit();
            }
        });
    });
</script>
<?= $this->endSection() ?>
