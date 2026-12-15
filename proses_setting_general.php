<?php
session_start();
include "config/koneksi.php";

header('Content-Type: application/json');

// =============================================================================
// FUNGSI UPLOAD GENERIC (Bisa untuk Logo, Struk, QRIS)
// =============================================================================
function uploadImage($file, $targetDir, $prefix) {
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $allowed = ['jpg', 'jpeg', 'png'];
    
    // Validasi Format
    if (!in_array($ext, $allowed)) {
        return ['status' => false, 'msg' => 'Format file harus JPG, JPEG, atau PNG'];
    }
    
    // Validasi Ukuran (Max 2MB)
    if ($file['size'] > 2000000) {
        return ['status' => false, 'msg' => 'Ukuran file maksimal 2MB'];
    }

    // Buat nama file unik (prefix_timestamp.ext)
    $filename = $prefix . "_" . time() . "." . $ext;
    $targetFile = $targetDir . $filename;

    // Cek folder, buat jika belum ada
    if (!file_exists($targetDir)) {
        mkdir($targetDir, 0777, true);
    }

    // Proses Upload
    if (move_uploaded_file($file['tmp_name'], $targetFile)) {
        return ['status' => true, 'filename' => $filename];
    }
    
    return ['status' => false, 'msg' => 'Gagal memindahkan file ke server'];
}

// =============================================================================
// 1. PROTEKSI AKSES
// =============================================================================
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Super Admin') {
    echo json_encode(['status' => 'error', 'message' => 'Akses ditolak!']);
    exit;
}

// =============================================================================
// 2. PROSES SIMPAN DATA
// =============================================================================
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    
    // A. Sanitasi Input Teks
    $nama_gym     = mysqli_real_escape_string($conn, $_POST['nama_gym']);
    $no_telp      = mysqli_real_escape_string($conn, $_POST['no_telp']);
    $email        = mysqli_real_escape_string($conn, $_POST['email']);
    $alamat       = mysqli_real_escape_string($conn, $_POST['alamat_gym']);
    
    // Data Keuangan
    $nama_bank    = mysqli_real_escape_string($conn, $_POST['nama_bank']);
    $no_rekening  = mysqli_real_escape_string($conn, $_POST['no_rekening']);
    $an_rekening  = mysqli_real_escape_string($conn, $_POST['an_rekening']);
    
    // Footer Struk
    $footer       = mysqli_real_escape_string($conn, $_POST['footer_struk']);

    // Ambil Data Lama (Untuk keperluan hapus gambar lama)
    $q_old = mysqli_query($conn, "SELECT logo, logo_struk, foto_qris FROM setting_apps WHERE id = 1");
    $d_old = mysqli_fetch_assoc($q_old);

    // Variabel Query Tambahan untuk Gambar
    $sql_images = "";

    // B. Handle Upload Logo Aplikasi (Utama)
    if (isset($_FILES['logo']) && $_FILES['logo']['error'] === 0) {
        $up = uploadImage($_FILES['logo'], "assets/img/", "logo_app");
        if ($up['status']) {
            $sql_images .= ", logo = '" . $up['filename'] . "'";
            // Hapus file lama
            if (!empty($d_old['logo']) && file_exists("assets/img/" . $d_old['logo'])) {
                unlink("assets/img/" . $d_old['logo']);
            }
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Logo App: ' . $up['msg']]); exit;
        }
    }

    // C. Handle Upload Logo Struk
    if (isset($_FILES['logo_struk']) && $_FILES['logo_struk']['error'] === 0) {
        $up = uploadImage($_FILES['logo_struk'], "assets/img/", "struk");
        if ($up['status']) {
            $sql_images .= ", logo_struk = '" . $up['filename'] . "'";
            // Hapus file lama
            if (!empty($d_old['logo_struk']) && file_exists("assets/img/" . $d_old['logo_struk'])) {
                unlink("assets/img/" . $d_old['logo_struk']);
            }
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Logo Struk: ' . $up['msg']]); exit;
        }
    }

    // D. Handle Upload Foto QRIS
    if (isset($_FILES['foto_qris']) && $_FILES['foto_qris']['error'] === 0) {
        $up = uploadImage($_FILES['foto_qris'], "assets/img/", "qris");
        if ($up['status']) {
            $sql_images .= ", foto_qris = '" . $up['filename'] . "'";
            // Hapus file lama
            if (!empty($d_old['foto_qris']) && file_exists("assets/img/" . $d_old['foto_qris'])) {
                unlink("assets/img/" . $d_old['foto_qris']);
            }
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Foto QRIS: ' . $up['msg']]); exit;
        }
    }

    // E. Eksekusi Query Database
    // Menggunakan ON DUPLICATE KEY UPDATE agar aman jika data kosong atau sudah ada
    $sql = "INSERT INTO setting_apps 
            (id, nama_gym, alamat_gym, no_telp, email, nama_bank, no_rekening, an_rekening, footer_struk) 
            VALUES 
            (1, '$nama_gym', '$alamat', '$no_telp', '$email', '$nama_bank', '$no_rekening', '$an_rekening', '$footer')
            ON DUPLICATE KEY UPDATE 
            nama_gym = '$nama_gym', 
            alamat_gym = '$alamat', 
            no_telp = '$no_telp', 
            email = '$email',
            nama_bank = '$nama_bank',
            no_rekening = '$no_rekening',
            an_rekening = '$an_rekening',
            footer_struk = '$footer'
            $sql_images";

    if (mysqli_query($conn, $sql)) {
        echo json_encode(['status' => 'success', 'message' => 'Pengaturan berhasil disimpan!']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Database Error: ' . mysqli_error($conn)]);
    }

} else {
    // Jika akses bukan POST
    echo json_encode(['status' => 'error', 'message' => 'Invalid Request']);
}
?>