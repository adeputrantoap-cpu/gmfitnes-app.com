<?php
session_start();
include "config/koneksi.php";

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// 1. Cek Apakah User Login?
if (!isset($_SESSION['status']) || $_SESSION['status'] != "login") {
    header("location:login.php");
    exit;
}

// =======================================================================
// 1. FITUR AUTO LOGOUT (30 MENIT INACTIVE)
// =======================================================================
$timeout_duration = 1800; // 30 menit x 60 detik

if (isset($_SESSION['last_activity_timestamp'])) {
    $duration = time() - $_SESSION['last_activity_timestamp'];
    
    if ($duration > $timeout_duration) {
        // Hapus session database agar bersih
        $uid = $_SESSION['user_id'] ?? 0;
        $role = $_SESSION['role'] ?? '';
        
        if($uid > 0) {
            $table = ($role == 'Member') ? 'members' : 'users';
            mysqli_query($conn, "UPDATE $table SET session_id = NULL WHERE id = '$uid'");
        }

        session_unset();
        session_destroy();
        
        // Redirect ke login dengan pesan timeout
        header("location:login.php?pesan=timeout");
        exit;
    }
}

// Update waktu aktivitas terakhir (setiap kali user buka halaman/refresh)
$_SESSION['last_activity_timestamp'] = time(); 
// =======================================================================

// =======================================================================
// FITUR SINGLE DEVICE LOGIN (KICK PERANGKAT LAMA)
// =======================================================================
$sess_id_sekarang = session_id(); 

// Ambil ID User dari Session
$sess_u_id = 0;
$sess_role = $_SESSION['role'] ?? '';

if(isset($_SESSION['user_id'])) $sess_u_id = $_SESSION['user_id'];
elseif(isset($_SESSION['id'])) $sess_u_id = $_SESSION['id'];
elseif(isset($_SESSION['id_member'])) $sess_u_id = $_SESSION['id_member'];
elseif(isset($_SESSION['id_user'])) $sess_u_id = $_SESSION['id_user'];

if ($sess_u_id > 0) {
    if ($sess_role == 'Member') {
        $q_cek_ses = mysqli_query($conn, "SELECT session_id, primary_device_token FROM members WHERE id='$sess_u_id'");
    } else {
        $q_cek_ses = mysqli_query($conn, "SELECT session_id, primary_device_token FROM users WHERE id='$sess_u_id'");
    }

    $d_cek_ses = mysqli_fetch_assoc($q_cek_ses);
    $db_session = $d_cek_ses['session_id'] ?? '';
    $db_primary = $d_cek_ses['primary_device_token'] ?? ''; 

    // LOGIKA KICK: Beda Session ID atau Token dihapus Admin
    if ((!empty($db_session) && $db_session !== $sess_id_sekarang) || empty($db_primary)) {
        
        session_unset();
        session_destroy();
        
        ?>
        <!DOCTYPE html>
        <html lang="id">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Sesi Berakhir</title>
            <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600&display=swap" rel="stylesheet">
            <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
            <style>
                body { font-family: 'Inter', sans-serif; background-color: #f8f9fa; height: 100vh; margin: 0; display: flex; justify-content: center; align-items: center; }
            </style>
        </head>
        <body>
            <script>
                document.addEventListener("DOMContentLoaded", function() {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Akses Diambil Alih',
                        html: '<p style="color:#555;">Akun Anda login di perangkat lain atau sesi telah direset.</p>',
                        allowOutsideClick: false,
                        allowEscapeKey: false,
                        confirmButtonColor: '#0d6efd',
                        confirmButtonText: 'Oke, Mengerti',
                        backdrop: 'rgba(0,0,0,0.8)'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            window.location = 'login.php';
                        }
                    });
                });
            </script>
        </body>
        </html>
        <?php
        exit; 
    }
}
// =======================================================================

// 2. Ambil Pengaturan Aplikasi
$qSet = mysqli_query($conn, "SELECT nama_gym, logo FROM setting_apps WHERE id = 1");
$appSetting = mysqli_fetch_assoc($qSet);

$appName  = $appSetting['nama_gym'] ?? 'GM Fitness';
$logoFile = $appSetting['logo'] ?? '';
$logoPath = 'assets/img/' . $logoFile;
$hasLogo  = (!empty($logoFile) && file_exists($logoPath));
$initials = strtoupper(substr($appName, 0, 2));

