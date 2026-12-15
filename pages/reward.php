<?php
// Proteksi Halaman
if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['Super Admin', 'Admin', 'Staff', 'Trainer', 'Personal Trainer'])) {
    echo "<script>window.location='index.php?page=dashboard';</script>";
    exit;
}

$my_id   = $_SESSION['user_id'] ?? 0;
$my_role = $_SESSION['role'] ?? '';

// --- FILTER BULAN & TAHUN ---
$bulan_filter = isset($_GET['bulan']) ? intval($_GET['bulan']) : date('m');
$tahun_filter = isset($_GET['tahun']) ? intval($_GET['tahun']) : date('Y');

// --- 1. PROSES AKTIVASI KLAIM (KHUSUS SUPER ADMIN) ---
if (isset($_POST['toggle_activation']) && $my_role == 'Super Admin') {
    $status_baru = intval($_POST['status_baru']); // 1 or 0
    $bln_act     = intval($_POST['bulan']);
    $thn_act     = intval($_POST['tahun']);

    // Cek apakah sudah ada record
    $q_cek = mysqli_query($conn, "SELECT id FROM reward_activation WHERE bulan='$bln_act' AND tahun='$thn_act'");
    if (mysqli_num_rows($q_cek) > 0) {
        mysqli_query($conn, "UPDATE reward_activation SET is_active='$status_baru' WHERE bulan='$bln_act' AND tahun='$thn_act'");
    } else {
        mysqli_query($conn, "INSERT INTO reward_activation (bulan, tahun, is_active) VALUES ('$bln_act', '$thn_act', '$status_baru')");
    }
    
    $msg = ($status_baru == 1) ? "Klaim Reward DIBUKA!" : "Klaim Reward DITUTUP!";
    echo "<script>Swal.fire('Berhasil', '$msg', 'success').then(() => { window.location='index.php?page=reward&bulan=$bln_act&tahun=$thn_act'; });</script>";
}

// --- 2. CEK STATUS KLAIM BULAN INI ---
$q_status = mysqli_query($conn, "SELECT is_active FROM reward_activation WHERE bulan='$bulan_filter' AND tahun='$tahun_filter'");
$d_status = mysqli_fetch_assoc($q_status);
$is_claim_open = ($d_status && $d_status['is_active'] == 1);


// --- CONFIG POIN ---
$q_set = mysqli_query($conn, "SELECT poin_daftar, poin_sesi FROM setting_apps WHERE id = 1");
$d_set = mysqli_fetch_assoc($q_set);
$poin_daftar_cfg = $d_set['poin_daftar'] ?? 1;
$poin_sesi_cfg   = $d_set['poin_sesi'] ?? 0.25;

// --- CONFIG NOMINAL REWARD ---
$default_rewards = [500000, 300000, 150000]; 

// Update Nominal (Hanya Super Admin)
if (isset($_POST['update_reward']) && ($my_role == 'Super Admin' || $my_role == 'Admin')) {
    $_SESSION['cfg_reward_1'] = $_POST['reward_1'];
    $_SESSION['cfg_reward_2'] = $_POST['reward_2'];
    $_SESSION['cfg_reward_3'] = $_POST['reward_3'];
    echo "<script>Swal.fire('Sukses', 'Nominal Reward Diperbarui!', 'success').then(() => { window.location='index.php?page=reward'; });</script>";
}

