<?= $this->extend('layout/main') ?>

<?= $this->section('content') ?>

<style>
/* Freeze Table Header untuk Data Barang Akan & Sudah Habis (Perlu Restock) */
.table-responsive-kritis {
    max-height: 440px !important;
    overflow-y: auto !important;
    overflow-x: auto !important;
    position: relative !important;
    border-radius: 8px;
}

#table-stok-menipis {
    border-collapse: separate !important;
    border-spacing: 0 !important;
    width: 100% !important;
}

#table-stok-menipis thead tr th {
    position: sticky !important;
    top: 0 !important;
    z-index: 30 !important;
    background: #0f172a !important;
    background-color: #0f172a !important;
    color: #ffffff !important;
    border-bottom: 2px solid #0284c7 !important;
    border-top: none !important;
    box-shadow: inset 0 -2px 0 #0284c7, 0 3px 6px rgba(0, 0, 0, 0.25) !important;
}
</style>

<!-- Banner Status Cabang Aktif -->
<div class="card-modern p-3 mb-4 bg-white border d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
    <div class="d-flex align-items-center gap-3">
        <div class="bg-primary text-white rounded-3 p-3 d-flex align-items-center justify-content-center shadow-sm" style="width: 48px; height: 48px;">
            <i class="bi bi-shop-window fs-4"></i>
        </div>
        <div>
            <div class="d-flex align-items-center gap-2">
                <h5 class="fw-bold mb-0 text-dark"><?= esc(session()->get('nama_cabang') ?? 'KSP Metland Cileungsi (Pusat)') ?></h5>
                <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-2 py-0" style="font-size: 0.7rem;">
                    <?= esc(session()->get('kode_cabang') ?? 'CBG-01') ?>
                </span>
            </div>
            <small class="text-muted">
                <?= esc(session()->get('role') === 'admin' ? 'Administrator Jaringan Toko' : 'Kasir Bertugas: ' . (session()->get('nama_user') ?? 'Petugas')) ?> &bull; Data transaksi, stok barang cabang, dan buku kas aktif terisolasi.
            </small>
        </div>
    </div>
    <?php if (session()->get('role') === 'admin' || session()->get('can_switch_cabang') == 1): ?>
        <a href="<?= base_url('cabang') ?>" class="btn btn-outline-primary btn-sm rounded-pill px-3 fw-semibold text-nowrap">
            <i class="bi bi-arrow-repeat me-1"></i> Beralih Cabang Toko
        </a>
    <?php endif; ?>
</div>

<!-- Baris Metrik Operasional Hari Ini -->
<div class="row g-3 mb-4">
    <!-- Omzet Hari Ini -->
    <div class="<?= session()->get('role') === 'admin' ? 'col-12 col-sm-6 col-xl-3' : 'col-12 col-sm-6 col-xl-4' ?>">
        <div class="card-modern metric-card">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <span class="text-muted small fw-semibold text-uppercase">Omzet Hari Ini</span>
                    <h3 class="fw-bold mt-2 mb-1 text-primary">Rp <?= number_format($summary['total_omzet'] ?? 0, 0, ',', '.') ?></h3>
                    <div class="d-flex flex-wrap gap-1 align-items-center mb-2">
                        <span class="badge badge-subtle-primary"><i class="bi bi-cart-check"></i> <?= $summary['total_transaksi'] ?? 0 ?> Transaksi</span>
                    </div>
                    <div class="d-flex flex-wrap gap-1 align-items-center pt-2 border-top">
                        <span class="badge bg-light text-dark border fw-normal" title="Pembayaran Tunai (Cash)"><i class="bi bi-cash text-success"></i> Cash: <strong>Rp <?= number_format($summary['omzet_cash'] ?? 0, 0, ',', '.') ?></strong></span>
                        <span class="badge bg-light text-dark border fw-normal" title="Pembayaran QRIS"><i class="bi bi-qr-code text-primary"></i> QRIS: <strong>Rp <?= number_format($summary['omzet_qris'] ?? 0, 0, ',', '.') ?></strong></span>
                        <span class="badge bg-light text-dark border fw-normal" title="Pembayaran Transfer Bank"><i class="bi bi-arrow-left-right text-info"></i> TF: <strong>Rp <?= number_format($summary['omzet_transfer'] ?? 0, 0, ',', '.') ?></strong></span>
                    </div>
                </div>
                <div class="metric-icon badge-subtle-primary align-self-start mt-1">
                    <i class="bi bi-cash-stack"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Estimasi Profit Bersih (HANYA MUNCUL JIKA ROLE ADMIN) -->
    <?php if (session()->get('role') === 'admin'): ?>
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card-modern metric-card">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <span class="text-muted small fw-semibold text-uppercase">Profit Hari Ini</span>
                    <h3 class="fw-bold mt-2 mb-1 text-success">Rp <?= number_format($summary['total_profit'] ?? 0, 0, ',', '.') ?></h3>
                    <span class="badge badge-subtle-success"><i class="bi bi-graph-up-arrow"></i> Khusus Admin</span>
                </div>
                <div class="metric-icon badge-subtle-success">
                    <i class="bi bi-piggy-bank-fill"></i>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Posisi Kas Tunai di Laci -->
    <div class="<?= session()->get('role') === 'admin' ? 'col-12 col-sm-6 col-xl-3' : 'col-12 col-sm-6 col-xl-4' ?>">
        <div class="card-modern metric-card">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <span class="text-muted small fw-semibold text-uppercase">Saldo Kas di Toko</span>
                    <h3 class="fw-bold mt-2 mb-1 text-dark">Rp <?= number_format($kas['saldo_akhir'] ?? 0, 0, ',', '.') ?></h3>
                    <div class="d-flex flex-wrap gap-1 align-items-center">
                        <span class="badge badge-subtle-warning"><i class="bi bi-safe"></i> Kas Awal: Rp <?= number_format($kas['kas_awal'] ?? 0, 0, ',', '.') ?></span>
                        <?php if (!empty($kas['penjualan_tunai'])): ?>
                            <span class="badge badge-subtle-success"><i class="bi bi-cash"></i> Cash: Rp <?= number_format($kas['penjualan_tunai'], 0, ',', '.') ?></span>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="metric-icon badge-subtle-warning">
                    <i class="bi bi-wallet2"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Volume Refill / Tukar Jerigen 5L -->
    <div class="<?= session()->get('role') === 'admin' ? 'col-12 col-sm-6 col-xl-3' : 'col-12 col-sm-6 col-xl-4' ?>">
        <div class="card-modern metric-card">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <span class="text-muted small text-uppercase fw-semibold">Tukar Jerigen 5L</span>
                    <h3 class="fw-bold mt-2 mb-1 text-info">Rp <?= number_format($summary['total_tukar_jerigen'] ?? 0, 0, ',', '.') ?></h3>
                    <span class="badge badge-subtle-primary"><i class="bi bi-recycle"></i> <?= number_format(($summary['total_tukar_jerigen'] ?? 0) / 1000, 0) ?> Jerigen ditukar</span>
                </div>
                <div class="metric-icon bg-info bg-opacity-10 text-info">
                    <i class="bi bi-arrow-repeat"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Baris Grafik & Alert Stok Menipis -->
