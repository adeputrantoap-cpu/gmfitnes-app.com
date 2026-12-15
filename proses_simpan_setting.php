<?php
session_start();
include "config/koneksi.php";

if ($_SESSION['role'] == 'Member') { exit; } // Proteksi

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $admin_fee = intval($_POST['biaya_admin']);
    $extra_fee = intval($_POST['biaya_tambahan']);
    $disc_val  = intval($_POST['diskon_val']);
    $disc_type = $_POST['diskon_tipe'];
    $aktif     = isset($_POST['aktifkan']) ? 1 : 0;

    // Update ID 1 (Single Row Configuration)
    $sql = "UPDATE setting_transaksi SET 
            biaya_admin_new_member = '$admin_fee',
            biaya_tambahan_self_service = '$extra_fee',
            diskon_self_service = '$disc_val',
            tipe_diskon = '$disc_type',
            aktifkan_otomatis = '$aktif'
            WHERE id = 1";

    if (mysqli_query($conn, $sql)) {
        header("Location: index.php?page=pembelian&status=setting_saved");
    } else {
        echo "Error: " . mysqli_error($conn);
    }
}
?>