// Proses Klaim Reward (Oleh Pemenang)
if (isset($_POST['klaim_reward'])) {
    if(!$is_claim_open) {
        echo "<script>Swal.fire('Gagal', 'Klaim reward belum dibuka oleh Super Admin.', 'error');</script>";
    } else {
        $rank_claim = intval($_POST['rank']);
        $nominal_claim = floatval($_POST['nominal']);
        $bulan_claim = intval($_POST['bulan']);
        $tahun_claim = intval($_POST['tahun']);
        
        $cek = mysqli_query($conn, "SELECT id FROM reward_klaim WHERE user_id='$my_id' AND bulan='$bulan_claim' AND tahun='$tahun_claim'");
        if(mysqli_num_rows($cek) > 0) {
            echo "<script>Swal.fire('Gagal', 'Anda sudah mengklaim reward untuk periode ini.', 'error');</script>";
        } else {
            $now = date('Y-m-d H:i:s');
            
            // PERBAIKAN DISINI: Menambahkan backticks (`) pada kolom rank
            $query_insert = "INSERT INTO reward_klaim (user_id, `rank`, nominal, bulan, tahun, status, tgl_klaim) 
                             VALUES ('$my_id', '$rank_claim', '$nominal_claim', '$bulan_claim', '$tahun_claim', 'Pending', '$now')";
            
            $ins = mysqli_query($conn, $query_insert);
            
            if($ins) {
                // --- [BARU] LOGIKA KIRIM EMAIL KE DIREKTUR ---
                
                // 1. Ambil nama pengaju klaim (User yang login)
                $q_nama = mysqli_query($conn, "SELECT nama_lengkap FROM users WHERE id='$my_id'");
                $d_nama = mysqli_fetch_assoc($q_nama);
                $nama_pengaju = $d_nama['nama_lengkap'] ?? 'Karyawan';

                // 2. Cari email Direktur
                $q_dir = mysqli_query($conn, "SELECT email FROM users WHERE jabatan = 'Direktur' AND email IS NOT NULL AND email != '' LIMIT 1");
                
                if(mysqli_num_rows($q_dir) > 0) {
                    $d_dir = mysqli_fetch_assoc($q_dir);
                    $to = $d_dir['email'];
                    
                    $subject = "Pengajuan Klaim Reward - $nama_pengaju";
                    
                    // Format nominal rupiah
                    $nominal_rp = number_format($nominal_claim, 0, ',', '.');
                    $tgl_req = date('d M Y H:i');
                    $periode_txt = date('F Y', mktime(0,0,0,$bulan_claim,1,$tahun_claim));

                    // Isi Email
                    $message = "
                    Halo Direktur,
                    
                    Ada pengajuan klaim REWARD baru yang memerlukan persetujuan Anda.
                    
                    Detail Pengajuan:
                    Nama Karyawan : $nama_pengaju
                    Peringkat     : Juara $rank_claim
                    Periode       : $periode_txt
                    Nominal       : Rp $nominal_rp
                    Tanggal       : $tgl_req
                    
                    Silakan login ke dashboard sistem untuk menyetujui atau menolak pengajuan ini.
                    
                    Terima kasih,
                    Sistem Notifikasi
                    ";

                    // Header agar tidak masuk spam (basic)
                    $headers = "From: no-reply@gmfitness.com" . "\r\n" .
                               "Reply-To: no-reply@gmfitness.com" . "\r\n" .
                               "X-Mailer: PHP/" . phpversion();

                    // Kirim Email (Suppress error dengan @ agar tidak mengganggu flow jika gagal)
                    @mail($to, $subject, $message, $headers);
                }
                // --- [AKHIR] LOGIKA KIRIM EMAIL ---

                echo "<script>Swal.fire('Berhasil!', 'Reward berhasil diklaim. Silakan hubungi Finance.', 'success').then(() => { window.location='index.php?page=reward&bulan=$bulan_filter&tahun=$tahun_filter'; });</script>";
            } else {
                echo "<script>Swal.fire('Error', 'Gagal menyimpan klaim: " . mysqli_error($conn) . "', 'error');</script>";
            }
        }
    }
}

$reward_1 = $_SESSION['cfg_reward_1'] ?? $default_rewards[0];
$reward_2 = $_SESSION['cfg_reward_2'] ?? $default_rewards[1];
$reward_3 = $_SESSION['cfg_reward_3'] ?? $default_rewards[2];
$reward_scheme = [1 => $reward_1, 2 => $reward_2, 3 => $reward_3];

// Helper Foto
function getFotoPath($fotoName) {
    $path = 'assets/img/users/' . $fotoName;
    return (!empty($fotoName) && file_exists($path)) ? $path : 'assets/img/default.png';
}

