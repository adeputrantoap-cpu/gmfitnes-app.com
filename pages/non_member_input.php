<?php
// FILE: pages/non_member_input.php
date_default_timezone_set('Asia/Jakarta');
global $conn; 

// AMBIL SEMUA DATA NON-MEMBER KE DALAM ARRAY JSON UNTUK FITUR SCROLL & SEARCH DI JS
$q_all_tamu = mysqli_query($conn, "SELECT id, nama, no_hp, alamat, jenis FROM non_members ORDER BY nama ASC");
$data_tamu_json = [];
if($q_all_tamu) {
    while($rt = mysqli_fetch_assoc($q_all_tamu)) {
        $data_tamu_json[] = [
            'id'     => $rt['id'],
            'nama'   => $rt['nama'],
            'no_hp'  => $rt['no_hp'],
            'alamat' => $rt['alamat'],
            'jenis'  => $rt['jenis']
        ];
    }
}
?>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
    // Simpan seluruh data database ke memory JS agar pencarian secepat kilat
    const dbTamuAll = <?= json_encode($data_tamu_json) ?>;
</script>

<style>
    /* Style Kartu */
    .card-hover:hover { border-color: #0d6efd; background-color: #f8f9fa; cursor: pointer; transition: 0.2s; }
    
    /* Tombol Qty */
    .btn-qty-control { width: 30px; height: 30px; padding: 0; display: inline-flex; align-items: center; justify-content: center; font-weight: bold; }
    
    /* Radio Button Pembayaran */
    .payment-option { 
        border: 2px solid #dee2e6; border-radius: 8px; padding: 12px; 
        cursor: pointer; text-align: center; transition: all 0.2s ease;
        background-color: #fff; color: #6c757d; display: block; width: 100%; margin-bottom: 0;
    }
    .btn-check:checked + .payment-option { 
        border-color: #0d6efd !important; background-color: #e7f1ff !important; 
        color: #0d6efd !important; font-weight: bold; box-shadow: 0 4px 6px rgba(13, 110, 253, 0.2);
    }

    input[type=number]::-webkit-inner-spin-button, 
    input[type=number]::-webkit-outer-spin-button { -webkit-appearance: none; margin: 0; }
    
    /* Sticky Sidebar */
    .sticky-payment { position: sticky; top: 20px; z-index: 99; }
</style>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h3 class="fw-bold text-primary"><i class="fas fa-user-plus me-2"></i>Input Transaksi Non-Member</h3>
        <span class="badge bg-dark px-3 py-2"><?= date('d M Y') ?></span>
    </div>

    <form action="pages/proses_input_non_member.php" method="POST" id="formTransaksi">
        <div class="row g-4">
            
            <div class="col-lg-8">
                
                <div class="card border-0 shadow-sm rounded-4 mb-4">
                    <div class="card-header bg-white pt-3 border-0 d-flex justify-content-between align-items-center">
                        <h6 class="fw-bold text-primary mb-0"><i class="fas fa-user-edit me-2"></i>Data Pengunjung</h6>
                        <button type="button" class="btn btn-sm btn-outline-primary" onclick="nm_bukaModalTamu()">
                            <i class="fas fa-search me-1"></i> Cari Nama
                        </button>
                    </div>
                    <div class="card-body">
                        <input type="hidden" name="id_non_member" id="id_non_member">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="small fw-bold text-muted">Nama Lengkap</label>
                                <input type="text" name="nama" id="nama" class="form-control" placeholder="Nama Tamu" required oninput="document.getElementById('id_non_member').value=''">
                            </div>
                            <div class="col-md-6">
                                <label class="small fw-bold text-muted">No. WhatsApp</label>
                                <input type="number" name="hp" id="hp" class="form-control" placeholder="08xxx">
                            </div>
                            <div class="col-md-8">
                                <label class="small fw-bold text-muted">Alamat</label>
                                <input type="text" name="alamat" id="alamat" class="form-control" placeholder="Domisili">
                            </div>
                            <div class="col-md-4">
                                <label class="small fw-bold text-muted">Kategori</label>
                                <select name="jenis" id="jenis" class="form-select">
                                    <option value="Umum">Umum</option>
                                    <option value="Pelajar">Pelajar</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card border-0 shadow-sm rounded-4" style="min-height: 400px;">
                    <div class="card-header bg-white pt-3 border-0 d-flex justify-content-between align-items-center">
                        <h6 class="fw-bold text-danger mb-0"><i class="fas fa-shopping-cart me-2"></i>Daftar Belanja</h6>
                        <div class="btn-group">
                            <button type="button" class="btn btn-sm btn-danger shadow-sm" onclick="nm_bukaModalPaket()">
                                <i class="fas fa-dumbbell me-1"></i> Pilih Paket
                            </button>
                            <button type="button" class="btn btn-sm btn-success shadow-sm" onclick="nm_bukaModalItem()">
                                <i class="fas fa-box-open me-1"></i> Pilih Produk
                            </button>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light small">
                                    <tr>
                                        <th>Item / Paket</th>
                                        <th class="text-center" width="120">Qty</th>
                                        <th class="text-end" width="150">Harga</th>
                                        <th class="text-end" width="150">Total</th>
                                        <th class="text-center" width="50"><i class="fas fa-trash"></i></th>
                                    </tr>
                                </thead>
                                <tbody id="tabelKeranjang">
                                    <tr><td colspan="5" class="text-center text-muted py-5">Belum ada item dipilih.</td></tr>
                                </tbody>
                            </table>
                        </div>
                        <input type="hidden" name="cart_json" id="cart_json" value="[]">
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card border-primary shadow-sm rounded-4 sticky-payment">
                    <div class="card-body">
                        <h6 class="fw-bold mb-3 border-bottom pb-2 text-primary"><i class="fas fa-receipt me-2"></i>Rincian Pembayaran</h6>
                        
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted small">Subtotal</span>
                            <span class="fw-bold" id="lbl_subtotal">Rp 0</span>
                        </div>

                        <div class="mb-2">
                            <label class="small fw-bold text-muted mb-1">Biaya Admin</label>
                            <input type="number" name="biaya_admin" id="inp_admin" class="form-control form-control-sm text-end hitung-trigger" value="0" onfocus="if(this.value=='0')this.value=''" onblur="if(this.value=='')this.value='0'">
                        </div>

                        <div class="mb-2">
                            <label class="small fw-bold text-muted mb-1">Tambahan</label>
                            <input type="number" name="biaya_tambahan" id="inp_extra" class="form-control form-control-sm text-end hitung-trigger" value="0" onfocus="if(this.value=='0')this.value=''" onblur="if(this.value=='')this.value='0'">
                        </div>

                        <div class="mb-3">
                            <label class="small fw-bold text-muted mb-1">Diskon</label>
                            <div class="input-group input-group-sm">
                                <select name="diskon_tipe" id="inp_disc_type" class="form-select hitung-trigger" style="max-width: 70px;">
                                    <option value="nominal">Rp</option>
                                    <option value="persen">%</option>
                                </select>
                                <input type="number" name="diskon_value" id="inp_disc_val" class="form-control text-end hitung-trigger text-danger fw-bold" value="0" onfocus="if(this.value=='0')this.value=''" onblur="if(this.value=='')this.value='0'">
                            </div>
                        </div>

                        <div class="border-top pt-3 mt-3">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h5 class="fw-bold mb-0 text-secondary">TOTAL</h5>
                                <h2 class="fw-bold text-primary mb-0" id="lbl_grand_total">Rp 0</h2>
                            </div>

                            <input type="hidden" name="grand_total" id="val_grand_total" value="0">
                            <input type="hidden" name="diskon_nominal_final" id="val_disc_nominal" value="0">
                            <input type="hidden" name="uang_bayar" id="val_uang_bayar" value="0">
                            <input type="hidden" name="uang_kembali" id="val_uang_kembali" value="0">
                            <input type="hidden" name="metode_pembayaran" id="val_metode" value="Cash">

                            <button type="button" class="btn btn-success w-100 py-3 fw-bold shadow-sm rounded-pill" onclick="nm_bukaModalBayar()">
                                <i class="fas fa-money-bill-wave me-2"></i> BAYAR SEKARANG
                            </button>
                            <button type="submit" name="act_simpan" id="btnSubmitReal" style="display:none;"></button>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </form>
</div>

<div class="modal fade" id="modalCariTamu" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title">Pilih Data Tamu</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-0">
                <div class="p-3 bg-light border-bottom">
                    <input type="text" id="searchTamu" class="form-control" placeholder="Cari nama...">
                </div>
                <div class="list-group list-group-flush" id="listTamuResult" style="max-height: 300px; overflow-y:auto;">
                    </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="modalListPaket" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title">Pilih Paket</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body bg-light">
                <div class="row row-cols-2 row-cols-md-3 g-3">
                    <?php 
                    // JOIN ke users dua kali (u1 untuk PT, u2 untuk Kelas)
                    $q_pkt = mysqli_query($conn, "SELECT p.*, 
                                                         u1.nama_lengkap as pt_nama,
                                                         u2.nama_lengkap as kelas_nama
                                                  FROM master_paket p 
                                                  LEFT JOIN users u1 ON p.trainer_pt_id = u1.id 
                                                  LEFT JOIN users u2 ON p.trainer_kelas_id = u2.id
                                                  WHERE p.is_non_member = 1 
                                                  ORDER BY nama_paket ASC");
                    if(mysqli_num_rows($q_pkt) > 0) {
                        while($p = mysqli_fetch_assoc($q_pkt)): 
                             
                             // Logic menampilkan nama trainer
                             $tr_list = [];
                             if(!empty($p['pt_nama'])) $tr_list[] = "PT: " . $p['pt_nama'];
                             if(!empty($p['kelas_nama'])) $tr_list[] = "Kls: " . $p['kelas_nama'];
                             
                             $tr_string = implode(" | ", $tr_list); // String untuk dikirim ke JS
                             
                             // Badge Visual di Card
                             $tr_badge = "";
                             if(!empty($tr_list)){
                                 $tr_badge = '<div class="mt-2 text-start small border-top pt-1">';
                                 foreach($tr_list as $t) {
                                     $tr_badge .= '<div class="text-muted" style="font-size:10px"><i class="fas fa-user-tie me-1 text-info"></i> '.$t.'</div>';
                                 }
                                 $tr_badge .= '</div>';
                             }
                    ?>
                        <div class="col">
                            <div class="card h-100 shadow-sm card-hover"
                                 onclick="nm_tambahPaket('<?= $p['id'] ?>', '<?= htmlspecialchars($p['nama_paket'], ENT_QUOTES) ?>', <?= $p['harga'] ?>, '<?= htmlspecialchars($tr_string, ENT_QUOTES) ?>')">
                                <div class="card-body text-center p-3">
                                    <div class="fw-bold mb-1"><?= $p['nama_paket'] ?></div>
                                    <div class="text-primary fw-bold fs-5">Rp <?= number_format($p['harga'],0,',','.') ?></div>
                                    <div class="small text-muted mb-2"><?= $p['durasi_hari'] ?> Hari</div>
                                    <?= $tr_badge ?>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; } else { echo '<div class="col-12 text-center py-5">Tidak ada paket tersedia.</div>'; } ?>
                </div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Selesai Memilih</button></div>
        </div>
    </div>
</div>

<div class="modal fade" id="modalListItem" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title">Pilih Produk</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body bg-light">
                <div class="row row-cols-2 row-cols-md-4 g-3">
                    <?php 
                    $q_itm = mysqli_query($conn, "SELECT * FROM master_item WHERE stok > 0 ORDER BY nama_item ASC");
                    if(mysqli_num_rows($q_itm) > 0) {
                        while($i = mysqli_fetch_assoc($q_itm)): ?>
                        <div class="col">
                            <div class="card h-100 shadow-sm border-0">
                                <div class="card-body text-center p-2">
                                    <div class="fw-bold small text-truncate" title="<?= $i['nama_item'] ?>"><?= $i['nama_item'] ?></div>
                                    <div class="text-success fw-bold small">Rp <?= number_format($i['harga'],0,',','.') ?></div>
                                    <small class="text-muted d-block" style="font-size:10px">Stok: <?= $i['stok'] ?></small>
                                    
                                    <div class="d-flex justify-content-center align-items-center gap-2 mt-2">
                                        <button type="button" class="btn btn-sm btn-light border fw-bold" onclick="nm_updateItem('<?= $i['id'] ?>', '<?= htmlspecialchars($i['nama_item'], ENT_QUOTES) ?>', <?= $i['harga'] ?>, -1)">-</button>
                                        <input type="text" class="form-control form-control-sm text-center p-0 input-qty-modal modal-qty-<?= $i['id'] ?>" 
                                               value="0" readonly style="width:30px;">
                                        <button type="button" class="btn btn-sm btn-light border fw-bold" onclick="nm_updateItem('<?= $i['id'] ?>', '<?= htmlspecialchars($i['nama_item'], ENT_QUOTES) ?>', <?= $i['harga'] ?>, 1)">+</button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; } else { echo '<div class="col-12 text-center py-5">Stok Kosong.</div>'; } ?>
                </div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-primary btn-sm" data-bs-dismiss="modal">Selesai Belanja</button></div>
        </div>
    </div>
</div>

<div class="modal fade" id="modalPayment" tabindex="-1" data-bs-backdrop="static">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title fw-bold">Kasir Pembayaran</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body text-center">
                <small class="text-muted text-uppercase">Total Tagihan</small>
                <h2 class="fw-bold text-dark mb-4" id="txt_modal_total">Rp 0</h2>
                
                <div class="row g-2 mb-4 text-start">
                    <div class="col-4">
                        <input type="radio" class="btn-check radio-metode" name="rm" id="m_cash" value="Cash" checked onclick="nm_gantiMetode()">
                        <label class="payment-option" for="m_cash"><i class="fas fa-money-bill-wave d-block fs-3 mb-1"></i> Cash</label>
                    </div>
                    <div class="col-4">
                        <input type="radio" class="btn-check radio-metode" name="rm" id="m_trf" value="Transfer" onclick="nm_gantiMetode()">
                        <label class="payment-option" for="m_trf"><i class="fas fa-university d-block fs-3 mb-1"></i> Trf</label>
                    </div>
                    <div class="col-4">
                        <input type="radio" class="btn-check radio-metode" name="rm" id="m_qris" value="QRIS" onclick="nm_gantiMetode()">
                        <label class="payment-option" for="m_qris"><i class="fas fa-qrcode d-block fs-3 mb-1"></i> QRIS</label>
                    </div>
                </div>

                <div class="mb-3 text-start">
                    <label class="fw-bold small">Uang Diterima</label>
                    <div class="input-group mb-2">
                        <span class="input-group-text">Rp</span>
                        <input type="number" class="form-control form-control-lg fw-bold text-success" id="inp_modal_bayar" placeholder="0" 
                               onfocus="if(this.value=='0')this.value=''" oninput="nm_hitungKembalian()">
                        <button class="btn btn-outline-secondary" type="button" onclick="nm_uangPas()">Pas</button>
                        <button class="btn btn-outline-danger" type="button" onclick="nm_clearBayar()"><i class="fas fa-times"></i></button>
                    </div>
                </div>

                <div class="d-flex flex-wrap gap-1 mb-3">
                    <button type="button" class="btn btn-sm btn-outline-secondary flex-fill" onclick="nm_quickMoney(50000)">50k</button>
                    <button type="button" class="btn btn-sm btn-outline-secondary flex-fill" onclick="nm_quickMoney(100000)">100k</button>
                    <button type="button" class="btn btn-sm btn-outline-secondary flex-fill" onclick="nm_quickMoney(200000)">200k</button>
                    <button type="button" class="btn btn-sm btn-outline-secondary flex-fill" onclick="nm_quickMoney(500000)">500k</button>
                </div>

                <div class="alert alert-light border d-flex justify-content-between">
                    <span class="fw-bold small">Kembalian:</span>
                    <span class="fw-bold text-primary" id="txt_modal_kembali">Rp 0</span>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-primary fw-bold w-50" id="btn_modal_save" onclick="nm_submitFinal()" disabled>SELESAIKAN</button>
            </div>
        </div>
    </div>
</div>

<script>
// ============================================================
// GLOBAL FUNCTIONS (WINDOW) - FIX ERROR REFERENCE
// ============================================================
window.myCart = [];
window.fmtRp = function(n) { return new Intl.NumberFormat('id-ID').format(n); };

// 1. TAMU
window.nm_pilihTamu = function(id, nama, hp, alamat, jenis) {
    $('#id_non_member').val(id);
    $('#nama').val(nama);
    $('#hp').val(hp);
    $('#alamat').val(alamat);
    $('#jenis').val(jenis);
    bootstrap.Modal.getInstance(document.getElementById('modalCariTamu')).hide();
};

// 2. KERANJANG
window.nm_renderCart = function() {
    let tbody = $('#tabelKeranjang');
    tbody.empty();
    if (window.myCart.length === 0) {
        tbody.html('<tr><td colspan="5" class="text-center py-5 text-muted">Belum ada item dipilih.<br><small>Silakan pilih paket atau produk di atas.</small></td></tr>');
    } else {
        window.myCart.forEach((item, idx) => {
            let badge = item.type === 'Paket' ? '<span class="badge bg-danger me-1">Paket</span>' : '<span class="badge bg-success me-1">Item</span>';
            let trInfo = item.tr ? `<div class="text-muted mt-1" style="font-size:9px"><i class="fas fa-user-tie me-1"></i> ${item.tr}</div>` : '';
            
            let trHtml = `
                <tr>
                    <td>
                        <div class="fw-bold small text-dark">${badge} ${item.nama}</div>
                        ${trInfo}
                    </td>
                    <td class="text-center">
                        <div class="btn-group btn-group-sm">
                            <button type="button" class="btn btn-light border btn-qty-control" onclick="window.nm_updateQty(${idx}, -1)">-</button>
                            <button type="button" class="btn btn-light border fw-bold" disabled style="width:35px;color:#000">${item.qty}</button>
                            <button type="button" class="btn btn-light border btn-qty-control" onclick="window.nm_updateQty(${idx}, 1)">+</button>
                        </div>
                    </td>
                    <td class="text-end small">Rp ${fmtRp(item.harga)}</td>
                    <td class="text-end small fw-bold">Rp ${fmtRp(item.harga * item.qty)}</td>
                    <td class="text-center">
                        <button type="button" class="btn btn-link text-danger btn-sm p-0" onclick="window.nm_delItem(${idx})"><i class="fas fa-trash"></i></button>
                    </td>
                </tr>`;
            tbody.append(trHtml);
        });
    }
    $('#cart_json').val(JSON.stringify(window.myCart));
    $('.input-qty-modal').val(0); 
    window.myCart.forEach(c => { if(c.type === 'Item') $('.modal-qty-' + c.id).val(c.qty); });
    window.nm_calcTotal();
};

window.nm_tambahPaket = function(id, nama, harga, tr) {
    let exist = window.myCart.find(x => x.id == id && x.type == 'Paket');
    if (exist) exist.qty++;
    else window.myCart.push({ id: id, nama: nama, harga: harga, type: 'Paket', tr: tr, qty: 1 });
    window.nm_renderCart();
    Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: 'Paket ditambahkan', showConfirmButton: false, timer: 1000 });
};

