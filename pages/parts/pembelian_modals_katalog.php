<div class="modal fade" id="modalKatalogPaket" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Katalog Paket Membership</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body bg-light">
                <?php foreach ($groups_data as $g): 
                    $id_g = $g['id'];
                    // Query JOIN untuk mengambil nama trainer PT dan Kelas
                    $p_sql = mysqli_query($conn, "
                        SELECT p.*, 
                               u_pt.nama_lengkap as nama_pt, 
                               u_kls.nama_lengkap as nama_kls 
                        FROM master_paket p
                        LEFT JOIN users u_pt ON p.trainer_pt_id = u_pt.id
                        LEFT JOIN users u_kls ON p.trainer_kelas_id = u_kls.id
                        WHERE p.id_group = '$id_g' 
                        ORDER BY p.harga ASC
                    ");
                    
                    if (mysqli_num_rows($p_sql) > 0): ?>
                        <div class="fw-bold text-primary mb-2 mt-2 small"><?= $g['nama_group'] ?></div>
                        <div class="row row-cols-2 row-cols-md-3 g-2 mb-4">
                            <?php while($p = mysqli_fetch_assoc($p_sql)): ?>
                                <div class="col">
                                    <input type="checkbox" class="btn-check" name="paket_id[]" id="pkt<?= $p['id'] ?>" value="<?= $p['id'] ?>" 
                                           data-harga="<?= $p['harga'] ?>" 
                                           data-nama="<?= $p['nama_paket'] ?>" 
                                           data-durasi="<?= $p['durasi_hari'] ?>"
                                           data-pt="<?= $p['sesi_pt'] ?>" 
                                           data-kelas="<?= $p['sesi_kelas'] ?>"
                                           data-kat="<?= $p['kategori'] ?>"
                                           data-pt-id="<?= $p['trainer_pt_id'] ?>" 
                                           data-kls-id="<?= $p['trainer_kelas_id'] ?>"
                                           onchange="hitungOtomatis()">
                                    
                                    <label class="paket-card" for="pkt<?= $p['id'] ?>">
                                        <div class="paket-img-wrapper">
                                            <?php if(!empty($p['foto'])): ?>
                                                <img src="assets/img/paket/<?= $p['foto'] ?>" class="paket-img-display">
                                            <?php else: ?>
                                                <i class="fas fa-id-card fa-2x text-light opacity-50"></i>
                                            <?php endif; ?>
                                        </div>
                                        <div class="paket-body p-2">
                                            <div class="fw-bold small text-truncate" title="<?= $p['nama_paket'] ?>"><?= $p['nama_paket'] ?></div>
                                            <div class="text-primary fw-bold mb-1">Rp <?= number_format($p['harga'], 0, ',', '.') ?></div>
                                            
                                            <?php if(!empty($p['nama_pt']) || !empty($p['nama_kls'])): ?>
                                                <div class="mb-2" style="font-size: 0.65rem; line-height: 1.1;">
                                                    <?php if(!empty($p['nama_pt'])): ?>
                                                        <div class="text-muted d-flex align-items-center mb-1">
                                                            <i class="fas fa-dumbbell me-1 text-info" style="font-size: 0.6rem;"></i> 
                                                            <span class="text-truncate" style="max-width: 100px;">PT: <?= $p['nama_pt'] ?></span>
                                                        </div>
                                                    <?php endif; ?>
                                                    <?php if(!empty($p['nama_kls'])): ?>
                                                        <div class="text-muted d-flex align-items-center">
                                                            <i class="fas fa-users me-1 text-warning" style="font-size: 0.6rem;"></i>
                                                            <span class="text-truncate" style="max-width: 100px;">Kls: <?= $p['nama_kls'] ?></span>
                                                        </div>
                                                    <?php endif; ?>
                                                </div>
                                            <?php endif; ?>

                                            <div class="d-flex flex-wrap gap-1 mt-auto">
                                                <span class="badge bg-light text-dark border badge-mini"><?= $p['durasi_hari'] ?> Hari</span>
                                                <?php if($p['sesi_pt'] > 0): ?>
                                                    <span class="badge bg-info-subtle text-info border border-info-subtle badge-mini"><?= $p['sesi_pt'] ?> PT</span>
                                                <?php endif; ?>
                                                <?php if($p['sesi_kelas'] > 0): ?>
                                                    <span class="badge bg-warning-subtle text-warning border border-warning-subtle badge-mini"><?= $p['sesi_kelas'] ?> Kelas</span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </label>
                                </div>
                            <?php endwhile; ?>
                        </div>
                <?php endif; endforeach; ?>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-primary btn-sm" data-bs-dismiss="modal">Selesai</button></div>
        </div>
    </div>
</div>

<div class="modal fade" id="modalKatalogItem" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Katalog Produk / Item</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body bg-light">
                <div class="row row-cols-2 row-cols-md-4 g-2">
                    <?php 
                    $i_sql = mysqli_query($conn, "SELECT * FROM master_item WHERE stok > 0 ORDER BY nama_item ASC");
                    while($item = mysqli_fetch_assoc($i_sql)):
                    ?>
                    <div class="col">
                        <div class="item-card p-2 text-center h-100" onclick="clickItemCard(<?= $item['id'] ?>)">
                            <div class="fw-bold small text-truncate"><?= $item['nama_item'] ?></div>
                            <div class="text-primary small mb-2">Rp <?= number_format($item['harga'],0,',','.') ?></div>
                            <div class="item-qty-control justify-content-center" onclick="event.stopPropagation()">
                                <button type="button" class="btn btn-sm btn-light border btn-qty" onclick="changeQty(<?= $item['id'] ?>, -1)">-</button>
                                <input type="text" name="item_qty[<?= $item['id'] ?>]" id="qty_<?= $item['id'] ?>" class="item-qty-input" value="0" readonly data-harga="<?= $item['harga'] ?>" data-nama="<?= $item['nama_item'] ?>">
                                <button type="button" class="btn btn-sm btn-light border btn-qty" onclick="changeQty(<?= $item['id'] ?>, 1)">+</button>
                            </div>
                        </div>
                    </div>
                    <?php endwhile; ?>
                </div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-primary btn-sm" data-bs-dismiss="modal">Selesai</button></div>
        </div>
    </div>
</div>