// Helper Hitung Reward
function hitungReward($rank, $poin, $scheme) {
    if ($poin <= 0) return 0;
    return isset($scheme[$rank]) ? $scheme[$rank] : 0;
}

// Helper Cek Klaim
function isClaimed($uid, $bln, $thn, $conn) {
    $q = mysqli_query($conn, "SELECT id FROM reward_klaim WHERE user_id='$uid' AND bulan='$bln' AND tahun='$thn'");
    return mysqli_num_rows($q) > 0;
}

// ==========================================
// 1. HITUNG SKOR STAFF
// ==========================================
$list_score_staff = [];
$q_staff = mysqli_query($conn, "SELECT id, nama_lengkap, karyawan_id, foto, jabatan FROM users WHERE role NOT IN ('Trainer', 'Personal Trainer') AND role != 'Member'");

while($st = mysqli_fetch_assoc($q_staff)) {
    $kid = $st['karyawan_id'];
    $uid = $st['id'];

    // 1. Kehadiran
    $q_hadir = mysqli_query($conn, "SELECT COUNT(DISTINCT DATE(jam_masuk)) as total FROM kehadiran WHERE uid_kartu = '$kid' AND MONTH(jam_masuk) = '$bulan_filter' AND YEAR(jam_masuk) = '$tahun_filter'");
    $d_hadir = mysqli_fetch_assoc($q_hadir);
    $jml_hadir = $d_hadir['total'];
    $poin_hadir = $jml_hadir * 1;

    // 2. Referral Pendaftaran
    $q_ref = mysqli_query($conn, "SELECT COUNT(*) as total FROM members WHERE referral_daftar = '$uid' AND MONTH(tgl_daftar) = '$bulan_filter' AND YEAR(tgl_daftar) = '$tahun_filter'");
    $d_ref = mysqli_fetch_assoc($q_ref);
    $poin_ref_daftar = $d_ref['total'] * $poin_daftar_cfg;

    // 3. Referral Transaksi (Poin Paket)
    $q_trx = mysqli_query($conn, "SELECT SUM(mp.poin_referral) as total_poin FROM transaksi t JOIN master_paket mp ON t.paket_id = mp.id WHERE t.referral_beli = '$uid' AND MONTH(t.tgl_bayar) = '$bulan_filter' AND YEAR(t.tgl_bayar) = '$tahun_filter'");
    $d_trx = mysqli_fetch_assoc($q_trx);
    $poin_trx = $d_trx['total_poin'] ?? 0;

    // 4. Sesi Melatih (BARU DITAMBAHKAN UNTUK STAFF)
    $jml_sesi_st = 0;
    $q_latih_st = mysqli_query($conn, "SELECT SUM(jml_sesi) as total_sesi FROM training_log WHERE trainer_id = '$kid' AND MONTH(created_at) = '$bulan_filter' AND YEAR(created_at) = '$tahun_filter'");
    if($q_latih_st) {
        $d_latih_st = mysqli_fetch_assoc($q_latih_st);
        $jml_sesi_st = floatval($d_latih_st['total_sesi'] ?? 0);
    }
    // Fallback ID
    if($jml_sesi_st == 0){
        $q_latih_fb_st = mysqli_query($conn, "SELECT SUM(jml_sesi) as total_sesi FROM training_log WHERE trainer_id = '$uid' AND MONTH(created_at) = '$bulan_filter' AND YEAR(created_at) = '$tahun_filter'");
        if($q_latih_fb_st) {
            $d_latih_fb_st = mysqli_fetch_assoc($q_latih_fb_st);
            $jml_sesi_st += floatval($d_latih_fb_st['total_sesi'] ?? 0);
        }
    }
    $poin_sesi_st = $jml_sesi_st * $poin_sesi_cfg;

    $total_poin = $poin_hadir + $poin_ref_daftar + $poin_trx + $poin_sesi_st;
    
    $list_score_staff[] = [
        'id' => $uid,
        'nama' => $st['nama_lengkap'],
        'foto' => $st['foto'],
        'jabatan' => $st['jabatan'],
        'hadir' => $jml_hadir,
        'poin' => $total_poin
    ];
}

