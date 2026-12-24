<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta name="color-scheme" content="light">
    <meta name="theme-color" content="#0284c7">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="Absensi KSP">
    <link rel="manifest" href="<?= base_url('absensi/manifest.webmanifest') ?>">
    <link rel="icon" type="image/png" sizes="192x192" href="<?= base_url('assets/images/icon-absensi-192.png') ?>">
    <link rel="apple-touch-icon" href="<?= base_url('assets/images/icon-absensi-192.png') ?>">
    <title><?= esc($title ?? 'Absensi Karyawan') ?> - Kios Sabun & Parfum</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11.10.5/dist/sweetalert2.min.css">

    <style>
        :root {
            color-scheme: light;
            --brand-primary: #0284c7;
            --brand-dark: #0f172a;
        }
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background: #f1f5f9 !important;
            color: #0f172a !important;
            padding-bottom: 84px;
            min-height: 100vh;
        }
        .mobile-shell {
            max-width: 520px;
            margin: 0 auto;
        }
        .hero-header {
            background: linear-gradient(135deg, #0f172a 0%, #0369a1 65%, #0284c7 100%);
            color: #ffffff;
            border-bottom-left-radius: 26px;
            border-bottom-right-radius: 26px;
            padding: 16px 16px 24px;
            box-shadow: 0 10px 25px -10px rgba(2, 132, 199, 0.5);
        }
        .clock-display {
            font-size: 2.1rem;
            font-weight: 800;
            letter-spacing: 1px;
            line-height: 1.1;
            font-variant-numeric: tabular-nums;
        }
        .card-app {
            background: #ffffff !important;
            color: #0f172a !important;
            border: 1px solid rgba(226, 232, 240, 0.9);
            border-radius: 18px;
            box-shadow: 0 4px 18px rgba(15, 23, 42, 0.05);
        }
        .camera-box {
            position: relative;
            width: 100%;
            aspect-ratio: 16 / 10;
            max-height: 220px;
            background: #0f172a;
            border-radius: 14px;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .camera-box video,
        .camera-box img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .camera-box video {
            transform: scaleX(-1);
        }
        .btn-absen-main {
            min-height: 54px;
            border-radius: 14px;
            font-weight: 800;
            font-size: 1rem;
            letter-spacing: 0.3px;
            box-shadow: 0 8px 18px -6px rgba(2, 132, 199, 0.5);
        }
        .bottom-nav {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            background: #ffffff;
            border-top: 1px solid #e2e8f0;
            z-index: 1030;
            padding: 8px 10px;
            box-shadow: 0 -4px 16px rgba(15, 23, 42, 0.06);
        }
        .bottom-nav-inner {
            max-width: 520px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 4px;
        }
        .bnav-btn {
            border: 0;
            background: transparent;
            color: #64748b;
            font-size: 0.72rem;
            font-weight: 600;
            padding: 4px 2px;
            border-radius: 10px;
            display: flex;
            flex-direction: column;
            align-items: center;
            text-decoration: none;
        }
        .bnav-btn i {
            font-size: 1.2rem;
            margin-bottom: 2px;
        }
        .bnav-btn.active {
            color: #0284c7;
            background: #e0f2fe;
        }
        /* Kalender Bulanan 1 s/d Akhir Bulan */
        .cal-grid {
            display: grid;
            grid-template-columns: repeat(7, minmax(0, 1fr));
            gap: 5px;
        }
        .cal-head {
            text-align: center;
            font-size: 0.68rem;
            font-weight: 700;
            color: #64748b;
            padding: 4px 0;
        }
        .cal-cell {
            border-radius: 10px;
            padding: 5px 2px;
            min-height: 54px;
            text-align: center;
            border: 1px solid #e2e8f0;
            background: #f8fafc;
            cursor: pointer;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: space-between;
            transition: transform 0.12s;
        }
        .cal-cell:active { transform: scale(0.96); }
        .cal-cell.cal-pad { background: transparent; border-color: transparent; cursor: default; }
        .cal-cell.cal-hadir { background: #dcfce7; border-color: #86efac; color: #166534; }
        .cal-cell.cal-telat { background: #fef9c3; border-color: #fde047; color: #854d0e; }
        .cal-cell.cal-izin { background: #e0f2fe; border-color: #7dd3fc; color: #075985; }
        .cal-cell.cal-alfa { background: #fee2e2; border-color: #fca5a5; color: #991b1b; }
        .cal-cell.cal-today { box-shadow: 0 0 0 2px #0284c7; }
        .cal-num { font-size: 0.78rem; font-weight: 800; line-height: 1.1; }
        .cal-time { font-size: 0.60rem; font-weight: 600; line-height: 1.1; opacity: 0.9; }
        .cal-tag { font-size: 0.56rem; font-weight: 700; text-transform: uppercase; line-height: 1; }
    </style>
</head>
<body>
<div class="mobile-shell">
    <!-- Top Hero Header -->
    <div class="hero-header">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <div class="d-flex align-items-center gap-2">
                <img src="<?= base_url('assets/images/icon-absensi-192.png') ?>" alt="KSP" width="38" height="38" class="rounded-3 border border-white border-opacity-25">
                <div>
                    <div class="fw-bold small lh-1">ABSENSI KARYAWAN</div>
                    <small class="text-white-50" style="font-size: 0.72rem;">Kios Sabun &amp; Parfum</small>
                </div>
            </div>
            <div class="d-flex gap-1">
                <button type="button" id="btn-install-pwa" class="btn btn-sm btn-warning text-dark fw-bold rounded-pill px-2 py-1 d-none" style="font-size: 0.72rem;">
                    <i class="bi bi-phone-fill me-1"></i>Pasang App
                </button>
                <a href="<?= base_url('dashboard') ?>" class="btn btn-sm btn-light bg-opacity-25 text-dark fw-semibold rounded-pill px-2 py-1" style="font-size: 0.72rem;">
                    <i class="bi bi-grid-fill me-1"></i>POS
                </a>
            </div>
        </div>

        <div class="d-flex justify-content-between align-items-end">
            <div>
                <span class="badge bg-white bg-opacity-25 text-white mb-1"><?= esc($kode_user) ?> &bull; <?= esc(strtoupper($role)) ?></span>
                <h5 class="fw-bold mb-0"><?= esc($nama_user) ?></h5>
                <small class="text-white-50" id="tanggal-hari-ini">
                    <?php
                        $hariIndo = ['Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'];
                        $blnIndo  = ['','Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
                        echo $hariIndo[(int)date('w')] . ', ' . date('d') . ' ' . $blnIndo[(int)date('n')] . ' ' . date('Y');
                    ?>
                </small>
            </div>
            <div class="text-end">
                <div class="clock-display" id="live-clock-mobile"><?= date('H:i:s') ?></div>
                <small class="text-info fw-semibold" style="font-size: 0.75rem;">WIB (Waktu Toko)</small>
            </div>
        </div>
    </div>

    <div class="px-3" style="margin-top: -14px;">
        <!-- Banner Install Android Guide -->
        <div id="pwa-tip-card" class="alert alert-info border-0 shadow-sm rounded-4 py-2 px-3 mb-3 d-flex align-items-center justify-content-between small" style="display:none !important;">
            <div>
                <i class="bi bi-android2 text-success me-1"></i>
                <strong>Pakai di HP Android:</strong> Ketuk menu Chrome (&#8942;) &rarr; <em>Tambahkan ke Layar utama</em>.
            </div>
            <button type="button" class="btn-close btn-sm" onclick="$('#pwa-tip-card').attr('style','display:none !important')"></button>
        </div>

        <!-- TAB 1: ABSEN HARI INI -->
        <div id="tab-absen" class="tab-pane-mobile <?= ($tabActive ?? 'absen') === 'absen' ? '' : 'd-none' ?>">
            <!-- Pilih Cabang Tugas & Info Shift -->
            <div class="card-app p-3 mb-3">
                <div class="row g-2 align-items-center">
                    <div class="col-7">
                        <label class="form-label small text-muted fw-semibold mb-1" style="font-size: 0.72rem;">Cabang Lokasi Kerja</label>
                        <?php if ($can_switch): ?>
                            <select id="absen-cabang" class="form-select form-select-sm fw-semibold">
                                <?php foreach ($cabangList as $cb): ?>
                                    <option value="<?= $cb['id'] ?>" <?= (int)$cb['id'] === (int)$user_cabang_id ? 'selected' : '' ?>>
                                        <?= esc($cb['nama_cabang']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        <?php else: ?>
                            <?php
                                $namaCabangUser = 'Cabang Pusat';
                                foreach ($cabangList as $cb) {
                                    if ((int)$cb['id'] === (int)$user_cabang_id) { $namaCabangUser = $cb['nama_cabang']; break; }
                                }
                            ?>
                            <input type="hidden" id="absen-cabang" value="<?= (int)$user_cabang_id ?>">
                            <div class="fw-bold text-dark small"><i class="bi bi-shop text-primary me-1"></i><?= esc($namaCabangUser) ?></div>
                        <?php endif; ?>
                    </div>
                    <div class="col-5 text-end">
                        <?php
                            $jamM = !empty($empGaji['jam_masuk_khusus']) ? $empGaji['jam_masuk_khusus'] : ($settingAktif['jam_masuk'] ?? '08:00');
                            $jamP = !empty($empGaji['jam_pulang_khusus']) ? $empGaji['jam_pulang_khusus'] : ($settingAktif['jam_pulang'] ?? '21:00');
                        ?>
                        <small class="text-muted d-block" style="font-size: 0.7rem;">Jadwal Shift</small>
                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle fw-bold" id="badge-jam-shift">
                            <?= esc($jamM) ?> - <?= esc($jamP) ?>
                        </span>
                    </div>
                </div>

                <hr class="my-2 opacity-25">

                <!-- Status Absensi Hari Ini -->
                <div class="row g-2 text-center">
                    <div class="col-6">
                        <div class="p-2 rounded-3 bg-light border">
                            <small class="text-muted d-block" style="font-size: 0.7rem;">JAM MASUK</small>
                            <?php if (!empty($absenHariIni['jam_masuk'])): ?>
                                <div class="fw-bold text-success fs-6"><?= date('H:i:s', strtotime($absenHariIni['jam_masuk'])) ?></div>
                                <span class="badge <?= $absenHariIni['status_kehadiran'] === 'Terlambat' ? 'bg-warning text-dark' : 'bg-success-subtle text-success' ?>" style="font-size: 0.65rem;">
                                    <?= esc($absenHariIni['status_kehadiran']) ?>
                                    <?= ((int)$absenHariIni['menit_terlambat'] > 0) ? ' (' . (int)$absenHariIni['menit_terlambat'] . ' mnt)' : '' ?>
                                </span>
                            <?php elseif (!empty($absenHariIni) && in_array($absenHariIni['status_kehadiran'], ['Izin','Sakit'], true)): ?>
                                <div class="fw-bold text-info fs-6"><?= esc($absenHariIni['status_kehadiran']) ?></div>
                                <small class="text-muted" style="font-size: 0.65rem;">Tercatat Hari Ini</small>
                            <?php else: ?>
                                <div class="fw-bold text-muted fs-6">--:--:--</div>
                                <small class="text-danger" style="font-size: 0.65rem;">Belum Absen</small>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="p-2 rounded-3 bg-light border">
                            <small class="text-muted d-block" style="font-size: 0.7rem;">JAM PULANG</small>
                            <?php if (!empty($absenHariIni['jam_pulang'])): ?>
                                <div class="fw-bold text-primary fs-6"><?= date('H:i:s', strtotime($absenHariIni['jam_pulang'])) ?></div>
                                <small class="text-muted" style="font-size: 0.65rem;">
                                    Kerja: <?= floor((int)$absenHariIni['durasi_kerja_menit'] / 60) ?>j <?= ((int)$absenHariIni['durasi_kerja_menit'] % 60) ?>m
                                </small>
                            <?php else: ?>
                                <div class="fw-bold text-muted fs-6">--:--:--</div>
                                <small class="text-muted" style="font-size: 0.65rem;">Belum Pulang</small>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Panel Selfie & GPS -->
            <?php $sudahLengkap = (!empty($absenHariIni['jam_masuk']) && !empty($absenHariIni['jam_pulang'])); ?>
            <?php if (!$sudahLengkap && (!isset($absenHariIni['status_kehadiran']) || !in_array($absenHariIni['status_kehadiran'], ['Izin','Sakit'], true))): ?>
            <div class="card-app p-3 mb-3">
                <!-- Status GPS -->
                <div class="d-flex justify-content-between align-items-center p-2 rounded-3 mb-3 border" id="gps-status-box" style="background: #f8fafc;">
                    <div class="d-flex align-items-center gap-2 overflow-hidden">
                        <i class="bi bi-geo-alt-fill text-primary fs-5" id="gps-icon"></i>
                        <div class="overflow-hidden">
                            <div class="fw-bold small text-truncate" id="gps-title">Mendeteksi lokasi GPS HP...</div>
                            <small class="text-muted d-block text-truncate" id="gps-subtitle" style="font-size: 0.72rem;">Mohon izinkan akses lokasi browser</small>
                        </div>
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-2 flex-shrink-0" onclick="detectGPS()">
                        <i class="bi bi-arrow-clockwise"></i>
                    </button>
                </div>

                <!-- Kamera Selfie -->
                <div class="camera-box mb-2" id="camera-container">
                    <video id="video-selfie" autoplay playsinline muted></video>
                    <img id="img-selfie-preview" class="d-none" alt="Preview Selfie">
                    <button type="button" id="btn-toggle-camera" class="btn btn-sm btn-dark position-absolute top-0 end-0 m-2 rounded-pill" onclick="toggleCamera()">
                        <i class="bi bi-arrow-repeat"></i> Balik Kamera
                    </button>
                    <div id="camera-placeholder" class="text-center text-white p-3 d-none">
                        <i class="bi bi-camera-fill fs-2 text-info d-block mb-1"></i>
                        <div class="small fw-semibold mb-2">Kamera live browser belum aktif</div>
                        <div class="d-flex flex-wrap justify-content-center gap-2">
                            <label class="btn btn-sm btn-warning text-dark fw-bold rounded-pill px-3 mb-0" for="input-camera-fallback">
                                <i class="bi bi-camera-fill me-1"></i>Ambil Selfie HP
                            </label>
                            <button type="button" class="btn btn-sm btn-outline-light rounded-pill px-3" onclick="startCamera()">Coba Live</button>
                        </div>
                    </div>
                </div>

                <div class="d-flex gap-2 mb-3">
                    <button type="button" id="btn-retake-selfie" class="btn btn-sm btn-outline-secondary rounded-pill flex-fill d-none" onclick="resetFotoSelfie()">
                        <i class="bi bi-arrow-repeat me-1"></i>Ulangi Kamera Live
                    </button>
                    <label class="btn btn-sm btn-outline-primary rounded-pill flex-fill mb-0" for="input-camera-fallback">
                        <i class="bi bi-camera-fill me-1"></i>Buka Aplikasi Kamera HP
                    </label>
                    <input type="file" id="input-camera-fallback" accept="image/*" capture="user" class="d-none">
                </div>

                <div class="mb-3">
                    <input type="text" id="absen-catatan" class="form-control form-control-sm rounded-3" placeholder="Catatan shift (opsional, misal: buka toko / tukar shift)...">
                </div>

                <?php if (empty($absenHariIni['jam_masuk'])): ?>
                    <button type="button" id="btn-submit-clock" data-tipe="masuk" class="btn btn-success w-100 btn-absen-main text-white mb-2">
                        <i class="bi bi-box-arrow-in-right me-2"></i>ABSEN MASUK SEKARANG
                    </button>
                    <button type="button" class="btn btn-outline-secondary btn-sm w-100 rounded-pill fw-semibold" data-bs-toggle="modal" data-bs-target="#modalIzinSakit">
                        <i class="bi bi-calendar2-minus me-1"></i>Tidak Masuk? Ajukan Izin / Sakit
                    </button>
                <?php else: ?>
                    <button type="button" id="btn-submit-clock" data-tipe="pulang" class="btn btn-primary w-100 btn-absen-main text-white">
                        <i class="bi bi-box-arrow-right me-2"></i>ABSEN PULANG SEKARANG
                    </button>
                <?php endif; ?>
            </div>
            <?php else: ?>
                <div class="card-app p-4 text-center mb-3">
                    <i class="bi bi-patch-check-fill text-success" style="font-size: 3rem;"></i>
                    <h6 class="fw-bold mt-2 mb-1">Absensi Hari Ini Selesai</h6>
                    <p class="text-muted small mb-0">
                        <?php if (!empty($absenHariIni) && in_array($absenHariIni['status_kehadiran'], ['Izin','Sakit'], true)): ?>
                            Status hari ini tercatat: <strong><?= esc($absenHariIni['status_kehadiran']) ?></strong> (<?= esc($absenHariIni['catatan']) ?>).
                        <?php else: ?>
                            Terima kasih atas kerja keras Anda hari ini! Data absensi sudah tersimpan rapi untuk perhitungan gaji bulanan.
                        <?php endif; ?>
                    </p>
                </div>
            <?php endif; ?>
        </div>

        <!-- TAB 2: KALENDER & RIWAYAT ABSENSI SAYA -->
        <div id="tab-riwayat" class="tab-pane-mobile <?= ($tabActive ?? 'absen') === 'riwayat' ? '' : 'd-none' ?>">
            <div class="card-app p-3 mb-3">
                <form method="GET" action="<?= base_url('absensi') ?>" class="row g-2 align-items-center mb-3">
                    <input type="hidden" name="tab" value="riwayat">
                    <div class="col-5">
                        <select name="bulan" class="form-select form-select-sm fw-semibold">
                            <?php
                                $blnMap = [1=>'Januari',2=>'Februari',3=>'Maret',4=>'April',5=>'Mei',6=>'Juni',7=>'Juli',8=>'Agustus',9=>'September',10=>'Oktober',11=>'November',12=>'Desember'];
                                foreach ($blnMap as $num => $nm):
                            ?>
                                <option value="<?= $num ?>" <?= $num === (int)$bulan ? 'selected' : '' ?>><?= $nm ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-4">
                        <select name="tahun" class="form-select form-select-sm fw-semibold">
                            <?php for ($t = (int)date('Y') - 1; $t <= (int)date('Y') + 1; $t++): ?>
                                <option value="<?= $t ?>" <?= $t === (int)$tahun ? 'selected' : '' ?>><?= $t ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    <div class="col-3">
                        <button type="submit" class="btn btn-primary btn-sm rounded-pill w-100 fw-semibold">Lihat</button>
                    </div>
                </form>

                <div class="row g-2 text-center mb-3">
                    <div class="col-3">
                        <div class="p-2 rounded-3 bg-success-subtle text-success">
                            <div class="fw-bold fs-5"><?= (int)$summary['Hadir'] ?></div>
                            <small style="font-size:0.68rem;">Hadir</small>
                        </div>
                    </div>
                    <div class="col-3">
                        <div class="p-2 rounded-3 bg-warning-subtle text-dark">
                            <div class="fw-bold fs-5"><?= (int)$summary['Terlambat'] ?></div>
                            <small style="font-size:0.68rem;">Telat</small>
                        </div>
                    </div>
                    <div class="col-3">
                        <div class="p-2 rounded-3 bg-info-subtle text-info">
                            <div class="fw-bold fs-5"><?= (int)$summary['IzinSakit'] ?></div>
                            <small style="font-size:0.68rem;">Izin/Sakit</small>
                        </div>
                    </div>
                    <div class="col-3">
                        <div class="p-2 rounded-3 bg-danger-subtle text-danger">
                            <div class="fw-bold fs-5"><?= (int)$summary['Alfa'] ?></div>
                            <small style="font-size:0.68rem;">Alfa</small>
                        </div>
                    </div>
                </div>

                <!-- Kalender 1 Bulan (Tanggal 1 s/d Akhir Bulan) -->
                <div class="mb-2 d-flex justify-content-between align-items-center">
                    <h6 class="fw-bold mb-0 small"><i class="bi bi-calendar3 text-primary me-1"></i>Kalender <?= esc($blnMap[(int)$bulan] ?? $bulan) ?> <?= (int)$tahun ?></h6>
                    <small class="text-muted" style="font-size: 0.68rem;">Ketuk tanggal utk detail</small>
                </div>

                <div class="cal-grid mb-1">
                    <div class="cal-head">Sen</div>
                    <div class="cal-head">Sel</div>
                    <div class="cal-head">Rab</div>
                    <div class="cal-head">Kam</div>
                    <div class="cal-head">Jum</div>
                    <div class="cal-head text-primary">Sab</div>
                    <div class="cal-head text-danger">Min</div>
                </div>

                <div class="cal-grid mb-3">
                    <?php
                        $padCount = max(0, ((int)($firstDayIso ?? 1)) - 1);
                        for ($p = 0; $p < $padCount; $p++):
                    ?>
                        <div class="cal-cell cal-pad"></div>
                    <?php endfor; ?>

                    <?php
                        $ymPrefix = sprintf('%04d-%02d', $tahun, $bulan);
                        for ($d = 1; $d <= (int)$daysInMonth; $d++):
                            $dateKey = sprintf('%s-%02d', $ymPrefix, $d);
                            $rec = $riwayatByDate[$dateKey] ?? null;
                            $cls = '';
                            $tagTxt = '-';
                            $timeTxt = '';
                            if ($rec) {
                                if ($rec['status_kehadiran'] === 'Hadir') { $cls = 'cal-hadir'; $tagTxt = 'Hadir'; }
                                elseif ($rec['status_kehadiran'] === 'Terlambat') { $cls = 'cal-telat'; $tagTxt = 'Telat'; }
                                elseif (in_array($rec['status_kehadiran'], ['Izin', 'Sakit'], true)) { $cls = 'cal-izin'; $tagTxt = $rec['status_kehadiran']; }
                                elseif ($rec['status_kehadiran'] === 'Alfa') { $cls = 'cal-alfa'; $tagTxt = 'Alfa'; }
                                $timeTxt = !empty($rec['jam_masuk']) ? date('H:i', strtotime($rec['jam_masuk'])) : '';
                            }
                            if ($dateKey === $today) {
                                $cls .= ' cal-today';
                            }
                            $detailPayload = $rec ? [
                                'tanggal'       => date('d/m/Y', strtotime($dateKey)),
                                'status'        => $rec['status_kehadiran'],
                                'cabang'        => $rec['nama_cabang'] ?? 'Toko',
                                'jam_masuk'     => !empty($rec['jam_masuk']) ? date('H:i:s', strtotime($rec['jam_masuk'])) : '-',
                                'jam_pulang'    => !empty($rec['jam_pulang']) ? date('H:i:s', strtotime($rec['jam_pulang'])) : '-',
                                'alamat_masuk'  => $rec['alamat_masuk'] ?? '',
                                'alamat_pulang' => $rec['alamat_pulang'] ?? '',
                                'telat'         => (int)$rec['menit_terlambat'],
                                'lembur'        => (int)$rec['menit_lembur'],
                                'durasi'        => (int)$rec['durasi_kerja_menit'],
                                'catatan'       => $rec['catatan'] ?? '',
                            ] : [
                                'tanggal'   => date('d/m/Y', strtotime($dateKey)),
                                'status'    => 'Belum ada catatan absensi',
                            ];
                    ?>
                        <div class="cal-cell <?= trim($cls) ?>" onclick='showDetailKalenderMobile(<?= json_encode($detailPayload) ?>)'>
                            <span class="cal-num"><?= $d ?></span>
                            <span class="cal-time"><?= esc($timeTxt) ?></span>
                            <span class="cal-tag"><?= esc($tagTxt) ?></span>
                        </div>
                    <?php endfor; ?>
                </div>

                <div class="d-flex flex-wrap gap-2 justify-content-center small mb-3" style="font-size: 0.68rem;">
                    <span><span class="badge" style="background:#dcfce7;color:#166534;border:1px solid #86efac;">Hadir</span></span>
                    <span><span class="badge" style="background:#fef9c3;color:#854d0e;border:1px solid #fde047;">Telat</span></span>
                    <span><span class="badge" style="background:#e0f2fe;color:#075985;border:1px solid #7dd3fc;">Izin/Sakit</span></span>
                    <span><span class="badge" style="background:#fee2e2;color:#991b1b;border:1px solid #fca5a5;">Alfa</span></span>
                </div>

                <h6 class="fw-bold small border-top pt-3 mb-2"><i class="bi bi-list-ul text-primary me-1"></i>Daftar Detail Harian</h6>
                <?php if (empty($riwayatBulanIni)): ?>
                    <div class="text-center text-muted py-3 small">Belum ada catatan absensi di bulan ini.</div>
                <?php else: ?>
                    <div class="list-group list-group-flush">
                        <?php foreach ($riwayatBulanIni as $rw): ?>
                            <div class="list-group-item px-0 py-2">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <div class="fw-bold small"><?= date('d/m/Y', strtotime($rw['tanggal'])) ?></div>
                                        <small class="text-muted d-block" style="font-size: 0.72rem;"><?= esc($rw['nama_cabang'] ?? 'Toko') ?></small>
                                        <?php if (!empty($rw['alamat_masuk'])): ?>
                                            <small class="text-success d-block" style="font-size: 0.68rem;"><i class="bi bi-geo-alt-fill me-1"></i>In: <?= esc($rw['alamat_masuk']) ?></small>
                                        <?php endif; ?>
                                        <?php if (!empty($rw['alamat_pulang'])): ?>
                                            <small class="text-primary d-block" style="font-size: 0.68rem;"><i class="bi bi-geo-alt-fill me-1"></i>Out: <?= esc($rw['alamat_pulang']) ?></small>
                                        <?php endif; ?>
                                    </div>
                                    <div class="text-end">
                                        <?php
                                            $bg = match($rw['status_kehadiran']) {
                                                'Hadir' => 'bg-success',
                                                'Terlambat' => 'bg-warning text-dark',
                                                'Izin', 'Sakit' => 'bg-info text-dark',
                                                default => 'bg-danger',
                                            };
                                        ?>
                                        <span class="badge <?= $bg ?>"><?= esc($rw['status_kehadiran']) ?></span>
                                        <div class="small text-muted mt-1" style="font-size: 0.72rem;">
                                            <?= !empty($rw['jam_masuk']) ? date('H:i', strtotime($rw['jam_masuk'])) : '--:--' ?>
                                            s/d
                                            <?= !empty($rw['jam_pulang']) ? date('H:i', strtotime($rw['jam_pulang'])) : '--:--' ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- TAB 3: SLIP GAJI & KASBON SAYA -->
        <div id="tab-gaji" class="tab-pane-mobile <?= ($tabActive ?? 'absen') === 'gaji' ? '' : 'd-none' ?>">
            <div class="card-app p-3 mb-3">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <small class="text-muted d-block">Sisa Kasbon Belum Lunas Saya</small>
                        <h5 class="fw-bold text-danger mb-0">Rp <?= number_format($kasbonAktif, 0, ',', '.') ?></h5>
                    </div>
                    <i class="bi bi-wallet2 text-danger fs-2 opacity-50"></i>
                </div>
            </div>

            <div class="card-app p-3 mb-3">
                <h6 class="fw-bold mb-2"><i class="bi bi-cash-coin text-success me-1"></i>Slip Gaji Saya (Disetujui / Dibayar)</h6>
                <?php if (empty($slipGajiSaya)): ?>
                    <div class="text-center text-muted py-4 small">Belum ada slip gaji yang diterbitkan Owner untuk Anda.</div>
                <?php else: ?>
                    <?php foreach ($slipGajiSaya as $sl): ?>
                        <div class="border rounded-3 p-3 mb-2 bg-light">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="fw-bold text-primary small"><?= esc($sl['kode_slip']) ?></span>
                                <span class="badge <?= $sl['status'] === 'Dibayar' ? 'bg-success' : 'bg-info text-dark' ?>"><?= esc($sl['status']) ?></span>
                            </div>
                            <div class="small text-muted mb-2">
                                Periode: <strong><?= sprintf('%02d/%04d', (int)$sl['periode_bulan'], (int)$sl['periode_tahun']) ?></strong>
                                &bull; Hadir: <?= (int)$sl['hari_hadir'] + (int)$sl['hari_terlambat'] ?> hr
                            </div>
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <small class="text-muted d-block" style="font-size:0.7rem;">Gaji Diterima (Take Home Pay)</small>
                                    <span class="fw-bold text-success fs-5">Rp <?= number_format((float)$sl['gaji_bersih'], 0, ',', '.') ?></span>
                                </div>
                                <a href="<?= base_url('penggajian/slip-saya/' . $sl['id']) ?>" target="_blank" class="btn btn-sm btn-outline-primary rounded-pill px-3">
                                    <i class="bi bi-file-earmark-text me-1"></i>Lihat Slip
                                </a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Modal Pengajuan Izin / Sakit -->
<div class="modal fade" id="modalIzinSakit" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow">
            <div class="modal-header bg-primary text-white">
                <h6 class="modal-title fw-bold mb-0"><i class="bi bi-calendar2-minus me-2"></i>Pengajuan Izin / Sakit</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form id="form-izin-sakit">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Tanggal</label>
                        <input type="date" name="tanggal" class="form-control" value="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Jenis Pengajuan</label>
                        <select name="status_kehadiran" class="form-select" required>
                            <option value="Izin">Izin (Keperluan Pribadi / Keluarga)</option>
                            <option value="Sakit">Sakit</option>
                        </select>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Alasan / Keterangan</label>
                        <textarea name="catatan" class="form-control" rows="3" placeholder="Tuliskan keterangan singkat..." required></textarea>
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-light rounded-pill px-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" id="btn-submit-izin" class="btn btn-primary rounded-pill px-4 fw-bold">Kirim Pengajuan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Bottom Mobile Navigation -->
<nav class="bottom-nav">
    <div class="bottom-nav-inner">
        <button type="button" class="bnav-btn <?= ($tabActive ?? 'absen') === 'absen' ? 'active' : '' ?>" onclick="switchMobileTab('absen', this)">
            <i class="bi bi-camera-fill"></i>
            <span>Absen</span>
        </button>
        <button type="button" class="bnav-btn <?= ($tabActive ?? 'absen') === 'riwayat' ? 'active' : '' ?>" onclick="switchMobileTab('riwayat', this)">
            <i class="bi bi-calendar3"></i>
            <span>Kalender</span>
        </button>
        <button type="button" class="bnav-btn <?= ($tabActive ?? 'absen') === 'gaji' ? 'active' : '' ?>" onclick="switchMobileTab('gaji', this)">
            <i class="bi bi-cash-stack"></i>
            <span>Gaji Saya</span>
        </button>
        <a href="<?= base_url($role === 'admin' ? 'absensi/rekap' : 'pos') ?>" class="bnav-btn">
            <i class="bi <?= $role === 'admin' ? 'bi-shield-check' : 'bi-cart-check-fill' ?>"></i>
            <span><?= $role === 'admin' ? 'Rekap Admin' : 'Kasir POS' ?></span>
        </a>
    </div>
</nav>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.10.5/dist/sweetalert2.all.min.js"></script>

<script>
const SETTINGS_MAP = <?= json_encode($settingsMap) ?>;
let currentLat = null;
let currentLng = null;
let currentDist = null;
let currentLocationAddress = '';
let fallbackPhotoDataUrl = null;
let videoStream = null;
let isSubmittingClock = false;
let currentFacingMode = 'user';

// Live Clock
setInterval(() => {
    const now = new Date();
    const h = String(now.getHours()).padStart(2, '0');
    const m = String(now.getMinutes()).padStart(2, '0');
    const s = String(now.getSeconds()).padStart(2, '0');
    $('#live-clock-mobile').text(`${h}:${m}:${s}`);
}, 1000);

function switchMobileTab(tab, btn) {
    $('.tab-pane-mobile').addClass('d-none');
    $(`#tab-${tab}`).removeClass('d-none');
    $('.bnav-btn').removeClass('active');
    $(btn).addClass('active');
}

function showDetailKalenderMobile(d) {
    if (!d.jam_masuk && !d.cabang) {
        Swal.fire({ title: d.tanggal, text: 'Tidak ada catatan absensi pada tanggal ini.', icon: 'info' });
        return;
    }
    const durasiTxt = d.durasi > 0 ? `${Math.floor(d.durasi / 60)}j ${d.durasi % 60}m` : '-';
    Swal.fire({
        title: `Absensi ${d.tanggal}`,
        html: `
            <div class="text-start small">
                <div class="mb-1"><strong>Status:</strong> ${d.status}</div>
                <div class="mb-1"><strong>Cabang:</strong> ${d.cabang}</div>
                <div class="mb-1"><strong>Jam Masuk:</strong> <span class="text-success fw-bold">${d.jam_masuk}</span></div>
                ${d.alamat_masuk ? `<div class="mb-1 text-muted" style="font-size:0.78rem;"><i class="bi bi-geo-alt-fill text-success me-1"></i>${d.alamat_masuk}</div>` : ''}
                <div class="mb-1"><strong>Jam Pulang:</strong> <span class="text-primary fw-bold">${d.jam_pulang}</span></div>
                ${d.alamat_pulang ? `<div class="mb-1 text-muted" style="font-size:0.78rem;"><i class="bi bi-geo-alt-fill text-primary me-1"></i>${d.alamat_pulang}</div>` : ''}
                <div class="mb-1"><strong>Durasi Kerja:</strong> ${durasiTxt}</div>
                ${d.telat > 0 ? `<div class="mb-1 text-danger"><strong>Terlambat:</strong> ${d.telat} menit</div>` : ''}
                ${d.lembur > 0 ? `<div class="mb-1 text-primary"><strong>Lembur:</strong> ${d.lembur} menit</div>` : ''}
                ${d.catatan ? `<div class="mt-2 p-2 bg-light rounded border"><strong>Catatan:</strong> ${d.catatan}</div>` : ''}
            </div>
        `,
        confirmButtonText: 'Tutup'
    });
}

function getActiveBranchSetting() {
    const idCabang = String($('#absen-cabang').val() || '<?= (int)$user_cabang_id ?>');
    return SETTINGS_MAP[idCabang] || {};
}

function haversineMeters(lat1, lon1, lat2, lon2) {
    const R = 6371000;
    const toRad = d => d * Math.PI / 180;
    const dLat = toRad(lat2 - lat1);
    const dLon = toRad(lon2 - lon1);
    const a = Math.sin(dLat / 2) ** 2 + Math.cos(toRad(lat1)) * Math.cos(toRad(lat2)) * Math.sin(dLon / 2) ** 2;
    return Math.round(R * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a)));
}

function updateGpsUi() {
    const st = getActiveBranchSetting();
    const tokoLat = st.latitude ? parseFloat(st.latitude) : null;
    const tokoLng = st.longitude ? parseFloat(st.longitude) : null;
    const radiusMax = parseInt(st.radius_meter || 150, 10);

    if (currentLat === null || currentLng === null) return;

    if (tokoLat !== null && tokoLng !== null) {
        currentDist = haversineMeters(currentLat, currentLng, tokoLat, tokoLng);
        const inside = currentDist <= radiusMax;
        $('#gps-status-box').css('background', inside ? '#ecfdf5' : '#fef2f2');
        $('#gps-icon').attr('class', inside ? 'bi bi-geo-alt-fill text-success fs-5' : 'bi bi-exclamation-triangle-fill text-danger fs-5');
        $('#gps-title').text(inside ? `Dalam Radius Toko (${currentDist} m)` : `Di Luar Radius Toko (${currentDist} m)`);
        $('#gps-subtitle').text(currentLocationAddress ? currentLocationAddress : `Maks jarak diizinkan: ${radiusMax} meter`);
    } else {
        $('#gps-status-box').css('background', '#eff6ff');
        $('#gps-icon').attr('class', 'bi bi-geo-alt-fill text-primary fs-5');
        $('#gps-title').text(`GPS Aktif (${currentLat.toFixed(5)}, ${currentLng.toFixed(5)})`);
        $('#gps-subtitle').text(currentLocationAddress ? currentLocationAddress : 'Titik koordinat cabang belum dikunci Admin');
    }
}

function formatNominatimAddress(data) {
    if (!data) return '';
    const addr = data.address || {};
    const road = (addr.road || addr.pedestrian || addr.footway || addr.path || '').trim();
    const village = (addr.village || addr.suburb || '').trim();
    const candidates = [data.name, addr.amenity, addr.shop, addr.building, addr.residential, addr.neighbourhood, addr.quarter, addr.hamlet];
    let area = '';
    for (const c of candidates) {
        const s = (c || '').trim();
        if (s && s.toLowerCase() !== road.toLowerCase() && s.toLowerCase() !== village.toLowerCase()) {
            area = s;
            break;
        }
    }
    const villageLabel = village ? ((!/^(desa|kel)/i.test(village) && !addr.city) ? `Desa ${village}` : village) : '';
    const town = (addr.city_district || addr.town || addr.subdistrict || addr.municipality || addr.city || '').trim();
    const out = [];
    const seen = new Set();
    for (const part of [road, area, villageLabel, town]) {
        if (!part) continue;
        const low = part.toLowerCase();
        const bare = low.replace(/^(desa|kel\.?)\s+/i, '');
        if (seen.has(low) || seen.has(bare)) continue;
        seen.add(low);
        seen.add(bare);
        out.push(part);
    }
    if (!out.length && data.display_name) {
        return data.display_name.split(',').slice(0, 3).map(s => s.trim()).filter(Boolean).join(', ');
    }
    return out.join(', ');
}

function reverseGeocodeClient(lat, lng) {
    const url = `https://nominatim.openstreetmap.org/reverse?format=jsonv2&lat=${encodeURIComponent(lat)}&lon=${encodeURIComponent(lng)}&zoom=18&addressdetails=1&accept-language=id`;
    fetch(url)
        .then(r => r.ok ? r.json() : null)
        .then(data => {
            const label = formatNominatimAddress(data);
            if (label) {
                currentLocationAddress = label;
                updateGpsUi();
            }
        })
        .catch(() => {});
}

function detectGPS(lowAccuracyRetry = false) {
    if (!navigator.geolocation) {
        $('#gps-title').text('Browser tidak mendukung GPS');
        $('#gps-subtitle').text('Buka link di Google Chrome HP Android');
        return;
    }
    $('#gps-title').text(lowAccuracyRetry ? 'Mencari lokasi jaringan/WiFi toko...' : 'Mengambil koordinat GPS...');
    navigator.geolocation.getCurrentPosition(
        (pos) => {
            currentLat = pos.coords.latitude;
            currentLng = pos.coords.longitude;
            updateGpsUi();
            reverseGeocodeClient(currentLat, currentLng);
        },
        (err) => {
            if (!lowAccuracyRetry && err && err.code !== 1) {
                detectGPS(true);
                return;
            }
            $('#gps-status-box').css('background', '#fffbeb');
            $('#gps-icon').attr('class', 'bi bi-geo-alt text-warning fs-5');
            if (err && err.code === 1) {
                $('#gps-title').text('Izin Lokasi Browser Ditolak');
                $('#gps-subtitle').text('Ketuk ikon perisai/gembok di bar atas -> Izinkan Lokasi -> Refresh');
            } else {
                $('#gps-title').text('GPS HP belum aktif / sinyal lemah');
                $('#gps-subtitle').text('Nyalakan Lokasi/GPS di panel atas HP lalu klik Refresh');
            }
        },
        { enableHighAccuracy: !lowAccuracyRetry, timeout: lowAccuracyRetry ? 12000 : 10000, maximumAge: 15000 }
    );
}

async function startCamera(mode = 'user') {
    const videoEl = document.getElementById('video-selfie');
    if (!videoEl) return;
    if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
        $('#video-selfie').addClass('d-none');
        $('#camera-placeholder').removeClass('d-none');
        return;
    }
    try {
        if (videoStream) {
            videoStream.getTracks().forEach(t => t.stop());
        }
        // Gunakan facingMode berdasarkan mode ('user' = depan, 'environment' = belakang)
        const facingMode = mode === 'environment' ? 'environment' : 'user';
        videoStream = await navigator.mediaDevices.getUserMedia({
            video: { facingMode, width: { ideal: 640 }, height: { ideal: 480 } },
            audio: false
        });
        videoEl.srcObject = videoStream;
        $('#video-selfie').removeClass('d-none');
        $('#camera-placeholder').addClass('d-none');
        $('#img-selfie-preview').addClass('d-none');
    } catch (e) {
        $('#video-selfie').addClass('d-none');
        $('#camera-placeholder').removeClass('d-none');
    }
}

function toggleCamera() {
    const nextMode = (currentFacingMode === 'user') ? 'environment' : 'user';
    // Hentikan stream lama dan start kembali dengan mode baru
    if (videoStream) {
        videoStream.getTracks().forEach(t => t.stop());
    }
    startCamera(nextMode);
}

function resetFotoSelfie() {
    fallbackPhotoDataUrl = null;
    $('#input-camera-fallback').val('');
    $('#img-selfie-preview').addClass('d-none').attr('src', '');
    $('#btn-retake-selfie').addClass('d-none');
    startCamera();
}

function captureSelfieDataUrl() {
    if (fallbackPhotoDataUrl) {
        return fallbackPhotoDataUrl;
    }
    const video = document.getElementById('video-selfie');
    if (video && video.readyState >= 2 && video.videoWidth > 0) {
        const canvas = document.createElement('canvas');
        const targetW = 360;
        const ratio = video.videoHeight / video.videoWidth;
        canvas.width = targetW;
        canvas.height = Math.round(targetW * ratio);
        const ctx = canvas.getContext('2d');
        ctx.translate(canvas.width, 0);
        ctx.scale(-1, 1);
        ctx.drawImage(video, 0, 0, canvas.width, canvas.height);
        return canvas.toDataURL('image/jpeg', 0.68);
    }
    return '';
}

// Kompresi foto fallback dari kamera bawaan Android
$('#input-camera-fallback').on('change', function (e) {
    const file = e.target.files && e.target.files[0];
    if (!file) return;
    const reader = new FileReader();
    reader.onload = function (ev) {
        const img = new Image();
        img.onload = function () {
            const canvas = document.createElement('canvas');
            const maxW = 360;
            const scale = Math.min(1, maxW / img.width);
            canvas.width = Math.round(img.width * scale);
            canvas.height = Math.round(img.height * scale);
            const ctx = canvas.getContext('2d');
            ctx.drawImage(img, 0, 0, canvas.width, canvas.height);
            fallbackPhotoDataUrl = canvas.toDataURL('image/jpeg', 0.68);
            $('#video-selfie').addClass('d-none');
            $('#camera-placeholder').addClass('d-none');
            $('#img-selfie-preview').attr('src', fallbackPhotoDataUrl).removeClass('d-none');
            $('#btn-retake-selfie').removeClass('d-none');
        };
        img.src = ev.target.result;
    };
    reader.readAsDataURL(file);
});

$('#absen-cabang').on('change', function () {
    const st = getActiveBranchSetting();
    if (st.jam_masuk && st.jam_pulang) {
        $('#badge-jam-shift').text(`${st.jam_masuk} - ${st.jam_pulang}`);
    }
    updateGpsUi();
});

// Submit Absen Masuk / Pulang (Dilindungi Anti Double Click)
$('#btn-submit-clock').on('click', function () {
    if (isSubmittingClock) return;
    const $btn = $(this);
    const tipe = $btn.data('tipe');
    const st = getActiveBranchSetting();

    const foto = captureSelfieDataUrl();
    if (parseInt(st.wajib_selfie || 1, 10) === 1 && !foto) {
        Swal.fire('Foto Selfie Belum Siap', 'Pastikan kamera aktif atau gunakan tombol "Buka Aplikasi Kamera HP" untuk mengambil foto selfie.', 'warning');
        return;
    }

    isSubmittingClock = true;
    const origHtml = $btn.html();
    $btn.prop('disabled', true).css('pointer-events', 'none')
        .html('<span class="spinner-border spinner-border-sm me-2"></span>Menyimpan Absensi...');

    $.ajax({
        url: '<?= base_url('absensi/clock') ?>',
        method: 'POST',
        dataType: 'json',
        data: {
            tipe: tipe,
            id_cabang: $('#absen-cabang').val(),
            latitude: currentLat,
            longitude: currentLng,
            alamat_lokasi: currentLocationAddress,
            foto_base64: foto,
            catatan: $('#absen-catatan').val()
        },
        success: function (res) {
            Swal.fire({
                icon: 'success',
                title: 'Berhasil!',
                text: res.message,
                timer: 2000,
                showConfirmButton: false
            }).then(() => location.reload());
        },
        error: function (xhr) {
            const msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Gagal mengirim absensi. Coba lagi.';
            Swal.fire('Gagal Absen', msg, 'error');
            isSubmittingClock = false;
            $btn.prop('disabled', false).css('pointer-events', '').html(origHtml);
        }
    });
});

// Pengajuan Izin / Sakit
$('#form-izin-sakit').on('submit', function (e) {
    e.preventDefault();
    const $btn = $('#btn-submit-izin');
    $btn.prop('disabled', true).css('pointer-events', 'none');

    $.ajax({
        url: '<?= base_url('absensi/ajukan-izin') ?>',
        method: 'POST',
        dataType: 'json',
        data: $(this).serialize(),
        success: function (res) {
            Swal.fire('Tersimpan', res.message, 'success').then(() => location.reload());
        },
        error: function (xhr) {
            const msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Gagal menyimpan pengajuan.';
            Swal.fire('Gagal', msg, 'error');
            $btn.prop('disabled', false).css('pointer-events', '');
        }
    });
});

// PWA Service Worker & Android Install Prompt
if ('serviceWorker' in navigator) {
    navigator.serviceWorker.register('<?= base_url('sw-absensi.js') ?>').catch(() => {});
}

let deferredPrompt = null;
window.addEventListener('beforeinstallprompt', (e) => {
    e.preventDefault();
    deferredPrompt = e;
    $('#btn-install-pwa').removeClass('d-none');
});
$('#btn-install-pwa').on('click', async () => {
    if (!deferredPrompt) return;
    deferredPrompt.prompt();
    await deferredPrompt.userChoice;
    deferredPrompt = null;
    $('#btn-install-pwa').addClass('d-none');
});

$(document).ready(function () {
    if ($('#video-selfie').length) {
        detectGPS();
        startCamera();
    }

    const isAndroid = /Android/i.test(navigator.userAgent);
    const isStandalone = window.matchMedia('(display-mode: standalone)').matches;
    if (isAndroid && !isStandalone) {
        $('#pwa-tip-card').removeAttr('style');
    }
});

// Otomatis refresh Kamera Live & GPS jika PWA Android dibuka kembali dari background/recent apps
document.addEventListener('visibilitychange', function () {
    if (!document.hidden && $('#video-selfie').length) {
        detectGPS();
        if (!fallbackPhotoDataUrl) {
            startCamera();
        }
    }
});
</script>
</body>
</html>
