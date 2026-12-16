<?= $this->extend('layout/main') ?>

<?= $this->section('content') ?>

<div class="d-flex flex-column flex-xl-row justify-content-between align-items-xl-center gap-3 mb-4">
    <div>
        <h4 class="fw-bold mb-1 text-dark"><i class="bi bi-wallet2 text-success me-2"></i>Buku Kas &amp; Biaya Operasional Toko</h4>
        <p class="text-muted small mb-0">Catat dan pantau seluruh pemasukan/pengeluaran rutin toko serta saldo kas riil toko.</p>
    </div>
    <div class="d-flex flex-wrap align-items-center justify-content-start justify-content-xl-end gap-2">
        <!-- Quick Print Laporan Harian Sesuai Tanggal (Warisan Kemudahan Program Lama) -->
        <div class="d-flex align-items-center gap-1 bg-white p-1 rounded-pill border shadow-sm" title="Pilih tanggal untuk melihat/cetak struk laporan harian toko (seperti di program lama)">
            <span class="small fw-semibold text-muted ps-2"><i class="bi bi-calendar-event me-1 text-primary"></i>Tgl:</span>
            <input type="date" id="tgl_print_laporan_harian" class="form-control form-control-sm border-0 bg-transparent px-1" value="<?= date('Y-m-d', strtotime('-1 day')) ?>" style="width: 125px; font-size: 0.85rem;">
            <button type="button" class="btn btn-dark btn-sm rounded-pill px-3 fw-bold text-nowrap" id="btn_print_laporan_keuangan">
                <i class="bi bi-receipt me-1 text-warning"></i> Print Laporan Harian
            </button>
        </div>

        <?php if (session()->get('role') === 'admin'): ?>
        <a href="<?= base_url('laporan/arus-kas') ?>" class="btn btn-outline-success rounded-pill px-3 shadow-sm fw-bold text-nowrap">
            <i class="bi bi-cash-coin me-1"></i> Laporan Arus Kas &amp; Aset
        </a>
        <?php endif; ?>

        <!-- Tombol Aksi Mutasi Kas: Masuk & Keluar Berdampingan Selaras -->
        <div class="d-inline-flex gap-2">
            <button type="button" class="btn btn-success rounded-pill px-3 shadow-sm fw-bold text-nowrap" data-bs-toggle="modal" data-bs-target="#modalKasMasuk">
                <i class="bi bi-plus-circle me-1"></i> Catat Kas Masuk
            </button>
            <button type="button" class="btn btn-danger rounded-pill px-3 shadow-sm fw-bold text-nowrap" data-bs-toggle="modal" data-bs-target="#modalBiayaKeluar">
                <i class="bi bi-dash-circle me-1"></i> Catat Biaya Pengeluaran
            </button>
        </div>
    </div>
</div>

