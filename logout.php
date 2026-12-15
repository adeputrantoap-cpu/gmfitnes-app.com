<?php
session_start();
include "config/koneksi.php";

// Ambil data user sebelum session dihancurkan
$sess_u_id = 0;
$role = $_SESSION['role'] ?? '';

if(isset($_SESSION['user_id'])) $sess_u_id = $_SESSION['user_id'];
elseif(isset($_SESSION['id_user'])) $sess_u_id = $_SESSION['id_user'];
elseif(isset($_SESSION['id'])) $sess_u_id = $_SESSION['id'];

// KOSONGKAN SESSION ID DI DATABASE (Agar status jadi offline)
if ($sess_u_id > 0) {
    if ($role == 'Member') {
        mysqli_query($conn, "UPDATE members SET session_id = NULL WHERE id = '$sess_u_id'");
    } else {
        mysqli_query($conn, "UPDATE users SET session_id = NULL WHERE id = '$sess_u_id'");
    }
}

// Hancurkan session browser
session_unset();
session_destroy();

header("location:login.php");
exit;
?>