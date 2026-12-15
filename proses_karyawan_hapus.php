<?php
session_start();
include "config/koneksi.php";

// 1. Proteksi: Izinkan Super Admin dan Admin
if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['Super Admin', 'Admin'])) {
    header("Location: index.php?page=karyawan&status=forbidden");
    exit;
}

if (isset($_GET['id'])) {
    $id = mysqli_real_escape_string($conn, $_GET['id']);

    // 2. Ambil data user sebelum dihapus (untuk cek foto & username)
    $cek_user = mysqli_query($conn, "SELECT username, foto FROM users WHERE id = '$id'");
    
    if (mysqli_num_rows($cek_user) > 0) {
        $data = mysqli_fetch_assoc($cek_user);

        // 3. Cegah menghapus diri sendiri
        if ($data['username'] === $_SESSION['username']) {
            header("Location: index.php?page=karyawan&status=self_delete_error");
            exit;
        }

        // 4. Eksekusi Hapus dari Database
        $query = "DELETE FROM users WHERE id = '$id'";
        if (mysqli_query($conn, $query)) {
            
            // 5. Hapus File Foto Fisik (Jika bukan default)
            if ($data['foto'] != 'default.png' && !empty($data['foto'])) {
                $path_foto = 'assets/img/users/' . $data['foto'];
                if (file_exists($path_foto)) {
                    @unlink($path_foto);
                }
            }

            header("Location: index.php?page=karyawan&status=deleted");
            exit;
        } else {
            header("Location: index.php?page=karyawan&status=error");
            exit;
        }
    } else {
        header("Location: index.php?page=karyawan&status=not_found");
        exit;
    }
} else {
    header("Location: index.php?page=karyawan");
    exit;
}
?>