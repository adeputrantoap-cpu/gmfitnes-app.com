<?php
session_start();
include "config/koneksi.php";

// Validasi Akses
if (!isset($_SESSION['role']) || ($_SESSION['role'] !== 'Super Admin' && $_SESSION['role'] !== 'Admin' && $_SESSION['role'] !== 'Staff')) {
    die("Akses ditolak!");
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    
    // Ambil Data Form
    $member_id      = mysqli_real_escape_string($conn, $_POST['member_id']);
    $nama           = mysqli_real_escape_string($conn, $_POST['nama']);
    $gender         = mysqli_real_escape_string($conn, $_POST['gender']);
    $tgl_lahir      = mysqli_real_escape_string($conn, $_POST['tgl_lahir']);
    $no_hp          = mysqli_real_escape_string($conn, $_POST['no_hp']);
    $email          = mysqli_real_escape_string($conn, $_POST['email']);
    $alamat         = mysqli_real_escape_string($conn, $_POST['alamat']);
    
    // =========================================================================
    // LOGIKA REFERRAL PENDAFTARAN (MENGGUNAKAN ID USER)
    // =========================================================================
    
    $referral_val = "NULL"; // Default NULL untuk SQL
    
    // 1. Cek Input Manual dari Dropdown (Prioritas Utama)
    if (!empty($_POST['referral_manual'])) {
        $id_input = mysqli_real_escape_string($conn, $_POST['referral_manual']);
        $referral_val = "'$id_input'";
    } 
    // 2. Jika Dropdown Kosong, Biarkan NULL (sesuai request)

    $tgl_daftar     = date('Y-m-d');
    $username       = mysqli_real_escape_string($conn, $_POST['username_member']);
    $password_raw   = $_POST['password_member']; 
    $password_hash  = password_hash($password_raw, PASSWORD_DEFAULT);

    // Cek ID Duplikat
    $cek_kartu = mysqli_query($conn, "SELECT member_id, nama FROM members WHERE member_id = '$member_id'");
    if (mysqli_num_rows($cek_kartu) > 0) {
        $data_lama = mysqli_fetch_assoc($cek_kartu);
        $pesan = "ID Kartu $member_id sudah digunakan oleh: " . $data_lama['nama'];
        
        // SIMPAN DATA LAMA KE SESSION AGAR FORM TIDAK KOSONG
        $_SESSION['form_old'] = $_POST;
        
        header("Location: index.php?page=profil_daftar&status=duplicate&msg=" . urlencode($pesan));
        exit();
    }

    // Proses Upload Foto
    $foto_name = $_FILES['foto']['name'];
    $tmp_name  = $_FILES['foto']['tmp_name'];
    $nama_foto = "default.png"; 

    if (!empty($foto_name)) {
        $ekstensi = strtolower(pathinfo($foto_name, PATHINFO_EXTENSION));
        $allowed  = ['jpg', 'jpeg', 'png'];
        if (in_array($ekstensi, $allowed)) {
            $nama_foto = "IMG_" . time() . "_" . rand(100,999) . "." . $ekstensi; 
            $target_dir = "assets/img/members/";
            if (!is_dir($target_dir)) { mkdir($target_dir, 0755, true); }
            move_uploaded_file($tmp_name, $target_dir . $nama_foto);
        }
    }

    // Transaksi Database
    mysqli_begin_transaction($conn);
    try {
        // Query Insert
        $query = "INSERT INTO members (
                    member_id, nama, gender, tgl_lahir, alamat, no_hp, email,
                    referral_daftar, username, password, foto, tgl_daftar
                  ) VALUES (
                    '$member_id', '$nama', '$gender', '$tgl_lahir', '$alamat', '$no_hp', '$email',
                    $referral_val, '$username', '$password_hash', '$nama_foto', '$tgl_daftar'
                  )";

        if (!mysqli_query($conn, $query)) {
            throw new Exception(mysqli_error($conn));
        }

        mysqli_commit($conn);
        
        // HAPUS SESSION DATA LAMA KARENA SUKSES
        unset($_SESSION['form_old']);
        
        // --- PERBAIKAN PENTING DISINI ---
        // Redirect ke profil_daftar (Form) agar alert sukses muncul, 
        // baru nanti JS mengarahkan ke profil_data
        header("Location: index.php?page=profil_daftar&status=success_add");
        exit();

    } catch (Exception $e) {
        mysqli_rollback($conn);
        
        // SIMPAN DATA LAMA KE SESSION JIKA ERROR DATABASE
        $_SESSION['form_old'] = $_POST;
        
        $error_msg = "Gagal menyimpan: " . $e->getMessage();
        header("Location: index.php?page=profil_daftar&status=error&msg=" . urlencode($error_msg));
        exit();
    }

} else {
    header("Location: index.php?page=profil_daftar");
    exit();
}
?>