<?php if (session()->getFlashdata('success')): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="bi bi-check-circle me-2"></i><?= session()->getFlashdata('success') ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if (session()->getFlashdata('error')): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <i class="bi bi-exclamation-triangle me-2"></i><?= session()->getFlashdata('error') ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<!-- Baris Metrik Kas & Laba Riil -->
<div class="row g-3 mb-4">
    <!-- Saldo Kas Hari Ini -->
    <div class="col-12 col-md-4">
        <div class="card-modern p-3 border-start border-4 border-success">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <span class="text-muted small text-uppercase fw-semibold">Saldo Kas di Toko Hari Ini</span>
                    <h3 class="fw-bold mt-1 mb-0 text-success">Rp <?= number_format($saldo_kas_hari_ini, 0, ',', '.') ?></h3>
                    <small class="text-muted">Kas Awal + Penjualan Tunai - Beban Hari Ini</small>
                </div>
                <div class="bg-success bg-opacity-10 text-success p-3 rounded-circle">
                    <i class="bi bi-cash-coin fs-3"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Total Pengeluaran Biaya Periode Ini -->
    <div class="col-12 col-md-4">
        <div class="card-modern p-3 border-start border-4 border-danger">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <span class="text-muted small text-uppercase fw-semibold">Biaya Toko (Periode Ini)</span>
                    <h3 class="fw-bold mt-1 mb-0 text-danger">Rp <?= number_format($total_keluar, 0, ',', '.') ?></h3>
                    <small class="text-muted">Total biaya operasional keluar</small>
                </div>
                <div class="bg-danger bg-opacity-10 text-danger p-3 rounded-circle">
                    <i class="bi bi-receipt-cutoff fs-3"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Laba Bersih Riil Toko (Khusus Admin) -->
    <div class="col-12 col-md-4">
        <div class="card-modern p-3 border-start border-4 border-primary">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <span class="text-muted small text-uppercase fw-semibold">
                        <?= session()->get('role') === 'admin' ? 'Laba Bersih Riil Toko' : 'Total Pemasukan Kas' ?>
                    </span>
                    <?php if (session()->get('role') === 'admin'): ?>
                        <h3 class="fw-bold mt-1 mb-0 text-primary">Rp <?= number_format($laba_bersih_riil, 0, ',', '.') ?></h3>
                        <small class="text-muted">Margin Kotor - Beban Operasional Toko</small>
                    <?php else: ?>
                        <h3 class="fw-bold mt-1 mb-0 text-primary">Rp <?= number_format($total_masuk, 0, ',', '.') ?></h3>
                        <small class="text-muted">Akumulasi uang masuk periode ini</small>
                    <?php endif; ?>
                </div>
                <div class="bg-primary bg-opacity-10 text-primary p-3 rounded-circle">
                    <i class="bi bi-graph-up-arrow fs-3"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Filter Periode & Tabel Arus Kas -->
