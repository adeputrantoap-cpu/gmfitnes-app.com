<?php
// =============================================================================
// HALAMAN PEMBELIAN (FIXED & CLEAN)
// =============================================================================

if (!isset($conn)) { include "../config/koneksi.php"; }

$role_login  = $_SESSION['role'] ?? 'Member';
$my_username = $_SESSION['username'] ?? '';

// --- 1. AMBIL DATA GROUP PAKET (PENTING: Agar tidak error di modal katalog) ---
$groups_data = [];
$q_grp = mysqli_query($conn, "SELECT * FROM master_paket_group ORDER BY urutan ASC");
if ($q_grp) {
    while($g = mysqli_fetch_assoc($q_grp)) { 
        $groups_data[] = $g; 
    }
}

// --- 2. AMBIL KONFIGURASI TRANSAKSI ---
$q_set_trx = mysqli_query($conn, "SELECT * FROM setting_transaksi LIMIT 1");
$cfg = mysqli_fetch_assoc($q_set_trx);

if (!$cfg) {
    $cfg = [
        'biaya_admin_new_member' => 0, 
        'biaya_tambahan_self_service' => 0, 
        'diskon_self_service' => 0, 
        'tipe_diskon' => 'nominal', 
        'aktifkan_otomatis' => 0
    ];
}
// Kirim Config ke JS (Variabel ini akan dipakai di pembelian_scripts.php)
$js_config = json_encode($cfg);

// --- 3. REFERRAL DEFAULT (ADMIN) ---
$default_referral_id = ""; 
if ($role_login !== 'Member') {
    $q_my_profile = mysqli_query($conn, "SELECT id FROM users WHERE username = '$my_username'");
    if ($q_my_profile && mysqli_num_rows($q_my_profile) > 0) {
        $d_my_profile = mysqli_fetch_assoc($q_my_profile);
        $default_referral_id = $d_my_profile['id'];
    }
}

// Data Setting Apps
$q_setting = mysqli_query($conn, "SELECT * FROM setting_apps WHERE id = 1");
$d_setting = mysqli_fetch_assoc($q_setting);

include "parts/pembelian_styles.php";
?>