<?php $isAdmin = (session()->get('role') === 'admin'); ?>

<?php if (!empty($posDrafts)): ?>
<!-- ========================================================================= -->
<!-- PANEL DRAFT TRANSAKSI POS PASCA-CLOSING (UNTUK DISIMPAN HARI ESOK)        -->
<!-- ========================================================================= -->
<div class="row g-4 mb-4" id="panel-draft-pos">
    <div class="col-12">
        <div class="card-modern p-4 border border-warning shadow-sm rounded-4 bg-white">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-3 pb-3 border-bottom">
                <div class="d-flex align-items-center gap-2">
                    <span class="badge bg-warning text-dark p-2 rounded-3 shadow-xs">
                        <i class="bi bi-receipt-cutoff fs-5"></i>
                    </span>
                    <div>
                        <h5 class="fw-bold mb-0 text-dark d-flex align-items-center gap-2">
                            Draft Transaksi POS (Pasca-Closing)
                            <span class="badge bg-warning text-dark rounded-pill"><?= count($posDrafts) ?> Draft</span>
                        </h5>
                        <small class="text-muted">
                            <?php if (!empty($readyDraftsCount)): ?>
                                <span class="text-danger fw-semibold"><i class="bi bi-exclamation-circle-fill me-1"></i>Terdapat <?= (int)$readyDraftsCount ?> draft hari sebelumnya yang wajib disimpan ke POS hari ini sebelum mencetak Struk Rekap Harian.</span>
                            <?php else: ?>
                                Transaksi pasca-closing hari ini tersimpan sebagai draft (tidak menambah omzet hari ini) dan siap disimpan ke POS besok.
                            <?php endif; ?>
                        </small>
                    </div>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <?php if (!empty($readyDraftsCount) && $readyDraftsCount > 1): ?>
                        <button type="button" class="btn btn-sm btn-primary fw-bold shadow-sm" id="btn-simpan-semua-draft" data-count="<?= (int)$readyDraftsCount ?>">
                            <i class="bi bi-check2-all me-1"></i> Simpan Semua ke POS Hari Ini (<?= (int)$readyDraftsCount ?>)
                        </button>
                    <?php endif; ?>
                    <a href="<?= base_url('pos') ?>" class="btn btn-sm btn-outline-secondary fw-semibold">
                        <i class="bi bi-calculator me-1"></i> Ke Layar POS
                    </a>
                </div>
            </div>

            <div class="table-responsive rounded-3 border">
                <table class="table table-hover align-middle mb-0" style="font-size: 0.85rem;">
                    <thead class="table-light text-uppercase small fw-bold">
                        <tr>
                            <th class="ps-3" style="width: 45px;">No</th>
                            <th>No. Draft &amp; Waktu</th>
                            <th>Kasir</th>
                            <th>Rincian Item</th>
                            <th class="text-center">Metode</th>
                            <th class="text-end">Total Tagihan</th>
                            <th class="text-center">Status Jadwal</th>
                            <th class="text-center pe-3 text-nowrap" style="width: 1%; white-space: nowrap;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $dNo = 1; foreach ($posDrafts as $df):
                            $isReady = !empty($df['ready_to_move']);
                            $itemsSummary = array_map(fn($it) => (float)$it['qty'] . 'x ' . $it['nama_barang'], $df['items'] ?? []);
                        ?>
                            <tr class="<?= $isReady ? 'table-warning-subtle' : '' ?>">
                                <td class="ps-3 text-muted fw-semibold"><?= $dNo++ ?></td>
                                <td>
                                    <div class="fw-bold font-monospace text-primary"><?= esc($df['no_draft']) ?></div>
                                    <small class="text-muted"><i class="bi bi-clock me-1"></i><?= date('d/m/Y H:i', strtotime($df['waktu_input'])) ?></small>
                                    <?php if ($isAdmin && !empty($df['nama_cabang'])): ?>
                                        <div><span class="badge bg-light text-dark border mt-1" style="font-size:0.68rem;"><?= esc($df['nama_cabang']) ?></span></div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="fw-semibold text-dark"><?= esc($df['nama_kasir'] ?? '-') ?></div>
                                    <?php if (!empty($df['kode_member'])): ?>
                                        <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle" style="font-size:0.68rem;">Member: <?= esc($df['kode_member']) ?></span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="small text-dark" style="max-width: 260px;">
                                        <?= esc(implode(', ', array_slice($itemsSummary, 0, 3))) ?>
                                        <?php if (count($itemsSummary) > 3): ?>
                                            <span class="text-muted">(+<?= count($itemsSummary) - 3 ?> item lainnya)</span>
                                        <?php endif; ?>
                                    </div>
                                    <small class="text-muted"><?= (int)$df['total_item'] ?> macam &bull; <?= (float)$df['total_qty'] ?> qty</small>
                                </td>
                                <td class="text-center">
                                    <span class="badge bg-light text-dark border"><?= esc($df['metode_bayar'] ?? 'Cash') ?></span>
                                </td>
                                <td class="text-end fw-bold text-dark">
                                    Rp <?= number_format((float)$df['grand_total'], 0, ',', '.') ?>
                                </td>
                                <td class="text-center">
                                    <?php if ($isReady): ?>
                                        <span class="badge bg-danger text-white px-2 py-1">
                                            <i class="bi bi-bell-fill me-1"></i>Siap Simpan Hari Ini
                                        </span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary-subtle text-secondary border px-2 py-1">
                                            <i class="bi bi-calendar-event me-1"></i>Untuk Besok (<?= date('d/m/Y', strtotime($df['tanggal_target'])) ?>)
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center pe-3 text-nowrap">
                                    <div class="d-inline-flex justify-content-center align-items-center gap-1 flex-nowrap">
                                        <a href="<?= base_url('pos/cetak-struk/' . $df['no_draft']) ?>" target="_blank" class="btn btn-xs btn-outline-secondary py-1 px-2 text-nowrap" title="Lihat / Cetak Ulang Struk Draft">
                                            <i class="bi bi-printer"></i>
                                        </a>
                                        <?php if ($isReady): ?>
                                            <button type="button"
                                                class="btn btn-xs btn-success fw-bold py-1 px-2 text-nowrap btn-simpan-draft-hari-ini"
                                                data-id="<?= (int)$df['id'] ?>"
                                                data-nodraft="<?= esc($df['no_draft']) ?>"
                                                data-total="<?= (float)$df['grand_total'] ?>"
                                                data-metode="<?= esc($df['metode_bayar'] ?? 'Cash') ?>"
                                                data-waktu="<?= date('d/m/Y H:i', strtotime($df['waktu_input'])) ?>">
                                                <i class="bi bi-save2 me-1"></i> Simpan ke POS Hari Ini
                                            </button>
                                        <?php else: ?>
                                            <button type="button" class="btn btn-xs btn-light border text-muted py-1 px-2 text-nowrap" disabled title="Draft hari ini baru dapat disimpan ke POS mulai tanggal <?= date('d/m/Y', strtotime($df['tanggal_target'])) ?>">
                                                <i class="bi bi-lock me-1"></i> Simpan
                                            </button>
                                        <?php endif; ?>
                                        <button type="button"
                                            class="btn btn-xs btn-outline-danger fw-bold py-1 px-2 text-nowrap btn-batal-draft"
                                            data-id="<?= (int)$df['id'] ?>"
                                            data-nodraft="<?= esc($df['no_draft']) ?>"
                                            data-total="<?= (float)$df['grand_total'] ?>"
                                            data-metode="<?= esc($df['metode_bayar'] ?? 'Cash') ?>"
                                            data-waktu="<?= date('d/m/Y H:i', strtotime($df['waktu_input'])) ?>"
                                            title="<?= $isAdmin ? 'Batalkan / Hapus Draft & Kembalikan Stok' : 'Batalkan Draft (Wajib Otorisasi Password Admin)' ?>">
                                            <i class="bi bi-trash"></i><?= $isAdmin ? ' Hapus' : ' Batal' ?>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>
