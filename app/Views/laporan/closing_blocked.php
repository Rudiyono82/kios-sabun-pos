<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak Laporan Harian Diblokir</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body class="bg-light d-flex align-items-center justify-content-center min-vh-100 p-3">
    <div class="card shadow border-0 rounded-4" style="max-width: 500px; width: 100%;">
        <div class="card-header bg-danger text-white rounded-top-4 py-3 px-4 d-flex align-items-center gap-2">
            <i class="bi bi-exclamation-octagon-fill fs-4"></i>
            <div>
                <h6 class="mb-0 fw-bold">Tidak Dapat Cetak Struk Laporan Harian</h6>
                <small class="opacity-75"><?= esc($cabang) ?> &bull; <?= date('d/m/Y', strtotime($tanggal)) ?></small>
            </div>
        </div>
        <div class="card-body p-4">
            <div class="alert alert-warning border-warning-subtle small mb-3">
                <i class="bi bi-lock-fill me-1"></i>
                Masih terdapat <strong><?= (int) $total_draft ?> transaksi Draft</strong> (total <strong>Rp <?= number_format((float) $total_nominal, 0, ',', '.') ?></strong>) dari hari sebelumnya yang <strong>belum dipindahkan ke POS hari ini</strong>.
            </div>
            <p class="small text-muted mb-2">
                Sesuai SOP Closing Kasir, seluruh data Draft transaksi pasca-closing hari sebelumnya wajib diklik <strong>"Simpan ke POS Hari Ini"</strong> di Dashboard terlebih dahulu sebelum mencetak laporan harian hari ini.
            </p>
            <div class="list-group list-group-flush border rounded-3 mb-3" style="max-height: 190px; overflow-y: auto;">
                <?php foreach ($drafts as $d): ?>
                    <div class="list-group-item d-flex justify-content-between align-items-center py-2 px-3 small">
                        <div>
                            <div class="fw-bold font-monospace text-dark"><?= esc($d['no_draft']) ?></div>
                            <small class="text-muted">Tgl Draft: <?= date('d/m/Y', strtotime($d['tanggal_draft'])) ?> &bull; <?= esc($d['metode_bayar']) ?></small>
                        </div>
                        <span class="fw-bold text-primary">Rp <?= number_format((float) $d['grand_total'], 0, ',', '.') ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
            <div class="d-flex gap-2">
                <button type="button" class="btn btn-primary fw-bold flex-fill" onclick="bukaDashboardDraft()">
                    <i class="bi bi-speedometer2 me-1"></i> Buka Panel Draft di Dashboard
                </button>
                <button type="button" class="btn btn-outline-secondary" onclick="window.close()">Tutup</button>
            </div>
        </div>
    </div>
    <script>
        function bukaDashboardDraft() {
            const targetUrl = '<?= base_url('dashboard') ?>#panel-draft-pos';
            if (window.opener && !window.opener.closed) {
                window.opener.location.href = targetUrl;
                window.opener.focus();
                window.close();
            } else {
                window.location.href = targetUrl;
            }
        }
    </script>
</body>
</html>
