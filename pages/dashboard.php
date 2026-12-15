<?php
// Pastikan timezone sesuai
date_default_timezone_set('Asia/Jakarta');
$today = date('Y-m-d');
$bulan_ini = date('m');
$tahun_ini = date('Y');
$hari_ini = date('d'); 

// =============================================================================
// BAGIAN 1: LOGIKA CEK STATUS MEMBER (KHUSUS ROLE MEMBER)
// =============================================================================

$is_inactive  = false; 
$show_popup   = false; 
$member_stats = []; 

if (isset($_SESSION['role']) && $_SESSION['role'] == 'Member') {
    $target_id = $_SESSION['member_id'] ?? ($_SESSION['karyawan_id'] ?? '');

    if (!empty($target_id)) {
        $q_member = mysqli_query($conn, "SELECT status, tgl_expired, sisa_sesi_kelas, sisa_sesi_pt FROM members WHERE member_id = '$target_id'");
        
        if (mysqli_num_rows($q_member) > 0) {
            $d_member = mysqli_fetch_assoc($q_member);
            
            // Simpan data untuk header info
            $member_stats = [
                'expired' => $d_member['tgl_expired'],
                'pt'      => $d_member['sisa_sesi_pt'] ?? 0,
                'kelas'   => $d_member['sisa_sesi_kelas'] ?? 0
            ];

            $status_db = strtolower(trim($d_member['status']));
            $db_inactive = ($status_db == 'tidak aktif' || $status_db == 'inactive' || $status_db == 'non-aktif');
            
            $expired_date = $d_member['tgl_expired'];
            $total_sisa   = ($d_member['sisa_sesi_kelas'] ?? 0) + ($d_member['sisa_sesi_pt'] ?? 0);
            
            // Logic Inactive: Tanggal lewat DAN sisa sesi habis
            $realtime_inactive = false;
            if (empty($expired_date) || $expired_date == '0000-00-00') {
                $realtime_inactive = true;
            } elseif ($expired_date < $today && $total_sisa <= 0) {
                $realtime_inactive = true;
            }

            if ($db_inactive || $realtime_inactive) {
                $is_inactive = true;
            }
        } else {
            $is_inactive = true;
        }
    }
}

// LOGIKA POPUP (HANYA MUNCUL SEKALI PER LOGIN)
if ($is_inactive) {
    if (!isset($_SESSION['alert_shown'])) {
        $show_popup = true; 
        $_SESSION['alert_shown'] = true; 
    }
}

// B. Ambil Info / Promo Terbaru
$q_info = mysqli_query($conn, "SELECT info_dashboard FROM setting_apps WHERE id = 1");
$d_info = mysqli_fetch_assoc($q_info);
$info_content = $d_info['info_dashboard'] ?? '';


// =============================================================================
// BAGIAN 2: LOGIKA STATISTIK UMUM
// =============================================================================

// Ringkasan Data Member
$q_total = mysqli_query($conn, "SELECT COUNT(*) as total FROM members"); $d_total = mysqli_fetch_assoc($q_total);
$q_gym   = mysqli_query($conn, "SELECT COUNT(*) as total FROM members WHERE tgl_expired >= '$today'"); $d_gym = mysqli_fetch_assoc($q_gym);
$q_pt    = mysqli_query($conn, "SELECT COUNT(*) as total FROM members WHERE sisa_sesi_pt > 0"); $d_pt = mysqli_fetch_assoc($q_pt);
$q_kls   = mysqli_query($conn, "SELECT COUNT(*) as total FROM members WHERE sisa_sesi_kelas > 0"); $d_kls = mysqli_fetch_assoc($q_kls);

// --- LOGIKA KEPADATAN GYM ---

// 1. Member Check-in (Tabel kehadiran)
$q_inside = mysqli_query($conn, "SELECT COUNT(*) as total FROM kehadiran WHERE tipe_user='Member' AND status='Inside' AND DATE(jam_masuk)='$today'");
$d_inside = mysqli_fetch_assoc($q_inside);
$jml_member_inside = $d_inside['total'] ?? 0;

