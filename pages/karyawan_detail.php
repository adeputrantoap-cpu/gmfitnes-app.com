<?php
// 1. Proteksi & Koneksi
if (!isset($conn)) include "config/koneksi.php";

// Cek Login
if (!isset($_SESSION['role']) || $_SESSION['role'] == 'Member') {
    echo "<script>window.location='index.php?page=dashboard';</script>"; exit;
}

// 2. Deteksi ID Target
$target_id = 0;
if (isset($_GET['id']) && !empty($_GET['id'])) {
    $target_id = mysqli_real_escape_string($conn, $_GET['id']);
} else {
    if(isset($_SESSION['user_id'])) { $target_id = $_SESSION['user_id']; }
    elseif(isset($_SESSION['id_user'])) { $target_id = $_SESSION['id_user']; }
    elseif(isset($_SESSION['id'])) { $target_id = $_SESSION['id']; }
}

// 3. Ambil Data Karyawan (User)
$q_user = mysqli_query($conn, "SELECT u.*, mj.nama_jabatan, mj.gaji_pokok, mj.tunjangan 
                               FROM users u 
                               LEFT JOIN master_jabatan mj ON u.id_jabatan = mj.id 
                               WHERE u.id = '$target_id'");
$d = mysqli_fetch_assoc($q_user);

if (!$d) {
    echo "<div class='container mt-5'><div class='alert alert-danger'>Data Tidak Ditemukan!</div></div>";
    exit;
}

// --- LOGIKA STATUS KERJA ---
$status_kerja = $d['status_kerja'] ?? 'Training'; // Default ke Training jika kosong

// Tentukan warna badge & icon berdasarkan status di database
switch ($status_kerja) {
    case 'Karyawan Tetap':
        $badge_color = "bg-success";
        $text_color  = "text-success";
        $icon_status = "fa-check-circle";
        break;
    case 'Kontrak':
        $badge_color = "bg-warning text-dark";
        $text_color  = "text-warning";
        $icon_status = "fa-clock";
        break;
    case 'Training':
        $badge_color = "bg-info text-dark";
        $text_color  = "text-info";
        $icon_status = "fa-book-reader";
        break;
    default:
        $badge_color = "bg-secondary";
        $text_color  = "text-secondary";
        $icon_status = "fa-user";
        break;
}

// 4. Helper Foto & Tanggal
$foto_path = 'assets/img/users/' . $d['foto'];
if (empty($d['foto']) || !file_exists($foto_path)) { $foto_path = 'assets/img/default.png'; }
$foto_url = $foto_path . "?v=" . time(); 

function formatTanggal($tgl) {
    return (!empty($tgl) && $tgl != '0000-00-00 00:00:00') ? date('d M Y', strtotime($tgl)) : '-';
}

// Data Helper
$sess_role = $_SESSION['role'] ?? '';
$sess_id   = $_SESSION['user_id'] ?? $_SESSION['id'] ?? 0;
$karyawan_id_code = $d['karyawan_id'] ?? '-'; 

// 5. Hak Akses Finance
$is_super_admin  = ($sess_role === 'Super Admin');
$is_owner        = ($sess_id == $target_id);
$can_see_finance = ($is_super_admin || $is_owner);


// =============================================================================
// LOGIKA PENGHITUNGAN POIN REWARD (SEMUA KARYAWAN)
// =============================================================================
$bulan_filter = date('m');
$tahun_filter = date('Y');

// Ambil Config Poin
$q_set = mysqli_query($conn, "SELECT poin_daftar, poin_sesi FROM setting_apps WHERE id = 1");
$d_set = mysqli_fetch_assoc($q_set);
$cfg_poin_daftar = $d_set['poin_daftar'] ?? 10;
$cfg_poin_sesi   = $d_set['poin_sesi'] ?? 0.25; 

// --- HITUNG SKOR KINERJA BULAN INI ---

// 1. Kehadiran
$jml_hadir = 0;
if (!empty($d['karyawan_id'])) {
    $q_hadir = mysqli_query($conn, "SELECT COUNT(DISTINCT DATE(jam_masuk)) as total FROM kehadiran WHERE uid_kartu = '{$d['karyawan_id']}' AND MONTH(jam_masuk) = '$bulan_filter' AND YEAR(jam_masuk) = '$tahun_filter'");
    $d_hadir = mysqli_fetch_assoc($q_hadir);
    $jml_hadir = $d_hadir['total'] ?? 0;
}
$poin_hadir = $jml_hadir * 1; 

// 2. Referral Pendaftaran
$q_reg = mysqli_query($conn, "SELECT COUNT(*) as total FROM members WHERE referral_daftar = '$target_id' AND MONTH(tgl_daftar) = '$bulan_filter' AND YEAR(tgl_daftar) = '$tahun_filter'");
$d_reg = mysqli_fetch_assoc($q_reg);
$jml_referral_daftar = $d_reg['total'] ?? 0;
$poin_referral_daftar = $jml_referral_daftar * $cfg_poin_daftar;

// 3. Referral Pembelian
$q_buy = mysqli_query($conn, "SELECT SUM(mp.poin_referral) as total_poin_beli, COUNT(*) as jum_transaksi
                              FROM transaksi t JOIN master_paket mp ON t.paket_id = mp.id
                              WHERE t.referral_beli = '$target_id' AND MONTH(t.tgl_bayar) = '$bulan_filter' AND YEAR(t.tgl_bayar) = '$tahun_filter'");
$d_buy = mysqli_fetch_assoc($q_buy);
$jml_referral_beli = $d_buy['jum_transaksi'] ?? 0;
$poin_referral_beli = $d_buy['total_poin_beli'] ?? 0;

// 4. Sesi Melatih (SEMUA ROLE BISA MELATIH)
$jml_sesi_real = 0;
$total_poin_sesi = 0;

// Logika: Cek training_log, baik Trainer maupun Staff biasa bisa tercatat disana
$id_query = $d['karyawan_id']; 
if(!empty($id_query)){
    $q_latih = mysqli_query($conn, "SELECT SUM(jml_sesi) as total_sesi FROM training_log WHERE trainer_id = '$id_query' AND MONTH(created_at) = '$bulan_filter' AND YEAR(created_at) = '$tahun_filter'");
    if($q_latih) {
        $d_latih = mysqli_fetch_assoc($q_latih);
        $jml_sesi_real = floatval($d_latih['total_sesi'] ?? 0); 
    }
}

// Fallback by User ID (Jaga-jaga)
if($jml_sesi_real == 0){
    $q_latih_fb = mysqli_query($conn, "SELECT SUM(jml_sesi) as total_sesi FROM training_log WHERE trainer_id = '$target_id' AND MONTH(created_at) = '$bulan_filter' AND YEAR(created_at) = '$tahun_filter'");
    if($q_latih_fb) {
        $d_latih_fb = mysqli_fetch_assoc($q_latih_fb);
        $jml_sesi_real += floatval($d_latih_fb['total_sesi'] ?? 0);
    }
}
$total_poin_sesi = $jml_sesi_real * $cfg_poin_sesi;

// TOTAL POIN REWARD (Kinerja)
$TOTAL_POIN_REWARD = $poin_hadir + $poin_referral_daftar + $poin_referral_beli + $total_poin_sesi;


// =============================================================================
// LOGIKA FINANCE
// =============================================================================
$gaji_pokok = $d['gaji_pokok'] ?? 0;
$tunjangan  = $d['tunjangan'] ?? 0;
$total_bonus_bulan_ini = 0;
$total_komisi_bulan_ini = 0;
$total_reward_diklaim = 0;

if ($can_see_finance) {
    // 1. Bonus
    $q_bonus = mysqli_query($conn, "SELECT SUM(nominal) as total FROM bonus_karyawan WHERE user_id='$target_id' AND MONTH(created_at)='$bulan_filter' AND YEAR(created_at)='$tahun_filter'");
    $d_bonus = mysqli_fetch_assoc($q_bonus);
    $total_bonus_bulan_ini = $d_bonus['total'] ?? 0;

    // 2. Reward Diklaim
    $q_rew_claim = mysqli_query($conn, "SELECT SUM(nominal) as total FROM reward_klaim WHERE user_id='$target_id' AND status='Approved'");
    $d_rew_claim = mysqli_fetch_assoc($q_rew_claim);
    $total_reward_diklaim = $d_rew_claim['total'] ?? 0;

    // 3. Komisi Melatih (SEMUA ROLE BISA DAPAT KOMISI JIKA MELATIH)
    // Ambil Persentase Komisi dari setting
    $q_set_gaji = mysqli_query($conn, "SELECT persen_komisi_pt FROM setting_gaji LIMIT 1");
    $d_set_gaji = mysqli_fetch_assoc($q_set_gaji);
    $persen_pt = $d_set_gaji['persen_komisi_pt'] ?? 80;

    $q_kom = mysqli_query($conn, "SELECT total_bayar, base_komisi, trainer_pt_id, trainer_kelas_id 
                                  FROM transaksi 
                                  WHERE (FIND_IN_SET('$target_id', trainer_pt_id) OR FIND_IN_SET('$target_id', trainer_kelas_id))
                                  AND MONTH(tgl_bayar) = '$bulan_filter' AND YEAR(tgl_bayar) = '$tahun_filter'");
    
    while($rk = mysqli_fetch_assoc($q_kom)){
        $trainers = [];
        if($rk['trainer_pt_id']) $trainers = array_merge($trainers, explode(',', $rk['trainer_pt_id']));
        if($rk['trainer_kelas_id']) $trainers = array_merge($trainers, explode(',', $rk['trainer_kelas_id']));
        $trainers = array_filter($trainers);
        $jml_trainer = count($trainers);
        
        if($jml_trainer > 0) {
            $nilai_dasar = ($rk['base_komisi'] > 0) ? $rk['base_komisi'] : $rk['total_bayar'];
            $total_trx_komisi = $nilai_dasar * ($persen_pt / 100);
            $total_komisi_bulan_ini += ($total_trx_komisi / $jml_trainer);
        }
    }

    // 4. THP
    $take_home_pay = $gaji_pokok + $tunjangan + $total_bonus_bulan_ini + $total_komisi_bulan_ini;
}
?>

<div class="container-fluid">
    <div class="mb-3">
        <?php if($is_owner): ?>
            <a href="index.php?page=dashboard" class="btn btn-light border shadow-sm btn-sm fw-bold text-secondary">
                <i class="fas fa-home me-2"></i>Dashboard
            </a>
        <?php else: ?>
            <a href="index.php?page=karyawan" class="btn btn-light border shadow-sm btn-sm fw-bold text-secondary">
                <i class="fas fa-arrow-left me-2"></i>Kembali ke Data Karyawan
            </a>
        <?php endif; ?>
    </div>

    <div class="row g-4 align-items-start">
        
        <div class="col-lg-4" style="position: -webkit-sticky; position: sticky; top: 20px; z-index: 100;">
            <div class="card border-0 shadow-sm rounded-4 h-100 position-relative overflow-hidden">
                <div class="position-absolute top-0 start-0 w-100" style="height: 120px; background: linear-gradient(135deg, #0d6efd 0%, #0043a8 100%);"></div>
                
                <div class="card-body text-center pt-5 pb-4 position-relative">
                    <div class="position-relative d-inline-block mb-3 mt-3">
                        <img src="<?= $foto_url ?>" class="rounded-circle shadow border border-4 border-white bg-white" style="width: 140px; height: 140px; object-fit: cover;">
                        <span class="position-absolute bottom-0 end-0 p-3 border border-4 border-white rounded-circle bg-success" title="Status Aktif"></span>
                    </div>

                    <h4 class="fw-bold text-dark mb-0"><?= htmlspecialchars($d['nama_lengkap']) ?></h4>
                    <p class="text-muted small mb-3 badge bg-light text-dark border mt-1 px-3"><?= $d['role'] ?></p>

                    <div class="d-grid gap-2 px-2 mt-4">
                        <?php 
                        $no_hp = $d['no_whatsapp'] ?? ''; 
                        if(!empty($no_hp)):
                            $hp_clean = preg_replace('/[^0-9]/', '', $no_hp);
                            if(substr($hp_clean, 0, 1) == '0') $hp_clean = '62'.substr($hp_clean, 1);
                        ?>
                            <a href="https://wa.me/<?= $hp_clean ?>" target="_blank" class="btn btn-success btn-sm fw-bold">
                                <i class="fab fa-whatsapp me-2"></i>Hubungi WhatsApp
                            </a>
                        <?php endif; ?>
                        
                        <?php if($is_super_admin || $is_owner): ?>
                        <div class="row g-2">
                            <div class="col-6">
                                <a href="index.php?page=karyawan_edit&id=<?= $d['id'] ?>" class="btn btn-outline-secondary btn-sm w-100 fw-bold"><i class="fas fa-edit me-1"></i> Edit</a>
                            </div>
                            <?php if($is_super_admin && !$is_owner): ?>
                            <div class="col-6">
                                <a href="#" class="btn btn-outline-danger btn-sm w-100 fw-bold disabled"><i class="fas fa-trash me-1"></i> Hapus</a>
                            </div>
                            <?php endif; ?>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="card-footer bg-white border-top-0 pb-4 px-4">
                    <ul class="list-group list-group-flush small text-start">
                        <li class="list-group-item d-flex justify-content-between px-0"><span class="text-muted">ID Karyawan</span><span class="fw-bold text-dark"><?= $karyawan_id_code ?></span></li>
                        <li class="list-group-item d-flex justify-content-between px-0"><span class="text-muted">Jabatan</span><span class="fw-bold text-dark"><?= $d['nama_jabatan'] ?? '-' ?></span></li>
                        <li class="list-group-item d-flex justify-content-between px-0">
                            <span class="text-muted">Status Kerja</span>
                            <span class="fw-bold <?= $text_color ?>"><?= $status_kerja ?></span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between px-0"><span class="text-muted">Bergabung</span><span class="fw-bold text-dark"><?= formatTanggal($d['created_at']) ?></span></li>
                    </ul>
                </div>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="card border-0 shadow-sm rounded-4" style="min-height: 550px;">
                <div class="card-header bg-white border-bottom-0 pt-4 px-4">
                    <ul class="nav nav-pills nav-fill gap-2 p-1 bg-light rounded">
                        <li class="nav-item">
                            <a class="nav-link active fw-bold small" onclick="switchTab('kinerja')" id="btn-kinerja" style="cursor:pointer;">
                                <i class="fas fa-chart-line me-2"></i>Kinerja
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link fw-bold small" onclick="switchTab('finance')" id="btn-finance" style="cursor:pointer;">
                                <i class="fas fa-wallet me-2"></i>Finance
                            </a>
                        </li>
                    </ul>
                </div>

                <div class="card-body px-4 pb-4">
                    
                    <div id="panel-kinerja" class="tab-panel-custom">
                        <h6 class="fw-bold text-dark mb-3 border-bottom pb-2">Performa Bulan Ini (<?= date('M Y') ?>)</h6>
                        
                        <div class="row g-3 mb-4">
                            <div class="col-md-6">
                                <div class="p-4 border rounded-4 bg-warning bg-opacity-10 h-100 text-center d-flex flex-column justify-content-center">
                                    <h6 class="text-uppercase small text-muted fw-bold mb-1">TOTAL POIN REWARD</h6>
                                    <h1 class="text-warning fw-bold mb-0" style="font-size: 3.5rem;"><?= number_format($TOTAL_POIN_REWARD, 2) ?></h1>
                                    <small class="text-dark fst-italic mt-2">Employee of The Month Score</small>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="row g-2 h-100">
                                    
                                    <div class="col-6">
                                        <div class="p-2 border rounded bg-light text-center h-100 d-flex flex-column justify-content-center">
                                            <small class="text-muted fw-bold mb-1" style="font-size:11px">Sesi Latihan</small>
                                            <h4 class="fw-bold mb-0 text-warning"><?= number_format($jml_sesi_real) ?></h4>
                                            <span class="text-warning fw-bold mt-1" style="font-size:10px">(<?= number_format($total_poin_sesi, 2) ?> Poin)</span>
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <div class="p-2 border rounded bg-light text-center h-100 d-flex flex-column justify-content-center">
                                            <small class="text-muted fw-bold mb-1" style="font-size:11px">Kehadiran</small>
                                            <h4 class="fw-bold mb-0 text-primary"><?= number_format($jml_hadir) ?></h4>
                                            <span class="text-primary fw-bold mt-1" style="font-size:10px">(<?= number_format($poin_hadir, 2) ?> Poin)</span>
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <div class="p-2 border rounded bg-light text-center h-100 d-flex flex-column justify-content-center">
                                            <small class="text-muted fw-bold mb-1" style="font-size:11px">Ref. Daftar</small>
                                            <h4 class="fw-bold mb-0 text-success"><?= number_format($jml_referral_daftar) ?></h4>
                                            <span class="text-success fw-bold mt-1" style="font-size:10px">(<?= number_format($poin_referral_daftar, 2) ?> Poin)</span>
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <div class="p-2 border rounded bg-light text-center h-100 d-flex flex-column justify-content-center">
                                            <small class="text-muted fw-bold mb-1" style="font-size:11px">Ref. Paket</small>
                                            <h4 class="fw-bold mb-0 text-info"><?= number_format($jml_referral_beli) ?></h4>
                                            <span class="text-info fw-bold mt-1" style="font-size:10px">(<?= number_format($poin_referral_beli, 2) ?> Poin)</span>
                                        </div>
                                    </div>

                                </div>
                            </div>
                        </div>

                        <h6 class="fw-bold text-dark mb-3 border-bottom pb-2">10 Riwayat Kehadiran Terakhir</h6>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle small">
                                <thead class="bg-light"><tr><th>Tanggal</th><th>Jam Masuk</th><th>Jam Pulang</th></tr></thead>
                                <tbody>
                                    <?php
                                    if(!empty($d['karyawan_id'])){
                                        $q_absen = mysqli_query($conn, "SELECT * FROM kehadiran WHERE uid_kartu='{$d['karyawan_id']}' ORDER BY jam_masuk DESC LIMIT 10");
                                        if($q_absen && mysqli_num_rows($q_absen) > 0){
                                            while($a = mysqli_fetch_assoc($q_absen)){
                                                $pulang = ($a['jam_keluar'] != '0000-00-00 00:00:00' && !empty($a['jam_keluar'])) ? date('H:i', strtotime($a['jam_keluar'])) : '-';
                                                echo "<tr>
                                                    <td>".date('d M Y', strtotime($a['jam_masuk']))."</td>
                                                    <td><span class='badge bg-success'>".date('H:i', strtotime($a['jam_masuk']))."</span></td>
                                                    <td><span class='badge bg-secondary'>$pulang</span></td>
                                                </tr>";
                                            }
                                        } else { echo "<tr><td colspan='3' class='text-center text-muted py-3'>Belum ada data absensi.</td></tr>"; }
                                    } else {
                                        echo "<tr><td colspan='3' class='text-center text-muted py-3'>Kartu/ID Karyawan belum diset.</td></tr>";
                                    }
                                    ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div id="panel-finance" class="tab-panel-custom" style="display: none;">
                        <?php if($can_see_finance): ?>
                            <h6 class="fw-bold text-dark mb-3 border-bottom pb-2">Rincian Penghasilan (Estimasi <?= date('M Y') ?>)</h6>
                            
                            <div class="row g-3 mb-4">
                                <div class="col-md-6">
                                    <div class="p-3 border rounded bg-white h-100">
                                        <small class="text-uppercase fw-bold text-muted d-block mb-1">Gaji Pokok</small>
                                        <h5 class="fw-bold text-dark mb-0">Rp <?= number_format($gaji_pokok, 0, ',', '.') ?></h5>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="p-3 border rounded bg-white h-100">
                                        <small class="text-uppercase fw-bold text-muted d-block mb-1">Tunjangan Tetap</small>
                                        <h5 class="fw-bold text-dark mb-0">Rp <?= number_format($tunjangan, 0, ',', '.') ?></h5>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="p-3 border rounded bg-white h-100">
                                        <small class="text-uppercase fw-bold text-success d-block mb-1">Bonus</small>
                                        <h5 class="fw-bold text-success mb-0">Rp <?= number_format($total_bonus_bulan_ini, 0, ',', '.') ?></h5>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="p-3 border rounded bg-white h-100">
                                        <small class="text-uppercase fw-bold text-warning d-block mb-1">Komisi Melatih</small>
                                        <h5 class="fw-bold text-warning mb-0">Rp <?= number_format($total_komisi_bulan_ini, 0, ',', '.') ?></h5>
                                    </div>
                                </div>
                                
                                <div class="col-12">
                                    <div class="p-4 border rounded bg-primary text-white text-center shadow-sm">
                                        <small class="text-uppercase fw-bold opacity-75 d-block mb-2">Take Home Pay (Estimasi)</small>
                                        <h2 class="fw-bold mb-0">Rp <?= number_format($take_home_pay, 0, ',', '.') ?></h2>
                                    </div>
                                </div>

                                <div class="col-12">
                                    <div class="p-3 border border-dashed rounded bg-light d-flex justify-content-between align-items-center">
                                        <div>
                                            <i class="fas fa-gift text-danger me-2"></i>
                                            <span class="fw-bold text-muted small text-uppercase">Total Reward Diklaim (Approved)</span>
                                        </div>
                                        <h5 class="fw-bold text-danger mb-0">Rp <?= number_format($total_reward_diklaim, 0, ',', '.') ?></h5>
                                    </div>
                                </div>
                            </div>

                            <div class="accordion" id="accFinance">
                                <div class="accordion-item">
                                    <h2 class="accordion-header"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#clp2">Riwayat Klaim Komisi (Cash Advance)</button></h2>
                                    <div id="clp2" class="accordion-collapse collapse" data-bs-parent="#accFinance">
                                        <div class="accordion-body p-0">
                                            <div class="table-responsive">
                                                <table class="table table-sm table-hover mb-0 small">
                                                    <thead class="table-light"><tr><th>Tgl</th><th class="text-end">Nominal</th><th>Status</th></tr></thead>
                                                    <tbody>
                                                        <?php
                                                        $q_ck = mysqli_query($conn, "SELECT * FROM komisi_klaim WHERE user_id='$target_id' ORDER BY tgl_request DESC LIMIT 10");
                                                        if(mysqli_num_rows($q_ck) > 0){
                                                            while($ck = mysqli_fetch_assoc($q_ck)){
                                                                $bg = ($ck['status']=='Approved')?'bg-success':(($ck['status']=='Rejected')?'bg-danger':'bg-warning text-dark');
                                                                echo "<tr><td>".date('d/m/y', strtotime($ck['tgl_request']))."</td><td class='text-end'>".number_format($ck['nominal'])."</td><td><span class='badge $bg'>{$ck['status']}</span></td></tr>";
                                                            }
                                                        } else { echo "<tr><td colspan='3' class='text-center text-muted py-3'>Nihil</td></tr>"; }
                                                        ?>
                                                    </tbody>
                                                </table>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="accordion-item">
                                    <h2 class="accordion-header"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#clp1">Riwayat Bonus Lainnya</button></h2>
                                    <div id="clp1" class="accordion-collapse collapse" data-bs-parent="#accFinance">
                                        <div class="accordion-body p-0">
                                            <div class="table-responsive">
                                                <table class="table table-sm table-striped mb-0 small">
                                                    <thead class="table-light"><tr><th>Tanggal</th><th>Ket</th><th class="text-end">Jml</th></tr></thead>
                                                    <tbody>
                                                        <?php
                                                        $q_bon = mysqli_query($conn, "SELECT * FROM bonus_karyawan WHERE user_id='$target_id' ORDER BY created_at DESC LIMIT 5");
                                                        if(mysqli_num_rows($q_bon) > 0){
                                                            while($b = mysqli_fetch_assoc($q_bon)){ echo "<tr><td>".date('d/m/y', strtotime($b['created_at']))."</td><td>{$b['keterangan']}</td><td class='text-end fw-bold text-success'>+".number_format($b['nominal'])."</td></tr>"; }
                                                        } else { echo "<tr><td colspan='3' class='text-center text-muted py-3'>Nihil</td></tr>"; }
                                                        ?>
                                                    </tbody>
                                                </table>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                        <?php else: ?>
                            <div class="text-center py-5">
                                <div class="mb-3 text-secondary opacity-25"><i class="fas fa-lock fa-3x"></i></div>
                                <h5 class="fw-bold text-muted">Akses Terbatas</h5>
                                <p class="small text-muted">Data keuangan bersifat rahasia.</p>
                            </div>
                        <?php endif; ?>
                    </div>

                </div>
            </div>
        </div>
    </div>
</div>

<script>
    function switchTab(tabName) {
        document.querySelectorAll('.nav-link').forEach(btn => btn.classList.remove('active'));
        document.querySelectorAll('.tab-panel-custom').forEach(panel => panel.style.display = 'none');
        document.getElementById('btn-' + tabName).classList.add('active');
        document.getElementById('panel-' + tabName).style.display = 'block';
    }
</script>