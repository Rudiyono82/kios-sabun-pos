<?= $this->extend('layout/main') ?>

<?= $this->section('content') ?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <div class="badge bg-warning-subtle text-dark border border-warning-subtle mb-1">
            <i class="bi bi-shield-lock-fill text-warning me-1"></i> Khusus Pemilik Toko (Admin / Owner)
        </div>
        <h4 class="fw-bold mb-1">Program Penggajian Karyawan Bulanan</h4>
        <small class="text-muted">Hitung gaji otomatis berdasarkan rekap absensi HP Android, komisi omzet kasir, kasbon, &amp; catat otomatis ke Buku Kas.</small>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="<?= base_url('absensi/rekap?bulan=' . $bulan . '&tahun=' . $tahun) ?>" class="btn btn-outline-primary rounded-pill px-3 fw-semibold">
            <i class="bi bi-calendar2-check me-1"></i> Cek Rekap Absensi
        </a>
        <button type="button" class="btn btn-outline-danger rounded-pill px-3 fw-semibold" data-bs-toggle="modal" data-bs-target="#modalTambahKasbon">
            <i class="bi bi-wallet2 me-1"></i> Catat Kasbon Baru
        </button>
    </div>
</div>

<!-- Ringkasan Periode Terpilih -->
<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <div class="card-modern p-3 border-start border-4 border-primary">
            <small class="text-muted d-block">Total Gaji Bersih (<?= esc($namaBulan[$bulan] . ' ' . $tahun) ?>)</small>
            <h4 class="fw-bold text-primary mb-0">Rp <?= number_format($totalGajiBersih, 0, ',', '.') ?></h4>
            <small class="text-muted" style="font-size:0.72rem;"><?= count($slipList) ?> slip karyawan</small>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card-modern p-3 border-start border-4 border-success">
            <small class="text-muted d-block">Sudah Dibayar (Masuk Buku Kas)</small>
            <h4 class="fw-bold text-success mb-0">Rp <?= number_format($totalSudahBayar, 0, ',', '.') ?></h4>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card-modern p-3 border-start border-4 border-warning">
            <small class="text-muted d-block">Menunggu Pembayaran</small>
            <h4 class="fw-bold text-warning mb-0">Rp <?= number_format($totalBelumBayar, 0, ',', '.') ?></h4>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card-modern p-3 border-start border-4 border-danger">
            <small class="text-muted d-block">Total Kasbon Belum Lunas</small>
            <h4 class="fw-bold text-danger mb-0">Rp <?= number_format($totalKasbonAktif, 0, ',', '.') ?></h4>
        </div>
    </div>
</div>

<!-- Nav Tabs -->
<ul class="nav nav-pills gap-2 mb-3" role="tablist">
    <li class="nav-item">
        <button class="nav-link <?= $tabActive === 'penggajian' ? 'active' : '' ?> fw-semibold rounded-pill px-4" data-bs-toggle="pill" data-bs-target="#pane-penggajian" type="button">
            <i class="bi bi-cash-coin me-1"></i> Hitung &amp; Bayar Gaji Bulanan
        </button>
    </li>
    <li class="nav-item">
        <button class="nav-link <?= $tabActive === 'master-gaji' ? 'active' : '' ?> fw-semibold rounded-pill px-4" data-bs-toggle="pill" data-bs-target="#pane-master-gaji" type="button">
            <i class="bi bi-sliders me-1"></i> Master Komponen Gaji (<?= count($karyawanList) ?>)
        </button>
    </li>
    <li class="nav-item">
        <button class="nav-link <?= $tabActive === 'kasbon' ? 'active' : '' ?> fw-semibold rounded-pill px-4" data-bs-toggle="pill" data-bs-target="#pane-kasbon" type="button">
            <i class="bi bi-wallet2 me-1"></i> Daftar Kasbon Karyawan
        </button>
    </li>
</ul>