// ==========================================
// 2. HITUNG SKOR TRAINER
// ==========================================
$list_score_pt = [];
$q_pt = mysqli_query($conn, "SELECT id, nama_lengkap, karyawan_id, foto, jabatan FROM users WHERE role IN ('Trainer', 'Personal Trainer')");

while($pt = mysqli_fetch_assoc($q_pt)) {
    $kid = $pt['karyawan_id'];
    $uid = $pt['id'];

    // 1. Sesi Latihan
    $q_latih = mysqli_query($conn, "SELECT SUM(jml_sesi) as total_sesi FROM training_log WHERE trainer_id = '$kid' AND MONTH(created_at) = '$bulan_filter' AND YEAR(created_at) = '$tahun_filter'");
    $d_latih = mysqli_fetch_assoc($q_latih);
    $jml_sesi = floatval($d_latih['total_sesi'] ?? 0);
    
    // Fallback ID Int
    if($jml_sesi == 0) {
        $q_latih_fb = mysqli_query($conn, "SELECT SUM(jml_sesi) as total_sesi FROM training_log WHERE trainer_id = '$uid' AND MONTH(created_at) = '$bulan_filter' AND YEAR(created_at) = '$tahun_filter'");
        $d_latih_fb = mysqli_fetch_assoc($q_latih_fb);
        $jml_sesi = floatval($d_latih_fb['total_sesi'] ?? 0);
    }
    
    $poin_sesi = $jml_sesi * $poin_sesi_cfg;

    // 2. Kehadiran
    $q_hadir_pt = mysqli_query($conn, "SELECT COUNT(DISTINCT DATE(jam_masuk)) as total FROM kehadiran WHERE uid_kartu = '$kid' AND MONTH(jam_masuk) = '$bulan_filter' AND YEAR(jam_masuk) = '$tahun_filter'");
    $d_hadir_pt = mysqli_fetch_assoc($q_hadir_pt);
    $jml_hadir_pt = $d_hadir_pt['total'];
    $poin_hadir_pt = $jml_hadir_pt * 1;

    // 3. Referral Pendaftaran
    $q_ref_pt = mysqli_query($conn, "SELECT COUNT(*) as total FROM members WHERE referral_daftar = '$uid' AND MONTH(tgl_daftar) = '$bulan_filter' AND YEAR(tgl_daftar) = '$tahun_filter'");
    $d_ref_pt = mysqli_fetch_assoc($q_ref_pt);
    $poin_ref_daftar_pt = $d_ref_pt['total'] * $poin_daftar_cfg;

    // 4. Referral Transaksi (Poin Paket)
    $q_trx_pt = mysqli_query($conn, "SELECT SUM(mp.poin_referral) as total_poin FROM transaksi t JOIN master_paket mp ON t.paket_id = mp.id WHERE t.referral_beli = '$uid' AND MONTH(t.tgl_bayar) = '$bulan_filter' AND YEAR(t.tgl_bayar) = '$tahun_filter'");
    $d_trx_pt = mysqli_fetch_assoc($q_trx_pt);
    $poin_trx_pt = $d_trx_pt['total_poin'] ?? 0;

    $poin_pt = $poin_hadir_pt + $poin_sesi + $poin_ref_daftar_pt + $poin_trx_pt;
    
    $list_score_pt[] = [
        'id' => $uid,
        'nama' => $pt['nama_lengkap'],
        'foto' => $pt['foto'],
        'jabatan' => $pt['jabatan'],
        'hadir' => $jml_hadir_pt,
        'poin' => $poin_pt
    ];
}

// Sorting
usort($list_score_staff, function($a, $b) { return $b['poin'] <=> $a['poin']; });
usort($list_score_pt, function($a, $b) { return $b['poin'] <=> $a['poin']; });
?>