window.nm_updateItem = function(id, nama, harga, delta) {
    let idx = window.myCart.findIndex(x => x.id == id && x.type == 'Item');
    if (idx !== -1) {
        window.myCart[idx].qty += delta;
        if (window.myCart[idx].qty <= 0) window.myCart.splice(idx, 1);
    } else if (delta > 0) {
        window.myCart.push({ id: id, nama: nama, harga: harga, type: 'Item', qty: 1 });
    }
    window.nm_renderCart();
};

window.nm_updateQty = function(idx, delta) {
    if (window.myCart[idx]) {
        window.myCart[idx].qty += delta;
        if (window.myCart[idx].qty <= 0) window.myCart.splice(idx, 1);
        window.nm_renderCart();
    }
};

window.nm_delItem = function(idx) { window.myCart.splice(idx, 1); window.nm_renderCart(); };

// 3. CALCULATION
window.nm_calcTotal = function() {
    let subtotal = window.myCart.reduce((acc, item) => acc + (item.harga * item.qty), 0);
    $('#lbl_subtotal').text('Rp ' + window.fmtRp(subtotal));
    let adm = parseFloat($('#inp_admin').val()) || 0;
    let extra = parseFloat($('#inp_extra').val()) || 0;
    let dType = $('#inp_disc_type').val();
    let dVal = parseFloat($('#inp_disc_val').val()) || 0;
    let dNom = (dType === 'persen') ? (subtotal * dVal / 100) : dVal;
    $('#val_disc_nominal').val(dNom);
    let grand = (subtotal + adm + extra) - dNom;
    if(grand < 0) grand = 0;
    $('#lbl_grand_total').text('Rp ' + window.fmtRp(grand));
    $('#val_grand_total').val(grand);
    $('#txt_modal_total').text('Rp ' + window.fmtRp(grand));
};