// 3. Setup Role & Halaman
$page = isset($_GET['page']) ? $_GET['page'] : 'dashboard';
$user_role = $_SESSION['role'] ?? 'Staff'; 

// --- DAFTAR HALAMAN (WHITELIST) ---
$allowed_pages = [
    'dashboard', 'setting_akun', 
    'reset_password', 'new_password',
    'profil_daftar', 'profil_data', 'profil_edit', 'profil_detail', 'profil_body',
    'pembelian', 'transaksi_pending', 
    'membership', 'jadwal', 'training'
];

// Halaman Karyawan
if ($user_role !== 'Member') {
    $staff_pages = [
        'karyawan', 'karyawan_tambah', 'karyawan_edit', 'karyawan_detail', 
        'karyawan_komisi', 'reward', 'kinerja',
        'master_paket', 'master_item', 
        'transaksi', 
        'laporan_keuangan', 'laporan_membership', 'laporan_program', 'laporan_kinerja', 
        'checkin', 'rekap_kehadiran',
        // [UPDATE] Menambahkan halaman non_member_data ke whitelist
        'non_member_input', 'non_member_riwayat', 'non_member_data'
    ]; 
    $allowed_pages = array_merge($allowed_pages, $staff_pages);
}

// Halaman Admin
if ($user_role === 'Super Admin' || $user_role === 'Admin') {
    $admin_access = [
        'setting_general', 'setting_user', 'setting_reward',
        'setting_shift', 'setting_log', 'setting_info', 'setting_finance'
    ];
    $allowed_pages = array_merge($allowed_pages, $admin_access);
}

// Validasi Keamanan URL
if (!preg_match('/^[a-zA-Z0-9_]+$/', $page) || !in_array($page, $allowed_pages)) {
    $page = 'dashboard'; 
}

// Cek Request AJAX
$is_ajax = isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest';

if ($is_ajax) {
    $path = "pages/" . $page . ".php";
    if (file_exists($path)) { include $path; } 
    else { echo "<div class='alert alert-warning'>Halaman tidak ditemukan.</div>"; }
    exit;
}

