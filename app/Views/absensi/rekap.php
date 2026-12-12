<?= $this->extend('layout/main') ?>

<?= $this->section('content') ?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <div class="badge bg-primary-subtle text-primary border border-primary-subtle mb-1">
            <i class="bi bi-phone-fill me-1"></i> Absensi Karyawan &amp; Android PWA
        </div>
        <h4 class="fw-bold mb-1">Monitoring Absensi &amp; Lokasi GPS Toko</h4>
        <small class="text-muted">Pantau kehadiran harian, foto selfie masuk/pulang, titik koordinat GPS karyawan, dan atur jam kerja cabang.</small>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="<?= base_url('absensi') ?>" target="_blank" class="btn btn-outline-primary rounded-pill px-3 fw-semibold">
            <i class="bi bi-phone me-1"></i> Buka Mode HP Android
        </a>
        <button type="button" class="btn btn-outline-success rounded-pill px-3 fw-semibold" data-bs-toggle="modal" data-bs-target="#modalLinkAndroid">
            <i class="bi bi-qr-code-scan me-1"></i> Link &amp; QR Absensi Android
        </button>
        <button type="button" class="btn btn-primary rounded-pill px-3 fw-semibold" data-bs-toggle="modal" data-bs-target="#modalAbsensiManual">
            <i class="bi bi-plus-circle me-1"></i> Input / Koreksi Absensi
        </button>
        <a href="<?= base_url('penggajian?bulan=' . $bulan . '&tahun=' . $tahun) ?>" class="btn btn-success rounded-pill px-3 fw-semibold">
            <i class="bi bi-cash-coin me-1"></i> Hitung Gaji Bulan Ini
        </a>
    </div>
</div>

<!-- Ringkasan Hari Ini -->
<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="card-modern p-3 border-start border-4 border-success">
            <small class="text-muted d-block">Hadir Tepat Waktu (Hari Ini)</small>
            <h4 class="fw-bold text-success mb-0"><?= (int)$statToday['hadir'] ?> Orang</h4>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card-modern p-3 border-start border-4 border-warning">
            <small class="text-muted d-block">Terlambat (Hari Ini)</small>
            <h4 class="fw-bold text-warning mb-0"><?= (int)$statToday['telat'] ?> Orang</h4>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card-modern p-3 border-start border-4 border-info">
            <small class="text-muted d-block">Izin / Sakit (Hari Ini)</small>
            <h4 class="fw-bold text-info mb-0"><?= (int)$statToday['izin'] ?> Orang</h4>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card-modern p-3 border-start border-4 border-secondary">
            <small class="text-muted d-block">Kasir Belum Absen (Hari Ini)</small>
            <h4 class="fw-bold text-secondary mb-0"><?= (int)$statToday['belum'] ?> Orang</h4>
        </div>
    </div>
</div>

<!-- Nav Tabs -->
<ul class="nav nav-pills gap-2 mb-3" role="tablist">
    <li class="nav-item">
        <button class="nav-link active fw-semibold rounded-pill px-4" data-bs-toggle="pill" data-bs-target="#pane-log-absen" type="button">
            <i class="bi bi-list-check me-1"></i> Log Kehadiran &amp; Selfie
        </button>
    </li>
    <li class="nav-item">
        <button class="nav-link fw-semibold rounded-pill px-4" data-bs-toggle="pill" data-bs-target="#pane-rekap-bulan" type="button">
            <i class="bi bi-calendar3 me-1"></i> Ringkasan Bulanan per Karyawan
        </button>
    </li>
    <li class="nav-item">
        <button class="nav-link fw-semibold rounded-pill px-4" data-bs-toggle="pill" data-bs-target="#pane-setting-gps" type="button">
            <i class="bi bi-geo-alt-fill me-1"></i> Pengaturan Shift &amp; GPS Toko
        </button>
    </li>
</ul>

