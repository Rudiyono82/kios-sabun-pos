<div class="table-responsive">
    <table class="table table-hover align-middle mb-0" id="<?= esc($tableId ?? 'table-detail-items') ?>" style="width: 100%;">
        <thead class="table-dark small text-uppercase">
            <tr>
                <th style="width: 45px;" class="text-center">No</th>
                <th>Nama Produk</th>
                <th class="text-center" style="width: 90px;">Satuan</th>
                <?php if ($is_admin ?? false): ?>
                    <th class="text-center" style="width: 140px;">Stok Sistem (Awal)</th>
                <?php else: ?>
                    <th class="text-center" style="width: 140px;">Status Hitung</th>
                <?php endif; ?>
                <th class="text-center" style="width: 140px; background-color: #0d6efd; color: #fff;">Stok Fisik Riil</th>
                <th class="text-center" style="width: 120px;">Selisih QTY</th>
                <th class="text-end" style="width: 150px;">Nilai Selisih (Rp)</th>
                <th style="width: 180px;">Catatan Kondisi</th>
                <th class="text-center" style="width: 90px; white-space: normal; line-height: 1.2;">Selisih Qty Bulan Lalu</th>
                <th class="text-end" style="width: 105px; white-space: normal; line-height: 1.2;">Nilai Selisih (Rp) Bulan Lalu</th>
                <th class="text-center" style="width: 90px; white-space: normal; line-height: 1.2;">Selisih Qty 2 Bulan Lalu</th>
                <th class="text-end" style="width: 105px; white-space: normal; line-height: 1.2;">Nilai Selisih (Rp) 2 Bulan Lalu</th>
                <?php if (($sto_status ?? '') !== 'Dibatalkan'): ?>
                    <th style="width: 80px;" class="text-center">Aksi</th>
                <?php endif; ?>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($itemList as $idx => $it): ?>
                <?php
                    $diff = (float)$it['selisih'];
                    $rowBg = '';
                    if ($diff < 0) {
                        $rowBg = 'table-danger bg-opacity-10';
                    } elseif ($diff > 0) {
                        $rowBg = 'table-success bg-opacity-10';
                    }
                ?>
                <tr class="<?= $rowBg ?>">
                    <td class="text-center text-muted small fw-semibold"><?= $idx + 1 ?></td>
                    <td>
                        <div class="fw-bold text-dark"><?= esc($it['nama_barang']) ?></div>
                        <small class="text-muted font-monospace"><?= esc($it['id_barang']) ?></small>
                    </td>
                    <td class="text-center small text-muted"><?= esc($it['satuan']) ?></td>
                    <?php if ($is_admin ?? false): ?>
                        <td class="text-center font-monospace fw-semibold text-secondary">
                            <?= number_format($it['stok_sistem'], 2, ',', '.') ?>
                        </td>
                    <?php else: ?>
                        <td class="text-center">
                            <?php if ($diff < 0): ?>
                                <span class="badge bg-danger fs-6"><i class="bi bi-exclamation-triangle-fill me-1"></i>Kurang</span>
                            <?php elseif ($diff > 0): ?>
                                <span class="badge bg-success fs-6"><i class="bi bi-plus-circle-fill me-1"></i>Lebih</span>
                            <?php else: ?>
                                <span class="badge bg-info text-white fs-6"><i class="bi bi-check-circle-fill me-1"></i>Cocok</span>
                            <?php endif; ?>
                        </td>
                    <?php endif; ?>
                    <td class="text-center fw-bold font-monospace fs-6 text-primary">
                        <?= number_format($it['stok_fisik'], 2, ',', '.') ?>
                    </td>
                    <td class="text-center fw-bold">
                        <?php if ($diff > 0): ?>
                            <span class="badge bg-success fs-6">+<?= number_format($diff, 2, ',', '.') ?></span>
                        <?php elseif ($diff < 0): ?>
                            <span class="badge bg-danger fs-6"><?= number_format($diff, 2, ',', '.') ?></span>
                        <?php else: ?>
                            <span class="badge bg-light text-muted border">0 (Cocok)</span>
                        <?php endif; ?>
                    </td>
                    <td class="text-end fw-bold font-monospace <?= (float)$it['nilai_selisih'] < 0 ? 'text-danger' : ((float)$it['nilai_selisih'] > 0 ? 'text-success' : 'text-muted') ?>">
                        Rp <?= number_format($it['nilai_selisih'], 0, ',', '.') ?>
                    </td>
                    <td class="small text-muted"><?= esc($it['catatan'] ?: '-') ?></td>
                    <td class="text-center fw-bold">
                        <?php if (!isset($it['selisih_bulan_lalu']) || $it['selisih_bulan_lalu'] === null): ?>
                            <span class="text-muted small">-</span>
                        <?php elseif ((float)$it['selisih_bulan_lalu'] > 0): ?>
                            <span class="badge bg-success fs-6">+<?= number_format((float)$it['selisih_bulan_lalu'], 2, ',', '.') ?></span>
                        <?php elseif ((float)$it['selisih_bulan_lalu'] < 0): ?>
                            <span class="badge bg-danger fs-6"><?= number_format((float)$it['selisih_bulan_lalu'], 2, ',', '.') ?></span>
                        <?php else: ?>
                            <span class="badge bg-light text-muted border">0 (Cocok)</span>
                        <?php endif; ?>
                    </td>
                    <td class="text-end fw-bold font-monospace <?php
                        if (!isset($it['nilai_selisih_bulan_lalu']) || $it['nilai_selisih_bulan_lalu'] === null) {
                            echo 'text-muted';
                        } elseif ((float)$it['nilai_selisih_bulan_lalu'] < 0) {
                            echo 'text-danger';
                        } elseif ((float)$it['nilai_selisih_bulan_lalu'] > 0) {
                            echo 'text-success';
                        } else {
                            echo 'text-muted';
                        }
                    ?>">
                        <?php if (!isset($it['nilai_selisih_bulan_lalu']) || $it['nilai_selisih_bulan_lalu'] === null): ?>
                            -
                        <?php else: ?>
                            Rp <?= number_format((float)$it['nilai_selisih_bulan_lalu'], 0, ',', '.') ?>
                        <?php endif; ?>
                    </td>
                    <td class="text-center fw-bold">
                        <?php if (!isset($it['selisih_2bulan_lalu']) || $it['selisih_2bulan_lalu'] === null): ?>
                            <span class="text-muted small">-</span>
                        <?php elseif ((float)$it['selisih_2bulan_lalu'] > 0): ?>
                            <span class="badge bg-success fs-6">+<?= number_format((float)$it['selisih_2bulan_lalu'], 2, ',', '.') ?></span>
                        <?php elseif ((float)$it['selisih_2bulan_lalu'] < 0): ?>
                            <span class="badge bg-danger fs-6"><?= number_format((float)$it['selisih_2bulan_lalu'], 2, ',', '.') ?></span>
                        <?php else: ?>
                            <span class="badge bg-light text-muted border">0 (Cocok)</span>
                        <?php endif; ?>
                    </td>
                    <td class="text-end fw-bold font-monospace <?php
                        if (!isset($it['nilai_selisih_2bulan_lalu']) || $it['nilai_selisih_2bulan_lalu'] === null) {
                            echo 'text-muted';
                        } elseif ((float)$it['nilai_selisih_2bulan_lalu'] < 0) {
                            echo 'text-danger';
                        } elseif ((float)$it['nilai_selisih_2bulan_lalu'] > 0) {
                            echo 'text-success';
                        } else {
                            echo 'text-muted';
                        }
                    ?>">
                        <?php if (!isset($it['nilai_selisih_2bulan_lalu']) || $it['nilai_selisih_2bulan_lalu'] === null): ?>
                            -
                        <?php else: ?>
                            Rp <?= number_format((float)$it['nilai_selisih_2bulan_lalu'], 0, ',', '.') ?>
                        <?php endif; ?>
                    </td>
                    <?php if (($sto_status ?? '') !== 'Dibatalkan'): ?>
                        <td class="text-center">
                            <button type="button" class="btn btn-sm btn-outline-danger rounded-pill px-2" 
                                    onclick="confirmDeleteItem('<?= esc($it['id_barang']) ?>', '<?= esc($it['nama_barang']) ?>')"
                                    title="Hapus item untuk hitung ulang">
                                <i class="bi bi-trash"></i>
                            </button>
                        </td>
                    <?php endif; ?>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
