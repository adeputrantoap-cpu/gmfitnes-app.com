<?php
// Matikan error agar JSON bersih
error_reporting(0);
ini_set('display_errors', 0);

session_start();
require_once "config/koneksi.php";

header('Content-Type: application/json');

// Cek Login
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Sesi Anda telah berakhir.']);
    exit;
}

$uid    = $_SESSION['user_id'];
$role   = $_SESSION['role'];
$table  = ($role == 'Member') ? 'members' : 'users';
$action = $_POST['action'] ?? '';

// ======================================================
// 1. UPDATE PROFILE, PASSWORD & ROLE (Tetap)
// ======================================================
if ($action == 'update_profile') {
    // ... (Kode update_profile Anda tetap sama, tidak perlu diubah) ...
    $username  = mysqli_real_escape_string($conn, trim($_POST['username']));
    $email     = mysqli_real_escape_string($conn, trim($_POST['email']));
    $pass_lama = $_POST['pass_lama'];
    $pass_baru = $_POST['pass_baru'];
    $pass_conf = $_POST['pass_baru_confirm'];

    $q = mysqli_query($conn, "SELECT password, username FROM $table WHERE id='$uid'");
    $u = mysqli_fetch_assoc($q);

    $verified = false;
    if (password_verify($pass_lama, $u['password'])) {
        $verified = true;
    } elseif ($table == 'members' && $pass_lama === $u['password']) {
        $verified = true;
    }

    if (!$verified) {
        echo json_encode(['status' => 'error', 'message' => 'Password lama salah!']);
        exit;
    }

    $email_check_sql = ($email !== '') ? "OR email='$email'" : "";
    $sql_cek_u = "SELECT id FROM users WHERE (username='$username' $email_check_sql) AND id != '$uid'";
    $sql_cek_m = "SELECT id FROM members WHERE (username='$username' $email_check_sql) AND id != '$uid'";
    $cek_u = mysqli_query($conn, $sql_cek_u);
    $cek_m = mysqli_query($conn, $sql_cek_m);

    if ((mysqli_num_rows($cek_u) > 0) || (mysqli_num_rows($cek_m) > 0)) {
        echo json_encode(['status' => 'error', 'message' => 'Username/Email sudah digunakan.']);
        exit;
    }

    $query_set = "username = '$username', email = '$email'";

    if ($role === 'Super Admin' && !empty($_POST['role'])) {
        $new_role = mysqli_real_escape_string($conn, $_POST['role']);
        $valid_roles = ['Super Admin', 'Admin', 'Staff', 'Trainer'];
        if (in_array($new_role, $valid_roles)) {
            $query_set .= ", role = '$new_role'";
            $_SESSION['role'] = $new_role; 
        }
    }

    if (!empty($pass_baru)) {
        if (strlen($pass_baru) < 6) {
            echo json_encode(['status' => 'error', 'message' => 'Password minimal 6 karakter.']);
            exit;
        }
        $hash_baru = password_hash($pass_baru, PASSWORD_DEFAULT);
        $query_set .= ", password = '$hash_baru'";
    }

    if (mysqli_query($conn, "UPDATE $table SET $query_set WHERE id='$uid'")) {
        $_SESSION['username'] = $username;
        echo json_encode(['status' => 'success', 'message' => 'Profil diperbarui.']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Gagal update database.']);
    }
}

// ======================================================
// 2. HAPUS DEVICE MILIK SENDIRI
// ======================================================
elseif ($action == 'hapus_device') {
    $sql_reset = "UPDATE $table SET 
                  primary_device_token = NULL, 
                  primary_device_name = NULL, 
                  session_id = NULL 
                  WHERE id='$uid'";
    
    if (mysqli_query($conn, $sql_reset)) {
        session_unset();
        session_destroy();
        echo json_encode(['status' => 'success', 'message' => 'Device berhasil dihapus.']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Gagal menghapus device.']);
    }
}

// ======================================================
// 3. [BARU] HAPUS DEVICE USER LAIN (ROLE ADMIN/SUPER ADMIN)
// ======================================================
elseif ($action == 'hapus_device_admin') {
    // Proteksi: Hanya role tertentu yang boleh eksekusi
    if ($role !== 'Super Admin' && $role !== 'Admin') {
        echo json_encode(['status' => 'error', 'message' => 'Anda tidak memiliki hak akses ini!']);
        exit;
    }

    $target_id    = mysqli_real_escape_string($conn, $_POST['target_id']);
    $target_table = ($_POST['target_table'] === 'members') ? 'members' : 'users';

    // Opsional: Admin tidak boleh reset device Super Admin
    if ($role === 'Admin' && $target_table === 'users') {
        $cek_target = mysqli_query($conn, "SELECT role FROM users WHERE id = '$target_id'");
        $t = mysqli_fetch_assoc($cek_target);
        if ($t['role'] === 'Super Admin') {
            echo json_encode(['status' => 'error', 'message' => 'Admin tidak dapat mereset device Super Admin!']);
            exit;
        }
    }

    $sql_reset_admin = "UPDATE $target_table SET 
                        primary_device_token = NULL, 
                        primary_device_name = NULL, 
                        session_id = NULL 
                        WHERE id = '$target_id'";

    if (mysqli_query($conn, $sql_reset_admin)) {
        echo json_encode(['status' => 'success', 'message' => 'Device user berhasil direset. User tersebut akan otomatis logout.']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Gagal mereset device user.']);
    }
}

else {
    echo json_encode(['status' => 'error', 'message' => 'Invalid Action']);
}
?>