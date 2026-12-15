<?php
session_start();
// 1. Matikan error display agar format JSON tidak rusak
error_reporting(0); 
ini_set('display_errors', 0);

include "config/koneksi.php";

header('Content-Type: application/json');

// --- Helper: Response JSON ---
function sendResponse($status, $message) {
    echo json_encode(['status' => $status, 'message' => $message]);
    exit;
}

// --- Helper: Kompresi Gambar ---
function compressImage($source, $destination, $quality) {
    if (!extension_loaded('gd')) return false;
    $info = getimagesize($source);
    if ($info['mime'] == 'image/jpeg') $image = imagecreatefromjpeg($source);
    elseif ($info['mime'] == 'image/gif') $image = imagecreatefromgif($source);
    elseif ($info['mime'] == 'image/png') {
        $image = imagecreatefrompng($source);
        imagealphablending($image, false);
        imagesavealpha($image, true);
    } else return false;
    
    if(imagejpeg($image, $destination, $quality)){
        imagedestroy($image);
        return $destination;
    }
    return false;
}

// 2. Cek Login
if (!isset($_SESSION['status']) || $_SESSION['status'] != "login") {
    sendResponse('error', 'Sesi habis, silakan login ulang.');
}

// Ambil Data Session
$my_role = $_SESSION['role'];
$my_id   = 0;
if(isset($_SESSION['user_id'])) { $my_id = $_SESSION['user_id']; }
elseif(isset($_SESSION['id'])) { $my_id = $_SESSION['id']; }
elseif(isset($_SESSION['id_user'])) { $my_id = $_SESSION['id_user']; }

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    
    // 3. Validasi ID Target
    $target_id = isset($_POST['id']) ? intval($_POST['id']) : 0;
    $my_id_int = intval($my_id);

    // Ambil Data Lama Target dari DB
    $q_old = mysqli_query($conn, "SELECT id, username, karyawan_id, foto, role, id_jabatan, jabatan, status_kerja FROM users WHERE id='$target_id'");
    $d_old = mysqli_fetch_assoc($q_old);

    if (!$d_old) {
        sendResponse('error', 'Data pengguna tidak ditemukan di database.');
    }

    // 4. Validasi Hak Akses (Backend Security)
    $target_role = $d_old['role'];
    
    $is_super_admin = ($my_role === 'Super Admin');
    $is_admin       = ($my_role === 'Admin');
    $is_me          = ($target_id === $my_id_int);

    // Siapa yang boleh edit?
    $can_edit = $is_super_admin || ($is_admin && $target_role !== 'Super Admin') || $is_me;

    if (!$can_edit) {
        sendResponse('error', "Akses Ditolak. Anda tidak memiliki izin mengedit data ini.");
    }

    // 5. Aturan Data Sensitif (Role, Jabatan, RFID, Username, Pass Reset)
    // PERBAIKAN: Berikan hak edit data ini HANYA JIKA dia Admin/Super Admin 
    // (Tanpa mempedulikan apakah dia mengedit diri sendiri atau orang lain)
    $can_edit_sensitive = ($is_super_admin || $is_admin);

    // --- MULAI PROSES DATA ---

    // Data Umum (Biodata)
    $nama_lengkap   = mysqli_real_escape_string($conn, $_POST['nama_lengkap']);
    $jenis_kelamin  = mysqli_real_escape_string($conn, $_POST['jenis_kelamin']);
    $no_whatsapp    = isset($_POST['no_whatsapp']) ? mysqli_real_escape_string($conn, $_POST['no_whatsapp']) : '';
    $email          = isset($_POST['email']) ? mysqli_real_escape_string($conn, $_POST['email']) : '';
    $tempat_lahir   = isset($_POST['tempat_lahir']) ? mysqli_real_escape_string($conn, $_POST['tempat_lahir']) : '';
    $alamat         = isset($_POST['alamat']) ? mysqli_real_escape_string($conn, $_POST['alamat']) : '';

    // Handle Tanggal
    if (!empty($_POST['tanggal_lahir'])) {
        $tgl_clean = mysqli_real_escape_string($conn, $_POST['tanggal_lahir']);
        $tanggal_lahir_sql = "'$tgl_clean'";
    } else {
        $tanggal_lahir_sql = "NULL";
    }

    // Data Sensitif (Role, Jabatan, ID) & Kredensial (Username, Pass)
    $pass_query = "";
    $logout_query = ""; // Variabel untuk force logout

    if ($can_edit_sensitive) {
        // --- ADMIN / SUPER ADMIN MENGEDIT DATA ---
        $karyawan_id  = mysqli_real_escape_string($conn, $_POST['karyawan_id'] ?? $d_old['karyawan_id']);
        $id_jabatan   = mysqli_real_escape_string($conn, $_POST['id_jabatan'] ?? $d_old['id_jabatan']);
        
        // PERBAIKAN JABATAN SPESIFIK: Ambil input jabatan/jabatan_spesifik, jika kosong baru pakai data lama
        $jabatan_input = $_POST['jabatan'] ?? $_POST['jabatan_spesifik'] ?? $d_old['jabatan'];
        $jabatan_txt  = mysqli_real_escape_string($conn, $jabatan_input);
        
        $role         = mysqli_real_escape_string($conn, $_POST['role'] ?? $d_old['role']);
        $status_kerja = mysqli_real_escape_string($conn, $_POST['status_kerja'] ?? $d_old['status_kerja']);
        
        // Username Baru
        $username_input = $_POST['admin_username'] ?? $_POST['username'] ?? $d_old['username'];
        $username = mysqli_real_escape_string($conn, $username_input);

        // Password Reset (dari input admin)
        if (!empty($_POST['admin_password'])) {
            $password_hash = password_hash($_POST['admin_password'], PASSWORD_DEFAULT);
            $pass_query = ", password='$password_hash'";
            
            // FORCE LOGOUT (PENTING!)
            $logout_query = ", session_id='PASS_RESET', primary_device_token=NULL";
        }

    } else {
        // --- JIKA MEMBER/KARYAWAN BIASA EDIT DIRI SENDIRI ---
        // Pakai data lama agar tidak berubah (ReadOnly di frontend, diabaikan di backend)
        $karyawan_id  = $d_old['karyawan_id'];
        $id_jabatan   = $d_old['id_jabatan'];
        $jabatan_txt  = $d_old['jabatan'];
        $role         = $d_old['role'];
        $username     = $d_old['username']; 
        $status_kerja = $d_old['status_kerja'];
    }

    // 6. Validasi Unik (RFID & Username)
    
    // Cek RFID Ganda 
    if ($can_edit_sensitive && $karyawan_id !== $d_old['karyawan_id']) { 
        $cek_rfid = mysqli_query($conn, "SELECT id FROM users WHERE karyawan_id = '$karyawan_id' AND id != '$target_id'");
        if (mysqli_num_rows($cek_rfid) > 0) {
            sendResponse('duplicate', 'ID Karyawan (RFID) sudah dipakai user lain!');
        }
    }

    // Cek Username Ganda (Hanya jika username berubah)
    if ($username !== $d_old['username']) {
        $cek_user = mysqli_query($conn, "SELECT id FROM users WHERE username = '$username' AND id != '$target_id'");
        $cek_member = mysqli_query($conn, "SELECT id FROM members WHERE username = '$username'"); // Cek member juga
        
        if (mysqli_num_rows($cek_user) > 0 || mysqli_num_rows($cek_member) > 0) {
            sendResponse('duplicate', 'Username sudah digunakan user lain!');
        }
    }

    // 8. Foto (Update jika ada upload)
    $foto_query = "";
    if (isset($_FILES['foto']) && $_FILES['foto']['error'] === 0) {
        $ukuran_file = $_FILES['foto']['size'];
        $tipe_file   = $_FILES['foto']['type'];
        $tmp_name    = $_FILES['foto']['tmp_name'];

        if ($ukuran_file > 2000000) sendResponse('oversize', 'Ukuran file max 2MB');
        
        $allowed = ['image/jpeg', 'image/png', 'image/jpg'];
        if (!in_array($tipe_file, $allowed)) sendResponse('invalid_type', 'Format harus JPG/PNG');

        if (!empty($d_old['foto']) && $d_old['foto'] != 'default.png') {
            $path_lama = 'assets/img/users/' . $d_old['foto'];
            if (file_exists($path_lama)) unlink($path_lama);
        }

        $ext = pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION);
        $nama_file_foto = "user_" . time() . "_" . rand(100,999) . "." . $ext;
        $folder_tujuan  = 'assets/img/users/';
        
        if (!is_dir($folder_tujuan)) mkdir($folder_tujuan, 0777, true);
        
        $upload_sukses = false;
        if(extension_loaded('gd')) {
            if(compressImage($tmp_name, $folder_tujuan . $nama_file_foto, 75)) {
                $upload_sukses = true;
            }
        }
        
        if(!$upload_sukses) {
            move_uploaded_file($tmp_name, $folder_tujuan . $nama_file_foto);
        }

        $foto_query = ", foto='$nama_file_foto'";
        
        if($is_me) {
            $_SESSION['foto'] = $nama_file_foto;
        }
    }

    // 9. Eksekusi Update
    $query = "UPDATE users SET 
              karyawan_id   = '$karyawan_id', 
              nama_lengkap  = '$nama_lengkap', 
              username      = '$username',
              jenis_kelamin = '$jenis_kelamin', 
              id_jabatan    = '$id_jabatan', 
              jabatan       = '$jabatan_txt',
              status_kerja  = '$status_kerja',
              role          = '$role',
              no_whatsapp   = '$no_whatsapp',
              tempat_lahir  = '$tempat_lahir',
              tanggal_lahir = $tanggal_lahir_sql,
              alamat        = '$alamat',
              email         = '$email'
              $pass_query
              $logout_query
              $foto_query
              WHERE id='$target_id'";

    if (mysqli_query($conn, $query)) {
        // Update session nama jika edit diri sendiri
        if($is_me) {
            $_SESSION['nama_lengkap'] = $nama_lengkap;
            // Username & Role tidak diupdate di session di sini, karena edit diri sendiri tidak mengubah username/role via file ini
        }
        sendResponse('success', 'Data berhasil diperbarui!');
    } else {
        sendResponse('error', 'Database Error: ' . mysqli_error($conn));
    }

} else {
    sendResponse('error', 'Invalid Request Method');
}
?>