<div class="tab-content">
    <!-- ================================================================ -->
    <!-- TAB 1: HITUNG & BAYAR GAJI BULANAN                               -->
    <!-- ================================================================ -->
    <div class="tab-pane fade <?= $tabActive === 'penggajian' ? 'show active' : '' ?>" id="pane-penggajian">
        <div class="card-modern p-4 mb-4">
            <div class="row g-3 align-items-end justify-content-between mb-3">
                <div class="col-lg-7">
                    <form method="GET" action="<?= base_url('penggajian') ?>" class="row g-2 align-items-end">
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold text-muted">Bulan Gaji</label>
                            <select name="bulan" class="form-select form-select-sm">
                                <?php foreach ($namaBulan as $num => $nm): ?>
                                    <option value="<?= $num ?>" <?= (int)$num === (int)$bulan ? 'selected' : '' ?>><?= esc($nm) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold text-muted">Tahun</label>
                            <select name="tahun" class="form-select form-select-sm">
                                <?php for ($t = (int)date('Y') - 1; $t <= (int)date('Y') + 1; $t++): ?>
                                    <option value="<?= $t ?>" <?= $t === (int)$tahun ? 'selected' : '' ?>><?= $t ?></option>
                                <?php endfor; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold text-muted">Cabang</label>
                            <select name="id_cabang" class="form-select form-select-sm">
                                <option value="semua">Semua Cabang</option>
                                <?php foreach ($cabangList as $cb): ?>
                                    <option value="<?= $cb['id'] ?>" <?= (string)$filterCabang === (string)$cb['id'] ? 'selected' : '' ?>><?= esc($cb['nama_cabang']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <button type="submit" class="btn btn-primary btn-sm rounded-pill w-100 fw-semibold">Tampilkan</button>
                        </div>
                    </form>
                </div>

                <div class="col-lg-5 d-flex flex-wrap justify-content-lg-end gap-2">
                    <form action="<?= base_url('penggajian/generate-bulan') ?>" method="POST" id="form-generate-gaji" class="d-inline-flex align-items-center gap-2">
                        <input type="hidden" name="bulan" value="<?= (int)$bulan ?>">
                        <input type="hidden" name="tahun" value="<?= (int)$tahun ?>">
                        <input type="hidden" name="id_cabang" value="<?= esc($filterCabang) ?>">
                        <div class="form-check form-check-inline mb-0 small">
                            <input class="form-check-input" type="checkbox" name="sertakan_admin" value="1" id="chk-sertakan-admin">
                            <label class="form-check-label text-muted" for="chk-sertakan-admin">+ Admin</label>
                        </div>
                        <button type="submit" class="btn btn-primary rounded-pill px-4 fw-bold shadow-sm">
                            <i class="bi bi-calculator-fill me-1"></i> Hitung / Refresh Gaji Bulan Ini
                        </button>
                    </form>

                    <?php if ($totalBelumBayar > 0): ?>
                        <button type="button" class="btn btn-success rounded-pill px-3 fw-bold shadow-sm" onclick="bayarSemuaGaji()">
                            <i class="bi bi-check2-all me-1"></i> Bayar Semua
                        </button>
                    <?php endif; ?>
                </div>
            </div>

            <?php if (empty($slipList)): ?>
                <div class="alert alert-info border-0 rounded-4 py-4 text-center mb-0">
                    <i class="bi bi-info-circle-fill fs-3 d-block mb-2 text-primary"></i>
                    <h6 class="fw-bold">Belum Ada Data Gaji untuk Periode <?= esc($namaBulan[$bulan] . ' ' . $tahun) ?></h6>
                    <p class="small text-muted mb-0">
                        1. Pastikan komponen gaji karyawan sudah diisi di tab <strong>Master Komponen Gaji</strong>.<br>
                        2. Klik tombol biru <strong>"Hitung / Refresh Gaji Bulan Ini"</strong> di kanan atas untuk menghitung gaji otomatis dari rekap absensi &amp; kasbon.
                    </p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle" id="table-slip-gaji">
                        <thead class="table-light small text-uppercase">
                            <tr>
                                <th>Karyawan / Slip</th>
                                <th>Skema &amp; Cabang</th>
                                <th class="text-center">Absensi (H/T/I/A)</th>
                                <th class="text-end">Pendapatan Kotor</th>
                                <th class="text-end">Potongan</th>
                                <th class="text-end">Gaji Bersih (THP)</th>
                                <th class="text-center">Status</th>
                                <th class="text-center text-nowrap">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($slipList as $s): ?>
                                <tr>
                                    <td>
                                        <div class="fw-bold text-dark"><?= esc($s['nama_user']) ?></div>
                                        <small class="text-primary fw-semibold"><?= esc($s['kode_slip']) ?></small>
                                        <small class="text-muted d-block" style="font-size:0.72rem;"><?= esc($s['jabatan']) ?></small>
                                    </td>
                                    <td>
                                        <span class="badge bg-light text-dark border text-uppercase"><?= esc($s['skema_gaji']) ?></span>
                                        <small class="text-muted d-block mt-1" style="font-size:0.72rem;"><?= esc($s['nama_cabang'] ?? 'Pusat') ?></small>
                                    </td>
                                    <td class="text-center small text-nowrap">
                                        <span class="badge bg-success-subtle text-success" title="Hadir"><?= (int)$s['hari_hadir'] ?>H</span>
                                        <span class="badge bg-warning-subtle text-dark" title="Terlambat"><?= (int)$s['hari_terlambat'] ?>T</span>
                                        <span class="badge bg-info-subtle text-info" title="Izin/Sakit"><?= (int)$s['hari_izin_sakit'] ?>I</span>
                                        <span class="badge bg-danger-subtle text-danger" title="Alfa"><?= (int)$s['hari_alfa'] ?>A</span>
                                    </td>
                                    <td class="text-end">
                                        <div class="fw-semibold">Rp <?= number_format((float)$s['total_pendapatan'], 0, ',', '.') ?></div>
                                        <?php if ((float)$s['komisi_omzet_rp'] > 0): ?>
                                            <small class="text-success d-block" style="font-size:0.7rem;">+Komisi Rp <?= number_format((float)$s['komisi_omzet_rp'], 0, ',', '.') ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-end text-danger">
                                        <div>-Rp <?= number_format((float)$s['total_potongan'], 0, ',', '.') ?></div>
                                        <?php if ((float)$s['potongan_kasbon_rp'] > 0): ?>
                                            <small class="text-muted d-block" style="font-size:0.7rem;">Kasbon: Rp <?= number_format((float)$s['potongan_kasbon_rp'], 0, ',', '.') ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-end">
                                        <div class="fw-bold text-primary fs-6">Rp <?= number_format((float)$s['gaji_bersih'], 0, ',', '.') ?></div>
                                        <small class="text-muted" style="font-size:0.7rem;"><?= esc($s['metode_bayar']) ?></small>
                                    </td>
                                    <td class="text-center">
                                        <?php if ($s['status'] === 'Dibayar'): ?>
                                            <span class="badge bg-success"><i class="bi bi-check-circle-fill me-1"></i>Dibayar</span>
                                            <small class="text-muted d-block" style="font-size:0.68rem;"><?= $s['tanggal_bayar'] ? date('d/m/Y', strtotime($s['tanggal_bayar'])) : '' ?></small>
                                        <?php elseif ($s['status'] === 'Disetujui'): ?>
                                            <span class="badge bg-info text-dark">Disetujui</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary-subtle text-secondary border">Draft</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center text-nowrap">
                                        <div class="d-inline-flex align-items-center gap-1 flex-nowrap">
                                            <a href="<?= base_url('penggajian/slip/' . $s['id']) ?>" target="_blank" class="btn btn-xs btn-outline-primary text-nowrap" title="Lihat / Cetak / Kirim WA Slip Gaji">
                                                <i class="bi bi-receipt"></i> Slip
                                            </a>
                                            <?php if ($s['status'] !== 'Dibayar'): ?>
                                                <button type="button" class="btn btn-xs btn-outline-warning text-dark text-nowrap" onclick='openEditSlip(<?= json_encode($s) ?>)' title="Sesuaikan Bonus / Potongan">
                                                    <i class="bi bi-pencil-square"></i>
                                                </button>
                                                <button type="button" class="btn btn-xs btn-success fw-bold text-nowrap" onclick="bayarSatuSlip(<?= (int)$s['id'] ?>, '<?= esc($s['nama_user']) ?>', <?= (float)$s['gaji_bersih'] ?>, '<?= esc($s['metode_bayar']) ?>')">
                                                    <i class="bi bi-cash me-1"></i>Bayar
                                                </button>
                                                <button type="button" class="btn btn-xs btn-outline-danger text-nowrap" onclick="hapusSlip(<?= (int)$s['id'] ?>, '<?= esc($s['kode_slip']) ?>')" title="Hapus Draft">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- ================================================================ -->
    <!-- TAB 2: MASTER KOMPONEN GAJI KARYAWAN                             -->
    <!-- ================================================================ -->
    <div class="tab-pane fade <?= $tabActive === 'master-gaji' ? 'show active' : '' ?>" id="pane-master-gaji">
        <div class="card-modern p-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div>
                    <h6 class="fw-bold mb-0">Pengaturan Gaji &amp; Tunjangan per Karyawan</h6>
                    <small class="text-muted">Atur apakah karyawan digaji bulanan, harian berdasarkan absen hadir, atau kombinasi keduanya.</small>
                </div>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle" id="table-master-gaji">
                    <thead class="table-light small text-uppercase">
                        <tr>
                            <th>Karyawan</th>
                            <th>Cabang / Jabatan</th>
                            <th>Skema</th>
                            <th class="text-end">Gaji Pokok</th>
                            <th class="text-end">Tarif Harian</th>
                            <th class="text-end">Uang Makan/Hr</th>
                            <th class="text-end">Tunjangan Tetap</th>
                            <th class="text-end">Komisi Omzet</th>
                            <th class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($karyawanList as $k): ?>
                            <tr>
                                <td>
                                    <div class="fw-bold text-dark"><?= esc($k['nama_user']) ?></div>
                                    <small class="text-primary"><?= esc($k['kode_user']) ?></small>
                                    <span class="badge <?= $k['role'] === 'admin' ? 'bg-danger-subtle text-danger' : 'bg-light text-muted border' ?>" style="font-size:0.65rem;"><?= esc(strtoupper($k['role'])) ?></span>
                                </td>
                                <td>
                                    <div class="small fw-semibold"><?= esc($k['jabatan']) ?></div>
                                    <small class="text-muted"><?= esc($k['nama_cabang'] ?? 'Pusat') ?></small>
                                </td>
                                <td>
                                    <span class="badge bg-info-subtle text-info border border-info-subtle text-uppercase"><?= esc($k['skema_gaji']) ?></span>
                                </td>
                                <td class="text-end fw-semibold">Rp <?= number_format((float)$k['gaji_pokok'], 0, ',', '.') ?></td>
                                <td class="text-end">Rp <?= number_format((float)$k['tarif_harian'], 0, ',', '.') ?></td>
                                <td class="text-end">Rp <?= number_format((float)$k['uang_makan_harian'], 0, ',', '.') ?></td>
                                <td class="text-end">Rp <?= number_format((float)$k['tunjangan_jabatan'] + (float)$k['tunjangan_transport'], 0, ',', '.') ?></td>
                                <td class="text-end"><?= number_format((float)$k['komisi_omzet_persen'], 2) ?>%</td>
                                <td class="text-center">
                                    <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3 fw-semibold" onclick='openMasterGajiModal(<?= json_encode($k) ?>)'>
                                        <i class="bi bi-sliders me-1"></i>Atur Gaji
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- ================================================================ -->
    <!-- TAB 3: DAFTAR KASBON KARYAWAN                                    -->
    <!-- ================================================================ -->
    <div class="tab-pane fade <?= $tabActive === 'kasbon' ? 'show active' : '' ?>" id="pane-kasbon">
        <div class="card-modern p-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div>
                    <h6 class="fw-bold mb-0">Catatan Kasbon / Pinjaman Karyawan</h6>
                    <small class="text-muted">Kasbon berstatus <strong>Belum Lunas</strong> akan otomatis memotong gaji karyawan saat proses pembayaran slip gaji.</small>
                </div>
                <button type="button" class="btn btn-danger btn-sm rounded-pill px-3 fw-semibold" data-bs-toggle="modal" data-bs-target="#modalTambahKasbon">
                    <i class="bi bi-plus-circle me-1"></i> Tambah Kasbon
                </button>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle" id="table-kasbon">
                    <thead class="table-light small text-uppercase">
                        <tr>
                            <th>Tanggal</th>
                            <th>Karyawan</th>
                            <th>Cabang</th>
                            <th>Keterangan</th>
                            <th class="text-end">Nominal</th>
                            <th class="text-center">Masuk Buku Kas</th>
                            <th class="text-center">Status</th>
                            <th class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($kasbonList as $kb): ?>
                            <tr>
                                <td class="text-nowrap"><?= date('d/m/Y', strtotime($kb['tanggal'])) ?></td>
                                <td>
                                    <div class="fw-bold"><?= esc($kb['nama_user']) ?></div>
                                    <small class="text-muted"><?= esc($kb['kode_user']) ?></small>
                                </td>
                                <td><small><?= esc($kb['nama_cabang'] ?? '-') ?></small></td>
                                <td><?= esc($kb['keterangan']) ?></td>
                                <td class="text-end fw-bold text-danger">Rp <?= number_format((float)$kb['nominal'], 0, ',', '.') ?></td>
                                <td class="text-center">
                                    <?= ((int)$kb['catat_kas_keluar'] === 1) ? '<span class="badge bg-success-subtle text-success">Ya</span>' : '<span class="badge bg-light text-muted border">Tidak</span>' ?>
                                </td>
                                <td class="text-center">
                                    <?php if ($kb['status'] === 'Dipotong Gaji'): ?>
                                        <span class="badge bg-success">Dipotong Gaji</span>
                                    <?php elseif ($kb['status'] === 'Lunas'): ?>
                                        <span class="badge bg-info text-dark">Lunas</span>
                                    <?php else: ?>
                                        <span class="badge bg-warning text-dark">Belum Lunas</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center">
                                    <?php if ($kb['status'] !== 'Dipotong Gaji'): ?>
                                        <button type="button" class="btn btn-xs btn-outline-danger" onclick="hapusKasbon(<?= (int)$kb['id'] ?>)" title="Hapus Kasbon">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    <?php else: ?>
                                        <span class="text-muted small"><i class="bi bi-lock-fill"></i></span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- MODAL 1: MASTER KOMPONEN GAJI KARYAWAN -->
<div class="modal fade" id="modalMasterGaji" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow-lg">
            <form action="<?= base_url('penggajian/simpan-komponen') ?>" method="POST">
                <input type="hidden" name="user_id" id="mg-user_id">
                <div class="modal-header bg-primary text-white">
                    <h6 class="modal-title fw-bold mb-0"><i class="bi bi-sliders me-2"></i>Komponen Gaji: <span id="mg-nama-title"></span></h6>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Jabatan / Posisi</label>
                            <input type="text" name="jabatan" id="mg-jabatan" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Skema Perhitungan Gaji</label>
                            <select name="skema_gaji" id="mg-skema" class="form-select">
                                <option value="bulanan">Gaji Pokok Bulanan Tetap</option>
                                <option value="harian">Gaji Harian (Tarif Harian x Jumlah Hadir)</option>
                                <option value="kombinasi">Kombinasi (Gaji Pokok + Tarif Harian x Hadir)</option>
                            </select>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Gaji Pokok Bulanan (Rp)</label>
                            <input type="text" name="gaji_pokok" id="mg-gaji_pokok" class="form-control input-currency text-end">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Tarif Harian / Hari Masuk (Rp)</label>
                            <input type="text" name="tarif_harian" id="mg-tarif_harian" class="form-control input-currency text-end">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Uang Makan / Hari Masuk (Rp)</label>
                            <input type="text" name="uang_makan_harian" id="mg-uang_makan" class="form-control input-currency text-end">
                        </div>

                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Tunjangan Jabatan / Bulan</label>
                            <input type="text" name="tunjangan_jabatan" id="mg-tunj_jabatan" class="form-control input-currency text-end">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Tunjangan Transport / Bulan</label>
                            <input type="text" name="tunjangan_transport" id="mg-tunj_transport" class="form-control input-currency text-end">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Tarif Lembur / Jam (Rp)</label>
                            <input type="text" name="tarif_lembur_jam" id="mg-lembur_jam" class="form-control input-currency text-end">
                        </div>

                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Komisi Omzet Kasir (%)</label>
                            <input type="number" step="0.01" min="0" name="komisi_omzet_persen" id="mg-komisi" class="form-control text-end" placeholder="0">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Potongan Telat / Kali (Rp)</label>
                            <input type="text" name="potongan_telat_per_kali" id="mg-pot_telat" class="form-control input-currency text-end">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Potongan Alfa / Hari (Rp)</label>
                            <input type="text" name="potongan_alfa_per_hari" id="mg-pot_alfa" class="form-control input-currency text-end">
                        </div>

                        <div class="col-md-3">
                            <label class="form-label small fw-semibold">Jam Masuk Khusus</label>
                            <input type="time" name="jam_masuk_khusus" id="mg-jam_masuk" class="form-control">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold">Jam Pulang Khusus</label>
                            <input type="time" name="jam_pulang_khusus" id="mg-jam_pulang" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Bank &amp; No. Rekening Karyawan</label>
                            <input type="text" name="no_rekening" id="mg-norek" class="form-control" placeholder="Contoh: BCA 1234567890 a/n Wardah">
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">Catatan</label>
                            <input type="text" name="catatan" id="mg-catatan" class="form-control" placeholder="Opsional...">
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary rounded-pill px-4 fw-bold">Simpan Komponen Gaji</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL 2: EDIT / SESUAIKAN SLIP GAJI BULANAN -->
<div class="modal fade" id="modalEditSlip" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow-lg">
            <form id="form-edit-slip">
                <input type="hidden" name="id" id="es-id">
                <div class="modal-header bg-warning text-dark">
                    <h6 class="modal-title fw-bold mb-0"><i class="bi bi-pencil-square me-2"></i>Sesuaikan Slip Gaji: <span id="es-title"></span></h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="row g-2 mb-3">
                        <div class="col-4">
                            <label class="form-label small fw-semibold">Hari Hadir</label>
                            <input type="number" name="hari_hadir" id="es-hadir" class="form-control form-control-sm" min="0">
                        </div>
                        <div class="col-4">
                            <label class="form-label small fw-semibold">Hari Terlambat</label>
                            <input type="number" name="hari_terlambat" id="es-telat" class="form-control form-control-sm" min="0">
                        </div>
                        <div class="col-4">
                            <label class="form-label small fw-semibold">Hari Alfa</label>
                            <input type="number" name="hari_alfa" id="es-alfa" class="form-control form-control-sm" min="0">
                        </div>
                    </div>

                    <div class="row g-3">
                        <div class="col-md-6 border-end">
                            <h6 class="fw-bold text-success small text-uppercase mb-2"><i class="bi bi-plus-circle me-1"></i>Komponen Pendapatan</h6>
                            <div class="mb-2">
                                <label class="small text-muted">Gaji Pokok</label>
                                <input type="text" name="gaji_pokok_rp" id="es-gaji_pokok" class="form-control form-control-sm input-currency es-calc-in text-end">
                            </div>
                            <div class="mb-2">
                                <label class="small text-muted">Upah Harian</label>
                                <input type="text" name="gaji_harian_rp" id="es-gaji_harian" class="form-control form-control-sm input-currency es-calc-in text-end">
                            </div>
                            <div class="mb-2">
                                <label class="small text-muted">Uang Makan</label>
                                <input type="text" name="uang_makan_rp" id="es-uang_makan" class="form-control form-control-sm input-currency es-calc-in text-end">
                            </div>
                            <div class="mb-2">
                                <label class="small text-muted">Tunjangan Tetap</label>
                                <input type="text" name="tunjangan_tetap_rp" id="es-tunj_tetap" class="form-control form-control-sm input-currency es-calc-in text-end">
                            </div>
                            <div class="mb-2">
                                <label class="small text-muted">Uang Lembur</label>
                                <input type="text" name="lembur_rp" id="es-lembur" class="form-control form-control-sm input-currency es-calc-in text-end">
                            </div>
                            <div class="mb-2">
                                <label class="small text-muted">Komisi Omzet Kasir</label>
                                <input type="text" name="komisi_omzet_rp" id="es-komisi" class="form-control form-control-sm input-currency es-calc-in text-end">
                            </div>
                            <div class="mb-2">
                                <label class="small text-muted fw-bold text-success">Bonus Tambahan / THR</label>
                                <input type="text" name="bonus_tambahan_rp" id="es-bonus" class="form-control form-control-sm input-currency es-calc-in text-end border-success">
                            </div>
                        </div>

                        <div class="col-md-6">
                            <h6 class="fw-bold text-danger small text-uppercase mb-2"><i class="bi bi-dash-circle me-1"></i>Komponen Potongan</h6>
                            <div class="mb-2">
                                <label class="small text-muted">Potongan Terlambat</label>
                                <input type="text" name="potongan_telat_rp" id="es-pot_telat" class="form-control form-control-sm input-currency es-calc-out text-end">
                            </div>
                            <div class="mb-2">
                                <label class="small text-muted">Potongan Alfa</label>
                                <input type="text" name="potongan_alfa_rp" id="es-pot_alfa" class="form-control form-control-sm input-currency es-calc-out text-end">
                            </div>
                            <div class="mb-2">
                                <label class="small text-muted">Potongan Kasbon</label>
                                <input type="text" name="potongan_kasbon_rp" id="es-pot_kasbon" class="form-control form-control-sm input-currency es-calc-out text-end">
                            </div>
                            <div class="mb-2">
                                <label class="small text-muted">Potongan Lain-lain</label>
                                <input type="text" name="potongan_lain_rp" id="es-pot_lain" class="form-control form-control-sm input-currency es-calc-out text-end">
                            </div>

                            <hr class="my-2">
                            <div class="mb-2">
                                <label class="small fw-semibold">Metode Pembayaran</label>
                                <select name="metode_bayar" id="es-metode" class="form-select form-select-sm">
                                    <option value="Transfer">Transfer Bank</option>
                                    <option value="Cash">Cash / Tunai</option>
                                </select>
                            </div>
                            <div class="mb-2">
                                <label class="small fw-semibold">Status Persetujuan</label>
                                <select name="status" id="es-status" class="form-select form-select-sm">
                                    <option value="Draft">Draft (Masih Dicek)</option>
                                    <option value="Disetujui">Disetujui (Siap Dibayar)</option>
                                </select>
                            </div>
                            <div class="p-3 rounded-3 bg-primary-subtle border border-primary-subtle text-end mt-3">
                                <small class="text-muted d-block">Estimasi Gaji Bersih Diterima</small>
                                <h4 class="fw-bold text-primary mb-0" id="es-live-bersih">Rp 0</h4>
                            </div>
                        </div>

                        <div class="col-12">
                            <label class="small fw-semibold text-muted">Catatan di Slip Gaji</label>
                            <input type="text" name="catatan" id="es-catatan" class="form-control form-control-sm" placeholder="Contoh: Bonus rajin buka toko tepat waktu">
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" id="btn-save-edit-slip" class="btn btn-warning text-dark rounded-pill px-4 fw-bold">Simpan Perubahan Slip</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL 3: TAMBAH KASBON KARYAWAN -->
<div class="modal fade" id="modalTambahKasbon" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow-lg">
            <form action="<?= base_url('penggajian/simpan-kasbon') ?>" method="POST">
                <div class="modal-header bg-danger text-white">
                    <h6 class="modal-title fw-bold mb-0"><i class="bi bi-wallet2 me-2"></i>Catat Kasbon Karyawan Baru</h6>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4 row g-3">
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Karyawan</label>
                        <select name="user_id" class="form-select" required>
                            <?php foreach ($karyawanList as $k): ?>
                                <option value="<?= $k['user_id'] ?>"><?= esc($k['nama_user']) ?> (<?= esc($k['kode_user']) ?> - <?= esc($k['nama_cabang'] ?? 'Pusat') ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Tanggal Kasbon</label>
                        <input type="date" name="tanggal" class="form-control" value="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Nominal Kasbon (Rp)</label>
                        <input type="text" name="nominal" class="form-control input-currency fw-bold text-danger text-end" placeholder="100.000" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Keterangan</label>
                        <input type="text" name="keterangan" class="form-control" placeholder="Keperluan mendadak / pinjaman bulanan..." required>
                    </div>
                    <div class="col-12">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="catat_kas_keluar" value="1" id="chk-kasbon-kas" checked>
                            <label class="form-check-label small fw-semibold" for="chk-kasbon-kas">
                                Catat langsung sebagai Pengeluaran Kas Toko hari ini
                            </label>
                        </div>
                        <small class="text-muted d-block mt-1" style="font-size:0.72rem;">
                            Saat gaji dibayar akhir bulan, nominal gaji bersih yang dicatat ke Buku Kas otomatis sudah dipotong kasbon ini agar pengeluaran tidak tercatat ganda.
                        </small>
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-danger rounded-pill px-4 fw-bold">Simpan Kasbon</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
function formatIdr(n) {
    return new Intl.NumberFormat('id-ID').format(Math.round(Number(n) || 0));
}
function parseIdr(v) {
    return parseFloat(String(v || '0').replace(/[^\d]/g, '')) || 0;
}

$(document).ready(function() {
    if ($('#table-slip-gaji').length) {
        $('#table-slip-gaji').DataTable({ pageLength: 25, order: [], language: { search: "Cari Karyawan:" } });
    }
    $('#table-master-gaji').DataTable({ pageLength: 25, order: [], language: { search: "Cari Karyawan:" } });
    $('#table-kasbon').DataTable({ pageLength: 25, order: [], language: { search: "Cari Kasbon:" } });
});

function openMasterGajiModal(k) {
    $('#mg-user_id').val(k.user_id);
    $('#mg-nama-title').text(`${k.nama_user} (${k.kode_user})`);
    $('#mg-jabatan').val(k.jabatan || 'Kasir / Staff Toko');
    $('#mg-skema').val(k.skema_gaji || 'bulanan').trigger('change');
    $('#mg-gaji_pokok').val(formatIdr(k.gaji_pokok));
    $('#mg-tarif_harian').val(formatIdr(k.tarif_harian));
    $('#mg-uang_makan').val(formatIdr(k.uang_makan_harian));
    $('#mg-tunj_jabatan').val(formatIdr(k.tunjangan_jabatan));
    $('#mg-tunj_transport').val(formatIdr(k.tunjangan_transport));
    $('#mg-lembur_jam').val(formatIdr(k.tarif_lembur_jam));
    $('#mg-komisi').val(k.komisi_omzet_persen || 0);
    $('#mg-pot_telat').val(formatIdr(k.potongan_telat_per_kali));
    $('#mg-pot_alfa').val(formatIdr(k.potongan_alfa_per_hari));
    $('#mg-jam_masuk').val(k.jam_masuk_khusus || '');
    $('#mg-jam_pulang').val(k.jam_pulang_khusus || '');
    $('#mg-norek').val(k.no_rekening || '');
    $('#mg-catatan').val(k.catatan_gaji || '');
    $('#modalMasterGaji').modal('show');
}

function recalcEditSlipLive() {
    let pend = 0;
    $('.es-calc-in').each(function() { pend += parseIdr($(this).val()); });
    let pot = 0;
    $('.es-calc-out').each(function() { pot += parseIdr($(this).val()); });
    const bersih = Math.max(0, pend - pot);
    $('#es-live-bersih').text('Rp ' + formatIdr(bersih));
}
$(document).on('input', '.es-calc-in, .es-calc-out', recalcEditSlipLive);

function openEditSlip(s) {
    $('#es-id').val(s.id);
    $('#es-title').text(`${s.nama_user} (${s.kode_slip})`);
    $('#es-hadir').val(s.hari_hadir);
    $('#es-telat').val(s.hari_terlambat);
    $('#es-alfa').val(s.hari_alfa);
    $('#es-gaji_pokok').val(formatIdr(s.gaji_pokok_rp));
    $('#es-gaji_harian').val(formatIdr(s.gaji_harian_rp));
    $('#es-uang_makan').val(formatIdr(s.uang_makan_rp));
    $('#es-tunj_tetap').val(formatIdr(s.tunjangan_tetap_rp));
    $('#es-lembur').val(formatIdr(s.lembur_rp));
    $('#es-komisi').val(formatIdr(s.komisi_omzet_rp));
    $('#es-bonus').val(formatIdr(s.bonus_tambahan_rp));
    $('#es-pot_telat').val(formatIdr(s.potongan_telat_rp));
    $('#es-pot_alfa').val(formatIdr(s.potongan_alfa_rp));
    $('#es-pot_kasbon').val(formatIdr(s.potongan_kasbon_rp));
    $('#es-pot_lain').val(formatIdr(s.potongan_lain_rp));
    $('#es-metode').val(s.metode_bayar || 'Transfer').trigger('change');
    $('#es-status').val(s.status || 'Draft').trigger('change');
    $('#es-catatan').val(s.catatan || '');
    recalcEditSlipLive();
    $('#modalEditSlip').modal('show');
}

$('#form-edit-slip').on('submit', function(e) {
    e.preventDefault();
    const $btn = $('#btn-save-edit-slip');
    $btn.prop('disabled', true).css('pointer-events', 'none');
    $.ajax({
        url: '<?= base_url('penggajian/update-slip') ?>',
        method: 'POST',
        dataType: 'json',
        data: $(this).serialize(),
        success: function(res) {
            Swal.fire('Berhasil', res.message, 'success').then(() => location.reload());
        },
        error: function(xhr) {
            const msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Gagal update slip.';
            Swal.fire('Gagal', msg, 'error');
            $btn.prop('disabled', false).css('pointer-events', '');
        }
    });
});

function bayarSatuSlip(id, nama, nominal, defaultMetode) {
    Swal.fire({
        title: `Bayar Gaji ${nama}?`,
        html: `Nominal Gaji Bersih: <strong class="text-primary fs-5">Rp ${formatIdr(nominal)}</strong><br><small class="text-muted">Otomatis dicatat ke Buku Kas &amp; melunasi kasbon yang dipotong.</small>`,
        input: 'select',
        inputOptions: { 'Transfer': 'Transfer Bank', 'Cash': 'Cash / Tunai Laci' },
        inputValue: defaultMetode || 'Transfer',
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#16a34a',
        confirmButtonText: 'Ya, Bayar & Catat Kas',
        cancelButtonText: 'Batal'
    }).then((res) => {
        if (!res.isConfirmed) return;
        Swal.fire({ title: 'Memproses Pembayaran...', allowOutsideClick: false, didOpen: () => Swal.showLoading() });
        $.post(`<?= base_url('penggajian/bayar-slip') ?>/${id}`, {
            metode_bayar: res.value,
            catat_buku_kas: '1'
        }, function(resp) {
            Swal.fire('Lunas!', resp.message, 'success').then(() => location.reload());
        }).fail(function(xhr) {
            const msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Gagal memproses pembayaran.';
            Swal.fire('Gagal', msg, 'error');
        });
    });
}

function bayarSemuaGaji() {
    Swal.fire({
        title: 'Bayar Semua Gaji Periode Ini?',
        text: 'Semua slip yang masih Draft / Disetujui akan dibayar sekaligus, kasbon terpotong menjadi Lunas, dan otomatis tercatat ke Buku Kas.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#16a34a',
        confirmButtonText: 'Ya, Bayar Semua',
        cancelButtonText: 'Batal'
    }).then((res) => {
        if (!res.isConfirmed) return;
        Swal.fire({ title: 'Memproses Pembayaran Massal...', allowOutsideClick: false, didOpen: () => Swal.showLoading() });
        $.post('<?= base_url('penggajian/bayar-semua') ?>', {
            bulan: '<?= (int)$bulan ?>',
            tahun: '<?= (int)$tahun ?>',
            id_cabang: '<?= esc($filterCabang) ?>'
        }, function(resp) {
            Swal.fire('Berhasil!', resp.message, 'success').then(() => location.reload());
        }).fail(function(xhr) {
            const msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Gagal memproses.';
            Swal.fire('Gagal', msg, 'error');
        });
    });
}

function hapusSlip(id, kode) {
    Swal.fire({
        title: `Hapus Draft ${kode}?`,
        text: 'Draft slip ini dapat dihitung ulang lagi kapan saja.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        confirmButtonText: 'Hapus',
        cancelButtonText: 'Batal'
    }).then((res) => {
        if (!res.isConfirmed) return;
        $.post(`<?= base_url('penggajian/hapus-slip') ?>/${id}`, function(resp) {
            Swal.fire('Terhapus', resp.message, 'success').then(() => location.reload());
        }).fail((xhr) => {
            const msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Gagal menghapus.';
            Swal.fire('Gagal', msg, 'error');
        });
    });
}

function hapusKasbon(id) {
    Swal.fire({
        title: 'Hapus Catatan Kasbon?',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        confirmButtonText: 'Ya, Hapus',
        cancelButtonText: 'Batal'
    }).then((res) => {
        if (!res.isConfirmed) return;
        $.post(`<?= base_url('penggajian/hapus-kasbon') ?>/${id}`, function(resp) {
            Swal.fire('Terhapus', resp.message, 'success').then(() => location.reload());
        }).fail((xhr) => {
            const msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Gagal menghapus.';
            Swal.fire('Gagal', msg, 'error');
        });
    });
}
</script>
<?= $this->endSection() ?>
