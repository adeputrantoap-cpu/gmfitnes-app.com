<?php
session_start();
include "config/koneksi.php";

if (!isset($_SESSION['role'])) { header("location:login.php"); exit; }

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_FILES['bukti_bayar'])) {
    $id = intval($_POST['id_pending']);
    
    // Validasi File
    $file_name = $_FILES['bukti_bayar']['name'];
    $file_tmp  = $_FILES['bukti_bayar']['tmp_name'];
    $file_ext  = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
    $allowed   = ['jpg', 'jpeg', 'png'];

    if (in_array($file_ext, $allowed)) {
        // Buat nama unik
        $new_name = "bukti_" . $id . "_" . time() . "." . $file_ext;
        $dest     = "uploads/bukti_bayar/" . $new_name;

        // Pastikan folder ada
        if (!is_dir("uploads/bukti_bayar")) mkdir("uploads/bukti_bayar", 0777, true);

        if (move_uploaded_file($file_tmp, $dest)) {
            // Update Database
            $q = mysqli_query($conn, "UPDATE pending_transaksi SET bukti_bayar = '$new_name' WHERE id = '$id'");
            
            if ($q) {
                header("Location: index.php?page=transaksi_pending&tab=pending&status=upload_success");
            } else {
                echo "Gagal update database.";
            }
        } else {
            echo "Gagal upload file.";
        }
    } else {
        echo "Format file tidak valid. Hanya JPG/PNG.";
    }
}
?>