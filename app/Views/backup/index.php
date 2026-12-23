<?= $this->extend('layout/main') ?>

<?= $this->section('content') ?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h4 class="fw-bold mb-1 text-dark"><i class="bi bi-database-fill-gear text-primary me-2"></i>Backup &amp; Restore Database</h4>
        <p class="text-muted small mb-0">Amankan data transaksi &amp; master produk toko atau pulihkan database dari file cadangan .sql</p>
    </div>
</div>

<?php if (session()->getFlashdata('success')): ?>
    <div class="alert alert-success alert-dismissible fade show rounded-3 small py-2 px-3 border-0 shadow-sm mb-3" role="alert">
        <i class="bi bi-check-circle me-2"></i><?= session()->getFlashdata('success') ?>
        <button type="button" class="btn-close py-2" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if (session()->getFlashdata('error')): ?>
    <div class="alert alert-danger alert-dismissible fade show rounded-3 small py-2 px-3 border-0 shadow-sm mb-3" role="alert">
        <i class="bi bi-exclamation-triangle me-2"></i><?= session()->getFlashdata('error') ?>
        <button type="button" class="btn-close py-2" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="row g-4">
    <!-- Card Backup -->
    <div class="col-12 col-md-6">
        <div class="card-modern p-4 h-100 border-top border-4 border-success shadow-sm">
            <div class="d-flex align-items-center gap-3 mb-3">
                <div class="bg-success bg-opacity-10 text-success p-3 rounded-circle fs-3">
                    <i class="bi bi-cloud-arrow-down-fill"></i>
                </div>
                <div>
                    <h5 class="fw-bold mb-1 text-dark">Backup Database (Download)</h5>
                    <p class="text-muted small mb-0">Unduh seluruh tabel database sistem ke dalam format file `.sql`.</p>
                </div>
            </div>
            <hr>
            <p class="small text-muted mb-4">
                Disarankan melakukan backup secara berkala (harian/mingguan) sebelum memindahkan server hosting atau melakukan perubahan data besar.
            </p>
            <div class="mt-auto">
                <a href="<?= base_url('backup-database/download') ?>" class="btn btn-success rounded-pill px-4 shadow-sm fw-bold">
                    <i class="bi bi-download me-2"></i> Download File Backup (.sql)
                </a>
            </div>
        </div>
    </div>

    <!-- Card Restore -->
    <div class="col-12 col-md-6">
        <div class="card-modern p-4 h-100 border-top border-4 border-danger shadow-sm">
            <div class="d-flex align-items-center gap-3 mb-3">
                <div class="bg-danger bg-opacity-10 text-danger p-3 rounded-circle fs-3">
                    <i class="bi bi-cloud-arrow-up-fill"></i>
                </div>
                <div>
                    <h5 class="fw-bold mb-1 text-dark">Restore Database (Pulihkan)</h5>
                    <p class="text-muted small mb-0">Unggah file backup `.sql` untuk mengembalikan database toko.</p>
                </div>
            </div>
            <hr>
            <div class="alert alert-warning py-2 small mb-3 border-0">
                <i class="bi bi-exclamation-triangle-fill me-1"></i> <strong>Peringatan:</strong> Proses restore akan menimpa seluruh data saat ini dengan data dari file .sql yang diunggah. Pastikan file benar!
            </div>
            <form action="<?= base_url('backup-database/restore') ?>" method="POST" enctype="multipart/form-data" id="form-restore">
                <?= csrf_field() ?>
                <div class="mb-3">
                    <label class="form-label small fw-bold text-dark">Pilih File Backup (.sql) <span class="text-danger">*</span></label>
                    <input type="file" name="backup_file" class="form-control" accept=".sql" required>
                </div>
                <button type="button" class="btn btn-danger rounded-pill px-4 shadow-sm fw-bold" id="btn-restore">
                    <i class="bi bi-arrow-counterclockwise me-2"></i> Unggah &amp; Restore Database
                </button>
            </form>
        </div>
    </div>
</div>

<!-- Daftar Tabel Database -->
<div class="card-modern p-4 mt-4 shadow-sm">
    <h6 class="fw-bold mb-3 text-dark"><i class="bi bi-table me-2 text-primary"></i>Tabel Database Tersimpan (<?= count($tables) ?> Tabel)</h6>
    <div class="d-flex flex-wrap gap-2">
        <?php foreach ($tables as $t): ?>
            <span class="badge bg-light text-secondary border font-monospace px-3 py-2"><?= esc($t) ?></span>
        <?php endforeach; ?>
    </div>
</div>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
$(document).ready(function() {
    $('#btn-restore').on('click', function() {
        const fileInput = $('input[name="backup_file"]')[0];
        if (!fileInput.files || fileInput.files.length === 0) {
            Swal.fire('File Belum Dipilih', 'Harap pilih file backup .sql terlebih dahulu.', 'warning');
            return;
        }

        Swal.fire({
            title: 'Konfirmasi Restore Database',
            html: 'Data saat ini akan <strong>digantikan sepenuhnya</strong> dengan data dari file backup.<br><br>Yakin ingin melanjutkan?',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc3545',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Ya, Restore Sekarang!',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                Swal.fire({
                    title: 'Memulihkan Database...',
                    text: 'Mohon tunggu, jangan menutup halaman ini.',
                    allowOutsideClick: false,
                    didOpen: () => {
                        Swal.showLoading();
                    }
                });
                $('#form-restore').submit();
            }
        });
    });
});
</script>
<?= $this->endSection() ?>
