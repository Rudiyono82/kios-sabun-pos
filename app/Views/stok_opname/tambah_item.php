<?= $this->extend('layout/main') ?>

<?= $this->section('content') ?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h4 class="fw-bold mb-1 text-dark"><i class="bi bi-plus-circle-fill text-success me-2"></i>Tambah Barang ke STO: <?= esc($sto['no_sto']) ?></h4>
        <p class="text-muted small mb-0">Masukkan hitungan fisik riil untuk produk yang belum sempat dihitung pada sesi STO ini.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= base_url('stok-opname/detail/' . $sto['id']) ?>" class="btn btn-outline-secondary rounded-pill px-3 shadow-sm">
            <i class="bi bi-arrow-left me-1"></i> Kembali ke Rincian
        </a>
        <button type="button" class="btn btn-success rounded-pill px-4 shadow-sm fw-bold" id="btn-submit-tambah">
            <i class="bi bi-check2-circle me-1"></i> Simpan Item Tambahan
        </button>
    </div>
</div>

<?php if (session()->getFlashdata('error')): ?>
    <div class="alert alert-danger alert-dismissible fade show rounded-3 small py-2 px-3 border-0 shadow-sm mb-3" role="alert">
        <i class="bi bi-exclamation-triangle-fill me-1"></i> <?= session()->getFlashdata('error') ?>
        <button type="button" class="btn-close py-2" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<form action="<?= base_url('stok-opname/simpan-item-tambahan/' . $sto['id']) ?>" method="POST" id="form-tambah-item">
    <?= csrf_field() ?>

    <div class="card-modern p-4">
        <div class="mb-3">
            <input type="text" id="search-barang-tambah" class="form-control" placeholder="Cari nama barang / barcode...">
        </div>

        <div class="table-responsive" style="max-height: 500px; overflow-y: auto;">
            <table class="table table-hover align-middle mb-0" id="table-barang-tambah">
                <thead class="table-dark small text-uppercase sticky-top">
                    <tr>
                        <th style="width: 50px;" class="text-center">No</th>
                        <th>Nama Produk</th>
                        <th class="text-center" style="width: 90px;">Satuan</th>
                        <th class="text-center" style="width: 150px; background-color: #0d6efd; color: #fff;">Stok Fisik Riil</th>
                        <th>Catatan Item</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($barang_list)): ?>
                        <tr>
                            <td colspan="5" class="text-center py-4 text-muted">Semua barang sudah masuk dalam sesi STO ini!</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($barang_list as $idx => $b): ?>
                            <tr>
                                <td class="text-center text-muted small"><?= $idx + 1 ?></td>
                                <td>
                                    <div class="fw-bold text-dark"><?= esc($b['nama_barang']) ?></div>
                                    <small class="text-muted font-monospace"><?= esc($b['id_barang']) ?> &bull; Barcode: <?= esc($b['barcode'] ?: '-') ?></small>
                                    <input type="hidden" name="id_barang[]" value="<?= esc($b['id_barang']) ?>">
                                </td>
                                <td class="text-center small text-muted"><?= esc($b['satuan'] ?? 'PCS') ?></td>
                                <td class="text-center">
                                    <input type="number" step="any" min="0" name="stok_fisik[]" class="form-control form-control-sm text-center fw-bold font-monospace input-fisik" placeholder="0">
                                </td>
                                <td>
                                    <input type="text" name="catatan_item[]" class="form-control form-control-sm" placeholder="Opsional...">
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</form>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
$(document).ready(function() {
    $('#search-barang-tambah').on('keyup', function() {
        let val = $(this).val().toLowerCase();
        $('#table-barang-tambah tbody tr').filter(function() {
            $(this).toggle($(this).text().toLowerCase().indexOf(val) > -1);
        });
    });

    $('#btn-submit-tambah').on('click', function() {
        let filled = 0;
        $('.input-fisik').each(function() {
            if ($(this).val().trim() !== '') filled++;
        });

        if (filled === 0) {
            Swal.fire('Belum Ada Input', 'Masukkan hitungan fisik riil minimal pada satu barang.', 'warning');
            return;
        }

        Swal.fire({
            title: 'Simpan Tambahan Barang?',
            text: `Sebanyak ${filled} barang dengan input fisik akan ditambahkan ke STO ini.`,
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#198754',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Ya, Simpan!',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                $('#btn-submit-tambah').prop('disabled', true).addClass('disabled');
                $('#form-tambah-item').submit();
            }
        });
    });
});
</script>
<?= $this->endSection() ?>
