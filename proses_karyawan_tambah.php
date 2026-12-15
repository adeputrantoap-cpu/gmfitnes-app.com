<?php
session_start();
include "config/koneksi.php";

header('Content-Type: application/json');

// --- FUNGSI KOMPRESI GAMBAR ---
function compressImage($source, $destination, $quality) {
    $info = getimagesize($source);
    if ($info['mime'] == 'image/jpeg') $image = imagecreatefromjpeg($source);
    elseif ($info['mime'] == 'image/gif') $image = imagecreatefromgif($source);
    elseif ($info['mime'] == 'image/png') {
        $image = imagecreatefrompng($source);
        imagealphablending($image, false);
        imagesavealpha($image, true);
    } else return false;
    
    imagejpeg($image, $destination, $quality);
    return $destination;
}

// Proteksi: Izinkan Super Admin dan Admin
if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['Super Admin', 'Admin'])) {
    echo json_encode(['status' => 'error', 'message' => 'Anda tidak memiliki akses untuk menambah data.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    
    // A. Ambil Data
    $karyawan_id   = mysqli_real_escape_string($conn, $_POST['karyawan_id']);
    $nama_lengkap  = mysqli_real_escape_string($conn, $_POST['nama_lengkap']);
    $username      = mysqli_real_escape_string($conn, $_POST['username']);
    $password_hash = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $jenis_kelamin = mysqli_real_escape_string($conn, $_POST['jenis_kelamin']);
    
    // [UPDATE] Ambil data jabatan
    $id_jabatan    = mysqli_real_escape_string($conn, $_POST['id_jabatan']); 
    $jabatan_txt   = mysqli_real_escape_string($conn, $_POST['jabatan']);    
    
    // [BARU] Ambil data status kerja
    $status_kerja  = mysqli_real_escape_string($conn, $_POST['status_kerja']);
    
    $role          = mysqli_real_escape_string($conn, $_POST['role']);
    
    // B. Data Optional
    $no_whatsapp   = isset($_POST['no_whatsapp']) ? mysqli_real_escape_string($conn, $_POST['no_whatsapp']) : '';
    $tempat_lahir  = isset($_POST['tempat_lahir']) ? mysqli_real_escape_string($conn, $_POST['tempat_lahir']) : '';
    $tanggal_lahir = (!empty($_POST['tanggal_lahir'])) ? mysqli_real_escape_string($conn, $_POST['tanggal_lahir']) : NULL;
    $alamat        = isset($_POST['alamat']) ? mysqli_real_escape_string($conn, $_POST['alamat']) : '';
    $email         = isset($_POST['email']) ? mysqli_real_escape_string($conn, $_POST['email']) : '';

    // C. Validasi Duplikasi
    $cek_data = mysqli_query($conn, "SELECT id FROM users WHERE karyawan_id = '$karyawan_id' OR username = '$username'");
    if (mysqli_num_rows($cek_data) > 0) {
        echo json_encode(['status' => 'duplicate', 'message' => 'Gagal: ID Karyawan atau Username sudah digunakan!']);
        exit;
    }

    // D. Upload Foto
    $nama_file_foto = 'default.png';
    if (isset($_FILES['foto']) && $_FILES['foto']['error'] === 0) {
        $tmp_name    = $_FILES['foto']['tmp_name'];
        $ukuran_file = $_FILES['foto']['size'];
        $tipe_file   = $_FILES['foto']['type'];
        
        if ($ukuran_file > 2000000) {
            echo json_encode(['status' => 'oversize', 'message' => 'Ukuran foto terlalu besar (Maks 2MB).']);
            exit;
        }

        $allowed_types = ['image/jpeg', 'image/png', 'image/jpg'];
        if (!in_array($tipe_file, $allowed_types)) {
            echo json_encode(['status' => 'invalid_type', 'message' => 'Format file tidak didukung.']);
            exit;
        }

        $ext = pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION);
        $nama_file_foto = "user_" . time() . "." . $ext;
        $folder_tujuan  = 'assets/img/users/';
        
        if (!is_dir($folder_tujuan)) mkdir($folder_tujuan, 0777, true);
        compressImage($tmp_name, $folder_tujuan . $nama_file_foto, 70); 
    }

    // E. Query Insert
    // Menambahkan kolom status_kerja ke dalam query
    $query = "INSERT INTO users (
                karyawan_id, nama_lengkap, jenis_kelamin, 
                id_jabatan, jabatan, status_kerja,
                username, password, role, foto,
                no_whatsapp, tempat_lahir, tanggal_lahir, alamat, email
              ) 
              VALUES (
                '$karyawan_id', '$nama_lengkap', '$jenis_kelamin', 
                '$id_jabatan', '$jabatan_txt', '$status_kerja',
                '$username', '$password_hash', '$role', '$nama_file_foto',
                '$no_whatsapp', '$tempat_lahir', " . ($tanggal_lahir ? "'$tanggal_lahir'" : "NULL") . ", '$alamat', '$email'
              )";

    if (mysqli_query($conn, $query)) {
        echo json_encode(['status' => 'success', 'message' => 'Data Karyawan berhasil disimpan!']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Database Error: ' . mysqli_error($conn)]);
    }

} else {
    echo json_encode(['status' => 'error', 'message' => 'Invalid Request Method.']);
}
?>