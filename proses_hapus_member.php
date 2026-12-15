<?php
session_start();
include "config/koneksi.php";

// Proteksi: Hanya Super Admin dan Admin yang boleh menghapus data member
if (!isset($_SESSION['role']) || ($_SESSION['role'] !== 'Super Admin' && $_SESSION['role'] !== 'Admin')) {
    echo "<script>alert('Akses Ditolak!'); window.location='index.php';</script>";
    exit;
}

if (isset($_GET['id'])) {
    // Karena yang dikirim dari tombol confirmDeleteMember adalah member_id (MBRxxx)
    $member_id = mysqli_real_escape_string($conn, $_GET['id']);

    // 1. Ambil nama file foto sebelum data di database dihapus
    // Query disesuaikan mencari berdasarkan member_id
    $query_foto = mysqli_query($conn, "SELECT foto FROM members WHERE member_id = '$member_id'");
    
    if (mysqli_num_rows($query_foto) > 0) {
        $data_foto = mysqli_fetch_assoc($query_foto);
        $nama_foto = $data_foto['foto'];

        // 2. Hapus data member dari database berdasarkan member_id
        // Pastikan tabel kehadiran dan transaksi lainnya menggunakan member_id sebagai Foreign Key 
        // dengan relasi ON DELETE CASCADE agar riwayat otomatis bersih.
        $query_hapus = mysqli_query($conn, "DELETE FROM members WHERE member_id = '$member_id'");

        if ($query_hapus) {
            // 3. Jika berhasil, hapus file foto fisik dari folder (kecuali default.png)
            if ($nama_foto != 'default.png' && !empty($nama_foto)) {
                $path_foto = "assets/img/" . $nama_foto;
                if (file_exists($path_foto)) {
                    unlink($path_foto); // Menghapus file gambar agar tidak memenuhi server
                }
            }

            // 4. Redirect ke halaman data dengan status deleted
            header("location:index.php?page=profil_data&status=deleted");
            exit;
        } else {
            // Jika gagal karena masalah database
            header("location:index.php?page=profil_data&status=error");
            exit;
        }
    } else {
        // Jika ID member tidak ditemukan
        header("location:index.php?page=profil_data&status=not_found");
        exit;
    }
} else {
    header("location:index.php?page=profil_data");
    exit;
}
?>