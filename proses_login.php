<?php
// ============================================================
// 1. SETTING PROD: MATIKAN ERROR AGAR JSON BERSIH
// ============================================================
error_reporting(0);
ini_set('display_errors', 0);

session_start();
require_once "config/koneksi.php";
header('Content-Type: application/json');

// Default Response
$response = ['status' => 'error', 'message' => 'Terjadi kesalahan sistem.'];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = mysqli_real_escape_string($conn, trim($_POST['username']));
    $password = $_POST['password'];
    
    // Ambil Token dari Ajax
    $client_token = $_POST['device_token'] ?? ''; 
    
    // Status Force Logout
    $force_logout = isset($_POST['force_logout']) && $_POST['force_logout'] == 'true'; 

    // --- FUNGSI LOGIN SUKSES & UPDATE DATABASE ---
    function process_login_success($row, $table, $client_token, $conn) {
        $uid = $row['id'];
        
        // A. Set Session PHP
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

        // B. Update Database (FIXED: last_activity)
        // Kita gunakan NOW() karena format kolom adalah DATETIME
        
        $sql_update = "UPDATE $table SET 
                       session_id = '$sid', 
                       current_device_token = '$client_token', 
                       last_activity = NOW() "; 
                       
        // Jika User ini belum punya HP Utama, set HP ini jadi utama
        if (empty($row['primary_device_token'])) {
            $sql_update .= ", primary_device_token = '$client_token' ";
        }
        
        $sql_update .= " WHERE id='$uid'";
        
        if(mysqli_query($conn, $sql_update)){
            return ['status' => 'success', 'message' => 'Login Berhasil', 'redirect' => 'index.php?page=dashboard'];
        } else {
            // Jika update gagal, tetap izinkan login tapi log error (optional)
            return ['status' => 'success', 'message' => 'Login Berhasil (DB Update Failed)', 'redirect' => 'index.php?page=dashboard'];
        }
    }

    // --- 2. CARI USER (USERS / MEMBERS) ---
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
        // --- 3. VERIFIKASI PASSWORD ---
        $pass_ok = false;
        
        // Cek Hash
        if (password_verify($password, $data_user['password'])) {
            $pass_ok = true;
        } 
        // Cek Plain Text (Fallback untuk member lama)
        elseif ($table == 'members' && $password === $data_user['password']) { 
            $pass_ok = true; 
        }

        if ($pass_ok) {
            // --- 4. CEK LOGIKA DEVICE ---
            $db_session    = $data_user['session_id'];           
            $db_primary    = $data_user['primary_device_token']; 
            $db_current    = $data_user['current_device_token']; 
            
            $is_active_session = !empty($db_session);

            // KONDISI A: TIDAK ADA SESI AKTIF -> Login Langsung
            if (!$is_active_session) {
                echo json_encode(process_login_success($data_user, $table, $client_token, $conn));
                exit;
            }

            // KONDISI B: ADA SESI AKTIF
            if ($is_active_session) {
                // Token Sama (Refresh/Re-login di HP sama) -> Login Langsung
                if ($client_token === $db_current) {
                    echo json_encode(process_login_success($data_user, $table, $client_token, $conn));
                    exit;
                }

                // Token Beda -> Cek apakah saya Pemilik Utama?
                $is_owner = ($client_token === $db_primary) || empty($db_primary);

                if ($is_owner) {
                    if ($force_logout) {
                        echo json_encode(process_login_success($data_user, $table, $client_token, $conn));
                    } else {
                        echo json_encode([
                            'status' => 'confirm_logout',
                            'message' => 'Akun aktif di perangkat lain. Logout paksa perangkat tersebut?'
                        ]);
                    }
                    exit;
                } else {
                    echo json_encode([
                        'status' => 'error',
                        'message' => 'AKSES DITOLAK: Akun sedang digunakan di Perangkat Utama. Harap logout dari perangkat utama.'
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