<div class="container-fluid py-4">
    
    <?php if($role_login != 'Member'): ?>
    <div class="d-flex justify-content-end mb-3">
        <button type="button" class="btn btn-dark btn-sm shadow-sm" data-bs-toggle="modal" data-bs-target="#modalConfigBiaya">
            <i class="fas fa-cogs me-1"></i> Konfigurasi Biaya Otomatis
        </button>
    </div>
    <?php endif; ?>

    <form action="proses_pembelian.php" method="POST" id="formBeli">
        <input type="hidden" name="metode_pembayaran" id="input_metode_pembayaran" value="Cash">

        <div class="row">
            <div class="col-lg-8">
                
                <div class="card border-0 shadow-sm rounded-4 mb-3">
                    <div class="card-body">
                        <label class="fw-bold mb-2 small text-muted text-uppercase">1. Pilih Member</label>
                        <select name="member_id" id="select_member" class="form-select select2" required onchange="cekStatusMember()">
                            <?php if($role_login != 'Member'): ?>
                                <option value="" data-expired="false">-- Cari Member --</option>
                                <?php
                                $m_sql = mysqli_query($conn, "SELECT member_id, nama, tgl_expired FROM members ORDER BY nama ASC");
                                while($m = mysqli_fetch_assoc($m_sql)) {
                                    $is_new = (empty($m['tgl_expired']) || $m['tgl_expired'] == '0000-00-00') ? 'true' : 'false';
                                    echo "<option value='".$m['member_id']."' data-expired='$is_new'>".$m['member_id']." - ".$m['nama']."</option>";
                                }
                                ?>
                            <?php else: ?>
                                <?php 
                                    $my_id = $_SESSION['member_id'];
                                    $qm = mysqli_query($conn, "SELECT tgl_expired FROM members WHERE member_id='$my_id'");
                                    $m_me = mysqli_fetch_assoc($qm);
                                    $is_new_me = (empty($m_me['tgl_expired']) || $m_me['tgl_expired'] == '0000-00-00') ? 'true' : 'false';
                                ?>
                                <option value="<?= $_SESSION['member_id'] ?>" data-expired="<?= $is_new_me ?>" selected>
                                    <?= $_SESSION['nama_lengkap'] ?> (Saya)
                                </option>
                            <?php endif; ?>
                        </select>
                    </div>
                </div>

                <div class="card border-0 shadow-sm rounded-4 mb-4">
                    <div class="card-header bg-white border-0 pt-3 d-flex justify-content-between align-items-center">
                        <h6 class="mb-0 fw-bold text-uppercase small text-muted">2. Item & Paket Terpilih</h6>
                        <div class="btn-group">
                            <button type="button" class="btn btn-outline-primary btn-sm fw-bold" data-bs-toggle="modal" data-bs-target="#modalKatalogPaket">
                                <i class="fas fa-plus-circle me-1"></i> Paket
                            </button>
                            <button type="button" class="btn btn-outline-success btn-sm fw-bold" data-bs-toggle="modal" data-bs-target="#modalKatalogItem">
                                <i class="fas fa-plus-circle me-1"></i> Produk
                            </button>
                        </div>
                    </div>
                    <div class="card-body">
                        <div id="keranjang_kosong" class="text-center py-5">
                            <i class="fas fa-shopping-basket fa-3x text-light mb-3"></i>
                            <p class="text-muted">Belum ada pilihan. Klik tombol di atas untuk menambah.</p>
                        </div>
                        <div id="list_keranjang" class="list-group list-group-flush"></div>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card border-0 shadow-sm rounded-4 sticky-top" style="top: 20px;">
                    <div class="card-body">
                        <h5 class="fw-bold mb-3 border-bottom pb-2">Ringkasan Pembayaran</h5>
                        
                        <div class="mb-3">
                            <label class="small fw-bold">Tgl Mulai & Estimasi Selesai</label>
                            <div class="input-group input-group-sm mb-2">
                                <span class="input-group-text">Mulai</span>
                                <input type="date" name="tgl_mulai" id="input_tgl_mulai" class="form-control" value="<?= date('Y-m-d') ?>" onchange="hitungOtomatis()">
                            </div>
                            <div class="input-group input-group-sm">
                                <span class="input-group-text">Selesai</span>
                                <input type="text" id="display_tgl_selesai" class="form-control bg-light" readonly placeholder="-">
                                <input type="hidden" name="tgl_selesai" id="input_tgl_selesai">
                            </div>
                        </div>

                        <div id="info_sesi_akumulasi" class="mb-3 d-none">
                            <div class="card bg-info-subtle border-0">
                                <div class="card-body p-2 small text-info">
                                    <i class="fas fa-info-circle me-1"></i> <span id="text_akumulasi"></span>
                                </div>
                            </div>
                        </div>

                        <input type="hidden" id="val_mem"> <input type="hidden" id="val_pt"> <input type="hidden" id="val_kelas">
                        <span id="ico_mem"></span> <span id="ico_pt"></span> <span id="ico_kelas"></span>

                        <?php 
                            // 1. Cek Role
                            $is_member = ($role_login == 'Member');
                            
                            // 2. Cek Status Expired Member (Hanya jika Member Login)
                            $is_new_member_php = false;
                            if ($is_member) {
                                $id_me = $_SESSION['member_id'];
                                // Query cepat untuk cek expired
                                $q_cek = mysqli_query($conn, "SELECT tgl_expired FROM members WHERE member_id='$id_me'");
                                $d_cek = mysqli_fetch_assoc($q_cek);
                                $exp_date = $d_cek['tgl_expired'];
                                
                                // Anggap member baru jika expired kosong atau 0000-00-00
                                if (empty($exp_date) || $exp_date == '0000-00-00') {
                                    $is_new_member_php = true;
                                }
                            }

                            // 3. Atribut Readonly & Style
                            $attr_ro   = $is_member ? 'readonly' : '';
                            $cls_input = $is_member ? 'form-control bg-light' : 'form-control';
                            $style_sel = $is_member ? 'pointer-events: none; background-color: #e9ecef;' : '';

                            // 4. NILAI DEFAULT
                            // Biaya Admin: Hanya jika Member DAN Statusnya Baru (Expired Kosong)
                            $val_admin = ($is_member && $is_new_member_php) ? ($cfg['biaya_admin_new_member'] ?? 0) : 0;
                            
                            // Biaya Tambahan & Diskon: Selalu kena jika Member (Self Service)
                            $val_tambahan = $is_member ? ($cfg['biaya_tambahan_self_service'] ?? 0) : 0;
                            $val_diskon = $is_member ? ($cfg['diskon_self_service'] ?? 0) : 0;
                            $val_tipe_diskon = $is_member ? ($cfg['tipe_diskon'] ?? 'nominal') : 'nominal';
                        ?>

                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <label class="small fw-bold">Biaya Admin</label>
                                <input type="number" name="biaya_admin" id="input_admin" class="<?= $cls_input ?>" 
                                    value="<?= $val_admin ?>" oninput="hitungOtomatis()" <?= $attr_ro ?>
                                    onfocus="if(this.value=='0') this.value=''" 
                                    onblur="if(this.value=='') this.value='0'">
                            </div>
                            <div class="col-6">
                                <label class="small fw-bold">Tambahan</label>
                                <input type="number" name="biaya_tambahan" id="input_tambahan" class="<?= $cls_input ?>" 
                                    value="<?= $val_tambahan ?>" oninput="hitungOtomatis()" <?= $attr_ro ?>
                                    onfocus="if(this.value=='0') this.value=''" 
                                    onblur="if(this.value=='') this.value='0'">
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="small fw-bold">Diskon</label>
                            <div class="input-group input-group-sm">
                                <input type="number" name="diskon_value" id="input_diskon" class="<?= $cls_input ?>" 
                                    value="<?= $val_diskon ?>" oninput="hitungOtomatis()" <?= $attr_ro ?>
                                    onfocus="if(this.value=='0') this.value=''" 
                                    onblur="if(this.value=='') this.value='0'">
                                
                                <select name="diskon_tipe" id="tipe_diskon" class="form-select" style="max-width: 65px; <?= $style_sel ?>" onchange="hitungOtomatis()">
                                    <option value="nominal" <?= $val_tipe_diskon == 'nominal' ? 'selected' : '' ?>>Rp</option>
                                    <option value="persen" <?= $val_tipe_diskon == 'persen' ? 'selected' : '' ?>>%</option>
                                </select>
                            </div>
                            <input type="hidden" name="diskon" id="hidden_diskon_final" value="0">
                        </div>
                        
                        <div class="mb-3">
                            <label class="small fw-bold text-muted">Referral (Opsional)</label>
                            <select name="referral_beli" id="select_referral" class="form-select select2">
                                <option value="">-- Tanpa Referral --</option>
                                <?php
                                // Ambil semua user (Admin/Karyawan/Trainer) untuk dijadikan referral
                                $q_ref = mysqli_query($conn, "SELECT id, nama_lengkap FROM users ORDER BY nama_lengkap ASC");
                                while($ref = mysqli_fetch_assoc($q_ref)) {
                                    // Jika Admin/Karyawan login, otomatis pilih namanya sendiri
                                    $selected = ($ref['id'] == $default_referral_id) ? 'selected' : '';
                                    echo "<option value='".$ref['id']."' $selected>".$ref['nama_lengkap']."</option>";
                                }
                                ?>
                            </select>
                            <div class="form-text" style="font-size: 10px;">Kosongkan jika tidak ada referral.</div>
                        </div>

                        <div class="p-3 bg-primary text-white text-center rounded-3 mb-3 shadow-sm">
                            <span class="small opacity-75">Total Bayar</span>
                            <h3 class="fw-bold mb-0" id="total_bayar_display">Rp 0</h3>
                        </div>
                        <button type="button" onclick="tampilkanModalBayar()" class="btn btn-success w-100 py-3 fw-bold shadow">PROSES PEMBAYARAN</button>
                    </div>
                </div>
            </div>
        </div>

        <?php 
        // INCLUDE PARTS LAINNYA
        // PENTING: Semua logika JS ada di dalam pembelian_scripts.php
        // JANGAN menambahkan tag <script> lagi di file ini.
        
        include "parts/pembelian_modals_katalog.php"; 
        include "parts/pembelian_modals.php"; 
        include "parts/pembelian_scripts.php"; 
        ?>
    </form>