header("X-XSS-Protection: 1; mode=block");
header("X-Frame-Options: SAMEORIGIN");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($appName) ?> - Management System</title>
    
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" />

    <style>
        :root { --sidebar-width: 260px; --text-dark: #343a40; }
        html { font-size: 13px; }
        body { background-color: #f4f7f6; font-family: 'Inter', sans-serif; overflow-x: hidden; color: var(--text-dark); }
        .sidebar { width: var(--sidebar-width); height: 100vh; position: fixed; background: linear-gradient(160deg, #002244 0%, #00509d 100%); color: #fff; overflow-y: auto; z-index: 1050; transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1); left: 0; box-shadow: 4px 0 15px rgba(0,0,0,0.1); font-size: 1rem; }
        .sidebar.closed { margin-left: calc(var(--sidebar-width) * -1); }
        .brand { padding: 25px; font-weight: 800; font-size: 1.2rem; color: #fff; border-bottom: 1px solid rgba(255,255,255,0.1); display: flex; align-items: center; background: rgba(0,0,0,0.1); overflow: hidden; white-space: nowrap; }
        .brand img { max-height: 40px; width: auto; margin-right: 12px; object-fit: contain; }
        .brand-initial { width: 40px; height: 40px; background: rgba(255,255,255,0.2); color: #fff; border-radius: 8px; display: flex; align-items: center; justify-content: center; font-weight: bold; font-size: 16px; margin-right: 12px; border: 1px solid rgba(255,255,255,0.3); flex-shrink: 0; }
        .sidebar .nav-link { color: rgba(255,255,255,0.8); padding: 14px 25px; display: flex; align-items: center; transition: all 0.2s; text-decoration: none; font-size: 0.95rem; font-weight: 500; border-left: 4px solid transparent; }
        .sidebar .nav-link:hover { color: #fff; background: rgba(255,255,255,0.1); padding-left: 30px; }
        .sidebar .nav-link.active { background: #ffffff; color: #002244; border-left: 4px solid #3fa9f5; font-weight: 700; box-shadow: 0 4px 10px rgba(0,0,0,0.1); border-radius: 0 30px 30px 0; margin-right: 15px; }
        .sidebar .nav-link i { width: 25px; font-size: 1.1rem; text-align: center; margin-right: 12px; }
        .sidebar .chevron { transition: transform 0.3s; margin-left: auto; font-size: 0.7rem; opacity: 0.7; }
        .sidebar .nav-link[aria-expanded="true"] .chevron { transform: rotate(180deg); }
        .submenu-container { background: rgba(0,0,0,0.2); }
        .submenu-container .nav-link { padding-left: 55px; font-size: 0.9rem; }
        .submenu-container .nav-link.active { background: rgba(255,255,255,0.15); color: #fff; border-left: 4px solid #fff; border-radius: 0; margin-right: 0; }
        .main-content { margin-left: var(--sidebar-width); padding: 25px; min-height: 100vh; transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1); }
        .main-content.expanded { margin-left: 0; }
        
        .top-navbar { background: #ffffff; border-radius: 10px; padding: 8px 25px; display: flex; align-items: center; justify-content: space-between; margin-bottom: 25px; box-shadow: 0 4px 6px rgba(0,0,0,0.02); border: 1px solid #eef0f3; min-height: 70px; }
        .dropdown-toggle::after { display: none; }
        .nav-profile-img { width: 40px; height: 40px; border-radius: 50%; object-fit: cover; border: 2px solid #e9ecef; }
        
        #page-loader { position: fixed; top: 0; left: 0; width: 100%; height: 3px; background: transparent; z-index: 9999; }
        #page-loader .bar { width: 0; height: 100%; background: #0d6efd; transition: width 0.2s; }

        @media (max-width: 991.98px) {
            .sidebar { margin-left: calc(var(--sidebar-width) * -1); }
            .sidebar.active { margin-left: 0; }
            .main-content { margin-left: 0; }
            .overlay { display: none; position: fixed; width: 100vw; height: 100vh; background: rgba(0,0,0,0.5); z-index: 1045; }
            .overlay.active { display: block; }
        }
    </style>
</head>
<body>
    <div id="page-loader"><div class="bar"></div></div>
    <div class="overlay" id="overlay" onclick="toggleSidebarMobile()"></div>

    <div class="sidebar" id="sidebar">
        <div class="brand">
            <?php if ($hasLogo): ?> <img src="<?= $logoPath ?>" alt="Logo"> <?php else: ?> <div class="brand-initial"><?= $initials ?></div> <?php endif; ?>
            <span><?= htmlspecialchars($appName) ?></span>
        </div>
        
        <nav class="nav flex-column mt-3" id="sidebarMenu">
            
            <a href="index.php?page=dashboard" class="nav-link ajax-link <?= $page == 'dashboard' ? 'active' : '' ?>">
                <i class="fas fa-th-large"></i> Dashboard
            </a>
            
            <?php $menu_profil = ['profil_daftar', 'profil_data', 'profil_edit', 'profil_detail', 'profil_body']; ?>
            <div>
                <a class="nav-link <?= in_array($page, $menu_profil) ? 'active' : 'collapsed' ?>" 
                   data-bs-toggle="collapse" href="#submenuProfil" role="button" aria-expanded="<?= in_array($page, $menu_profil) ? 'true' : 'false' ?>">
                    <i class="fas fa-user-circle"></i> Profile <i class="fas fa-chevron-down chevron"></i>
                </a>
                <div class="collapse <?= in_array($page, $menu_profil) ? 'show' : '' ?> submenu-container" id="submenuProfil" data-bs-parent="#sidebarMenu">
                    <?php if(in_array($user_role, ['Super Admin', 'Admin', 'Staff'])): ?>
                        <a href="index.php?page=profil_daftar" class="nav-link ajax-link <?= $page == 'profil_daftar' ? 'active' : '' ?>"><small>Daftar Member</small></a>
                    <?php endif; ?>
                    <a href="index.php?page=profil_data" class="nav-link ajax-link <?= $page == 'profil_data' ? 'active' : '' ?>"><small>Data Member</small></a>
                    <?php if($user_role == 'Member'): ?>
                        <a href="index.php?page=profil_body" class="nav-link ajax-link <?= $page == 'profil_body' ? 'active' : '' ?>"><small>Body Analytic</small></a>
                    <?php endif; ?>
                </div>
            </div>

            <?php $menu_membership = ['membership', 'jadwal', 'training']; ?>
            <div>
                <a class="nav-link <?= in_array($page, $menu_membership) ? 'active' : 'collapsed' ?>" 
                   data-bs-toggle="collapse" href="#submenuMembership" role="button" aria-expanded="<?= in_array($page, $menu_membership) ? 'true' : 'false' ?>">
                    <i class="fas fa-id-card"></i> Membership <i class="fas fa-chevron-down chevron"></i>
                </a>
                <div class="collapse <?= in_array($page, $menu_membership) ? 'show' : '' ?> submenu-container" id="submenuMembership" data-bs-parent="#sidebarMenu">
                    <a href="index.php?page=membership" class="nav-link ajax-link <?= $page == 'membership' ? 'active' : '' ?>"><small>Data Membership</small></a>
                    <a href="index.php?page=jadwal" class="nav-link ajax-link <?= $page == 'jadwal' ? 'active' : '' ?>"><small>Jadwal</small></a>
                    <a href="index.php?page=training" class="nav-link ajax-link <?= $page == 'training' ? 'active' : '' ?>"><small>Training</small></a>
                </div>
            </div>

            <?php if($user_role != 'Member'): ?>
            
            <?php $menu_non_member = ['non_member_input', 'non_member_riwayat', 'non_member_data']; ?>
            <div>
                <a class="nav-link <?= in_array($page, $menu_non_member) ? 'active' : 'collapsed' ?>" 
                    data-bs-toggle="collapse" href="#submenuNonMember" role="button" aria-expanded="<?= in_array($page, $menu_non_member) ? 'true' : 'false' ?>">
                    <i class="fas fa-user-clock"></i> Non Member <i class="fas fa-chevron-down chevron"></i>
                </a>
                <div class="collapse <?= in_array($page, $menu_non_member) ? 'show' : '' ?> submenu-container" id="submenuNonMember" data-bs-parent="#sidebarMenu">
                    <a href="index.php?page=non_member_input" class="nav-link ajax-link <?= $page == 'non_member_input' ? 'active' : '' ?>"><small>Input Non Member</small></a>
                    <a href="index.php?page=non_member_riwayat" class="nav-link ajax-link <?= $page == 'non_member_riwayat' ? 'active' : '' ?>"><small>Riwayat Kunjungan</small></a>
                    <a href="index.php?page=non_member_data" class="nav-link ajax-link <?= $page == 'non_member_data' ? 'active' : '' ?>"><small>Database Non Member</small></a>
                </div>
            </div>

            <?php $menu_hadir = ['checkin', 'rekap_kehadiran']; ?>
            <div>
                <a class="nav-link <?= in_array($page, $menu_hadir) ? 'active' : 'collapsed' ?>" 
                    data-bs-toggle="collapse" href="#submenuKehadiran" role="button" aria-expanded="<?= in_array($page, $menu_hadir) ? 'true' : 'false' ?>">
                    <i class="fas fa-clock"></i> Kehadiran <i class="fas fa-chevron-down chevron"></i>
                </a>
                <div class="collapse <?= in_array($page, $menu_hadir) ? 'show' : '' ?> submenu-container" id="submenuKehadiran" data-bs-parent="#sidebarMenu">
                    <a href="index.php?page=checkin" class="nav-link ajax-link <?= $page == 'checkin' ? 'active' : '' ?>"><small>Scan & Check In</small></a>
                    <a href="index.php?page=rekap_kehadiran" class="nav-link ajax-link <?= $page == 'rekap_kehadiran' ? 'active' : '' ?>"><small>Rekap Kehadiran</small></a>
                </div>
            </div>

            <?php $menu_sales = ['pembelian', 'master_paket', 'master_item', 'transaksi', 'transaksi_pending']; ?>
            <div>
                <a class="nav-link <?= in_array($page, $menu_sales) ? 'active' : 'collapsed' ?>" 
                data-bs-toggle="collapse" href="#submenuSales" role="button" aria-expanded="<?= in_array($page, $menu_sales) ? 'true' : 'false' ?>">
                    <i class="fas fa-shopping-cart"></i> Penjualan <i class="fas fa-chevron-down chevron"></i>
                </a>
                <div class="collapse <?= in_array($page, $menu_sales) ? 'show' : '' ?> submenu-container" id="submenuSales" data-bs-parent="#sidebarMenu">
                    <a href="index.php?page=pembelian" class="nav-link ajax-link <?= $page == 'pembelian' ? 'active' : '' ?>"><small>Pembelian Paket/Item</small></a>
                    <a href="index.php?page=transaksi" class="nav-link ajax-link <?= $page == 'transaksi' ? 'active' : '' ?>"><small>Riwayat Transaksi</small></a>
                    <a href="index.php?page=transaksi_pending" class="nav-link ajax-link <?= $page == 'transaksi_pending' ? 'active' : '' ?>"><small>Pending Transaksi</small></a>
                    <a href="index.php?page=master_paket" class="nav-link ajax-link <?= $page == 'master_paket' ? 'active' : '' ?>"><small>Master Paket</small></a>
                    <a href="index.php?page=master_item" class="nav-link ajax-link <?= $page == 'master_item' ? 'active' : '' ?>"><small>Master Produk/Item</small></a>
                </div>
            </div>

            <?php $menu_laporan = ['laporan_keuangan', 'laporan_membership', 'laporan_program', 'laporan_kinerja']; ?>
            <div>
                <a class="nav-link <?= in_array($page, $menu_laporan) ? 'active' : 'collapsed' ?>" 
                   data-bs-toggle="collapse" href="#submenuLaporan" role="button" aria-expanded="<?= in_array($page, $menu_laporan) ? 'true' : 'false' ?>">
                    <i class="fas fa-file-invoice-dollar"></i> Laporan <i class="fas fa-chevron-down chevron"></i>
                </a>
                <div class="collapse <?= in_array($page, $menu_laporan) ? 'show' : '' ?> submenu-container" id="submenuLaporan" data-bs-parent="#sidebarMenu">
                    <a href="index.php?page=laporan_keuangan" class="nav-link ajax-link <?= $page == 'laporan_keuangan' ? 'active' : '' ?>"><small>Keuangan</small></a>
                    <a href="index.php?page=laporan_membership" class="nav-link ajax-link <?= $page == 'laporan_membership' ? 'active' : '' ?>"><small>Membership</small></a>
                    <a href="index.php?page=laporan_program" class="nav-link ajax-link <?= $page == 'laporan_program' ? 'active' : '' ?>"><small>Program</small></a>
                    <a href="index.php?page=laporan_kinerja" class="nav-link ajax-link <?= $page == 'laporan_kinerja' ? 'active' : '' ?>"><small>Kinerja Karyawan</small></a>
                </div>
            </div>

            <?php $menu_karyawan = ['karyawan', 'kinerja', 'reward', 'karyawan_komisi']; ?>
            <div>
                <a class="nav-link <?= in_array($page, $menu_karyawan) ? 'active' : 'collapsed' ?>" 
                   data-bs-toggle="collapse" href="#submenuKaryawan" role="button" aria-expanded="<?= in_array($page, $menu_karyawan) ? 'true' : 'false' ?>">
                    <i class="fas fa-users-cog"></i> Karyawan <i class="fas fa-chevron-down chevron"></i>
                </a>
                <div class="collapse <?= in_array($page, $menu_karyawan) ? 'show' : '' ?> submenu-container" id="submenuKaryawan" data-bs-parent="#sidebarMenu">
                    <a href="index.php?page=karyawan" class="nav-link ajax-link ps-5 <?= $page == 'karyawan' ? 'active' : '' ?>"><small>Data Karyawan</small></a>
                    <?php if(in_array($user_role, ['Super Admin', 'Admin', 'Trainer', 'Personal Trainer'])): ?>
                        <a href="index.php?page=kinerja" class="nav-link ajax-link ps-5 <?= $page == 'kinerja' ? 'active' : '' ?>"><small>Kinerja</small></a>
                    <?php endif; ?>
                    <a href="index.php?page=reward" class="nav-link ajax-link ps-5 <?= $page == 'reward' ? 'active' : '' ?>"><small>Reward</small></a>
                    <a href="index.php?page=karyawan_komisi" class="nav-link ajax-link ps-5 <?= $page == 'karyawan_komisi' ? 'active' : '' ?>"><small>Gaji/Komisi</small></a>
                </div>
            </div>

            <?php endif; ?>
            <?php if($user_role == 'Member'): ?>
            <div>
                <a class="nav-link <?= in_array($page, ['pembelian', 'transaksi_pending']) ? 'active' : 'collapsed' ?>" 
                   data-bs-toggle="collapse" href="#submenuSalesMember" role="button" aria-expanded="false">
                    <i class="fas fa-shopping-cart"></i> Pembelian <i class="fas fa-chevron-down chevron"></i>
                </a>
                <div class="collapse <?= in_array($page, ['pembelian', 'transaksi_pending']) ? 'show' : '' ?> submenu-container" id="submenuSalesMember" data-bs-parent="#sidebarMenu">
                    <a href="index.php?page=pembelian" class="nav-link ajax-link <?= $page == 'pembelian' ? 'active' : '' ?>"><small>Pembelian Paket</small></a>
                    <a href="index.php?page=transaksi_pending" class="nav-link ajax-link <?= $page == 'transaksi_pending' ? 'active' : '' ?>"><small>Status Pesanan</small></a>
                </div>
            </div>
            <?php endif; ?>

            <?php if($user_role == 'Super Admin' || $user_role == 'Admin'): ?>
            <?php $menu_setting = ['setting_general', 'setting_user', 'setting_finance', 'setting_reward', 'setting_info']; ?>
            <div>
                <a class="nav-link <?= in_array($page, $menu_setting) ? 'active' : 'collapsed' ?>" 
                   data-bs-toggle="collapse" href="#submenuSetting" role="button" aria-expanded="<?= in_array($page, $menu_setting) ? 'true' : 'false' ?>">
                    <i class="fas fa-sliders-h"></i> Settings <i class="fas fa-chevron-down chevron"></i>
                </a>
                <div class="collapse <?= in_array($page, $menu_setting) ? 'show' : '' ?> submenu-container" id="submenuSetting" data-bs-parent="#sidebarMenu">
                    <a href="index.php?page=setting_general" class="nav-link ajax-link ps-5 <?= $page == 'setting_general' ? 'active' : '' ?>"><small>General</small></a>
                    <a href="index.php?page=setting_user" class="nav-link ajax-link ps-5 <?= $page == 'setting_user' ? 'active' : '' ?>"><small>User Management</small></a>
                    <a href="index.php?page=setting_finance" class="nav-link ajax-link ps-5 <?= $page == 'setting_finance' ? 'active' : '' ?>"><small>Finance</small></a>
                    <a href="index.php?page=setting_reward" class="nav-link ajax-link ps-5 <?= $page == 'setting_reward' ? 'active' : '' ?>"><small>Konfigurasi Reward</small></a>
                    <a href="index.php?page=setting_info" class="nav-link ajax-link ps-5 <?= $page == 'setting_info' ? 'active' : '' ?>"><small>Info Dashboard</small></a>
                </div>
            </div>
            <?php endif; ?>

            </nav>
    </div>

    <div class="main-content" id="mainContent">
        <div class="top-navbar">
            <div class="d-flex align-items-center">
                <button class="btn btn-light border me-3 text-secondary" id="btnToggleSidebar"><i class="fas fa-bars"></i></button>
                <h5 class="mb-0 fw-bold text-dark d-none d-md-block" id="pageTitle"><?= ucwords(str_replace('_', ' ', $page)) ?></h5>
            </div>
            
            <div class="d-flex align-items-center">
                <?php 
                    $nama_display = $_SESSION['nama_lengkap'] ?? $_SESSION['nama'] ?? 'User';
                    $role_session = $_SESSION['role'] ?? 'Guest';
                    
                    $id_session = 0;
                    if(!empty($_SESSION['user_id'])) $id_session = $_SESSION['user_id'];
                    elseif(!empty($_SESSION['id'])) $id_session = $_SESSION['id'];
                    elseif(!empty($_SESSION['id_member'])) $id_session = $_SESSION['id_member'];
                    elseif(!empty($_SESSION['id_user'])) $id_session = $_SESSION['id_user'];

                    if ($id_session == 0 && !empty($_SESSION['username'])) {
                        $sess_username = mysqli_real_escape_string($conn, $_SESSION['username']);
                        if ($role_session == 'Member') {
                            $q_get = mysqli_query($conn, "SELECT id FROM members WHERE username='$sess_username'");
                        } else {
                            $q_get = mysqli_query($conn, "SELECT id FROM users WHERE username='$sess_username'");
                        }
                        if ($q_get && mysqli_num_rows($q_get) > 0) {
                            $d_get = mysqli_fetch_assoc($q_get);
                            $id_session = $d_get['id']; 
                        }
                    }

                    $foto_src = 'assets/img/default.png';
                    
                    $link_detail_profil = "#"; 
                    $link_edit_profil   = "#";
                    
                    if ($role_session === 'Member') {
                        $q_nav = mysqli_query($conn, "SELECT nama, foto FROM members WHERE id = '$id_session'");
                        if ($q_nav && mysqli_num_rows($q_nav) > 0) {
                            $d_nav = mysqli_fetch_assoc($q_nav);
                            $nama_display = $d_nav['nama'];
                            if (!empty($d_nav['foto']) && file_exists('assets/img/members/' . $d_nav['foto'])) {
                                $foto_src = 'assets/img/members/' . $d_nav['foto'];
                            }
                        }
                        $link_detail_profil = "index.php?page=profil_detail&id=" . $id_session;
                        $link_edit_profil   = "index.php?page=profil_edit&id=" . $id_session;

                    } else {
                        $q_nav = mysqli_query($conn, "SELECT nama_lengkap, foto, role FROM users WHERE id = '$id_session'");
                        if ($q_nav && mysqli_num_rows($q_nav) > 0) {
                            $d_nav = mysqli_fetch_assoc($q_nav);
                            $nama_display = $d_nav['nama_lengkap'];
                            $role_session = $d_nav['role']; 
                            if (!empty($d_nav['foto']) && file_exists('assets/img/users/' . $d_nav['foto'])) {
                                $foto_src = 'assets/img/users/' . $d_nav['foto'];
                            }
                        }
                        $link_detail_profil = "index.php?page=karyawan_detail&id=" . $id_session;
                        $link_edit_profil   = "index.php?page=karyawan_edit&id=" . $id_session; 
                    }
                    
                    $foto_src .= "?v=" . time(); 
                ?>
                
                <div class="dropdown">
                    <a href="#" class="d-flex align-items-center text-decoration-none dropdown-toggle p-2 rounded hover-bg-light" id="userDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                        <div class="text-end me-3">
                            <div class="fw-bold text-dark small mb-0"><?= htmlspecialchars($nama_display) ?></div>
                            <div class="text-muted small" style="font-size: 0.75rem;"><?= htmlspecialchars($role_session) ?></div>
                        </div>
                        <img src="<?= $foto_src ?>" class="nav-profile-img shadow-sm" onerror="this.onerror=null; this.src='assets/img/default.png';">
                    </a>
                    
                    <ul class="dropdown-menu dropdown-menu-end shadow border-0 rounded-3 mt-2" aria-labelledby="userDropdown" style="min-width: 220px;">
                        <li><h6 class="dropdown-header text-uppercase small text-muted">User Menu</h6></li>
                        
                        <li>
                            <a class="dropdown-item py-2 ajax-link" href="<?= $link_detail_profil ?>">
                                <i class="fas fa-user me-2 text-primary w-25"></i> Detail Profil
                            </a>
                        </li>
                        
                        <li>
                            <a class="dropdown-item py-2 ajax-link" href="<?= $link_edit_profil ?>">
                                <i class="fas fa-pen-to-square me-2 text-warning w-25"></i> Edit Profil
                            </a>
                        </li>

                        <?php if($role_session === 'Member'): ?>
                        <li>
                            <a class="dropdown-item py-2 ajax-link" href="index.php?page=profil_body&id=<?= $id_session ?>">
                                <i class="fas fa-chart-line me-2 text-info w-25"></i> Body Analytic
                            </a>
                        </li>
                        <?php endif; ?>
                        
                        <li>
                            <a class="dropdown-item py-2 ajax-link" href="index.php?page=setting_akun">
                                <i class="fas fa-cog me-2 text-secondary w-25"></i> Pengaturan Akun
                            </a>
                        </li>
                        
                        <li><hr class="dropdown-divider"></li>
                        
                        <li>
                            <a class="dropdown-item py-2 text-danger fw-bold" href="javascript:void(0)" onclick="logoutConfirm()">
                                <i class="fas fa-sign-out-alt me-2 w-25"></i> Logout
                            </a>
                        </li>
                    </ul>
                </div>
            </div>
        </div>

        <div class="text-dark" id="pageContainer">
            <?php 
                $path = "pages/" . $page . ".php";
                if (file_exists($path)) { include $path; } 
                else { echo "<div class='alert alert-warning text-center shadow-sm border-0 p-5 text-dark'><h4 class='fw-bold'><i class='fas fa-exclamation-triangle me-2'></i>Halaman Tidak Ditemukan</h4><p class='mb-0'>File <b>pages/$page.php</b> belum dibuat.</p></div>"; }
            ?>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script>
        $(document).ready(function() {
            if ($('.select2').length) { $('.select2').select2({ theme: 'bootstrap-5', width: '100%' }); }
            
            $('#btnToggleSidebar').click(function() {
                const width = window.innerWidth;
                if (width >= 992) { $('#sidebar').toggleClass('closed'); $('#mainContent').toggleClass('expanded'); } 
                else { $('#sidebar').toggleClass('active'); $('#overlay').toggleClass('active'); }
            });

            // LOGIKA AJAX NAVIGATION
            $(document).on('click', '.ajax-link', function(e) {
                e.preventDefault(); 
                let url = $(this).attr('href');
                let pageName = $(this).text().trim();
                
                $('#page-loader .bar').width('30%');
                $('#pageContainer').css('opacity', '0.5');

                $('.sidebar .nav-link').removeClass('active'); 
                
                // Set Active Sidebar jika URL cocok
                let sidebarLink = $('.sidebar .nav-link[href="'+url+'"]');
                if(sidebarLink.length > 0) {
                     let parentCollapse = sidebarLink.closest('.collapse');
                    if(parentCollapse.length > 0) {
                       parentCollapse.prev('.nav-link').addClass('active'); 
                       sidebarLink.addClass('active'); 
                    } else {
                       sidebarLink.addClass('active'); 
                    }
                }

                $.ajax({
                    url: url,
                    type: 'GET',
                    success: function(response) {
                        $('#pageContainer').html(response).css('opacity', '1');
                        $('#pageTitle').text(pageName); 
                        window.history.pushState({path: url}, '', url);
                        
                        if ($('.select2').length) { 
                            if (typeof $.fn.select2 === 'function') {
                                $('.select2').select2({ theme: 'bootstrap-5', width: '100%' }); 
                            } else {
                                $.getScript("https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js", function() {
                                    $('.select2').select2({ theme: 'bootstrap-5', width: '100%' });
                                });
                            }
                        }
                        
                        $('#page-loader .bar').width('100%');
                        setTimeout(() => { $('#page-loader .bar').width('0'); }, 300);

                        if ($(window).width() < 992) { toggleSidebarMobile(); }
                    },
                    error: function() {
                        $('#pageContainer').html('<div class="alert alert-danger">Gagal memuat halaman.</div>').css('opacity', '1');
                        $('#page-loader .bar').width('0');
                    }
                });
            });

            window.onpopstate = function(e) {
                if(e.state) { location.reload(); } 
            };
        });

        function toggleSidebarMobile() { $('#sidebar').removeClass('active'); $('#overlay').removeClass('active'); }
        
        function logoutConfirm() {
            Swal.fire({ title: 'Konfirmasi Logout', text: "Anda yakin ingin keluar dari sistem?", icon: 'question', showCancelButton: true, confirmButtonColor: '#dc3545', cancelButtonColor: '#6c757d', confirmButtonText: 'Ya, Keluar', cancelButtonText: 'Batal' }).then((result) => { if (result.isConfirmed) window.location.href = 'logout.php'; });
        }
        
    </script>
    <script>
        // Cek status sesi setiap 5 detik
        setInterval(function() {
            fetch('cek_session_status.php')
            .then(response => response.json())
            .then(data => {
                if (data.status === 'password_changed') {
                    Swal.fire({
                        icon: 'error',
                        title: 'Sesi Berakhir',
                        html: 'Password akun Anda telah diubah oleh Admin.<br>Silakan login kembali dengan password baru.',
                        allowOutsideClick: false,
                        confirmButtonText: 'Login Ulang',
                        confirmButtonColor: '#d33'
                    }).then(() => {
                        window.location.href = 'login.php'; 
                    });
                } 
                if (data.status === 'device_removed') {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Sesi Berakhir',
                        html: 'Perangkat Anda telah direset oleh Admin.<br>Silakan login kembali.',
                        allowOutsideClick: false,
                        confirmButtonText: 'Oke, Mengerti',
                        confirmButtonColor: '#0d6efd'
                    }).then(() => {
                        window.location.href = 'login.php?msg=device_removed'; 
                    });
                }
                else if (data.status === 'kicked') {
                    location.reload(); 
                } 
                else if (data.status === 'logout') {
                    location.reload(); 
                }
            })
            .catch(error => {
                // Silent error
            });
        }, 5000); 
    </script>
</body>
</html>