<?= $this->extend('layout/main') ?>

<?= $this->section('content') ?>
<div class="container-fluid px-0">
    <!-- Header Page -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
            <h4 class="fw-bold mb-1 text-dark">
                <i class="bi bi-bug-fill text-danger me-2"></i>Monitoring Error Sistem (Backend)
            </h4>
            <p class="text-muted small mb-0">Pemantauan otomatis kegagalan query database, rollback transaksi, dan exception backend agar Admin dapat mengetahui akar penyebab error secara cepat.</p>
        </div>
        <div class="d-flex gap-2">
            <a href="<?= base_url('system-errors') ?>" class="btn btn-outline-secondary px-3 py-2 fw-semibold rounded-3 shadow-sm d-flex align-items-center gap-2">
                <i class="bi bi-arrow-clockwise"></i>
                <span>Refresh</span>
            </a>
            <?php if ($stats['total_selesai'] > 0): ?>
                <button type="button" id="btn-clear-resolved" class="btn btn-outline-danger px-3 py-2 fw-semibold rounded-3 shadow-sm d-flex align-items-center gap-2">
                    <i class="bi bi-trash3"></i>
                    <span>Bersihkan Yang Selesai (<?= (int)$stats['total_selesai'] ?>)</span>
                </button>
            <?php endif; ?>
        </div>
    </div>

    <!-- Summary Metrics -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="card-modern p-3 d-flex align-items-center gap-3 border-start border-4 border-danger">
                <div class="rounded-3 bg-danger bg-opacity-10 text-danger p-3 fs-4">
                    <i class="bi bi-exclamation-octagon-fill"></i>
                </div>
                <div>
                    <div class="text-muted small fw-semibold">Error Baru (Aktif)</div>
                    <h4 class="fw-bold mb-0 text-danger"><?= number_format($stats['total_baru']) ?></h4>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card-modern p-3 d-flex align-items-center gap-3 border-start border-4 border-warning">
                <div class="rounded-3 bg-warning bg-opacity-10 text-warning p-3 fs-4">
                    <i class="bi bi-hourglass-split"></i>
                </div>
                <div>
                    <div class="text-muted small fw-semibold">Sedang Ditinjau</div>
                    <h4 class="fw-bold mb-0 text-warning"><?= number_format($stats['total_ditinjau']) ?></h4>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card-modern p-3 d-flex align-items-center gap-3 border-start border-4 border-primary">
                <div class="rounded-3 bg-primary bg-opacity-10 text-primary p-3 fs-4">
                    <i class="bi bi-database-exclamation"></i>
                </div>
                <div>
                    <div class="text-muted small fw-semibold">Total Error Database</div>
                    <h4 class="fw-bold mb-0 text-primary"><?= number_format($stats['total_db_error']) ?></h4>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card-modern p-3 d-flex align-items-center gap-3 border-start border-4 border-success">
                <div class="rounded-3 bg-success bg-opacity-10 text-success p-3 fs-4">
                    <i class="bi bi-check-circle-fill"></i>
                </div>
                <div>
                    <div class="text-muted small fw-semibold">Sudah Diselesaikan</div>
                    <h4 class="fw-bold mb-0 text-success"><?= number_format($stats['total_selesai']) ?></h4>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter Card -->
    <div class="card-modern mb-4">
        <div class="card-body p-3 p-md-4">
            <form method="GET" action="<?= base_url('system-errors') ?>" class="row g-3 align-items-end">
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-bold text-muted">Status</label>
                    <select name="status" class="form-select">
                        <option value="all" <?= ($filters['status'] === 'all') ? 'selected' : '' ?>>-- Semua Status --</option>
                        <option value="BARU" <?= ($filters['status'] === 'BARU') ? 'selected' : '' ?>>BARU</option>
                        <option value="DITINJAU" <?= ($filters['status'] === 'DITINJAU') ? 'selected' : '' ?>>DITINJAU</option>
                        <option value="SELESAI" <?= ($filters['status'] === 'SELESAI') ? 'selected' : '' ?>>SELESAI</option>
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-bold text-muted">Sumber</label>
                    <select name="source" class="form-select">
                        <option value="all" <?= ($filters['source'] === 'all') ? 'selected' : '' ?>>-- Semua Sumber --</option>
                        <option value="DB_QUERY" <?= ($filters['source'] === 'DB_QUERY') ? 'selected' : '' ?>>Query Database</option>
                        <option value="EXCEPTION" <?= ($filters['source'] === 'EXCEPTION') ? 'selected' : '' ?>>Exception Fatal</option>
                        <option value="CONTROLLER" <?= ($filters['source'] === 'CONTROLLER') ? 'selected' : '' ?>>Controller / Rollback</option>
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-bold text-muted">Cabang</label>
                    <select name="id_cabang" class="form-select">
                        <option value="all">-- Semua Cabang --</option>
                        <?php foreach ($cabangList as $cb): ?>
                            <option value="<?= $cb['id'] ?>" <?= ($filters['id_cabang'] == $cb['id']) ? 'selected' : '' ?>>
                                <?= esc($cb['nama_cabang']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-bold text-muted">Dari Tanggal</label>
                    <input type="date" name="tgl_mulai" class="form-control" value="<?= esc($filters['tgl_mulai']) ?>">
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-bold text-muted">Sampai Tanggal</label>
                    <input type="date" name="tgl_selesai" class="form-control" value="<?= esc($filters['tgl_selesai']) ?>">
                </div>
                <div class="col-12 col-md-2">
                    <div class="d-flex gap-2">
                        <input type="text" name="keyword" class="form-control" placeholder="Cari pesan / SQL..." value="<?= esc($filters['keyword']) ?>">
                        <button type="submit" class="btn btn-primary px-3 fw-semibold" title="Terapkan Filter">
                            <i class="bi bi-funnel"></i>
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Data Table -->
    <div class="card-modern">
        <div class="card-body p-3 p-md-4">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" id="table-system-errors">
                    <thead class="sticky-top">
                        <tr>
                            <th class="text-center" style="width: 45px;">No</th>
                            <th style="width: 120px;">Waktu</th>
                            <th style="width: 130px;">Level &amp; Sumber</th>
                            <th style="width: 170px;">Modul &amp; Endpoint</th>
                            <th>Pesan Error &amp; Lokasi Kode</th>
                            <th style="width: 140px;">User &amp; Cabang</th>
                            <th class="text-center" style="width: 110px;">Status</th>
                            <th class="text-center" style="width: 135px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($errors)): ?>
                            <tr>
                                <td colspan="8" class="text-center py-5 text-muted">
                                    <i class="bi bi-shield-check fs-1 d-block mb-2 text-success"></i>
                                    <strong>Sistem Berjalan Normal!</strong>
                                    <div class="small">Tidak ada catatan error backend yang sesuai dengan kriteria filter saat ini.</div>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php $no = 1; foreach ($errors as $err): ?>
                                <?php
                                    $lvl = strtoupper($err['level'] ?? 'ERROR');
                                    $st  = strtoupper($err['status_penanganan'] ?? 'BARU');
                                    $lvlBadge = match ($lvl) {
                                        'CRITICAL' => 'bg-danger text-white',
                                        'DB_ERROR' => 'bg-danger-subtle text-danger border border-danger-subtle',
                                        'WARNING'  => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle',
                                        default    => 'bg-secondary-subtle text-dark border',
                                    };
                                    $stBadge = match ($st) {
                                        'SELESAI'  => 'bg-success text-white',
                                        'DITINJAU' => 'bg-warning text-dark',
                                        default    => 'bg-danger text-white',
                                    };
                                ?>
                                <tr class="<?= $st === 'BARU' ? 'table-danger bg-opacity-10' : '' ?>">
                                    <td class="text-center fw-medium text-muted"><?= $no++ ?></td>
                                    <td>
                                        <div class="small fw-semibold"><?= date('d M Y', strtotime($err['created_at'])) ?></div>
                                        <small class="text-muted font-monospace"><?= date('H:i:s', strtotime($err['created_at'])) ?> WIB</small>
                                    </td>
                                    <td>
                                        <span class="badge <?= $lvlBadge ?> px-2 py-1"><?= esc($lvl) ?></span>
                                        <div class="small text-muted font-monospace mt-1" style="font-size: 0.72rem;"><?= esc($err['source']) ?></div>
                                        <?php if (!empty($err['error_code'])): ?>
                                            <div class="small text-danger font-monospace" style="font-size: 0.7rem;">Code: <?= esc($err['error_code']) ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2 py-1"><?= esc($err['modul']) ?></span>
                                        <div class="small font-monospace text-dark mt-1 text-truncate" style="max-width: 170px;" title="<?= esc(($err['request_method'] ?? '') . ' ' . ($err['request_url'] ?? '')) ?>">
                                            <strong><?= esc($err['request_method']) ?></strong> <?= esc($err['request_url']) ?>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="fw-semibold text-danger small" style="word-break: break-word;">
                                            <?= esc(mb_strimwidth((string)$err['error_message'], 0, 180, '...')) ?>
                                        </div>
                                        <?php if (!empty($err['file_path'])): ?>
                                            <div class="small text-muted font-monospace mt-1" style="font-size: 0.73rem;">
                                                <i class="bi bi-file-code me-1"></i><?= esc($err['file_path']) ?>:<strong><?= (int)$err['line_number'] ?></strong>
                                            </div>
                                        <?php endif; ?>
                                        <?php if (!empty($err['catatan_admin'])): ?>
                                            <div class="small text-success mt-1"><i class="bi bi-chat-left-text me-1"></i><?= esc($err['catatan_admin']) ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="small fw-semibold text-dark"><?= esc($err['nama_user'] ?: $err['kode_user']) ?></div>
                                        <div class="text-muted" style="font-size: 0.72rem;"><?= esc($err['nama_cabang'] ?: 'Cabang #' . $err['id_cabang']) ?></div>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge <?= $stBadge ?> px-2 py-1"><?= esc($st) ?></span>
                                        <?php if (!empty($err['resolved_by'])): ?>
                                            <div class="text-muted mt-1" style="font-size: 0.68rem;">Oleh: <?= esc($err['resolved_by']) ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center">
                                        <div class="btn-group btn-group-sm">
                                            <button type="button" class="btn btn-outline-primary btn-detail-error"
                                                data-id="<?= (int)$err['id'] ?>"
                                                data-level="<?= esc($err['level']) ?>"
                                                data-source="<?= esc($err['source']) ?>"
                                                data-modul="<?= esc($err['modul']) ?>"
                                                data-code="<?= esc($err['error_code'] ?? '-') ?>"
                                                data-message="<?= esc($err['error_message']) ?>"
                                                data-file="<?= esc(($err['file_path'] ?? '-') . ':' . (int)($err['line_number'] ?? 0)) ?>"
                                                data-url="<?= esc(($err['request_method'] ?? '') . ' ' . ($err['request_url'] ?? '')) ?>"
                                                data-sql="<?= esc($err['sql_query'] ?? '', 'attr') ?>"
                                                data-payload="<?= esc($err['request_payload'] ?? '', 'attr') ?>"
                                                data-trace="<?= esc($err['stack_trace'] ?? '', 'attr') ?>"
                                                data-status="<?= esc($st) ?>"
                                                data-catatan="<?= esc($err['catatan_admin'] ?? '', 'attr') ?>"
                                                data-waktu="<?= date('d/m/Y H:i:s', strtotime($err['created_at'])) ?>"
                                                data-user="<?= esc(($err['nama_user'] ?? '') . ' (' . ($err['kode_user'] ?? '') . ')') ?>"
                                                title="Lihat Detail Lengkap Error">
                                                <i class="bi bi-search"></i> Detail
                                            </button>
                                            <?php if ($st !== 'SELESAI'): ?>
                                                <button type="button" class="btn btn-outline-success btn-quick-resolve" data-id="<?= (int)$err['id'] ?>" title="Tandai Selesai">
                                                    <i class="bi bi-check-lg"></i>
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Modal Detail Forensik Error -->
<div class="modal fade" id="modalDetailError" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <div class="modal-header bg-dark text-white p-3">
                <h5 class="modal-title fw-bold" id="modalErrorTitle">
                    <i class="bi bi-bug-fill text-danger me-2"></i>Inspeksi Detail Error Backend
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4 bg-light">
                <input type="hidden" id="err-modal-id">
                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <div class="bg-white p-3 rounded-3 border h-100">
                            <div class="small text-muted fw-bold mb-1">PESAN ERROR</div>
                            <div class="text-danger fw-bold font-monospace small" id="err-modal-message" style="word-break: break-word;">-</div>
                            <hr class="my-2">
                            <div class="small"><strong>Lokasi Kode:</strong> <span class="font-monospace text-dark" id="err-modal-file">-</span></div>
                            <div class="small"><strong>Kode Error:</strong> <span class="font-monospace" id="err-modal-code">-</span></div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="bg-white p-3 rounded-3 border h-100">
                            <div class="small text-muted fw-bold mb-1">KONTEKS REQUEST &amp; PENGGUNA</div>
                            <div class="small mb-1"><strong>Endpoint:</strong> <span class="font-monospace text-primary" id="err-modal-url">-</span></div>
                            <div class="small mb-1"><strong>Modul / Sumber:</strong> <span id="err-modal-modul">-</span></div>
                            <div class="small mb-1"><strong>Waktu Kejadian:</strong> <span id="err-modal-waktu">-</span></div>
                            <div class="small"><strong>Pengguna:</strong> <span id="err-modal-user">-</span></div>
                        </div>
                    </div>
                </div>

                <div class="mb-3" id="wrap-err-sql">
                    <label class="fw-bold small text-muted mb-1"><i class="bi bi-database-fill text-danger me-1"></i> Query SQL Yang Gagal:</label>
                    <pre class="bg-dark text-warning p-3 rounded-3 font-monospace small mb-0" id="err-modal-sql" style="max-height: 200px; overflow-y: auto; white-space: pre-wrap;">-</pre>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="fw-bold small text-muted mb-1"><i class="bi bi-braces text-primary me-1"></i> Payload Request (Ter-sanitasi):</label>
                        <pre class="bg-white p-3 rounded-3 border font-monospace small mb-0" id="err-modal-payload" style="max-height: 220px; overflow-y: auto; white-space: pre-wrap;">-</pre>
                    </div>
                    <div class="col-md-6">
                        <label class="fw-bold small text-muted mb-1"><i class="bi bi-list-nested text-secondary me-1"></i> Stack Trace:</label>
                        <pre class="bg-white p-3 rounded-3 border font-monospace small mb-0" id="err-modal-trace" style="max-height: 220px; overflow-y: auto;">-</pre>
                    </div>
                </div>

                <!-- Update Status Admin -->
                <div class="bg-white p-3 rounded-3 border">
                    <div class="row g-2 align-items-end">
                        <div class="col-md-3">
                            <label class="form-label small fw-bold text-muted">Status Penanganan</label>
                            <select id="err-modal-status" class="form-select">
                                <option value="BARU">BARU</option>
                                <option value="DITINJAU">DITINJAU</option>
                                <option value="SELESAI">SELESAI</option>
                            </select>
                        </div>
                        <div class="col-md-7">
                            <label class="form-label small fw-bold text-muted">Catatan Perbaikan Admin</label>
                            <input type="text" id="err-modal-catatan" class="form-control" placeholder="Tulis penyebab atau catatan perbaikan...">
                        </div>
                        <div class="col-md-2 d-grid">
                            <button type="button" id="btn-save-error-status" class="btn btn-primary fw-semibold">
                                <i class="bi bi-save me-1"></i> Simpan
                            </button>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer p-2 bg-white">
                <button type="button" class="btn btn-secondary px-4 rounded-3" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
$(document).ready(function() {
    if ($('#table-system-errors tbody tr').length > 1 || !$('#table-system-errors tbody tr td').hasClass('text-muted')) {
        $('#table-system-errors').DataTable({
            language: {
                search: "Cari:",
                lengthMenu: "Tampil _MENU_ data",
                info: "Menampilkan _START_ s/d _END_ dari _TOTAL_ error",
                paginate: { first: "«", last: "»", next: "›", previous: "‹" }
            },
            pageLength: 25,
            order: [[0, 'asc']]
        });
    }

    $(document).on('click', '.btn-detail-error', function() {
        const btn = $(this);
        $('#err-modal-id').val(btn.data('id'));
        $('#modalErrorTitle').html(`<i class="bi bi-bug-fill text-danger me-2"></i>Detail Error #${btn.data('id')} [${btn.data('level')}]`);
        $('#err-modal-message').text(btn.data('message') || '-');
        $('#err-modal-file').text(btn.data('file') || '-');
        $('#err-modal-code').text(btn.data('code') || '-');
        $('#err-modal-url').text(btn.data('url') || '-');
        $('#err-modal-modul').text(`${btn.data('modul')} / ${btn.data('source')}`);
        $('#err-modal-waktu').text(btn.data('waktu') || '-');
        $('#err-modal-user').text(btn.data('user') || '-');

        const sql = btn.attr('data-sql');
        if (sql) {
            $('#wrap-err-sql').show();
            $('#err-modal-sql').text(sql);
        } else {
            $('#wrap-err-sql').hide();
        }

        const rawPayload = btn.attr('data-payload');
        try {
            const parsed = rawPayload ? JSON.parse(rawPayload) : null;
            $('#err-modal-payload').text(parsed ? JSON.stringify(parsed, null, 2) : '-');
        } catch (e) {
            $('#err-modal-payload').text(rawPayload || '-');
        }

        $('#err-modal-trace').text(btn.attr('data-trace') || '-');
        $('#err-modal-status').val(btn.data('status') || 'BARU');
        $('#err-modal-catatan').val(btn.attr('data-catatan') || '');

        new bootstrap.Modal(document.getElementById('modalDetailError')).show();
    });

    function saveErrorStatus(id, status, catatan) {
        $.ajax({
            url: `<?= base_url('system-errors/update-status') ?>/${id}`,
            method: 'POST',
            contentType: 'application/json',
            data: JSON.stringify({ status_penanganan: status, catatan_admin: catatan }),
            success: function(res) {
                Swal.fire({ icon: 'success', title: 'Berhasil', text: res.message, timer: 1400, showConfirmButton: false })
                    .then(() => location.reload());
            },
            error: function(xhr) {
                Swal.fire('Gagal', xhr.responseJSON?.message || 'Gagal memperbarui status error.', 'error');
            }
        });
    }

    $('#btn-save-error-status').on('click', function() {
        const id = $('#err-modal-id').val();
        const status = $('#err-modal-status').val();
        const catatan = $('#err-modal-catatan').val();
        saveErrorStatus(id, status, catatan);
    });

    $(document).on('click', '.btn-quick-resolve', function() {
        const id = $(this).data('id');
        saveErrorStatus(id, 'SELESAI', 'Ditandai selesai oleh Admin');
    });

    $('#btn-clear-resolved').on('click', function() {
        Swal.fire({
            title: 'Bersihkan Log Selesai?',
            text: 'Seluruh log error yang sudah berstatus SELESAI akan dihapus permanen.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc2626',
            confirmButtonText: 'Ya, Bersihkan',
            cancelButtonText: 'Batal'
        }).then((r) => {
            if (r.isConfirmed) {
                $.post('<?= base_url('system-errors/clear-resolved') ?>', function(res) {
                    Swal.fire({ icon: 'success', title: 'Selesai', text: res.message, timer: 1300, showConfirmButton: false })
                        .then(() => location.reload());
                }).fail(function(xhr) {
                    Swal.fire('Gagal', xhr.responseJSON?.message || 'Gagal membersihkan log.', 'error');
                });
            }
        });
    });
});
</script>
<?= $this->endSection() ?>