<div class="tab-content">
    <!-- TAB 1: LOG ABSENSI HARIAN / BULANAN -->
    <div class="tab-pane fade show active" id="pane-log-absen">
        <div class="card-modern p-4">
            <form method="GET" action="<?= base_url('absensi/rekap') ?>" class="row g-2 align-items-end mb-4">
                <div class="col-md-2">
                    <label class="form-label small fw-semibold text-muted">Bulan</label>
                    <select name="bulan" class="form-select form-select-sm">
                        <?php for ($b = 1; $b <= 12; $b++): ?>
                            <option value="<?= $b ?>" <?= $b === (int)$bulan ? 'selected' : '' ?>>
                                <?= date('F', mktime(0,0,0,$b,1)) ?>
                            </option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold text-muted">Tahun</label>
                    <select name="tahun" class="form-select form-select-sm">
                        <?php for ($t = (int)date('Y') - 1; $t <= (int)date('Y') + 1; $t++): ?>
                            <option value="<?= $t ?>" <?= $t === (int)$tahun ? 'selected' : '' ?>><?= $t ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold text-muted">Tanggal Spesifik (Opsional)</label>
                    <input type="date" name="tanggal" value="<?= esc($tanggalFilter) ?>" class="form-control form-control-sm">
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold text-muted">Cabang</label>
                    <select name="id_cabang" class="form-select form-select-sm">
                        <option value="semua">Semua Cabang</option>
                        <?php foreach ($cabangList as $cb): ?>
                            <option value="<?= $cb['id'] ?>" <?= (string)$filterCabang === (string)$cb['id'] ? 'selected' : '' ?>>
                                <?= esc($cb['nama_cabang']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold text-muted">Karyawan</label>
                    <select name="user_id" class="form-select form-select-sm">
                        <option value="semua">Semua Karyawan</option>
                        <?php foreach ($karyawanList as $kr): ?>
                            <option value="<?= $kr['user_id'] ?>" <?= (string)$filterUser === (string)$kr['user_id'] ? 'selected' : '' ?>>
                                <?= esc($kr['nama_user']) ?> (<?= esc($kr['kode_user']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2 d-flex gap-1">
                    <button type="submit" class="btn btn-primary btn-sm rounded-pill px-3 flex-fill fw-semibold">
                        <i class="bi bi-funnel me-1"></i>Filter
                    </button>
                    <a href="<?= base_url('absensi/rekap') ?>" class="btn btn-light btn-sm rounded-pill px-2" title="Reset">
                        <i class="bi bi-arrow-counterclockwise"></i>
                    </a>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-hover align-middle" id="table-absensi-log">
                    <thead class="table-light small text-uppercase">
                        <tr>
                            <th>Tanggal</th>
                            <th>Karyawan</th>
                            <th>Cabang</th>
                            <th class="text-center">Masuk &amp; Selfie</th>
                            <th class="text-center">Pulang &amp; Selfie</th>
                            <th class="text-center">Status</th>
                            <th style="min-width: 220px;">Lokasi Tempat (GPS)</th>
                            <th class="text-center">GPS / Jarak</th>
                            <th class="text-center">Lembur</th>
                            <th class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($absensiRows as $row): ?>
                            <tr>
                                <td class="fw-semibold text-nowrap"><?= date('d/m/Y', strtotime($row['tanggal'])) ?></td>
                                <td>
                                    <div class="fw-bold text-dark"><?= esc($row['nama_user']) ?></div>
                                    <small class="text-muted"><?= esc($row['kode_user']) ?></small>
                                </td>
                                <td><span class="badge bg-light text-dark border"><?= esc($row['nama_cabang'] ?? 'Toko') ?></span></td>
                                <td class="text-center">
                                    <?php if (!empty($row['jam_masuk'])): ?>
                                        <div class="fw-bold text-success small"><?= date('H:i:s', strtotime($row['jam_masuk'])) ?></div>
                                        <?php if (!empty($row['foto_masuk'])): ?>
                                            <img src="<?= esc($row['foto_masuk']) ?>" alt="Selfie Masuk" class="rounded border mt-1 shadow-sm" style="width:42px;height:42px;object-fit:cover;cursor:pointer;" onclick="previewFotoAbsen(this.src, 'Selfie Masuk - <?= esc($row['nama_user']) ?>')">
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span class="text-muted small">-</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center">
                                    <?php if (!empty($row['jam_pulang'])): ?>
                                        <div class="fw-bold text-primary small"><?= date('H:i:s', strtotime($row['jam_pulang'])) ?></div>
                                        <?php if (!empty($row['foto_pulang'])): ?>
                                            <img src="<?= esc($row['foto_pulang']) ?>" alt="Selfie Pulang" class="rounded border mt-1 shadow-sm" style="width:42px;height:42px;object-fit:cover;cursor:pointer;" onclick="previewFotoAbsen(this.src, 'Selfie Pulang - <?= esc($row['nama_user']) ?>')">
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span class="text-muted small">-</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center">
                                    <?php
                                        $stBadge = match($row['status_kehadiran']) {
                                            'Hadir' => 'bg-success',
                                            'Terlambat' => 'bg-warning text-dark',
                                            'Izin', 'Sakit' => 'bg-info text-dark',
                                            default => 'bg-danger',
                                        };
                                    ?>
                                    <span class="badge <?= $stBadge ?>"><?= esc($row['status_kehadiran']) ?></span>
                                    <?php if ((int)$row['menit_terlambat'] > 0): ?>
                                        <small class="d-block text-danger fw-semibold" style="font-size:0.72rem;">Telat <?= (int)$row['menit_terlambat'] ?> mnt</small>
                                    <?php endif; ?>
                                    <?php if (!empty($row['catatan'])): ?>
                                        <small class="d-block text-muted text-truncate" style="max-width:130px;font-size:0.7rem;" title="<?= esc($row['catatan']) ?>"><?= esc($row['catatan']) ?></small>
                                    <?php endif; ?>
                                </td>
                                <td class="small" style="min-width: 220px;">
                                    <?php if (!empty($row['alamat_masuk']) || !empty($row['lat_masuk'])): ?>
                                        <div class="mb-1">
                                            <span class="badge bg-success-subtle text-success border border-success-subtle" style="font-size:0.65rem;">Masuk</span>
                                            <?php if (!empty($row['alamat_masuk'])): ?>
                                                <span class="text-dark fw-medium" style="font-size:0.78rem;"><?= esc($row['alamat_masuk']) ?></span>
                                            <?php elseif (!empty($row['lat_masuk']) && !empty($row['lng_masuk'])): ?>
                                                <a href="https://maps.google.com/?q=<?= esc($row['lat_masuk']) ?>,<?= esc($row['lng_masuk']) ?>" target="_blank" class="text-muted text-decoration-none" style="font-size:0.75rem;">
                                                    <?= number_format((float)$row['lat_masuk'], 5) ?>, <?= number_format((float)$row['lng_masuk'], 5) ?>
                                                </a>
                                            <?php endif; ?>
                                        </div>
                                    <?php endif; ?>
                                    <?php if (!empty($row['alamat_pulang']) || !empty($row['lat_pulang'])): ?>
                                        <div>
                                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle" style="font-size:0.65rem;">Pulang</span>
                                            <?php if (!empty($row['alamat_pulang'])): ?>
                                                <span class="text-dark fw-medium" style="font-size:0.78rem;"><?= esc($row['alamat_pulang']) ?></span>
                                            <?php elseif (!empty($row['lat_pulang']) && !empty($row['lng_pulang'])): ?>
                                                <a href="https://maps.google.com/?q=<?= esc($row['lat_pulang']) ?>,<?= esc($row['lng_pulang']) ?>" target="_blank" class="text-muted text-decoration-none" style="font-size:0.75rem;">
                                                    <?= number_format((float)$row['lat_pulang'], 5) ?>, <?= number_format((float)$row['lng_pulang'], 5) ?>
                                                </a>
                                            <?php endif; ?>
                                        </div>
                                    <?php endif; ?>
                                    <?php if (empty($row['alamat_masuk']) && empty($row['lat_masuk']) && empty($row['alamat_pulang']) && empty($row['lat_pulang'])): ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center small">
                                    <?php if (!empty($row['lat_masuk']) && !empty($row['lng_masuk'])): ?>
                                        <div>
                                            <a href="https://maps.google.com/?q=<?= esc($row['lat_masuk']) ?>,<?= esc($row['lng_masuk']) ?>" target="_blank" class="badge <?= ((int)$row['lokasi_masuk_valid'] === 1) ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' ?> text-decoration-none border" title="Lokasi GPS Masuk">
                                                <i class="bi bi-geo-alt-fill me-1"></i>In: <?= $row['jarak_masuk_meter'] !== null ? ((int)$row['jarak_masuk_meter'] . ' m') : 'Peta' ?>
                                            </a>
                                        </div>
                                    <?php endif; ?>
                                    <?php if (!empty($row['lat_pulang']) && !empty($row['lng_pulang'])): ?>
                                        <div class="mt-1">
                                            <a href="https://maps.google.com/?q=<?= esc($row['lat_pulang']) ?>,<?= esc($row['lng_pulang']) ?>" target="_blank" class="badge <?= ((int)$row['lokasi_pulang_valid'] === 1) ? 'bg-primary-subtle text-primary' : 'bg-danger-subtle text-danger' ?> text-decoration-none border" title="Lokasi GPS Pulang">
                                                <i class="bi bi-geo-alt-fill me-1"></i>Out: <?= $row['jarak_pulang_meter'] !== null ? ((int)$row['jarak_pulang_meter'] . ' m') : 'Peta' ?>
                                            </a>
                                        </div>
                                    <?php endif; ?>
                                    <?php if (empty($row['lat_masuk']) && empty($row['lat_pulang'])): ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center small">
                                    <?php if ((int)$row['menit_lembur'] > 0): ?>
                                        <span class="badge bg-primary-subtle text-primary border"><?= round(((int)$row['menit_lembur']) / 60, 1) ?> jam</span>
                                    <?php else: ?>
                                        <span class="text-muted">0</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center text-nowrap">
                                    <button type="button" class="btn btn-xs btn-outline-primary" onclick='editAbsensiManual(<?= json_encode([
                                        "user_id" => $row["user_id"],
                                        "id_cabang" => $row["id_cabang"],
                                        "tanggal" => $row["tanggal"],
                                        "status_kehadiran" => $row["status_kehadiran"],
                                        "jam_masuk" => !empty($row["jam_masuk"]) ? date("H:i", strtotime($row["jam_masuk"])) : "",
                                        "jam_pulang" => !empty($row["jam_pulang"]) ? date("H:i", strtotime($row["jam_pulang"])) : "",
                                        "menit_terlambat" => $row["menit_terlambat"],
                                        "menit_lembur" => $row["menit_lembur"],
                                        "catatan" => $row["catatan"] ?? "",
                                    ]) ?>)' title="Koreksi Absensi">
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                    <button type="button" class="btn btn-xs btn-outline-danger" onclick="hapusAbsensi(<?= (int)$row['id'] ?>)" title="Hapus">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- TAB 2: REKAP BULANAN PER KARYAWAN -->
    <div class="tab-pane fade" id="pane-rekap-bulan">
        <div class="card-modern p-4">
            <h6 class="fw-bold mb-3">Rekap Akumulasi Kehadiran Bulan <?= date('F Y', strtotime(sprintf('%04d-%02d-01', $tahun, $bulan))) ?></h6>
            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle">
                    <thead class="table-light small text-uppercase">
                        <tr>
                            <th>Kode</th>
                            <th>Nama Karyawan</th>
                            <th>Cabang</th>
                            <th class="text-center text-success">Hadir</th>
                            <th class="text-center text-warning">Terlambat</th>
                            <th class="text-center text-info">Izin / Sakit</th>
                            <th class="text-center text-danger">Alfa</th>
                            <th class="text-center">Total Masuk</th>
                            <th class="text-center">Lembur (Jam)</th>
                            <th class="text-center">Kalender</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($karyawanList as $kr): ?>
                            <?php
                                $rk = $rekapMap[(int)$kr['user_id']] ?? ['hari_hadir'=>0,'hari_terlambat'=>0,'hari_izin_sakit'=>0,'hari_alfa'=>0,'total_jam_lembur'=>0];
                                $totalMasuk = $rk['hari_hadir'] + $rk['hari_terlambat'];
                            ?>
                            <tr>
                                <td class="fw-bold text-primary"><?= esc($kr['kode_user']) ?></td>
                                <td class="fw-semibold"><?= esc($kr['nama_user']) ?></td>
                                <td><small class="text-muted"><?= esc($kr['nama_cabang'] ?? '-') ?></small></td>
                                <td class="text-center fw-bold text-success"><?= (int)$rk['hari_hadir'] ?></td>
                                <td class="text-center fw-bold text-warning"><?= (int)$rk['hari_terlambat'] ?></td>
                                <td class="text-center fw-bold text-info"><?= (int)$rk['hari_izin_sakit'] ?></td>
                                <td class="text-center fw-bold text-danger"><?= (int)$rk['hari_alfa'] ?></td>
                                <td class="text-center fw-bold"><?= $totalMasuk ?> hari</td>
                                <td class="text-center"><?= number_format((float)$rk['total_jam_lembur'], 1) ?> jam</td>
                                <td class="text-center">
                                    <button type="button" class="btn btn-xs btn-outline-primary rounded-pill px-2 fw-semibold" onclick="bukaKalenderKaryawan(<?= (int)$kr['user_id'] ?>, <?= (int)$bulan ?>, <?= (int)$tahun ?>)">
                                        <i class="bi bi-calendar3 me-1"></i>Kalender
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- TAB 3: PENGATURAN JAM KERJA & LOKASI GPS TOKO -->
    <div class="tab-pane fade" id="pane-setting-gps">
        <div class="row g-4">
            <?php foreach ($cabangList as $cb): $st = $settingsList[$cb['id']] ?? []; ?>
                <div class="col-lg-6">
                    <div class="card-modern p-4">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <div>
                                <span class="badge bg-primary-subtle text-primary mb-1"><?= esc($cb['kode_cabang']) ?></span>
                                <h6 class="fw-bold mb-0"><?= esc($cb['nama_cabang']) ?></h6>
                            </div>
                            <button type="button" class="btn btn-sm btn-outline-success rounded-pill px-3" onclick="ambilGpsToko(<?= (int)$cb['id'] ?>)">
                                <i class="bi bi-crosshair me-1"></i>Ambil Koordinat Lokasi Saat Ini
                            </button>
                        </div>

                        <form action="<?= base_url('absensi/simpan-pengaturan') ?>" method="POST">
                            <input type="hidden" name="id_cabang" value="<?= (int)$cb['id'] ?>">
                            <div class="row g-3">
                                <div class="col-4">
                                    <label class="form-label small fw-semibold">Jam Masuk</label>
                                    <input type="time" name="jam_masuk" class="form-control form-control-sm" value="<?= esc($st['jam_masuk'] ?? '08:00') ?>" required>
                                </div>
                                <div class="col-4">
                                    <label class="form-label small fw-semibold">Jam Pulang</label>
                                    <input type="time" name="jam_pulang" class="form-control form-control-sm" value="<?= esc($st['jam_pulang'] ?? '21:00') ?>" required>
                                </div>
                                <div class="col-4">
                                    <label class="form-label small fw-semibold">Toleransi Telat (Mnt)</label>
                                    <input type="number" name="toleransi_telat_menit" class="form-control form-control-sm" value="<?= (int)($st['toleransi_telat_menit'] ?? 15) ?>" min="0">
                                </div>

                                <div class="col-4">
                                    <label class="form-label small fw-semibold">Latitude Toko</label>
                                    <input type="text" name="latitude" id="lat-cabang-<?= (int)$cb['id'] ?>" class="form-control form-control-sm" placeholder="-6.40xxx" value="<?= esc($st['latitude'] ?? '') ?>">
                                </div>
                                <div class="col-4">
                                    <label class="form-label small fw-semibold">Longitude Toko</label>
                                    <input type="text" name="longitude" id="lng-cabang-<?= (int)$cb['id'] ?>" class="form-control form-control-sm" placeholder="106.96xxx" value="<?= esc($st['longitude'] ?? '') ?>">
                                </div>
                                <div class="col-4">
                                    <label class="form-label small fw-semibold">Radius Absen (Meter)</label>
                                    <input type="number" name="radius_meter" class="form-control form-control-sm" value="<?= (int)($st['radius_meter'] ?? 150) ?>" min="10">
                                </div>

                                <div class="col-4">
                                    <label class="form-label small fw-semibold">Default Denda Telat</label>
                                    <input type="text" name="denda_telat_default" class="form-control form-control-sm input-currency" value="<?= number_format((float)($st['denda_telat_default'] ?? 10000), 0, ',', '.') ?>">
                                </div>
                                <div class="col-4">
                                    <label class="form-label small fw-semibold">Default Denda Alfa</label>
                                    <input type="text" name="denda_alfa_default" class="form-control form-control-sm input-currency" value="<?= number_format((float)($st['denda_alfa_default'] ?? 50000), 0, ',', '.') ?>">
                                </div>
                                <div class="col-4">
                                    <label class="form-label small fw-semibold">Default Uang Makan/Hr</label>
                                    <input type="text" name="uang_makan_default" class="form-control form-control-sm input-currency" value="<?= number_format((float)($st['uang_makan_default'] ?? 15000), 0, ',', '.') ?>">
                                </div>

                                <div class="col-6">
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox" name="wajib_selfie" value="1" id="selfie-<?= (int)$cb['id'] ?>" <?= ((int)($st['wajib_selfie'] ?? 1) === 1) ? 'checked' : '' ?>>
                                        <label class="form-check-label small fw-semibold" for="selfie-<?= (int)$cb['id'] ?>">Wajib Selfie Kamera HP</label>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox" name="wajib_gps" value="1" id="gps-<?= (int)$cb['id'] ?>" <?= ((int)($st['wajib_gps'] ?? 1) === 1) ? 'checked' : '' ?>>
                                        <label class="form-check-label small fw-semibold" for="gps-<?= (int)$cb['id'] ?>">Wajib GPS Dalam Radius</label>
                                    </div>
                                </div>

                                <div class="col-12 d-flex justify-content-between align-items-center pt-2">
                                    <?php if (!empty($st['latitude']) && !empty($st['longitude'])): ?>
                                        <a href="https://maps.google.com/?q=<?= esc($st['latitude']) ?>,<?= esc($st['longitude']) ?>" target="_blank" class="small text-decoration-none">
                                            <i class="bi bi-map me-1"></i>Cek Titik di Google Maps
                                        </a>
                                    <?php else: ?>
                                        <small class="text-warning"><i class="bi bi-info-circle me-1"></i>Koordinat belum diisi</small>
                                    <?php endif; ?>
                                    <button type="submit" class="btn btn-primary btn-sm rounded-pill px-4 fw-semibold">Simpan Pengaturan</button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<!-- Modal Preview Foto Selfie -->
