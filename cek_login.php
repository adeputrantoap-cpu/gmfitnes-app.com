<?php
// ============================================================
// CEK LOGIN - DENGAN DETEKSI NAMA DEVICE (USER AGENT)
// ============================================================
error_reporting(0);
ini_set('display_errors', 0);

session_start();

if (!file_exists("config/koneksi.php")) {
    die(json_encode(['status' => 'error', 'message' => 'File config/koneksi.php tidak ditemukan!']));
}

require_once "config/koneksi.php";
header('Content-Type: application/json');

// --- HELPER: DETEKSI NAMA DEVICE ---
function getDeviceName() {
    $userAgent = $_SERVER['HTTP_USER_AGENT'];
    $os = "Unknown OS";
    $browser = "Unknown Browser";

    // Cek OS
    if (preg_match('/android/i', $userAgent)) { $os = 'Android'; }
    elseif (preg_match('/iphone|ipad|ipod/i', $userAgent)) { $os = 'iOS'; }
    elseif (preg_match('/windows/i', $userAgent)) { $os = 'Windows'; }
    elseif (preg_match('/macintosh|mac os/i', $userAgent)) { $os = 'Mac'; }
    elseif (preg_match('/linux/i', $userAgent)) { $os = 'Linux'; }

    // Cek Browser
    if (preg_match('/MSIE/i', $userAgent) && !preg_match('/Opera/i', $userAgent)) { $browser = 'Internet Explorer'; }
    elseif (preg_match('/Firefox/i', $userAgent)) { $browser = 'Firefox'; }
    elseif (preg_match('/Chrome/i', $userAgent)) { $browser = 'Chrome'; }
    elseif (preg_match('/Safari/i', $userAgent)) { $browser = 'Safari'; }
    elseif (preg_match('/Opera/i', $userAgent)) { $browser = 'Opera'; }
    elseif (preg_match('/Netscape/i', $userAgent)) { $browser = 'Netscape'; }
    elseif (preg_match('/Edge/i', $userAgent)) { $browser = 'Edge'; }

    return "$os - $browser";
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = mysqli_real_escape_string($conn, trim($_POST['username']));
    $password = $_POST['password'];
    $client_token = isset($_POST['device_token']) ? $_POST['device_token'] : ''; 
    $force_logout = (isset($_POST['force_logout']) && $_POST['force_logout'] == 'true'); 

    // --- FUNGSI LOGIN SUKSES ---
    function process_login_success($row, $table, $client_token, $conn) {
        $uid = $row['id'];
        session_regenerate_id(true);
        $sid = session_id();
        
        $_SESSION['status']        = "login";
        $_SESSION['user_id']       = $uid;
        $_SESSION['username']      = $row['username'];
        $_SESSION['foto']          = $row['foto'];
        $_SESSION['last_activity'] = time();

        if($table == 'members') {
            $_SESSION['role']         = 'Member';
            $_SESSION['nama_lengkap'] = $row['nama'];
            $_SESSION['member_id']    = $row['member_id'];
        } else {
            $_SESSION['role']         = $row['role'];
            $_SESSION['nama_lengkap'] = $row['nama_lengkap'];
            $_SESSION['karyawan_id']  = $row['karyawan_id'];
        }

        // Ambil Nama Device Saat Ini
        $device_name_now = getDeviceName();

        // Update Database
        $sql_update = "UPDATE $table SET 
                       session_id = '$sid', 
                       current_device_token = '$client_token',
                       last_activity = NOW() "; 
                       
        // LOGIKA PENYIMPANAN DEVICE UTAMA & NAMANYA
        // Jika User belum punya HP Utama, simpan Token DAN Namanya
        if (empty($row['primary_device_token'])) {
            $sql_update .= ", primary_device_token = '$client_token', primary_device_name = '$device_name_now' ";
        }
        
        $sql_update .= " WHERE id='$uid'";
        
        if(mysqli_query($conn, $sql_update)){
            return ['status' => 'success', 'message' => 'Login Berhasil', 'redirect' => 'index.php?page=dashboard'];
        } else {
            return ['status' => 'error', 'message' => 'DB Error: ' . mysqli_error($conn)];
        }
    }

    // --- CARI USER ---
    $table = '';
    $data_user = null;

    $q_user = mysqli_query($conn, "SELECT * FROM users WHERE username='$username'");
    if (mysqli_num_rows($q_user) > 0) {
        $data_user = mysqli_fetch_assoc($q_user);
        $table = 'users';
    } else {
        $q_member = mysqli_query($conn, "SELECT * FROM members WHERE username='$username'");
        if (mysqli_num_rows($q_member) > 0) {
            $data_user = mysqli_fetch_assoc($q_member);
            $table = 'members';
        }
    }

    if ($data_user) {
        $pass_ok = false;
        if (password_verify($password, $data_user['password'])) {
            $pass_ok = true;
        } elseif ($table == 'members' && $password === $data_user['password']) { 
            $pass_ok = true; 
        }

        if ($pass_ok) {
            $db_session    = $data_user['session_id'];           
            $db_primary    = $data_user['primary_device_token']; 
            $db_current    = $data_user['current_device_token']; 
            $last_active_db = $data_user['last_activity']; 
            
            $is_active_session = !empty($db_session);

            // LOGIKA AUTO KICK BASI (> 10 MENIT)
            if ($is_active_session) {
                if (!empty($last_active_db)) {
                    $waktu_db   = strtotime($last_active_db);
                    $waktu_skrg = time();
                    if (($waktu_skrg - $waktu_db) > 600) { // 10 Menit
                        $is_active_session = false; 
                    }
                } else {
                    $is_active_session = false; 
                }
            }

            if (!$is_active_session) {
                echo json_encode(process_login_success($data_user, $table, $client_token, $conn));
                exit;
            }

            if ($is_active_session) {
                if ($client_token === $db_current) {
                    echo json_encode(process_login_success($data_user, $table, $client_token, $conn));
                    exit;
                }

                $is_owner = ($client_token === $db_primary) || empty($db_primary);

                if ($is_owner) {
                    if ($force_logout) {
                        echo json_encode(process_login_success($data_user, $table, $client_token, $conn));
                    } else {
                        echo json_encode([
                            'status' => 'confirm_logout',
                            'message' => 'Akun sedang aktif di perangkat lain. Logout paksa?'
                        ]);
                    }
                    exit;
                } else {
                    // Ambil nama device yang sedang pakai (opsional, untuk info user)
                    $device_name_pencuri = $data_user['primary_device_name'] ?? 'Perangkat Lain';
                    echo json_encode([
                        'status' => 'error',
                        'message' => "AKSES DITOLAK: Akun sedang digunakan di Perangkat Utama ($device_name_pencuri)."
                    ]);
                    exit;
                }
            }

        } else {
            echo json_encode(['status' => 'error', 'message' => 'Password salah.']);
        }
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Username tidak ditemukan.']);
    }

} else {
    echo json_encode(['status' => 'error', 'message' => 'Invalid Request']);
}
?>