<div class="card-modern p-4">
    <form action="<?= base_url('keuangan') ?>" method="GET" class="row g-2 align-items-center mb-4">
        <div class="col-12 col-md-3">
            <label class="small fw-bold text-muted">Dari Tanggal</label>
            <input type="date" name="tgl_mulai" class="form-control form-control-sm" value="<?= esc($tgl_mulai) ?>">
        </div>
        <div class="col-12 col-md-3">
            <label class="small fw-bold text-muted">Sampai Tanggal</label>
            <input type="date" name="tgl_selesai" class="form-control form-control-sm" value="<?= esc($tgl_selesai) ?>">
        </div>
        <?php if (!empty($is_admin)): ?>
        <div class="col-12 col-md-3">
            <label class="small fw-bold text-muted"><i class="bi bi-shop me-1 text-primary"></i>Cabang Operasional</label>
            <select name="id_cabang" class="form-select form-select-sm">
                <option value="semua" <?= ($filter_cabang === 'semua') ? 'selected' : '' ?>>-- Semua Cabang --</option>
                <?php foreach ($cabang_list as $cb): ?>
                    <option value="<?= $cb['id'] ?>" <?= ((string)$filter_cabang === (string)$cb['id']) ? 'selected' : '' ?>>
                        <?= esc($cb['nama_cabang']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <?php else: ?>
        <div class="col-12 col-md-3">
            <label class="small fw-bold text-muted"><i class="bi bi-shop me-1 text-success"></i>Cabang Kasir</label>
            <div class="badge bg-light text-dark border p-2 w-100 text-truncate text-start d-flex align-items-center gap-1" style="height: 31px;">
                <i class="bi bi-lock-fill text-muted"></i>
                <span class="text-truncate"><?= esc(session()->get('nama_cabang') ?? 'KSP Pusat') ?></span>
            </div>
        </div>
        <?php endif; ?>
        <div class="col-12 col-md-3 mt-md-4 d-flex gap-2">
            <button type="submit" class="btn btn-primary btn-sm w-100 rounded-pill fw-semibold d-inline-flex align-items-center justify-content-center" style="height: 31px;">
                <i class="bi bi-funnel me-1"></i> Terapkan Filter
            </button>
            <a href="<?= base_url('keuangan') ?>" class="btn btn-outline-secondary btn-sm rounded-pill d-inline-flex align-items-center justify-content-center px-2 flex-shrink-0" title="Reset Filter" style="height: 31px; width: 36px;">
                <i class="bi bi-arrow-counterclockwise"></i>
            </a>
        </div>
    </form>

    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0" id="table-keuangan">
            <thead class="table-light small text-uppercase">
                <tr>
                    <th>Waktu / Tanggal</th>
                    <th>Jenis Arus Kas</th>
                    <th>Nama Pengeluaran / Pemasukan</th>
                    <th>Keterangan / Catatan</th>
                    <th class="text-end">Nominal (Rp)</th>
                    <th>Petugas</th>
                    <th class="text-center" style="width: 100px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($transaksi_list)): ?>
                    <?php foreach ($transaksi_list as $t): ?>
                        <?php
                            $isKasAwal = ($t['jenis_keuangan'] === 'Kas Awal');
                            $isPenjualan = ($t['jenis_keuangan'] === 'Pemasukan' && (stripos($t['nama_keuangan'], 'Penjualan') !== false || stripos($t['nama_keuangan'], 'J2') !== false || stripos($t['keterangan'] ?? '', 'Kasir') !== false));
                            $isLocked = !empty($t['is_locked']);
                        ?>
                        <tr>
                            <td class="small"><?= date('d/m/Y H:i', strtotime($t['tanggal'])) ?></td>
                            <td>
                                <?php if ($t['jenis_keuangan'] === 'Pemasukan'): ?>
                                    <span class="badge bg-success-subtle text-success border border-success-subtle">
                                        <i class="bi bi-arrow-down-left me-1"></i> Pemasukan
                                    </span>
                                <?php elseif ($t['jenis_keuangan'] === 'Pengeluaran'): ?>
                                    <?php $tp = strtolower($t['tipe_pengeluaran'] ?? 'toko'); ?>
                                    <?php if ($tp === 'supplier'): ?>
                                        <span class="badge bg-warning-subtle text-dark border border-warning-subtle" title="Perputaran Modal: Belanja Restock / Supplier (Tidak memotong profit)">
                                            <i class="bi bi-box-seam text-warning me-1"></i> Modal Toko
                                        </span>
                                    <?php elseif ($tp === 'pribadi'): ?>
                                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle" title="Prive: Pengeluaran Pribadi / Keluarga Owner">
                                            <i class="bi bi-person-fill me-1"></i> Prive Pribadi
                                        </span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary-subtle text-secondary border" title="Beban: Operasional Rutin Toko (Memotong profit)">
                                            <i class="bi bi-shop me-1"></i> Beban Toko
                                        </span>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span class="badge bg-info-subtle text-info border border-info-subtle">
                                        <i class="bi bi-cash-stack me-1"></i> Kas Awal
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="fw-semibold text-dark">
                                    <?= esc($t['nama_keuangan']) ?>
                                    <?php if ($isLocked): ?>
                                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle ms-1" style="font-size: 0.72rem;" title="Flag Khusus: Hanya akun Administrator langsung yang berhak menghapus">
                                            <i class="bi bi-lock-fill me-1"></i>Khusus Admin
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td class="small text-muted"><?= esc($t['keterangan'] ?: '-') ?></td>
                            <td class="text-end fw-bold font-monospace <?= $t['jenis_keuangan'] === 'Pengeluaran' ? 'text-danger' : 'text-success' ?>">
                                <?= $t['jenis_keuangan'] === 'Pengeluaran' ? '-' : '+' ?>Rp <?= number_format($t['total'], 0, ',', '.') ?>
                            </td>
                            <td class="small text-muted"><?= esc($t['kode_user']) ?></td>
                            <td class="text-center">
                                <?php if ($isKasAwal && empty($is_admin)): ?>
                                    <span class="badge bg-secondary-subtle text-muted border py-1 px-2" title="Modal kas awal laci hanya dapat dihapus oleh Admin">
                                        <i class="bi bi-shield-lock-fill me-1"></i> Kas Awal
                                    </span>
                                <?php elseif ($isPenjualan): ?>
                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle py-1 px-2" title="Pemasukan dari transaksi kasir otomatis (Batalkan melalui menu Faktur Penjualan)">
                                        <i class="bi bi-receipt me-1"></i> Penjualan
                                    </span>
                                <?php else: ?>
                                    <button type="button" class="btn btn-outline-danger btn-sm rounded-pill px-2 btn-hapus-keuangan"
                                        data-id="<?= $t['id'] ?>"
                                        data-nama="<?= esc($t['nama_keuangan']) ?>"
                                        data-nominal="<?= number_format($t['total'], 0, ',', '.') ?>"
                                        data-locked="<?= $isLocked ? '1' : '0' ?>"
                                        title="<?= $isKasAwal ? 'Hapus Kas Awal (Khusus Administrator)' : ($isLocked ? 'Hapus (Khusus Administrator)' : 'Hapus Catatan Kas (Otorisasi Super Admin)') ?>">
                                        <i class="bi bi-trash3-fill"></i>
                                    </button>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- ============================================== -->
<!-- 1. MODAL CATAT BIAYA PENGELUARAN OPERASIONAL   -->
<!-- ============================================== -->
<div class="modal fade" id="modalBiayaKeluar" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow-lg">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title fw-bold"><i class="bi bi-dash-circle me-2"></i>Catat Biaya Pengeluaran Toko</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            
            <form action="<?= base_url('keuangan/simpan') ?>" method="POST">
                <?= csrf_field() ?>
                <input type="hidden" name="jenis_keuangan" value="Pengeluaran">

                <div class="modal-body p-4">
                    <!-- 1. Pilihan 3 Kategori Pengeluaran -->
                    <div class="mb-3">
                        <label class="form-label small fw-bold mb-1 text-dark">
                            <i class="bi bi-diagram-3-fill text-danger me-1"></i>Kategori Peruntukan Biaya <span class="text-danger">*</span>
                        </label>
                        <div class="row g-2">
                            <div class="col-4">
                                <input type="radio" class="btn-check" name="tipe_pengeluaran" id="tipe_keluar_toko" value="toko" checked autocomplete="off" onchange="updateTipeKeluarHint()">
                                <label class="btn btn-outline-danger w-100 py-2 px-1 text-center fw-bold" for="tipe_keluar_toko" style="font-size: 0.78rem;">
                                    <i class="bi bi-shop d-block fs-5 mb-1"></i>
                                    <span>Beban Toko</span>
                                    <small class="d-block text-xxs fw-normal opacity-75" style="font-size: 0.65rem;">(Potong Profit)</small>
                                </label>
                            </div>
                            <div class="col-4">
                                <input type="radio" class="btn-check" name="tipe_pengeluaran" id="tipe_keluar_supplier" value="supplier" autocomplete="off" onchange="updateTipeKeluarHint()">
                                <label class="btn btn-outline-warning w-100 py-2 px-1 text-center fw-bold text-dark" for="tipe_keluar_supplier" style="font-size: 0.78rem;">
                                    <i class="bi bi-box-seam d-block fs-5 mb-1 text-warning"></i>
                                    <span>Belanja Modal</span>
                                    <small class="d-block text-xxs fw-normal opacity-75" style="font-size: 0.65rem;">(Putar Modal)</small>
                                </label>
                            </div>
                            <div class="col-4">
                                <input type="radio" class="btn-check" name="tipe_pengeluaran" id="tipe_keluar_pribadi" value="pribadi" autocomplete="off" onchange="updateTipeKeluarHint()">
                                <label class="btn btn-outline-primary w-100 py-2 px-1 text-center fw-bold" for="tipe_keluar_pribadi" style="font-size: 0.78rem;">
                                    <i class="bi bi-person-fill d-block fs-5 mb-1"></i>
                                    <span>Pribadi / Prive</span>
                                    <small class="d-block text-xxs fw-normal opacity-75" style="font-size: 0.65rem;">(Keperluan Owner)</small>
                                </label>
                            </div>
                        </div>
                        <div id="tipeKeluarHint" class="form-text text-xs mt-1 text-danger">
                            <i class="bi bi-info-circle me-1"></i> <strong>Operasional Toko:</strong> Lakban, kresek, token PLN, air galon, makan karyawan, servis, dll.
                        </div>
                    </div>

                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <label class="form-label small fw-bold mb-0">Pilih Kategori Beban / Pengeluaran <span class="text-danger">*</span></label>
                            <button type="button" class="btn btn-sm btn-link p-0 text-decoration-none fw-bold text-danger" id="btn-toggle-kategori-inline" style="font-size: 0.78rem;">
                                <i class="bi bi-plus-circle-fill me-1"></i>+ Jenis Pengeluaran Baru
                            </button>
                        </div>

                        <!-- Form Inline Tambah Kategori Baru Cepat (Langsung di dalam Modal Tanpa Popup) -->
                        <div id="box-kategori-baru" class="p-2 mb-2 bg-light border border-danger-subtle rounded-3 d-none">
                            <label class="form-label small fw-bold text-danger mb-1" style="font-size: 0.75rem;"><i class="bi bi-tag-fill me-1"></i>Ketik Nama Pengeluaran Baru:</label>
                            <div class="input-group input-group-sm">
                                <input type="text" id="input-kategori-baru-inline" class="form-control" placeholder="Contoh: Beli Baterai Jam Dinding...">
                                <button class="btn btn-danger fw-bold" type="button" id="btn-simpan-kategori-inline">
                                    <i class="bi bi-check-lg me-1"></i>Tambahkan
                                </button>
                                <button class="btn btn-outline-secondary" type="button" id="btn-batal-kategori-inline">
                                    <i class="bi bi-x-lg"></i>
                                </button>
                            </div>
                            <div class="text-muted mt-1" style="font-size: 0.68rem;">Otomatis kapital kata per kata, tersimpan ke master, dan langsung terpilih.</div>
                        </div>

                        <select name="nama_keuangan" id="select-kategori-pengeluaran" class="form-select select2" required>
                            <option value="">-- Pilih atau Ketik Jenis Pengeluaran Baru --</option>
                            <?php foreach ($kategori_list as $k): ?>
                                <?php if ($k['jenis'] === 'Pengeluaran'): ?>
                                    <option value="<?= esc($k['nama_kategori']) ?>" data-tipe="<?= esc($k['tipe_pengeluaran'] ?? 'toko') ?>"><?= esc($k['nama_kategori']) ?></option>
                                <?php endif; ?>
                            <?php endforeach; ?>
                            <option value="Biaya Operasional Lainnya" data-tipe="toko">Lainnya / Biaya Operasional Lainnya</option>
                        </select>
                        <div class="form-text text-muted" style="font-size: 0.72rem;">
                            <i class="bi bi-info-circle me-1 text-primary"></i>Pilih dari daftar atau klik <strong>+ Jenis Pengeluaran Baru</strong> di atas.
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold">Nominal Biaya (Rp) <span class="text-danger">*</span></label>
                        <input type="text" inputmode="numeric" name="total" class="form-control form-control-lg fw-bold text-danger fs-4 input-currency" placeholder="0" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold">Keterangan / Rincian Pengeluaran</label>
                        <textarea name="keterangan" class="form-control" rows="2" placeholder="Contoh: Beli lakban 2 roll dan plastik packing 1 ikat..."></textarea>
                    </div>

                    <div class="form-check form-switch p-2 bg-light rounded border">
                        <input class="form-check-input ms-0 me-2" type="checkbox" name="is_locked" value="1" id="switch-locked-keluar">
                        <label class="form-check-label small fw-bold text-dark" for="switch-locked-keluar">
                            <i class="bi bi-shield-lock-fill text-danger me-1"></i> Tandai Flag Khusus Admin (Hanya Akun Administrator yang Bisa Menghapus)
                        </label>
                    </div>
                </div>

                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-danger rounded-pill px-4 fw-bold">
                        <i class="bi bi-save me-1"></i> Simpan Pengeluaran
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ============================================== -->
<!-- 2. MODAL CATAT PEMASUKAN KAS LAINNYA           -->
<!-- ============================================== -->
<div class="modal fade" id="modalKasMasuk" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow-lg">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title fw-bold"><i class="bi bi-plus-circle me-2"></i>Catat Kas Masuk Toko</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            
            <form action="<?= base_url('keuangan/simpan') ?>" method="POST">
                <?= csrf_field() ?>
                <input type="hidden" name="jenis_keuangan" value="Pemasukan">

                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Nama Pemasukan <span class="text-danger">*</span></label>
                        <input type="text" name="nama_keuangan" class="form-control" placeholder="Contoh: Tambahan Modal Kas / Kompensasi..." required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold">Nominal Pemasukan (Rp) <span class="text-danger">*</span></label>
                        <input type="text" inputmode="numeric" name="total" class="form-control form-control-lg fw-bold text-success fs-4 input-currency" placeholder="0" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold">Keterangan / Catatan</label>
                        <textarea name="keterangan" class="form-control" rows="2" placeholder="Rincian sumber kas masuk..."></textarea>
                    </div>

                    <div class="form-check form-switch p-2 bg-light rounded border">
                        <input class="form-check-input ms-0 me-2" type="checkbox" name="is_locked" value="1" id="switch-locked-masuk">
                        <label class="form-check-label small fw-bold text-dark" for="switch-locked-masuk">
                            <i class="bi bi-shield-lock-fill text-danger me-1"></i> Tandai Flag Khusus Admin (Hanya Akun Administrator yang Bisa Menghapus)
                        </label>
                    </div>
                </div>

                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success rounded-pill px-4 fw-bold">
                        <i class="bi bi-save me-1"></i> Simpan Kas Masuk
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
    const currentUserRole = '<?= session()->get('role') ?>';

    $(document).ready(function() {
        if ($.fn.DataTable) {
            $('#table-keuangan').DataTable({
                language: {
                    search: "Cari Arus Kas:",
                    lengthMenu: "Tampilkan _MENU_ data",
                    info: "Menampilkan _START_ - _END_ dari _TOTAL_ transaksi",
                    paginate: { next: "Berikutnya", previous: "Sebelumnya" },
                    emptyTable: "Belum ada catatan transaksi arus kas pada periode ini."
                },
                pageLength: 50,
                lengthMenu: [[10, 25, 50, 100, -1], [10, 25, 50, 100, "Semua"]],
                order: [[0, 'desc']]
            });
        }

        // Inisialisasi Select2 Tags untuk Kategori Pengeluaran (Bisa Pilih atau Ketik Baru)
        if ($.fn.select2) {
            $('#select-kategori-pengeluaran').select2({
                theme: 'bootstrap-5',
                width: '100%',
                dropdownParent: $('#modalBiayaKeluar'),
                tags: true,
                placeholder: '-- Pilih atau Ketik Jenis Pengeluaran Baru --',
                createTag: function (params) {
                    var term = $.trim(params.term);
                    if (term === '') return null;
                    // Format Title Case otomatis kata demi kata
                    var titleCased = term.toLowerCase().replace(/\b\w/g, function(l){ return l.toUpperCase(); });
                    return {
                        id: titleCased,
                        text: '+ Tambah "' + titleCased + '" (Jenis Baru)',
                        newTag: true
                    };
                }
            });
        }

        // Sinkronisasi otomatis Tipe Pengeluaran saat kategori dipilih dari dropdown
        $('#select-kategori-pengeluaran').on('change', function() {
            const selectedOpt = $(this).find('option:selected');
            const tipe = selectedOpt.data('tipe');
            if (tipe === 'supplier') {
                $('#tipe_keluar_supplier').prop('checked', true).trigger('change');
            } else if (tipe === 'pribadi') {
                $('#tipe_keluar_pribadi').prop('checked', true).trigger('change');
            } else if (tipe === 'toko') {
                $('#tipe_keluar_toko').prop('checked', true).trigger('change');
            }
        });

        window.updateTipeKeluarHint = function() {
            const val = $('input[name="tipe_pengeluaran"]:checked').val();
            const hint = $('#tipeKeluarHint');
            if (val === 'supplier') {
                hint.removeClass('text-danger text-primary').addClass('text-warning text-dark')
                    .html('<i class="bi bi-info-circle me-1"></i> <strong>Perputaran Modal:</strong> Kulakan ke supplier (Mama Farhan, Paket Toko, Beli Botol/Jerigen, Sales Alfa/Kispray). <em>Tidak memotong laba/profit</em>.');
            } else if (val === 'pribadi') {
                hint.removeClass('text-danger text-warning').addClass('text-primary')
                    .html('<i class="bi bi-info-circle me-1"></i> <strong>Prive Owner:</strong> Pengambilan dana keperluan pribadi/keluarga (Belanjaan Ibu, Paket Ibu, SPP, Berobat, Uang Dapur).');
            } else {
                hint.removeClass('text-primary text-warning').addClass('text-danger')
                    .html('<i class="bi bi-info-circle me-1"></i> <strong>Operasional Toko:</strong> Lakban, kresek, token PLN, air galon, makan karyawan, servis, dll. <em>Memotong laba kotor toko</em>.');
            }
        };

        // Toggle Box Tambah Kategori Inline di dalam Modal
        $('#btn-toggle-kategori-inline').on('click', function(e) {
            e.preventDefault();
            const $box = $('#box-kategori-baru');
            if ($box.hasClass('d-none')) {
                $box.removeClass('d-none');
                setTimeout(() => {
                    $('#input-kategori-baru-inline').val('').focus();
                }, 50);
            } else {
                $box.addClass('d-none');
            }
        });

        $('#btn-batal-kategori-inline').on('click', function(e) {
            e.preventDefault();
            $('#box-kategori-baru').addClass('d-none');
        });

        // Simpan Kategori Baru Inline
        function eksekusiSimpanKategoriInline() {
            const nama = $.trim($('#input-kategori-baru-inline').val());
            if (!nama) {
                alert('Nama kategori tidak boleh kosong!');
                $('#input-kategori-baru-inline').focus();
                return;
            }

            const $btn = $('#btn-simpan-kategori-inline');
            $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span>Proses...');

            const currentTipe = $('input[name="tipe_pengeluaran"]:checked').val() || 'toko';
            $.post('<?= base_url('keuangan/tambah-kategori') ?>', {
                nama_kategori: nama,
                jenis: 'Pengeluaran',
                tipe_pengeluaran: currentTipe
            }, function(resp) {
                $btn.prop('disabled', false).html('<i class="bi bi-check-lg me-1"></i>Tambahkan');
                if (resp.status === 'success') {
                    const newName = resp.data.nama_kategori;
                    if ($('#select-kategori-pengeluaran option[value="' + newName + '"]').length === 0) {
                        const newOption = new Option(newName, newName, true, true);
                        $('#select-kategori-pengeluaran').append(newOption).trigger('change');
                    } else {
                        $('#select-kategori-pengeluaran').val(newName).trigger('change');
                    }
                    $('#box-kategori-baru').addClass('d-none');
                    $('#input-kategori-baru-inline').val('');
                } else {
                    alert(resp.message || 'Terjadi kesalahan');
                }
            }).fail(function(xhr) {
                $btn.prop('disabled', false).html('<i class="bi bi-check-lg me-1"></i>Tambahkan');
                const err = xhr.responseJSON ? xhr.responseJSON.message : 'Gagal menyimpan kategori baru.';
                alert(err);
            });
        }

        $('#btn-simpan-kategori-inline').on('click', function(e) {
            e.preventDefault();
            eksekusiSimpanKategoriInline();
        });

        $('#input-kategori-baru-inline').on('keydown', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                eksekusiSimpanKategoriInline();
            }
        });

        $('#btn_print_laporan_keuangan').on('click', function() {
            const tgl = $('#tgl_print_laporan_harian').val() || '<?= date('Y-m-d') ?>';
            const url = '<?= base_url('laporan/cetak-struk-harian') ?>?tanggal=' + tgl;
            window.open(url, 'StrukHarian', 'width=440,height=700');
        });

        // Hapus Catatan Kas dengan Otorisasi
        $(document).on('click', '.btn-hapus-keuangan', function() {
            const id = $(this).data('id');
            const nama = $(this).data('nama');
            const nominal = $(this).data('nominal');
            const isLocked = $(this).data('locked') == '1';

            // Jika item ditandai flag khusus dan yang login bukan admin, tolak langsung
            if (isLocked && currentUserRole !== 'admin') {
                Swal.fire({
                    title: 'Akses Khusus Administrator',
                    html: `
                        <p class="text-danger small mb-0">
                            <i class="bi bi-shield-lock-fill me-1 fs-5"></i>
                            Catatan kas <strong>${nama}</strong> ditandai dengan <strong>Flag Khusus Admin</strong>.<br>Hanya akun <strong>Administrator</strong> yang sedang login yang memiliki kewenangan menghapus data ini.
                        </p>
                    `,
                    icon: 'warning'
                });
                return;
            }

            if (currentUserRole === 'admin') {
                Swal.fire({
                    title: 'Konfirmasi Hapus Kas',
                    html: `
                        <p class="text-danger small mb-1">
                            <i class="bi bi-exclamation-triangle-fill me-1"></i>
                            Anda login sebagai <strong>Administrator</strong>.
                        </p>
                        <p class="small mb-1">Hapus catatan kas <strong>${nama}</strong> sebesar <strong>Rp ${formatRupiah(nominal)}</strong>?</p>
                        <p class="small text-muted mb-0">Pembukuan saldo kas toko akan disesuaikan kembali.</p>
                    `,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#dc2626',
                    cancelButtonColor: '#6b7280',
                    confirmButtonText: '<i class="bi bi-trash3-fill me-1"></i> Ya, Hapus Catatan',
                    cancelButtonText: 'Batal'
                }).then((result) => {
                    if (result.isConfirmed) {
                        eksekusiHapusKeuangan(id, '');
                    }
                });
            } else {
                Swal.fire({
                    title: 'Otorisasi Super Admin',
                    html: `
                        <p class="text-danger small mb-2">
                            <i class="bi bi-exclamation-triangle-fill me-1"></i>
                            Menghapus catatan kas <strong>${nama}</strong> sebesar <strong>Rp ${nominal}</strong> memerlukan izin Super Admin.
                        </p>
                        <label class="form-label small fw-bold d-block text-start">Masukkan Password Super Admin:</label>
                        <input type="password" id="swal-admin-keuangan-pw" class="form-control" placeholder="Password Admin...">
                    `,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#dc2626',
                    cancelButtonColor: '#6b7280',
                    confirmButtonText: '<i class="bi bi-trash3-fill me-1"></i> Otorisasi & Hapus',
                    cancelButtonText: 'Batal',
                    preConfirm: () => {
                        const pw = document.getElementById('swal-admin-keuangan-pw').value;
                        if (!pw) {
                            Swal.showValidationMessage('Password Super Admin wajib diisi!');
                            return false;
                        }
                        return pw;
                    }
                }).then((result) => {
                    if (result.isConfirmed) {
                        eksekusiHapusKeuangan(id, result.value);
                    }
                });
            }
        });

        function eksekusiHapusKeuangan(id, passwordAdmin) {
            Swal.fire({
                title: 'Menghapus Catatan Kas...',
                text: 'Menyesuaikan saldo kas toko...',
                allowOutsideClick: false,
                didOpen: () => { Swal.showLoading(); }
            });

            $.post('<?= base_url('keuangan/hapus') ?>/' + id, { password_admin: passwordAdmin }, function(res) {
                if (res.status === 'success') {
                    Swal.fire('Berhasil Dihapus!', res.message, 'success').then(() => {
                        window.location.reload();
                    });
                } else {
                    Swal.fire('Gagal!', res.message, 'error');
                }
            }).fail(function(xhr) {
                const err = xhr.responseJSON ? xhr.responseJSON.message : 'Terjadi kesalahan saat memproses permintaan.';
                Swal.fire('Akses Ditolak!', err, 'error');
            });
        }
    });
</script>
<?= $this->endSection() ?>