<div class="modal fade" id="modalPreviewFoto" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow">
            <div class="modal-header">
                <h6 class="modal-title fw-bold" id="previewFotoTitle">Foto Selfie Absensi</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body text-center">
                <img id="previewFotoImg" src="" alt="Foto" class="img-fluid rounded-3 shadow-sm">
            </div>
        </div>
    </div>
</div>

<!-- Modal Input / Koreksi Absensi Manual -->
<div class="modal fade" id="modalAbsensiManual" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow">
            <form action="<?= base_url('absensi/simpan-manual') ?>" method="POST">
                <div class="modal-header bg-primary text-white">
                    <h6 class="modal-title fw-bold mb-0"><i class="bi bi-pencil-square me-2"></i>Input / Koreksi Absensi Karyawan</h6>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body row g-3">
                    <div class="col-md-7">
                        <label class="form-label small fw-semibold">Karyawan</label>
                        <select name="user_id" id="man-user_id" class="form-select" required>
                            <?php foreach ($karyawanList as $kr): ?>
                                <option value="<?= $kr['user_id'] ?>"><?= esc($kr['nama_user']) ?> (<?= esc($kr['kode_user']) ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-5">
                        <label class="form-label small fw-semibold">Tanggal</label>
                        <input type="date" name="tanggal" id="man-tanggal" class="form-control" value="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Cabang</label>
                        <select name="id_cabang" id="man-id_cabang" class="form-select">
                            <?php foreach ($cabangList as $cb): ?>
                                <option value="<?= $cb['id'] ?>"><?= esc($cb['nama_cabang']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Status Kehadiran</label>
                        <select name="status_kehadiran" id="man-status" class="form-select" required>
                            <option value="Hadir">Hadir</option>
                            <option value="Terlambat">Terlambat</option>
                            <option value="Izin">Izin</option>
                            <option value="Sakit">Sakit</option>
                            <option value="Alfa">Alfa (Mangkir)</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Jam Masuk (Opsional)</label>
                        <input type="time" name="jam_masuk" id="man-jam_masuk" class="form-control" value="08:00">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Jam Pulang (Opsional)</label>
                        <input type="time" name="jam_pulang" id="man-jam_pulang" class="form-control" value="21:00">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Menit Terlambat</label>
                        <input type="number" name="menit_terlambat" id="man-telat" class="form-control" value="0" min="0">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Menit Lembur</label>
                        <input type="number" name="menit_lembur" id="man-lembur" class="form-control" value="0" min="0">
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Catatan</label>
                        <input type="text" name="catatan" id="man-catatan" class="form-control" placeholder="Keterangan koreksi / izin...">
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-light rounded-pill px-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary rounded-pill px-4 fw-bold">Simpan Absensi</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Link & QR Absensi HP Android -->
<div class="modal fade" id="modalLinkAndroid" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow text-center">
            <div class="modal-header bg-success text-white">
                <h6 class="modal-title fw-bold mb-0"><i class="bi bi-android2 me-2"></i>Akses Absensi dari HP Android Karyawan</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <p class="small text-muted mb-3">
                    Karyawan cukup buka link berikut di Chrome HP Android, login dengan akun kasir masing-masing, lalu pilih <strong>Tambahkan ke Layar Utama (Install App)</strong>.
                </p>
                <div id="qr-absensi-container" class="d-inline-block p-3 bg-white border rounded-4 shadow-sm mb-3"></div>
                <div class="input-group input-group-sm mb-3">
                    <input type="text" id="input-link-absensi" class="form-control fw-semibold text-primary" value="<?= base_url('absensi') ?>" readonly>
                    <button type="button" class="btn btn-primary" onclick="copyLinkAbsensi()"><i class="bi bi-clipboard me-1"></i>Salin</button>
                </div>
                <a href="https://wa.me/?text=<?= urlencode('Silakan akses & pasang aplikasi Absensi Karyawan Kios Sabun & Parfum di HP Android melalui link berikut: ' . base_url('absensi')) ?>" target="_blank" class="btn btn-success rounded-pill px-4 fw-semibold w-100">
                    <i class="bi bi-whatsapp me-2"></i>Bagikan Link ke Grup WhatsApp Toko
                </a>
            </div>
        </div>
    </div>
</div>

<!-- Modal Kalender Absensi 1 Bulan (Admin View) -->
<div class="modal fade" id="modalKalenderAdmin" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow-lg">
            <div class="modal-header bg-primary text-white">
                <h6 class="modal-title fw-bold mb-0"><i class="bi bi-calendar3 me-2"></i>Kalender Absensi: <span id="adm-cal-title"></span></h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <div class="d-flex flex-wrap gap-2 justify-content-between align-items-center mb-3">
                    <div id="adm-cal-summary" class="d-flex flex-wrap gap-2 small"></div>
                    <div class="d-flex gap-1 small" style="font-size:0.72rem;">
                        <span class="badge" style="background:#dcfce7;color:#166534;border:1px solid #86efac;">Hadir</span>
                        <span class="badge" style="background:#fef9c3;color:#854d0e;border:1px solid #fde047;">Telat</span>
                        <span class="badge" style="background:#e0f2fe;color:#075985;border:1px solid #7dd3fc;">Izin/Sakit</span>
                        <span class="badge" style="background:#fee2e2;color:#991b1b;border:1px solid #fca5a5;">Alfa</span>
                    </div>
                </div>
                <div id="adm-cal-grid" style="display:grid;grid-template-columns:repeat(7,minmax(0,1fr));gap:6px;"></div>
            </div>
        </div>
    </div>
</div>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js"></script>
<script>
$(document).ready(function() {
    $('#table-absensi-log').DataTable({
        order: [],
        pageLength: 25,
        language: { search: "Cari Catatan:" }
    });

    if (window.QRCode && document.getElementById('qr-absensi-container')) {
        new QRCode(document.getElementById('qr-absensi-container'), {
            text: "<?= base_url('absensi') ?>",
            width: 180,
            height: 180
        });
    }
});

function previewFotoAbsen(src, title) {
    $('#previewFotoTitle').text(title);
    $('#previewFotoImg').attr('src', src);
    $('#modalPreviewFoto').modal('show');
}

function editAbsensiManual(d) {
    $('#man-user_id').val(d.user_id).trigger('change');
    $('#man-id_cabang').val(d.id_cabang).trigger('change');
    $('#man-tanggal').val(d.tanggal);
    $('#man-status').val(d.status_kehadiran).trigger('change');
    $('#man-jam_masuk').val(d.jam_masuk);
    $('#man-jam_pulang').val(d.jam_pulang);
    $('#man-telat').val(d.menit_terlambat);
    $('#man-lembur').val(d.menit_lembur);
    $('#man-catatan').val(d.catatan);
    $('#modalAbsensiManual').modal('show');
}

function hapusAbsensi(id) {
    Swal.fire({
        title: 'Hapus Catatan Absensi?',
        text: 'Data absensi ini akan dihapus permanen.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        confirmButtonText: 'Ya, Hapus',
        cancelButtonText: 'Batal'
    }).then((res) => {
        if (!res.isConfirmed) return;
        $.post(`<?= base_url('absensi/hapus') ?>/${id}`, function(resp) {
            Swal.fire('Terhapus', resp.message, 'success').then(() => location.reload());
        }).fail(() => Swal.fire('Gagal', 'Tidak dapat menghapus data.', 'error'));
    });
}

function ambilGpsToko(idCabang) {
    if (!navigator.geolocation) {
        Swal.fire('Error', 'Browser ini tidak mendukung GPS.', 'error');
        return;
    }
    Swal.fire({ title: 'Mengambil GPS Lokasi Toko...', allowOutsideClick: false, didOpen: () => Swal.showLoading() });
    navigator.geolocation.getCurrentPosition(
        (pos) => {
            $(`#lat-cabang-${idCabang}`).val(pos.coords.latitude.toFixed(7));
            $(`#lng-cabang-${idCabang}`).val(pos.coords.longitude.toFixed(7));
            Swal.fire('Berhasil', 'Koordinat lokasi saat ini berhasil diisi! Klik tombol Simpan Pengaturan untuk menyimpan.', 'success');
        },
        () => {
            Swal.fire('Gagal', 'Gagal mengambil GPS. Pastikan izin lokasi browser aktif.', 'error');
        },
        { enableHighAccuracy: true, timeout: 15000 }
    );
}

function copyLinkAbsensi() {
    const inp = document.getElementById('input-link-absensi');
    inp.select();
    navigator.clipboard.writeText(inp.value);
    Swal.fire({ icon: 'success', title: 'Link Disalin', text: inp.value, timer: 1400, showConfirmButton: false });
}

function bukaKalenderKaryawan(userId, bulan, tahun) {
    $('#adm-cal-title').text('Memuat...');
    $('#adm-cal-grid').html('<div class="col-12 text-center py-4 text-muted">Memuat kalender...</div>');
    $('#modalKalenderAdmin').modal('show');

    $.getJSON('<?= base_url('absensi/kalender-data') ?>', { user_id: userId, bulan: bulan, tahun: tahun }, function(res) {
        if (!res || res.status !== 'success') return;
        const u = res.user || {};
        const namaBln = ['','Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
        $('#adm-cal-title').text(`${u.nama_user || ''} (${u.kode_user || ''}) - ${namaBln[res.bulan] || res.bulan} ${res.tahun}`);

        const sm = res.summary || {};
        $('#adm-cal-summary').html(`
            <span class="badge bg-success-subtle text-success border">Hadir: ${sm.Hadir || 0}</span>
            <span class="badge bg-warning-subtle text-dark border">Telat: ${sm.Terlambat || 0}</span>
            <span class="badge bg-info-subtle text-info border">Izin/Sakit: ${sm.IzinSakit || 0}</span>
            <span class="badge bg-danger-subtle text-danger border">Alfa: ${sm.Alfa || 0}</span>
        `);

        let html = '';
        ['Sen','Sel','Rab','Kam','Jum','Sab','Min'].forEach(h => {
            html += `<div class="text-center small fw-bold text-muted py-1">${h}</div>`;
        });
        const pad = Math.max(0, (res.first_day_iso || 1) - 1);
        for (let p = 0; p < pad; p++) {
            html += `<div></div>`;
        }
        const ym = `${res.tahun}-${String(res.bulan).padStart(2, '0')}`;
        for (let d = 1; d <= res.days_in_month; d++) {
            const key = `${ym}-${String(d).padStart(2, '0')}`;
            const rec = (res.days && res.days[key]) ? res.days[key] : null;
            let style = 'background:#f8fafc;border:1px solid #e2e8f0;color:#64748b;';
            let badge = '-';
            let jam = '';
            if (rec) {
                badge = rec.status;
                jam = rec.jam_masuk ? `${rec.jam_masuk}${rec.jam_pulang ? '-' + rec.jam_pulang : ''}` : '';
                if (rec.status === 'Hadir') style = 'background:#dcfce7;border:1px solid #86efac;color:#166534;';
                else if (rec.status === 'Terlambat') style = 'background:#fef9c3;border:1px solid #fde047;color:#854d0e;';
                else if (rec.status === 'Izin' || rec.status === 'Sakit') style = 'background:#e0f2fe;border:1px solid #7dd3fc;color:#075985;';
                else if (rec.status === 'Alfa') style = 'background:#fee2e2;border:1px solid #fca5a5;color:#991b1b;';
            }
            html += `
                <div class="rounded-3 p-1 text-center" style="${style} min-height:62px;">
                    <div class="fw-bold small">${d}</div>
                    <div style="font-size:0.65rem;font-weight:700;">${badge}</div>
                    <div style="font-size:0.60rem;">${jam}</div>
                </div>
            `;
        }
        $('#adm-cal-grid').html(html);
    });
}
</script>
<!-- Modal Kalender Absensi 1 Bulan (Admin View) -->
<div class="modal fade" id="modalKalenderAdmin" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow-lg">
            <div class="modal-header bg-primary text-white">
                <h6 class="modal-title fw-bold mb-0"><i class="bi bi-calendar3 me-2"></i>Kalender Absensi: <span id="adm-cal-title"></span></h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <div class="d-flex flex-wrap gap-2 justify-content-between align-items-center mb-3">
                    <div id="adm-cal-summary" class="d-flex flex-wrap gap-2 small"></div>
                    <div class="d-flex gap-1 small" style="font-size:0.72rem;">
                        <span class="badge" style="background:#dcfce7;color:#166534;border:1px solid #86efac;">Hadir</span>
                        <span class="badge" style="background:#fef9c3;color:#854d0e;border:1px solid #fde047;">Telat</span>
                        <span class="badge" style="background:#e0f2fe;color:#075985;border:1px solid #7dd3fc;">Izin/Sakit</span>
                        <span class="badge" style="background:#fee2e2;color:#991b1b;border:1px solid #fca5a5;">Alfa</span>
                    </div>
                </div>
                <div id="adm-cal-grid" style="display:grid;grid-template-columns:repeat(7,minmax(0,1fr));gap:6px;"></div>
            </div>
        </div>
    </div>
</div>

<?= $this->endSection() ?>