<div class="row g-4 mb-4">
    <!-- Grafik Penjualan & Profit 7 Hari Terakhir -->
    <div class="col-12 col-lg-8">
        <div class="card-modern p-4 h-100">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <div>
                    <?php if ($isAdmin): ?>
                        <h5 class="fw-bold mb-1">Tren Penjualan &amp; Margin Profit (<span id="grafik-periode-label">7 Hari</span>)</h5>
                        <small class="text-muted" id="grafik-subtitle">Pantau pertumbuhan omzet dan laba kotor toko</small>
                    <?php else: ?>
                        <h5 class="fw-bold mb-1">Tren Penjualan (<span id="grafik-periode-label">7 Hari</span>)</h5>
                        <small class="text-muted" id="grafik-subtitle">Pantau pertumbuhan omzet harian toko</small>
                    <?php endif; ?>
                </div>

                <!-- Filter Periode Tombol Pills: 7 Hari, 1 Minggu, 1 Bulan, 1 Tahun -->
                <div class="btn-group btn-group-sm bg-light p-1 rounded-pill border shadow-sm" role="group" id="filter-grafik-group">
                    <button type="button" class="btn btn-sm btn-primary rounded-pill px-3 fw-semibold btn-filter-grafik active" data-periode="7_hari" data-label="7 Hari">7 Hari</button>
                    <button type="button" class="btn btn-sm btn-light rounded-pill px-3 fw-semibold text-secondary btn-filter-grafik" data-periode="1_minggu" data-label="1 Minggu">1 Minggu</button>
                    <button type="button" class="btn btn-sm btn-light rounded-pill px-3 fw-semibold text-secondary btn-filter-grafik" data-periode="1_bulan" data-label="1 Bulan">1 Bulan</button>
                    <button type="button" class="btn btn-sm btn-light rounded-pill px-3 fw-semibold text-secondary btn-filter-grafik" data-periode="1_tahun" data-label="1 Tahun">1 Tahun</button>
                </div>
            </div>
            <div style="height: 320px;">
                <canvas id="salesChart"></canvas>
            </div>
        </div>
    </div>

    <!-- Card Pending Update Stok (Aktif Eksekusi) -->
    <div class="col-12 col-lg-4">
        <div class="card-modern p-4 h-100 d-flex flex-column justify-content-between">
            <div>
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <div>
                        <h5 class="fw-bold mb-1 text-primary"><i class="bi bi-hourglass-split text-warning"></i> Pending Update Stok</h5>
                        <small class="text-muted">Status: Belum &amp; Sudah Approval</small>
                    </div>
                    <?php if (!empty($pendingStok) && count($pendingStok) > 0): ?>
                        <span class="badge bg-primary text-white rounded-pill px-3 py-1 fs-6"><?= count($pendingStok) ?> Item</span>
                    <?php else: ?>
                        <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-3 py-1 fs-6">0 Item</span>
                    <?php endif; ?>
                </div>

                <?php if (!empty($pendingStok)): ?>
                    <div class="d-flex flex-wrap gap-1 mb-2">
                        <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle py-1 px-2" style="font-size: 0.70rem;">
                            <i class="bi bi-clock-history me-1"></i><?= $countPendingBelumSetuju ?? 0 ?> Belum Approval
                        </span>
                        <span class="badge bg-success-subtle text-success border border-success-subtle py-1 px-2" style="font-size: 0.70rem;">
                            <i class="bi bi-check-circle-fill me-1"></i><?= $countPendingSetuju ?? 0 ?> Menunggu Stok Habis
                        </span>
                    </div>
                <?php endif; ?>

                <?php if (empty($pendingStok)): ?>
                    <div class="text-center py-5 text-muted">
                        <i class="bi bi-check-circle-fill text-success fs-1"></i>
                        <p class="mt-2 mb-0 fw-semibold text-dark">Tidak Ada Pending Stok</p>
                        <small class="text-muted">Semua update stok &amp; harga baru dalam kondisi aman / telah disetujui.</small>
                    </div>
                <?php else: ?>
                    <div class="list-group list-group-flush overflow-auto" style="max-height: 250px;">
                        <?php foreach (array_slice($pendingStok, 0, 10) as $item): 
                            $statusPersetujuan = trim($item['status_persetujuan'] ?? 'Belum Setuju');
                            $statusLower = strtolower($statusPersetujuan);
                            $isBelum = ($statusLower === '' || $statusLower === 'belum setuju' || str_contains($statusLower, 'tolak') || str_contains($statusLower, 'batal') || !str_contains($statusLower, 'setuju'));
                            $stokToko = (float)($item['stok_master_saat_ini'] ?? 0);
                            $stokLamaEst = isset($item['stok_lama_estimasi']) ? (float)$item['stok_lama_estimasi'] : null;
                        ?>
                            <div class="list-group-item px-0 py-2 border-bottom d-flex justify-content-between align-items-center">
                                <div class="me-2 text-truncate">
                                    <div class="fw-semibold text-dark small text-truncate" style="max-width: 175px;" title="<?= esc($item['nama_barang']) ?>"><?= esc($item['nama_barang']) ?></div>
                                    <div class="d-flex align-items-center gap-1 mt-1">
                                        <?php if ($isBelum): ?>
                                            <span class="badge bg-warning text-dark py-0 px-1" style="font-size: 0.65rem;">Belum Setuju</span>
                                        <?php else: ?>
                                            <span class="badge bg-success text-white py-0 px-1" style="font-size: 0.65rem;">Setuju</span>
                                            <span class="badge bg-danger-subtle text-danger border border-danger-subtle py-0 px-1" style="font-size: 0.65rem;">Tunggu Habis</span>
                                        <?php endif; ?>
                                        <small class="text-muted font-monospace" style="font-size: 0.68rem;"><?= esc($item['id_barang']) ?></small>
                                    </div>
                                </div>
                                <div class="text-end text-nowrap">
                                    <span class="badge bg-primary text-white fw-bold fs-7">
                                        +<?= (float)$item['stok_pending'] ?> <?= esc($item['satuan'] ?? 'Pcs') ?>
                                    </span>
                                    <?php if ($isAdmin): ?>
                                        <div class="text-muted mt-1" style="font-size: 0.68rem;">
                                            Sisa Cabang: <strong><?= number_format($stokToko, 0, ',', '.') ?></strong>
                                            <?php if ($stokLamaEst !== null): ?>
                                                · Lama: <strong class="<?= $stokLamaEst <= 0 ? 'text-danger' : 'text-dark' ?>"><?= number_format(max(0, $stokLamaEst), 0, ',', '.') ?></strong>
                                            <?php endif; ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <div class="pt-3 border-top mt-2">
                <a href="<?= base_url('pending-stok') ?>" class="btn btn-outline-primary btn-sm w-100 fw-bold d-flex align-items-center justify-content-center gap-1 shadow-sm">
                    <i class="bi bi-box-arrow-up-right me-1"></i> Buka Layar Pending Update Stok (<?= count($pendingStok ?? []) ?>)
                </a>
            </div>
        </div>
    </div>
