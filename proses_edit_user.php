<?php
session_start();
include "config/koneksi.php";

header('Content-Type: application/json');

function compressImage($source, $destination, $quality) {
    $info = getimagesize($source);
    if ($info['mime'] == 'image/jpeg') $image = imagecreatefromjpeg($source);
    elseif ($info['mime'] == 'image/gif') $image = imagecreatefromgif($source);
    elseif ($info['mime'] == 'image/png') {
        $image = imagecreatefrompng($source);
        imagealphablending($image, false);
        imagesavealpha($image, true);
    }
    imagejpeg($image, $destination, $quality);
    return $destination;
}

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Super Admin') {
    echo json_encode(['status' => 'forbidden', 'message' => 'Akses ditolak!']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id            = mysqli_real_escape_string($conn, $_POST['id']);
    $karyawan_id   = mysqli_real_escape_string($conn, $_POST['karyawan_id']);
    $nama_lengkap  = mysqli_real_escape_string($conn, $_POST['nama_lengkap']);
    $jenis_kelamin = mysqli_real_escape_string($conn, $_POST['jenis_kelamin']);
    $jabatan       = mysqli_real_escape_string($conn, $_POST['jabatan']);
    $role          = mysqli_real_escape_string($conn, $_POST['role']);
    
    // Data Tambahan
    $no_whatsapp   = mysqli_real_escape_string($conn, $_POST['no_whatsapp']);
    $tempat_lahir  = mysqli_real_escape_string($conn, $_POST['tempat_lahir']);
    $tanggal_lahir = mysqli_real_escape_string($conn, $_POST['tanggal_lahir']);
    $alamat        = mysqli_real_escape_string($conn, $_POST['alamat']);
    $email         = mysqli_real_escape_string($conn, $_POST['email']); // Input baru

    // Cek Password (Update jika diisi)
    $pass_query = "";
    if (!empty($_POST['password'])) {
        $password_hash = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $pass_query = ", password='$password_hash'";
    }

    // Cek Foto (Update jika ada upload)
    $foto_query = "";
    if (isset($_FILES['foto']) && $_FILES['foto']['error'] === 0) {
        $tmp_name = $_FILES['foto']['tmp_name'];
        if ($_FILES['foto']['size'] > 2000000) {
            echo json_encode(['status' => 'oversize', 'message' => 'Ukuran file terlalu besar']);
            exit;
        }

        // Hapus foto lama
        $q_lama = mysqli_query($conn, "SELECT foto FROM users WHERE id='$id'");
        $d_lama = mysqli_fetch_assoc($q_lama);
        if ($d_lama['foto'] != 'default.png' && file_exists('assets/img/users/'.$d_lama['foto'])) {
            unlink('assets/img/users/'.$d_lama['foto']);
        }

        $nama_file_foto = "user_" . time() . ".jpg";
        $folder_tujuan  = 'assets/img/users/';
        if (!is_dir($folder_tujuan)) mkdir($folder_tujuan, 0777, true);
        
        compressImage($tmp_name, $folder_tujuan . $nama_file_foto, 60);
        $foto_query = ", foto='$nama_file_foto'";
    }

    // QUERY UPDATE LENGKAP
    $query = "UPDATE users SET 
              karyawan_id='$karyawan_id', 
              nama_lengkap='$nama_lengkap', 
              jenis_kelamin='$jenis_kelamin', 
              jabatan='$jabatan', 
              role='$role',
              no_whatsapp='$no_whatsapp',
              tempat_lahir='$tempat_lahir',
              tanggal_lahir='$tanggal_lahir',
              alamat='$alamat',
              email='$email'
              $pass_query
              $foto_query
              WHERE id='$id'";

    if (mysqli_query($conn, $query)) {
        echo json_encode(['status' => 'success', 'message' => 'Data berhasil diperbarui!']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Gagal update: ' . mysqli_error($conn)]);
    }
}
?>