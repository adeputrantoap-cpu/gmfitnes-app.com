<?php
session_start();
include "config/koneksi.php";

// Proteksi akses langsung tanpa tombol update
if (isset($_POST['update'])) {
    
    // 1. Ambil & Sanitasi Data Biodata
    $id_asli       = mysqli_real_escape_string($conn, $_POST['id_asli']);
    $new_id        = mysqli_real_escape_string($conn, $_POST['member_id']);
    $old_id        = mysqli_real_escape_string($conn, $_POST['old_member_id']);
    
    $nama          = mysqli_real_escape_string($conn, $_POST['nama']);
    $gender        = mysqli_real_escape_string($conn, $_POST['gender']);
    $email         = mysqli_real_escape_string($conn, $_POST['email']); 
    $tgl_lahir     = mysqli_real_escape_string($conn, $_POST['tgl_lahir']);
    $alamat        = mysqli_real_escape_string($conn, $_POST['alamat']);
    $no_hp         = mysqli_real_escape_string($conn, $_POST['no_hp']);
    
    // 2. Ambil Data Kredensial (KHUSUS ADMIN)
    // PERBAIKAN: Nama input disesuaikan dengan profil_edit.php ('admin_password')
    $username_post = mysqli_real_escape_string($conn, $_POST['admin_username']); 
    $pass_admin    = $_POST['admin_password'] ?? ''; // <--- INI YG DIPERBAIKI

    // Cek Role Pengirim (Apakah Admin?)
    $is_admin = ($_SESSION['role'] !== 'Member');

    // 3. Validasi Duplikasi ID Member
    if ($new_id !== $old_id) {
        $cek_id = mysqli_query($conn, "SELECT id FROM members WHERE member_id = '$new_id' AND id != '$id_asli'");
        if (mysqli_num_rows($cek_id) > 0) {
            header("location:index.php?page=profil_edit&id=$id_asli&status=duplicate_id");
            exit;
        }
    }

    // 4. Validasi Username (HANYA JIKA ADMIN YANG MENGUBAH)
    if ($is_admin) {
        // Ambil username lama dari DB
        $q_old = mysqli_query($conn, "SELECT username FROM members WHERE id='$id_asli'");
        $d_old = mysqli_fetch_assoc($q_old);
        
        // Jika username berubah, cek duplikasi
        if ($username_post !== $d_old['username']) {
            $cek_u = mysqli_query($conn, "SELECT id FROM members WHERE username='$username_post' AND id != '$id_asli'");
            $cek_u2 = mysqli_query($conn, "SELECT id FROM users WHERE username='$username_post'");
            
            if (mysqli_num_rows($cek_u) > 0 || mysqli_num_rows($cek_u2) > 0) {
                header("location:index.php?page=profil_edit&id=$id_asli&status=duplicate_username");
                exit;
            }
        }
    } else {
        // JIKA MEMBER: Abaikan input username dari form, pakai yang di DB
        $q_old = mysqli_query($conn, "SELECT username FROM members WHERE id='$id_asli'");
        $d_old = mysqli_fetch_assoc($q_old);
        $username_post = $d_old['username'];
    }

    // 5. Proses Foto
    $path_folder = "assets/img/members/"; 
    if (!is_dir($path_folder)) mkdir($path_folder, 0777, true);

    $cek_data_lama = mysqli_query($conn, "SELECT foto FROM members WHERE id = '$id_asli'");
    $d_lama        = mysqli_fetch_assoc($cek_data_lama);
    $foto_final    = $d_lama['foto'];

    if (!empty($_FILES['foto']['name'])) {
        $file_name = $_FILES['foto']['name'];
        $file_tmp  = $_FILES['foto']['tmp_name'];
        $ext       = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        $allowed   = ['jpg', 'jpeg', 'png'];

        if (in_array($ext, $allowed)) {
            $nama_file_baru = "IMG_" . time() . "_" . rand(100, 999) . "." . $ext;
            if (!empty($foto_final) && file_exists($path_folder . $foto_final)) unlink($path_folder . $foto_final);
            if (move_uploaded_file($file_tmp, $path_folder . $nama_file_baru)) $foto_final = $nama_file_baru;
        } else {
            header("location:index.php?page=profil_edit&id=$id_asli&status=invalid_ext");
            exit;
        }
    }

    // 6. Susun Query Update
    $sql = "UPDATE members SET 
            member_id = '$new_id',
            nama      = '$nama',
            gender    = '$gender',
            email     = '$email',
            tgl_lahir = '$tgl_lahir',
            alamat    = '$alamat',
            no_hp     = '$no_hp',
            username  = '$username_post', 
            foto      = '$foto_final' "; 

    // 7. Logika Reset Password (HANYA ADMIN)
    if ($is_admin && !empty($pass_admin)) {
        $hash_new = password_hash($pass_admin, PASSWORD_DEFAULT);
        
        $sql .= ", password = '$hash_new' ";
        
        // ======================================================
        // PERUBAHAN DISINI:
        // Jangan set NULL, tapi set kode khusus 'PASS_RESET'
        // ======================================================
        $sql .= ", session_id = 'PASS_RESET', primary_device_token = NULL ";
    }

    $sql .= " WHERE id  = '$id_asli'";

    // 8. Eksekusi
    if (mysqli_query($conn, $sql)) {
        header("location:index.php?page=profil_edit&id=$id_asli&status=success_edit");
    } else {
        $err = mysqli_error($conn);
        header("location:index.php?page=profil_edit&id=$id_asli&status=error&msg=" . urlencode($err));
    }

} else {
    header("location:index.php");
}
?>