</div>

<!-- ========================================================================= -->
<!-- TABEL DATA BARANG AKAN & SUDAH HABIS (PERLU RESTOCK SEGERA)               -->
<!-- ========================================================================= -->
<div class="row g-4 mb-4" id="section-tabel-stok-menipis">
    <div class="col-12">
        <div class="card-modern p-4 border shadow-sm rounded-4 bg-white">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-3 pb-3 border-bottom">
                <div>
                    <div class="d-flex align-items-center gap-2">
                        <span class="badge bg-danger p-2 rounded-3 text-white shadow-xs">
                            <i class="bi bi-exclamation-triangle-fill fs-6"></i>
                        </span>
                        <div>
                            <h5 class="fw-bold mb-0 text-dark">Data Barang Akan &amp; Sudah Habis (Perlu Restock)</h5>
                            <small class="text-muted">
                                Prioritas barang dari pembelian <strong>1 tahun terakhir</strong> (urut frekuensi restock terbanyak) pada cabang 
                                <strong class="text-primary font-monospace"><?= esc(session()->get('nama_cabang') ?? 'KSP Metland Cileungsi (Pusat)') ?></strong>
                            </small>
                        </div>
                    </div>
                </div>

                <!-- Kontrol Filter & Pencarian Cepat -->
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <div class="btn-group btn-group-sm" role="group" id="filter-stok-kritis-pills">
                        <button type="button" class="btn btn-outline-secondary active btn-filter-stok" data-type="all">
                            Semua <span class="badge bg-secondary ms-1"><?= count($stokMenipis) ?></span>
                        </button>
                        <button type="button" class="btn btn-outline-danger btn-filter-stok" data-type="habis">
                            <i class="bi bi-x-circle-fill me-1"></i> Stok 0 (Kosong)
                            <span class="badge bg-danger ms-1"><?= count(array_filter($stokMenipis, fn($i) => (float)$i['stok'] <= 0)) ?></span>
                        </button>
                        <button type="button" class="btn btn-outline-warning text-dark btn-filter-stok" data-type="menipis">
                            <i class="bi bi-hourglass-bottom me-1"></i> Menipis (&le; Min)
                            <span class="badge bg-warning text-dark ms-1"><?= count(array_filter($stokMenipis, fn($i) => (float)$i['stok'] > 0 && (float)$i['stok'] <= (float)$i['min_stok'])) ?></span>
                        </button>
                    </div>

                    <div class="input-group input-group-sm" style="width: 220px;">
                        <span class="input-group-text bg-light text-muted border"><i class="bi bi-search"></i></span>
                        <input type="text" id="input-cari-stok-kritis" class="form-control" placeholder="Cari barang / kode..." autocomplete="off">
                    </div>

                    <?php if (session()->get('role') === 'admin'): ?>
                        <a href="<?= base_url('pembelian/tambah') ?>" class="btn btn-sm btn-primary fw-bold text-nowrap shadow-xs">
                            <i class="bi bi-cart-plus me-1"></i> Buat Restock
                        </a>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Tabel Data -->
            <div class="table-responsive rounded-3 border table-responsive-kritis">
                <table class="table table-hover align-middle mb-0" id="table-stok-menipis" style="font-size: 0.85rem;">
                    <thead class="table-dark small text-uppercase fw-bold">
                        <tr>
                            <th style="width: 50px;" class="text-center">No</th>
                            <th style="width: 55px;" class="text-center">Foto</th>
                            <th style="width: 110px;">ID Barang</th>
                            <th>Nama Barang</th>
                            <th style="width: 130px;">Kategori</th>
                            <th style="width: 85px;">Satuan</th>
                            <?php if ($isAdmin): ?>
                                <th class="text-center" style="width: 100px;">Stok Saat Ini</th>
                            <?php endif; ?>
                            <th class="text-center" style="width: 90px;">Min. Stok</th>
                            <th class="text-center" style="width: 115px;">Restock 1 Thn</th>
                            <th style="width: 160px;">Supplier Utama</th>
                            <th class="text-center" style="width: 100px;">Status</th>
                            <?php if ($isAdmin): ?>
                                <th class="text-center" style="width: 90px;">Aksi</th>
                            <?php endif; ?>
                        </tr>
                    </thead>
                    <tbody id="tbody-stok-menipis">
                        <?php if (empty($stokMenipis)): ?>
                            <tr>
                                <td colspan="<?= $isAdmin ? '12' : '10' ?>" class="text-center py-5 text-muted">
                                    <i class="bi bi-check-circle-fill text-success fs-1 mb-2 d-block"></i>
                                    <strong>Semua Stok Barang Aman!</strong>
                                    <div class="small">Tidak ada produk yang habis atau di bawah batas minimum stok saat ini.</div>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php 
                            $no = 1;
                            foreach ($stokMenipis as $item): 
                                $stok = (float)($item['stok'] ?? 0);
                                $minStok = (float)($item['min_stok'] ?? 5);
                                $isHabis = ($stok <= 0);
                                $rowType = $isHabis ? 'habis' : 'menipis';
                                $imgSrc = !empty($item['gambar']) ? base_url('uploads/barang/' . $item['gambar']) : null;
                            ?>
                                <tr class="row-stok-kritis" data-type="<?= $rowType ?>" data-search="<?= strtolower(esc($item['id_barang'] . ' ' . $item['nama_barang'] . ' ' . ($item['nama_kategori'] ?? '') . ' ' . ($item['nama_supplier'] ?? ''))) ?>">
                                    <td class="text-center text-muted fw-semibold"><?= $no++ ?></td>
                                    <td class="text-center">
                                        <?php if ($imgSrc): ?>
                                            <img src="<?= $imgSrc ?>" alt="<?= esc($item['nama_barang']) ?>" data-zoom-title="<?= esc($item['nama_barang']) ?>" class="rounded border shadow-xs img-zoom-hover" style="width: 32px; height: 32px; object-fit: cover; cursor: zoom-in;" title="Klik untuk perbesar foto (Popup)" onerror="this.style.display='none'">
                                        <?php else: ?>
                                            <div class="rounded border bg-light d-flex align-items-center justify-content-center text-muted mx-auto" style="width: 32px; height: 32px; font-size: 0.75rem;">
                                                <i class="bi bi-image"></i>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="font-monospace fw-bold text-dark"><?= esc($item['id_barang']) ?></td>
                                    <td>
                                        <div class="fw-semibold text-dark text-truncate" style="max-width: 260px;" title="<?= esc($item['nama_barang']) ?>">
                                            <?= esc($item['nama_barang']) ?>
                                        </div>
                                        <?php if (!empty($item['barcode'])): ?>
                                            <small class="text-muted font-monospace"><i class="bi bi-upc-scan"></i> <?= esc($item['barcode']) ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <td><span class="badge bg-light text-dark border"><?= esc($item['nama_kategori'] ?? 'Umum') ?></span></td>
                                    <td><span class="badge bg-secondary-subtle text-secondary"><?= esc($item['satuan'] ?? 'PCS') ?></span></td>
                                    <?php if ($isAdmin): ?>
                                        <td class="text-center">
                                            <?php if ($isHabis): ?>
                                                <span class="badge bg-danger fs-6 px-2 py-1 shadow-xs">0</span>
                                            <?php else: ?>
                                                <span class="badge bg-warning text-dark fs-6 px-2 py-1 shadow-xs"><?= $stok ?></span>
                                            <?php endif; ?>
                                        </td>
                                    <?php endif; ?>
                                    <td class="text-center font-monospace text-muted fw-semibold"><?= $minStok ?></td>
                                    <td class="text-center">
                                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle fw-bold">
                                            <?= (int)($item['freq_restock'] ?? 0) ?>x Beli
                                        </span>
                                        <?php if (!empty($item['last_restock'])): ?>
                                            <div class="text-muted" style="font-size: 0.68rem;">Terakhir: <?= date('d/m/y', strtotime($item['last_restock'])) ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="small text-truncate" style="max-width: 150px;" title="<?= esc($item['nama_supplier'] ?? '-') ?>">
                                            <i class="bi bi-truck text-muted me-1"></i><?= esc($item['nama_supplier'] ?? 'Supplier Umum') ?>
                                        </div>
                                    </td>
                                    <td class="text-center">
                                        <?php if ($isHabis): ?>
                                            <span class="badge bg-danger-subtle text-danger border border-danger-subtle small fw-bold">
                                                <i class="bi bi-x-circle me-1"></i> Habis
                                            </span>
                                        <?php else: ?>
                                            <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle small fw-bold">
                                                <i class="bi bi-exclamation-triangle me-1"></i> Menipis
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <?php if (session()->get('role') === 'admin'): ?>
                                        <td class="text-center">
                                            <a href="<?= base_url('pembelian/tambah') ?>" class="btn btn-xs btn-outline-primary py-1 px-2 rounded" title="Buat Pesanan Restock">
                                                <i class="bi bi-cart-plus me-1"></i> Restock
                                            </a>
                                        </td>
                                    <?php endif; ?>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <div class="d-flex justify-content-between align-items-center mt-3 pt-2 text-muted small">
                <div>
                    Menampilkan <span id="count-visible-kritis" class="fw-bold text-dark"><?= count($stokMenipis) ?></span> dari total <span class="fw-bold text-dark"><?= count($stokMenipis) ?></span> item kritis/menipis.
                </div>
                <div class="d-flex gap-3">
                    <span class="d-flex align-items-center gap-1"><span class="badge bg-danger p-1 rounded-circle"> </span> Stok Habis (0)</span>
                    <span class="d-flex align-items-center gap-1"><span class="badge bg-warning p-1 rounded-circle"> </span> Stok Menipis (&le; Batas Min)</span>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Baris Tabel Operasional: Top Produk Terlaris & Top Member -->
