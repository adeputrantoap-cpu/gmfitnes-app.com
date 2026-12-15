<?php
// ajax/get_trainer.php
include "../config/koneksi.php";

if(isset($_POST['id'])) {
    $id = mysqli_real_escape_string($conn, $_POST['id']);
    
    // Cari di tabel users (Karyawan/Trainer)
    $query = mysqli_query($conn, "SELECT nama_lengkap, jabatan, foto, karyawan_id FROM users WHERE karyawan_id = '$id'");
    
    if(mysqli_num_rows($query) > 0) {
        $data = mysqli_fetch_assoc($query);
        echo json_encode(['status' => 'found', 'data' => $data]);
    } else {
        echo json_encode(['status' => 'not_found']);
    }
}
?>