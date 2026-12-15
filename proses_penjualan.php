<?php
session_start();
include "config/koneksi.php";

$member_id    = $_POST['member_id'];
$item_id      = $_POST['item_id'];
$total_bayar  = $_POST['total_bayar'];
$metode_bayar = $_POST['metode_bayar'];

$query = "INSERT INTO penjualan (member_id, item_id, total_bayar, metode_bayar) 
          VALUES ('$member_id', '$item_id', '$total_bayar', '$metode_bayar')";

if(mysqli_query($conn, $query)){
    // Opsional: Anda bisa menambahkan logika Update masa aktif member di sini
    echo "<script>alert('Transaksi Berhasil!'); window.location='index.php?page=penjualan';</script>";
} else {
    echo "Gagal: " . mysqli_error($conn);
}
?>