// 4. PEMBAYARAN
window.nm_hitungKembalian = function() {
    let bayar = parseFloat($('#inp_modal_bayar').val()) || 0;
    let total = parseFloat($('#val_grand_total').val()) || 0;
    let kembali = bayar - total;
    if (kembali >= 0) {
        $('#txt_modal_kembali').text('Rp ' + window.fmtRp(kembali)).removeClass('text-danger').addClass('text-primary');
        $('#btn_modal_save').prop('disabled', false);
    } else {
        $('#txt_modal_kembali').text('Kurang Rp ' + window.fmtRp(Math.abs(kembali))).removeClass('text-primary').addClass('text-danger');
        $('#btn_modal_save').prop('disabled', true);
    }
};

window.nm_uangPas = function() {
    $('#inp_modal_bayar').val($('#val_grand_total').val());
    window.nm_hitungKembalian();
};

window.nm_clearBayar = function() {
    $('#inp_modal_bayar').val('');
    window.nm_hitungKembalian();
};

window.nm_quickMoney = function(amount) {
    let cur = parseFloat($('#inp_modal_bayar').val()) || 0;
    $('#inp_modal_bayar').val(cur + amount);
    window.nm_hitungKembalian();
};

window.nm_gantiMetode = function() {
    let metode = $('input[name="rm"]:checked').val();
    if(metode !== 'Cash') window.nm_uangPas();
    else window.nm_clearBayar();
};