</div>

<div class="modal fade" id="modalConfigBiaya" tabindex="-1">
    <div class="modal-dialog modal-sm">
        <div class="modal-content">
            <div class="modal-header bg-dark text-white py-2">
                <h6 class="modal-title small">Setting Biaya Otomatis</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form action="proses_simpan_setting.php" method="POST">
                <div class="modal-body bg-light">
                    <div class="form-check form-switch mb-3">
                        <input class="form-check-input" type="checkbox" name="aktifkan" value="1" <?= $cfg['aktifkan_otomatis'] ? 'checked' : '' ?>>
                        <label class="form-check-label small fw-bold">Aktifkan Otomatis</label>
                    </div>
                    
                    <div class="mb-2">
                        <label class="small text-muted">Biaya Admin (Member Baru)</label>
                        <input type="number" name="biaya_admin" class="form-control form-control-sm" value="<?= $cfg['biaya_admin_new_member'] ?>">
                        <div class="form-text" style="font-size:9px">Dikenakan jika tgl_expired kosong.</div>
                    </div>

                    <div class="mb-2">
                        <label class="small text-muted">Biaya Tambahan (Layanan)</label>
                        <input type="number" name="biaya_tambahan" class="form-control form-control-sm" value="<?= $cfg['biaya_tambahan_self_service'] ?>">
                    </div>

                    <div class="mb-2">
                        <label class="small text-muted">Diskon Self Service</label>
                        <div class="input-group input-group-sm">
                            <input type="number" name="diskon_val" class="form-control" value="<?= $cfg['diskon_self_service'] ?>">
                            <select name="diskon_tipe" class="form-select" style="max-width:70px">
                                <option value="nominal" <?= $cfg['tipe_diskon']=='nominal'?'selected':'' ?>>Rp</option>
                                <option value="persen" <?= $cfg['tipe_diskon']=='persen'?'selected':'' ?>>%</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer p-1">
                    <button type="submit" class="btn btn-primary btn-sm w-100">Simpan Setting</button>
                </div>
            </form>
        </div>
    </div>
</div>