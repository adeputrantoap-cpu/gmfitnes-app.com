<?php
session_start();
include "config/koneksi.php";

// 1. Proteksi: Hanya Super Admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Super Admin') {
    header("Location: index.php?page=setting_user&status=forbidden");
    exit;
}

if (isset($_GET['id'])) {
    // Sanitasi ID (menggunakan intval jika ID adalah angka untuk keamanan ekstra)
    $id = mysqli_real_escape_string($conn, $_GET['id']);

    // 2. Ambil data user sebelum dihapus
    $cek_user = mysqli_query($conn, "SELECT username, foto FROM users WHERE id = '$id'");
    
    if (mysqli_num_rows($cek_user) > 0) {
        $data = mysqli_fetch_assoc($cek_user);

        // 3. Cegah menghapus diri sendiri
        if ($data['username'] === $_SESSION['username']) {
            header("Location: index.php?page=setting_user&status=self_delete_error");
            exit;
        }

        // 4. Eksekusi Hapus dari Database dahulu
        // Jika berhasil di DB, baru hapus file fisik (untuk integritas data)
        $query = "DELETE FROM users WHERE id = '$id'";
        if (mysqli_query($conn, $query)) {
            
            // 5. Hapus File Foto (Kecuali default)
            if ($data['foto'] != 'default.png' && !empty($data['foto'])) {
                $path_foto = 'assets/img/users/' . $data['foto'];
                if (file_exists($path_foto)) {
                    @unlink($path_foto); // Gunakan @ untuk meredam error jika file tidak ditemukan
                }
            }

            header("Location: index.php?page=setting_user&status=deleted");
            exit;
        } else {
            header("Location: index.php?page=setting_user&status=error");
            exit;
        }
    } else {
        header("Location: index.php?page=setting_user&status=not_found");
        exit;
    }
} else {
    header("Location: index.php?page=setting_user");
    exit;
}