<div class="container-fluid">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
        <div>
            <h3 class="fw-bold mb-0"><i class="fas fa-trophy me-2 text-warning"></i>Reward & Penghargaan</h3>
            <p class="text-muted small mb-0">Employee of The Month</p>
        </div>
        
        <div class="d-flex align-items-center gap-2">
            <form method="GET" class="d-flex gap-2">
                <input type="hidden" name="page" value="reward">
                <select name="bulan" class="form-select form-select-sm" onchange="this.form.submit()">
                    <?php 
                    for($m=1; $m<=12; $m++){ 
                        $sel = ($m == $bulan_filter) ? 'selected' : '';
                        echo "<option value='$m' $sel>".date('F', mktime(0,0,0,$m,1))."</option>";
                    } 
                    ?>
                </select>
                <select name="tahun" class="form-select form-select-sm" onchange="this.form.submit()">
                    <?php 
                    for($y=date('Y'); $y>=2023; $y--){ 
                        $sel = ($y == $tahun_filter) ? 'selected' : '';
                        echo "<option value='$y' $sel>$y</option>";
                    } 
                    ?>
                </select>
            </form>

            <?php if($my_role == 'Super Admin'): ?>
                <form method="POST">
                    <input type="hidden" name="bulan" value="<?= $bulan_filter ?>">
                    <input type="hidden" name="tahun" value="<?= $tahun_filter ?>">
                    <?php if($is_claim_open): ?>
                        <input type="hidden" name="status_baru" value="0">
                        <button type="submit" name="toggle_activation" class="btn btn-danger btn-sm fw-bold">
                            <i class="fas fa-lock me-1"></i> Tutup Klaim
                        </button>
                    <?php else: ?>
                        <input type="hidden" name="status_baru" value="1">
                        <button type="submit" name="toggle_activation" class="btn btn-success btn-sm fw-bold">
                            <i class="fas fa-lock-open me-1"></i> Buka Akses Klaim
                        </button>
                    <?php endif; ?>
                </form>

                <button type="button" class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalSettingReward">
                    <i class="fas fa-cog"></i>
                </button>
            <?php endif; ?>
        </div>
    </div>

    <?php if($is_claim_open): ?>
        <div class="alert alert-success border-0 shadow-sm mb-4 py-2 small">
            <i class="fas fa-check-circle me-1"></i> 
            Klaim Reward periode <b><?= date('F Y', mktime(0,0,0,$bulan_filter, 1, $tahun_filter)) ?></b> sedang <b>DIBUKA</b>. Para pemenang silakan klik tombol Klaim.
        </div>
    <?php elseif($my_role != 'Super Admin'): ?>
        <div class="alert alert-warning border-0 shadow-sm mb-4 py-2 small">
            <i class="fas fa-clock me-1"></i> 
            Klaim Reward periode ini <b>BELUM DIBUKA</b> oleh Super Admin.
        </div>
    <?php endif; ?>

    <div class="modal fade" id="modalSettingReward" tabindex="-1">
        <div class="modal-dialog modal-sm">
            <div class="modal-content">
                <form method="POST">
                    <div class="modal-header">
                        <h6 class="modal-title fw-bold">Setting Reward</h6>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-2"><label class="small fw-bold">Juara 1 (Rp)</label><input type="number" name="reward_1" class="form-control" value="<?= $reward_1 ?>" required></div>
                        <div class="mb-2"><label class="small fw-bold">Juara 2 (Rp)</label><input type="number" name="reward_2" class="form-control" value="<?= $reward_2 ?>" required></div>
                        <div class="mb-2"><label class="small fw-bold">Juara 3 (Rp)</label><input type="number" name="reward_3" class="form-control" value="<?= $reward_3 ?>" required></div>
                    </div>
                    <div class="modal-footer">
                        <button type="submit" name="update_reward" class="btn btn-primary btn-sm w-100">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="row g-4 mb-5">
        
        <div class="col-md-6">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-header bg-white py-3 border-bottom-0">
                    <h5 class="fw-bold text-dark mb-0"><i class="fas fa-user-tie me-2 text-primary"></i>Top Staff</h5>
                </div>
                <div class="card-body p-0">
                    <div class="list-group list-group-flush">
                        <?php if(empty($list_score_staff)): ?>
                            <div class="text-center py-5 text-muted">Belum ada data.</div>
                        <?php else: 
                            $rank = 1;
                            foreach($list_score_staff as $s): 
                                $nominal = hitungReward($rank, $s['poin'], $reward_scheme);
                                $bg_class = ($rank == 1) ? 'bg-warning bg-opacity-10' : '';
                                $trophy = ($rank == 1) ? '<i class="fas fa-crown text-warning ms-2"></i>' : '';
                                $claimed = isClaimed($s['id'], $bulan_filter, $tahun_filter, $conn);
                                $form_id = "form-klaim-staff-" . $s['id'];
                        ?>
                        <div class="list-group-item p-3 <?= $bg_class ?>">
                            <div class="d-flex align-items-center">
                                <div class="me-3 text-center fw-bold" style="width: 30px;"><?= $rank ?></div>
                                <img src="<?= getFotoPath($s['foto']) ?>" class="rounded-circle me-3 border" width="45" height="45" style="object-fit:cover;">
                                <div class="flex-grow-1">
                                    <h6 class="fw-bold mb-0 text-dark"><?= $s['nama'] ?> <?= $trophy ?></h6>
                                    <small class="text-muted"><?= $s['jabatan'] ?> • <?= number_format($s['poin'], 2) ?> Poin</small>
                                </div>
                                <div class="text-end">
                                    <?php if($nominal > 0): ?>
                                        <div class="fw-bold text-success mb-1">Rp <?= number_format($nominal,0,',','.') ?></div>
                                        
                                        <?php if($claimed): ?>
                                            <span class="badge bg-secondary"><i class="fas fa-check me-1"></i>Diklaim</span>
                                        <?php elseif(!$is_claim_open): ?>
                                            <span class="badge bg-light text-muted border">Menunggu Aktivasi</span>
                                        <?php elseif($s['id'] == $my_id): ?>
                                            <form method="POST" id="<?= $form_id ?>">
                                                <input type="hidden" name="rank" value="<?= $rank ?>">
                                                <input type="hidden" name="nominal" value="<?= $nominal ?>">
                                                <input type="hidden" name="bulan" value="<?= $bulan_filter ?>">
                                                <input type="hidden" name="tahun" value="<?= $tahun_filter ?>">
                                                <input type="hidden" name="klaim_reward" value="1">
                                                <button type="button" onclick="konfirmasiKlaim('<?= $form_id ?>', '<?= number_format($nominal,0,',','.') ?>')" class="btn btn-sm btn-primary py-0 px-3 fw-bold shadow-sm">KLAIM</button>
                                            </form>
                                        <?php else: ?>
                                            <span class="badge bg-light text-secondary border">Belum Klaim</span>
                                        <?php endif; ?>

                                    <?php else: ?>
                                        <span class="text-muted small">-</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        <?php $rank++; endforeach; endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-header bg-white py-3 border-bottom-0">
                    <h5 class="fw-bold text-dark mb-0"><i class="fas fa-dumbbell me-2 text-info"></i>Top Trainer</h5>
                </div>
                <div class="card-body p-0">
                    <div class="list-group list-group-flush">
                        <?php if(empty($list_score_pt)): ?>
                            <div class="text-center py-5 text-muted">Belum ada data.</div>
                        <?php else: 
                            $rank = 1;
                            foreach($list_score_pt as $p): 
                                $nominal = hitungReward($rank, $p['poin'], $reward_scheme);
                                $bg_class = ($rank == 1) ? 'bg-info bg-opacity-10' : '';
                                $trophy = ($rank == 1) ? '<i class="fas fa-crown text-info ms-2"></i>' : '';
                                $claimed = isClaimed($p['id'], $bulan_filter, $tahun_filter, $conn);
                                $form_id = "form-klaim-pt-" . $p['id'];
                        ?>
                        <div class="list-group-item p-3 <?= $bg_class ?>">
                            <div class="d-flex align-items-center">
                                <div class="me-3 text-center fw-bold" style="width: 30px;"><?= $rank ?></div>
                                <img src="<?= getFotoPath($p['foto']) ?>" class="rounded-circle me-3 border" width="45" height="45" style="object-fit:cover;">
                                <div class="flex-grow-1">
                                    <h6 class="fw-bold mb-0 text-dark"><?= $p['nama'] ?> <?= $trophy ?></h6>
                                    <small class="text-muted"><?= $p['jabatan'] ?> • <?= number_format($p['poin'], 2) ?> Poin</small>
                                </div>
                                <div class="text-end">
                                    <?php if($nominal > 0): ?>
                                        <div class="fw-bold text-success mb-1">Rp <?= number_format($nominal,0,',','.') ?></div>
                                        
                                        <?php if($claimed): ?>
                                            <span class="badge bg-secondary"><i class="fas fa-check me-1"></i>Diklaim</span>
                                        <?php elseif(!$is_claim_open): ?>
                                            <span class="badge bg-light text-muted border">Menunggu Aktivasi</span>
                                        <?php elseif($p['id'] == $my_id): ?>
                                            <form method="POST" id="<?= $form_id ?>">
                                                <input type="hidden" name="rank" value="<?= $rank ?>">
                                                <input type="hidden" name="nominal" value="<?= $nominal ?>">
                                                <input type="hidden" name="bulan" value="<?= $bulan_filter ?>">
                                                <input type="hidden" name="tahun" value="<?= $tahun_filter ?>">
                                                <input type="hidden" name="klaim_reward" value="1">
                                                <button type="button" onclick="konfirmasiKlaim('<?= $form_id ?>', '<?= number_format($nominal,0,',','.') ?>')" class="btn btn-sm btn-primary py-0 px-3 fw-bold shadow-sm">KLAIM</button>
                                            </form>
                                        <?php else: ?>
                                            <span class="badge bg-light text-secondary border">Belum Klaim</span>
                                        <?php endif; ?>

                                    <?php else: ?>
                                        <span class="text-muted small">-</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        <?php $rank++; endforeach; endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php if($my_role == 'Super Admin'): ?>
    <div class="card border-0 shadow-sm rounded-4 mt-4">
        <div class="card-header bg-white py-3">
            <h5 class="fw-bold mb-0"><i class="fas fa-history me-2 text-secondary"></i>Log Riwayat Klaim Reward</h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">No</th>
                            <th>Tanggal Klaim</th>
                            <th>Nama Karyawan</th>
                            <th>Periode</th>
                            <th>Ranking</th>
                            <th>Nominal</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $q_log = mysqli_query($conn, "SELECT r.*, u.nama_lengkap, u.role 
                                                      FROM reward_klaim r 
                                                      JOIN users u ON r.user_id = u.id 
                                                      ORDER BY r.tgl_klaim DESC LIMIT 20");
                        if(mysqli_num_rows($q_log) > 0) {
                            $no=1;
                            while($log = mysqli_fetch_assoc($q_log)){
                                echo "<tr>
                                    <td class='ps-4'>$no</td>
                                    <td>".date('d/m/Y H:i', strtotime($log['tgl_klaim']))."</td>
                                    <td>
                                        <span class='fw-bold'>{$log['nama_lengkap']}</span><br>
                                        <small class='text-muted'>{$log['role']}</small>
                                    </td>
                                    <td>".date('F Y', mktime(0,0,0,$log['bulan'], 1, $log['tahun']))."</td>
                                    <td>Juara {$log['rank']}</td>
                                    <td class='fw-bold text-success'>Rp ".number_format($log['nominal'],0,',','.')."</td>
                                    <td><span class='badge bg-warning text-dark'>{$log['status']}</span></td>
                                </tr>";
                                $no++;
                            }
                        } else {
                            echo "<tr><td colspan='7' class='text-center py-4 text-muted'>Belum ada data klaim.</td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <?php endif; ?>

</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
    function konfirmasiKlaim(formId, nominal) {
        Swal.fire({
            title: 'Klaim Reward?',
            html: `Anda akan mengklaim reward sebesar <br><b class="text-success fs-3">Rp ${nominal}</b><br>Lanjutkan?`,
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#198754',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Ya, Klaim!',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                document.getElementById(formId).submit();
            }
        });
    }
</script>