// 2. Tamu / Non-Member (Berdasarkan Join Transaksi & Master Non-Member) --> PERBAIKAN DI SINI
$q_tamu = mysqli_query($conn, "
    SELECT COUNT(DISTINCT n.id) as total 
    FROM transaksi t
    JOIN non_members n ON t.non_member_id = n.id
    WHERE DATE(t.tgl_bayar) = '$today' AND n.status = 'Latihan'
");
$d_tamu = mysqli_fetch_assoc($q_tamu);
$jml_non_member = $d_tamu['total'] ?? 0;

// 3. Total Orang Latihan (Member + Tamu)
$total_latihan = $jml_member_inside + $jml_non_member;

// 4. Status Keramaian
if ($total_latihan > 15) { 
    $status_gym = "SANGAT RAMAI"; $css_gym = "bg-danger"; $icon_gym = "fa-fire"; $desc_gym = "Gym sangat padat (>15 orang)"; 
} elseif ($total_latihan >= 12) { 
    $status_gym = "RAMAI"; $css_gym = "bg-warning text-dark"; $icon_gym = "fa-users"; $desc_gym = "Cukup padat (12-15 orang)"; 
} elseif ($total_latihan >= 8) { 
    $status_gym = "SEDIKIT RAMAI"; $css_gym = "bg-info text-white"; $icon_gym = "fa-user-friends"; $desc_gym = "Mulai ramai (8-11 orang)"; 
} else { 
    $status_gym = "SEPI"; $css_gym = "bg-success"; $icon_gym = "fa-user"; $desc_gym = "Gym lengang (<8 orang)"; 
}

// Staff Standby
$sql_staff = "SELECT u.nama_lengkap, u.foto, u.role, u.jabatan FROM kehadiran k JOIN users u ON k.uid_kartu = u.karyawan_id WHERE k.status='Inside' AND k.tipe_user='Karyawan' AND DATE(k.jam_masuk)='$today'";
$q_staff = mysqli_query($conn, $sql_staff);
$list_pt = []; $list_staff = [];
while($s = mysqli_fetch_assoc($q_staff)) {
    if ($s['role'] == 'Personal Trainer' || $s['role'] == 'Trainer') { $list_pt[] = $s; } else { $list_staff[] = $s; }
}

// Member Terbaru
$q_new_mem = mysqli_query($conn, "SELECT nama, foto, tgl_daftar FROM members ORDER BY id DESC LIMIT 5");
$list_new_mem = [];
if($q_new_mem){ while($nm = mysqli_fetch_assoc($q_new_mem)) { $list_new_mem[] = $nm; } }

// Info Ultah & Order Terakhir
$q_ultah_1 = mysqli_query($conn, "SELECT nama FROM members WHERE MONTH(tgl_lahir) = '$bulan_ini' AND DAY(tgl_lahir) = '$hari_ini' LIMIT 1");
$d_ultah = mysqli_fetch_assoc($q_ultah_1);

$q_last_1 = mysqli_query($conn, "SELECT m.nama, p.nama_paket FROM transaksi t JOIN members m ON t.member_id = m.member_id JOIN master_paket p ON t.paket_id = p.id ORDER BY t.tgl_bayar DESC LIMIT 1");
$d_last = mysqli_fetch_assoc($q_last_1);


// =============================================================================
// BAGIAN 3: LOGIKA KEUANGAN (ADMIN/OWNER ONLY)
// SINKRONISASI 100% DENGAN LAPORAN_KEUANGAN.PHP
// =============================================================================
$omzet_bulan_ini = 0;
$estimasi_pengeluaran = 0;

if(!isset($_SESSION['role']) || $_SESSION['role'] != 'Member') {
    
    // Set Periode Bulanan
    $tgl_awal  = "$tahun_ini-$bulan_ini-01";
    $tgl_akhir = date('Y-m-t', strtotime($tgl_awal));

    // 1. Ambil Setting Persentase Global (Fallback)
    $q_set = mysqli_query($conn, "SELECT persen_komisi_pt FROM setting_gaji LIMIT 1");
    $d_set = mysqli_fetch_assoc($q_set);
    $persen_global = $d_set['persen_komisi_pt'] ?? 0;

    // 2. Hitung Omzet Bulan Ini
    $q_omzet = mysqli_query($conn, "SELECT SUM(total_bayar) as omzet FROM transaksi WHERE DATE(tgl_bayar) BETWEEN '$tgl_awal' AND '$tgl_akhir'");
    $d_omzet = mysqli_fetch_assoc($q_omzet);
    $omzet_bulan_ini = $d_omzet['omzet'] ?? 0;

    // ------------------------------------------------------------
    // 3. MENGHITUNG TOTAL PENGELUARAN (Sama dgn Laporan Keuangan)
    // ------------------------------------------------------------
    
    // A. Gaji Pokok & Tunjangan (Fixed Cost)
    $q_gaji = mysqli_query($conn, "SELECT SUM(mj.gaji_pokok + mj.tunjangan) as total_fixed 
                                   FROM users u 
                                   JOIN master_jabatan mj ON u.id_jabatan = mj.id 
                                   WHERE u.role != 'Member'");
    $d_gaji = ($q_gaji) ? mysqli_fetch_assoc($q_gaji) : ['total_fixed'=>0];
    $est_gaji_periode = $d_gaji['total_fixed'] ?? 0;

    // B. Komisi Trainer
    $total_komisi_keluar = 0;
    $q_komisi = mysqli_query($conn, "SELECT td.base_komisi, td.persentase_komisi_saat_ini 
                                     FROM transaksi_detail td
                                     JOIN transaksi t ON td.id_transaksi = t.id_transaksi
                                     WHERE DATE(t.tgl_bayar) BETWEEN '$tgl_awal' AND '$tgl_akhir'
                                     AND (td.trainer_pt_id IS NOT NULL OR td.trainer_kelas_id IS NOT NULL)");
    if ($q_komisi) {
        while($rk = mysqli_fetch_assoc($q_komisi)){
            $base   = $rk['base_komisi'];
            $persen = ($rk['persentase_komisi_saat_ini'] > 0) ? $rk['persentase_komisi_saat_ini'] : $persen_global;
            $total_komisi_keluar += $base * ($persen / 100);
        }
    }

    // C. Bonus & Reward
    $q_bonus = mysqli_query($conn, "SELECT SUM(nominal) as total FROM bonus_karyawan WHERE DATE(created_at) BETWEEN '$tgl_awal' AND '$tgl_akhir'");
    $d_bonus = ($q_bonus) ? mysqli_fetch_assoc($q_bonus) : ['total'=>0];
    $total_bonus = $d_bonus['total'] ?? 0;

    $q_reward = mysqli_query($conn, "SELECT SUM(nominal) as total FROM reward_klaim WHERE status = 'Approved' AND DATE(tgl_klaim) BETWEEN '$tgl_awal' AND '$tgl_akhir'");
    $d_reward = ($q_reward) ? mysqli_fetch_assoc($q_reward) : ['total'=>0];
    $total_reward = $d_reward['total'] ?? 0;

    // TOTAL PENGELUARAN 
    $estimasi_pengeluaran = $est_gaji_periode + $total_komisi_keluar + $total_bonus + $total_reward;
}
?>

<style>
    /* Modern Card & Typography */
    .info-box-modern { background: #fff; border-radius: 15px; box-shadow: 0 10px 30px rgba(0,0,0,0.05); overflow: hidden; position: relative; border: 1px solid rgba(0,0,0,0.05); }
    .info-header { background: linear-gradient(135deg, #4e54c8, #8f94fb); color: white; padding: 15px 25px; display: flex; justify-content: space-between; align-items: center; }
    .info-content { padding: 25px; color: #444; font-family: 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; line-height: 1.8; font-size: 16px; font-weight: 400; }
    .info-content h1, .info-content h2, .info-content h3 { color: #2c3e50; font-weight: 800; margin-bottom: 15px; margin-top: 20px; position: relative; padding-bottom: 10px; }
    .info-content h1::after, .info-content h2::after { content: ''; display: block; width: 50px; height: 4px; background: #4e54c8; margin-top: 8px; border-radius: 2px; }
    .info-content p { margin-bottom: 15px; font-weight: normal; }
    .info-content ul { list-style: none; padding-left: 0; }
    .info-content ul li { position: relative; padding-left: 30px; margin-bottom: 8px; }
    .info-content ul li::before { content: '\f058'; font-family: "Font Awesome 5 Free"; font-weight: 900; position: absolute; left: 0; top: 3px; color: #2ecc71; font-size: 1.1em; }
    .info-content blockquote { background: #f8f9fa; border-left: 5px solid #4e54c8; margin: 20px 0; padding: 15px 20px; font-style: italic; color: #555; border-radius: 0 8px 8px 0; }
    .info-content img { max-width: 100% !important; height: auto !important; border-radius: 8px; box-shadow: none !important; margin: 15px 0; border: none !important; }
    
    .stats-card { transition: transform 0.2s; }
    .stats-card:hover { transform: translateY(-5px); }
    
    @media (max-width: 767px) {
        .stats-card .card-body { padding: 15px !important; }
        .stats-card h3 { font-size: 1.5rem !important; }
    }

    .mini-info-card { background: #fff; border-radius: 12px; padding: 15px; border: 1px solid #f0f0f0; transition: transform 0.2s; height: 100%; }
    .mini-info-card:hover { transform: translateY(-3px); box-shadow: 0 5px 15px rgba(0,0,0,0.05); }
    .icon-box-sm { width: 35px; height: 35px; display: flex; align-items: center; justify-content: center; border-radius: 8px; }
    
    .status-pill { font-size: 0.75rem; padding: 5px 12px; border-radius: 20px; display: inline-flex; align-items: center; font-weight: 600; margin-right: 5px; white-space: nowrap; box-shadow: 0 2px 4px rgba(0,0,0,0.05); }
    .status-pill i { margin-right: 5px; }
    .pill-date { background: #e3f2fd; color: #0d47a1; border: 1px solid #bbdefb; }
    .pill-pt { background: #e8f5e9; color: #1b5e20; border: 1px solid #c8e6c9; }
    .pill-kelas { background: #fff3e0; color: #e65100; border: 1px solid #ffe0b2; }
    .pill-inactive { background: #ffebee; color: #c62828; border: 1px solid #ffcdd2; }

    .list-item { transition: background 0.2s; border-radius: 8px; padding: 8px; }
    .list-item:hover { background-color: #f8f9fa; }
    
    .date-text { font-size: 0.85rem; font-weight: bold; color: #212529; line-height: 1.2; }
    .clock-text { font-size: 0.85rem; font-weight: bold; }
</style>

<div class="container-fluid">
    <div class="mb-4">
        <div class="d-flex justify-content-between align-items-center mb-1">
            <div>
                <h3 class="fw-bold text-dark mb-0 fs-4">Dashboard Overview</h3>
                <p class="text-muted small mb-0">Pantau performa gym dan aktivitas member secara realtime.</p>
            </div>
            
            <div class="text-end">
                <div class="date-text"><?= date('d M Y') ?></div>
                <small class="text-primary clock-text" id="clock">00:00:00</small>
            </div>
        </div>

        <?php if(isset($_SESSION['role']) && $_SESSION['role'] == 'Member' && !empty($member_stats)): ?>
        <div class="mt-3 d-flex flex-wrap gap-2">
            <?php 
            if (!empty($member_stats['expired']) && $member_stats['expired'] != '0000-00-00' && $member_stats['expired'] >= $today): 
                $diff = date_diff(date_create($today), date_create($member_stats['expired']));
                $days = $diff->format("%a");
            ?>
                <div class="status-pill pill-date" title="Masa Aktif Membership">
                    <i class="fas fa-calendar-alt"></i> Aktif: <?= date('d M Y', strtotime($member_stats['expired'])) ?> (<?= $days ?> hari)
                </div>
            <?php else: ?>
                <div class="status-pill pill-inactive">
                    <i class="fas fa-exclamation-circle"></i> Membership Expired
                </div>
            <?php endif; ?>

            <?php if ($member_stats['pt'] > 0): ?>
                <div class="status-pill pill-pt" title="Sisa Sesi Personal Trainer">
                    <i class="fas fa-dumbbell"></i> PT: <?= $member_stats['pt'] ?> Sesi
                </div>
            <?php endif; ?>

            <?php if ($member_stats['kelas'] > 0): ?>
                <div class="status-pill pill-kelas" title="Sisa Kuota Kelas">
                    <i class="fas fa-users"></i> Kelas: <?= $member_stats['kelas'] ?> Sesi
                </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>

    <?php if ($is_inactive): ?>
    <div class="alert alert-danger border-0 shadow-sm d-md-flex align-items-center p-4 mb-4 rounded-3 animate__animated animate__fadeInDown" role="alert">
        <div class="me-3 display-4 text-danger text-center text-md-start mb-3 mb-md-0">
            <i class="fas fa-exclamation-circle animate__animated animate__headShake animate__infinite"></i>
        </div>
        <div class="flex-grow-1 text-center text-md-start mb-3 mb-md-0">
            <h4 class="alert-heading fw-bold mb-1">Status Member: TIDAK AKTIF 🚫</h4>
            <p class="mb-0 fs-6">Membermu ngga aktif, beli paket membership sekarang biar bisa nge gym terus.</p>
        </div>
        <div class="text-center text-md-end ms-md-3">
            <a href="index.php?page=pembelian" class="btn btn-danger fw-bold px-4 py-2 shadow-sm rounded-pill text-nowrap">
                <i class="fas fa-shopping-cart me-2"></i>Beli Paket
            </a>
        </div>
    </div>
    <?php endif; ?>

    <?php if (!empty($info_content)): ?>
    <div class="row mb-4">
        <div class="col-12">
            <div class="info-box-modern animate__animated animate__fadeInUp">
                <div class="info-header">
                    <div class="d-flex align-items-center">
                        <div class="bg-white bg-opacity-25 p-2 rounded-circle me-3">
                            <i class="fas fa-bullhorn text-white"></i>
                        </div>
                        <div>
                            <h5 class="fw-bold mb-0 text-white">Papan Pengumuman</h5>
                            <small class="text-white text-opacity-75">Update terbaru & promo menarik</small>
                        </div>
                    </div>
                    <i class="fas fa-rss text-white opacity-25 fa-2x"></i>
                </div>
                <div class="info-content">
                    <?= $info_content ?>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <div class="row g-3 mb-4"> 
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm h-100 border-start border-4 border-primary stats-card">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div class="overflow-hidden">
                            <p class="text-muted small mb-1 fw-bold text-uppercase text-truncate">Total Member</p>
                            <h3 class="fw-bold mb-0 text-primary"><?= number_format($d_total['total']) ?></h3>
                        </div>
                        <div class="bg-primary bg-opacity-10 p-3 rounded-circle text-primary icon-circle d-flex align-items-center justify-content-center">
                            <i class="fas fa-users fa-lg"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm h-100 border-start border-4 border-success stats-card">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div class="overflow-hidden">
                            <p class="text-muted small mb-1 fw-bold text-uppercase text-truncate">Aktif Gym</p>
                            <h3 class="fw-bold mb-0 text-success"><?= number_format($d_gym['total']) ?></h3>
                        </div>
                        <div class="bg-success bg-opacity-10 p-3 rounded-circle text-success icon-circle d-flex align-items-center justify-content-center">
                            <i class="fas fa-id-card fa-lg"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm h-100 border-start border-4 border-info stats-card">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div class="overflow-hidden">
                            <p class="text-muted small mb-1 fw-bold text-uppercase text-truncate">Aktif PT</p>
                            <h3 class="fw-bold mb-0 text-info"><?= number_format($d_pt['total']) ?></h3>
                        </div>
                        <div class="bg-info bg-opacity-10 p-3 rounded-circle text-info icon-circle d-flex align-items-center justify-content-center">
                            <i class="fas fa-dumbbell fa-lg"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm h-100 border-start border-4 border-warning stats-card">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div class="overflow-hidden">
                            <p class="text-muted small mb-1 fw-bold text-uppercase text-truncate">Aktif Kelas</p>
                            <h3 class="fw-bold mb-0 text-warning"><?= number_format($d_kls['total']) ?></h3>
                        </div>
                        <div class="bg-warning bg-opacity-10 p-3 rounded-circle text-warning icon-circle d-flex align-items-center justify-content-center">
                            <i class="fas fa-users fa-lg"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php if($_SESSION['role'] != 'Member'): ?>
    <div class="row g-3 mb-4">
        <div class="col-md-6">
            <div class="card border-0 shadow-sm h-100 overflow-hidden bg-primary bg-gradient text-white">
                <div class="card-body position-relative p-4">
                    <h6 class="text-uppercase small fw-bold mb-2 opacity-75">Pemasukan Bulan Ini (Omzet)</h6>
                    <h2 class="fw-bold mb-0">Rp <?= number_format($omzet_bulan_ini, 0, ',', '.') ?></h2>
                    <small class="opacity-75">Total transaksi berhasil bulan <?= date('F') ?></small>
                    <i class="fas fa-wallet fa-5x position-absolute top-50 end-0 translate-middle-y me-3 opacity-25"></i>
                </div>
            </div>
        </div>
        
        <div class="col-md-6">
            <div class="card border-0 shadow-sm h-100 overflow-hidden bg-warning bg-gradient text-dark">
                <div class="card-body position-relative p-4">
                    <h6 class="text-uppercase small fw-bold mb-2 opacity-75">Estimasi Pengeluaran</h6>
                    <h2 class="fw-bold mb-0">Rp <?= number_format($estimasi_pengeluaran, 0, ',', '.') ?></h2>
                    <small class="opacity-75">Gaji, Komisi, Bonus, Reward (<?= date('F') ?>)</small>
                    <i class="fas fa-file-invoice-dollar fa-5x position-absolute top-50 end-0 translate-middle-y me-3 opacity-25"></i>
                </div>
            </div>
        </div>
        
    </div>
    <?php endif; ?>

    <div class="row g-3 mb-4">
        <div class="col-lg-3">
            <div class="card border-0 shadow-sm text-white <?= $css_gym ?> h-100">
                <div class="card-body text-center d-flex flex-column justify-content-center align-items-center p-4">
                    <div class="mb-3 animate__animated animate__pulse animate__infinite">
                        <i class="fas <?= $icon_gym ?> fa-4x"></i>
                    </div>
                    <h5 class="text-uppercase opacity-75 mb-1">Status Gym Saat Ini</h5>
                    <h1 class="fw-bold display-5 mb-2"><?= $status_gym ?></h1>
                    <span class="badge bg-white bg-opacity-25 rounded-pill px-3 py-2 fs-6">
                        <?= $total_latihan ?> Orang Latihan
                    </span>
                    <small class="mt-3 opacity-75 d-block">
                        (<?= $jml_member_inside ?> Member + <?= $jml_non_member ?> Tamu)
                    </small>
                </div>
            </div>
        </div>

        <div class="col-lg-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white py-3">
                    <h6 class="fw-bold mb-0 small text-uppercase"><i class="fas fa-id-badge me-2 text-primary"></i>Staff Standby</h6>
                </div>
                <div class="card-body overflow-auto custom-scroll" style="max-height: 300px;">
                    <h6 class="text-muted small fw-bold text-uppercase mb-2 sticky-top bg-white"><i class="fas fa-dumbbell me-1 text-info"></i>Trainer</h6>
                    <?php if(empty($list_pt)): ?>
                        <div class="text-center py-2 text-muted small bg-light rounded mb-3">Tidak ada trainer standby</div>
                    <?php else: ?>
                        <div class="d-flex flex-column gap-2 mb-3">
                            <?php foreach($list_pt as $pt): 
                                $foto = !empty($pt['foto']) && file_exists('assets/img/users/'.$pt['foto']) ? 'assets/img/users/'.$pt['foto'] : 'assets/img/default.png';
                            ?>
                            <div class="d-flex align-items-center list-item">
                                <img src="<?= $foto ?>" class="rounded-circle border shadow-sm" style="width: 32px; height: 32px; object-fit: cover;">
                                <div class="ms-2" style="line-height: 1.1;">
                                    <div class="fw-bold text-dark small text-truncate" style="max-width: 120px;"><?= $pt['nama_lengkap'] ?></div>
                                    <small class="text-muted" style="font-size: 0.65rem;">Trainer</small>
                                </div>
                                <span class="ms-auto badge bg-success badge-sm rounded-circle p-1" title="Online"> </span>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <h6 class="text-muted small fw-bold text-uppercase mb-2 sticky-top bg-white"><i class="fas fa-user-tie me-1 text-success"></i>Staff / Admin</h6>
                    <?php if(empty($list_staff)): ?>
                        <div class="text-center py-2 text-muted small bg-light rounded">Tidak ada staff standby</div>
                    <?php else: ?>
                        <div class="d-flex flex-column gap-2">
                            <?php foreach($list_staff as $st): 
                                $foto = !empty($st['foto']) && file_exists('assets/img/users/'.$st['foto']) ? 'assets/img/users/'.$st['foto'] : 'assets/img/default.png';
                            ?>
                            <div class="d-flex align-items-center list-item">
                                <img src="<?= $foto ?>" class="rounded-circle border shadow-sm" style="width: 32px; height: 32px; object-fit: cover;">
                                <div class="ms-2" style="line-height: 1.1;">
                                    <div class="fw-bold text-dark small text-truncate" style="max-width: 120px;"><?= $st['nama_lengkap'] ?></div>
                                    <small class="text-muted" style="font-size: 0.65rem;"><?= $st['jabatan'] ?? 'Staff' ?></small>
                                </div>
                                <span class="ms-auto badge bg-success badge-sm rounded-circle p-1" title="Online"> </span>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="col-lg-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <h6 class="fw-bold mb-0 small text-uppercase"><i class="fas fa-user-plus me-2 text-success"></i>New Member</h6>
                    <a href="index.php?page=profil_data" class="btn btn-sm btn-light text-muted small py-0" style="font-size: 0.65rem;">View All</a>
                </div>
                <div class="card-body overflow-auto custom-scroll" style="max-height: 300px;">
                    <?php if(empty($list_new_mem)): ?>
                        <div class="text-center py-5 text-muted small">Belum ada member baru</div>
                    <?php else: ?>
                        <div class="d-flex flex-column gap-2">
                            <?php foreach($list_new_mem as $nm): 
                                $foto = !empty($nm['foto']) && file_exists('assets/img/members/'.$nm['foto']) ? 'assets/img/members/'.$nm['foto'] : 'assets/img/default.png';
                            ?>
                            <div class="d-flex align-items-center list-item border-bottom border-light pb-2">
                                <img src="<?= $foto ?>" class="rounded-circle border shadow-sm" style="width: 35px; height: 35px; object-fit: cover;">
                                <div class="ms-2 flex-grow-1" style="line-height: 1.2;">
                                    <div class="fw-bold text-dark small text-truncate" style="max-width: 130px;"><?= $nm['nama'] ?></div>
                                    <small class="text-muted" style="font-size: 0.65rem;">
                                        Join: <?= date('d M Y', strtotime($nm['tgl_daftar'])) ?>
                                    </small>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="col-lg-3">
            <div class="row g-3 h-100 align-content-center">
                <div class="col-6 col-lg-12">
                    <div class="mini-info-card h-100 d-flex flex-column justify-content-center">
                        <div class="d-flex align-items-center mb-2">
                            <div class="icon-box-sm bg-danger bg-opacity-10 text-danger me-2"><i class="fas fa-birthday-cake"></i></div>
                            <small class="fw-bold text-muted" style="font-size: 0.7rem;">Ultah Hari Ini</small>
                        </div>
                        <?php if($d_ultah): ?>
                            <div class="fw-bold text-dark text-truncate"><?= $d_ultah['nama'] ?></div>
                            <small class="text-success small"><i class="fas fa-gift me-1"></i>Happy Birthday!</small>
                        <?php else: ?>
                            <div class="text-muted small fst-italic">Tidak ada</div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="col-6 col-lg-12">
                    <div class="mini-info-card h-100 d-flex flex-column justify-content-center">
                        <div class="d-flex align-items-center mb-2">
                            <div class="icon-box-sm bg-success bg-opacity-10 text-success me-2"><i class="fas fa-shopping-bag"></i></div>
                            <small class="fw-bold text-muted" style="font-size: 0.7rem;">Order Terakhir</small>
                        </div>
                        <?php if($d_last): ?>
                            <div class="fw-bold text-dark text-truncate"><?= $d_last['nama'] ?></div>
                            <small class="text-muted text-truncate d-block small"><i class="fas fa-check me-1"></i><?= $d_last['nama_paket'] ?></small>
                        <?php else: ?>
                            <div class="text-muted small fst-italic">Kosong</div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php if($_SESSION['role'] != 'Member'): ?>
        <?php
        // Data Chart Pendapatan 6 Bulan Terakhir
        $bulan_label = []; $total_income = [];
        for ($i = 5; $i >= 0; $i--) {
            $bln_num = date('m', strtotime("-$i months"));
            $thn_num = date('Y', strtotime("-$i months"));
            
            $bulan_label[] = date('M Y', strtotime("-$i months"));
            
            $q_inc = mysqli_query($conn, "SELECT SUM(total_bayar) as income FROM transaksi WHERE MONTH(tgl_bayar) = '$bln_num' AND YEAR(tgl_bayar) = '$thn_num'");
            $d_inc = mysqli_fetch_assoc($q_inc);
            $total_income[] = $d_inc['income'] ?? 0;
        }

        // Data Pie Chart Kategori Paket
        $q_pie = mysqli_query($conn, "SELECT p.kategori, COUNT(t.id_transaksi) as jumlah 
                                      FROM transaksi t 
                                      JOIN master_paket p ON t.paket_id = p.id 
                                      GROUP BY p.kategori");
        $pie_label = []; $pie_data = [];
        while($p = mysqli_fetch_assoc($q_pie)) { 
            // Bersihkan nama kategori
            $cat_name = ucwords(str_replace([',', '_'], ' & ', $p['kategori']));
            if(empty($cat_name)) $cat_name = "Umum";
            
            $pie_label[] = $cat_name; 
            $pie_data[] = $p['jumlah']; 
        }
        ?>
        <div class="row g-3">
            <div class="col-lg-8">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                        <h6 class="fw-bold mb-0"><i class="fas fa-chart-line me-2 text-primary"></i>Trend Pemasukan (6 Bulan)</h6>
                    </div>
                    <div class="card-body">
                        <canvas id="incomeChart" style="max-height: 300px; width: 100%;"></canvas>
                    </div>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-header bg-white py-3">
                        <h6 class="fw-bold mb-0"><i class="fas fa-chart-pie me-2 text-primary"></i>Komposisi Penjualan</h6>
                    </div>
                    <div class="card-body d-flex align-items-center justify-content-center">
                        <div style="width: 100%; height: 250px;">
                            <canvas id="packageChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <script>
            // --- FUNGSI RENDER CHART ---
            function renderCharts() {
                if (typeof Chart === 'undefined') return;

                // 1. Bar Chart Income
                const incomeCtx = document.getElementById('incomeChart');
                if(incomeCtx) {
                    new Chart(incomeCtx.getContext('2d'), { 
                        type: 'bar', 
                        data: { 
                            labels: <?= json_encode($bulan_label) ?>, 
                            datasets: [{ 
                                label: 'Pendapatan (Rp)', 
                                data: <?= json_encode($total_income) ?>, 
                                backgroundColor: 'rgba(13, 110, 253, 0.7)', 
                                borderColor: 'rgba(13, 110, 253, 1)',
                                borderWidth: 1,
                                borderRadius: 5
                            }] 
                        }, 
                        options: { 
                            responsive: true, 
                            maintainAspectRatio: false,
                            plugins: { legend: { display: false } },
                            scales: { y: { beginAtZero: true, ticks: { callback: function(value) { return 'Rp ' + value.toLocaleString(); } } } }
                        } 
                    });
                }

                // 2. Pie Chart Kategori
                const pieCtx = document.getElementById('packageChart');
                if(pieCtx) {
                    new Chart(pieCtx.getContext('2d'), { 
                        type: 'doughnut', 
                        data: { 
                            labels: <?= json_encode($pie_label) ?>, 
                            datasets: [{ 
                                data: <?= json_encode($pie_data) ?>, 
                                backgroundColor: ['#0d6efd', '#198754', '#ffc107', '#0dcaf0', '#d63384', '#6610f2'], 
                                borderWidth: 0 
                            }] 
                        }, 
                        options: { 
                            responsive: true, 
                            maintainAspectRatio: false,
                            plugins: { legend: { position: 'bottom', labels: { boxWidth: 12, font: { size: 11 } } } } 
                        } 
                    });
                }
            }

            // Lazy Load Chart.js Library
            if (typeof Chart === 'undefined') {
                var script = document.createElement('script');
                script.src = "https://cdn.jsdelivr.net/npm/chart.js";
                script.onload = renderCharts;
                document.head.appendChild(script);
            } else {
                renderCharts();
            }
        </script>
    <?php endif; ?> 

</div>

<div class="modal fade" id="modalInactive" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-body text-center p-5">
                <div class="mb-4 text-danger animate__animated animate__tada">
                    <i class="fas fa-ban fa-5x"></i>
                </div>
                <h3 class="fw-bold text-dark mb-2">Member Tidak Aktif!</h3>
                <p class="text-muted mb-4">
                    Halo! Masa aktif membership kamu sudah habis.<br>
                    Segera perpanjang agar bisa latihan lagi.
                </p>
                <div class="d-grid gap-2">
                    <a href="index.php?page=pembelian" class="btn btn-danger fw-bold py-2">
                        <i class="fas fa-shopping-cart me-2"></i>Beli Paket Sekarang
                    </a>
                    <button type="button" class="btn btn-light text-muted" data-bs-dismiss="modal">Nanti Saja</button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    // Logic Jam Digital
    if(typeof clockInterval !== 'undefined') clearInterval(clockInterval);
    var clockInterval = setInterval(() => {
        let el = document.getElementById('clock');
        if(el) {
            el.innerText = new Date().toLocaleTimeString('id-ID');
        }
    }, 1000);

    // Trigger Popup if Needed
    <?php if ($show_popup): ?>
    document.addEventListener("DOMContentLoaded", function() {
        var myModal = new bootstrap.Modal(document.getElementById('modalInactive'));
        myModal.show();
    });
    <?php endif; ?>
</script>