window.nm_submitFinal = function() {
    let bayar = parseFloat($('#inp_modal_bayar').val());
    let total = parseFloat($('#val_grand_total').val());
    let metode = $('input[name="rm"]:checked').val();
    $('#val_uang_bayar').val(bayar);
    $('#val_uang_kembali').val(bayar - total);
    $('#val_metode').val(metode);
    document.getElementById('btnSubmitReal').click();
};

// 5. DOC READY
function nm_bukaModalPaket() { new bootstrap.Modal(document.getElementById('modalListPaket')).show(); }
function nm_bukaModalItem() { new bootstrap.Modal(document.getElementById('modalListItem')).show(); }
function nm_bukaModalTamu() { new bootstrap.Modal(document.getElementById('modalCariTamu')).show(); }

function nm_bukaModalBayar() {
    if(window.myCart.length === 0) { Swal.fire('Oops', 'Keranjang belanja kosong!', 'warning'); return; }
    if(!$('#nama').val()) { Swal.fire('Oops', 'Nama tamu harus diisi!', 'warning'); return; }
    window.nm_calcTotal();
    window.nm_clearBayar();
    $('#m_cash').prop('checked', true);
    new bootstrap.Modal(document.getElementById('modalPayment')).show();
}

$(function() {
    // =========================================================
    // FITUR INFINITE SCROLL & SEARCH SELURUH DATABASE
    // =========================================================
    let currentTamuQuery = '';
    let currentRenderCount = 0;
    const renderChunk = 30; // Muat 30 nama saat pertama kali dan saat discroll ke bawah
    let filteredTamu = [];

    // Keamanan untuk menghindari format aneh
    const escapeHTML = (str) => {
        if (!str) return '';
        return str.toString().replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;").replace(/"/g, "&quot;").replace(/'/g, "&#039;");
    };

    function initTamuList(query = '') {
        currentTamuQuery = query.toLowerCase();
        currentRenderCount = 0;
        
        // Cek database di memory JS
        if (currentTamuQuery) {
            filteredTamu = dbTamuAll.filter(t => 
                (t.nama && t.nama.toLowerCase().includes(currentTamuQuery)) || 
                (t.no_hp && t.no_hp.includes(currentTamuQuery))
            );
        } else {
            filteredTamu = dbTamuAll;
        }
        
        $('#listTamuResult').empty();
        loadMoreTamu(); // Load rentetan pertama
    }

    function loadMoreTamu() {
        const listContainer = $('#listTamuResult');
        const toRender = filteredTamu.slice(currentRenderCount, currentRenderCount + renderChunk);
        
        if (currentRenderCount === 0 && toRender.length === 0) {
            listContainer.append('<div class="p-4 text-center text-muted">Tidak ada data ditemukan.</div>');
            return;
        }
        
        let html = '';
        toRender.forEach(r => {
            html += `<button type="button" class="list-group-item list-group-item-action item-tamu-db"
                        data-id="${escapeHTML(r.id)}"
                        data-nama="${escapeHTML(r.nama)}"
                        data-hp="${escapeHTML(r.no_hp)}"
                        data-alamat="${escapeHTML(r.alamat)}"
                        data-jenis="${escapeHTML(r.jenis || 'Umum')}">
                        <div class="fw-bold">${escapeHTML(r.nama)}</div>
                        <small class="text-muted"><i class="fas fa-phone me-1"></i> ${escapeHTML(r.no_hp) || '-'} | ${escapeHTML(r.jenis) || 'Umum'}</small>
                    </button>`;
        });
        
        listContainer.append(html);
        currentRenderCount += toRender.length;
    }

    // Panggil saat halaman diload
    if(typeof dbTamuAll !== 'undefined'){ initTamuList(''); }

    // Jika diketik akan memfilter ulang SELURUH data database yg di JS
    $('#searchTamu').on('input', function() {
        initTamuList($(this).val());
    });

    // Event Infinite Scroll (Ketika digulir ke ujung bawah box)
    $('#listTamuResult').on('scroll', function() {
        if ($(this).scrollTop() + $(this).innerHeight() >= this.scrollHeight - 10) {
            if (currentRenderCount < filteredTamu.length) {
                loadMoreTamu(); // Tambah porsi selanjutnya
            }
        }
    });

    // Ketika salah satu item list di-klik
    $('#listTamuResult').on('click', '.item-tamu-db', function() {
        let id = $(this).attr('data-id');
        let nama = $(this).attr('data-nama');
        let hp = $(this).attr('data-hp');
        let alamat = $(this).attr('data-alamat');
        let jenis = $(this).attr('data-jenis');
        window.nm_pilihTamu(id, nama, hp, alamat, jenis);
    });
    // =========================================================
    
    // Reset ID Non Member Jika Kolom Diketik Manual
    $('#nama').on('input', function() { $('#id_non_member').val(''); });
    
    // Hitung Input
    $('.hitung-trigger').on('input change', function() { window.nm_calcTotal(); });
    // Auto Clear 0
    $('.hitung-trigger, #inp_modal_bayar').on('focus', function() { if($(this).val()=='0') $(this).val(''); });
    $('.hitung-trigger').on('blur', function() { if($(this).val()=='') $(this).val('0'); window.nm_calcTotal(); });
});
</script>