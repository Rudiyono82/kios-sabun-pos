<?= $this->extend('layout/main') ?>

<?= $this->section('content') ?>

<div class="card-modern p-4 mb-4">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
            <h5 class="fw-bold mb-1"><i class="bi bi-shield-lock-fill text-primary me-2"></i>Pengaturan Hak Akses Menu &amp; Ikon Kasir</h5>
            <small class="text-muted">Atur menu sidebar dan tombol/ikon aksi mana saja yang tampil &amp; boleh diakses oleh user dengan role <strong>Kasir</strong>. Pengaturan ini tidak membatasi akun Admin.</small>
        </div>
        <div class="d-flex gap-2">
            <button type="button" class="btn btn-sm btn-outline-success rounded-pill px-3" id="btn-check-all">
                <i class="bi bi-check2-all me-1"></i> Tampilkan Semua
            </button>
            <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3" id="btn-uncheck-all">
                <i class="bi bi-eye-slash me-1"></i> Sembunyikan Semua
            </button>
        </div>
    </div>

    <?php if (session()->getFlashdata('success')): ?>
        <div class="alert alert-success alert-dismissible fade show rounded-3 shadow-sm mb-4" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i><?= session()->getFlashdata('success') ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <form action="<?= base_url('hak-akses-kasir/simpan') ?>" method="POST">
        <?= csrf_field() ?>

        <div class="row g-3">
            <?php foreach ($definitions as $groupName => $items): ?>
                <div class="col-12 col-lg-6">
                    <div class="border rounded-4 p-3 h-100 bg-light bg-opacity-50">
                        <h6 class="fw-bold text-dark border-bottom pb-2 mb-3">
                            <i class="bi bi-folder2-open text-primary me-1"></i><?= esc($groupName) ?>
                        </h6>
                        <div class="d-flex flex-column gap-2">
                            <?php foreach ($items as $key => $meta): ?>
                                <?php $checked = !empty($settings[$key]); ?>
                                <div class="form-check form-switch bg-white border rounded-3 px-3 py-2 d-flex align-items-center justify-content-between mb-0">
                                    <label class="form-check-label fw-medium text-dark mb-0 flex-grow-1" for="switch_<?= esc($key) ?>" style="cursor: pointer;">
                                        <?= esc($meta['label']) ?>
                                    </label>
                                    <input class="form-check-input access-toggle ms-3 mt-0"
                                           type="checkbox"
                                           role="switch"
                                           name="access[<?= esc($key) ?>]"
                                           id="switch_<?= esc($key) ?>"
                                           value="1"
                                           <?= $checked ? 'checked' : '' ?>
                                           style="width: 2.6em; height: 1.35em; cursor: pointer;">
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="mt-4 pt-3 border-top d-flex justify-content-end gap-2">
            <button type="submit" class="btn btn-primary rounded-pill px-4 fw-bold shadow-sm">
                <i class="bi bi-save-fill me-1"></i> Simpan Pengaturan Hak Akses
            </button>
        </div>
    </form>
</div>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
    $(document).ready(function() {
        $('#btn-check-all').on('click', function() {
            $('.access-toggle').prop('checked', true);
        });
        $('#btn-uncheck-all').on('click', function() {
            $('.access-toggle').prop('checked', false);
        });
    });
</script>
<?= $this->endSection() ?>