<div class="row g-4">
    <!-- Top 5 Produk Terlaris -->
    <div class="col-12 col-md-6">
        <div class="card-modern p-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="fw-bold mb-0"><i class="bi bi-trophy-fill text-warning me-2"></i>Produk Terlaris</h5>
                <small class="text-muted">Berdasarkan volume penjualan</small>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light small">
                        <tr>
                            <th>Nama Barang</th>
                            <th class="text-center">Qty Terjual</th>
                            <th class="text-end">Total Nilai</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($topProduk)): ?>
                            <tr><td colspan="3" class="text-center text-muted py-3">Belum ada transaksi hari ini</td></tr>
                        <?php else: ?>
                            <?php foreach ($topProduk as $tp): ?>
                                <tr>
                                    <td>
                                        <div class="fw-semibold small"><?= esc($tp['nama_barang']) ?></div>
                                        <small class="text-muted"><?= esc($tp['id_barang']) ?></small>
                                    </td>
                                    <td class="text-center fw-bold text-primary"><?= (int) $tp['total_qty'] ?></td>
                                    <td class="text-end fw-semibold text-dark">Rp <?= number_format($tp['total_nilai'], 0, ',', '.') ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Top Member / Pelanggan Terloyal -->
    <div class="col-12 col-md-6">
        <div class="card-modern p-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="fw-bold mb-0"><i class="bi bi-star-fill text-warning me-2"></i>Member / Pelanggan Terbaik</h5>
                <a href="<?= base_url('member') ?>" class="small text-primary text-decoration-none">Lihat Semua <i class="bi bi-chevron-right"></i></a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light small">
                        <tr>
                            <th>Nama Member</th>
                            <th class="text-center">Poin</th>
                            <th class="text-end">Total Belanja</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($topMember)): ?>
                            <tr><td colspan="3" class="text-center text-muted py-3">Belum ada data member</td></tr>
                        <?php else: ?>
                            <?php foreach ($topMember as $tm): ?>
                                <tr>
                                    <td>
                                        <div class="fw-semibold small"><?= esc($tm['nama']) ?></div>
                                        <small class="text-muted"><i class="bi bi-telephone"></i> <?= esc($tm['telepon'] ?? '-') ?></small>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-warning-subtle text-warning-emphasis"><i class="bi bi-gem"></i> <?= (int) $tm['point'] ?> Pts</span>
                                    </td>
                                    <td class="text-end fw-bold text-success">Rp <?= number_format($tm['total_belanja'], 0, ',', '.') ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
    const initialLabels = <?= json_encode(array_column($grafik, 'label')) ?>;
    const initialOmzet = <?= json_encode(array_column($grafik, 'omzet')) ?>;
    const initialProfit = <?= json_encode((session()->get('role') === 'admin') ? array_column($grafik, 'profit') : []) ?>;
    const isAdmin = <?= session()->get('role') === 'admin' ? 'true' : 'false' ?>;

    const ctx = document.getElementById('salesChart').getContext('2d');
    const datasets = [
        {
            label: 'Omzet Penjualan (Rp)',
            data: initialOmzet,
            borderColor: '#0284c7',
            backgroundColor: 'rgba(2, 132, 199, 0.1)',
            borderWidth: 3,
            fill: true,
            tension: 0.35,
            pointRadius: 4,
        }
    ];

    if (isAdmin) {
        datasets.push({
            label: 'Margin Profit (Rp)',
            data: initialProfit,
            borderColor: '#10b981',
            backgroundColor: 'rgba(16, 185, 129, 0.1)',
            borderWidth: 3,
            fill: true,
            tension: 0.35,
            pointRadius: 4,
        });
    }

    const salesChart = new Chart(ctx, {
        type: 'line',
        data: {
            labels: initialLabels,
            datasets: datasets
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'top',
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            let val = context.parsed.y || 0;
                            return context.dataset.label + ': Rp ' + new Intl.NumberFormat('id-ID').format(val);
                        }
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: function(val) {
                            return 'Rp ' + (val / 1000) + 'k';
                        }
                    }
                }
            }
        }
    });

    // Handle Perubahan Filter Periode: 7 Hari, 1 Minggu, 1 Bulan, 1 Tahun
    document.querySelectorAll('.btn-filter-grafik').forEach(btn => {
        btn.addEventListener('click', function() {
            const periode = this.getAttribute('data-periode');
            const labelText = this.getAttribute('data-label');

            // Update status visual tombol aktif
            document.querySelectorAll('.btn-filter-grafik').forEach(b => {
                b.className = 'btn btn-sm btn-light rounded-pill px-3 fw-semibold text-secondary btn-filter-grafik';
            });
            this.className = 'btn btn-sm btn-primary rounded-pill px-3 fw-semibold btn-filter-grafik active';

            // Update teks label periode pada judul
            const labelSpan = document.getElementById('grafik-periode-label');
            if (labelSpan) {
                labelSpan.innerText = labelText;
            }

            // Animasi transparan saat memuat data baru
            const chartCanvas = document.getElementById('salesChart');
            chartCanvas.style.opacity = '0.4';

            fetch('<?= base_url('dashboard/grafik') ?>?periode=' + periode)
                .then(res => res.json())
                .then(data => {
                    chartCanvas.style.opacity = '1';
                    if (data && data.status === 'success') {
                        salesChart.data.labels = data.labels;
                        salesChart.data.datasets[0].data = data.omzet;
                        if (isAdmin && salesChart.data.datasets[1]) {
                            salesChart.data.datasets[1].data = data.profit;
                        }
                        salesChart.update();
                    }
                })
                .catch(err => {
                    chartCanvas.style.opacity = '1';
                    console.error('Gagal memuat data grafik periode:', err);
                });
        });
    });

    // =========================================================================
    // Filter & Pencarian Cepat Tabel Stok Menipis & Habis
    // =========================================================================
    let activeStokType = 'all';

    $('.btn-filter-stok').on('click', function() {
        $('.btn-filter-stok').removeClass('active');
        $(this).addClass('active');
        activeStokType = $(this).data('type');
        filterTableStokKritis();
    });

    $('#input-cari-stok-kritis').on('keyup input', function() {
        filterTableStokKritis();
    });

    function filterTableStokKritis() {
        const keyword = ($('#input-cari-stok-kritis').val() || '').toLowerCase().trim();
        let visibleCount = 0;

        $('.row-stok-kritis').each(function() {
            const rowType = $(this).data('type');
            const rowSearch = $(this).data('search') || '';

            const matchType = (activeStokType === 'all' || rowType === activeStokType);
            const matchSearch = (!keyword || rowSearch.indexOf(keyword) !== -1);

            if (matchType && matchSearch) {
                $(this).show();
                visibleCount++;
            } else {
                $(this).hide();
            }
        });

        $('#count-visible-kritis').text(visibleCount);
    }

    // Simpan 1 Draft Transaksi Pasca-Closing ke POS Hari Ini (dengan Popup Konfirmasi)
    $(document).on('click', '.btn-simpan-draft-hari-ini', function() {
        const $btn = $(this);
        const idDraft = $btn.data('id');
        const noDraft = $btn.data('nodraft');
        const total = parseFloat($btn.data('total') || 0);
        const metode = $btn.data('metode') || 'Cash';
        const waktu = $btn.data('waktu') || '-';

        Swal.fire({
            icon: 'question',
            title: 'Konfirmasi Simpan ke POS Hari Ini',
            html: `
                <div class="text-start small bg-light border rounded-3 p-3 mb-2">
                    <div><strong>No. Draft:</strong> <span class="font-monospace">${noDraft}</span></div>
                    <div><strong>Waktu Transaksi:</strong> ${waktu}</div>
                    <div><strong>Metode Bayar:</strong> ${metode}</div>
                    <div><strong>Total Tagihan:</strong> <span class="text-primary fw-bold">Rp ${total.toLocaleString('id-ID')}</span></div>
                </div>
                <p class="small text-muted mb-0">
                    Transaksi akan dipindahkan ke pembukuan POS hari ini dengan Nomor Faktur resmi hari ini.<br>
                    <strong>Stok tidak dipotong ulang</strong> karena sudah terpotong saat Draft dibuat.
                </p>
            `,
            showCancelButton: true,
            confirmButtonText: '<i class="bi bi-check-circle me-1"></i> Ya, Simpan ke POS Hari Ini!',
            cancelButtonText: 'Batal',
            confirmButtonColor: '#198754'
        }).then((res) => {
            if (!res.isConfirmed) return;
            $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span> Menyimpan...');
            $.post('<?= base_url('pos/simpan-draft-hari-ini') ?>', { id_draft: idDraft }, function(resp) {
                if (resp.status === 'success') {
                    Swal.fire('Berhasil Disimpan!', resp.message, 'success').then(() => {
                        window.location.reload();
                    });
                } else {
                    $btn.prop('disabled', false).html('<i class="bi bi-save2 me-1"></i> Simpan ke POS Hari Ini');
                    Swal.fire('Gagal', resp.message || 'Gagal memindahkan Draft.', 'error');
                }
            }).fail(function(xhr) {
                $btn.prop('disabled', false).html('<i class="bi bi-save2 me-1"></i> Simpan ke POS Hari Ini');
                Swal.fire('Gagal', xhr.responseJSON?.message || 'Terjadi kesalahan saat menyimpan Draft.', 'error');
            });
        });
    });

    // Simpan Semua Draft Hari Sebelumnya ke POS Hari Ini
    $('#btn-simpan-semua-draft').on('click', function() {
        const $btn = $(this);
        const count = $btn.data('count');

        Swal.fire({
            icon: 'question',
            title: 'Simpan Semua Draft ke POS Hari Ini?',
            html: `Yakin ingin memindahkan <strong>${count} transaksi Draft</strong> hari sebelumnya ke pembukuan POS hari ini sekaligus?`,
            showCancelButton: true,
            confirmButtonText: '<i class="bi bi-check2-all me-1"></i> Ya, Simpan Semua!',
            cancelButtonText: 'Batal',
            confirmButtonColor: '#2563eb'
        }).then((res) => {
            if (!res.isConfirmed) return;
            $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span> Memproses...');
            $.post('<?= base_url('pos/simpan-semua-draft') ?>', {}, function(resp) {
                if (resp.status === 'success') {
                    Swal.fire('Semua Draft Disimpan!', resp.message, 'success').then(() => {
                        window.location.reload();
                    });
                } else {
                    $btn.prop('disabled', false).html('<i class="bi bi-check2-all me-1"></i> Simpan Semua ke POS Hari Ini');
                    Swal.fire('Gagal', resp.message || 'Gagal menyimpan semua Draft.', 'error');
                }
            }).fail(function(xhr) {
                $btn.prop('disabled', false).html('<i class="bi bi-check2-all me-1"></i> Simpan Semua ke POS Hari Ini');
                Swal.fire('Gagal', xhr.responseJSON?.message || 'Terjadi kesalahan sistem.', 'error');
            });
        });
    });

    // Batalkan / Hapus Draft Transaksi POS (Kembalikan Stok, Poin Member & Voucher; Kasir wajib Password Admin)
    $(document).on('click', '.btn-batal-draft', function() {
        const $btn = $(this);
        const idDraft = $btn.data('id');
        const noDraft = $btn.data('nodraft');
        const total = parseFloat($btn.data('total') || 0);
        const metode = $btn.data('metode') || 'Cash';
        const waktu = $btn.data('waktu') || '-';
        const summaryHtml = `
            <div class="text-start small bg-light border rounded-3 p-3 mb-2">
                <div><strong>No. Draft:</strong> <span class="font-monospace">${noDraft}</span></div>
                <div><strong>Waktu Transaksi:</strong> ${waktu}</div>
                <div><strong>Metode Bayar:</strong> ${metode}</div>
                <div><strong>Total Tagihan:</strong> <span class="text-danger fw-bold">Rp ${total.toLocaleString('id-ID')}</span></div>
            </div>
            <p class="small text-muted mb-0">
                Pembatalan ini akan mengubah status draft menjadi <strong>Dibatalkan</strong> serta <strong>mengembalikan stok barang, kartu stok, poin member, dan voucher</strong> (jika digunakan).
            </p>
        `;

        const eksekusiBatalDraft = (passwordAdmin) => {
            $btn.prop('disabled', true);
            Swal.fire({
                title: 'Membatalkan Draft...',
                text: 'Mengembalikan stok barang dan memulihkan data...',
                allowOutsideClick: false,
                didOpen: () => { Swal.showLoading(); }
            });
            $.post('<?= base_url('pos/batal-draft') ?>', {
                id_draft: idDraft,
                password_admin: passwordAdmin || ''
            }, function(resp) {
                if (resp.status === 'success') {
                    Swal.fire('Draft Dibatalkan!', resp.message, 'success').then(() => {
                        window.location.reload();
                    });
                } else {
                    $btn.prop('disabled', false);
                    Swal.fire('Gagal!', resp.message || 'Gagal membatalkan Draft.', 'error');
                }
            }).fail(function(xhr) {
                $btn.prop('disabled', false);
                Swal.fire('Akses Ditolak / Gagal!', xhr.responseJSON?.message || 'Gagal membatalkan Draft.', 'error');
            });
        };

        if (isAdmin) {
            Swal.fire({
                icon: 'warning',
                title: 'Konfirmasi Hapus / Batalkan Draft?',
                html: summaryHtml,
                showCancelButton: true,
                confirmButtonText: '<i class="bi bi-trash3 me-1"></i> Ya, Batalkan & Kembalikan Stok!',
                cancelButtonText: 'Batal',
                confirmButtonColor: '#dc2626'
            }).then((res) => {
                if (res.isConfirmed) {
                    eksekusiBatalDraft('');
                }
            });
        } else {
            Swal.fire({
                icon: 'warning',
                title: 'Otorisasi Admin Diperlukan',
                html: summaryHtml + `
                    <div class="alert alert-warning p-2 small mt-2 mb-2 text-start">
                        <i class="bi bi-shield-lock-fill me-1"></i>Karena stok sudah terpotong, pembatalan dari akun <strong>Kasir</strong> wajib memasukkan <strong>Password Admin / Owner</strong>.
                    </div>
                    <input type="password" id="swal-batal-draft-admin-pw" class="form-control" placeholder="Masukkan Password Admin / Owner..." autocomplete="off">
                `,
                showCancelButton: true,
                confirmButtonText: '<i class="bi bi-shield-check me-1"></i> Otorisasi & Batalkan Draft',
                cancelButtonText: 'Batal',
                confirmButtonColor: '#dc2626',
                didOpen: () => {
                    const inp = document.getElementById('swal-batal-draft-admin-pw');
                    if (inp) inp.focus();
                },
                preConfirm: () => {
                    const pw = (document.getElementById('swal-batal-draft-admin-pw')?.value || '').trim();
                    if (!pw) {
                        Swal.showValidationMessage('Password Admin wajib diisi!');
                        return false;
                    }
                    return pw;
                }
            }).then((res) => {
                if (res.isConfirmed) {
                    eksekusiBatalDraft(res.value);
                }
            });
        }
    });
</script>
<?= $this->endSection() ?>

