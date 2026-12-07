<?= $this->extend('layout/main') ?>

<?= $this->section('content') ?>
<div class="container-fluid px-0">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
            <h4 class="fw-bold mb-1 text-dark">
                <i class="bi bi-box-arrow-in-down text-success me-2"></i>Terima Kiriman Langsung dari Cabang Lain
            </h4>
            <p class="text-muted small mb-0">Gunakan menu ini bila cabang pengirim mengirim barang fisik tanpa input transfer di Web POS. Stok cabang Anda otomatis bertambah tanpa masuk ke Belanja Supplier.</p>
        </div>
        <div>
            <a href="<?= base_url('transfer-stok') ?>" class="btn btn-outline-secondary px-3 py-2 fw-semibold rounded-3 shadow-sm d-flex align-items-center gap-2">
                <i class="bi bi-arrow-left"></i>
                <span>Kembali ke Daftar</span>
            </a>
        </div>
    </div>

    <?php if (session()->getFlashdata('error')): ?>
        <div class="alert alert-danger alert-dismissible fade show shadow-sm border-0 rounded-3 mb-4" role="alert">
            <div class="d-flex align-items-center gap-2">
                <i class="bi bi-exclamation-triangle-fill fs-5 text-danger"></i>
                <div><?= session()->getFlashdata('error') ?></div>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <form action="<?= base_url('transfer-stok/simpan-terima-langsung') ?>" method="POST" id="form-terima-langsung">
        <?= csrf_field() ?>

        <div class="row g-4 mb-4">
            <div class="col-12 col-lg-4">
                <div class="card-modern h-100">
                    <div class="card-header bg-success text-white p-3 fw-bold rounded-top-4 d-flex align-items-center gap-2">
                        <i class="bi bi-truck"></i> Informasi Kiriman Masuk
                    </div>
                    <div class="card-body p-3 p-md-4">
                        <div class="mb-3">
                            <label class="form-label small fw-bold text-muted">No. Dokumen Mutasi</label>
                            <input type="text" class="form-control fw-bold bg-light text-success" value="<?= esc($no_transfer) ?>" readonly>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-bold text-dark">Cabang Pengirim (Asal Barang) <span class="text-danger">*</span></label>
                            <select name="id_cabang_asal" class="form-select select2-custom" required>
                                <?php foreach ($cabangAsalList as $cb): ?>
                                    <option value="<?= $cb['id'] ?>">
                                        <?= esc($cb['nama_cabang']) ?> (<?= esc($cb['kode_cabang']) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-bold text-muted">Cabang Penerima (Cabang Aktif Anda)</label>
                            <div class="p-2 px-3 bg-light rounded-3 border d-flex align-items-center gap-2">
                                <i class="bi bi-geo-alt-fill text-success fs-5"></i>
                                <div>
                                    <div class="fw-bold text-dark"><?= esc($currentCabang['nama_cabang'] ?? 'KSP Pusat') ?></div>
                                    <small class="text-muted"><?= esc($currentCabang['kode_cabang'] ?? 'CBG-01') ?> &bull; <?= esc($currentCabang['kota'] ?? '-') ?></small>
                                </div>
                            </div>
                        </div>
                        <div class="mb-3">
                            <div class="form-check form-switch p-2 bg-light rounded border">
                                <input class="form-check-input ms-0 me-2" type="checkbox" name="potong_stok_asal" value="1" id="chk-potong-asal" checked>
                                <label class="form-check-label small fw-semibold text-dark" for="chk-potong-asal">
                                    Kurangi juga stok di cabang pengirim (jika stok tersedia)
                                </label>
                            </div>
                        </div>
                        <div class="mb-0">
                            <label class="form-label small fw-bold text-muted">Catatan Pengiriman</label>
                            <textarea name="catatan" class="form-control" rows="3" placeholder="Contoh: Barang dikirim dari Kios Sabun Parfum 2 via kurir / driver"></textarea>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-12 col-lg-8">
                <div class="card-modern h-100">
                    <div class="card-header bg-dark text-white p-3 fw-bold rounded-top-4 d-flex justify-content-between align-items-center">
                        <div class="d-flex align-items-center gap-2">
                            <i class="bi bi-boxes"></i> Rincian Barang Diterima
                        </div>
                        <button type="button" class="btn btn-sm btn-success rounded-pill px-3" id="btn-tambah-baris">
                            <i class="bi bi-plus-circle me-1"></i> Tambah Item
                        </button>
                    </div>
                    <div class="card-body p-3 p-md-4">
                        <div class="table-responsive">
                            <table class="table table-bordered align-middle mb-0" id="table-items">
                                <thead>
                                    <tr>
                                        <th style="min-width: 250px;">Nama Barang</th>
                                        <th class="text-center" style="width: 110px;">Stok Sini</th>
                                        <th class="text-center" style="width: 120px;">Qty Terima</th>
                                        <th class="text-center" style="width: 90px;">Satuan</th>
                                        <th style="min-width: 140px;">Keterangan</th>
                                        <th class="text-center" style="width: 50px;"><i class="bi bi-trash"></i></th>
                                    </tr>
                                </thead>
                                <tbody id="item-tbody"></tbody>
                            </table>
                        </div>

                        <div class="mt-4 pt-3 border-top d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3">
                            <div>
                                <span class="fw-bold text-dark">Ringkasan:</span>
                                <span class="ms-2 badge bg-success-subtle text-success" id="summary-total-item">0 Item</span>
                                <span class="ms-1 badge bg-secondary-subtle text-secondary" id="summary-total-qty">0 Qty</span>
                            </div>
                            <button type="submit" class="btn btn-success px-4 py-2 fw-semibold rounded-3 shadow-sm d-flex align-items-center gap-2" id="btn-submit">
                                <i class="bi bi-check2-circle fs-5"></i>
                                <span>Simpan &amp; Tambah Stok Cabang Ini</span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
    const BARANG_LIST = <?= json_encode($barangList) ?>;
    let rowIndex = 0;

    function buildItemRow(index) {
        let options = '<option value="">-- Pilih Barang --</option>';
        BARANG_LIST.forEach(b => {
            let val = b.id_barang || b.id;
            options += `<option value="${val}" data-stok="${b.stok_cabang}" data-satuan="${b.satuan || 'Pcs'}">${b.nama_barang} (Stok Sini: ${b.stok_cabang})</option>`;
        });

        return `
            <tr id="row-${index}">
                <td>
                    <select name="items[${index}][id_barang]" class="form-select select-barang" required data-row="${index}">
                        ${options}
                    </select>
                </td>
                <td class="text-center">
                    <span class="badge bg-light text-dark border px-2 py-1 font-monospace fs-6" id="stok-label-${index}">0</span>
                </td>
                <td>
                    <input type="number" name="items[${index}][qty]" class="form-control text-center input-qty fw-bold text-success" min="0.01" step="any" value="1" required data-row="${index}">
                </td>
                <td class="text-center text-muted font-monospace small" id="satuan-label-${index}">Pcs</td>
                <td>
                    <input type="text" name="items[${index}][catatan]" class="form-control form-control-sm" placeholder="Kondisi / catatan">
                </td>
                <td class="text-center">
                    <button type="button" class="btn btn-outline-danger btn-sm border-0 btn-hapus-baris" data-row="${index}">
                        <i class="bi bi-trash"></i>
                    </button>
                </td>
            </tr>
        `;
    }

    function updateSummary() {
        let totalItem = 0;
        let totalQty = 0;
        $('#item-tbody tr').each(function() {
            let select = $(this).find('.select-barang');
            let qtyInput = $(this).find('.input-qty');
            if (select.val()) {
                totalItem++;
                totalQty += parseFloat(qtyInput.val()) || 0;
            }
        });
        $('#summary-total-item').text(`${totalItem} Item`);
        $('#summary-total-qty').text(`${totalQty} Qty`);
    }

    $(document).ready(function() {
        $('#item-tbody').append(buildItemRow(rowIndex++));
        $('.select-barang').select2({ theme: 'bootstrap-5', width: '100%', minimumResultsForSearch: 8 });

        $('#btn-tambah-baris').on('click', function() {
            let newRow = $(buildItemRow(rowIndex++));
            $('#item-tbody').append(newRow);
            newRow.find('.select-barang').select2({ theme: 'bootstrap-5', width: '100%', minimumResultsForSearch: 8 });
            updateSummary();
        });

        $(document).on('click', '.btn-hapus-baris', function() {
            if ($('#item-tbody tr').length <= 1) {
                Swal.fire({ icon: 'warning', title: 'Perhatian', text: 'Minimal harus ada 1 baris barang!' });
                return;
            }
            let rowId = $(this).data('row');
            $(`#row-${rowId}`).remove();
            updateSummary();
        });

        $(document).on('change', '.select-barang', function() {
            let rowId = $(this).data('row');
            let selected = $(this).find(':selected');
            let stok = parseFloat(selected.data('stok')) || 0;
            let satuan = selected.data('satuan') || 'Pcs';
            $(`#stok-label-${rowId}`).text(stok);
            $(`#satuan-label-${rowId}`).text(satuan);
            updateSummary();
        });

        $(document).on('input', '.input-qty', updateSummary);

        let isSubmitting = false;
        $('#form-terima-langsung').on('submit', function(e) {
            if (isSubmitting) {
                e.preventDefault();
                return false;
            }
            let hasItem = false;
            $('#item-tbody tr').each(function() {
                let idBarang = $(this).find('.select-barang').val();
                let qty = parseFloat($(this).find('.input-qty').val()) || 0;
                if (idBarang && qty > 0) hasItem = true;
            });
            if (!hasItem) {
                e.preventDefault();
                Swal.fire({ icon: 'error', title: 'Barang Kosong', text: 'Pilih minimal 1 barang dengan qty terima > 0!' });
                return false;
            }
            isSubmitting = true;
            $('#btn-submit').prop('disabled', true).addClass('disabled')
                .html('<span class="spinner-border spinner-border-sm me-2"></span>Menyimpan Penerimaan...');
        });
    });
</script>
<?= $this->endSection() ?>
